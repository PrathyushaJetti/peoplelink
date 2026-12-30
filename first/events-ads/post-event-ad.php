<?php
// Post / edit an event or an advertisement. Saved through the shared actions (events_create / ads_create ...);
// a fee, when it applies, is paid on pay-post.php before the admin checks the post.
require_once dirname(__DIR__) . '/_web.php';
web_require_login();
web_require_community();
$paAd = ($_GET['kind'] ?? $_POST['kind'] ?? 'event') === 'advertisement';
$paKind = $paAd ? 'ad' : 'event';
$paE = pl_entity($paKind);
$paId = (int)($_GET['edit'] ?? $_POST['edit_id'] ?? 0);
$paRow = $paId ? pl_api_own($paE, $paId, $webUid) : null;
if ($paId && !$paRow) { flash('Listing not found.', 'error'); header('Location: my-events-ads.php'); exit; }
if ($paRow && $paAd && $paRow['status'] === 'expired') { header('Location: pay-post.php?kind=ad&renew=1&id=' . $paId); exit; }

$paMainImg = $paAd ? 'banner' : 'image';
$paMax = (int)$paE['gallery'];
$paPhotos = $paRow ? pl_media($paE, $paId, 'image') : [];
if (!empty($paRow[$paMainImg])) array_unshift($paPhotos, ['id' => 'main', 'url' => $paRow[$paMainImg], 'thumbnail_url' => pl_thumb($paRow[$paMainImg])]);
$paFee = pl_ads_fee_on($paKind);
$paPackages = $paAd ? pl_ads_packages() : [];
$paDayFee = $paAd ? 0 : (float)(pl_event_fee()['price'] ?? 0);
$paLocked = $paAd && $paRow && !empty($paRow['approved_by']);                 // dates and package are fixed once the ad was live
$paPaid = $paRow && ($paRow['payment_status'] ?? '') === 'paid';
$paBytes = fn($v) => (int)$v * ['k' => 1024, 'm' => 1048576, 'g' => 1073741824][strtolower(substr(trim((string)$v), -1)) ?: 'm'];
$paPostMax = $paBytes(ini_get('post_max_size')) ?: 8 * 1048576;
$paVideoMb = min((int)pl_setting('ads_video_mb'), (int)floor($paBytes(ini_get('upload_max_filesize')) / 1048576), (int)floor($paPostMax / 1048576) - 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $fail = function (string $m, string $field = '') { echo json_encode(['ok' => false, 'error' => $m, 'field' => $field]); exit; };
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) $fail('The photos and video are too large together. Remove some and try again.');
    if (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) $fail('Your session expired. Please refresh the page and try again.');
    $in = array_map(fn($v) => is_string($v) ? trim($v) : $v, $_POST);
    $v = function (string $k) use (&$in) { return is_string($in[$k] ?? null) ? $in[$k] : ''; };
    $need = $paAd
        ? ['advertiser' => 'Business name', 'category_id' => 'Category', 'title' => 'Advertisement title', 'description' => 'Description', 'contact_phone' => 'Mobile number', 'city' => 'City']
        : ['category_id' => 'Event type', 'title' => 'Event title', 'organizer' => 'Hosted by', 'description' => 'Description', 'event_date' => 'Event date', 'contact_phone' => 'Mobile number'];
    foreach ($need as $k => $label) if ($v($k) === '') $fail("$label is required.", $k);
    foreach (['contact_phone' => 'mobile', 'whatsapp' => 'WhatsApp'] as $k => $label) {
        if ($v($k) === '') continue;
        $in[$k] = preg_replace('/[\s-]/', '', $v($k));
        if (!preg_match('/^(\+?91)?[6-9]\d{9}$/', $in[$k])) $fail("Enter a valid 10-digit $label number.", $k);
    }
    if ($v('link') !== '' && !preg_match('~^https?://~i', $v('link'))) $in['link'] = 'https://' . $v('link');
    if ($v('live_link') !== '' && !preg_match('~^https?://~i', $v('live_link'))) $in['live_link'] = 'https://' . $v('live_link');
    if ($v('video_link') !== '' && !pl_video_embed($v('video_link'))) $fail('Paste a YouTube video link, for example https://youtu.be/…', 'video_link');

    // photos: new ones from the picker, old ones taken off by the member
    $drop = array_map('strval', (array)($_POST['remove_photo'] ?? []));
    $kept = count(array_filter($paPhotos, fn($m) => !in_array((string)$m['id'], $drop, true)));
    $new = count(pl_files_list(['photos' => $_FILES['photos'] ?? []]));
    if ($paAd && !$kept && !$new) $fail('Add at least one photo.');
    if ($kept + $new > $paMax) $fail("You can add up to $paMax photos.");

    $keys = $paAd ? ['advertiser', 'category_id', 'title', 'description', 'video_link', 'contact_phone', 'whatsapp', 'contact_email', 'link', 'address', 'contact_person', 'start_date', 'package_id']
        : ['category_id', 'title', 'organizer', 'description', 'event_date', 'end_date', 'start_time', 'end_time', 'venue', 'city', 'live_link', 'video_link', 'contact_phone', 'contact_email'];
    $map = [];
    foreach ($keys as $k) if (array_key_exists($k, $in)) $map[$k] = $v($k);
    if ($paAd) {
        $map += ['advertiser_city' => $v('city'), 'placement' => 'Home banner'];
    } else {
        $open = !empty($in['registration_open']);
        $map += ['visibility_type' => $v('visibility_type') === 'global' ? 'global' : 'community', 'registration_open' => $open ? 1 : 0,
            'max_registrations' => $open ? $v('max_registrations') : '', 'registration_deadline' => $open ? $v('registration_deadline') : ''];
        if ($open && $v('registration_deadline') !== '' && $v('registration_deadline') > ($v('end_date') ?: $v('event_date'))) $fail('Registration must close on or before the event date.', 'registration_deadline');
    }
    if (!empty($in['remove_video'])) $map['remove_video_file'] = 1;
    if ($paRow) $map['id'] = $paId;

    $files = $_FILES;
    $video = !empty($files['video_file']['name']) ? ['video_file' => $files['video_file']] : [];
    // new post: photos go with it. Edit: photos are changed after the text is saved
    $_FILES = $paRow ? $video : $video + ($new ? ['photos' => $files['photos']] : []);
    if ($paRow && $new) foreach (pl_files_list(['photos' => $files['photos']]) as $f) if ($e = pl_upload_error($f, false, (int)pl_setting('ads_photo_mb'))) $fail($e);
    $_POST = ['csrf' => $in['csrf']];
    $r = web_call(($paAd ? 'ads' : 'events') . ($paRow ? '_update' : '_create'), $map, true);
    if (!empty($r['error'])) $fail($r['error']);
    $id = (int)($r['id'] ?? $r['item']['id'] ?? $paId);
    $warn = $r['upload_error'] ?? null;
    if ($paRow) {
        foreach ($drop as $d) {
            if ($d !== 'main') { pl_media_delete($paE, $id, (int)$d); continue; }
            pl_entity_update($paE, $id, [$paMainImg => null]); pl_delete_file($paRow[$paMainImg]);
        }
        if ($new) $warn = pl_media_add($paE, $id, ['photos' => $files['photos']], $webUid)['error'] ?? null;
    }
    echo json_encode(['ok' => true, 'message' => $r['message'] ?? 'Saved.', 'upload_error' => $warn, 'pay_url' => !empty($r['payment_required']) ? $r['payment']['pay_url'] : null]); exit;
}

