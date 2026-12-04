<?php
/* Issue 20: credentials for Razorpay and SMS (Airtel DLT), the SMS engine with its delivery log, and mobile OTP for registration.
   Credentials: a value filled in config.php wins; otherwise the one saved in Admin > Settings > Payments & SMS Setup (settings table, keys int_*).
   Secrets are never printed back on any page. Loaded from bridge.php. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

/* setting key => config.php constant that overrides it */
const PL_CFG_CONST = ['rzp_key_id' => 'RAZORPAY_KEY_ID', 'rzp_key_secret' => 'RAZORPAY_KEY_SECRET', 'rzp_webhook_secret' => 'RAZORPAY_WEBHOOK_SECRET', 'sms_url_legacy' => 'SMS_API_URL'];
const PL_CFG_SECRETS = ['rzp_key_secret', 'rzp_webhook_secret', 'sms_password'];

function pl_cfg_const(string $k): string {
    $c = PL_CFG_CONST[$k] ?? null;
    return $c && defined($c) ? trim((string)constant($c)) : '';
}
function pl_cfg(string $k): string {
    if (($c = pl_cfg_const($k)) !== '') return $c;
    if (!isset($GLOBALS['PL_CFG_CACHE'])) {
        try { $GLOBALS['PL_CFG_CACHE'] = array_column(rows("SELECT k, v FROM settings WHERE k LIKE 'int\\_%'"), 'v', 'k'); } catch (Throwable $e) { $GLOBALS['PL_CFG_CACHE'] = []; }
    }
    return trim((string)($GLOBALS['PL_CFG_CACHE']['int_' . $k] ?? ''));
}
function pl_cfg_set(string $k, string $v): void { pl_setting_set('int_' . $k, $v); unset($GLOBALS['PL_CFG_CACHE']); }

/* ---------- Razorpay ---------- */
function pl_rzp_key_id(): string { return pl_cfg('rzp_key_id'); }
function pl_rzp_key_secret(): string { return pl_cfg('rzp_key_secret'); }
function pl_rzp_webhook_secret(): string { return pl_cfg('rzp_webhook_secret'); }
function pl_rzp_ready(): bool { return pl_rzp_key_id() !== '' && pl_rzp_key_secret() !== ''; }
function pl_rzp_live(): bool { return str_starts_with(pl_rzp_key_id(), 'rzp_live_'); }

foreach (['razorpay_qr_id' => 'VARCHAR(60) NULL', 'qr_image' => 'VARCHAR(255) NULL', 'qr_expires_at' => 'DATETIME NULL'] as $__c => $__t) pl_need_column('transactions', $__c, $__t);
$GLOBALS['PL_SETTINGS']['upi_qr_enabled'] = ['Payments: offer "Scan UPI QR" (Google Pay, PhonePe, Paytm) next to online payment', 1, 'bool'];
$GLOBALS['PL_SETTINGS']['signup_mobile_otp'] = ['Registration: verify the mobile number with an SMS OTP (website)', 1, 'bool'];
$GLOBALS['PL_SETTINGS']['signup_mobile_otp_app'] = ['Registration: also require the SMS OTP in the mobile app (turn on after the app sends the OTP)', 0, 'bool'];

/* ---------- SMS (Airtel IQ / DLT) ---------- */

const PL_SMS_AIRTEL_URL = 'https://iqsms.airtel.in/api/v1/send-sms';
/* purpose => [label, default text]. {#var#} = a DLT variable; the text must match the template approved on the DLT portal exactly. */
const PL_SMS_TEMPLATES = [
    'otp_login' => ['Login OTP', '{#var#} is your OTP to log in to PeopleLink Communities. It is valid for 10 minutes. Do not share it with anyone. - PeopleLink Technologies'],
    'otp_signup' => ['Registration OTP', '{#var#} is your OTP to verify your mobile number on PeopleLink Communities. It is valid for 10 minutes. Do not share it with anyone. - PeopleLink Technologies'],
    'payment' => ['Payment received', 'Payment of Rs {#var#} received for {#var#}. Transaction ID {#var#}. Thank you - PeopleLink Communities'],
    'alert' => ['Account alert', 'PeopleLink Communities: {#var#}'],
];

