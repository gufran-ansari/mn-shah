/*
 * Insights archive: switch categories and pages without a full page reload.
 * Links keep working without JavaScript; this script fetches the same URL, swaps the heading,
 * the category tabs and the results, and updates the address bar, title and canonical link.
 */
(function () {
  var wrap = document.querySelector('.articles-wrap');
  if (!wrap || !wrap.querySelector('[data-blog-results]') || !window.fetch || !window.DOMParser || !history.pushState) return;

  var controller = null;

  // Archive URLs only: /insights/, /insights/?page=N, /insights/category/<slug>/ — not single posts.
  function isArchiveUrl(url) {
    return url.origin === location.origin
      && (url.pathname === '/insights/' || /^\/insights\/category\/[a-z0-9-]+\/$/.test(url.pathname));
  }

  function setActiveTab(url) {
    var tabs = wrap.querySelectorAll('.blog-filter_link');
    Array.prototype.forEach.call(tabs, function (tab) {
      var on = new URL(tab.href, location.href).pathname === url.pathname;
      tab.classList.toggle('is-active', on);
      if (on) tab.setAttribute('aria-current', 'page'); else tab.removeAttribute('aria-current');
    });
  }

  function scrollToList() {
    var bar = wrap.querySelector('.blog-filter') || wrap;
    var nav = document.querySelector('.nav_fixed');
    var offset = (nav ? nav.getBoundingClientRect().height : 0) + 24;
    var top = bar.getBoundingClientRect().top;
    if (top >= offset && top < window.innerHeight * 0.6) return; // already in view
    if (typeof lenis !== 'undefined' && lenis && lenis.scrollTo) {
      lenis.scrollTo(bar, { offset: -offset });
    } else {
      window.scrollTo({ top: top + window.pageYOffset - offset, behavior: 'smooth' });
    }
  }

  function swap(doc) {
    var newWrap = doc.querySelector('.articles-wrap');
    if (!newWrap || !newWrap.querySelector('[data-blog-results]')) return false;
    ['.article-wrap-t', '.blog-filter', '[data-blog-results]'].forEach(function (sel) {
      var oldEl = wrap.querySelector(sel);
      var newEl = newWrap.querySelector(sel);
      if (oldEl && newEl) oldEl.parentNode.replaceChild(document.importNode(newEl, true), oldEl);
    });
    document.title = doc.title;
    var oldCanon = document.querySelector('link[rel="canonical"]');
    var newCanon = doc.querySelector('link[rel="canonical"]');
    if (oldCanon && newCanon) oldCanon.href = newCanon.href;
    return true;
  }

  function load(url, push) {
    if (controller) controller.abort();
    controller = window.AbortController ? new AbortController() : null;
    var results = wrap.querySelector('[data-blog-results]');
    results.classList.add('is-loading');
    wrap.setAttribute('aria-busy', 'true');
    setActiveTab(url);

    var target = new URL(url.href);
    target.hash = '';
    fetch(target.href, {
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'fetch' },
      signal: controller ? controller.signal : undefined
    })
      .then(function (res) {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.text();
      })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        if (!swap(doc)) throw new Error('Unexpected response');
        if (push) history.pushState({ blogArchive: true }, '', target.pathname + target.search + '#articles');
        wrap.removeAttribute('aria-busy');
        scrollToList();
      })
      .catch(function (err) {
        if (err && err.name === 'AbortError') return;
        window.location.href = url.href; // fall back to a normal page load
      });
  }

  wrap.addEventListener('click', function (ev) {
    if (ev.defaultPrevented || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
    var a = ev.target.closest ? ev.target.closest('a[href]') : null;
    if (!a || !wrap.contains(a) || a.target) return;
    var url = new URL(a.href, location.href);
    if (!isArchiveUrl(url)) return;
    ev.preventDefault();
    if (url.pathname + url.search === location.pathname + location.search) return;
    load(url, true);
  });

  history.replaceState({ blogArchive: true }, '', location.href);
  window.addEventListener('popstate', function (ev) {
    if (!ev.state || !ev.state.blogArchive) return;
    var url = new URL(location.href);
    if (isArchiveUrl(url)) load(url, false);
  });
})();
