/* Wireframe behaviour demo (no library). Final version: akd-child/assets/js/motion.js (< 3 KB, defer).
   All motion is skipped when prefers-reduced-motion is set. */
(function () {
  'use strict';
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var root = document.documentElement;

  /* Scroll reveal: opt-in class set by JS, hero is never marked .akd-reveal */
  var items = [].slice.call(document.querySelectorAll('.akd-reveal'));
  if (!reduce && 'IntersectionObserver' in window && items.length) {
    root.classList.add('akd-js');
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    items.forEach(function (el) {
      var sib = el.parentElement ? [].slice.call(el.parentElement.children).filter(function (c) { return c.classList.contains('akd-reveal'); }) : [];
      el.style.setProperty('--d', (Math.max(0, sib.indexOf(el)) * 60) + 'ms');
      io.observe(el);
    });
  }

  /* Back to top */
  var top = document.querySelector('.to-top');
  if (top) {
    var onScroll = function () { top.classList.toggle('is-visible', window.scrollY > 600); };
    window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
    top.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
      var main = document.getElementById('main');
      if (main) { main.setAttribute('tabindex', '-1'); main.focus({ preventScroll: true }); }
    });
  }

  /* Parallax: translate3d on .akd-parallax__bg, amplitude <= 15% of section height */
  var layers = [].slice.call(document.querySelectorAll('.akd-parallax'));
  var parallaxOk = window.matchMedia('(min-width: 1024px) and (pointer: fine)').matches;
  if (!reduce && parallaxOk && layers.length) {
    var ticking = false;
    var update = function () {
      layers.forEach(function (sec) {
        var r = sec.getBoundingClientRect();
        if (r.bottom < 0 || r.top > window.innerHeight) { return; }
        var progress = (r.top + r.height / 2 - window.innerHeight / 2) / window.innerHeight; /* -1..1 */
        var shift = Math.max(-1, Math.min(1, progress)) * r.height * 0.12;
        sec.style.setProperty('--py', shift.toFixed(1) + 'px');
      });
      ticking = false;
    };
    window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
    window.addEventListener('resize', update); update();
  }

  /* Hide the action bar while a field is focused (mobile keyboard) */
  document.addEventListener('focusin', function (e) { if (/^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName)) { root.classList.add('akd-typing'); } });
  document.addEventListener('focusout', function () { root.classList.remove('akd-typing'); });

  /* Pricing: accordion headings (mobile) share panels with the tabs */
  [].forEach.call(document.querySelectorAll('.tab-acc'), function (b) {
    b.addEventListener('click', function () {
      var panel = document.getElementById(b.getAttribute('aria-controls'));
      var open = b.getAttribute('aria-expanded') === 'true';
      b.setAttribute('aria-expanded', String(!open)); panel.hidden = open;
    });
  });

  /* Tabs (pricing) with arrow-key navigation */
  [].forEach.call(document.querySelectorAll('.tabs'), function (box) {
    var tabs = [].slice.call(box.querySelectorAll('[role="tab"]'));
    var select = function (t, focus) {
      tabs.forEach(function (x) {
        var on = x === t;
        x.setAttribute('aria-selected', on);
        x.tabIndex = on ? 0 : -1;
        document.getElementById(x.getAttribute('aria-controls')).hidden = !on;
        var acc = document.querySelector('.tab-acc[aria-controls="' + x.getAttribute('aria-controls') + '"]');
        if (acc) { acc.setAttribute('aria-expanded', String(on)); }
      });
      if (focus) { t.focus(); }
    };
    tabs.forEach(function (t, i) {
      t.addEventListener('click', function () { select(t); });
      t.addEventListener('keydown', function (e) {
        var n = null;
        if (e.key === 'ArrowRight') { n = tabs[(i + 1) % tabs.length]; }
        if (e.key === 'ArrowLeft') { n = tabs[(i - 1 + tabs.length) % tabs.length]; }
        if (e.key === 'Home') { n = tabs[0]; }
        if (e.key === 'End') { n = tabs[tabs.length - 1]; }
        if (n) { e.preventDefault(); select(n, true); }
      });
    });
  });

  /* Price estimate (booking form) */
  var sel = document.querySelector('[data-estimate-source]');
  var out = document.querySelector('[data-estimate]');
  if (sel && out) {
    var fmt = function (n) { return '$' + Number(n).toLocaleString('en-US'); };
    var upd = function () {
      var o = sel.options[sel.selectedIndex];
      out.textContent = o && o.dataset.price ? 'Starting from ' + fmt(o.dataset.price) + ' – final price confirmed after your exam.' : 'Choose a service to see a starting price.';
    };
    sel.addEventListener('change', upd); upd();
  }

  /* Map facade: wireframe only swaps text. Build: iframe loading="lazy" + title, created on click. */
  [].forEach.call(document.querySelectorAll('[data-load-map]'), function (b) {
    b.addEventListener('click', function () {
      var ui = b.closest('.map-ui');
      ui.innerHTML = '<p>Map loads here (iframe created on click, 0 requests before)</p>';
    });
  });

  /* Wireframe only: forms do not submit */
  [].forEach.call(document.querySelectorAll('form[data-demo]'), function (f) {
    f.addEventListener('submit', function (e) { e.preventDefault(); });
  });
})();
