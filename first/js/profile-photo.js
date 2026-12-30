/* Profile photo: upload, change and remove (My Profile and Edit Profile). */
document.addEventListener('DOMContentLoaded', function () {
  var box = document.getElementById('myPhoto'); if (!box) return;
  var input = box.querySelector('input[type=file]'), msg = box.querySelector('.pp-msg'), remove = box.querySelector('.pp-remove');

  function say(text, bad) { msg.textContent = text; msg.hidden = !text; msg.classList.toggle('bad', !!bad); }

  // phone photos are large: send a copy of at most 1000px
  function shrink(file) {
    if (!window.createImageBitmap) return Promise.resolve(file);
    return createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (im) {
      var k = Math.min(1, 1000 / Math.max(im.width, im.height)), c = document.createElement('canvas');
      if (k === 1 && file.size < 600000) return file;
      c.width = Math.round(im.width * k); c.height = Math.round(im.height * k);
      var g = c.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); g.drawImage(im, 0, 0, c.width, c.height);
      return new Promise(function (ok) { c.toBlob(function (b) { ok(b ? new File([b], 'photo.jpg', { type: 'image/jpeg' }) : file); }, 'image/jpeg', 0.88); });
    }).catch(function () { return file; });
  }

  function show(full, thumb) {
    document.querySelectorAll('.pl-ava-me').forEach(function (a) {
      var i = a.querySelector('img'); if (i) i.remove();
      var src = a.classList.contains('pl-ava-big') ? full : thumb; if (!src) return;
      i = new Image(); i.alt = ''; i.onerror = function () { i.remove(); }; i.src = src; a.appendChild(i);
    });
    remove.hidden = !full;
    var word = full ? 'Change' : 'Upload', cam = box.querySelector('.pp-cam');
    box.querySelector('.pp-pick').textContent = word + ' photo'; cam.title = word + ' photo'; cam.setAttribute('aria-label', word + ' profile photo');
  }

  function send(data) {
    var fd = new FormData(); fd.append('csrf', box.dataset.csrf);
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    box.classList.add('busy'); say(data.remove ? 'Removing…' : 'Uploading…');
    return fetch('/peoplelink/matrimoney/api.php?action=profile_photo_save', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (r) { if (r.ok) show(r.photo, r.photo_thumbnail); say(r.ok ? r.message : (r.error || 'The photo was not saved. Please try again.'), !r.ok); })
      .catch(function () { say('The photo was not saved. Check your internet and try again.', true); })
      .then(function () { box.classList.remove('busy'); input.value = ''; });
  }

  box.addEventListener('click', function (e) {
    var b = e.target.closest('[data-pp]'); if (!b || box.classList.contains('busy')) return;
    if (b.dataset.pp === 'pick') input.click();
    else if (confirm('Remove your profile photo?')) send({ remove: 1 });
  });
  input.addEventListener('change', function () {
    var f = input.files[0]; if (!f) return;
    if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { say('Choose a JPG, PNG or WebP photo.', true); input.value = ''; return; }
    say('Uploading…');
    shrink(f).then(function (p) {
      if (p.size > box.dataset.max * 1048576) { say('Choose a photo under ' + box.dataset.max + ' MB.', true); input.value = ''; return; }
      send({ photo: p });
    });
  });
});
