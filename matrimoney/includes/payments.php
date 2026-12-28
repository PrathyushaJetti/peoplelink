<?php
// Common Razorpay payment engine for all PeopleLink modules.
// The price always comes from the packages table on the server - never from the app.
require_once __DIR__ . '/bridge.php';

function pl_rzp(string $method, string $path, ?array $body = null): array {
    if (!pl_rzp_ready()) return [0, ['error' => ['description' => 'Razorpay keys are not set (Admin > Settings > Payments & SMS Setup).']]];
    $ch = curl_init('https://api.razorpay.com/v1/' . ltrim($path, '/'));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_USERPWD => pl_rzp_key_id() . ':' . pl_rzp_key_secret(), CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    $res = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
    return [$code, json_decode((string)$res, true) ?: ['error' => ['description' => $err ?: 'No response from Razorpay.']]];
}

function pl_txn(int $id): ?array { return rows('SELECT * FROM transactions WHERE id=?', [$id])[0] ?? null; }

function pl_packages_for(int $cid, ?string $module = null): array {
    $a = [$cid]; $w = "is_active=1 AND (community_id=? OR visibility_type='global')";
    if ($module) { $w .= ' AND module_key=?'; $a[] = $module; }
    return array_map(fn($p) => ['id' => (int)$p['id'], 'module' => $p['module_key'], 'name' => $p['name'], 'price' => (float)$p['price'], 'validity_days' => (int)$p['validity_days'],
        'description' => $p['description'], 'features' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$p['features']))))],
        rows("SELECT * FROM packages WHERE $w ORDER BY sort_order, price", $a));
}

