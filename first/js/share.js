// Share row of an event or advertisement (first/events-ads/_share.php)
document.querySelectorAll('.ed-share').forEach(function (box) {
  var url = box.dataset.url, title = box.dataset.title;
  var note = box.querySelector('.ed-share-note'), copy = box.querySelector('[data-copy]'), more = box.querySelector('[data-more]'), timer;

  function copyLink() {
    if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(url).then(function () { return true; }, byHand);
    return Promise.resolve(byHand());
  }
  // browsers without the clipboard API
  function byHand() {
    var t = document.createElement('textarea');
    t.value = url; t.style.cssText = 'position:fixed;top:0;opacity:0'; document.body.appendChild(t); t.select();
    var ok = false; try { ok = document.execCommand('copy'); } catch (e) {}
    t.remove(); return ok;
  }
  function say(text, app, open) {
    note.textContent = text + ' ';
    if (app) {
      var a = document.createElement('a');
      a.href = open; a.target = '_blank'; a.rel = 'noopener noreferrer'; a.textContent = 'Open ' + app; note.appendChild(a);
    }
    note.hidden = false;
  }
  function failed() { say('The link could not be copied. Copy it from here: ' + url); }

  copy.addEventListener('click', function () {
    copyLink().then(function (ok) {
      if (!ok) return failed();
      copy.classList.add('is-done'); copy.querySelector('span').textContent = 'Link copied';
      clearTimeout(timer); timer = setTimeout(function () { copy.classList.remove('is-done'); copy.querySelector('span').textContent = 'Copy link'; }, 2500);
    });
  });
  // Instagram and YouTube have no share address for a link, so it is copied for pasting
  box.querySelectorAll('[data-app]').forEach(function (b) {
    b.addEventListener('click', function () {
      copyLink().then(function (ok) { ok ? say('Link copied. ' + b.dataset.tip, b.dataset.app, b.dataset.open) : failed(); });
    });
  });

  function native() { navigator.share({ title: title, text: title, url: url }).catch(function () {}); }
  if (navigator.share) { more.hidden = false; more.addEventListener('click', native); }
  var top = document.getElementById('plShareButton');
  if (top) top.addEventListener('click', function () {
    if (navigator.share) return native();
    box.scrollIntoView({ block: 'center' }); copy.focus({ preventScroll: true });
  });
});
