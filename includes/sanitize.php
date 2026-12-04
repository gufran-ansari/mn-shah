<?php
/**
 * Allowlist HTML sanitizer for blog post content (no DOM extension needed).
 *
 * The input is tokenised by hand and re-serialised from scratch: only allowlisted tags are
 * emitted, every attribute value and every text run is entity-decoded, validated and then
 * re-escaped. Because the output is canonical, a browser re-parsing it sees exactly what was
 * validated, whatever tricks the input used.
 */
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

const SANITIZE_ALLOWED_TAGS = [
    'p', 'br', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'b', 'em', 'i', 'u', 's', 'blockquote',
    'ul', 'ol', 'li', 'a', 'img', 'hr', 'figure', 'figcaption', 'table', 'thead', 'tbody', 'tr',
    'th', 'td', 'code', 'pre', 'span', 'sub', 'sup',
];
const SANITIZE_VOID_TAGS = ['br', 'hr', 'img'];
/** Tags whose content is raw text in HTML: skip everything up to the matching end tag. */
const SANITIZE_RAWTEXT_TAGS = ['script', 'style', 'textarea', 'title', 'xmp', 'iframe', 'noembed', 'noframes', 'noscript', 'plaintext'];
/** Tags dropped together with everything inside them. */
const SANITIZE_DROP_CONTENT_TAGS = ['svg', 'math', 'template', 'object', 'applet', 'head', 'frameset', 'select', 'video', 'audio', 'canvas', 'map'];
/** Block-level tags that implicitly close an open <p>. */
const SANITIZE_BLOCK_TAGS = ['p', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'ul', 'ol', 'hr', 'figure', 'table', 'pre'];

/** Encode a Unicode code point as UTF-8 (mb_chr may be missing). */
function utf8_chr(int $cp): string
{
    if ($cp < 0 || $cp > 0x10FFFF || ($cp >= 0xD800 && $cp <= 0xDFFF) || $cp === 0) {
        $cp = 0xFFFD;
    }
    if ($cp < 0x80) {
        return chr($cp);
    }
    if ($cp < 0x800) {
        return chr(0xC0 | ($cp >> 6)) . chr(0x80 | ($cp & 0x3F));
    }
    if ($cp < 0x10000) {
        return chr(0xE0 | ($cp >> 12)) . chr(0x80 | (($cp >> 6) & 0x3F)) . chr(0x80 | ($cp & 0x3F));
    }
    return chr(0xF0 | ($cp >> 18)) . chr(0x80 | (($cp >> 12) & 0x3F)) . chr(0x80 | (($cp >> 6) & 0x3F)) . chr(0x80 | ($cp & 0x3F));
}

/**
 * Decode HTML character references in one pass (so "&amp;#106;" becomes "&#106;", not "j").
 * Numeric references work with or without the trailing semicolon, like in browsers.
 */