function pl_txn_create(array $user, int $cid, int $packageId, ?string $refEntity = null, ?int $refId = null): array {
    $pk = rows("SELECT * FROM packages WHERE id=? AND is_active=1 AND (community_id=? OR visibility_type='global')", [$packageId, $cid])[0] ?? null;
    if (!$pk) return ['error' => 'This package is not available.', 'code' => 'NOT_FOUND', '_code' => 404];
    if ((float)$pk['price'] <= 0) return ['error' => 'This package has no price set.', 'code' => 'VALIDATION_ERROR'];
    // no gateway keys yet: say so clearly and do not leave a failed transaction behind
    if (!pl_rzp_ready())
        return ['error' => 'Online payment is not set up yet. Please contact support.', 'code' => 'PAYMENT_NOT_CONFIGURED', '_code' => 503];
    // No second payment for the same thing a moment later (double tap, two tabs); the one-time registration fee only once
    if ($pk['module_key'] === 'registration' && function_exists('pl_reg_fee_due') && !pl_reg_fee_due($user))
        return ['error' => 'Your registration fee is already paid.', 'code' => 'ALREADY_PAID', '_code' => 409];
    $recent = rows("SELECT txn_code FROM transactions WHERE user_id=? AND package_id=? AND status='paid' AND paid_at > NOW() - INTERVAL 10 MINUTE AND (ref_entity <=> ?) AND (ref_id <=> ?) LIMIT 1",
        [(int)$user['id'], (int)$pk['id'], $refEntity, $refId])[0] ?? null;
    if ($recent && $refEntity !== 'event') return ['error' => 'You have just paid for this package (Transaction ID ' . $recent['txn_code'] . '). Please check My Payments before paying again.', 'code' => 'ALREADY_PAID', '_code' => 409];
    // fee packages pay for one listing, ad or event, and only that kind of package can pay for it
    $feeFor = ['mp_listing' => 'marketplace', 'ad' => 'ads', 'event' => 'events'];
    if (($need = array_search($pk['module_key'], $feeFor, true) ?: null) !== (isset($feeFor[$refEntity ?? '']) ? $refEntity : null))
        return ['error' => $refEntity === null ? 'Choose what you are paying for first.' : 'This package cannot be used here.', 'code' => 'VALIDATION_ERROR'];
    $qty = 1; $amount = (float)$pk['price']; $pkName = $pk['name'];
    if ($refEntity !== null) {
        $RE = pl_entity($refEntity);
        if (!$RE || !$refId || !scalar("SELECT COUNT(*) FROM {$RE['table']} WHERE id=? AND user_id=?", [$refId, (int)$user['id']])) return ['error' => 'Item to pay for was not found.', 'code' => 'NOT_FOUND', '_code' => 404];
        if ($refEntity === 'mp_listing' && scalar("SELECT COUNT(*) FROM mp_listings WHERE id=? AND payment_status='paid'", [$refId])) return ['error' => 'The fee for this listing is already paid.', 'code' => 'ALREADY_PAID', '_code' => 409];
        if (in_array($refEntity, ['ad', 'event'], true)) {
            $ch = pl_ads_charge($pk, $refEntity, pl_entity_row($RE, (int)$refId));
            if (!empty($ch['error'])) return $ch;
            ['qty' => $qty, 'amount' => $amount, 'name' => $pkName] = $ch;
        }
    }
    db()->prepare("INSERT INTO transactions (user_id, community_id, module_key, package_id, package_name, ref_entity, ref_id, amount, qty, status) VALUES (?,?,?,?,?,?,?,?,?, 'created')")
        ->execute([(int)$user['id'], $cid ?: null, $pk['module_key'], $pk['id'], mb_substr($pkName, 0, 120), $refEntity, $refId, $amount, $qty]);
    $id = (int)db()->lastInsertId(); $code = 'PL-TXN-' . (100000 + $id);
    db()->prepare('UPDATE transactions SET txn_code=? WHERE id=?')->execute([$code, $id]);
    [$http, $o] = pl_rzp('POST', 'orders', ['amount' => (int)round($amount * 100), 'currency' => 'INR', 'receipt' => $code,
        'notes' => ['txn_id' => (string)$id, 'user_id' => (string)$user['id'], 'module' => (string)$pk['module_key'], 'package' => (string)$pk['name']]]);
    if ($http !== 200 || empty($o['id'])) {
        $msg = mb_substr((string)($o['error']['description'] ?? 'Could not create the payment order.'), 0, 255);
        db()->prepare("UPDATE transactions SET status='failed', error_text=? WHERE id=?")->execute([$msg, $id]);
        return ['error' => 'Payment could not be started. Please try again.', 'code' => 'PAYMENT_FAILED', 'detail' => $msg, '_code' => 502];
    }
    db()->prepare("UPDATE transactions SET razorpay_order_id=?, status='pending' WHERE id=?")->execute([$o['id'], $id]);
    return ['message' => 'Order created.', 'transaction_id' => $id, 'txn_code' => $code, 'key_id' => pl_rzp_key_id(), 'order_id' => $o['id'],
        'amount' => (int)$o['amount'], 'currency' => $o['currency'], 'name' => 'PeopleLink', 'description' => $pkName,
        'prefill' => ['name' => $user['name'], 'email' => $user['email'], 'contact' => $user['phone'] ?? ''], 'qr_enabled' => pl_qr_enabled()];
}

function pl_activate_package(array $t): void {
    if (!$t['package_id'] || scalar('SELECT COUNT(*) FROM user_packages WHERE transaction_id=?', [$t['id']])) return;
    $pk = rows('SELECT * FROM packages WHERE id=?', [$t['package_id']])[0] ?? null;
    if (!$pk) return;
    // a package for one listing, ad or event starts now; the others follow on from the current one
    $last = $t['ref_entity'] ? null : rows("SELECT MAX(expires_at) m FROM user_packages WHERE user_id=? AND module_key=? AND status='active' AND expires_at > NOW()", [$t['user_id'], $t['module_key']])[0]['m'] ?? null;
    $start = $last ?: date('Y-m-d H:i:s');
    $end = date('Y-m-d H:i:s', strtotime($start . ' +' . max(1, (int)$pk['validity_days']) . ' days'));
    db()->prepare("INSERT INTO user_packages (user_id, community_id, package_id, module_key, transaction_id, starts_at, expires_at, status) VALUES (?,?,?,?,?,?,?, 'active')")
        ->execute([$t['user_id'], $t['community_id'], $pk['id'], $t['module_key'], $t['id'], $start, $end]);
    $upId = (int)db()->lastInsertId();
    if ($t['module_key'] === 'jobs') pl_job_package_activated($t, $pk, $upId, $end);
    if ($t['module_key'] === 'matrimony') try { pl_mat_membership_started($upId); } catch (Throwable $e) { error_log('PL mat alert: ' . $e->getMessage()); }
    if ($t['module_key'] === 'registration') pl_reg_fee_paid((int)$t['user_id']); // one-time registration fee
    if ($t['ref_entity'] === 'mp_listing' && $t['ref_id']) pl_mp_fee_paid($t); // marketplace listing fee
    if (in_array($t['ref_entity'], ['ad', 'event'], true) && $t['ref_id']) pl_ads_paid($t); // ad package / event posting fee
}

