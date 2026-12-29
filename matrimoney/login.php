<?php
// Login: Email or Mobile number, with Password or a one-time code (OTP).
require_once __DIR__ . '/includes/bridge.php';
pl_ensure_schema();

$error = ''; $info = ''; $devCode = null; $limitHit = false; $wait = 0;
$next = safe_next($_POST['next'] ?? $_GET['next'] ?? null);
$by = ($_POST['by'] ?? $_GET['by'] ?? 'email') === 'mobile' ? 'mobile' : 'email';     // Email ID / Mobile number
$mode = ($_POST['mode'] ?? $_GET['mode'] ?? 'password') === 'otp' ? 'otp' : 'password'; // Password / OTP
$step = (string)($_POST['step'] ?? '');
if (isset($_GET['change'])) unset($_SESSION['pl_otp']);
$pending = $_SESSION['pl_otp'] ?? null;
if ($pending && time() - (int)$pending['sent'] > PL_OTP_MINUTES * 60) { unset($_SESSION['pl_otp']); $pending = null; }

/* where to go after a successful login */
function pl_login_go(array $u, ?string $next): void {
    if ($next) { header('Location: ' . $next); exit; }
    if ($u['role'] === 'member') { // no community yet -> choose one; otherwise their community home
        header('Location: ' . FRONTEND_URL . (!empty($u['community_id']) ? 'community-home.php' : 'community-page.php?welcome=1')); exit; }
    header('Location: ' . (current_community() ? 'admin/overview.php' : 'select-community.php')); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if ($step === 'password') {
        $who = $by === 'mobile' ? substr(preg_replace('/\D/', '', (string)($_POST['mobile'] ?? '')), -10) : strtolower(trim((string)($_POST['email'] ?? '')));
        $pw = (string)($_POST['password'] ?? '');
        if ($by === 'mobile' && !preg_match('/^[6-9]\d{9}$/', $who)) $error = 'Enter a valid 10-digit mobile number.';
        elseif ($by === 'email' && !filter_var($who, FILTER_VALIDATE_EMAIL)) $error = 'Enter a valid email address.';
        elseif ($pw === '') $error = 'Enter your password.';
        elseif ((int)scalar('SELECT COUNT(*) FROM api_login_attempts WHERE (email=? OR ip=?) AND created_at > (NOW() - INTERVAL 10 MINUTE)', [$who, $ip]) >= 8)
            $error = 'Too many attempts. Please try again after a few minutes, or log in with OTP.';
        else {
            $u = null;
            if ($by === 'mobile') { // a number can be on more than one account: use the one whose password matches
                $hits = array_values(array_filter(rows("SELECT * FROM users WHERE phone<>'' AND RIGHT(REGEXP_REPLACE(phone, '[^0-9]', ''), 10)=?", [$who]),
                    fn($c) => password_verify($pw, (string)$c['password_hash'])));
                if (count($hits) > 1) $error = 'This mobile number is linked to more than one account. Please log in with your email.';
                $u = count($hits) === 1 ? $hits[0] : null;
            } else {
                $u = rows('SELECT * FROM users WHERE LOWER(email)=?', [$who])[0] ?? null;
                if ($u && !password_verify($pw, (string)$u['password_hash'])) $u = null;
            }
            if (!$u && !$error) {
                db()->prepare('INSERT INTO api_login_attempts (email, ip) VALUES (?,?)')->execute([$who, $ip]);
                $error = 'Invalid ' . ($by === 'mobile' ? 'mobile number' : 'email') . ' or password.';
            } elseif ($u) {
                $blocked = pl_login_status_error($u) ?? pl_login_device_check($u, !empty($_POST['logout_oldest']));
                if ($blocked) { $error = $blocked['error']; $limitHit = ($blocked['code'] ?? '') === 'DEVICE_LIMIT'; }
                else { db()->prepare('DELETE FROM api_login_attempts WHERE email=?')->execute([$who]); pl_session_login($u); pl_login_go($u, $next); }
            }
        }
    } elseif ($step === 'send' || $step === 'resend') {
        $mode = 'otp';
        if ($step === 'resend' && $pending) { $by = $pending['type']; $val = $pending['value']; }
        else $val = $by === 'mobile' ? (string)($_POST['mobile'] ?? '') : (string)($_POST['email'] ?? '');
        $r = pl_otp_send($by, $val);
        if (isset($r['error'])) { $error = $r['error']; $wait = (int)($r['wait'] ?? 0); }
        else { $info = 'If an account exists, a 6-digit code has been sent to <strong>' . e($r['to']) . '</strong>. It is valid for ' . PL_OTP_MINUTES . ' minutes.'; $devCode = $r['dev_code']; $wait = $r['wait']; }
        $pending = $_SESSION['pl_otp'] ?? null;
    } elseif ($step === 'verify') {
        $mode = 'otp';
        $r = pl_otp_verify((string)($_POST['code'] ?? ''));
        if (isset($r['error'])) $error = $r['error'];
        else {
            $u = $r['user'];
            $blocked = pl_login_status_error($u) ?? pl_login_device_check($u, !empty($_POST['logout_oldest']));
            if ($blocked) { $error = $blocked['error']; $limitHit = ($blocked['code'] ?? '') === 'DEVICE_LIMIT'; }
            else { pl_otp_consume($r['otp_id']); pl_session_login($u); pl_login_go($u, $next); }
        }
    }
    // Post/Redirect/Get: show the result on a normal page, so Refresh and Back never ask to "resubmit the form"
    $toCode = $mode === 'otp' && $pending && in_array($step, ['send', 'resend', 'verify'], true) && !($step === 'send' && $error && !isset($r['wait']));
    $_SESSION['pl_login_flash'] = ['error' => $error, 'info' => $info, 'dev' => $devCode, 'limit' => $limitHit,
        'email' => $toCode ? '' : (string)($_POST['email'] ?? ''), 'mobile' => $toCode ? '' : (string)($_POST['mobile'] ?? '')];
    $q = ['mode' => $mode, 'by' => $toCode ? $pending['type'] : $by] + ($toCode ? ['otp' => 1] : []) + ($next ? ['next' => $next] : []);
    header('Location: login.php?' . http_build_query($q), true, 303); exit;
}
// message from the form that was just sent (shown once)
$flash = $_SESSION['pl_login_flash'] ?? null; unset($_SESSION['pl_login_flash']);
if ($flash) { $error = $flash['error']; $info = $flash['info']; $devCode = $flash['dev']; $limitHit = $flash['limit']; }
$old = ['email' => $flash['email'] ?? '', 'mobile' => $flash['mobile'] ?? ''];
// the code screen shows while a code is waiting (until "Change" is pressed)
$codeStep = $mode === 'otp' && $pending && isset($_GET['otp']);
if ($codeStep) { $by = $pending['type']; $wait = max(0, PL_OTP_RESEND_SECONDS - (time() - (int)$pending['sent'])); }
$smsReady = pl_otp_sms_ready() || pl_reset_is_local();
$hid = '<input type="hidden" name="csrf" value="' . csrf_token() . '"><input type="hidden" name="next" value="' . e((string)$next) . '">';

