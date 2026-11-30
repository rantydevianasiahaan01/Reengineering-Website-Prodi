/* Beranda — carousel hero (desain Sprint 3). Dimuat hanya di halaman Beranda. */
(function () {
  'use strict';
  // ---- Carousel hero Beranda: <section data-carousel> .bd-slide + [data-carousel-dot|prev|next|toggle] ----
  document.querySelectorAll('[data-carousel]').forEach(function (root) {
    var slides = Array.prototype.slice.call(root.querySelectorAll('.bd-slide'));
    var dots = Array.prototype.slice.call(root.querySelectorAll('[data-carousel-dot]'));
    var toggle = root.querySelector('[data-carousel-toggle]');
    if (slides.length < 2) {
      var bar = root.querySelector('.bd-carousel-bar');
      if (bar) bar.hidden = true;
      return;
    }
    var current = 0, timer = null, paused = false, hovering = false;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function show(i) {
      current = (i + slides.length) % slides.length;
      slides.forEach(function (s, n) { s.hidden = n !== current; });
      dots.forEach(function (d, n) { if (n === current) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current'); });
    }
    function stop() { clearInterval(timer); timer = null; }
    function start() { stop(); if (!paused && !hovering) timer = setInterval(function () { show(current + 1); }, 6000); }
    function setPaused(p) {
      paused = p;
      if (toggle) {
        toggle.setAttribute('aria-pressed', p ? 'true' : 'false');
        toggle.setAttribute('aria-label', p ? 'Lanjutkan putar otomatis' : 'Jeda putar otomatis');
      }
      p ? stop() : start();
    }
    var prev = root.querySelector('[data-carousel-prev]');
    var next = root.querySelector('[data-carousel-next]');
    if (prev) prev.addEventListener('click', function () { show(current - 1); start(); });
    if (next) next.addEventListener('click', function () { show(current + 1); start(); });
    dots.forEach(function (d) { d.addEventListener('click', function () { show(+d.getAttribute('data-carousel-dot')); start(); }); });
    if (toggle) toggle.addEventListener('click', function () { setPaused(!paused); });
    // jeda sementara saat kursor/fokus berada di dalam hero
    root.addEventListener('mouseenter', function () { hovering = true; stop(); });
    root.addEventListener('mouseleave', function () { hovering = false; start(); });
    root.addEventListener('focusin', function () { hovering = true; stop(); });
    root.addEventListener('focusout', function () { hovering = false; start(); });
    show(0);
    setPaused(reduce); // pengguna "reduce motion": tidak berputar otomatis
  });
})();