/* Idempotent: safe to call from the app callback, the webhook and admin reconcile.
   A second, different captured payment for a transaction that is already paid (e.g. paid by QR and by checkout) is refunded automatically. */
function pl_txn_paid(array $t, array $payment, ?string $signature = null): void {
    if (in_array($t['status'], ['paid', 'refunded'], true)) {
        if (!empty($payment['id']) && $payment['id'] !== $t['razorpay_payment_id'] && ($payment['status'] ?? '') === 'captured') pl_txn_refund_duplicate($t, $payment);
        return;
    }
    db()->prepare("UPDATE transactions SET status='paid', razorpay_payment_id=?, razorpay_signature=COALESCE(?, razorpay_signature), method=?, paid_at=NOW(), raw=?, error_text=NULL WHERE id=? AND status<>'paid'")
        ->execute([$payment['id'] ?? null, $signature, $payment['method'] ?? null, json_encode($payment), $t['id']]);
    $t = pl_txn((int)$t['id']);
    pl_activate_package($t);
    pl_audit('payment:paid', null, (int)$t['id'], $t['txn_code'] . ' ' . $t['amount'], $t['community_id'] ? (int)$t['community_id'] : null);
    admin_notify('payment', 'Payment received: ₹' . number_format((float)$t['amount'], 2), pl_an_user_name((int)$t['user_id']) . ' paid for ' . $t['package_name'] . ' (' . (PL_PACKAGE_MODULES[$t['module_key']] ?? $t['module_key']) . ') · ' . $t['txn_code'] . ($t['method'] ? ' · ' . strtoupper(str_replace('_', ' ', $t['method'])) : '') . '.', 'admin/transactions.php?view=' . (int)$t['id'], $t['community_id'] ? (int)$t['community_id'] : null, 'transactions', (int)$t['id']);
    pl_notify_user((int)$t['user_id'], $t['community_id'] ? (int)$t['community_id'] : null, 'Payment successful', 'Your payment of ₹' . number_format((float)$t['amount'], 2) . ' for ' . $t['package_name'] . ' is confirmed. Receipt: ' . $t['txn_code'], 'payment', 'transactions', (int)$t['id']);
    if ($t['razorpay_qr_id'] ?? null) pl_qr_close($t); // paid: the QR cannot be paid a second time
    // payment SMS (only when its DLT template ID is saved)
    if (pl_sms_ready() && pl_sms_template('payment')['id'] !== '' && ($ph = (string)(rows('SELECT phone FROM users WHERE id=?', [(int)$t['user_id']])[0]['phone'] ?? '')) !== '')
        try { pl_sms_send($ph, 'payment', [number_format((float)$t['amount'], 2, '.', ''), mb_substr((string)$t['package_name'], 0, 30), $t['txn_code']], (int)$t['user_id']); } catch (Throwable $e) { error_log('PL pay sms: ' . $e->getMessage()); }
}

