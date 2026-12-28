<?php
/* One-time registration fee (Rs 99) for new members.
   - A new account is created with registration_fee_due=1 and must pay before it can use the site / app.
   - Members who joined before this rule (registration_fee_due=0) and admins are never asked to pay.
   - The fee is collected only while Razorpay is set up and the admin setting is on; until then nobody is blocked,
     and unpaid new accounts are asked to pay as soon as payments are switched on.
   - The price is the "Registration fee" package (Admin -> Packages), created automatically at Rs 99. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

pl_need_column('users', 'registration_fee_due', 'TINYINT(1) NOT NULL DEFAULT 0');
pl_need_column('users', 'registration_paid_at', 'DATETIME NULL');
$GLOBALS['PL_SETTINGS']['registration_fee_enabled'] = ['Registration: new members pay the one-time registration fee before using PeopleLink', 1, 'bool'];

const PL_REG_FEE_DEFAULT = 99;
// services included free with registration (shown on the sign-up and payment pages and on these services)
const PL_FREE_SERVICES = [
    ['Community Jobs', 'fa-briefcase', '/peoplelink/first/job/job-search-results.php?scope=community'],
    ['Global Jobs', 'fa-globe', '/peoplelink/first/job/job-search-results.php?scope=global'],
    ['Career Opportunities', 'fa-chart-line', '/peoplelink/first/job/jobs-home.php'],
    ['Emergency Help', 'fa-truck-medical', '/peoplelink/first/community/support-requests.php?category=emergency'],
    ['Education Help', 'fa-graduation-cap', '/peoplelink/first/community/support-requests.php?category=education'],
    ['Near Me: Shops & Services', 'fa-location-dot', '/peoplelink/first/near-me/near-me.php'],
    ['Family Registration', 'fa-people-roof', '/peoplelink/first/m-f-registration/member-family-registration.php'],
];

/* the registration fee package (global, lifetime); created on first use */
function pl_reg_fee_package(): ?array {
    try {
        $p = rows("SELECT * FROM packages WHERE module_key='registration' ORDER BY is_active DESC, id LIMIT 1")[0] ?? null;
        if (!$p) {
            db()->prepare("INSERT INTO packages (community_id, visibility_type, status, is_active, module_key, name, price, validity_days, description, features, sort_order)
                VALUES (NULL, 'global', 'approved', 1, 'registration', 'PeopleLink Registration', ?, 36500, 'One-time registration fee for a PeopleLink member account.', ?, 0)")
                ->execute([PL_REG_FEE_DEFAULT, implode("\n", array_column(PL_FREE_SERVICES, 0))]);
            $p = rows("SELECT * FROM packages WHERE module_key='registration' ORDER BY id LIMIT 1")[0] ?? null;
        }
        return $p;
    } catch (Throwable $e) { return null; }
}
function pl_reg_fee_amount(): float { $p = pl_reg_fee_package(); return $p && (float)$p['price'] > 0 ? (float)$p['price'] : (float)PL_REG_FEE_DEFAULT; }

/* collecting the fee right now? (Razorpay keys set + admin setting on + package active) */
function pl_reg_fee_on(): bool {
    if (!pl_rzp_ready()) return false;
    if (!pl_setting('registration_fee_enabled')) return false;
    $p = pl_reg_fee_package();
    return $p && (int)$p['is_active'] === 1 && (float)$p['price'] > 0;
}

/* does this signed-in user still have to pay before using PeopleLink? */
function pl_reg_fee_due(?array $u): bool {
    if (!$u || ($u['role'] ?? '') === 'admin' || !pl_reg_fee_on()) return false;
    if (!array_key_exists('registration_fee_due', $u)) { try { $u = rows('SELECT role, registration_fee_due FROM users WHERE id=?', [(int)$u['id']])[0] ?? []; } catch (Throwable $e) { return false; } }
    return !empty($u['registration_fee_due']);
}

/* new self-registered member accounts owe the fee */
function pl_reg_fee_mark_new(int $uid): void {
    try { pl_ensure_schema(); db()->prepare("UPDATE users SET registration_fee_due=1 WHERE id=? AND role<>'admin'")->execute([$uid]); } catch (Throwable $e) {}
}

/* paid (called from pl_activate_package) */
function pl_reg_fee_paid(int $uid): void {
    db()->prepare('UPDATE users SET registration_fee_due=0, registration_paid_at=NOW() WHERE id=?')->execute([$uid]);
}

define('PL_REG_FEE_PAGE', '/peoplelink/first/payment/registration-fee.php');

/* website pages: an unpaid new member is sent to the payment page (the payment, receipt, profile-password and logout pages stay open) */
function pl_registration_gate(?array $u): void {
    if (!pl_reg_fee_due($u)) return;
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if (preg_match('#/(payment/|login\.php|logout\.php|signup\.php|forgot-password\.php|reset-password\.php|api\.php|razorpay-webhook\.php|profile/change-password\.php)#', $script)) return;
    header('Location: ' . PL_REG_FEE_PAGE . '?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/peoplelink/first/community-home.php'));
    exit;
}

/* API: what an unpaid new member may still call (account, session and paying the fee) */
const PL_REG_FEE_API_OPEN = ['session', 'logout', 'login', 'register', 'communities', 'community_select', 'community_selected', 'community_details',
    'payment_create_order', 'payment_verify', 'payment_status', 'payment_receipt', 'payment_history', 'registration_fee', 'app_config', 'save_device_token', 'register_device_token', 'remove_device_token',
    'communities_list', 'select_community', 'selected_community', 'create_payment_order', 'verify_payment', 'transaction_details',
    'change_password', 'forgot_password', 'reset_password', 'login_otp', 'resend_otp', 'verify_otp', 'payment_qr_create', 'payment_qr_status', 'phone_otp_send', 'phone_otp_verify'];

