<?php
// Issue 20: daily and monthly transaction reports - successful, failed, pending and refunded payments, by payment method, with CSV download.
require __DIR__ . '/_boot.php';

$by = ($_GET['by'] ?? 'day') === 'month' ? 'month' : 'day';
$isDate = fn($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);
$from = $isDate($_GET['from'] ?? null) ? $_GET['from'] : ($by === 'month' ? date('Y-01-01') : date('Y-m-01'));
$to = $isDate($_GET['to'] ?? null) ? $_GET['to'] : date('Y-m-d');
if ($from > $to) [$from, $to] = [$to, $from];
$cf = (string)($_GET['cf'] ?? 'all'); $mod = isset(PL_PACKAGE_MODULES[$_GET['module'] ?? '']) ? $_GET['module'] : '';
$w = 't.created_at >= ? AND t.created_at < ? + INTERVAL 1 DAY'; $a = [$from, $to];
if ($cf !== 'all') { $w .= ' AND t.community_id=?'; $a[] = ctype_digit($cf) ? (int)$cf : $cid; }
if ($mod !== '') { $w .= ' AND t.module_key=?'; $a[] = $mod; }
$g = $by === 'month' ? "DATE_FORMAT(t.created_at, '%Y-%m')" : 'DATE(t.created_at)';
$rows = rows("SELECT $g period,
        SUM(t.status='paid') ok_n, SUM(IF(t.status='paid', t.amount, 0)) ok_amt,
        SUM(t.status='failed') fail_n, SUM(t.status IN ('created','pending')) pend_n,
        SUM(t.status='refunded' OR t.refund_status IN ('full','partial')) ref_n, SUM(COALESCE(t.refund_amount, 0)) ref_amt,
        SUM(t.status='paid' AND t.method='upi_qr') qr_n, SUM(t.status='paid' AND t.method='upi') upi_n, COUNT(*) all_n
    FROM transactions t WHERE $w GROUP BY period ORDER BY period DESC", $a);
$tot = array_reduce($rows, function ($c, $r) { foreach ($r as $k => $v) if ($k !== 'period') $c[$k] = ($c[$k] ?? 0) + (float)$v; return $c; }, []);
$methods = rows("SELECT COALESCE(NULLIF(t.method,''), 'unknown') m, COUNT(*) n, SUM(t.amount) amt FROM transactions t WHERE $w AND t.status='paid' GROUP BY m ORDER BY amt DESC", $a);
$mods = rows("SELECT t.module_key k, COUNT(*) n, SUM(t.amount) amt FROM transactions t WHERE $w AND t.status='paid' GROUP BY k ORDER BY amt DESC", $a);
$mName = ['upi' => 'UPI (app / collect)', 'upi_qr' => 'UPI QR', 'card' => 'Card', 'netbanking' => 'Net banking', 'wallet' => 'Wallet', 'emi' => 'EMI', 'unknown' => 'Not recorded'];
$label = fn($p) => $by === 'month' ? date('M Y', strtotime($p . '-01')) : date('d M Y, D', strtotime($p));

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="peoplelink-payments-' . $by . '-' . $from . '-to-' . $to . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, [$by === 'month' ? 'Month' : 'Date', 'Successful', 'Amount received (Rs)', 'Failed', 'Pending', 'Refunded', 'Refund amount (Rs)', 'Paid by UPI QR', 'Paid by UPI', 'All transactions']);
    foreach ($rows as $r) fputcsv($o, [$label($r['period']), $r['ok_n'], number_format((float)$r['ok_amt'], 2, '.', ''), $r['fail_n'], $r['pend_n'], $r['ref_n'], number_format((float)$r['ref_amt'], 2, '.', ''), $r['qr_n'], $r['upi_n'], $r['all_n']]);
    fputcsv($o, ['Total', $tot['ok_n'] ?? 0, number_format($tot['ok_amt'] ?? 0, 2, '.', ''), $tot['fail_n'] ?? 0, $tot['pend_n'] ?? 0, $tot['ref_n'] ?? 0, number_format($tot['ref_amt'] ?? 0, 2, '.', ''), $tot['qr_n'] ?? 0, $tot['upi_n'] ?? 0, $tot['all_n'] ?? 0]);
    exit;
}

$keep = ['by' => $by, 'from' => $from, 'to' => $to, 'cf' => $cf, 'module' => $mod];
$rs = fn($n) => '₹' . number_format((float)$n, 2);
render_header('Payment Reports', 'auto', $user, $comm);
echo pl_stat_cards([['Amount received', [(float)($tot['ok_amt'] ?? 0), '₹'], 'fa-indian-rupee-sign'], ['Successful payments', (int)($tot['ok_n'] ?? 0), 'fa-circle-check'],
    ['Pending', (int)($tot['pend_n'] ?? 0), 'fa-hourglass-half'], ['Failed', (int)($tot['fail_n'] ?? 0), 'fa-triangle-exclamation'],
    ['Refunded', (int)($tot['ref_n'] ?? 0), 'fa-rotate-left'], ['Paid by UPI QR', (int)($tot['qr_n'] ?? 0), 'fa-qrcode']]); ?>