/* The same transaction was paid twice: refund the extra payment in full and record it (once per payment) */
function pl_txn_refund_duplicate(array $t, array $payment): void {
    if (scalar("SELECT COUNT(*) FROM audit_log WHERE action='payment:duplicate_refund' AND entity_id=? AND details LIKE ?", [(int)$t['id'], $payment['id'] . ' refunded%'])) return;
    if (($payment['amount_refunded'] ?? 0) >= ($payment['amount'] ?? 1)) return; // already refunded at Razorpay
    [$http, $r] = pl_rzp('POST', 'payments/' . rawurlencode($payment['id']) . '/refund', ['amount' => (int)$payment['amount'], 'notes' => ['reason' => 'Duplicate payment for ' . $t['txn_code']]]);
    $ok = $http === 200;
    admin_notify('payment', $ok ? 'Duplicate payment refunded automatically' : 'Duplicate payment — refund FAILED, please refund manually', $t['txn_code'] . ': extra payment ' . $payment['id'] . ' of ₹' . number_format($payment['amount'] / 100, 2) . '.', 'admin/transactions.php?view=' . (int)$t['id'], $t['community_id'] ? (int)$t['community_id'] : null, 'transactions', (int)$t['id'], 1);
    pl_audit('payment:duplicate_refund', null, (int)$t['id'], $payment['id'] . ($ok ? ' refunded ' : ' REFUND FAILED ') . ($payment['amount'] / 100) . ($ok ? '' : ': ' . ($r['error']['description'] ?? 'error')), $t['community_id'] ? (int)$t['community_id'] : null);
    pl_notify_user((int)$t['user_id'], $t['community_id'] ? (int)$t['community_id'] : null, $ok ? 'Duplicate payment refunded' : 'Duplicate payment received',
        $ok ? 'You paid twice for ' . $t['package_name'] . '. The extra ₹' . number_format($payment['amount'] / 100, 2) . ' has been refunded and will reach your account in 5-7 working days.'
            : 'You paid twice for ' . $t['package_name'] . '. Our team will refund the extra payment. Reference: ' . $payment['id'], 'payment', 'transactions', (int)$t['id']);
}

/* ---------- UPI QR (Razorpay QR Codes: Google Pay, PhonePe, Paytm, BHIM, any UPI app) ---------- */

function pl_qr_enabled(): bool { return pl_rzp_ready() && (bool)pl_setting('upi_qr_enabled'); }

