<?php
// App API: common Razorpay payments. Flow: payment_create_order -> open Razorpay Checkout with the returned key_id/order_id -> payment_verify.
// The webhook (razorpay-webhook.php) confirms the payment too, so a closed app still gets its package.
require_once __DIR__ . '/../payments.php';

pl_action('payment_packages', function ($x) {
    $m = isset(PL_PACKAGE_MODULES[$_GET['module'] ?? '']) ? $_GET['module'] : null;
    $hide = $x['uid'] ? [] : ['ads', 'events']; // these prices are shown only after login
    if (in_array($m, $hide, true)) return ['error' => 'Please login to continue.', 'login' => true, '_code' => 401];
    return ['packages' => array_values(array_filter(pl_packages_for($x['cid'], $m), fn($p) => !in_array($p['module'], $hide, true)))];
}, true, false);
pl_action('payment_create_order', fn($x) => pl_txn_create($x['user'], $x['cid'], (int)($_POST['package_id'] ?? 0),
    ($_POST['ref_entity'] ?? '') !== '' ? (string)$_POST['ref_entity'] : null, ($_POST['ref_id'] ?? '') !== '' ? (int)$_POST['ref_id'] : null));
pl_action('payment_verify', fn($x) => pl_txn_verify($x['uid'], (string)($_POST['razorpay_order_id'] ?? ''), (string)($_POST['razorpay_payment_id'] ?? ''), (string)($_POST['razorpay_signature'] ?? '')));
pl_action('payment_history', fn($x) => ['transactions' => array_map('pl_txn_out', rows('SELECT * FROM transactions WHERE user_id=? ORDER BY id DESC LIMIT 100', [$x['uid']]))], false, false);
pl_action('payment_status', function ($x) {
    $t = rows('SELECT * FROM transactions WHERE (id=? OR razorpay_order_id=?) AND user_id=?', [(int)($_GET['id'] ?? 0), (string)($_GET['order_id'] ?? ''), $x['uid']])[0] ?? null;
    return $t ? ['transaction' => pl_txn_out($t)] : ['error' => 'Transaction not found.', 'code' => 'NOT_FOUND', '_code' => 404];
}, false, false);
pl_action('payment_receipt', function ($x) {
    $t = rows("SELECT * FROM transactions WHERE id=? AND user_id=? AND status IN ('paid','refunded')", [(int)($_GET['id'] ?? 0), $x['uid']])[0] ?? null;
    if (!$t) return ['error' => 'Receipt not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    return ['receipt' => pl_txn_out($t) + ['receipt_no' => $t['txn_code'], 'paid_by' => $x['user']['name'], 'email' => $x['user']['email'], 'community' => pl_community_names()[$t['community_id']] ?? null]];
}, false, false);
pl_action('payment_active_packages', fn($x) => ['packages' => pl_user_packages($x['uid'], isset(PL_PACKAGE_MODULES[$_GET['module'] ?? '']) ? $_GET['module'] : null)], false, false);
// own transactions with filters: status, module, from, to (Y-m-d), page
pl_action('my_transactions', function ($x) {
    $w = 'user_id=?'; $a = [$x['uid']];
    $st = (string)($_GET['status'] ?? '');
    if (in_array($st, ['created', 'pending', 'paid', 'failed', 'refunded'], true)) { $w .= ' AND status=?'; $a[] = $st; }
    if (isset(PL_PACKAGE_MODULES[$_GET['module'] ?? ''])) { $w .= ' AND module_key=?'; $a[] = $_GET['module']; }
    foreach (['from' => '>=', 'to' => '<='] as $k => $op)
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET[$k] ?? ''))) { $w .= " AND DATE(created_at) $op ?"; $a[] = $_GET[$k]; }
    $page = max(1, (int)($_GET['page'] ?? 1)); $per = 20;
    $total = (int)scalar("SELECT COUNT(*) FROM transactions WHERE $w", $a);
    return ['transactions' => array_map('pl_txn_out', rows("SELECT * FROM transactions WHERE $w ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $a)),
        'total' => $total, 'page' => $page, 'pages' => (int)ceil($total / $per)];
}, false, false);
pl_action('transaction_details', function ($x) {
    $t = rows('SELECT * FROM transactions WHERE id=? AND user_id=?', [(int)($_GET['id'] ?? 0), $x['uid']])[0] ?? null;
    if (!$t) return ['error' => 'Transaction not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    $up = rows('SELECT starts_at, expires_at, status FROM user_packages WHERE transaction_id=?', [$t['id']])[0] ?? null;
    return ['transaction' => pl_txn_out($t) + ['error' => $t['error_text'], 'community' => pl_community_names()[$t['community_id']] ?? null, 'package_activation' => $up]];
}, false, false);
// every package the user bought, active and expired
pl_action('package_history', function ($x) {
    db()->exec("UPDATE user_packages SET status='expired' WHERE status='active' AND expires_at < NOW()");
    $mod = isset(PL_PACKAGE_MODULES[$_GET['module'] ?? '']) ? $_GET['module'] : null;
    return ['packages' => rows('SELECT up.id, up.package_id, up.module_key module, p.name, up.starts_at, up.expires_at, up.status, up.transaction_id, t.amount, t.txn_code
        FROM user_packages up LEFT JOIN packages p ON p.id=up.package_id LEFT JOIN transactions t ON t.id=up.transaction_id
        WHERE up.user_id=?' . ($mod ? ' AND up.module_key=?' : '') . ' ORDER BY up.id DESC LIMIT 100', $mod ? [$x['uid'], $mod] : [$x['uid']])];
}, false, false);
foreach (['create_payment_order' => 'payment_create_order', 'verify_payment' => 'payment_verify', 'active_package' => 'payment_active_packages'] as $__new => $__old)
    $GLOBALS['PL_ACTIONS'][$__new] = $GLOBALS['PL_ACTIONS'][$__old];
foreach (['payment_history', 'payment_status', 'payment_receipt', 'payment_active_packages', 'payment_verify', 'verify_payment', 'active_package', 'my_transactions', 'transaction_details', 'package_history'] as $__a) pl_action_nocomm($__a);

/* UPI QR. payment_qr_create (POST transaction_id from payment_create_order) -> show qr_image -> poll payment_qr_status until status = paid.
   Payment is verified on the server with Razorpay (and by the qr_code.credited webhook); the app never decides that it is paid. */
pl_action('payment_qr_create', fn($x) => pl_qr_create($x['uid'], (int)($_POST['transaction_id'] ?? 0)));
pl_action('payment_qr_status', function ($x) {
    $t = rows('SELECT * FROM transactions WHERE id=? AND user_id=?', [(int)($_REQUEST['transaction_id'] ?? 0), $x['uid']])[0] ?? null;
    if (!$t) return ['error' => 'Transaction not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    $k = 'qr_check_' . $t['id']; // ask Razorpay at most every 4 seconds per transaction
    if ($t['status'] !== 'paid' && time() - (int)($_SESSION[$k] ?? 0) >= 4) { $_SESSION[$k] = time(); return pl_qr_check($t); }
    return pl_qr_state($t);
}, false, false);
foreach (['payment_qr_create', 'payment_qr_status'] as $__a) pl_action_nocomm($__a);