function html_decode_entities(string $s): string
{
    if (strpos($s, '&') === false) {
        return $s;
    }
    return preg_replace_callback(
        '/&(?:#[xX]([0-9a-fA-F]{1,8});?|#([0-9]{1,10});?|([a-zA-Z][a-zA-Z0-9]{1,31};))/',
        static function (array $m): string {
            if (($m[1] ?? '') !== '') {
                return utf8_chr((int) hexdec($m[1]));
            }
            if (($m[2] ?? '') !== '') {
                return utf8_chr((int) $m[2]);
            }
            return html_entity_decode($m[0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        },
        $s
    ) ?? '';
}

/** Make sure a string is valid UTF-8 without NUL bytes. */
function utf8_clean(string $s): string
{
    $s = str_replace("\0", '', $s);
    if (!preg_match('//u', $s)) {
        // Keep only well-formed UTF-8 sequences (pure PCRE: works without mbstring or iconv).
        preg_match_all('/[\x01-\x7F]|[\xC2-\xDF][\x80-\xBF]|\xE0[\xA0-\xBF][\x80-\xBF]|[\xE1-\xEC\xEE\xEF][\x80-\xBF]{2}'
            . '|\xED[\x80-\x9F][\x80-\xBF]|\xF0[\x90-\xBF][\x80-\xBF]{2}|[\xF1-\xF3][\x80-\xBF]{3}|\xF4[\x80-\x8F][\x80-\xBF]{2}/', $s, $m);
        $s = implode('', $m[0]);
    }
    return $s;
}

/**
 * Validate a (decoded) URL. Returns the cleaned URL or null when unsafe.
 * Relative URLs ("/x", "x.html", "#top", "?q") are allowed; absolute ones must use an allowed scheme.
 */
function sanitize_url(string $url, array $schemes = ['http', 'https', 'mailto', 'tel']): ?string
{
    // Browsers ignore leading/trailing C0 controls + spaces and strip tabs/newlines anywhere.
    $url = trim($url, "\x00..\x20");
    $url = str_replace(["\t", "\n", "\r"], '', $url);
    if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url)) {
        return null;
    }
    if (preg_match('/^([a-zA-Z][a-zA-Z0-9+.\-]*):/', $url, $m)) {
        return in_array(strtolower($m[1]), $schemes, true) ? $url : null;
    }
    $head = substr($url, 0, strcspn($url, '/?#'));
    if (strpos($head, ':') !== false) {
        return null;
    }
    return $url;
}

/** Filter one attribute of an allowed tag. Returns the safe (decoded) value or null to drop it. */
function sanitize_attr(string $tag, string $name, string $value): ?string
{
    $value = utf8_clean($value);
    switch ($tag . '@' . $name) {
        case 'a@href':
            return sanitize_url($value);
        case 'img@src':
            return sanitize_url($value, ['http', 'https']);
        case 'a@title':
        case 'img@alt':
            return utf8_substr(trim(preg_replace('/\s+/', ' ', $value) ?? ''), 500);
        case 'a@target':
            $v = strtolower(trim($value));
            return in_array($v, ['_blank', '_self'], true) ? $v : null;
        case 'a@rel':
            $ok = array_intersect(preg_split('/\s+/', strtolower(trim($value))) ?: [], ['nofollow', 'noopener', 'noreferrer', 'ugc', 'sponsored']);
            return $ok ? implode(' ', array_unique($ok)) : null;
        case 'img@width':
        case 'img@height':
            return preg_match('/^\s*(\d{1,5})\s*(px)?\s*$/i', $value, $m) && (int) $m[1] > 0 ? (string) (int) $m[1] : null;
        case 'img@loading':
            $v = strtolower(trim($value));
            return in_array($v, ['lazy', 'eager'], true) ? $v : null;
        case 'td@colspan':
        case 'th@colspan':
        case 'td@rowspan':
        case 'th@rowspan':
            return preg_match('/^\s*(\d{1,3})\s*$/', $value, $m) && (int) $m[1] >= 1 && (int) $m[1] <= 100 ? (string) (int) $m[1] : null;
    }
    return null;
}

/**
 * Parse the attributes of a start tag beginning at $pos (just after the tag name).
 * Returns [attributes (name => raw value, first wins), position after '>'] or null if the tag never closes.
 */
function sanitize_parse_attrs(string $html, int $pos): ?array
{
    $len = strlen($html);
    $attrs = [];
    while (true) {
        $pos += strspn($html, " \t\n\r\f/", $pos);
        if ($pos >= $len) {
            return null;
        }
        if ($html[$pos] === '>') {
            return [$attrs, $pos + 1];
        }
        if (!preg_match('~\G[^\s/>][^\s/>=]*~', $html, $m, 0, $pos)) {
            $pos++;
            continue;
        }
        $name = strtolower($m[0]);
        $pos += strlen($m[0]);
        $pos += strspn($html, " \t\n\r\f", $pos);
        $value = '';
        if ($pos < $len && $html[$pos] === '=') {
            $pos++;
            $pos += strspn($html, " \t\n\r\f", $pos);
            if ($pos >= $len) {
                return null;
            }
            $q = $html[$pos];
            if ($q === '"' || $q === "'") {
                $end = strpos($html, $q, $pos + 1);
                if ($end === false) {
                    return null;
                }
                $value = substr($html, $pos + 1, $end - $pos - 1);
                $pos = $end + 1;
            } else {
                $n = strcspn($html, " \t\n\r\f>", $pos);
                $value = substr($html, $pos, $n);
                $pos += $n;
            }
        }
        if (!array_key_exists($name, $attrs)) {
            $attrs[$name] = $value;
        }
    }
}