$pageTitle = 'Login'; include __DIR__ . '/includes/auth_top.php'; ?>
<style>
.lg-seg{display:grid;grid-template-columns:1fr 1fr;gap:4px;background:#eef3f8;border-radius:12px;padding:4px;margin-bottom:12px}
.lg-seg button{border:0;background:transparent;border-radius:9px;padding:10px 8px;font:600 .92rem Inter,sans-serif;color:var(--muted);cursor:pointer;display:flex;align-items:center;justify-content:center;gap:7px;transition:background .2s,color .2s}
.lg-seg button.on{background:#fff;color:var(--blue);box-shadow:0 2px 8px rgba(9,43,76,.12)}
.lg-seg-label{font-size:.78rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:var(--muted);margin:0 0 6px}
.lg-hide{display:none!important}
.lg-phone{display:flex;align-items:stretch}.lg-phone span{display:flex;align-items:center;padding:0 12px;border:1px solid var(--line);border-right:0;border-radius:10px 0 0 10px;background:#f5f8fc;font-weight:600;color:var(--muted)}
.lg-phone input{border-radius:0 10px 10px 0}
.lg-code{letter-spacing:.5em;text-align:center;font-size:1.35rem!important;font-weight:700}
.lg-row{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-top:12px;font-size:.88rem}
.lg-row button,.lg-row a{background:none;border:0;padding:0;color:var(--blue);font:600 .88rem Inter,sans-serif;cursor:pointer;text-decoration:none}
.lg-row button:disabled{color:var(--muted);cursor:default}
.lg-dev{background:#fff8e6;border:1px solid #f5d48a;color:#7a5200;border-radius:10px;padding:10px 14px;font-size:.88rem;margin-bottom:14px}
.lg-secure{display:flex;gap:8px;align-items:center;justify-content:center;color:var(--muted);font-size:.8rem;margin-top:14px}
.lg-secure i{color:var(--green)}
</style>
<h2>Welcome back</h2><div class="sub">Login to your PeopleLink account.</div>
<?php if (!empty($_GET['reset']) && !$error): ?><div class="alert success">Your password has been changed. Please login with your new password.</div><?php elseif ($next && !$error && !$codeStep): ?><div class="auth-note"><i class="fa-solid fa-circle-info"></i> <?= str_contains($next, 'post-event-ad.php?kind=advertisement') ? 'Please login to see the advertisement packages and post your ad.' : 'Please login to continue.' ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<?php if ($codeStep): /* ---------- step 2: enter the code ---------- */ ?>
  <?php if ($info): ?><div class="alert success"><?= $info ?></div><?php elseif (!$error): ?><div class="auth-note">Enter the 6-digit code sent to <strong><?= e(pl_otp_mask($pending['type'], $pending['value'])) ?></strong>.</div><?php endif; ?>
  <?php if ($devCode): ?><div class="lg-dev"><strong>Local testing only:</strong> this computer cannot send <?= $by === 'mobile' ? 'SMS' : 'email' ?>, so here is the code: <strong><?= e($devCode) ?></strong></div><?php endif; ?>
  <form method="post" autocomplete="off"><?= $hid ?><input type="hidden" name="mode" value="otp"><input type="hidden" name="by" value="<?= $by ?>"><input type="hidden" name="step" value="verify">
    <label for="lgCode">Login code (OTP)</label>
    <input id="lgCode" class="lg-code" name="code" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" required autofocus placeholder="••••••">
    <?php if ($limitHit): ?><label><input type="checkbox" name="logout_oldest" value="1" style="width:auto"> Log out my oldest device and continue</label><?php endif; ?>
    <button class="btn btn-primary btn-block">Verify &amp; Login</button>
  </form>
  <form method="post" class="lg-row"><?= $hid ?><input type="hidden" name="mode" value="otp"><input type="hidden" name="step" value="resend">
    <a href="login.php?change=1&amp;mode=otp&amp;by=<?= $by ?><?= $next ? '&amp;next=' . urlencode($next) : '' ?>"><i class="fa-solid fa-pen"></i> Change <?= $by === 'mobile' ? 'mobile number' : 'email' ?></a>
    <button type="submit" id="lgResend" data-wait="<?= (int)$wait ?>"><i class="fa-solid fa-rotate-right"></i> Resend OTP</button>
  </form>
<?php else: /* ---------- step 1: choose how to log in ---------- */ ?>
  <form method="post" id="lgForm" novalidate><?= $hid ?>
    <input type="hidden" name="by" id="lgBy" value="<?= $by ?>"><input type="hidden" name="mode" id="lgMode" value="<?= $mode ?>">
    <input type="hidden" name="step" id="lgStep" value="<?= $mode === 'otp' ? 'send' : 'password' ?>">
    <p class="lg-seg-label">Login with</p>
    <div class="lg-seg" role="tablist" aria-label="Login with">
      <button type="button" data-by="email" class="<?= $by === 'email' ? 'on' : '' ?>"><i class="fa-solid fa-envelope"></i> Email ID</button>
      <button type="button" data-by="mobile" class="<?= $by === 'mobile' ? 'on' : '' ?>"><i class="fa-solid fa-mobile-screen"></i> Mobile Number</button>
    </div>
    <div class="lg-seg" role="tablist" aria-label="Login using">
      <button type="button" data-mode="password" class="<?= $mode === 'password' ? 'on' : '' ?>"><i class="fa-solid fa-key"></i> Password</button>
      <button type="button" data-mode="otp" class="<?= $mode === 'otp' ? 'on' : '' ?>"><i class="fa-solid fa-message"></i> OTP</button>
    </div>
    <div id="lgEmail" class="<?= $by === 'mobile' ? 'lg-hide' : '' ?>">
      <label for="lgEmailIn">Email ID</label>
      <input id="lgEmailIn" type="email" name="email" autocomplete="email" placeholder="you@example.com" value="<?= e($old['email']) ?>">
    </div>
    <div id="lgMobile" class="<?= $by === 'email' ? 'lg-hide' : '' ?>">
      <label for="lgMobileIn">Mobile number</label>
      <div class="lg-phone"><span>+91</span><input id="lgMobileIn" type="tel" name="mobile" inputmode="numeric" maxlength="10" autocomplete="tel-national" placeholder="10-digit mobile number" value="<?= e($old['mobile']) ?>"></div>
    </div>
    <div id="lgPw" class="<?= $mode === 'otp' ? 'lg-hide' : '' ?>">
      <label for="lgPwIn">Password</label>
      <input id="lgPwIn" type="password" name="password" autocomplete="current-password" placeholder="Enter your password">
    </div>
    <?php if (!$smsReady): ?><div id="lgSmsNote" class="auth-note lg-hide"><i class="fa-solid fa-circle-info"></i> OTP by SMS is coming soon. Please use Email OTP or your password for now.</div><?php endif; ?>
    <?php if ($limitHit): ?><label><input type="checkbox" name="logout_oldest" value="1" style="width:auto"> Log out my oldest device and continue</label><?php endif; ?>
    <button class="btn btn-primary btn-block" id="lgSubmit"><?= $mode === 'otp' ? 'Send OTP' : 'Login' ?></button>
  </form>
  <div class="auth-help"><a href="forgot-password.php">Forgot your password?</a></div>
<?php endif; ?>
<div class="lg-secure<?= !$codeStep && $mode !== 'otp' ? ' lg-hide' : '' ?>" id="lgSecure"><i class="fa-solid fa-shield-halved"></i> Codes expire in <?= PL_OTP_MINUTES ?> minutes and work only once.</div>
<div class="alt">New here? <a href="signup.php<?= $next ? '?next=' . urlencode($next) : '' ?>">Create an account</a></div>
<script>
(function () {
  var f = document.getElementById('lgForm');
  if (f) {
    var by = document.getElementById('lgBy'), mode = document.getElementById('lgMode'), step = document.getElementById('lgStep'), sms = document.getElementById('lgSmsNote');
    function show() {
      var m = by.value === 'mobile', otp = mode.value === 'otp';
      document.getElementById('lgEmail').classList.toggle('lg-hide', m);
      document.getElementById('lgMobile').classList.toggle('lg-hide', !m);
      document.getElementById('lgPw').classList.toggle('lg-hide', otp);
      document.getElementById('lgSecure').classList.toggle('lg-hide', !otp);
      if (sms) sms.classList.toggle('lg-hide', !(m && otp));
      document.getElementById('lgSubmit').textContent = otp ? 'Send OTP' : 'Login';
      document.getElementById('lgSubmit').disabled = !!(sms && m && otp);
      step.value = otp ? 'send' : 'password';
      f.querySelectorAll('[data-by]').forEach(function (b) { b.classList.toggle('on', b.dataset.by === by.value); });
      f.querySelectorAll('[data-mode]').forEach(function (b) { b.classList.toggle('on', b.dataset.mode === mode.value); });
    }
    f.querySelectorAll('[data-by]').forEach(function (b) { b.addEventListener('click', function () { by.value = b.dataset.by; show(); (by.value === 'mobile' ? document.getElementById('lgMobileIn') : document.getElementById('lgEmailIn')).focus(); }); });
    f.querySelectorAll('[data-mode]').forEach(function (b) { b.addEventListener('click', function () { mode.value = b.dataset.mode; show(); }); });
    document.getElementById('lgMobileIn').addEventListener('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 10); });
    show();
  }
  // Resend OTP: wait before the button works again
  var r = document.getElementById('lgResend');
  if (r) {
    var left = parseInt(r.dataset.wait, 10) || 0, label = r.innerHTML;
    (function tick() {
      if (left > 0) { r.disabled = true; r.textContent = 'Resend OTP in ' + left + 's'; left--; setTimeout(tick, 1000); }
      else { r.disabled = false; r.innerHTML = label; }
    })();
  }
  var c = document.getElementById('lgCode');
  if (c) c.addEventListener('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 6); });
})();
</script>
<?php include __DIR__ . '/includes/auth_bottom.php';
