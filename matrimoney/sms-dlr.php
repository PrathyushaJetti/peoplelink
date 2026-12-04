<?php
// Issue 20: SMS delivery reports (DLR) from the SMS provider. URL (with its key) is shown in Admin > Settings > Payments & SMS Setup.
// Accepts JSON or form / query values; matches the message by the provider's message / request id and stores the delivery status.
require_once __DIR__ . '/includes/bridge.php';
header('Content-Type: application/json');
if (!hash_equals(pl_sms_dlr_key(), (string)($_GET['key'] ?? ''))) { http_response_code(403); exit('{"ok":false}'); }
pl_ensure_schema();
$raw = (string)file_get_contents('php://input');
$in = json_decode($raw, true);
$list = is_array($in) ? (array_is_list($in) ? $in : [$in]) : [$_REQUEST];
$n = 0;
foreach ($list as $d) {
    if (!is_array($d)) continue;
    $ref = (string)($d['messageRequestId'] ?? $d['messageId'] ?? $d['message_id'] ?? $d['msgid'] ?? $d['id'] ?? $d['requestId'] ?? '');
    $st = strtoupper(trim((string)($d['status'] ?? $d['deliveryStatus'] ?? $d['dlrStatus'] ?? $d['state'] ?? '')));
    if ($ref === '' || $st === '') continue;
    $ok = preg_match('/DELIV|SUCCESS|^DLVRD/', $st) && !preg_match('/UNDELIV|NOT/', $st);
    $s = db()->prepare("UPDATE sms_log SET dlr_status=?, status=?, delivered_at=IF(?, NOW(), delivered_at) WHERE provider_ref=? ORDER BY id DESC LIMIT 1");
    $s->execute([mb_substr($st, 0, 40), $ok ? 'delivered' : 'undelivered', $ok ? 1 : 0, mb_substr($ref, 0, 100)]);
    $n += $s->rowCount();
}
echo json_encode(['ok' => true, 'updated' => $n]);