$paDet = $paRow ? (json_decode((string)($paRow['details'] ?? ''), true) ?: []) : [];
$paFill = $paRow ? $paRow + $paDet : ['contact_phone' => $webUser['phone'] ?? '', 'contact_email' => str_ends_with((string)$webUser['email'], '.local') ? '' : (string)$webUser['email'], 'start_date' => date('Y-m-d'),
    'contact_person' => $webUser['name'] ?? '', 'organizer' => $webUser['name'] ?? ''];
if ($paRow && $paAd) $paFill['city'] = $paRow['advertiser_city'];
$val = fn(string $k) => h((string)($paFill[$k] ?? ''));
$paCats = pl_categories($paAd ? 'ads' : 'events');
$paLiveCat = 0; foreach ($paCats as $c) if ($c['name'] === 'Live Streaming Events') $paLiveCat = (int)$c['id'];
$paComms = (int)scalar('SELECT COUNT(*) FROM communities WHERE is_active=1');
$paPkSel = (int)($paRow['package_id'] ?? 0) ?: (int)($paPackages[0]['id'] ?? 0);
$paFrom = $paPackages ? (float)$paPackages[0]['price'] : 0;
/* one form row: label + control */
$paField = function (string $name, string $label, string $control, bool $req = false, string $help = '', string $cls = '') {
    return '<div class="pa-field ' . $cls . '"><label for="pa_' . $name . '">' . $label . ($req ? ' <b aria-hidden="true">*</b>' : ' <i>optional</i>') . '</label>' . $control . ($help !== '' ? '<small>' . $help . '</small>' : '') . '</div>';
};
$paIn = fn(string $name, string $type = 'text', string $ph = '', bool $req = false, string $more = '') =>
    '<input id="pa_' . $name . '" name="' . $name . '" type="' . $type . '" value="' . h(str_contains($type, 'time') ? substr((string)($paFill[$name] ?? ''), 0, 5) : (string)($paFill[$name] ?? '')) . '" placeholder="' . h($ph) . '"' . ($req ? ' required' : '') . ' ' . $more . '>';