/* a single-use QR for exactly this transaction's amount; the same QR is returned while it is still valid */
function pl_qr_create(int $uid, int $txnId): array {
    $t = rows('SELECT * FROM transactions WHERE id=? AND user_id=?', [$txnId, $uid])[0] ?? null;
    if (!$t) return ['error' => 'Transaction not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    if ($t['status'] === 'paid') return pl_qr_state($t);
    if (!in_array($t['status'], ['created', 'pending'], true)) return ['error' => 'This payment can no longer be completed. Please start again.', 'code' => 'PAYMENT_CLOSED'];
    if (!pl_qr_enabled()) return ['error' => 'UPI QR payment is not available right now.', 'code' => 'QR_NOT_READY', '_code' => 503];
    if ($t['razorpay_qr_id'] && $t['qr_expires_at'] && strtotime($t['qr_expires_at']) > time() + 60) return pl_qr_state($t);
    $close = time() + 15 * 60;
    [$http, $q] = pl_rzp('POST', 'payments/qr_codes', ['type' => 'upi_qr', 'name' => 'PeopleLink Communities', 'usage' => 'single_use', 'fixed_amount' => true,
        'payment_amount' => (int)round($t['amount'] * 100), 'description' => mb_substr($t['package_name'] . ' · ' . $t['txn_code'], 0, 100), 'close_by' => $close,
        'notes' => ['txn_id' => (string)$t['id'], 'txn_code' => (string)$t['txn_code']]]);
    if ($http !== 200 || empty($q['id']) || empty($q['image_url'])) {
        $msg = mb_substr((string)($q['error']['description'] ?? 'QR code could not be created.'), 0, 255);
        db()->prepare('UPDATE transactions SET error_text=? WHERE id=?')->execute([$msg, $t['id']]);
        return ['error' => 'The UPI QR could not be created. Please use "Pay online" instead.', 'code' => 'QR_FAILED', 'detail' => $msg, '_code' => 502];
    }
    if ($t['razorpay_qr_id']) pl_qr_close($t); // an older, expiring QR of this transaction
    db()->prepare("UPDATE transactions SET razorpay_qr_id=?, qr_image=?, qr_expires_at=?, status='pending' WHERE id=?")->execute([$q['id'], $q['image_url'], date('Y-m-d H:i:s', $close), $t['id']]);
    return pl_qr_state(pl_txn((int)$t['id']));
}

function pl_qr_state(array $t): array {
    $paid = $t['status'] === 'paid';
    return ['status' => $paid ? 'paid' : ($t['status'] === 'failed' ? 'failed' : 'pending'), 'transaction_id' => (int)$t['id'], 'txn_code' => $t['txn_code'],
        'amount' => (float)$t['amount'], 'package' => $t['package_name'], 'qr_image' => $paid ? null : $t['qr_image'],
        'expires_in' => !$paid && $t['qr_expires_at'] ? max(0, strtotime($t['qr_expires_at']) - time()) : 0,
        'payment_id' => $t['razorpay_payment_id'], 'paid_at' => $t['paid_at'], 'receipt_url' => '/peoplelink/first/payment/receipt.php?id=' . (int)$t['id']];
}

/* asks Razorpay whether the QR was paid (the webhook does the same without anyone waiting) */
function pl_qr_check(array $t): array {
    if ($t['status'] !== 'paid' && $t['razorpay_qr_id'] && pl_rzp_ready()) {
        [$http, $r] = pl_rzp('GET', 'payments/qr_codes/' . rawurlencode($t['razorpay_qr_id']) . '/payments');
        if ($http === 200) foreach ($r['items'] ?? [] as $p)
            if (($p['status'] ?? '') === 'captured' && (int)$p['amount'] === (int)round($t['amount'] * 100)) { pl_txn_paid($t, ['method' => 'upi_qr'] + $p); break; }
        $t = pl_txn((int)$t['id']);
    }
    return pl_qr_state($t);
}

function pl_qr_close(array $t): void {
    if (!$t['razorpay_qr_id']) return;
    try { pl_rzp('POST', 'payments/qr_codes/' . rawurlencode($t['razorpay_qr_id']) . '/close'); } catch (Throwable $e) { error_log('PL qr close: ' . $e->getMessage()); }
}

function pl_txn_failed(array $t, array $payment): void {
    if (in_array($t['status'], ['paid', 'refunded'], true)) return;
    db()->prepare("UPDATE transactions SET status='failed', razorpay_payment_id=COALESCE(?, razorpay_payment_id), method=?, error_text=?, raw=? WHERE id=?")
        ->execute([$payment['id'] ?? null, $payment['method'] ?? null, mb_substr((string)($payment['error_description'] ?? 'Payment failed'), 0, 255), json_encode($payment), $t['id']]);
}

function pl_txn_verify(int $uid, string $orderId, string $paymentId, string $signature): array {
    $t = rows('SELECT * FROM transactions WHERE razorpay_order_id=? AND user_id=?', [$orderId, $uid])[0] ?? null;
    if (!$t) return ['error' => 'Transaction not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    $done = ['message' => 'Payment already confirmed.', 'status' => 'paid', 'transaction_id' => (int)$t['id'], 'txn_code' => $t['txn_code']];
    if ($t['status'] === 'paid' && $paymentId === (string)$t['razorpay_payment_id']) return $done;
    if (pl_rzp_key_secret() === '' || !hash_equals(hash_hmac('sha256', $orderId . '|' . $paymentId, pl_rzp_key_secret()), $signature))
        return ['error' => 'Payment could not be verified.', 'code' => 'PAYMENT_FAILED', '_code' => 400];
    [$http, $p] = pl_rzp('GET', 'payments/' . rawurlencode($paymentId));
    if ($http !== 200 || ($p['order_id'] ?? '') !== $orderId) return ['error' => 'Payment could not be confirmed with Razorpay. It will update automatically if it succeeded.', 'code' => 'PAYMENT_FAILED', '_code' => 502];
    // already paid another way (UPI QR): this second payment is refunded by pl_txn_paid()
    if ($t['status'] === 'paid') { if (($p['status'] ?? '') === 'captured') pl_txn_paid($t, $p); return $done + ['duplicate_refunded' => ($p['status'] ?? '') === 'captured']; }
    if (($p['status'] ?? '') === 'authorized') { [$c2, $cap] = pl_rzp('POST', 'payments/' . rawurlencode($paymentId) . '/capture', ['amount' => (int)$p['amount'], 'currency' => $p['currency']]); if ($c2 === 200) $p = $cap; }
    if (($p['status'] ?? '') !== 'captured' || (int)$p['amount'] !== (int)round($t['amount'] * 100)) return ['error' => 'Payment is not completed yet.', 'code' => 'PAYMENT_FAILED', 'status' => $p['status'] ?? null, '_code' => 402];
    pl_txn_paid($t, $p, $signature);
    return ['message' => 'Payment successful.', 'status' => 'paid', 'transaction_id' => (int)$t['id'], 'txn_code' => $t['txn_code']];
}

/* Admin "Check status": asks Razorpay about the order and updates the transaction. */
function pl_txn_reconcile(array $t): string {
    if (!$t['razorpay_order_id']) return 'This transaction has no Razorpay order.';
    [$http, $r] = pl_rzp('GET', 'orders/' . rawurlencode($t['razorpay_order_id']) . '/payments');
    if ($http !== 200) return 'Razorpay: ' . ($r['error']['description'] ?? 'request failed');
    $items = $r['items'] ?? [];
    $caps = array_values(array_filter($items, fn($p) => in_array($p['status'], ['captured', 'refunded'], true)));
    // the payment the transaction was paid with comes first (an extra, refunded duplicate must not mark it as refunded)
    usort($caps, fn($a, $b) => ($b['id'] === $t['razorpay_payment_id']) <=> ($a['id'] === $t['razorpay_payment_id']));
    $cap = $caps[0] ?? null;
    if ($cap) {
        if ($t['status'] !== 'paid' && $t['status'] !== 'refunded') pl_txn_paid($t, $cap);
        $ref = (int)($cap['amount_refunded'] ?? 0);
        if ($ref > 0) {
            $full = $ref >= (int)$cap['amount'];
            db()->prepare('UPDATE transactions SET refund_status=?, refund_amount=?, status=? WHERE id=?')->execute([$full ? 'full' : 'partial', $ref / 100, $full ? 'refunded' : 'paid', $t['id']]);
            return 'Payment captured; ' . ($full ? 'fully' : 'partly') . ' refunded (₹' . number_format($ref / 100, 2) . ').';
        }
        return 'Payment captured — transaction marked as paid.';
    }
    $failed = array_values(array_filter($items, fn($p) => $p['status'] === 'failed'))[0] ?? null;
    if ($failed) { pl_txn_failed($t, $failed); return 'Payment failed: ' . ($failed['error_description'] ?? 'no reason given'); }
    return $items ? 'Payment status at Razorpay: ' . $items[0]['status'] : 'No payment attempt yet for this order.';
}

function pl_user_packages(int $uid, ?string $module = null): array {
    db()->exec("UPDATE user_packages SET status='expired' WHERE status='active' AND expires_at < NOW()");
    return rows('SELECT up.id, up.package_id, up.module_key module, p.name, up.starts_at, up.expires_at, up.status FROM user_packages up LEFT JOIN packages p ON p.id=up.package_id
        WHERE up.user_id=?' . ($module ? ' AND up.module_key=?' : '') . " AND up.status='active' ORDER BY up.expires_at", $module ? [$uid, $module] : [$uid]);
}

function pl_txn_out(array $t): array {
    return ['id' => (int)$t['id'], 'txn_code' => $t['txn_code'], 'module' => $t['module_key'], 'package' => $t['package_name'], 'amount' => (float)$t['amount'], 'currency' => $t['currency'],
        'status' => $t['status'], 'method' => $t['method'], 'razorpay_order_id' => $t['razorpay_order_id'], 'razorpay_payment_id' => $t['razorpay_payment_id'],
        'refund_status' => $t['refund_status'], 'refund_amount' => $t['refund_amount'] !== null ? (float)$t['refund_amount'] : null, 'package_id' => $t['package_id'] ? (int)$t['package_id'] : null,
        'created_at' => $t['created_at'], 'paid_at' => $t['paid_at']];
}
