// Scrolling advertisement banner: moves on by itself, stops while someone is reading it.
document.querySelectorAll('.as').forEach(function (box) {
  var track = box.querySelector('.as-track'), slides = Array.from(track.children), n = slides.length;
  if (n < 2) return;
  var dots = Array.from(box.querySelectorAll('.as-dots button')), pause = box.querySelector('.as-pause');
  var calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var seconds = +box.dataset.seconds || 5, timer = null, held = false, stopped = calm, at = 0;

  // a copy of the first slide at the end keeps the banner moving the same way when it starts again
  var copy = slides[0].cloneNode(true);
  copy.setAttribute('aria-hidden', 'true'); copy.tabIndex = -1;
  track.appendChild(copy);

  function mark(i) {
    at = i % n;
    dots.forEach(function (d, k) { d.classList.toggle('is-on', k === at); if (k === at) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current'); });
    slides.forEach(function (s, k) { s.tabIndex = k === at ? 0 : -1; });
  }
  function go(i) { track.scrollTo({ left: i * track.clientWidth, behavior: calm ? 'instant' : 'smooth' }); }
  function next() { go(at + 1); }
  function prev() {
    if (at === 0) track.scrollTo({ left: n * track.clientWidth, behavior: 'instant' });
    go((at === 0 ? n : at) - 1);
  }
  function run() {
    clearInterval(timer); timer = null;
    if (!stopped && !held && !document.hidden) timer = setInterval(next, seconds * 1000);
  }

  var settle;
  track.addEventListener('scroll', function () {
    clearTimeout(settle);
    settle = setTimeout(function () {
      var i = Math.round(track.scrollLeft / track.clientWidth);
      if (i >= n) { track.scrollTo({ left: 0, behavior: 'instant' }); i = 0; }
      mark(i);
    }, 90);
  }, { passive: true });
  window.addEventListener('resize', function () { track.scrollTo({ left: at * track.clientWidth, behavior: 'instant' }); });

  function hold(v) { return function () { held = v; run(); }; }
  box.addEventListener('mouseenter', hold(true)); box.addEventListener('mouseleave', hold(false));
  box.addEventListener('focusin', function (e) { if (e.target.matches(':focus-visible')) hold(true)(); }); box.addEventListener('focusout', hold(false));
  track.addEventListener('touchstart', hold(true), { passive: true }); track.addEventListener('touchend', hold(false), { passive: true });
  document.addEventListener('visibilitychange', run);

  box.querySelector('.as-next').addEventListener('click', next);
  box.querySelector('.as-prev').addEventListener('click', prev);
  dots.forEach(function (d, i) { d.addEventListener('click', function () { go(i); }); });
  track.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowRight') { e.preventDefault(); next(); }
    if (e.key === 'ArrowLeft') { e.preventDefault(); prev(); }
  });
  function icon() {
    pause.innerHTML = '<i class="fa-solid ' + (stopped ? 'fa-play' : 'fa-pause') + '"></i>';
    pause.setAttribute('aria-label', stopped ? 'Play the banner' : 'Pause the banner');
  }
  pause.addEventListener('click', function () { stopped = !stopped; held = false; icon(); run(); });

  icon(); mark(0); run();
});