pl_need_table('sms_log', "CREATE TABLE IF NOT EXISTS sms_log (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, phone VARCHAR(20) NOT NULL, purpose VARCHAR(20) NOT NULL,
    template_id VARCHAR(40) NULL, message VARCHAR(500) NULL, status VARCHAR(15) NOT NULL DEFAULT 'sent', provider_ref VARCHAR(100) NULL, http_code SMALLINT NULL,
    response VARCHAR(255) NULL, dlr_status VARCHAR(40) NULL, delivered_at DATETIME NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    KEY idx_created (created_at), KEY idx_ref (provider_ref), KEY idx_phone (phone)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

function pl_sms_provider(): string {
    $p = pl_cfg('sms_provider');
    if ($p === '' && pl_cfg_const('sms_url_legacy') !== '') return 'url'; // older setup: SMS_API_URL in config.php
    return in_array($p, ['airtel', 'url'], true) ? $p : '';
}
function pl_sms_ready(): bool {
    $p = pl_sms_provider();
    if ($p === 'airtel') return pl_cfg('sms_customer_id') !== '' && pl_cfg('sms_username') !== '' && pl_cfg('sms_password') !== '' && pl_cfg('sms_sender_id') !== '';
    if ($p === 'url') return (pl_cfg('sms_url') ?: pl_cfg_const('sms_url_legacy')) !== '';
    return false;
}
function pl_sms_template(string $purpose): array {
    $def = PL_SMS_TEMPLATES[$purpose] ?? ['', '{#var#}'];
    return ['id' => pl_cfg('tpl_' . $purpose . '_id'), 'text' => pl_cfg('tpl_' . $purpose . '_text') ?: $def[1]];
}
function pl_sms_render(string $text, array $vars): string {
    $vars = array_values($vars);
    $i = 0;
    return preg_replace_callback('/\{#var#\}/i', function () use (&$i, $vars) { return (string)($vars[$i++] ?? ''); }, $text);
}
function pl_phone10(?string $p): string {
    $d = preg_replace('/\D/', '', (string)$p);
    if (strlen($d) === 12 && str_starts_with($d, '91')) $d = substr($d, 2);
    if (strlen($d) === 11 && $d[0] === '0') $d = substr($d, 1);
    return preg_match('/^[6-9]\d{9}$/', $d) ? $d : '';
}
function pl_mask_phone(string $p): string { return strlen($p) >= 4 ? str_repeat('*', max(0, strlen($p) - 4)) . substr($p, -4) : $p; }

/* Sends one SMS from an approved template and logs it. $secret = a value (OTP) that must not be stored in the log.
   ['ok'=>bool, 'error'=>..., 'log_id'=>id] */
function pl_sms_send(string $phone, string $purpose, array $vars, ?int $uid = null, ?string $secret = null): array {
    $p10 = pl_phone10($phone);
    if ($p10 === '') return ['ok' => false, 'error' => 'Invalid mobile number.'];
    if (!pl_sms_ready()) return ['ok' => false, 'error' => 'SMS is not set up.'];
    $tpl = pl_sms_template($purpose);
    $msg = pl_sms_render($tpl['text'], $vars);
    $provider = pl_sms_provider();
    $http = 0; $ref = null; $resp = '';
    if ($provider === 'airtel') {
        $body = ['customerId' => pl_cfg('sms_customer_id'), 'destinationAddress' => ['91' . $p10], 'message' => $msg, 'sourceAddress' => pl_cfg('sms_sender_id'),
            'messageType' => pl_cfg('sms_message_type') ?: 'SERVICE_IMPLICIT', 'dltTemplateId' => $tpl['id'], 'entityId' => pl_cfg('sms_entity_id'),
            'otp' => str_starts_with($purpose, 'otp'), 'metaData' => ['purpose' => $purpose]];
        $ch = curl_init(pl_cfg('sms_url') ?: PL_SMS_AIRTEL_URL);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($body),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json', 'Authorization: Basic ' . base64_encode(pl_cfg('sms_username') . ':' . pl_cfg('sms_password'))]]);
    } else {
        $url = str_replace(['{phone}', '{phone10}', '{message}', '{template_id}', '{entity_id}', '{sender}'],
            [rawurlencode('91' . $p10), $p10, rawurlencode($msg), rawurlencode($tpl['id']), rawurlencode(pl_cfg('sms_entity_id')), rawurlencode(pl_cfg('sms_sender_id'))],
            pl_cfg('sms_url') ?: pl_cfg_const('sms_url_legacy'));
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
    }
    $out = curl_exec($ch); $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
    $resp = $out === false ? 'Connection error: ' . $err : (string)$out;
    $j = json_decode($resp, true);
    if (is_array($j)) $ref = (string)($j['messageRequestId'] ?? $j['messageId'] ?? $j['message_id'] ?? $j['id'] ?? $j['data']['messageRequestId'] ?? '') ?: null;
    $ok = $out !== false && $http >= 200 && $http < 300 && !(is_array($j) && (isset($j['error']) || (isset($j['status']) && in_array(strtolower((string)$j['status']), ['error', 'failed', 'failure'], true))));
    $logMsg = $secret !== null ? str_replace($secret, str_repeat('*', strlen($secret)), $msg) : $msg;
    try {
        db()->prepare('INSERT INTO sms_log (user_id, phone, purpose, template_id, message, status, provider_ref, http_code, response) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([$uid, $p10, $purpose, $tpl['id'] ?: null, mb_substr($logMsg, 0, 500), $ok ? 'sent' : 'failed', $ref, $http ?: null, mb_substr($resp, 0, 255)]);
        $logId = (int)db()->lastInsertId();
    } catch (Throwable $e) { error_log('PL sms log: ' . $e->getMessage()); $logId = 0; }
    return $ok ? ['ok' => true, 'log_id' => $logId] : ['ok' => false, 'error' => 'The SMS could not be sent. Please try again in a moment.', 'log_id' => $logId];
}

/* delivery report URL for the SMS provider (signed) */
function pl_sms_dlr_key(): string { return substr(hash_hmac('sha256', 'sms-dlr', pl_mat_email_secret()), 0, 24); }
function pl_sms_dlr_url(): string { return DASHBOARD_URL . 'sms-dlr.php?key=' . pl_sms_dlr_key(); }

/* ---------- mobile OTP for registration (no account yet, so it is tied to the number and this browser) ---------- */

pl_need_table('phone_otps', "CREATE TABLE IF NOT EXISTS phone_otps (id INT AUTO_INCREMENT PRIMARY KEY, phone VARCHAR(15) NOT NULL, purpose VARCHAR(20) NOT NULL,
    code_hash VARCHAR(255) NOT NULL, attempts TINYINT NOT NULL DEFAULT 0, expires_at DATETIME NOT NULL, used_at DATETIME NULL, ip VARCHAR(45) NULL, sms_log_id INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP, KEY idx_phone (phone, purpose, created_at), KEY idx_ip (ip, created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

const PL_PHONE_OTP_MINUTES = 10;
const PL_PHONE_OTP_RESEND = 30;

/* is the SMS OTP needed for a new account? ($app = request from the mobile app) */
function pl_signup_otp_required(bool $app = false): bool {
    if (!pl_setting($app ? 'signup_mobile_otp_app' : 'signup_mobile_otp')) return false;
    return pl_sms_ready() || (function_exists('pl_reset_is_local') && pl_reset_is_local());
}

function pl_phone_otp_send(string $phone, string $purpose = 'signup'): array {
    $p = pl_phone10($phone);
    if ($p === '') return ['error' => 'Enter a valid 10-digit mobile number.', 'code' => 'VALIDATION_ERROR'];
    $local = function_exists('pl_reset_is_local') && pl_reset_is_local();
    if (!pl_sms_ready() && !$local) return ['error' => 'Mobile verification is not available right now. Please try again later.', 'code' => 'SMS_NOT_READY'];
    if ($purpose === 'signup' && scalar("SELECT COUNT(*) FROM users WHERE phone<>'' AND RIGHT(REGEXP_REPLACE(phone, '[^0-9]', ''), 10)=?", [$p]))
        return ['error' => 'This mobile number is already registered. Please log in instead.', 'code' => 'PHONE_EXISTS'];
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $last = rows('SELECT created_at FROM phone_otps WHERE phone=? AND purpose=? ORDER BY id DESC LIMIT 1', [$p, $purpose])[0]['created_at'] ?? null;
    if ($last && ($w = PL_PHONE_OTP_RESEND - (time() - strtotime($last))) > 0) return ['error' => "Please wait $w seconds before asking for a new code.", 'code' => 'OTP_WAIT', 'wait' => $w];
    if (scalar('SELECT COUNT(*) FROM phone_otps WHERE phone=? AND created_at > NOW() - INTERVAL 1 HOUR', [$p]) >= 5
        || scalar('SELECT COUNT(*) FROM phone_otps WHERE ip=? AND created_at > NOW() - INTERVAL 1 HOUR', [$ip]) >= 20)
        return ['error' => 'Too many codes requested. Please try again after some time.', 'code' => 'RATE_LIMITED'];
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    db()->prepare('UPDATE phone_otps SET used_at=NOW() WHERE phone=? AND purpose=? AND used_at IS NULL')->execute([$p, $purpose]); // only the newest code works
    $s = ['ok' => true, 'log_id' => null];
    if (pl_sms_ready()) {
        $s = pl_sms_send($p, 'otp_' . $purpose, [$code], null, $code);
        if (!$s['ok'] && !$local) return ['error' => $s['error'], 'code' => 'SMS_FAILED'];
    }
    db()->prepare('INSERT INTO phone_otps (phone, purpose, code_hash, expires_at, ip, sms_log_id) VALUES (?,?,?, NOW() + INTERVAL ' . PL_PHONE_OTP_MINUTES . ' MINUTE, ?, ?)')
        ->execute([$p, $purpose, password_hash($code, PASSWORD_DEFAULT), $ip, $s['log_id'] ?: null]);
    return ['ok' => true, 'message' => 'OTP sent to ' . pl_mask_phone($p) . '.', 'to' => pl_mask_phone($p), 'wait' => PL_PHONE_OTP_RESEND, 'expires_in' => PL_PHONE_OTP_MINUTES * 60,
        'dev_code' => $local ? $code : null]; // XAMPP: no SMS, the code is shown for testing on this computer only
}

/* checks the code; a verified number stays verified in this session for 30 minutes */
function pl_phone_otp_verify(string $phone, string $code, string $purpose = 'signup'): array {
    $p = pl_phone10($phone);
    if ($p !== '' && pl_phone_verified($p, $purpose)) return ['ok' => true];
    $code = preg_replace('/\D/', '', $code);
    if ($p === '' || strlen($code) !== 6) return ['error' => 'Enter the 6-digit OTP sent to your mobile.', 'code' => 'OTP_MISSING'];
    $row = rows('SELECT * FROM phone_otps WHERE phone=? AND purpose=? AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1', [$p, $purpose])[0] ?? null;
    if (!$row) return ['error' => 'This OTP has expired. Please tap "Resend OTP".', 'code' => 'OTP_INVALID'];
    if ((int)$row['attempts'] >= 5) return ['error' => 'Too many wrong codes. Please tap "Resend OTP".', 'code' => 'OTP_LOCKED'];
    if (!password_verify($code, $row['code_hash'])) {
        db()->prepare('UPDATE phone_otps SET attempts=attempts+1 WHERE id=?')->execute([(int)$row['id']]);
        $left = 4 - (int)$row['attempts'];
        return ['error' => $left > 0 ? "Wrong OTP. $left " . ($left === 1 ? 'try' : 'tries') . ' left.' : 'Too many wrong codes. Please tap "Resend OTP".', 'code' => 'OTP_WRONG'];
    }
    db()->prepare('UPDATE phone_otps SET used_at=NOW() WHERE id=?')->execute([(int)$row['id']]);
    $_SESSION['pl_phone_ok'][$purpose] = ['phone' => $p, 'at' => time()];
    return ['ok' => true, 'message' => 'Mobile number verified.'];
}
function pl_phone_verified(string $phone, string $purpose = 'signup'): bool {
    $v = $_SESSION['pl_phone_ok'][$purpose] ?? null;
    return $v && $v['phone'] === pl_phone10($phone) && time() - (int)$v['at'] < 1800;
}
