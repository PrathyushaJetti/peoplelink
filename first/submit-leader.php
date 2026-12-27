<?php
// Submit Leadership Profile: a member sends a leader's photo and details (leaders_create / leaders_update).
// The admin approves it in Admin -> Leadership before it shows on Community Leadership.
require_once __DIR__ . '/_web.php';
web_require_login();
web_require_community();
$E = pl_entity('community_leader');
$slLevels = pl_opts($E['fields']['leader_level']);
$slEditId = (int)($_GET['edit'] ?? $_POST['edit_id'] ?? 0);
$slEdit = $slEditId ? pl_api_own($E, $slEditId, $webUid) : null;
if ($slEditId && !$slEdit) { flash('This profile cannot be edited.', 'error'); header('Location: submit-leader.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = 'submit-leader.php' . ($slEdit ? '?edit=' . $slEditId : '');
    if (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) { flash('Your session expired. Please try again.', 'error'); header('Location: ' . $back); exit; }
    $in = [];
    foreach (['name', 'leadership_role', 'leader_level', 'organisation', 'city', 'region', 'phone', 'email', 'short_profile'] as $k) $in[$k] = trim((string)($_POST[$k] ?? ''));
    $in['phone'] = preg_replace('/[\s-]/', '', $in['phone']);
    $in['show_contact'] = !empty($_POST['show_contact']) ? 1 : 0;
    $photo = $_FILES['photo'] ?? null;
    $hasPhoto = $photo && ($photo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
    $err = null;
    if ($in['name'] === '') $err = 'Leader name is required.';
    elseif ($in['leadership_role'] === '') $err = 'Designation is required, for example District President.';
    elseif (!in_array($in['leader_level'], $slLevels, true)) $err = 'Choose the leadership level.';
    elseif ($in['city'] === '' || $in['region'] === '') $err = 'Enter the city and the state or region.';
    elseif (!preg_match('/^(\+91)?[6-9]\d{9}$/', $in['phone'])) $err = 'Enter a valid 10-digit mobile number.';
    elseif ($in['email'] !== '' && !filter_var($in['email'], FILTER_VALIDATE_EMAIL)) $err = 'Enter a valid email address.';
    elseif (mb_strlen($in['short_profile']) < 20) $err = 'Write a short profile of at least 20 characters.';
    elseif (!$hasPhoto && empty($slEdit['photo'])) $err = 'Upload the leader\'s photo.';
    elseif ($hasPhoto && !in_array(strtolower(pathinfo((string)$photo['name'], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true)) $err = 'The photo must be a JPG, PNG or WEBP image.';
    if (!$err) {
        $params = $in + ($slEdit ? ['id' => $slEditId] : []);
        $save = $_FILES; $_FILES = $hasPhoto ? ['photo' => $photo] : []; $_POST = [];
        $r = web_call($slEdit ? 'leaders_update' : 'leaders_create', $params, true);
        $_FILES = $save;
        $err = $r['error'] ?? null;
    }
    if ($err) { flash($err, 'error'); $_SESSION['sl_old'] = $in; header('Location: ' . $back); exit; }
    flash($slEdit ? 'Your changes are saved and sent to the admin for approval.' : 'Thank you. The leadership profile is sent to the admin and will appear once it is approved.', 'success');
    header('Location: submit-leader.php#my-profiles'); exit;
}

$slOld = $_SESSION['sl_old'] ?? ($slEdit ?: ['phone' => $webUser['phone'] ?? '', 'email' => $webUser['email'] ?? '', 'show_contact' => 1]); unset($_SESSION['sl_old']);
$v = fn($k) => h((string)($slOld[$k] ?? ''));
$slMine = web_call('leaders_my', [])['items'] ?? [];
$slStatus = ['pending' => ['Waiting for approval', 'is-wait'], 'approved' => ['Live on Community Leadership', 'is-live'], 'rejected' => ['Not approved', 'is-no']];
include('header.php'); ?>
<?= web_flash_html() ?>

<main class="sl">
    <section class="sl-hero">
        <div class="sl-wrap">
            <a href="community-leadership.php" class="sl-back">← Community Leadership</a>
            <h1><?= $slEdit ? 'Edit leadership profile' : 'Submit a leadership profile' ?></h1>
            <p>Add a leader or representative of <?= h($webComm['name'] ?? 'your community') ?>. The admin checks every profile before it is shown to members.</p>
        </div>
    </section>

    <section class="sl-body">
        <div class="sl-wrap">
            <form action="submit-leader.php" method="POST" enctype="multipart/form-data" id="slForm" novalidate>
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <?php if ($slEdit): ?><input type="hidden" name="edit_id" value="<?= $slEditId ?>"><?php endif; ?>
                <?php if ($slEdit && $slEdit['status'] === 'rejected' && !empty($slEdit['rejection_reason'])): ?>
                <div class="sl-note"><strong>The admin did not approve this profile.</strong> <?= h($slEdit['rejection_reason']) ?> Update the details and send it again.</div>
                <?php endif; ?>

                <div class="sl-card">
                    <h2>Leader details</h2>
                    <div class="sl-top">
                        <label class="sl-photo" for="photo">
                            <img id="slPreview" src="<?= h($slOld['photo'] ?? '') ?>" alt=""<?= empty($slOld['photo']) ? ' hidden' : '' ?>>
                            <span id="slPhotoEmpty"<?= empty($slOld['photo']) ? '' : ' hidden' ?>><i class="bi bi-person-bounding-box"></i>Leader photo <b>*</b></span>
                            <em><?= empty($slOld['photo']) ? 'Upload photo' : 'Change photo' ?></em>
                            <input type="file" name="photo" id="photo" accept=".jpg,.jpeg,.png,.webp">
                        </label>
                        <div class="sl-grid">
                            <div class="sl-field sl-full"><label for="name">Full name <b>*</b></label><input type="text" id="name" name="name" maxlength="150" required value="<?= $v('name') ?>" placeholder="e.g. K. Venkata Rao"></div>
                            <div class="sl-field"><label for="leadership_role">Designation <b>*</b></label><input type="text" id="leadership_role" name="leadership_role" maxlength="150" required value="<?= $v('leadership_role') ?>" placeholder="e.g. District President"></div>
                            <div class="sl-field"><label for="leader_level">Leadership level <b>*</b></label><select id="leader_level" name="leader_level" required><option value="">Choose level</option><?php foreach ($slLevels as $o): ?><option<?= ($slOld['leader_level'] ?? '') === $o ? ' selected' : '' ?>><?= h($o) ?></option><?php endforeach; ?></select></div>
                            <div class="sl-field"><label>Community</label><input type="text" value="<?= h($webComm['name'] ?? '') ?>" disabled></div>
                            <div class="sl-field"><label for="organisation">Organisation / committee</label><input type="text" id="organisation" name="organisation" maxlength="150" value="<?= $v('organisation') ?>" placeholder="Optional"></div>
                        </div>
                    </div>
                    <p class="sl-hint">Photo: JPG, PNG or WEBP, up to <?= (int)pl_setting('max_upload_mb') ?> MB. A clear face photo works best.</p>
                </div>

                <div class="sl-card">
                    <h2>Location and contact</h2>
                    <div class="sl-grid">
                        <div class="sl-field"><label for="city">City / town <b>*</b></label><input type="text" id="city" name="city" maxlength="100" required value="<?= $v('city') ?>" placeholder="e.g. Guntur"></div>
                        <div class="sl-field"><label for="region">State / region <b>*</b></label><input type="text" id="region" name="region" maxlength="100" required value="<?= $v('region') ?>" placeholder="e.g. Andhra Pradesh"></div>
                        <div class="sl-field"><label for="phone">Mobile number <b>*</b></label><input type="tel" id="phone" name="phone" maxlength="13" inputmode="numeric" required value="<?= $v('phone') ?>" placeholder="10-digit mobile number"></div>
                        <div class="sl-field"><label for="email">Email</label><input type="email" id="email" name="email" maxlength="150" value="<?= $v('email') ?>" placeholder="Optional"></div>
                    </div>
                    <label class="sl-check"><input type="checkbox" name="show_contact" value="1"<?= !empty($slOld['show_contact']) ? ' checked' : '' ?>> Show the mobile number and email to logged-in members</label>
                </div>

                <div class="sl-card">
                    <h2>Profile description <b>*</b></h2>
                    <textarea id="short_profile" name="short_profile" rows="5" maxlength="1500" required placeholder="Responsibilities, years of service and work done for the community"><?= $v('short_profile') ?></textarea>
                </div>

                <p class="sl-error" id="slError" role="alert" hidden></p>
                <div class="sl-actions">
                    <p><i class="bi bi-shield-check"></i> Profiles are published only after admin approval.</p>
                    <a href="community-leadership.php" class="sl-btn sl-btn-soft">Cancel</a>
                    <button type="submit" class="sl-btn" id="slSubmit"><?= $slEdit ? 'Save changes' : 'Submit profile' ?></button>
                </div>
            </form>

            <?php if ($slMine): ?>
            <div class="sl-card" id="my-profiles">
                <h2>Profiles you submitted</h2>
                <ul class="sl-mine">
                    <?php foreach ($slMine as $m): [$lab, $cls] = $slStatus[$m['status']] ?? [ucfirst((string)$m['status']), 'is-wait']; ?>
                    <li>
                        <img src="<?= h($m['photo'] ?: '/peoplelink/first/marketplace/images/no-photo.svg') ?>" alt="">
                        <div><strong><?= h($m['name']) ?></strong><span><?= h($m['leadership_role']) ?><?= !empty($m['leader_level']) ? ' · ' . h($m['leader_level']) : '' ?></span></div>
                        <em class="<?= $cls ?>"><?= h($lab) ?></em>
                        <?php if ($m['status'] === 'approved'): ?><a href="community-leadership.php?id=<?= (int)$m['id'] ?>#leader-profile">View</a><?php endif; ?>
                        <a href="submit-leader.php?edit=<?= (int)$m['id'] ?>">Edit</a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </section>
</main>
<style>
.sl { background: #f4f7fb; font-family: Inter, sans-serif; }
.sl-wrap { max-width: 880px; margin: 0 auto; padding: 0 20px; }
.sl-hero { background: linear-gradient(120deg, #092B4C, #07579D); color: #fff; padding: 34px 0 30px; }
.sl-back { display: inline-flex; padding: 8px 14px; border-radius: 8px; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.35); color: #fff; text-decoration: none; font: 600 14px Inter, sans-serif; }
.sl-back:hover { background: rgba(255,255,255,.24); color: #fff; }
.sl-hero h1 { margin: 12px 0 6px; font: 800 30px Manrope, sans-serif; color: #fff; }
.sl-hero p { margin: 0; color: #dbeafe; font-size: 15px; max-width: 640px; }
.sl-body { padding: 28px 0 56px; }
.sl-card { background: #fff; border: 1px solid #e2eaf2; border-radius: 16px; padding: 22px; margin-bottom: 16px; }
.sl-card h2 { margin: 0 0 16px; font: 800 19px Manrope, sans-serif; color: #092B4C; }
.sl-card h2 b, .sl-field label b, .sl-photo b { color: #b91c1c; }
.sl-top { display: grid; grid-template-columns: 170px 1fr; gap: 20px; align-items: start; }
.sl-photo { position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; aspect-ratio: 1; border: 2px dashed #b9cde0; border-radius: 16px; background: #f6faff; cursor: pointer; overflow: hidden; text-align: center; color: #425d70; font: 600 13px Inter, sans-serif; }
.sl-photo:focus-within { outline: 2px solid #07579D; outline-offset: 2px; }
.sl-photo img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.sl-photo img[hidden], .sl-photo span[hidden] { display: none; }
.sl-photo span { display: flex; flex-direction: column; align-items: center; gap: 6px; }
.sl-photo span i { font-size: 34px; color: #07579D; }
.sl-photo em { position: relative; z-index: 1; margin-top: auto; margin-bottom: 10px; padding: 6px 14px; border-radius: 8px; background: #07579D; color: #fff; font-style: normal; font-size: 12.5px; }
.sl-photo input { position: absolute; width: 1px; height: 1px; opacity: 0; }
.sl-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.sl-full { grid-column: 1 / -1; }
.sl-field label { display: block; margin-bottom: 6px; font: 700 13px Inter, sans-serif; color: #092B4C; }
.sl-field input, .sl-field select, .sl-card textarea { width: 100%; box-sizing: border-box; padding: 11px 13px; border: 1px solid #cfdbe7; border-radius: 10px; font: 400 15px Inter, sans-serif; color: #0f172a; background: #fff; }
.sl-field input:disabled { background: #f1f5f9; color: #425d70; }
.sl-field input:focus, .sl-field select:focus, .sl-card textarea:focus { outline: none; border-color: #07579D; box-shadow: 0 0 0 3px rgba(7,87,157,.15); }
.sl-hint { margin: 12px 0 0; font-size: 13px; color: #55697d; }
.sl-check { display: flex; gap: 8px; align-items: center; margin-top: 14px; font-size: 14px; color: #243b53; }
.sl-note { background: #fff7ed; border: 1px solid #fed7aa; color: #7c2d12; border-radius: 12px; padding: 14px 16px; margin-bottom: 16px; font-size: 14px; }
.sl-error { background: #fff1f3; color: #b4233f; border-radius: 10px; padding: 10px 14px; font-size: 14px; margin: 0 0 12px; }
.sl-error[hidden] { display: none; }
.sl-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; background: #fff; border: 1px solid #e2eaf2; border-radius: 14px; padding: 14px 16px; margin-bottom: 24px; }
.sl-actions p { flex: 1 1 260px; margin: 0; font-size: 13.5px; color: #55697d; }
.sl-actions p i { color: #15803d; }
.sl-btn { display: inline-block; padding: 11px 22px; border: 0; border-radius: 10px; background: #07579D; color: #fff; font: 700 15px Inter, sans-serif; text-decoration: none; cursor: pointer; }
.sl-btn:hover { background: #064a86; color: #fff; }
.sl-btn-soft { background: #eef4fa; color: #092B4C; }
.sl-btn-soft:hover { background: #e1ebf5; color: #092B4C; }
.sl-btn:disabled { opacity: .6; cursor: wait; }
.sl-mine { list-style: none; margin: 0; padding: 0; display: grid; gap: 10px; }
.sl-mine li { display: flex; align-items: center; gap: 12px; padding: 10px; border: 1px solid #e2eaf2; border-radius: 12px; }
.sl-mine img { width: 48px; height: 48px; border-radius: 50%; object-fit: cover; flex: none; }
.sl-mine div { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.sl-mine strong { color: #092B4C; } .sl-mine span { font-size: 13px; color: #55697d; }
.sl-mine em { font-style: normal; font-size: 12.5px; font-weight: 700; padding: 4px 10px; border-radius: 999px; white-space: nowrap; }
.sl-mine .is-wait { background: #fff7ed; color: #9a3412; } .sl-mine .is-live { background: #ecfdf3; color: #15803d; } .sl-mine .is-no { background: #fff1f3; color: #b4233f; }
.sl-mine a { font: 700 13.5px Inter, sans-serif; color: #07579D; text-decoration: none; }
@media (max-width: 640px) {
  .sl-hero h1 { font-size: 24px; }
  .sl-top, .sl-grid { grid-template-columns: 1fr; }
  .sl-photo { width: 160px; margin: 0 auto; }
  .sl-actions .sl-btn { flex: 1 1 100%; text-align: center; }
  .sl-mine li { flex-wrap: wrap; }
}
</style>
<script>
(function () {
  var f = document.getElementById('slForm'), ph = document.getElementById('photo'), pv = document.getElementById('slPreview'), emp = document.getElementById('slPhotoEmpty'), err = document.getElementById('slError');
  var had = <?= empty($slOld['photo']) ? 'false' : 'true' ?>;
  ph.addEventListener('change', function () {
    if (!ph.files.length) return;
    pv.src = URL.createObjectURL(ph.files[0]); pv.hidden = false; emp.hidden = true;
  });
  f.addEventListener('submit', function (e) {
    var bad = null, v = function (id) { return document.getElementById(id).value.trim(); };
    if (!v('name')) bad = 'Leader name is required.';
    else if (!v('leadership_role')) bad = 'Designation is required, for example District President.';
    else if (!v('leader_level')) bad = 'Choose the leadership level.';
    else if (!v('city') || !v('region')) bad = 'Enter the city and the state or region.';
    else if (!/^(\+91)?[6-9]\d{9}$/.test(v('phone').replace(/[\s-]/g, ''))) bad = 'Enter a valid 10-digit mobile number.';
    else if (v('email') && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(v('email'))) bad = 'Enter a valid email address.';
    else if (v('short_profile').length < 20) bad = 'Write a short profile of at least 20 characters.';
    else if (!had && !ph.files.length) bad = 'Upload the leader\'s photo.';
    if (bad) { e.preventDefault(); err.textContent = bad; err.hidden = false; err.scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
    document.getElementById('slSubmit').disabled = true;
  });
})();
</script>
<?php include('footer.php'); ?>