<div class="tabs anim"><a class="<?= $by === 'day' ? 'on' : '' ?>" href="?<?= e(http_build_query(['by' => 'day', 'from' => date('Y-m-01'), 'to' => date('Y-m-d')] + $keep)) ?>">Daily</a><a class="<?= $by === 'month' ? 'on' : '' ?>" href="?<?= e(http_build_query(['by' => 'month', 'from' => date('Y-01-01'), 'to' => date('Y-m-d')] + $keep)) ?>">Monthly</a></div>
<div class="card anim">
  <form class="toolbar" method="get" style="flex-wrap:wrap"><input type="hidden" name="by" value="<?= e($by) ?>">
    <label class="muted" style="align-self:center">From</label><input type="date" name="from" value="<?= e($from) ?>"><label class="muted" style="align-self:center">to</label><input type="date" name="to" value="<?= e($to) ?>">
    <select name="module"><option value="">All modules</option><?php foreach (PL_PACKAGE_MODULES as $k => $l): ?><option value="<?= $k ?>"<?= $mod === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <?= pl_community_select('cf', $cf, true) ?>
    <button class="btn btn-primary"><?= icon('fa-filter') ?> Show</button>
    <a class="btn btn-line" href="?<?= e(http_build_query($keep + ['export' => 'csv'])) ?>"><?= icon('fa-file-csv') ?> Download CSV</a></form>
  <?php if (!$rows): ?><div class="empty"><?= icon('fa-chart-column', 'big') ?>No transactions in this period.</div><?php else: ?>
  <div class="tw"><table class="rt"><thead><tr><th><?= $by === 'month' ? 'Month' : 'Date' ?></th><th>Successful</th><th>Amount received</th><th>Failed</th><th>Pending</th><th>Refunded</th><th>UPI QR</th><th>All</th></tr></thead><tbody>
  <?php foreach ($rows as $r): $lk = $by === 'day' ? 'transactions.php?' . http_build_query(['cf' => $cf, 'module' => $mod]) : ''; ?><tr>
    <td data-label="<?= $by === 'month' ? 'Month' : 'Date' ?>"><b><?= e($label($r['period'])) ?></b></td>
    <td data-label="Successful"><?= (int)$r['ok_n'] ?></td><td data-label="Amount received"><b><?= $rs($r['ok_amt']) ?></b></td>
    <td data-label="Failed"><?= (int)$r['fail_n'] ? '<span style="color:#c0392b;font-weight:700">' . (int)$r['fail_n'] . '</span>' : 0 ?></td>
    <td data-label="Pending"><?= (int)$r['pend_n'] ?></td><td data-label="Refunded"><?= (int)$r['ref_n'] ?><?= (float)$r['ref_amt'] > 0 ? ' <small class="muted">(' . $rs($r['ref_amt']) . ')</small>' : '' ?></td>
    <td data-label="UPI QR"><?= (int)$r['qr_n'] ?></td><td data-label="All"><?= (int)$r['all_n'] ?></td></tr>
  <?php endforeach; ?>
  <tr style="background:#f5f8fb"><td data-label=""><b>Total</b></td><td data-label="Successful"><b><?= (int)($tot['ok_n'] ?? 0) ?></b></td><td data-label="Amount received"><b><?= $rs($tot['ok_amt'] ?? 0) ?></b></td>
    <td data-label="Failed"><b><?= (int)($tot['fail_n'] ?? 0) ?></b></td><td data-label="Pending"><b><?= (int)($tot['pend_n'] ?? 0) ?></b></td><td data-label="Refunded"><b><?= (int)($tot['ref_n'] ?? 0) ?></b></td>
    <td data-label="UPI QR"><b><?= (int)($tot['qr_n'] ?? 0) ?></b></td><td data-label="All"><b><?= (int)($tot['all_n'] ?? 0) ?></b></td></tr>
  </tbody></table></div><?php endif; ?>
</div>
<div class="grid2 anim">
  <div class="card"><div class="card-h"><h3><?= icon('fa-wallet') ?> Successful payments by method</h3></div>
    <?php if (!$methods): ?><div class="empty">No successful payments in this period.</div><?php else: ?><div class="kv one"><?php foreach ($methods as $m): ?><div><span><?= e($mName[$m['m']] ?? ucfirst($m['m'])) ?> (<?= (int)$m['n'] ?>)</span><b><?= $rs($m['amt']) ?></b></div><?php endforeach; ?></div><?php endif; ?></div>
  <div class="card"><div class="card-h"><h3><?= icon('fa-layer-group') ?> Successful payments by module</h3></div>
    <?php if (!$mods): ?><div class="empty">No successful payments in this period.</div><?php else: ?><div class="kv one"><?php foreach ($mods as $m): ?><div><span><?= e(PL_PACKAGE_MODULES[$m['k']] ?? $m['k']) ?> (<?= (int)$m['n'] ?>)</span><b><?= $rs($m['amt']) ?></b></div><?php endforeach; ?></div><?php endif; ?></div>
</div>
<p class="muted anim">Pending = payment started but not completed (yet). Failed = the bank / UPI app declined it. All payments are verified with Razorpay before they count as successful.</p>
<?php render_footer();
