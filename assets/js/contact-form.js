/*
 * Contact form: submits to /forms/contact.php with fetch and shows Webflow's
 * own success (.w-form-done) / error (.w-form-fail) blocks, so it looks and
 * behaves exactly like the original Webflow form.
 */
(function () {
  'use strict';

  function findParts(form) {
    var wrap = form.closest('.w-form') || form.parentNode;
    return {
      wrap: wrap,
      done: wrap.querySelector('.w-form-done'),
      fail: wrap.querySelector('.w-form-fail'),
      submit: form.querySelector('[type="submit"]')
    };
  }

  function clearErrors(form) {
    form.querySelectorAll('.form-field-error').forEach(function (el) { el.remove(); });
    form.querySelectorAll('[aria-invalid="true"]').forEach(function (el) {
      el.removeAttribute('aria-invalid');
      el.style.borderColor = '';
    });
  }

  function showFieldError(form, name, message) {
    var field = form.querySelector('[name="' + name + '"]');
    if (!field) return;
    // the Services <select> is hidden behind a custom dropdown; flag the visible toggle instead
    var visible = field.classList.contains('hide') ? field.closest('.w-dropdown') : field;
    if (!visible) return;
    field.setAttribute('aria-invalid', 'true');
    visible.style.borderColor = '#e5484d';
    var msg = document.createElement('div');
    msg.className = 'form-field-error';
    msg.setAttribute('role', 'alert');
    msg.style.cssText = 'color:#e5484d;font-size:0.875rem;margin-top:0.35rem;';
    msg.textContent = message;
    visible.insertAdjacentElement('afterend', msg);
  }

  function handleSubmit(event) {
    var form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-ajax-form')) return;

    // Stop Webflow's own form handler (which would post to webflow.com).
    event.preventDefault();
    event.stopImmediatePropagation();

    var p = findParts(form);
    if (form.dataset.busy === '1') return;
    form.dataset.busy = '1';

    var original = p.submit ? p.submit.value : '';
    if (p.submit) p.submit.value = p.submit.getAttribute('data-wait') || 'Please wait...';
    if (p.fail) p.fail.style.display = 'none';
    clearErrors(form);

    fetch(form.getAttribute('action'), {
      method: 'POST',
      body: new FormData(form),
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
      credentials: 'same-origin'
    })
      .then(function (res) {
        return res.json().catch(function () { return { ok: false }; });
      })
      .then(function (json) {
        if (json && json.ok) {
          form.style.display = 'none';
          if (p.done) {
            p.done.style.display = 'block';
            p.done.setAttribute('tabindex', '-1');
            p.done.focus({ preventScroll: true });
          }
          form.reset();
          return;
        }
        var errs = (json && json.errors) || {};
        Object.keys(errs).forEach(function (name) { showFieldError(form, name, errs[name]); });
        if (p.fail) {
          var text = p.fail.querySelector('div') || p.fail;
          if (!text.dataset.original) text.dataset.original = text.textContent;
          text.textContent = (json && json.message) || text.dataset.original;
          p.fail.style.display = 'block';
        }
      })
      .catch(function () {
        if (p.fail) p.fail.style.display = 'block';
      })
      .then(function () {
        form.dataset.busy = '';
        if (p.submit) p.submit.value = original;
      });
  }

  // Capture phase on window runs before Webflow's delegated jQuery handler.
  window.addEventListener('submit', handleSubmit, true);
})();
