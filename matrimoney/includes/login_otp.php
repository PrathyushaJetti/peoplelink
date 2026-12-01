<?php
// Login with a one-time code (OTP) sent to the account's email or mobile number.
// Security: 6-digit random codes, only a hash is stored, 10-minute expiry, 5 wrong tries per code,
// 30-second resend wait, at most 5 codes per account and 20 per IP address per hour,
// and the code is tied to the browser session that asked for it.
require_once __DIR__ . '/password_reset.php'; // pl_reset_is_local()

pl_need_table('login_otps', 'CREATE TABLE IF NOT EXISTS login_otps (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, channel VARCHAR(10) NOT NULL,
    code_hash VARCHAR(255) NOT NULL, attempts TINYINT NOT NULL DEFAULT 0, expires_at DATETIME NOT NULL, used_at DATETIME NULL, ip VARCHAR(45) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP, KEY idx_user (user_id, created_at), KEY idx_ip (ip, created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

const PL_OTP_MINUTES = 10;
const PL_OTP_MAX_TRIES = 5;
const PL_OTP_RESEND_SECONDS = 30;

/* SMS is available once the provider URL is set in config.php (SMS_API_URL) */
function pl_otp_sms_ready(): bool { return defined('SMS_API_URL') && SMS_API_URL !== ''; }

/* 'email' + address or 'mobile' + 10-digit number -> ['user'=>row|null] or ['error'=>...] */
function pl_otp_find_user(string $type, string $value): array {
    if ($type === 'mobile') {
        $m = substr(preg_replace('/\D/', '', $value), -10);
        if (!preg_match('/^[6-9]\d{9}$/', $m)) return ['error' => 'Enter a valid 10-digit mobile number.'];
        $hits = rows("SELECT * FROM users WHERE phone<>'' AND RIGHT(REGEXP_REPLACE(phone, '[^0-9]', ''), 10)=?", [$m]);
        if (count($hits) > 1) return ['error' => 'This mobile number is linked to more than one account. Please log in with your email instead.'];
        return ['user' => $hits[0] ?? null, 'value' => $m];
    }
    $e = strtolower(trim($value));
    if (!filter_var($e, FILTER_VALIDATE_EMAIL)) return ['error' => 'Enter a valid email address.'];
    return ['user' => rows('SELECT * FROM users WHERE LOWER(email)=? LIMIT 1', [$e])[0] ?? null, 'value' => $e];
}

function pl_otp_mask(string $type, string $v): string {
    if ($type === 'mobile') return '******' . substr($v, -4);
    [$a, $d] = explode('@', $v, 2) + [1 => ''];
    return substr($a, 0, 2) . str_repeat('*', max(1, strlen($a) - 2)) . '@' . $d;
}

/* Sends (or re-sends) a code. The answer never says whether the account exists.
   Returns ['ok'=>true,'to'=>masked,'wait'=>seconds,'dev_code'=>code on this computer only] or ['error'=>...,'wait'=>seconds] */
function pl_otp_send(string $type, string $value): array {
    $type = $type === 'mobile' ? 'mobile' : 'email';
    if ($type === 'mobile' && !pl_otp_sms_ready() && !pl_reset_is_local())
        return ['error' => 'Login with mobile OTP will be available soon. Please use Email OTP or your password for now.', 'code' => 'SMS_NOT_READY'];
    $f = pl_otp_find_user($type, $value);
    if (isset($f['error'])) return ['error' => $f['error'], 'code' => 'VALIDATION_ERROR'];
    $u = $f['user']; $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $p = $_SESSION['pl_otp'] ?? null;
    if ($p && $p['type'] === $type && $p['value'] === $f['value'] && time() - (int)$p['sent'] < PL_OTP_RESEND_SECONDS)
        return ['error' => 'Please wait a few seconds before asking for a new code.', 'code' => 'OTP_WAIT', 'wait' => PL_OTP_RESEND_SECONDS - (time() - (int)$p['sent'])];
    if ((int)scalar('SELECT COUNT(*) FROM login_otps WHERE ip=? AND created_at > NOW() - INTERVAL 1 HOUR', [$ip]) >= 20)
        return ['error' => 'Too many codes requested. Please try again later.', 'code' => 'RATE_LIMITED'];
    $dev = null;
    if ($u && !in_array($u['status'] ?? 'active', ['suspended', 'deleted'], true)
        && (int)scalar('SELECT COUNT(*) FROM login_otps WHERE user_id=? AND created_at > NOW() - INTERVAL 1 HOUR', [$u['id']]) < 5) {
        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        db()->prepare('UPDATE login_otps SET used_at=NOW() WHERE user_id=? AND used_at IS NULL')->execute([(int)$u['id']]); // only the newest code works
        db()->prepare('INSERT INTO login_otps (user_id, channel, code_hash, expires_at, ip) VALUES (?,?,?, NOW() + INTERVAL ' . PL_OTP_MINUTES . ' MINUTE, ?)')
            ->execute([(int)$u['id'], $type === 'mobile' ? 'sms' : 'email', password_hash($code, PASSWORD_DEFAULT), $ip]);
        $msg = "$code is your PeopleLink login code. It is valid for " . PL_OTP_MINUTES . " minutes. Do not share it with anyone.";
        if ($type === 'mobile') {
            if (pl_otp_sms_ready()) {
                $ch = curl_init(str_replace(['{phone}', '{message}'], [rawurlencode('91' . $f['value']), rawurlencode($msg)], SMS_API_URL));
                curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8]); curl_exec($ch); curl_close($ch);
            }
        } else {
            @mail($u['email'], 'Your PeopleLink login code: ' . $code, "Hello {$u['name']},\n\n$msg\n\nIf you did not try to log in, you can ignore this email.\n\nPeopleLink",
                "From: PeopleLink <no-reply@" . BASE_DOMAIN . ">\r\nContent-Type: text/plain; charset=UTF-8");
        }
        if (pl_reset_is_local()) $dev = $code; // XAMPP has no mail server / SMS: show the code for local testing only
    }
    // remember who this browser is logging in as (uid 0 = no such account, so every code fails)
    $_SESSION['pl_otp'] = ['type' => $type, 'value' => $f['value'], 'uid' => $u ? (int)$u['id'] : 0, 'sent' => time()];
    return ['ok' => true, 'to' => pl_otp_mask($type, $f['value']), 'wait' => PL_OTP_RESEND_SECONDS, 'dev_code' => $dev];
}

