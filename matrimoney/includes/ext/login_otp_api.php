<?php
// App API: login with a one-time code (includes/login_otp.php).
//   login_otp / resend_otp : email=...  or  phone=...   -> sends a 6-digit code
//   verify_otp             : code=123456 [logout_oldest=1] -> logs in (same reply as 'login')

$plOtpSend = function ($x) {
    $phone = trim((string)($_POST['phone'] ?? $_POST['mobile'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    if ($email === '' && $phone === '') return ['error' => 'Enter your email or mobile number.', 'code' => 'VALIDATION_ERROR'];
    $r = pl_otp_send($email !== '' ? 'email' : 'mobile', $email !== '' ? $email : $phone);
    if (isset($r['error'])) return $r + ['_code' => ($r['code'] ?? '') === 'VALIDATION_ERROR' ? 422 : 429];
    $out = ['message' => 'If an account exists, a login code has been sent to ' . $r['to'] . '.', 'sent_to' => $r['to'], 'resend_after' => $r['wait'], 'expires_in' => PL_OTP_MINUTES * 60];
    if ($r['dev_code']) $out['dev_code'] = $r['dev_code'];
    return $out;
};
pl_action('login_otp', $plOtpSend, true, true);
pl_action('resend_otp', $plOtpSend, true, true);

pl_action('verify_otp', function ($x) {
    $r = pl_otp_verify((string)($_POST['code'] ?? $_POST['otp'] ?? ''));
    if (isset($r['error'])) return $r + ['_code' => 401];
    $u = $r['user'];
    $blocked = pl_login_status_error($u) ?? pl_login_device_check($u, !empty($_POST['logout_oldest']) && $_POST['logout_oldest'] !== 'false');
    if ($blocked) return $blocked;
    pl_otp_consume($r['otp_id']);
    db()->prepare('DELETE FROM api_login_attempts WHERE email=?')->execute([strtolower((string)$u['email'])]);
    pl_auth_start($u);
    return pl_auth_payload($u, 'Logged in.');
}, true, true);