/**
 * Sanitize user-supplied rich text HTML against the allowlist.
 *
 * Mappings: <div> becomes <p> (contenteditable line wrappers), <h1> becomes <h2>
 * (the page title is the only h1). Unknown tags are removed but their text is kept;
 * script/style/iframe/svg/... are removed together with their content; comments are removed.
 */
function sanitize_html(string $html): string
{
    $html = utf8_clean($html);
    $len = strlen($html);
    $pos = 0;
    $out = '';
    $stack = [];
    $skip = null; // ['tag' => name, 'depth' => n] while inside a drop-with-content element

    $text = static function (string $t) use (&$out, &$skip): void {
        if ($skip === null && $t !== '') {
            $out .= e(html_decode_entities($t));
        }
    };
    $closeTo = static function (string $tag) use (&$stack, &$out): void {
        while ($stack) {
            $top = array_pop($stack);
            $out .= '</' . $top . '>';
            if ($top === $tag) {
                return;
            }
        }
    };

    while ($pos < $len) {
        $lt = strpos($html, '<', $pos);
        if ($lt === false) {
            $text(substr($html, $pos));
            break;
        }
        if ($lt > $pos) {
            $text(substr($html, $pos, $lt - $pos));
        }
        $pos = $lt;

        // Comments, doctype, CDATA and processing instructions are dropped.
        if (substr_compare($html, '<!--', $pos, 4) === 0) {
            $end = strpos($html, '-->', $pos + 4);
            $pos = $end === false ? $len : $end + 3;
            continue;
        }
        if (preg_match('~\G<[!?]~', $html, $m, 0, $pos)) {
            $end = strpos($html, '>', $pos);
            $pos = $end === false ? $len : $end + 1;
            continue;
        }

        // End tag.
        if (preg_match('~\G</([a-zA-Z][a-zA-Z0-9:-]*)~', $html, $m, 0, $pos)) {
            $end = strpos($html, '>', $pos);
            $pos = $end === false ? $len : $end + 1;
            $tag = strtolower($m[1]);
            if ($skip !== null) {
                if ($tag === $skip['tag'] && --$skip['depth'] === 0) {
                    $skip = null;
                }
                continue;
            }
            $tag = $tag === 'h1' ? 'h2' : ($tag === 'div' ? 'p' : $tag);
            if (in_array($tag, $stack, true) && !in_array($tag, SANITIZE_VOID_TAGS, true)) {
                $closeTo($tag);
            }
            continue;
        }
        if (substr_compare($html, '</', $pos, 2) === 0) {
            // "</" not followed by a letter: bogus comment in HTML.
            $end = strpos($html, '>', $pos);
            $pos = $end === false ? $len : $end + 1;
            continue;
        }

        // Start tag.
        if (!preg_match('~\G<([a-zA-Z][a-zA-Z0-9:-]*)~', $html, $m, 0, $pos)) {
            $text('<');
            $pos++;
            continue;
        }
        $tag = strtolower($m[1]);
        $parsed = sanitize_parse_attrs($html, $pos + strlen($m[0]));
        if ($parsed === null) {
            break; // tag never closed: browsers drop it and everything after
        }
        [$attrs, $pos] = $parsed;

        if ($skip !== null) {
            if ($tag === $skip['tag']) {
                $skip['depth']++;
            }
            continue;
        }
        if (in_array($tag, SANITIZE_RAWTEXT_TAGS, true)) {
            if ($tag === 'plaintext') {
                break;
            }
            $end = stripos($html, '</' . $tag, $pos);
            if ($end === false) {
                break;
            }
            $close = strpos($html, '>', $end);
            $pos = $close === false ? $len : $close + 1;
            continue;
        }
        if (in_array($tag, SANITIZE_DROP_CONTENT_TAGS, true)) {
            $skip = ['tag' => $tag, 'depth' => 1];
            continue;
        }

        if ($tag === 'h1') {
            $tag = 'h2';
        } elseif ($tag === 'div') {
            if (in_array('p', $stack, true)) {
                continue;
            }
            $tag = 'p';
        }
        if (!in_array($tag, SANITIZE_ALLOWED_TAGS, true)) {
            continue;
        }

        // Mimic the HTML parser's implicit end tags so the structure we emit is what browsers build.
        if (in_array($tag, SANITIZE_BLOCK_TAGS, true) && in_array('p', $stack, true)) {
            $closeTo('p');
        }
        if ($tag === 'li') {
            $lastLi = $lastList = -1;
            foreach ($stack as $i => $open) {
                if ($open === 'li') {
                    $lastLi = $i;
                } elseif ($open === 'ul' || $open === 'ol') {
                    $lastList = $i;
                }
            }
            if ($lastLi > $lastList) {
                $closeTo('li');
            }
        }
        if (in_array($tag, ['tr', 'td', 'th'], true)) {
            foreach ($tag === 'tr' ? ['tr'] : ['td', 'th'] as $cell) {
                if (end($stack) === $cell) {
                    $closeTo($cell);
                }
            }
        }

        $clean = [];
        foreach ($attrs as $name => $raw) {
            $v = sanitize_attr($tag, $name, html_decode_entities($raw));
            if ($v !== null) {
                $clean[$name] = $v;
            }
        }
        if ($tag === 'img' && !isset($clean['src'])) {
            continue;
        }
        if ($tag === 'a' && ($clean['target'] ?? '') === '_blank') {
            $rel = array_filter(explode(' ', $clean['rel'] ?? ''));
            $clean['rel'] = implode(' ', array_unique(array_merge($rel, ['noopener', 'noreferrer'])));
        }

        $out .= '<' . $tag;
        foreach ($clean as $name => $v) {
            $out .= ' ' . $name . '="' . e($v) . '"';
        }
        $out .= '>';
        if (!in_array($tag, SANITIZE_VOID_TAGS, true)) {
            $stack[] = $tag;
        }
    }

    while ($stack) {
        $out .= '</' . array_pop($stack) . '>';
    }
    return trim($out);
}

/**
 * Plain text of the <p> paragraphs only (for auto-generated excerpts, so headings and list items
 * don't run into the sentence). Falls back to all text when there are no paragraphs.
 */
function html_paragraph_text(string $html): string
{
    $html = sanitize_html($html);
    if (preg_match_all('~<p>(.*?)</p>~s', $html, $m)) {
        $text = html_to_text('<p>' . implode('</p><p>', $m[1]) . '</p>');
        if ($text !== '') {
            return $text;
        }
    }
    return html_to_text($html);
}

/** Plain text version of HTML (for excerpts, search and meta descriptions). Whitespace is collapsed. */
function html_to_text(string $html): string
{
    $html = sanitize_html($html);
    // Separate block-level content so words from adjacent paragraphs don't run together.
    $html = preg_replace('~<(/?(?:p|h[1-6]|li|ul|ol|blockquote|tr|td|th|pre|figure|figcaption|table)\b|br\b|hr\b|img\b)~i', ' <$1', $html) ?? '';
    $text = html_decode_entities(strip_tags($html));
    $text = str_replace("\xC2\xA0", ' ', $text);
    return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
}