/* Checks the code for the login this browser started. ['user'=>row] or ['error'=>...] */
function pl_otp_verify(string $code): array {
    $p = $_SESSION['pl_otp'] ?? null;
    if (!$p) return ['error' => 'Please request a login code first.', 'code' => 'OTP_MISSING'];
    $code = preg_replace('/\D/', '', $code);
    if (strlen($code) !== 6) return ['error' => 'Enter the 6-digit code.', 'code' => 'VALIDATION_ERROR'];
    $row = $p['uid'] ? (rows('SELECT * FROM login_otps WHERE user_id=? AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1', [$p['uid']])[0] ?? null) : null;
    if (!$p['uid'] || !$row) return ['error' => 'This code is not valid or has expired. Please request a new code.', 'code' => 'OTP_INVALID'];
    if ((int)$row['attempts'] >= PL_OTP_MAX_TRIES) return ['error' => 'Too many wrong codes. Please request a new code.', 'code' => 'OTP_LOCKED'];
    if (!password_verify($code, $row['code_hash'])) {
        db()->prepare('UPDATE login_otps SET attempts=attempts+1 WHERE id=?')->execute([(int)$row['id']]);
        $left = PL_OTP_MAX_TRIES - (int)$row['attempts'] - 1;
        return ['error' => $left > 0 ? "Wrong code. $left " . ($left === 1 ? 'try' : 'tries') . ' left.' : 'Too many wrong codes. Please request a new code.', 'code' => 'OTP_WRONG'];
    }
    $u = rows('SELECT * FROM users WHERE id=?', [$p['uid']])[0] ?? null;
    if (!$u) return ['error' => 'Account not found.', 'code' => 'OTP_INVALID'];
    return ['user' => $u, 'otp_id' => (int)$row['id']];
}

/* call after the status and device checks passed, right before logging in */
function pl_otp_consume(int $otpId): void {
    db()->prepare('UPDATE login_otps SET used_at=NOW() WHERE id=?')->execute([$otpId]);
    unset($_SESSION['pl_otp']);
}
