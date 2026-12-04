<?php
// Issue 20: OTP & SMS delivery status (sms_log). OTP codes are never stored; numbers are shown masked.
require __DIR__ . '/_boot.php';
$st = in_array($_GET['status'] ?? '', ['sent', 'delivered', 'failed', 'undelivered'], true) ? $_GET['status'] : '';
$pu = isset(PL_SMS_TEMPLATES[$_GET['purpose'] ?? '']) ? $_GET['purpose'] : '';
$q = preg_replace('/\D/', '', (string)($_GET['q'] ?? ''));
$day = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['day'] ?? '') ? $_GET['day'] : '';
$w = '1=1'; $a = [];
if ($st) { $w .= ' AND l.status=?'; $a[] = $st; }
if ($pu) { $w .= ' AND l.purpose=?'; $a[] = $pu; }
if ($q !== '') { $w .= ' AND l.phone LIKE ?'; $a[] = '%' . $q . '%'; }
if ($day) { $w .= ' AND DATE(l.created_at)=?'; $a[] = $day; }
$page = max(1, (int)($_GET['page'] ?? 1));
$total = (int)scalar("SELECT COUNT(*) FROM sms_log l WHERE $w", $a);
$list = rows("SELECT l.*, u.name uname FROM sms_log l LEFT JOIN users u ON u.id=l.user_id WHERE $w ORDER BY l.id DESC LIMIT 50 OFFSET " . (($page - 1) * 50), $a);
$cnt = fn(string $where) => array_column(rows("SELECT status, COUNT(*) c FROM sms_log WHERE $where GROUP BY status"), 'c', 'status');
$today = $cnt('created_at >= CURDATE()'); $month = $cnt("created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')");
$otpToday = rows("SELECT COUNT(*) sent, SUM(used_at IS NOT NULL AND attempts < 5) used FROM phone_otps WHERE created_at >= CURDATE()")[0];
$loginOtp = rows("SELECT COUNT(*) sent FROM login_otps WHERE channel='sms' AND created_at >= CURDATE()")[0];
$badge = ['sent' => ['pending', 'sent'], 'delivered' => ['approved', 'delivered'], 'failed' => ['rejected', 'failed'], 'undelivered' => ['rejected', 'not delivered']];
$keep = ['status' => $st, 'purpose' => $pu, 'q' => $q, 'day' => $day];
render_header('OTP & SMS Delivery', 'auto', $user, $comm);
echo pl_stat_cards([['SMS today', array_sum($today), 'fa-comment-sms'], ['Delivered today', (int)($today['delivered'] ?? 0), 'fa-circle-check'],
    ['Failed today', (int)($today['failed'] ?? 0) + (int)($today['undelivered'] ?? 0), 'fa-triangle-exclamation'], ['OTPs today (registration + login)', (int)$otpToday['sent'] + (int)$loginOtp['sent'], 'fa-key'],
    ['SMS this month', array_sum($month), 'fa-calendar'], ['Failed this month', (int)($month['failed'] ?? 0) + (int)($month['undelivered'] ?? 0), 'fa-circle-xmark']]); ?>
<?php if (!pl_sms_ready()): ?><div class="alert error anim">SMS is not set up yet — OTPs cannot be sent by SMS. Add the Airtel DLT details in <a class="lnk" href="integrations.php#sms">Payments &amp; SMS Setup</a>.</div><?php endif; ?>
<div class="tabs anim"><?php foreach (['' => 'All', 'delivered' => 'Delivered', 'sent' => 'Sent (waiting for report)', 'failed' => 'Failed', 'undelivered' => 'Not delivered'] as $k => $l): ?><a class="<?= $st === $k ? 'on' : '' ?>" href="?<?= e(http_build_query(['status' => $k] + $keep)) ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="card anim">
  <form class="toolbar" method="get"><input type="hidden" name="status" value="<?= e($st) ?>">
    <select name="purpose"><option value="">All messages</option><?php foreach (PL_SMS_TEMPLATES as $k => [$l]): ?><option value="<?= $k ?>"<?= $pu === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <input type="date" name="day" value="<?= e($day) ?>" aria-label="Date"><input class="grow" name="q" value="<?= e($q) ?>" inputmode="numeric" placeholder="Mobile number">
    <button class="btn btn-primary"><?= icon('fa-magnifying-glass') ?> Search</button></form>
  <?php if (!$list): ?><div class="empty"><?= icon('fa-comment-slash', 'big') ?>No SMS sent yet.</div><?php else: ?>
  <div class="tw"><table class="rt"><thead><tr><th>Date</th><th>Mobile</th><th>Message</th><th>Status</th><th>Provider answer</th></tr></thead><tbody>
  <?php foreach ($list as $r): [$bc, $bl] = $badge[$r['status']] ?? ['pending', $r['status']]; ?><tr>
    <td data-label="Date"><?= e(date('d M Y, h:i A', strtotime($r['created_at']))) ?></td>
    <td data-label="Mobile"><b><?= e(pl_mask_phone($r['phone'])) ?></b><?= $r['uname'] ? '<br><small>' . e($r['uname']) . '</small>' : '' ?></td>
    <td data-label="Message"><b><?= e(PL_SMS_TEMPLATES[$r['purpose']][0] ?? $r['purpose']) ?></b><br><small class="muted"><?= e($r['message']) ?></small></td>
    <td data-label="Status"><?= badge($bc, $bl) ?><?= $r['delivered_at'] ? '<br><small class="muted">' . e(date('h:i:s A', strtotime($r['delivered_at']))) . '</small>' : '' ?><?= $r['dlr_status'] && $r['status'] !== 'delivered' ? '<br><small>' . e($r['dlr_status']) . '</small>' : '' ?></td>
    <td data-label="Provider answer"><small class="muted" title="<?= e($r['response']) ?>"><?= $r['http_code'] ? 'HTTP ' . (int)$r['http_code'] . ' · ' : '' ?><?= e(mb_strimwidth((string)$r['response'], 0, 70, '…')) ?></small></td></tr>
  <?php endforeach; ?></tbody></table></div><?= pl_pager($page, (int)ceil($total / 50)) ?><?php endif; ?>
</div>
<?php render_footer();
