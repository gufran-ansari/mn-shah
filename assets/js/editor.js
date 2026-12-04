/*
 * Minimal WYSIWYG editor for the Insights CMS (vanilla JS, no dependencies).
 * Enhances <textarea data-editor>: contenteditable area + toolbar + HTML source view.
 * The textarea stays the form field; it is synced on every change and on submit.
 * The server sanitizes everything again (includes/sanitize.php) — this cleanup is only for a tidy editing experience.
 */
(function () {
  'use strict';

  var ALLOWED = {
    P: [], BR: [], H2: [], H3: [], H4: [], H5: [], H6: [], STRONG: [], B: [], EM: [], I: [], U: [], S: [],
    BLOCKQUOTE: [], UL: [], OL: [], LI: [], A: ['href', 'title', 'target', 'rel'], IMG: ['src', 'alt', 'width', 'height', 'loading'],
    HR: [], FIGURE: [], FIGCAPTION: [], TABLE: [], THEAD: [], TBODY: [], TR: [], TH: ['colspan', 'rowspan'], TD: ['colspan', 'rowspan'],
    CODE: [], PRE: [], SPAN: [], SUB: [], SUP: []
  };
  var RENAME = { DIV: 'P', H1: 'H2', B: 'STRONG', I: 'EM', STRIKE: 'S', DEL: 'S' };
  var DROP = /^(SCRIPT|STYLE|IFRAME|OBJECT|EMBED|NOSCRIPT|TEMPLATE|SVG|MATH|TITLE|META|LINK|HEAD|TEXTAREA|SELECT|BUTTON|INPUT|VIDEO|AUDIO|CANVAS|FORM)$/;
  var BLOCKS = /^(P|H2|H3|H4|H5|H6|BLOCKQUOTE|UL|OL|LI|PRE|FIGURE|TABLE|HR)$/;

  function safeUrl(url, forImg) {
    url = String(url || '').trim();
    if (!url) return '';
    var compact = url.replace(/[\u0000- ]/g, '').toLowerCase();
    var m = compact.match(/^([a-z][a-z0-9+.-]*):/);
    if (!m) return url; // relative
    var ok = forImg ? ['http', 'https'] : ['http', 'https', 'mailto', 'tel'];
    return ok.indexOf(m[1]) >= 0 ? url : '';
  }

  /** Allowlist-clean an HTML string (client side; the server repeats this authoritatively). */
  function cleanHtml(html) {
    var doc = new DOMParser().parseFromString('<body>' + html + '</body>', 'text/html');
    var out = document.createElement('div');
    walk(doc.body, out);
    // Wrap stray inline content at top level into paragraphs.
    var wrapped = document.createElement('div');
    var para = null;
    Array.prototype.slice.call(out.childNodes).forEach(function (n) {
      var isBlock = n.nodeType === 1 && BLOCKS.test(n.nodeName);
      if (isBlock) { para = null; wrapped.appendChild(n); return; }
      if (n.nodeType === 3 && !n.nodeValue.trim() && !para) return;
      if (n.nodeName === 'BR' && !para) return;
      if (!para) { para = document.createElement('p'); wrapped.appendChild(para); }
      para.appendChild(n);
    });
    // Remove empty paragraphs (keep one <br> placeholders only where needed).
    Array.prototype.slice.call(wrapped.querySelectorAll('p')).forEach(function (p) {
      if (!p.textContent.trim() && !p.querySelector('img,br')) p.remove();
    });
    return wrapped.innerHTML;
  }

  function walk(src, dest) {
    Array.prototype.slice.call(src.childNodes).forEach(function (node) {
      if (node.nodeType === 3) { dest.appendChild(document.createTextNode(node.nodeValue)); return; }
      if (node.nodeType !== 1) return; // comments etc.
      var name = node.nodeName.toUpperCase();
      if (DROP.test(name)) return;
      // Google Docs wraps everything in <b style="font-weight:normal">.
      if (name === 'B' && /font-weight:\s*normal/i.test(node.getAttribute('style') || '')) { walk(node, dest); return; }
      name = RENAME[name] || name;
      if (!ALLOWED[name]) { walk(node, dest); return; } // unwrap unknown tags, keep text
      if (name === 'SPAN') { walk(node, dest); return; } // spans carry only styling from pastes
      var el = document.createElement(name);
      ALLOWED[name].forEach(function (attr) {
        var v = node.getAttribute(attr);
        if (v === null) return;
        if (attr === 'href' || attr === 'src') { v = safeUrl(v, attr === 'src'); if (!v) return; }
        if ((attr === 'width' || attr === 'height' || attr === 'colspan' || attr === 'rowspan') && !/^\d{1,5}$/.test(v)) return;
        el.setAttribute(attr, v);
      });
      if (name === 'IMG' && !el.getAttribute('src')) return;
      if (name === 'A' && el.getAttribute('target') === '_blank') el.setAttribute('rel', 'noopener noreferrer');
      if (name === 'A' && !el.getAttribute('href')) { walk(node, dest); return; }
      walk(node, el);
      dest.appendChild(el);
    });
  }

  /** Readable source: one block per line. */
  function prettyHtml(html) {
    return html
      .replace(/\s*(<\/(p|h[2-6]|blockquote|ul|ol|li|figure|table|thead|tbody|tr|pre)>)\s*/gi, '$1\n')
      .replace(/\s*(<(ul|ol|blockquote|table|thead|tbody|tr|figure)>)\s*/gi, '\n$1\n')
      .replace(/(<hr\s*\/?>)\s*/gi, '$1\n')
      .replace(/\n{2,}/g, '\n')
      .trim();
  }

  function textToHtml(text) {
    var esc = function (s) { return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); };
    return String(text).replace(/\r\n?/g, '\n').split(/\n{2,}/).map(function (block) {
      block = block.trim();
      return block ? '<p>' + esc(block).replace(/\n/g, '<br>') + '</p>' : '';
    }).join('');
  }

  var ICONS = {
    bold: '<b>B</b>', italic: '<i style="font-family:serif;font-size:16px">I</i>', underline: '<u>U</u>',
    ul: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4" cy="6" r="1" fill="currentColor"/><circle cx="4" cy="12" r="1" fill="currentColor"/><circle cx="4" cy="18" r="1" fill="currentColor"/></svg>',
    ol: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10 6h10M10 12h10M10 18h10M4 5l1-1v4M3.5 14.5a1.2 1.2 0 1 1 2 1L3.5 18h2.5"/></svg>',
    quote: '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M7 7h4v4c0 3-1.5 5-4 6l-.7-1.2C7.8 14.9 8.6 13.6 8.6 12H7zm8 0h4v4c0 3-1.5 5-4 6l-.7-1.2c1.5-.9 2.3-2.2 2.3-3.8H15z"/></svg>',
    link: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10 14a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1"/><path d="M14 10a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"/></svg>',
    unlink: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10 14a5 5 0 0 0 7 0l3-3a5 5 0 0 0-5.5-8.1"/><path d="M14 10a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 5.5 8.1M3 3l18 18"/></svg>',
    image: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/></svg>',
    hr: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 12h18"/></svg>',
    undo: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 14 4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/></svg>',
    redo: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 14 5-5-5-5"/><path d="M20 9H9a5 5 0 0 0 0 10h3"/></svg>',
    clear: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 4h12M12 4l-3 16M15 15l5 5M20 15l-5 5"/></svg>',
    code: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m8 7-5 5 5 5M16 7l5 5-5 5"/></svg>'
  };

  function Editor(textarea) {
    var self = this;
    this.textarea = textarea;
    this.form = textarea.form;
    this.uploadUrl = textarea.getAttribute('data-upload-url') || '/admin/upload/';
    this.source = false;
    this.savedRange = null;

    var wrap = this.wrap = document.createElement('div');
    wrap.className = 'rte';
    var toolbar = this.toolbar = document.createElement('div');
    toolbar.className = 'rte__toolbar';
    toolbar.setAttribute('role', 'toolbar');
    toolbar.setAttribute('aria-label', 'Formatting');
    toolbar.setAttribute('aria-controls', textarea.id + '-rte');

    var area = this.area = document.createElement('div');
    area.className = 'rte__area';
    area.id = textarea.id + '-rte';
    area.contentEditable = 'true';
    area.setAttribute('role', 'textbox');
    area.setAttribute('aria-multiline', 'true');
    area.setAttribute('aria-label', 'Post content');
    area.setAttribute('data-placeholder', 'Start writing your article…');
    area.spellcheck = true;

    var status = this.status = document.createElement('div');
    status.className = 'rte__status';
    status.innerHTML = '<span data-rte-msg aria-live="polite"></span><span data-rte-count></span>';

    var fileInput = this.fileInput = document.createElement('input');
    fileInput.type = 'file';
    fileInput.accept = 'image/jpeg,image/png,image/gif,image/webp,image/avif';
    fileInput.hidden = true;

    // Toolbar
    var block = this.blockSelect = document.createElement('select');
    block.className = 'rte__block';
    block.setAttribute('aria-label', 'Text style');
    [['p', 'Paragraph'], ['h2', 'Heading 2'], ['h3', 'Heading 3'], ['h4', 'Heading 4']].forEach(function (o) {
      var opt = document.createElement('option'); opt.value = o[0]; opt.textContent = o[1]; block.appendChild(opt);
    });
    block.addEventListener('change', function () { self.restoreSelection(); self.exec('formatBlock', '<' + block.value + '>'); });
    toolbar.appendChild(block);
    this.sep();
    this.btn('bold', 'Bold (Ctrl+B)', function () { self.exec('bold'); }, 'bold');
    this.btn('italic', 'Italic (Ctrl+I)', function () { self.exec('italic'); }, 'italic');
    this.btn('underline', 'Underline (Ctrl+U)', function () { self.exec('underline'); }, 'underline');
    this.sep();
    this.btn('ul', 'Bulleted list', function () { self.exec('insertUnorderedList'); }, 'insertUnorderedList');
    this.btn('ol', 'Numbered list', function () { self.exec('insertOrderedList'); }, 'insertOrderedList');
    this.btn('quote', 'Blockquote', function () { self.toggleQuote(); }, 'blockquote');
    this.sep();
    this.btn('link', 'Insert link (Ctrl+K)', function () { self.link(); }, 'link');
    this.btn('unlink', 'Remove link', function () { self.exec('unlink'); });
    this.btn('image', 'Insert image (double-click an image to edit its alt text)', function () { self.saveSelection(); fileInput.click(); });
    this.btn('hr', 'Horizontal line', function () { self.exec('insertHorizontalRule'); });
    this.sep();
    this.btn('undo', 'Undo (Ctrl+Z)', function () { self.exec('undo'); });
    this.btn('redo', 'Redo (Ctrl+Shift+Z)', function () { self.exec('redo'); });
    this.btn('clear', 'Clear formatting', function () { self.clearFormatting(); });
    this.modeBtn = this.btn('code', 'Edit HTML source', function () { self.toggleSource(); });
    this.modeBtn.classList.add('rte__mode');
    this.modeBtn.insertAdjacentHTML('beforeend', '<span style="margin-left:4px;font-size:12px">HTML</span>');

    textarea.parentNode.insertBefore(wrap, textarea);
    wrap.appendChild(toolbar);
    wrap.appendChild(area);
    wrap.appendChild(textarea);
    wrap.appendChild(status);
    wrap.appendChild(fileInput);
    textarea.classList.add('rte__source');
    textarea.hidden = true;
    var label = document.querySelector('label[for="' + textarea.id + '"]');
    if (label) label.addEventListener('click', function (e) { if (!self.source) { e.preventDefault(); area.focus(); } });

    area.innerHTML = cleanHtml(textarea.value) || '<p><br></p>';
    try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) { /* older browsers */ }

    area.addEventListener('input', function () { self.changed(); });
    area.addEventListener('keydown', function (e) { self.keydown(e); });
    area.addEventListener('paste', function (e) { self.paste(e); });
    area.addEventListener('drop', function (e) { self.drop(e); });
    area.addEventListener('blur', function () { self.saveSelection(); });
    area.addEventListener('click', function (e) {
      Array.prototype.forEach.call(area.querySelectorAll('img.is-selected'), function (i) { i.classList.remove('is-selected'); });
      if (e.target.nodeName === 'IMG') e.target.classList.add('is-selected');
    });
    area.addEventListener('dblclick', function (e) {
      if (e.target.nodeName === 'IMG') self.selectImage(e.target);
    });
    document.addEventListener('selectionchange', function () {
      if (document.activeElement === area) self.updateState();
    });
    fileInput.addEventListener('change', function () {
      var f = fileInput.files && fileInput.files[0];
      fileInput.value = '';
      if (f) self.uploadAndInsert(f);
    });
    textarea.addEventListener('input', function () { self.notify(); });
    if (this.form) {
      this.form.addEventListener('submit', function () { self.sync(); });
    }
    this.updateCount();
  }

  Editor.prototype.btn = function (icon, title, fn, stateCmd) {
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'rte__btn';
    b.title = title;
    b.setAttribute('aria-label', title);
    b.innerHTML = ICONS[icon];
    if (stateCmd) { b.setAttribute('data-state', stateCmd); b.setAttribute('aria-pressed', 'false'); }
    b.addEventListener('mousedown', function (e) { e.preventDefault(); }); // keep the text selection
    b.addEventListener('click', fn);
    this.toolbar.appendChild(b);
    return b;
  };
  Editor.prototype.sep = function () {
    var s = document.createElement('span'); s.className = 'rte__sep'; s.setAttribute('aria-hidden', 'true'); this.toolbar.appendChild(s);
  };

  Editor.prototype.exec = function (cmd, value) {
    if (this.source) return;
    this.area.focus();
    document.execCommand(cmd, false, value === undefined ? null : value);
    this.changed();
  };

  Editor.prototype.saveSelection = function () {
    var sel = window.getSelection();
    if (sel.rangeCount && this.area.contains(sel.getRangeAt(0).commonAncestorContainer)) {
      this.savedRange = sel.getRangeAt(0).cloneRange();
    }
  };
  Editor.prototype.restoreSelection = function () {
    this.area.focus();
    if (this.savedRange) {
      var sel = window.getSelection();
      sel.removeAllRanges();
      sel.addRange(this.savedRange);
    }
  };

  Editor.prototype.currentBlock = function () {
    var sel = window.getSelection();
    if (!sel.rangeCount) return null;
    var n = sel.getRangeAt(0).startContainer;
    while (n && n !== this.area) {
      if (n.nodeType === 1 && /^(P|H2|H3|H4|H5|H6|LI|BLOCKQUOTE|PRE)$/.test(n.nodeName)) return n;
      n = n.parentNode;
    }
    return null;
  };
  Editor.prototype.inside = function (tag) {
    var sel = window.getSelection();
    if (!sel.rangeCount) return null;
    var n = sel.getRangeAt(0).startContainer;
    while (n && n !== this.area) { if (n.nodeName === tag) return n; n = n.parentNode; }
    return null;
  };

  Editor.prototype.toggleQuote = function () {
    this.area.focus();
    this.exec('formatBlock', this.inside('BLOCKQUOTE') ? '<p>' : '<blockquote>');
  };

  Editor.prototype.link = function () {
    this.saveSelection();
    var existing = this.inside('A');
    var current = existing ? existing.getAttribute('href') : 'https://';
    var url = window.prompt('Link address (https://…, mailto:…, tel:… or /page):', current);
    if (url === null) return;
    url = url.trim();
    this.restoreSelection();
    if (!url) { this.exec('unlink'); return; }
    if (/^www\./i.test(url)) url = 'https://' + url;
    if (/^[^\s@\/]+@[^\s@]+\.[^\s@]+$/.test(url)) url = 'mailto:' + url;
    if (!safeUrl(url)) { this.message('That link address is not allowed.', true); return; }
    var sel = window.getSelection();
    if (existing) {
      existing.setAttribute('href', url);
      this.changed();
    } else if (sel.isCollapsed) {
      var a = document.createElement('a');
      a.href = url;
      a.textContent = url.replace(/^mailto:|^tel:/, '');
      this.exec('insertHTML', a.outerHTML);
    } else {
      this.exec('createLink', url);
    }
    // External links open in a new tab.
    var self = this;
    Array.prototype.forEach.call(this.area.querySelectorAll('a[href]'), function (link) {
      if (link.getAttribute('href') === url && /^https?:\/\//i.test(url) && link.host !== window.location.host) {
        link.setAttribute('target', '_blank');
        link.setAttribute('rel', 'noopener noreferrer');
      }
    });
    self.changed();
  };

  Editor.prototype.clearFormatting = function () {
    this.exec('removeFormat');
    var block = this.currentBlock();
    if (block && /^(H[2-6]|BLOCKQUOTE|PRE)$/.test(block.nodeName)) this.exec('formatBlock', '<p>');
  };

  Editor.prototype.selectImage = function (img) {
    img.classList.add('is-selected');
    var range = document.createRange();
    range.selectNode(img);
    var sel = window.getSelection();
    sel.removeAllRanges();
    sel.addRange(range);
    var alt = window.prompt('Image description (alt text). Leave the field empty and press OK to keep it blank:', img.getAttribute('alt') || '');
    if (alt !== null) { img.setAttribute('alt', alt.trim()); this.changed(); }
  };

  Editor.prototype.uploadAndInsert = function (file) {
    var self = this;
    if (!window.MNSAdmin) { this.message('Upload is unavailable.', true); return; }
    this.message('Uploading ' + file.name + '…');
    window.MNSAdmin.uploadImage(file, this.uploadUrl).then(function (r) {
      if (!r || !r.ok) { self.message((r && r.error) || 'Upload failed.', true); return; }
      var alt = window.prompt('Describe the image (alt text) for screen readers and search engines:', '') || '';
      var img = document.createElement('img');
      img.src = r.url;
      img.alt = alt.trim();
      if (r.width) img.setAttribute('width', r.width);
      if (r.height) img.setAttribute('height', r.height);
      img.setAttribute('loading', 'lazy');
      self.restoreSelection();
      if (self.source) {
        self.textarea.value += '\n<p>' + img.outerHTML + '</p>';
        self.notify();
      } else {
        self.exec('insertHTML', '<p>' + img.outerHTML + '</p>');
      }
      self.message('Image inserted.');
    });
  };

  Editor.prototype.paste = function (e) {
    var cd = e.clipboardData;
    if (!cd) return;
    var files = Array.prototype.filter.call(cd.files || [], function (f) { return /^image\//.test(f.type); });
    if (files.length) {
      e.preventDefault();
      this.saveSelection();
      files.forEach(this.uploadAndInsert, this);
      return;
    }
    var html = cd.getData('text/html');
    var text = cd.getData('text/plain');
    e.preventDefault();
    var clean = html ? cleanHtml(html.replace(/<!--[\s\S]*?-->/g, '')) : textToHtml(text);
    if (!clean && text) clean = textToHtml(text);
    if (clean) this.exec('insertHTML', clean);
  };

  Editor.prototype.drop = function (e) {
    var files = Array.prototype.filter.call((e.dataTransfer && e.dataTransfer.files) || [], function (f) { return /^image\//.test(f.type); });
    if (!files.length) return;
    e.preventDefault();
    if (document.caretRangeFromPoint) {
      var r = document.caretRangeFromPoint(e.clientX, e.clientY);
      if (r) { var s = window.getSelection(); s.removeAllRanges(); s.addRange(r); }
    }
    this.saveSelection();
    files.forEach(this.uploadAndInsert, this);
  };

  Editor.prototype.keydown = function (e) {
    var mod = e.ctrlKey || e.metaKey;
    if (mod && !e.shiftKey && e.key.toLowerCase() === 'k') { e.preventDefault(); this.link(); }
  };

  Editor.prototype.toggleSource = function () {
    if (!this.source) {
      this.sync();
      this.textarea.value = prettyHtml(this.textarea.value);
      this.area.hidden = true;
      this.textarea.hidden = false;
      this.textarea.focus();
    } else {
      this.area.innerHTML = cleanHtml(this.textarea.value) || '<p><br></p>';
      this.textarea.hidden = true;
      this.area.hidden = false;
      this.area.focus();
      this.sync();
    }
    this.source = !this.source;
    this.wrap.classList.toggle('is-source', this.source);
    this.modeBtn.classList.toggle('is-active', this.source);
    this.modeBtn.setAttribute('aria-pressed', this.source ? 'true' : 'false');
    this.modeBtn.title = this.source ? 'Back to the visual editor' : 'Edit HTML source';
    this.updateCount();
  };

  /** Copy the editor HTML into the textarea (the submitted field). */
  Editor.prototype.sync = function () {
    if (this.source) return; // the textarea is being edited directly
    var html = cleanHtml(this.area.innerHTML);
    this.textarea.value = html === '<p><br></p>' ? '' : html;
  };

  Editor.prototype.changed = function () {
    if (!this.area.innerHTML.trim() || this.area.innerHTML === '<br>') this.area.innerHTML = '<p><br></p>';
    this.sync();
    this.updateState();
    this.notify();
  };
  Editor.prototype.notify = function () {
    this.updateCount();
    if (this.form) this.form.dispatchEvent(new Event('rte:change'));
  };

  Editor.prototype.updateState = function () {
    if (this.source) return;
    this.saveSelection();
    var self = this;
    Array.prototype.forEach.call(this.toolbar.querySelectorAll('[data-state]'), function (b) {
      var cmd = b.getAttribute('data-state');
      var on = false;
      if (cmd === 'blockquote') on = !!self.inside('BLOCKQUOTE');
      else if (cmd === 'link') on = !!self.inside('A');
      else { try { on = document.queryCommandState(cmd); } catch (e) { on = false; } }
      b.classList.toggle('is-active', on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    var block = this.currentBlock();
    var name = block ? block.nodeName.toLowerCase() : 'p';
    this.blockSelect.value = /^h[2-4]$/.test(name) ? name : 'p';
  };

  Editor.prototype.updateCount = function () {
    var text = this.source ? this.textarea.value.replace(/<[^>]*>/g, ' ') : this.area.textContent;
    var m = text.trim().match(/\S+/g);
    var n = m ? m.length : 0;
    this.status.querySelector('[data-rte-count]').textContent = n + (n === 1 ? ' word' : ' words') + ' · about ' + Math.max(1, Math.round(n / 200)) + ' min read';
  };

  Editor.prototype.message = function (msg, isError) {
    this.status.querySelector('[data-rte-msg]').textContent = msg;
    this.status.classList.toggle('is-error', !!isError);
  };

  document.querySelectorAll('textarea[data-editor]').forEach(function (t) { t.rteEditor = new Editor(t); });
})();
