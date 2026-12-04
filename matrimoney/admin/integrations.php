<?php
// Issue 20: Payments & SMS Setup - Razorpay keys, UPI QR, settlement account, Airtel DLT SMS (entity, sender, templates), with test buttons.
// Secrets are write-only: the page shows only whether they are saved. A value set in config.php wins and cannot be changed here.
require __DIR__ . '/_boot.php';
require_once __DIR__ . '/../includes/payments.php';

const PL_BANK_DEFAULTS = ['bank_account_name' => 'PEOPLELINK TECHNOLOGIES PRIVATE LIMITED', 'bank_name' => 'State Bank of India', 'bank_branch' => 'Hyderabad – Panjagutta', 'bank_ifsc' => 'SBIN0020072', 'bank_account_last4' => ''];
$in = fn(string $k, int $max = 200) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? ''; $err = null;
    if ($act === 'save_rzp') {
        $id = $in('rzp_key_id', 60);
        if ($id !== '' && !preg_match('/^rzp_(test|live)_[A-Za-z0-9]{8,30}$/', $id)) $err = 'The Key ID looks wrong. It starts with rzp_live_ (or rzp_test_ for testing).';
        else {
            if (pl_cfg_const('rzp_key_id') === '') pl_cfg_set('rzp_key_id', $id);
            foreach (['rzp_key_secret', 'rzp_webhook_secret'] as $k) if (pl_cfg_const($k) === '' && ($v = $in($k, 120)) !== '') pl_cfg_set($k, $v);
            foreach (['rzp_key_secret', 'rzp_webhook_secret'] as $k) if (!empty($_POST['clear_' . $k]) && pl_cfg_const($k) === '') pl_cfg_set($k, '');
            pl_setting_set('upi_qr_enabled', empty($_POST['upi_qr_enabled']) ? 0 : 1);
            pl_audit('settings', 'integrations', null, 'Razorpay settings updated');
            flash('Razorpay settings saved');
        }
    } elseif ($act === 'test_rzp') {
        [$http, $r] = pl_rzp('GET', 'orders?count=1');
        $err = $http === 200 ? null : 'Razorpay did not accept the keys: ' . ($r['error']['description'] ?? 'no answer');
        if (!$err) flash('Connected to Razorpay (' . (pl_rzp_live() ? 'LIVE mode — real payments' : 'TEST mode — no real money') . ').');
    } elseif ($act === 'save_bank') {
        foreach (PL_BANK_DEFAULTS as $k => $_) pl_cfg_set($k, $k === 'bank_account_last4' ? substr(preg_replace('/\D/', '', $in($k)), -4) : $in($k, 120));
        flash('Settlement account details saved');
    } elseif ($act === 'save_sms') {
        $sender = strtoupper($in('sms_sender_id', 6));
        if ($sender !== '' && !preg_match('/^[A-Z]{6}$/', $sender)) $err = 'The Sender ID (header) must be exactly 6 letters, as approved on the DLT portal.';
        elseif (($ent = $in('sms_entity_id', 30)) !== '' && !preg_match('/^\d{10,25}$/', $ent)) $err = 'The DLT Entity ID is a number (usually 19 digits).';
        else {
            pl_cfg_set('sms_provider', in_array($_POST['sms_provider'] ?? '', ['airtel', 'url'], true) ? $_POST['sms_provider'] : '');
            foreach (['sms_url' => 500, 'sms_customer_id' => 80, 'sms_username' => 120, 'sms_message_type' => 40] as $k => $max) pl_cfg_set($k, $in($k, $max));
            pl_cfg_set('sms_sender_id', $sender); pl_cfg_set('sms_entity_id', $ent);
            if (($pw = $in('sms_password', 200)) !== '') pl_cfg_set('sms_password', $pw);
            foreach (PL_SMS_TEMPLATES as $k => [$l, $def]) {
                pl_cfg_set('tpl_' . $k . '_id', preg_replace('/\D/', '', $in('tpl_' . $k . '_id', 30)));
                $txt = trim(preg_replace('/\s+/', ' ', $in('tpl_' . $k . '_text', 500)));
                pl_cfg_set('tpl_' . $k . '_text', $txt === $def ? '' : $txt);
            }
            pl_setting_set('signup_mobile_otp', empty($_POST['signup_mobile_otp']) ? 0 : 1);
            pl_setting_set('signup_mobile_otp_app', empty($_POST['signup_mobile_otp_app']) ? 0 : 1);
            pl_audit('settings', 'integrations', null, 'SMS / DLT settings updated');
            flash('SMS settings saved');
        }
    } elseif ($act === 'test_sms') {
        $p = pl_phone10($in('test_phone', 15)); $purpose = isset(PL_SMS_TEMPLATES[$_POST['test_purpose'] ?? '']) ? $_POST['test_purpose'] : 'otp_login';
        if ($p === '') $err = 'Enter a valid 10-digit mobile number for the test.';
        elseif (!pl_sms_ready()) $err = 'Save the SMS settings first.';
        else {
            $vars = ['otp_login' => [(string)random_int(100000, 999999)], 'otp_signup' => [(string)random_int(100000, 999999)], 'payment' => ['1.00', 'Test package', 'PL-TXN-TEST'], 'alert' => ['This is a test message.']][$purpose];
            $r = pl_sms_send($p, $purpose, $vars, (int)$user['id']);
            $log = rows('SELECT http_code, response FROM sms_log WHERE id=?', [(int)($r['log_id'] ?? 0)])[0] ?? null;
            $err = $r['ok'] ? null : 'Not sent. Provider answer (HTTP ' . ($log['http_code'] ?? '—') . '): ' . ($log['response'] ?? 'none');
            if (!$err) flash('Test SMS accepted by the provider for ' . pl_mask_phone($p) . '. Check the phone, then the delivery status in OTP & SMS Delivery.');
        }
    }
    if ($err) flash($err, 'error');
    header('Location: integrations.php#' . preg_replace('/^(save|test)_/', '', $act)); exit;
}

