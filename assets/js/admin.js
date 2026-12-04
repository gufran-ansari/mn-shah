/* Insights CMS admin UI helpers (no dependencies). */
(function () {
  'use strict';

  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
  var csrf = function () { var m = $('meta[name="csrf-token"]'); return m ? m.getAttribute('content') : ''; };

  /** Upload an image to /admin/upload. Resolves with {ok, url, width, height} or {ok:false, error}. */
  function uploadImage(file, url) {
    var fd = new FormData();
    fd.append('file', file);
    fd.append('_csrf', csrf());
    return fetch(url || '/admin/upload/', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
      headers: { 'X-CSRF-Token': csrf(), 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    }).then(function (res) {
      return res.json().catch(function () {
        return { ok: false, error: res.status === 413 ? 'The file is too large.' : 'Upload failed (HTTP ' + res.status + ').' };
      });
    }).catch(function () {
      return { ok: false, error: 'Upload failed. Please check your connection and try again.' };
    });
  }
  window.MNSAdmin = { uploadImage: uploadImage, csrf: csrf };

  /* ---------- Sidebar (mobile) ---------- */
  var sidebar = $('#a-sidebar');
  var overlay = $('.a-overlay');
  function setSidebar(open) {
    if (!sidebar) return;
    sidebar.classList.toggle('is-open', open);
    if (overlay) overlay.hidden = !open;
    $$('[data-sidebar-toggle][aria-expanded]').forEach(function (b) { b.setAttribute('aria-expanded', open ? 'true' : 'false'); });
    if (open) { var first = $('.a-nav__link', sidebar); if (first) first.focus(); }
  }
  $$('[data-sidebar-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () { setSidebar(!sidebar.classList.contains('is-open')); });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && sidebar && sidebar.classList.contains('is-open')) {
      setSidebar(false);
      var t = $('.a-mobilebar__toggle'); if (t) t.focus();
    }
  });

  /* ---------- Notices ---------- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-dismiss]');
    if (b) b.parentNode.remove();
  });

  /* ---------- Unsaved-changes guard ---------- */
  var dirty = false;
  $$('form[data-unsaved-guard]').forEach(function (form) {
    var mark = function () { dirty = true; };
    form.addEventListener('input', mark);
    form.addEventListener('change', mark);
    form.addEventListener('rte:change', mark);
    form.addEventListener('submit', function () { dirty = false; });
  });
  window.addEventListener('beforeunload', function (e) {
    if (!dirty) return;
    e.preventDefault();
    e.returnValue = '';
  });

  /* ---------- Confirm dialogs ---------- */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    var msg = form.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) {
      e.preventDefault();
      return;
    }
    if (msg) dirty = false; // e.g. deleting a post from its edit screen
    // Avoid double submits.
    var btn = e.submitter;
    if (btn && !e.defaultPrevented) {
      setTimeout(function () { btn.classList.add('is-busy'); }, 0);
    }
  });
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[data-confirm]');
    if (a && !window.confirm(a.getAttribute('data-confirm'))) e.preventDefault();
  });

  /* ---------- Slugs ---------- */
  function slugify(s) {
    s = String(s || '').normalize ? String(s || '').normalize('NFKD') : String(s || '');
    return s.toLowerCase()
      .replace(/[̀-ͯ]/g, '')
      .replace(/&/g, ' and ')
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '')
      .slice(0, 80)
      .replace(/-+$/, '');
  }
  $$('[data-slug-input]').forEach(function (input) {
    var source = $(input.getAttribute('data-slug-source'));
    var auto = input.hasAttribute('data-slug-auto');
    if (source && auto) {
      source.addEventListener('input', function () {
        if (!auto) return;
        var v = slugify(source.value);
        // Non-Latin titles (Hindi, Gujarati…) leave only digits or nothing: let the server pick a placeholder.
        input.value = /[a-z]/.test(v) || !/[^\x00-\x7F]/.test(source.value) ? v : '';
      });
    }
    input.addEventListener('input', function () { auto = input.value === ''; });
    input.addEventListener('blur', function () { if (input.value) input.value = slugify(input.value); });
  });

  /* ---------- Counters ---------- */
  function countWords(s) { var m = String(s).trim().match(/\S+/g); return m ? m.length : 0; }
  $$('[data-word-count]').forEach(function (field) {
    var out = $(field.getAttribute('data-word-count'));
    if (!out) return;
    var update = function () {
      var n = countWords(field.value);
      out.textContent = n === 0 ? '' : n + (n === 1 ? ' word' : ' words') + (n > 20 ? ' — only the first 20 are shown on cards.' : '.');
      out.classList.toggle('is-over', n > 20);
    };
    field.addEventListener('input', update);
    update();
  });
  $$('[data-char-count]').forEach(function (field) {
    var out = $(field.getAttribute('data-char-count'));
    if (!out) return;
    var update = function () { var n = field.value.length; out.textContent = n ? n + ' characters' : ''; };
    field.addEventListener('input', update);
    update();
  });

  /* ---------- Publish / Schedule label ---------- */
  var dateInput = $('[data-publish-date]');
  var publishBtn = $('[data-publish-button]');
  if (dateInput && publishBtn) {
    var updateLabel = function () {
      var future = dateInput.value && dateInput.value > dateInput.getAttribute('data-now');
      publishBtn.textContent = publishBtn.getAttribute(future ? 'data-label-future' : 'data-label-now');
    };
    dateInput.addEventListener('input', updateLabel);
    dateInput.addEventListener('change', updateLabel);
    updateLabel();
  }

  /* ---------- Passwords ---------- */
  $$('[data-password-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = $('input', btn.closest('[data-password]'));
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Hide' : 'Show';
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
  });

  function generatePassword(len) {
    var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%^&*()-_=+';
    var out = '';
    var buf = new Uint32Array(len);
    window.crypto.getRandomValues(buf);
    for (var i = 0; i < len; i++) out += chars[buf[i] % chars.length];
    return out;
  }

  function strength(pw) {
    if (!pw) return null;
    if (pw.length < 8) return { level: 0, label: 'Too short — use at least 8 characters' };
    var score = 0;
    if (pw.length >= 12) score++;
    if (pw.length >= 16) score++;
    if (/[a-z]/.test(pw) && /[A-Z]/.test(pw)) score++;
    if (/\d/.test(pw)) score++;
    if (/[^A-Za-z0-9]/.test(pw)) score++;
    if (/^(.)\1+$/.test(pw) || /^(password|12345678|qwerty)/i.test(pw)) score = 0;
    var level = score <= 1 ? 1 : score === 2 ? 2 : score === 3 ? 3 : 4;
    return { level: level, label: ['Very weak', 'Weak', 'Medium', 'Strong', 'Very strong'][level] };
  }
  $$('[data-strength-input]').forEach(function (input) {
    var field = input.closest('.a-field');
    var out = field ? $('[data-strength]', field) : null;
    if (!out) return;
    var update = function () {
      var s = strength(input.value);
      out.textContent = s ? 'Strength: ' + s.label : '';
      if (s) out.setAttribute('data-level', String(s.level)); else out.removeAttribute('data-level');
    };
    input.addEventListener('input', update);
    update();
  });

  $$('[data-generate-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = $(btn.getAttribute('data-target'));
      if (!input) return;
      var pw = generatePassword(20);
      input.value = pw;
      input.type = 'text';
      var toggle = $('[data-password-toggle]', btn.closest('[data-password]'));
      if (toggle) { toggle.textContent = 'Hide'; toggle.setAttribute('aria-label', 'Hide password'); }
      var confirmSel = btn.getAttribute('data-confirm-target');
      var confirmInput = confirmSel ? $(confirmSel) : null;
      if (confirmInput) confirmInput.value = pw;
      input.dispatchEvent(new Event('input', { bubbles: true }));
      input.focus();
      input.select();
    });
  });

  /* ---------- Featured image ---------- */
  $$('[data-featured]').forEach(function (box) {
    var file = $('[data-featured-file]', box);
    var urlInput = $('[data-featured-url]', box);
    var w = $('[data-featured-width]', box);
    var h = $('[data-featured-height]', box);
    var preview = $('[data-featured-preview]', box);
    var img = $('[data-featured-img]', box);
    var remove = $('[data-featured-remove]', box);
    var altWrap = $('[data-featured-alt-wrap]', box);
    var status = $('[data-featured-status]', box);
    var chooseLabel = $('[data-featured-choose-label]', box);
    var defaultHelp = status ? status.textContent : '';
    var form = box.closest('form');

    function show(url) {
      var has = !!url;
      preview.hidden = !has;
      remove.hidden = !has;
      altWrap.hidden = !has;
      if (has) img.src = url;
      chooseLabel.textContent = has ? 'Replace image' : 'Set featured image';
    }
    function setStatus(msg, isError) {
      status.textContent = msg;
      status.classList.toggle('a-field__error', !!isError);
    }

    file.addEventListener('change', function () {
      var f = file.files && file.files[0];
      if (!f) return;
      setStatus('Uploading ' + f.name + '…');
      // Instant local preview while uploading.
      var local = URL.createObjectURL(f);
      show(local);
      uploadImage(f, file.getAttribute('data-upload-url')).then(function (r) {
        URL.revokeObjectURL(local);
        file.value = ''; // the image is on the server now; don't send it again with the form
        if (r && r.ok) {
          urlInput.value = r.url;
          w.value = r.width || '';
          h.value = r.height || '';
          show(r.url);
          setStatus('Uploaded. Remember to save the post.');
          if (form) form.dispatchEvent(new Event('change'));
        } else {
          show(urlInput.value);
          setStatus((r && r.error) || 'Upload failed.', true);
        }
      });
    });
    remove.addEventListener('click', function () {
      urlInput.value = '';
      w.value = '';
      h.value = '';
      show('');
      setStatus(defaultHelp);
      if (form) form.dispatchEvent(new Event('change'));
    });
  });
  // ---- FAQ rows on the post editor (add / remove / renumber) ----
  $$('[data-faqs]').forEach(function (box) {
    var list = $('[data-faq-list]', box);
    var addBtn = $('[data-faq-add]', box);
    var max = 30;
    var seq = 1000;
    function rows() { return $$('[data-faq-row]', list); }
    function refresh() {
      var all = rows();
      all.forEach(function (row, i) {
        $('.a-faq__num', row).textContent = 'Question ' + (i + 1);
        $('[data-faq-remove]', row).hidden = all.length === 1;
      });
      addBtn.hidden = all.length >= max;
    }
    function markDirty() { var f = box.closest('form'); if (f) f.dispatchEvent(new Event('input', { bubbles: true })); }
    addBtn.addEventListener('click', function () {
      var tpl = rows()[0].cloneNode(true);
      seq++;
      $$('input, textarea', tpl).forEach(function (el) {
        var base = el.name === 'faq_q[]' ? 'faq_q_' : 'faq_a_';
        el.value = '';
        el.id = base + seq;
        var label = $('label[for]', el.parentNode);
        if (label) label.htmlFor = el.id;
      });
      list.appendChild(tpl);
      refresh();
      $('input', tpl).focus();
    });
    list.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-faq-remove]');
      if (!btn) return;
      var row = btn.closest('[data-faq-row]');
      if (rows().length > 1) row.parentNode.removeChild(row);
      refresh();
      markDirty();
    });
    refresh();
  });
})();
