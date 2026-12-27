// Post an event / advertisement: photos, dates, fee and sending the form
(function () {
  var S = window.PA, form = document.getElementById('paForm'), err = document.getElementById('paError'), send = document.getElementById('paSend'), sum = document.getElementById('paSum');
  var box = document.getElementById('paPhotos'), pick = document.getElementById('paPhotoInput'), add = box.querySelector('.pa-add'), files = [], removed = [], busy = 0;
  var el = function (n) { return form.elements[n]; };
  var money = function (n) { return '₹' + Number(n).toLocaleString('en-IN'); };
  var day = function (s) { return new Date(s + 'T00:00:00'); };
  var nice = function (d) { return d.toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }); };

  function say(m, field) {
    err.textContent = m; err.hidden = !m; if (!m) return;
    var f = field && el(field);
    if (f && f.focus) { f.focus({ preventScroll: true }); f.scrollIntoView({ behavior: 'smooth', block: 'center' }); f.after(err); }
    else { send.closest('.pa-submit').before(err); err.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
  }

  /* ---------- photos: big ones are made smaller here so phone photos always upload ---------- */
  function shrink(file) {
    return createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (b) {
      var big = Math.max(b.width, b.height), k = Math.min(1, 2000 / big);
      if (k === 1 && file.size < 1.5e6 && /^image\/(jpeg|png|webp)$/.test(file.type)) return file;
      var c = document.createElement('canvas'); c.width = Math.round(b.width * k); c.height = Math.round(b.height * k);
      var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(b, 0, 0, c.width, c.height); b.close();
      return new Promise(function (ok, no) { c.toBlob(function (o) { o ? ok(new File([o], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' })) : no(); }, 'image/jpeg', .87); });
    });
  }
  function count() { return box.querySelectorAll('.pa-photo').length; }
  function cover() { box.querySelectorAll('.pa-photo').forEach(function (p, i) { p.classList.toggle('is-cover', i === 0); }); add.hidden = count() >= S.max; }
  pick.addEventListener('change', function () {
    say('');
    Array.from(pick.files).forEach(function (f) {
      if (count() >= S.max) return say('You can add up to ' + S.max + ' photos.');
      var p = document.createElement('div'); p.className = 'pa-photo is-loading';
      p.innerHTML = '<img alt=""><button type="button" aria-label="Remove photo"><i class="fa-solid fa-xmark"></i></button>';
      box.insertBefore(p, add); busy++;
      shrink(f).then(function (o) { p._file = o; p.querySelector('img').src = URL.createObjectURL(o); p.classList.remove('is-loading'); })
        .catch(function () { p.remove(); say(f.name + ' could not be read as a photo. Try a JPG or PNG.'); })
        .finally(function () { busy--; cover(); });
    });
    pick.value = ''; cover();
  });
  box.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    var p = b.closest('.pa-photo'); if (p.dataset.saved) removed.push(p.dataset.saved);
    p.remove(); cover();
  });
  cover();

  /* ---------- dates and fee ---------- */
  function label(t) { send.textContent = t; }
  function calc() {
    if (S.ad) {
      if (S.locked) { sum.textContent = 'Your changes are checked by the admin before they are shown.'; return label('Save changes'); }
      var p = form.querySelector('[name=package_id]:checked'), start = el('start_date').value, out = document.getElementById('paEnd');
      out.textContent = '';
      if (p && start) { var d = day(start); d.setDate(d.getDate() + (+p.dataset.days) - 1); out.textContent = nice(d); }
      if (S.fee && !S.paid) { sum.innerHTML = 'Package price <b>' + money(p ? p.dataset.price : 0) + '</b>, paid securely on the next step. The admin checks the advertisement before it goes live.'; return label('Continue to payment'); }
    } else {
      var a = el('event_date').value, b = el('end_date').value, n = a ? 1 : 0;
      if (a) el('end_date').min = a;
      if (a && b && b > a) n = Math.round((day(b) - day(a)) / 864e5) + 1;
      var due = Math.max(0, (n || 1) - S.settled);
      if (S.fee && due) {
        sum.innerHTML = n ? 'Posting fee: ' + money(S.day) + ' × ' + due + ' day' + (due > 1 ? 's' : '') + (S.settled ? ' added' : '') + ' = <b>' + money(S.day * due) + '</b>, paid securely on the next step.' : 'The posting fee is ' + money(S.day) + ' for each day of the event.';
        return label('Continue to payment');
      }
    }
    sum.textContent = 'The admin checks ' + (S.ad ? 'the advertisement' : 'the event') + ' before it goes live.';
    label(S.edit && !S.draft ? 'Save changes' : 'Send for approval');
  }
  form.addEventListener('input', calc); form.addEventListener('change', calc);
  if (!S.ad) {
    var reg = document.getElementById('paReg'), regBox = document.getElementById('paRegBox');
    var showReg = function () { regBox.hidden = !reg.checked; }; reg.addEventListener('change', showReg); showReg();
    var live = function () {
      var on = +el('category_id').value === S.liveCat, i = el('live_link'); i.required = on;
      i.closest('.pa-field').querySelector('label').innerHTML = 'Live stream link ' + (on ? '<b aria-hidden="true">*</b>' : '<i>optional</i>');
    };
    el('category_id').addEventListener('change', live); live();
  }
  calc();

  /* ---------- send ---------- */
  form.addEventListener('submit', function (e) {
    e.preventDefault(); say('');
    var bad = Array.from(form.querySelectorAll('[required]')).find(function (f) { return !String(f.value).trim(); });
    if (bad) return say(bad.closest('.pa-field').querySelector('label').firstChild.textContent.trim() + ' is required.', bad.name);
    if (S.ad && !count()) return say('Add at least one photo.');
    if (busy) return say('Your photos are still being prepared. Try again in a moment.');
    var v = el('video_file');
    if (v && v.files[0] && v.files[0].size > S.videoMb * 1048576) return say('The video is larger than ' + S.videoMb + ' MB. Upload it to YouTube and paste the link instead.', 'video_file');
    var fd = new FormData(form), size = v && v.files[0] ? v.files[0].size : 0;
    box.querySelectorAll('.pa-photo').forEach(function (p) { if (p._file) { fd.append('photos[]', p._file, p._file.name); size += p._file.size; } });
    removed.forEach(function (id) { fd.append('remove_photo[]', id); });
    if (size > S.postMax * .97) return say('The photos and video are too large together. Remove some and try again.');
    var old = send.textContent; send.disabled = true; send.textContent = 'Saving…';
    fetch(location.href, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
      if (!r.ok) { send.disabled = false; send.textContent = old; return say(r.error || 'Could not save. Please try again.', r.field); }
      if (r.pay_url) { location.href = r.pay_url; return; }
      form.hidden = true; document.getElementById('paDone').hidden = false;
      var k = document.querySelector('.pa-kinds'); if (k) k.hidden = true;
      document.getElementById('paDoneText').textContent = (S.edit && !S.draft ? r.message : 'The admin checks ' + (S.ad ? 'your advertisement' : 'your event') + ' and it goes live once approved. We will notify you.') + (r.upload_error ? ' Some photos were not added: ' + r.upload_error : '');
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }).catch(function () { send.disabled = false; send.textContent = old; say('Could not reach the server. Check your connection and try again.'); });
  });
})();