$cfgNote = fn(string $k) => pl_cfg_const($k) !== '' ? ' <small class="muted">(set in config.php)</small>' : '';
$secret = fn(string $k) => pl_cfg($k) !== '' ? badge('approved', 'saved') : badge('pending', 'not set');
$ro = fn(string $k) => pl_cfg_const($k) !== '' ? ' disabled' : '';
$webhook = DASHBOARD_URL . 'razorpay-webhook.php';
render_header('Payments & SMS Setup', 'auto', $user, $comm); ?>
<style>.int-help{background:#f5f8fb;border:1px solid #e3ebf3;border-radius:10px;padding:10px 14px;font-size:13px;line-height:1.6;color:#3a4d61;margin:10px 0}.int-help ol{margin:4px 0 0;padding-left:18px}
.int-copy{display:flex;gap:6px}.int-copy input{flex:1;font-family:monospace;font-size:12.5px}.int-tpl{border:1px solid #e3ebf3;border-radius:10px;padding:10px 12px;margin:8px 0}.int-tpl textarea{min-height:58px;font-size:13px}
.int-status{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 6px}.int-status span{display:inline-flex;gap:6px;align-items:center;font-size:13px}</style>
<div class="stats anim">
  <div class="stat c-blue"><div class="ic"><?= icon('fa-credit-card') ?></div><div class="n" style="font-size:20px"><?= pl_rzp_ready() ? (pl_rzp_live() ? 'Live' : 'Test mode') : 'Not set' ?></div><div class="l">Razorpay</div></div>
  <div class="stat c-purple"><div class="ic"><?= icon('fa-qrcode') ?></div><div class="n" style="font-size:20px"><?= pl_qr_enabled() ? 'On' : 'Off' ?></div><div class="l">UPI QR payments</div></div>
  <div class="stat c-orange"><div class="ic"><?= icon('fa-comment-sms') ?></div><div class="n" style="font-size:20px"><?= pl_sms_ready() ? 'Ready' : 'Not set' ?></div><div class="l">SMS (Airtel DLT)</div></div>
  <div class="stat c-red"><div class="ic"><?= icon('fa-mobile-screen') ?></div><div class="n" style="font-size:20px"><?= pl_signup_otp_required() ? 'On' : 'Off' ?></div><div class="l">Mobile OTP at registration</div></div>
</div>
<div class="grid2 anim">
  <div class="card" id="rzp"><div class="card-h"><h3><?= icon('fa-indian-rupee-sign') ?> Razorpay payment gateway</h3></div>
    <div class="int-help">Razorpay Dashboard → <b>Account &amp; Settings → API Keys</b> → Generate Key. Copy the <b>Key ID</b> and <b>Key Secret</b> here (the secret is shown only once by Razorpay).
      Then <b>Webhooks → Add New Webhook</b>: URL below, a secret of your choice (same as here), events <code>payment.captured</code>, <code>payment.failed</code>, <code>order.paid</code>, <code>refund.processed</code>, <code>qr_code.credited</code>.</div>
    <form method="post"><?= pl_csrf_field() ?><input type="hidden" name="action" value="save_rzp">
      <label>Key ID<?= $cfgNote('rzp_key_id') ?></label><input name="rzp_key_id" value="<?= e(pl_rzp_key_id()) ?>" placeholder="rzp_live_xxxxxxxxxxxxxx" autocomplete="off"<?= $ro('rzp_key_id') ?>>
      <label>Key Secret <?= $secret('rzp_key_secret') ?><?= $cfgNote('rzp_key_secret') ?></label><input type="password" name="rzp_key_secret" placeholder="<?= pl_cfg('rzp_key_secret') !== '' ? 'Saved — type only to replace it' : 'Paste the Key Secret' ?>" autocomplete="new-password"<?= $ro('rzp_key_secret') ?>>
      <label>Webhook Secret <?= $secret('rzp_webhook_secret') ?><?= $cfgNote('rzp_webhook_secret') ?></label><input type="password" name="rzp_webhook_secret" placeholder="<?= pl_cfg('rzp_webhook_secret') !== '' ? 'Saved — type only to replace it' : 'The secret you typed in Razorpay Webhooks' ?>" autocomplete="new-password"<?= $ro('rzp_webhook_secret') ?>>
      <label>Webhook URL (copy into Razorpay)</label><div class="int-copy"><input readonly value="<?= e($webhook) ?>" onclick="this.select()"><button type="button" class="btn btn-sm btn-line" onclick="navigator.clipboard.writeText(this.previousElementSibling.value);this.textContent='Copied'">Copy</button></div>
      <label class="chk mt"><input type="checkbox" name="upi_qr_enabled" value="1"<?= pl_setting('upi_qr_enabled') ? ' checked' : '' ?>> Offer <b>Scan UPI QR</b> (Google Pay, PhonePe, Paytm, BHIM) next to online payment</label>
      <small class="muted">UPI QR uses Razorpay QR Codes. If Razorpay has not enabled QR Codes on the account yet, ask Razorpay support to enable it.</small>
      <div class="mt" style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn btn-primary"><?= icon('fa-floppy-disk') ?> Save</button></div></form>
    <form method="post" class="mt"><?= pl_csrf_field() ?><input type="hidden" name="action" value="test_rzp"><button class="btn btn-line"<?= pl_rzp_ready() ? '' : ' disabled' ?>><?= icon('fa-plug-circle-check') ?> Test connection</button></form>
  </div>

  <div class="card" id="bank"><div class="card-h"><h3><?= icon('fa-building-columns') ?> Settlement bank account</h3></div>
    <div class="int-help">Razorpay pays all collected money into the bank account verified in <b>Razorpay Dashboard → Account &amp; Settings → Bank account</b> (settlement normally T+2 working days).
      Add / verify the SBI current account there with the bank document. The details below are for your reference and the admin team only — the full account number is never stored here.</div>
    <form method="post"><?= pl_csrf_field() ?><input type="hidden" name="action" value="save_bank">
      <?php foreach (['bank_account_name' => 'Account name', 'bank_name' => 'Bank', 'bank_branch' => 'Branch', 'bank_ifsc' => 'IFSC', 'bank_account_last4' => 'Account number (last 4 digits only)'] as $k => $l): ?>
        <label><?= e($l) ?></label><input name="<?= $k ?>" value="<?= e(pl_cfg($k) ?: PL_BANK_DEFAULTS[$k]) ?>"<?= $k === 'bank_account_last4' ? ' maxlength="4" inputmode="numeric" placeholder="e.g. 1234"' : '' ?>>
      <?php endforeach; ?>
      <button class="btn btn-primary mt"><?= icon('fa-floppy-disk') ?> Save</button></form>
  </div>
</div>

<div class="card anim" id="sms"><div class="card-h"><h3><?= icon('fa-comment-sms') ?> SMS &amp; OTP (Airtel DLT)</h3><?= pl_sms_ready() ? badge('approved', 'ready') : badge('pending', 'not set') ?></div>
  <div class="int-help"><b>What is needed:</b>
    <ol><li>On the <b>Airtel DLT portal</b>: the <b>Entity ID</b> (Principal Entity), an approved <b>Header / Sender ID</b> (6 letters, e.g. PLINKT) and the <b>templates</b> below approved as <i>Service Implicit</i>. Copy each approved <b>Template ID</b> here. The template text must match <u>exactly</u>, with <code>{#var#}</code> where the code / amount goes.</li>
      <li>An SMS sending account (Airtel IQ SMS, or another DLT-registered SMS provider) — from it: the API URL, Customer ID and API username / password (or key).</li>
      <li>Save, then use <b>Send test SMS</b> below.</li></ol></div>
  <form method="post"><?= pl_csrf_field() ?><input type="hidden" name="action" value="save_sms">
  <div class="grid2">
    <div>
      <label>SMS provider</label><select name="sms_provider">
        <?php foreach (['' => 'Off', 'airtel' => 'Airtel IQ SMS (JSON API)', 'url' => 'Other provider (URL with {phone} {message} {template_id} {entity_id} {sender})'] as $k => $l): ?><option value="<?= $k ?>"<?= pl_sms_provider() === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
      <label>API URL <small class="muted">(Airtel default: <?= e(PL_SMS_AIRTEL_URL) ?>)</small></label><input name="sms_url" value="<?= e(pl_cfg('sms_url')) ?>" placeholder="<?= e(PL_SMS_AIRTEL_URL) ?>">
      <label>Customer ID</label><input name="sms_customer_id" value="<?= e(pl_cfg('sms_customer_id')) ?>" autocomplete="off">
      <label>API username / key</label><input name="sms_username" value="<?= e(pl_cfg('sms_username')) ?>" autocomplete="off">
      <label>API password / secret <?= $secret('sms_password') ?></label><input type="password" name="sms_password" placeholder="<?= pl_cfg('sms_password') !== '' ? 'Saved — type only to replace it' : 'API password' ?>" autocomplete="new-password">
    </div>
    <div>
      <label>DLT Entity ID (PE ID)</label><input name="sms_entity_id" value="<?= e(pl_cfg('sms_entity_id')) ?>" inputmode="numeric" placeholder="19-digit number">
      <label>Sender ID / Header</label><input name="sms_sender_id" value="<?= e(pl_cfg('sms_sender_id')) ?>" maxlength="6" style="text-transform:uppercase" placeholder="6 letters, e.g. PLINKT">
      <label>Message type <small class="muted">(Airtel)</small></label><input name="sms_message_type" value="<?= e(pl_cfg('sms_message_type') ?: 'SERVICE_IMPLICIT') ?>">
      <label>Delivery report (DLR) callback URL — give to the SMS provider</label><div class="int-copy"><input readonly value="<?= e(pl_sms_dlr_url()) ?>" onclick="this.select()"><button type="button" class="btn btn-sm btn-line" onclick="navigator.clipboard.writeText(this.previousElementSibling.value);this.textContent='Copied'">Copy</button></div>
      <label class="chk mt"><input type="checkbox" name="signup_mobile_otp" value="1"<?= pl_setting('signup_mobile_otp') ? ' checked' : '' ?>> Verify the mobile number with OTP when registering on the website</label>
      <label class="chk"><input type="checkbox" name="signup_mobile_otp_app" value="1"<?= pl_setting('signup_mobile_otp_app') ? ' checked' : '' ?>> Also require it in the mobile app <small class="muted">(only after the app is updated to send the OTP)</small></label>
      <small class="muted">Login with mobile OTP, Resend OTP (after 30 seconds) and 10-minute OTP expiry work automatically once SMS is ready.</small>
    </div>
  </div>
  <h3 class="mt">DLT templates</h3>
  <?php foreach (PL_SMS_TEMPLATES as $k => [$l, $def]): $tp = pl_sms_template($k); ?>
    <div class="int-tpl"><div class="row2"><div><label><?= e($l) ?> — Template ID <?= $tp['id'] !== '' ? badge('approved', 'set') : badge('pending', 'not set') ?></label><input name="tpl_<?= $k ?>_id" value="<?= e($tp['id']) ?>" inputmode="numeric" placeholder="DLT Template ID"></div><div></div></div>
      <label>Approved text (register exactly this on DLT)</label><textarea name="tpl_<?= $k ?>_text"><?= e($tp['text']) ?></textarea></div>
  <?php endforeach; ?>
  <button class="btn btn-primary mt"><?= icon('fa-floppy-disk') ?> Save SMS settings</button></form>
  <form method="post" class="mt toolbar" style="flex-wrap:wrap"><?= pl_csrf_field() ?><input type="hidden" name="action" value="test_sms">
    <input name="test_phone" inputmode="numeric" maxlength="10" placeholder="Mobile number for the test" style="max-width:240px">
    <select name="test_purpose" style="max-width:240px"><?php foreach (PL_SMS_TEMPLATES as $k => [$l]): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select>
    <button class="btn btn-line"<?= pl_sms_ready() ? '' : ' disabled' ?>><?= icon('fa-paper-plane') ?> Send test SMS</button>
    <a class="btn btn-line" href="sms-logs.php"><?= icon('fa-list-check') ?> OTP &amp; SMS delivery</a></form>
</div>
<?php render_footer();
