/* Insights post: table of contents — collapse toggle, smooth scroll below the fixed nav, current-section highlight. */
(function () {
  var toc = document.querySelector('.blog-toc');
  if (!toc) return;

  // Collapse / expand. Starts collapsed on tablet and mobile, where the box sits above the article.
  var box = toc.querySelector('[data-toc]');
  var toggle = toc.querySelector('[data-toc-toggle]');
  function setCollapsed(collapsed) {
    box.classList.toggle('is-collapsed', collapsed);
    toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    toggle.setAttribute('aria-label', collapsed ? 'Show table of contents' : 'Hide table of contents');
  }
  if (box && toggle) {
    toggle.hidden = false;
    setCollapsed(window.matchMedia('(max-width: 991px)').matches);
    toggle.addEventListener('click', function () {
      setCollapsed(!box.classList.contains('is-collapsed'));
    });
  }

  var links = Array.prototype.slice.call(toc.querySelectorAll('.blog-toc_link'));
  var targets = links.map(function (a) {
    return document.getElementById(decodeURIComponent(a.getAttribute('href').slice(1)));
  });

  function navOffset() {
    var nav = document.querySelector('.nav_fixed');
    return (nav ? nav.getBoundingClientRect().height : 0) + 24;
  }

  links.forEach(function (a, i) {
    a.addEventListener('click', function (ev) {
      var el = targets[i];
      if (!el) return;
      ev.preventDefault();
      var smooth = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (typeof lenis !== 'undefined' && lenis && lenis.scrollTo) {
        lenis.scrollTo(el, { offset: -navOffset(), immediate: !smooth });
      } else {
        var y = el.getBoundingClientRect().top + window.pageYOffset - navOffset();
        window.scrollTo({ top: y, behavior: smooth ? 'smooth' : 'auto' });
      }
      if (history.replaceState) history.replaceState(null, '', '#' + el.id);
      setActive(i);
    });
  });

  var current = -1;
  function setActive(i) {
    if (i === current) return;
    if (current >= 0) {
      links[current].classList.remove('is-active');
      links[current].removeAttribute('aria-current');
    }
    current = i;
    if (i >= 0) {
      links[i].classList.add('is-active');
      links[i].setAttribute('aria-current', 'location');
    }
  }

  var ticking = false;
  function update() {
    ticking = false;
    var line = navOffset() + 16;
    var active = -1;
    for (var i = 0; i < targets.length; i++) {
      if (targets[i] && targets[i].getBoundingClientRect().top <= line) active = i;
    }
    // At the very bottom of the page the last short sections can never reach the line.
    if (window.innerHeight + window.pageYOffset >= document.documentElement.scrollHeight - 2) {
      active = targets.length - 1;
    }
    setActive(active < 0 ? 0 : active);
  }
  window.addEventListener('scroll', function () {
    if (!ticking) { ticking = true; window.requestAnimationFrame(update); }
  }, { passive: true });
  window.addEventListener('resize', update);
  update();
})();
