<?php
// Events & Advertisements report: revenue by month and package, ads that end soon or have ended, posts waiting for payment.
require __DIR__ . '/_boot.php';

$cf = (string)($_GET['cf'] ?? 'all');
$cw = ''; $ca = [];
if ($cf !== 'all') { $cw = ' AND t.community_id=?'; $ca[] = ctype_digit($cf) ? (int)$cf : $cid; }
pl_ads_daily();
$from = date('Y-m-01', strtotime('first day of -11 months'));
$paid = "t.module_key IN ('ads','events') AND t.status='paid'";
$net = 't.amount - COALESCE(t.refund_amount, 0)';
$months = rows("SELECT DATE_FORMAT(COALESCE(t.paid_at, t.created_at), '%Y-%m') m, SUM(t.module_key='ads') ad_n, SUM(IF(t.module_key='ads', $net, 0)) ad_amt,
        SUM(t.module_key='events') ev_n, SUM(IF(t.module_key='events', $net, 0)) ev_amt, SUM($net) amt
    FROM transactions t WHERE $paid AND COALESCE(t.paid_at, t.created_at) >= ? $cw GROUP BY m ORDER BY m DESC", [$from, ...$ca]);
$packs = rows("SELECT COALESCE(p.name, MAX(t.package_name)) name, t.module_key k, COUNT(*) n, SUM($net) amt FROM transactions t LEFT JOIN packages p ON p.id=t.package_id WHERE $paid $cw GROUP BY t.package_id, p.name, t.module_key ORDER BY amt DESC", $ca);
$total = (float)scalar("SELECT COALESCE(SUM($net), 0) FROM transactions t WHERE $paid $cw", $ca);
$month = date('Y-m'); $thisMonth = array_sum(array_map(fn($r) => $r['m'] === $month ? (float)$r['amt'] : 0, $months));
$n = fn(string $w) => (int)scalar("SELECT COUNT(*) FROM advertisements t WHERE $w $cw", $ca);
$live = "t.status='approved' AND t.is_active=1 AND (t.start_date IS NULL OR t.start_date<=CURDATE()) AND (t.end_date IS NULL OR t.end_date>=CURDATE())";
$soon = "t.status='approved' AND t.is_active=1 AND t.end_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 30 DAY";
$unpaid = fn(string $tb) => (int)scalar("SELECT COUNT(*) FROM $tb t WHERE t.status='draft' AND t.payment_status='pending' $cw", $ca);
$list = rows("SELECT t.id, t.title, t.advertiser, t.contact_phone, t.start_date, t.end_date, t.status, t.payment_status, DATEDIFF(t.end_date, CURDATE()) d, p.name pk, c.name comm
    FROM advertisements t LEFT JOIN packages p ON p.id=t.package_id LEFT JOIN communities c ON c.id=t.community_id
    WHERE (($soon) OR (t.status='expired' AND t.end_date >= CURDATE() - INTERVAL 60 DAY)) $cw ORDER BY t.status='expired', t.end_date LIMIT 100", $ca);
$rs = fn($v) => '₹' . number_format((float)$v, ((float)$v) == floor((float)$v) ? 0 : 2);
$mName = fn($m) => date('M Y', strtotime($m . '-01'));

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="peoplelink-events-ads-revenue-' . date('Y-m-d') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Month', 'Ads paid', 'Ads revenue (Rs)', 'Events paid', 'Events revenue (Rs)', 'Total (Rs)']);
    foreach ($months as $r) fputcsv($o, [$mName($r['m']), $r['ad_n'], number_format((float)$r['ad_amt'], 2, '.', ''), $r['ev_n'], number_format((float)$r['ev_amt'], 2, '.', ''), number_format((float)$r['amt'], 2, '.', '')]);
    exit;
}

render_header('Events & Ads Revenue', 'auto', $user, $comm);
echo pl_stat_cards([['Revenue this month', [$thisMonth, '₹'], 'fa-indian-rupee-sign'], ['Total revenue', [$total, '₹'], 'fa-sack-dollar'],
    ['Ads live now', $n($live), 'fa-rectangle-ad'], ['Ads ending in 7 days', $n("t.status='approved' AND t.is_active=1 AND t.end_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY"), 'fa-hourglass-end'],
    ['Expired ads', $n("t.status='expired'"), 'fa-calendar-xmark'], ['Waiting for payment', $unpaid('advertisements') + $unpaid('events'), 'fa-wallet']]); ?>
<?php if (!pl_rzp_ready()): ?><div class="card anim"><p style="margin:0"><b>Payments are off.</b> Events and advertisements are posted free until the Razorpay keys are added in <a href="integrations.php">Payments &amp; SMS Setup</a>.</p></div><?php endif; ?>
<div class="card anim">
  <form class="toolbar" method="get" style="flex-wrap:wrap"><?= pl_community_select('cf', $cf, true) ?><button class="btn btn-primary"><?= icon('fa-filter') ?> Show</button>
    <a class="btn btn-line" href="?<?= e(http_build_query(['cf' => $cf, 'export' => 'csv'])) ?>"><?= icon('fa-file-csv') ?> Download CSV</a>
    <a class="btn btn-line" href="manage.php?e=package&amp;f_module_key=ads"><?= icon('fa-tags') ?> Prices and packages</a></form>
  <div class="card-h"><h3><?= icon('fa-chart-column') ?> Revenue by month</h3></div>
  <?php if (!$months): ?><div class="empty">No payments for events or advertisements yet.</div><?php else: ?>
  <div class="tw"><table class="rt"><thead><tr><th>Month</th><th>Advertisements</th><th>Events</th><th>Total</th></tr></thead><tbody>
  <?php foreach ($months as $r): ?><tr><td data-label="Month"><b><?= e($mName($r['m'])) ?></b></td><td data-label="Advertisements"><?= $rs($r['ad_amt']) ?> <small class="muted">(<?= (int)$r['ad_n'] ?>)</small></td>
    <td data-label="Events"><?= $rs($r['ev_amt']) ?> <small class="muted">(<?= (int)$r['ev_n'] ?>)</small></td><td data-label="Total"><b><?= $rs($r['amt']) ?></b></td></tr><?php endforeach; ?>
  </tbody></table></div><p class="muted">Last 12 months, refunds taken off. The number of payments is in brackets.</p><?php endif; ?>
</div>
<div class="card anim"><div class="card-h"><h3><?= icon('fa-layer-group') ?> Revenue by package</h3></div>
  <?php if (!$packs): ?><div class="empty">No payments yet.</div><?php else: ?><div class="kv one"><?php foreach ($packs as $p): ?><div><span><?= e(($p['k'] === 'ads' ? 'Advertisement: ' : '') . ($p['name'] ?? 'Removed package')) ?> (<?= (int)$p['n'] ?>)</span><b><?= $rs($p['amt']) ?></b></div><?php endforeach; ?></div><?php endif; ?>
</div>
<div class="card anim"><div class="card-h"><h3><?= icon('fa-hourglass-end') ?> Ending in 30 days and recently expired</h3></div>
  <?php if (!$list): ?><div class="empty">No advertisement ends in the next 30 days.</div><?php else: ?>
  <div class="tw"><table class="rt"><thead><tr><th>Advertisement</th><th>Package</th><th>Runs</th><th>Left</th><th>Phone</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $r): $d = (int)$r['d']; ?><tr>
    <td data-label="Advertisement"><b><?= e($r['title']) ?></b><br><small class="muted"><?= e($r['advertiser']) ?><?= $r['comm'] ? ', ' . e($r['comm']) : '' ?></small></td>
    <td data-label="Package"><?= e($r['pk'] ?? '—') ?></td>
    <td data-label="Runs"><?= $r['start_date'] ? date('d M', strtotime($r['start_date'])) . ' to ' : '' ?><?= date('d M Y', strtotime($r['end_date'])) ?></td>
    <td data-label="Left"><?php if ($r['status'] === 'expired' || $d < 0): ?><span class="muted">Expired</span><?php else: ?><b<?= $d <= 7 ? ' style="color:#c0392b"' : '' ?>><?= $d === 0 ? 'Ends today' : $d . ' day' . ($d === 1 ? '' : 's') ?></b><?php endif; ?></td>
    <td data-label="Phone"><?= e($r['contact_phone'] ?: '—') ?></td>
    <td><a class="btn btn-line btn-sm" href="manage.php?e=ad&amp;view=<?= (int)$r['id'] ?>">Open</a></td></tr><?php endforeach; ?>
  </tbody></table></div><p class="muted">Members get a reminder 7 days and 1 day before the last day, and can renew from My posts.</p><?php endif; ?>
</div>
<?php render_footer();
