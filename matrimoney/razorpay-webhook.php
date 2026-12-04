<?php
// Razorpay webhook. In Razorpay Dashboard > Webhooks add this URL with events payment.captured, payment.failed, order.paid, refund.processed, qr_code.credited
// and save the same secret in Admin > Settings > Payments & SMS Setup (or RAZORPAY_WEBHOOK_SECRET in config.php).
require_once __DIR__ . '/includes/payments.php';
header('Content-Type: application/json');

$body = (string)file_get_contents('php://input');
$sig = (string)($_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '');
if (pl_rzp_webhook_secret() === '' || !hash_equals(hash_hmac('sha256', $body, pl_rzp_webhook_secret()), $sig)) { http_response_code(400); exit('{"ok":false}'); }

pl_ensure_schema();
$ev = json_decode($body, true) ?: [];
$payment = $ev['payload']['payment']['entity'] ?? null;
$orderId = $payment['order_id'] ?? ($ev['payload']['order']['entity']['id'] ?? null);
$t = $orderId ? (rows('SELECT * FROM transactions WHERE razorpay_order_id=?', [$orderId])[0] ?? null) : null;
// Issue 20: UPI QR payments have no order; the QR code (or its notes) tells the transaction
$qr = $ev['payload']['qr_code']['entity'] ?? null;
if (!$t && ($qr || $payment)) {
    $qrId = $qr['id'] ?? ($payment['qr_code_id'] ?? null);
    $tid = (int)($qr['notes']['txn_id'] ?? $payment['notes']['txn_id'] ?? 0);
    $t = rows('SELECT * FROM transactions WHERE ' . ($qrId ? 'razorpay_qr_id=?' : 'id=?') . ' LIMIT 1', [$qrId ?: $tid])[0] ?? null;
    if ($t && $payment) $payment = ['method' => 'upi_qr'] + $payment;
}

try {
    if ($t) switch ($ev['event'] ?? '') {
        case 'payment.captured': case 'order.paid': case 'qr_code.credited':
            if ($payment && (int)$payment['amount'] === (int)round($t['amount'] * 100)) pl_txn_paid($t, $payment);
            break;
        case 'payment.failed':
            if ($payment) pl_txn_failed($t, $payment);
            break;
        case 'refund.processed':
            pl_txn_reconcile($t);
            break;
    }
} catch (Throwable $e) { error_log('PL webhook: ' . $e->getMessage()); http_response_code(500); exit('{"ok":false}'); }
echo '{"ok":true}';
