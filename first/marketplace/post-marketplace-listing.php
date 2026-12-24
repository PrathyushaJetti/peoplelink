<?php
// Post / Edit Marketplace Listing (live: marketplace_create / marketplace_update, photos uploaded to the listing gallery)
require_once dirname(__DIR__) . '/_web.php';
web_require_login();
web_require_community();
$E = pl_entity('mp_listing');
$pmEditId = (int)($_GET['edit'] ?? $_POST['edit_id'] ?? 0);
$pmEdit = $pmEditId ? pl_api_own($E, $pmEditId, $webUid) : null;
if ($pmEditId && !$pmEdit) { flash('Listing not found.', 'error'); header('Location: my-marketplace-listings.php'); exit; }

/* categories, subcategories and their fields all come from the admin panel */
$pmCats = pl_categories('marketplace');
$pmCatIds = []; $pmSubs = [];
foreach ($pmCats as $c) { $pmCatIds[(int)$c['id']] = $c['name']; foreach ($c['subcategories'] as $s) $pmSubs[(int)$c['id']][] = ['id' => (int)$s['id'], 'name' => $s['name']]; }
function pm_cat_icon(array $c): string {
    if (!empty($c['icon'])) return $c['icon'];
    $n = strtolower($c['name']);
    foreach (['propert' => 'fa-home', 'car' => 'fa-car', 'bike' => 'fa-motorcycle', 'electron' => 'fa-laptop', 'furnit' => 'fa-couch', 'fashion' => 'fa-tshirt',
        'book' => 'fa-book', 'sport' => 'fa-futbol', 'service' => 'fa-tools', 'product' => 'fa-shopping-bag'] as $k => $i) if (str_contains($n, $k)) return $i;
    return 'fa-ellipsis-h';
}
pl_mp_seed_fields();
$pmFields = [];
foreach (rows('SELECT * FROM marketplace_category_fields WHERE is_active=1 ORDER BY sort_order, id') as $f) $pmFields[(int)$f['category_id']][] = pl_mp_field_out($f);

