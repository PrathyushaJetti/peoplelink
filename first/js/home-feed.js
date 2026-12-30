// Homepage rows: move on by themselves, one card at a time; stop while someone reads, swipes or uses the keyboard.
document.querySelectorAll('.hf').forEach(function (box) {
  var rail = box.querySelector('.hf-rail'), ctrl = box.querySelector('.hf-ctrl'), pause = box.querySelector('[data-hf=pause]');
  var stopped = matchMedia('(prefers-reduced-motion: reduce)').matches, held = false, seen = false, timer = null;
  rail.classList.add('is-ready');

  function cards() { return Array.from(rail.children).filter(function (c) { return !c.hidden; }); }
  function room() { return rail.scrollWidth - rail.clientWidth; }
  function step() { var c = cards(); return c.length > 1 ? c[1].offsetLeft - c[0].offsetLeft : rail.clientWidth; }
  function go(d) {
    var x = rail.scrollLeft, max = room();
    if (d > 0 && x >= max - 4) x = 0;
    else if (d < 0 && x <= 4) x = max;
    else x += d * step();
    rail.scrollTo({ left: Math.max(0, Math.min(max, x)) });
  }
  function run() {
    clearInterval(timer); timer = null;
    if (!stopped && !held && seen && !document.hidden && room() > 4) timer = setInterval(function () { go(1); }, 4500);
  }
  function fit() { ctrl.hidden = room() <= 4; run(); }
  function icon() {
    pause.innerHTML = '<i class="fa-solid ' + (stopped ? 'fa-play' : 'fa-pause') + '"></i>';
    pause.setAttribute('aria-label', stopped ? 'Play' : 'Pause');
  }
  function hold(v) { return function () { held = v; run(); }; }

  ctrl.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    if (b.dataset.hf === 'pause') { stopped = !stopped; held = false; icon(); run(); }
    else go(b.dataset.hf === 'next' ? 1 : -1);
  });
  // marketplace: show one category
  box.querySelectorAll('.hf-kinds button').forEach(function (b, i, all) {
    b.addEventListener('click', function () {
      all.forEach(function (o) { o.setAttribute('aria-pressed', o === b); });
      rail.querySelectorAll('[data-kind]').forEach(function (c) { c.hidden = b.dataset.kind !== '' && c.dataset.kind !== b.dataset.kind; });
      rail.scrollLeft = 0; fit();
    });
  });
  rail.addEventListener('mouseenter', hold(true)); rail.addEventListener('mouseleave', hold(false));
  rail.addEventListener('focusin', hold(true)); rail.addEventListener('focusout', hold(false));
  rail.addEventListener('touchstart', hold(true), { passive: true });
  rail.addEventListener('touchend', function () { setTimeout(hold(false), 4000); }, { passive: true });
  document.addEventListener('visibilitychange', run);
  window.addEventListener('resize', fit); window.addEventListener('load', fit);
  new IntersectionObserver(function (s) { seen = s[0].isIntersecting; run(); }, { threshold: .35 }).observe(rail);

  // a photo that nearly has the shape of its frame fills it; others are shown whole
  rail.querySelectorAll('.hf-photo').forEach(function (p) {
    function shape() {
      var r = p.naturalWidth / p.naturalHeight / (p.clientWidth / p.clientHeight);
      p.style.objectFit = r > .82 && r < 1.22 ? 'cover' : '';
    }
    if (p.complete && p.naturalWidth) shape();
    p.addEventListener('load', shape); window.addEventListener('resize', shape);
  });

  icon(); fit();
});