include 'header.php';
?>
<link rel="stylesheet" href="ads.css?v=<?= @filemtime(__DIR__ . '/ads.css') ?>">
<main class="pa">
  <header class="pa-hero">
    <div class="pa-wrap">
      <a class="pa-back" href="events-ads-home.php"><i class="fa-solid fa-arrow-left"></i> Events and advertisements</a>
      <h1><?= $paRow ? ($paAd ? 'Edit your advertisement' : 'Edit your event') : ($paAd ? 'Post an advertisement' : 'Post an event') ?></h1>
      <p><?= $paAd ? 'Your advertisement is shown in all ' . $paComms . ' communities and in the scrolling banner on the homepage.' : 'Birthdays, anniversaries, weddings, family functions, live streams and other celebrations.' ?></p>
    </div>
  </header>

  <div class="pa-wrap pa-body">
    <?php if (!$paRow): ?>
    <nav class="pa-kinds" aria-label="What do you want to post?">
      <a href="?kind=event"<?= !$paAd ? ' class="is-on" aria-current="page"' : '' ?>><i class="fa-solid fa-cake-candles"></i><span><b>Event</b><?= $paAd ? '₹' . number_format((float)(pl_event_fee()['price'] ?? PL_EVENT_FEE)) : '₹' . number_format($paDayFee) ?> for each day</span></a>
      <a href="?kind=advertisement"<?= $paAd ? ' class="is-on" aria-current="page"' : '' ?>><i class="fa-solid fa-bullhorn"></i><span><b>Advertisement</b>from ₹<?= number_format($paAd ? $paFrom : (float)(pl_ads_packages()[0]['price'] ?? 199)) ?> a month</span></a>
    </nav>
    <?php endif; ?>

    <div class="pa-done" id="paDone" hidden>
      <i class="fa-solid fa-circle-check"></i>
      <h2 id="paDoneTitle"><?= $paRow ? 'Changes saved' : 'Sent for approval' ?></h2>
      <p id="paDoneText"></p>
      <div><a class="pa-btn" href="my-events-ads.php">View my posts</a><a class="pa-btn pa-btn--line" href="post-event-ad.php?kind=<?= $paAd ? 'advertisement' : 'event' ?>">Post another</a></div>
    </div>

    <form id="paForm" enctype="multipart/form-data" novalidate>
      <?= web_csrf_field() ?>
      <input type="hidden" name="kind" value="<?= $paAd ? 'advertisement' : 'event' ?>">
      <?php if ($paRow): ?><input type="hidden" name="edit_id" value="<?= $paId ?>"><?php endif; ?>
      <?php if ($paRow && $paRow['status'] === 'rejected' && trim((string)$paRow['rejection_reason']) !== ''): ?><p class="pa-note pa-note--warn"><b>Changes asked by the admin:</b> <?= h($paRow['rejection_reason']) ?></p><?php endif; ?>
      <p class="pa-error" id="paError" role="alert" hidden></p>

      <fieldset>
        <legend><?= $paAd ? 'Your business' : 'The event' ?></legend>
        <div class="pa-grid">
          <?php $paCatSel = '<select id="pa_category_id" name="category_id" required><option value="">Choose</option>' . implode('', array_map(fn($c) => '<option value="' . (int)$c['id'] . '"' . ((int)$c['id'] === (int)($paFill['category_id'] ?? 0) ? ' selected' : '') . '>' . h($c['name']) . '</option>', $paCats)) . '</select>'; ?>
          <?php if ($paAd): ?>
          <?= $paField('advertiser', 'Business or organisation name', $paIn('advertiser', 'text', 'e.g. Sri Sai Multispeciality Hospital', true, 'maxlength="150"'), true) ?>
          <?= $paField('category_id', 'Category', $paCatSel, true) ?>
          <?= $paField('title', 'Advertisement title', $paIn('title', 'text', 'e.g. Free health check-up camp this month', true, 'maxlength="150"'), true, '', 'is-wide') ?>
          <?= $paField('description', 'Description', '<textarea id="pa_description" name="description" rows="5" maxlength="5000" required placeholder="What you offer, timings, prices and offers">' . $val('description') . '</textarea>', true, '', 'is-wide') ?>
          <?php else: ?>
          <?= $paField('category_id', 'Event type', $paCatSel, true) ?>
          <?= $paField('organizer', 'Hosted by', $paIn('organizer', 'text', 'Family or organisation name', true, 'maxlength="150"'), true) ?>
          <?= $paField('title', 'Event title', $paIn('title', 'text', 'e.g. Ananya’s 1st birthday', true, 'maxlength="150"'), true, '', 'is-wide') ?>
          <?= $paField('description', 'Description', '<textarea id="pa_description" name="description" rows="4" maxlength="5000" required placeholder="Invitation message and anything guests should know">' . $val('description') . '</textarea>', true, '', 'is-wide') ?>
          <?php endif; ?>
        </div>
      </fieldset>

      <?php if (!$paAd): ?>
      <fieldset>
        <legend>When and where</legend>
        <div class="pa-grid pa-grid--4">
          <?php $paMin = 'min="' . date('Y-m-d') . '"'; ?>
          <?= $paField('event_date', 'Event date', $paIn('event_date', 'date', '', true, $paRow ? '' : $paMin), true) ?>
          <?= $paField('end_date', 'Last day', $paIn('end_date', 'date', '', false, $paRow ? '' : $paMin), false, 'Only if it runs for more than one day.') ?>
          <?= $paField('start_time', 'Start time', $paIn('start_time', 'time')) ?>
          <?= $paField('end_time', 'End time', $paIn('end_time', 'time')) ?>
        </div>
        <div class="pa-grid">
          <?= $paField('venue', 'Venue', $paIn('venue', 'text', 'e.g. Sri Krishna Function Hall, Dilsukhnagar', false, 'maxlength="200"')) ?>
          <?= $paField('city', 'City', $paIn('city', 'text', 'e.g. Hyderabad', false, 'maxlength="100"')) ?>
          <?= $paField('live_link', 'Live stream link', $paIn('live_link', 'text', 'YouTube, Facebook or Zoom link', false, 'inputmode="url"'), false, 'Members can watch from the event page.', 'is-wide') ?>
        </div>
      </fieldset>
      <?php endif; ?>

      <fieldset>
        <legend>Photos and video</legend>
        <p class="pa-help"><?= $paAd ? 'Posters and phone photos of any size work. The first photo is used in the homepage banner.' : 'Add the invitation card or family photos, any size. The first photo is the cover.' ?> Up to <?= $paMax ?> photos.</p>
        <div class="pa-photos" id="paPhotos">
          <?php foreach ($paPhotos as $m): ?>
          <div class="pa-photo" data-saved="<?= h($m['id']) ?>"><img src="<?= h($m['thumbnail_url'] ?: $m['url']) ?>" alt=""><button type="button" aria-label="Remove photo"><i class="fa-solid fa-xmark"></i></button></div>
          <?php endforeach; ?>
          <label class="pa-add"><i class="fa-solid fa-images"></i><b>Add photos</b><input type="file" id="paPhotoInput" accept="image/*" multiple></label>
        </div>
        <div class="pa-grid pa-gap">
          <?= $paField('video_link', 'YouTube video link', $paIn('video_link', 'text', 'https://youtu.be/…', false, 'inputmode="url"')) ?>
          <div class="pa-field"><label for="paVideo">Or upload a video <i>optional</i></label>
            <?php if (!empty($paRow['video_file'])): ?><label class="pa-check"><input type="checkbox" name="remove_video" value="1"> Remove the video uploaded earlier</label><?php endif; ?>
            <input type="file" id="paVideo" name="video_file" accept="video/mp4,video/webm,video/quicktime"><small>MP4 or WebM, up to <?= $paVideoMb ?> MB.</small></div>
        </div>
      </fieldset>

      <fieldset>
        <legend><?= $paAd ? 'Contact details' : 'Contact and guests' ?></legend>
        <div class="pa-grid">
          <?php if ($paAd): ?>
          <?= $paField('contact_person', 'Contact person', $paIn('contact_person', 'text', 'Name', false, 'maxlength="120"')) ?>
          <?= $paField('contact_phone', 'Mobile number', $paIn('contact_phone', 'tel', '10-digit number', true, 'maxlength="14" inputmode="tel"'), true, 'Shown in your advertisement so customers can call you.') ?>
          <?= $paField('whatsapp', 'WhatsApp number', $paIn('whatsapp', 'tel', '10-digit number', false, 'maxlength="14" inputmode="tel"')) ?>
          <?= $paField('contact_email', 'Email', $paIn('contact_email', 'email', 'name@example.com')) ?>
          <?= $paField('link', 'Website', $paIn('link', 'text', 'www.example.com', false, 'inputmode="url"')) ?>
          <?= $paField('city', 'City', $paIn('city', 'text', 'e.g. Vijayawada', true, 'maxlength="100"'), true) ?>
          <?= $paField('address', 'Address', $paIn('address', 'text', 'Door number, street, area', false, 'maxlength="300"'), false, '', 'is-wide') ?>
          <?php else: ?>
          <?= $paField('contact_phone', 'Mobile number', $paIn('contact_phone', 'tel', '10-digit number', true, 'maxlength="14" inputmode="tel"'), true, 'Shown on the event page so guests can call you.') ?>
          <?= $paField('contact_email', 'Email', $paIn('contact_email', 'email', 'name@example.com')) ?>
          <?php $paGlobal = ($paFill['visibility_type'] ?? '') === 'global'; ?>
          <div class="pa-field is-wide"><span class="pa-label" id="paWho">Who is this event for?</span>
            <div class="pa-pick" role="radiogroup" aria-labelledby="paWho">
              <label><input type="radio" name="visibility_type" value="community"<?= !$paGlobal ? ' checked' : '' ?>><span><b><?= h($webComm['name'] ?? 'My community') ?></b>My community</span></label>
              <label><input type="radio" name="visibility_type" value="global"<?= $paGlobal ? ' checked' : '' ?>><span><b>Everyone</b>All <?= $paComms ?> communities</span></label>
            </div>
            <small>These members are told about it. An approved event is also shown to visitors on the homepage.</small>
          </div>
          <div class="pa-field is-wide">
            <label class="pa-check"><input type="checkbox" name="registration_open" id="paReg" value="1"<?= !empty($paRow['registration_open']) ? ' checked' : '' ?>> Members can register to attend</label>
            <div class="pa-grid pa-gap" id="paRegBox" hidden>
              <?= $paField('max_registrations', 'Seats', $paIn('max_registrations', 'number', 'No limit', false, 'min="1"')) ?>
              <?= $paField('registration_deadline', 'Registration closes on', $paIn('registration_deadline', 'date')) ?>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </fieldset>

      <?php if ($paAd): ?>
      <fieldset>
        <legend>Package and dates</legend>
        <?php if ($paLocked): ?>
        <p class="pa-note">This advertisement runs from <b><?= date('d M Y', strtotime((string)$paRow['start_date'])) ?></b> to <b><?= date('d M Y', strtotime((string)$paRow['end_date'])) ?></b>. To run it longer, use Renew in My posts.</p>
        <?php else: ?>
          <?php if (!$paFee): ?><p class="pa-note">Online payment is not switched on yet, so your advertisement runs free for the first package below. Longer packages open once payment starts.</p>
          <?php elseif ($paPaid): ?><p class="pa-note">This advertisement is paid. You can still change the start date.</p><?php endif; ?>
          <div class="pa-packs" role="radiogroup" aria-label="Advertisement package">
            <?php foreach ($paPackages as $i => $p): $off = !$paFee ? $i > 0 : ($paPaid && (int)$p['id'] !== $paPkSel); ?>
            <label class="pa-pack<?= $off ? ' is-off' : '' ?>"><input type="radio" name="package_id" value="<?= (int)$p['id'] ?>" data-days="<?= (int)$p['validity_days'] ?>" data-price="<?= (float)$p['price'] ?>"<?= $off ? ' disabled' : '' ?><?= !$off && (!$paFee || (int)$p['id'] === $paPkSel) ? ' checked' : '' ?>>
              <span><b><?= h($p['name']) ?></b><em>₹<?= number_format((float)$p['price']) ?></em><small><?= $p['validity_days'] > 45 ? '₹' . number_format($p['price'] / ($p['validity_days'] / 30.4)) . ' a month' : (int)$p['validity_days'] . ' days' ?></small></span></label>
            <?php endforeach; ?>
          </div>
          <div class="pa-grid pa-gap">
            <?= $paField('start_date', 'Start date', $paIn('start_date', 'date', '', true, 'min="' . min(date('Y-m-d'), (string)($paRow['start_date'] ?? date('Y-m-d'))) . '"'), true, 'If it is approved later than this, the full period starts from the approval day.') ?>
            <div class="pa-field"><span class="pa-label">Runs until</span><output id="paEnd" class="pa-out"></output></div>
          </div>
        <?php endif; ?>
      </fieldset>
      <?php endif; ?>

      <div class="pa-submit">
        <p id="paSum"></p>
        <div><a class="pa-btn pa-btn--line" href="my-events-ads.php">Cancel</a><button class="pa-btn" id="paSend"></button></div>
      </div>
    </form>
  </div>
</main>
<script>
window.PA = <?= json_encode(['ad' => $paAd, 'edit' => (bool)$paRow, 'draft' => ($paRow['status'] ?? '') === 'draft', 'fee' => $paFee, 'paid' => $paPaid, 'locked' => $paLocked, 'day' => $paDayFee, 'maxDays' => PL_EVENT_MAX_DAYS,
    'settled' => $paRow && !$paAd ? max((int)$paRow['paid_days'], pl_event_due_days($paRow) ? 0 : pl_event_days($paRow['event_date'], $paRow['end_date'])) : 0,
    'max' => $paMax, 'photoMb' => (int)pl_setting('ads_photo_mb'), 'videoMb' => $paVideoMb, 'postMax' => $paPostMax, 'liveCat' => $paLiveCat], JSON_HEX_TAG) ?>;
</script>
<script src="post-event-ad.js?v=<?= @filemtime(__DIR__ . '/post-event-ad.js') ?>" defer></script>
<?php include 'footer.php'; ?>