// condition only matters for goods, not for property or services
$pmNoCondition = [];
foreach ($pmCatIds as $id => $name) { $n = strtolower($name); if (str_contains($n, 'propert') || str_contains($n, 'service')) $pmNoCondition[] = $id; }
// the short form shows only the fields the admin marked as required for each category
$pmReq = [];
foreach ($pmFields as $cid => $list) foreach ($list as $f) if ($f['required']) $pmReq[$cid][] = $f;
$pmMaxPhotos = (int)($E['gallery'] ?: 10);
$pmPhotos = $pmEdit ? pl_media($E, $pmEditId, 'image') : [];
$pmFeeDue = pl_mp_fee_on() && (!$pmEdit || ($pmEdit['payment_status'] ?? '') === 'pending');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $fail = function (string $m) { echo json_encode(['ok' => false, 'error' => $m]); exit; };
    if (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) $fail('Your session expired. Please refresh the page and try again.');
    $in = array_map(fn($v) => is_string($v) ? trim($v) : $v, $_POST);
    $catId = (int)($in['category'] ?? 0);
    if (!isset($pmCatIds[$catId])) $fail('Please choose a category.');
    foreach (['title' => 'Listing title', 'price' => 'Price', 'short_description' => 'Short description', 'description' => 'Detailed description', 'location' => 'Location', 'mobile' => 'Contact number'] as $k => $label)
        if (($in[$k] ?? '') === '') $fail("$label is required.");
    $price = preg_replace('/[^\d.]/', '', (string)$in['price']);
    if ($price === '' || !is_numeric($price)) $fail('Enter the price in numbers.');
    $mobile = preg_replace('/[\s-]/', '', (string)$in['mobile']);
    if (!preg_match('/^(\+91)?[6-9]\d{9}$/', $mobile)) $fail('Enter a valid 10-digit mobile number.');
    $cond = (string)($in['condition'] ?? '');
    if (!in_array($catId, $pmNoCondition, true) && !in_array($cond, PL_MP_CONDITIONS, true)) $fail('Please choose the condition.');

    // photos: new ones from the picker, old ones the user removed
    $remove = array_map('intval', (array)($_POST['remove_photo'] ?? []));
    $kept = array_filter($pmPhotos, fn($m) => !in_array($m['id'], $remove, true));
    $newCount = count(pl_files_list(['photos' => $_FILES['photos'] ?? []]));
    if (!$kept && !$newCount) $fail('Add at least one photo.');
    if (count($kept) + $newCount > $pmMaxPhotos) $fail("You can add up to $pmMaxPhotos photos.");

    // "Kukatpally, Hyderabad" -> area + city; one word -> city
    $place = array_values(array_filter(array_map('trim', explode(',', (string)$in['location']))));
    $city = count($place) > 1 ? end($place) : ($place[0] ?? '');
    $area = count($place) > 1 ? implode(', ', array_slice($place, 0, -1)) : '';
    $map = [
        'category_id' => $catId, 'title' => $in['title'], 'description' => $in['short_description'] . "\n\n" . $in['description'],
        'listing_type' => str_contains(strtolower($pmCatIds[$catId]), 'service') ? 'Service' : 'Sell',
        'price' => $price, 'item_condition' => in_array($catId, $pmNoCondition, true) ? 'Not applicable' : $cond,
        'location' => $area, 'city' => $city, 'phone' => $mobile,
        'contact_name' => $pmEdit['contact_name'] ?? ($webUser['name'] ?? ''),
    ];
    if (!$pmEdit) $map['visibility_type'] = 'global'; // marketplace listings are open to everyone
    if ($pmEdit && (int)$pmEdit['category_id'] !== $catId) $map['subcategory_id'] = '';
    foreach ($pmReq[$catId] ?? [] as $f) $map[$f['key']] = is_string($in[$f['key']] ?? null) ? $in[$f['key']] : '';
    if ($pmEdit) { $map['id'] = $pmEditId; if ($pmEdit['status'] === 'draft') $map['submit_draft'] = 1; }

    $files = $_FILES; $_FILES = []; // photos are added after the listing is saved
    $_POST = ['csrf' => $in['csrf']];
    $r = web_call($pmEdit ? 'marketplace_update' : 'marketplace_create', $map + ['csrf' => $in['csrf']], true);
    $_FILES = $files;
    if (!empty($r['error'])) $fail($r['error']);
    $id = (int)($r['id'] ?? $r['item']['id'] ?? $pmEditId);
    foreach ($remove as $mid) if ($pmEdit) pl_media_delete($E, $id, $mid);
    $up = $newCount ? pl_media_add($E, $id, ['photos' => $_FILES['photos']], $webUid) : [];
    echo json_encode(['ok' => true, 'id' => $id, 'edit' => (bool)$pmEdit, 'message' => $r['message'] ?? 'Saved.', 'upload_error' => $up['error'] ?? null,
        'pay_url' => !empty($r['payment_required']) ? $r['payment']['pay_url'] : null]); exit;
}

// values for the form when editing
$pmFill = ['mobile' => $webUser['phone'] ?? ''];
if ($pmEdit) {
    $d = json_decode((string)($pmEdit['details'] ?? ''), true) ?: [];
    $parts = preg_split('/\n\s*\n/', (string)$pmEdit['description'], 2);
    $cond = '';
    foreach (PL_MP_CONDITIONS as $c) if (strcasecmp($c, (string)$pmEdit['item_condition']) === 0) $cond = $c;
    $pmFill = $d + [
        'category' => (string)(int)$pmEdit['category_id'], 'title' => $pmEdit['title'],
        'short_description' => count($parts) > 1 ? $parts[0] : '', 'description' => count($parts) > 1 ? $parts[1] : ($parts[0] ?? ''),
        'price' => $pmEdit['price'] !== null ? (string)(0 + $pmEdit['price']) : '', 'condition' => $cond,
        'location' => trim(implode(', ', array_filter([$pmEdit['location'], $pmEdit['city']])), ', '), 'mobile' => $pmEdit['phone'],
    ];
}
$pmV = fn($k) => e((string)($pmFill[$k] ?? ''));
include 'header.php'; ?>

