<?php
// Emergency Help request: short form (support_create / support_update with the Emergency Help category).
// Supporting documents are required, bank and UPI details are seen only by the requester and the admin,
// and the admin approves, rejects or asks for more information before members can see it.
require_once dirname(__DIR__) . '/_web.php';
web_require_login();
web_require_community();
$E = pl_entity('support');
$ehCat = pl_emg_cat_id();
$ehTypes = pl_emg_types();
$ehEditId = (int)($_GET['edit'] ?? $_POST['edit_id'] ?? 0);
$ehEdit = $ehEditId ? pl_api_own($E, $ehEditId, $webUid) : null;
if ($ehEditId && (!$ehEdit || !pl_emg_is($ehEdit) || !in_array($ehEdit['status'], ['pending', 'more_info'], true))) {
    flash('This request can no longer be edited.', 'error'); header('Location: my-support-requests.php'); exit;
}
$ehDocs = $ehEdit ? pl_media($E, $ehEditId) : [];
if (!$ehCat) { flash('Emergency Help is not available right now.', 'error'); header('Location: community-support.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) { flash('Your session expired. Please try again.', 'error'); header('Location: emergency-help.php' . ($ehEdit ? '?edit=' . $ehEditId : '')); exit; }
    $in = pl_emg_clean($_POST);
    $typeName = '';
    foreach ($ehTypes as $t) if ((string)$t['id'] === (string)$in['subcategory_id']) $typeName = $t['name'];
    if ($typeName === '') $in['subcategory_id'] = '';
    $files = pl_files_list(['documents' => $_FILES['documents'] ?? []]);
    $err = pl_emg_check($in, count($ehDocs) + count($files));
    if (!$err) {
        $params = $in + ['category_id' => $ehCat, 'title' => pl_emg_title($typeName, $in['beneficiary_name']), 'urgency' => 'Critical',
            'contact_name' => $webUser['name'], 'contact_visibility' => 'admin'];
        if ($ehEdit) $params['id'] = $ehEditId;
        $save = $_FILES; $_FILES = $files ? ['documents' => $_FILES['documents']] : []; $_POST = [];
        $r = web_call($ehEdit ? 'support_update' : 'support_create', $params, true);
        $_FILES = $save;
        $err = $r['error'] ?? null;
    }
    if ($err) { flash($err, 'error'); $_SESSION['eh_old'] = $in; header('Location: emergency-help.php' . ($ehEdit ? '?edit=' . $ehEditId : '')); exit; }
    flash($ehEdit ? 'Your request is updated and sent to the admin again.' : 'Your emergency request ' . ($r['item']['request_code'] ?? '') . ' is submitted. The admin will verify it, and once approved it is shared with your community.', 'success');
    header('Location: my-support-requests.php'); exit;
}

$ehOld = $_SESSION['eh_old'] ?? ($ehEdit ? $ehEdit : ['phone' => $webUser['phone'] ?? '']); unset($_SESSION['eh_old']);
$v = fn($k) => h((string)($ehOld[$k] ?? ''));
include 'header.php'; ?>
<?= web_flash_html() ?>

<main class="support-submit-page eh">
    <section class="eh-hero">
        <div class="pl-support-container">
            <a href="community-support.php" class="pl-back-link">← Community Support</a>
            <h1><?= $ehEdit ? 'Update your emergency request' : 'Emergency Help request' ?></h1>
            <p>Fill in the details below. The admin checks every request before it is shared with your community.</p>
        </div>
    </section>

    <section class="pl-submit-content">
        <div class="pl-support-container eh-wrap">
            <?php if ($ehEdit && $ehEdit['status'] === 'more_info'): ?>
            <div class="eh-note" role="status"><i class="fa-solid fa-circle-question"></i><div><strong>The admin needs more information</strong><p><?= h($ehEdit['rejection_reason'] ?: 'Please check your details and add any missing documents.') ?></p></div></div>
            <?php endif; ?>

            <form action="emergency-help.php" method="POST" enctype="multipart/form-data" class="pl-premium-form" id="ehForm" novalidate>
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <?php if ($ehEdit): ?><input type="hidden" name="edit_id" value="<?= $ehEditId ?>"><?php endif; ?>

                <section class="pl-form-section">
                    <div class="eh-head"><h2>Who needs help</h2></div>
                    <div class="pl-form-grid-two">
                        <div class="pl-field"><label for="beneficiary_name">Beneficiary name <b>*</b></label><input type="text" name="beneficiary_name" id="beneficiary_name" maxlength="150" required value="<?= $v('beneficiary_name') ?>" placeholder="Person who needs the help"></div>
                        <div class="pl-field"><label for="phone">Mobile number <b>*</b></label><input type="tel" name="phone" id="phone" maxlength="13" inputmode="numeric" required value="<?= $v('phone') ?>" placeholder="10-digit mobile number"></div>
                        <div class="pl-field"><label for="subcategory_id">Emergency type <b>*</b></label><select name="subcategory_id" id="subcategory_id" required><option value="">Choose the emergency type</option><?php foreach ($ehTypes as $t): ?><option value="<?= (int)$t['id'] ?>"<?= (string)($ehOld['subcategory_id'] ?? '') === (string)$t['id'] ? ' selected' : '' ?>><?= h($t['name']) ?></option><?php endforeach; ?></select></div>
                        <div class="pl-field"><label for="amount_required">Required amount <b>*</b></label><div class="pl-input-prefix"><span>₹</span><input type="number" name="amount_required" id="amount_required" min="1" step="1" required value="<?= $ehOld['amount_required'] ?? '' ? h((string)(int)$ehOld['amount_required']) : '' ?>" placeholder="Amount in rupees"></div></div>
                    </div>
                    <div class="pl-field"><label for="description">Short description <b>*</b></label><textarea name="description" id="description" rows="4" maxlength="1000" required placeholder="What happened and what the money is needed for"><?= $v('description') ?></textarea></div>
                </section>

                <section class="pl-form-section">
                    <div class="eh-head"><h2>Bank and UPI details</h2><p><i class="fa-solid fa-lock"></i> Private. Only you and the admin can see these.</p></div>
                    <div class="pl-form-grid-two">
                        <div class="pl-field"><label for="bank_holder">Account holder name <b>*</b></label><input type="text" name="bank_holder" id="bank_holder" maxlength="150" required autocomplete="off" value="<?= $v('bank_holder') ?>" placeholder="As printed on the passbook"></div>
                        <div class="pl-field"><label for="bank_account">Bank account number <b>*</b></label><input type="text" name="bank_account" id="bank_account" maxlength="18" inputmode="numeric" required autocomplete="off" value="<?= $v('bank_account') ?>" placeholder="9 to 18 digits"></div>
                        <div class="pl-field"><label for="bank_ifsc">IFSC code <b>*</b></label><input type="text" name="bank_ifsc" id="bank_ifsc" maxlength="11" required autocomplete="off" value="<?= $v('bank_ifsc') ?>" placeholder="e.g. SBIN0001234" style="text-transform:uppercase"></div>
                        <div class="pl-field"><label for="upi_id">UPI ID (PhonePe / Google Pay) <b>*</b></label><input type="text" name="upi_id" id="upi_id" maxlength="100" required autocomplete="off" value="<?= $v('upi_id') ?>" placeholder="e.g. name@okaxis"></div>
                    </div>
                </section>

                <section class="pl-form-section">
                    <div class="eh-head"><h2>Supporting documents <b>*</b></h2><p>Required. Hospital bill, prescription, FIR, photo or certificate. PDF or image, up to <?= (int)pl_setting('max_upload_mb') ?> MB each.</p></div>
                    <?php if ($ehDocs): ?><ul class="eh-docs"><?php foreach ($ehDocs as $d): ?><li><i class="fa-solid fa-file-lines"></i> <?= h($d['original_name'] ?? basename((string)$d['url'])) ?></li><?php endforeach; ?></ul><?php endif; ?>
                    <label for="documents" class="pl-upload-zone"><span class="pl-upload-icon">↑</span><strong><?= $ehDocs ? 'Add more documents' : 'Choose documents' ?></strong><span>You can select more than one file</span><em class="eh-browse">Browse</em><input type="file" name="documents[]" id="documents" multiple accept=".pdf,image/*"></label>
                    <div id="ehFiles" class="pl-selected-files" aria-live="polite"><?= $ehDocs ? count($ehDocs) . ' document(s) already attached' : 'No files selected' ?></div>
                </section>

                <p class="eh-error" id="ehError" role="alert" hidden></p>
                <div class="eh-actions">
                    <p><i class="fa-solid fa-shield-halved"></i> The admin verifies your request. Once approved, all members of your community are told about it.</p>
                    <a href="community-support.php" class="pl-btn pl-btn-soft">Cancel</a>
                    <button type="submit" class="pl-btn pl-btn-blue" id="ehSubmit"><?= $ehEdit ? 'Send update' : 'Submit request' ?></button>
                </div>
            </form>
        </div>
    </section>
</main>
<style>
.eh-hero { background: linear-gradient(120deg, #7f1d1d, #b91c1c); color: #fff; padding: 34px 0 30px; }
.eh-hero .pl-back-link { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 8px; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.35); color: #fff !important; text-decoration: none; font-size: 14px; font-weight: 600; }
.eh-hero .pl-back-link:hover { background: rgba(255,255,255,.24); }
#ehForm .pl-upload-zone { position: relative; cursor: pointer; }
#ehForm .pl-upload-zone input[type=file] { position: absolute; width: 1px; height: 1px; opacity: 0; overflow: hidden; }
#ehForm .pl-upload-zone:focus-within { outline: 2px solid #1d4ed8; outline-offset: 2px; }
.eh-browse { display: inline-block; margin-top: 8px; padding: 7px 18px; border-radius: 8px; background: #1e3a8a; color: #fff; font-size: 13px; font-weight: 600; font-style: normal; }
.eh-hero h1 { margin: 10px 0 6px; font-size: 30px; font-weight: 800; color: #fff; }
.eh-hero p { margin: 0; color: #fee2e2; font-size: 15px; max-width: 640px; }
.eh-wrap { max-width: 860px; }
.eh .pl-premium-form { width: 100%; }
.eh-head { margin-bottom: 14px; }
.eh-head h2 { margin: 0; font-size: 19px; font-weight: 800; color: #0d2a4a; }
.eh-head h2 b { color: #b91c1c; }
.eh-head p { margin: 4px 0 0; font-size: 13.5px; color: #55697d; }
.eh-head p i { color: #15803d; }
.eh-note { display: flex; gap: 12px; align-items: flex-start; background: #fff7ed; border: 1px solid #fed7aa; color: #7c2d12; border-radius: 12px; padding: 14px 16px; margin-bottom: 16px; }
.eh-note i { font-size: 20px; margin-top: 2px; } .eh-note p { margin: 4px 0 0; font-size: 14px; }
.eh-docs { list-style: none; padding: 0; margin: 0 0 10px; display: grid; gap: 6px; font-size: 14px; color: #0d2a4a; }
.eh-docs i { color: #1d4ed8; margin-right: 6px; }
.eh-error { background: #fff1f3; color: #b4233f; border-radius: 10px; padding: 10px 14px; font-size: 14px; margin: 12px 0 0; }
.eh-error[hidden] { display: none; }
.eh-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; background: #fff; border: 1px solid #e2eaf2; border-radius: 14px; padding: 14px 16px; margin-top: 16px; }
.eh-actions p { flex: 1 1 280px; margin: 0; font-size: 13.5px; color: #55697d; }
.eh-actions p i { color: #1d4ed8; }
@media (max-width: 600px) { .eh-hero h1 { font-size: 24px; } .eh-actions .pl-btn { flex: 1 1 100%; text-align: center; } }
</style>
<script>
(function () {
  var f = document.getElementById('ehForm'), docs = document.getElementById('documents'), out = document.getElementById('ehFiles'), err = document.getElementById('ehError');
  var had = <?= count($ehDocs) ?>;
  docs.addEventListener('change', function () { out.textContent = docs.files.length ? Array.prototype.map.call(docs.files, function (x) { return x.name; }).join(', ') : (had ? had + ' document(s) already attached' : 'No files selected'); });
  f.addEventListener('submit', function (e) {
    var bad = null, v = function (id) { return document.getElementById(id).value.trim(); };
    if (!v('beneficiary_name')) bad = 'Beneficiary name is required.';
    else if (!/^(\+91)?[6-9]\d{9}$/.test(v('phone').replace(/[\s-]/g, ''))) bad = 'Enter a valid 10-digit mobile number.';
    else if (!v('subcategory_id')) bad = 'Choose the emergency type.';
    else if (!(parseFloat(v('amount_required')) > 0)) bad = 'Enter the required amount in rupees.';
    else if (v('description').length < 10) bad = 'Describe the emergency in a few words (at least 10 characters).';
    else if (!v('bank_holder')) bad = 'Bank account holder name is required.';
    else if (!/^\d{9,18}$/.test(v('bank_account').replace(/\s/g, ''))) bad = 'Enter a valid bank account number (9 to 18 digits).';
    else if (!/^[A-Z]{4}0[A-Z0-9]{6}$/.test(v('bank_ifsc').toUpperCase())) bad = 'Enter a valid IFSC code, for example SBIN0001234.';
    else if (!/^[a-z0-9._-]{2,}@[a-z]{2,}$/i.test(v('upi_id'))) bad = 'Enter a valid UPI ID, for example name@okaxis.';
    else if (!had && !docs.files.length) bad = 'Attach at least one supporting document (hospital bill, FIR, photo or certificate).';
    if (bad) { e.preventDefault(); err.textContent = bad; err.hidden = false; err.scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
    document.getElementById('ehSubmit').disabled = true;
  });
})();
</script>
<?php include 'footer.php'; ?>