<main class="pl-post-page pm-short">

    <section class="pl-post-hero">
        <div class="pl-post-container">
            <div class="pl-post-breadcrumb">
                <a href="marketplace-home.php">Marketplace</a>
                <i class="fas fa-chevron-right"></i>
                <span><?= $pmEdit ? 'Edit Listing' : 'Post a Listing' ?></span>
            </div>
            <div class="pl-post-hero-content">
                <div>
                    <span class="pl-post-eyebrow">PEOPLELINK MARKETPLACE</span>
                    <h1><?= $pmEdit ? 'Edit your listing' : 'Post a listing' ?></h1>
                    <p>Sell a product, property or vehicle, or offer a service. It takes about two minutes.</p>
                </div>
                <div class="pl-post-hero-icon"><i class="fas fa-store"></i></div>
            </div>
        </div>
    </section>

    <section class="pl-post-main">
        <div class="pl-post-container pm-wrap">

            <div class="pm-done" id="pmDone" hidden>
                <span class="pm-done-icon"><i class="fas fa-check"></i></span>
                <h2 id="pmDoneTitle">Listing submitted</h2>
                <p id="pmDoneText">Your listing is sent to the admin for approval and goes live once approved.</p>
                <div class="pm-done-actions"><a class="pl-post-btn pl-post-draft-btn" href="post-marketplace-listing.php">Post another listing</a><a class="pl-post-btn pl-post-submit-btn" href="my-marketplace-listings.php">View my listings</a></div>
            </div>

            <form id="pmShortForm" enctype="multipart/form-data" novalidate>
                <?= web_csrf_field() ?>
                <?php if ($pmEdit): ?><input type="hidden" name="edit_id" value="<?= (int)$pmEditId ?>"><?php endif; ?>
                <div class="pm-error" id="pmError" role="alert" hidden></div>

                <section class="pl-post-card">
                    <div class="pl-post-section-heading">
                        <span class="pl-post-section-icon"><i class="fas fa-file-alt"></i></span>
                        <div><h2>Listing details</h2><p>What you are selling and the price.</p></div>
                    </div>
                    <div class="pl-post-form-grid">
                        <div class="pl-post-field pl-post-full">
                            <label for="pmTitle">Listing Title <span>*</span></label>
                            <input type="text" id="pmTitle" name="title" maxlength="150" required placeholder="e.g. Honda Activa 2021, 2 BHK flat for rent" value="<?= $pmV('title') ?>">
                        </div>
                        <div class="pl-post-field">
                            <label for="pmCategory">Category <span>*</span></label>
                            <select id="pmCategory" name="category" required>
                                <option value="">Choose a category</option>
                                <?php foreach ($pmCats as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (string)(int)$c['id'] === ($pmFill['category'] ?? '') ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="pl-post-field">
                            <label for="pmPrice">Price (₹) <span>*</span></label>
                            <div class="pl-post-price-input"><span>₹</span><input type="number" id="pmPrice" name="price" min="0" step="1" inputmode="numeric" required placeholder="Enter price" value="<?= $pmV('price') ?>"></div>
                        </div>
                        <div class="pl-post-field" id="pmConditionField">
                            <label for="pmCondition">Condition <span>*</span></label>
                            <select id="pmCondition" name="condition">
                                <option value="">Choose condition</option>
                                <?php foreach (PL_MP_CONDITIONS as $c): if ($c === 'Not applicable') continue; ?><option<?= $c === ($pmFill['condition'] ?? '') ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <!-- fields for the chosen category (Admin > Marketplace > Category Fields, required ones) -->
                    <div class="pm-cat-fields" id="pmCatFields" hidden>
                        <h3 id="pmCatTitle">Details</h3>
                        <div class="pl-post-form-grid" id="pmCatGrid"></div>
                    </div>
                    <div class="pl-post-form-grid pm-desc">
                        <div class="pl-post-field pl-post-full">
                            <label for="pmShort">Short Description <span>*</span></label>
                            <input type="text" id="pmShort" name="short_description" maxlength="250" required placeholder="One line about the item, e.g. Single owner, well maintained" value="<?= $pmV('short_description') ?>">
                        </div>
                        <div class="pl-post-field pl-post-full">
                            <label for="pmDesc">Detailed Description <span>*</span></label>
                            <textarea id="pmDesc" name="description" rows="5" maxlength="5000" required placeholder="Features, age, reason for selling and anything a buyer should know"><?= $pmV('description') ?></textarea>
                        </div>
                    </div>
                </section>

                <section class="pl-post-card">
                    <div class="pl-post-section-heading">
                        <span class="pl-post-section-icon"><i class="fas fa-map-marker-alt"></i></span>
                        <div><h2>Location and contact</h2><p>Where the item is and how buyers can call you.</p></div>
                    </div>
                    <div class="pl-post-form-grid">
                        <div class="pl-post-field">
                            <label for="pmLocation">Location <span>*</span></label>
                            <input type="text" id="pmLocation" name="location" maxlength="150" required placeholder="Area, City (e.g. Kukatpally, Hyderabad)" value="<?= $pmV('location') ?>">
                        </div>
                        <div class="pl-post-field">
                            <label for="pmMobile">Contact Number <span>*</span></label>
                            <input type="tel" id="pmMobile" name="mobile" maxlength="14" inputmode="numeric" autocomplete="tel" required placeholder="10-digit mobile number" value="<?= $pmV('mobile') ?>">
                        </div>
                    </div>
                </section>

                <section class="pl-post-card">
                    <div class="pl-post-section-heading">
                        <span class="pl-post-section-icon"><i class="fas fa-images"></i></span>
                        <div><h2>Photos <span class="pm-req">*</span></h2><p>Add up to <?= $pmMaxPhotos ?> photos. The first photo is the cover.</p></div>
                    </div>
                    <div class="pm-photos" id="pmPhotos">
                        <?php foreach ($pmPhotos as $m): ?>
                        <div class="pm-photo is-saved" data-saved="<?= (int)$m['id'] ?>"><img src="<?= e($m['thumbnail_url'] ?: $m['url']) ?>" alt=""><button type="button" class="pm-photo-x" aria-label="Remove photo"><i class="fas fa-times"></i></button></div>
                        <?php endforeach; ?>
                        <label class="pm-photo-add" for="pmPhotoInput">
                            <i class="fas fa-camera"></i><strong>Add photos</strong><small>JPG, PNG or WebP · up to 5 MB each</small>
                            <input type="file" id="pmPhotoInput" accept="image/jpeg,image/png,image/webp" multiple>
                        </label>
                    </div>
                </section>

                <div class="pl-post-action-bar pm-actions">
                    <div class="pl-post-action-info"><i class="fas fa-shield-alt"></i><span><?= $pmFeeDue ? 'Listing fee ₹' . number_format(pl_mp_fee_amount()) . ', paid securely on the next step. The admin checks the listing before it goes live.' : 'Your listing is checked by the admin before it goes live.' ?></span></div>
                    <div class="pl-post-action-buttons">
                        <a class="pl-post-btn pl-post-draft-btn" href="my-marketplace-listings.php">Cancel</a>
                        <button type="submit" class="pl-post-btn pl-post-submit-btn" id="pmSubmit"><i class="fas fa-paper-plane"></i> <?= $pmEdit && $pmEdit['status'] !== 'draft' ? 'Save Changes' : 'Submit Listing' ?></button>
                    </div>
                </div>
            </form>
        </div>
    </section>
</main>

<script>
(function () {
  var form = document.getElementById('pmShortForm'); if (!form) return;
  var REQ = <?= json_encode((object)$pmReq, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var NO_COND = <?= json_encode(array_map('strval', $pmNoCondition)) ?>;
  var FILL = <?= json_encode((object)$pmFill, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var MAX = <?= $pmMaxPhotos ?>;
  var cat = document.getElementById('pmCategory'), grid = document.getElementById('pmCatGrid'), box = document.getElementById('pmCatFields');
  var condField = document.getElementById('pmConditionField'), err = document.getElementById('pmError');
  var photos = document.getElementById('pmPhotos'), input = document.getElementById('pmPhotoInput'), addBox = photos.querySelector('.pm-photo-add');
  var picked = [], removed = [];

  function field(f) {
    var w = document.createElement('div'); w.className = 'pl-post-field' + (f.type === 'textarea' ? ' pl-post-full' : '');
    var id = 'pmF_' + f.key, l = document.createElement('label'); l.htmlFor = id; l.innerHTML = '<span></span>'; l.prepend(f.label + ' '); l.querySelector('span').textContent = '*';
    var el, v = grid.dataset[f.key] || FILL[f.key] || '';
    if (f.type === 'select' || f.type === 'yesno') {
      el = document.createElement('select'); el.appendChild(new Option('Choose ' + f.label.toLowerCase(), ''));
      (f.options || []).forEach(function (o) { el.appendChild(new Option(o, o, false, String(o).toLowerCase() === String(v).toLowerCase())); });
    } else if (f.type === 'textarea') { el = document.createElement('textarea'); el.rows = 3; el.value = v; }
    else { el = document.createElement('input'); el.type = f.type === 'number' ? 'number' : (f.type === 'date' ? 'date' : 'text'); if (f.type === 'number') el.min = '0'; el.value = v; el.placeholder = f.placeholder || ('Enter ' + f.label.toLowerCase()); }
    el.id = id; el.name = f.key; el.required = true;
    el.addEventListener('input', function () { grid.dataset[f.key] = el.value; });
    w.append(l, el); return w;
  }
  function showCat() {
    var c = cat.value, list = REQ[c] || [];
    grid.replaceChildren(); list.forEach(function (f) { grid.appendChild(field(f)); });
    box.hidden = !list.length;
    document.getElementById('pmCatTitle').textContent = (cat.options[cat.selectedIndex].text || '') + ' details';
    var noCond = !c || NO_COND.indexOf(c) !== -1;
    condField.hidden = noCond; document.getElementById('pmCondition').required = !noCond;
  }
  cat.addEventListener('change', showCat); showCat();

  function count() { return photos.querySelectorAll('.pm-photo').length; }
  function drawCover() { photos.querySelectorAll('.pm-photo').forEach(function (p, i) { p.classList.toggle('is-cover', i === 0); }); addBox.hidden = count() >= MAX; }
  photos.addEventListener('click', function (ev) {
    var x = ev.target.closest('.pm-photo-x'); if (!x) return;
    var p = x.closest('.pm-photo');
    if (p.dataset.saved) removed.push(p.dataset.saved); else picked = picked.filter(function (f) { return f !== p._file; });
    if (p._url) URL.revokeObjectURL(p._url);
    p.remove(); drawCover();
  });
  input.addEventListener('change', function () {
    Array.from(input.files).forEach(function (f) {
      if (count() >= MAX) { say('You can add up to ' + MAX + ' photos.'); return; }
      if (['image/jpeg', 'image/png', 'image/webp'].indexOf(f.type) === -1) { say(f.name + ' is not a JPG, PNG or WebP image.'); return; }
      if (f.size > 5 * 1048576) { say(f.name + ' is larger than 5 MB.'); return; }
      var p = document.createElement('div'); p.className = 'pm-photo'; p._file = f; p._url = URL.createObjectURL(f);
      p.innerHTML = '<img alt=""><button type="button" class="pm-photo-x" aria-label="Remove photo"><i class="fas fa-times"></i></button>';
      p.querySelector('img').src = p._url; photos.insertBefore(p, addBox); picked.push(f);
    });
    input.value = ''; drawCover();
  });
  drawCover();

  function say(m) { err.textContent = m; err.hidden = !m; if (m) err.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
  form.addEventListener('submit', function (ev) {
    ev.preventDefault(); say('');
    var bad = Array.from(form.querySelectorAll('[required]')).find(function (el) { return !el.closest('[hidden]') && !String(el.value).trim(); });
    if (bad) { var l = form.querySelector('label[for="' + bad.id + '"]'); say((l ? l.firstChild.textContent.trim() : 'This field') + ' is required.'); bad.focus(); return; }
    if (!count()) { say('Add at least one photo.'); return; }
    var fd = new FormData(form);
    picked.forEach(function (f) { fd.append('photos[]', f, f.name); });
    removed.forEach(function (id) { fd.append('remove_photo[]', id); });
    var b = document.getElementById('pmSubmit'), html = b.innerHTML; b.disabled = true; b.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    fetch(location.href, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
      if (!r.ok) { say(r.error || 'Could not save. Please try again.'); b.disabled = false; b.innerHTML = html; return; }
      if (r.pay_url) { location.href = r.pay_url; return; }
      form.hidden = true; var d = document.getElementById('pmDone'); d.hidden = false;
      if (r.edit) { document.getElementById('pmDoneTitle').textContent = 'Listing updated'; document.getElementById('pmDoneText').textContent = r.message || 'Your changes are saved.'; }
      if (r.upload_error) document.getElementById('pmDoneText').textContent += ' Some photos were not added: ' + r.upload_error;
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }).catch(function () { say('Could not reach the server. Please check your connection and try again.'); b.disabled = false; b.innerHTML = html; });
  });
})();
</script>
<?php include 'footer.php'; ?>
