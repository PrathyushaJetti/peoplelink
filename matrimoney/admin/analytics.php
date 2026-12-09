<?php
// Platform analytics with CSV download, and CSV exports of the main records.
require __DIR__ . '/_boot.php';
$cf = (string)($_GET['cf'] ?? 'all');
$only = ctype_digit($cf) ? (int)$cf : null;
if ($scope = pl_admin_communities($user)) $only = in_array($only, $scope, true) ? $only : $scope[0]; // community admins see their own communities
$cw = fn(string $col = 'community_id') => $only ? " AND $col=" . (int)$only : '';

function pl_csv_out(string $name, array $head, array $rows): void {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="' . $name . '-' . date('Ymd') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); fputcsv($o, $head);
    foreach ($rows as $r) fputcsv($o, array_values($r));
    exit;
}

// record exports: what => [area that must allow export, header, SQL]
$exports = [
    'users' => ['users', ['ID', 'Name', 'Email', 'Mobile', 'Community', 'Status', 'City', 'Registered', 'Last login'],
        "SELECT u.id, u.name, u.email, u.phone, c.name, COALESCE(u.status,'active'), u.city, u.created_at, u.last_login_at FROM users u LEFT JOIN communities c ON c.id=u.community_id WHERE u.role='member'" . $cw('u.community_id') . ' ORDER BY u.id'],
    'jobs' => ['content', ['ID', 'Job ID', 'Title', 'Company', 'Community', 'Status', 'Active', 'City', 'Closing date', 'Posted'],
        'SELECT j.id, j.job_code, j.job_title, j.company_name, c.name, j.status, j.is_active, j.city, j.closing_date, j.created_at FROM jobs j LEFT JOIN communities c ON c.id=j.community_id WHERE j.deleted_at IS NULL' . $cw('j.community_id') . ' ORDER BY j.id'],
    'applications' => ['content', ['ID', 'Job', 'Applicant', 'Email', 'Mobile', 'Status', 'Applied'],
        'SELECT a.id, j.job_title, a.applicant_name, a.email, a.phone, a.status, a.applied_at FROM job_applications a LEFT JOIN jobs j ON j.id=a.job_id WHERE 1=1' . $cw('j.community_id') . ' ORDER BY a.id'],
    'listings' => ['content', ['ID', 'Title', 'Type', 'Price', 'City', 'Community', 'Status', 'Active', 'Posted'],
        'SELECT l.id, l.title, l.listing_type, l.price, l.city, c.name, l.status, l.is_active, l.created_at FROM mp_listings l LEFT JOIN communities c ON c.id=l.community_id WHERE l.deleted_at IS NULL' . $cw('l.community_id') . ' ORDER BY l.id'],
    'payments' => ['payments', ['ID', 'Transaction', 'User ID', 'Module', 'Package', 'Amount', 'Status', 'Razorpay order', 'Razorpay payment', 'Method', 'Paid', 'Created'],
        'SELECT id, txn_code, user_id, module_key, package_name, amount, status, razorpay_order_id, razorpay_payment_id, method, paid_at, created_at FROM transactions WHERE 1=1' . $cw() . ' ORDER BY id'],
    'support' => ['content', ['ID', 'Code', 'Title', 'Urgency', 'City', 'Community', 'Status', 'Created'],
        'SELECT s.id, s.request_code, s.title, s.urgency, s.city, c.name, s.status, s.created_at FROM support_requests s LEFT JOIN communities c ON c.id=s.community_id WHERE 1=1' . $cw('s.community_id') . ' ORDER BY s.id'],
    'reports' => ['moderation', ['ID', 'Type', 'Module', 'Record ID', 'Reason', 'Reporter ID', 'Reported user ID', 'Status', 'Action taken', 'Created', 'Resolved'],
        'SELECT id, kind, module, entity_id, reason, user_id, reported_user_id, status, action_taken, created_at, resolved_at FROM content_reports WHERE 1=1' . $cw() . ' ORDER BY id'],
];
if (isset($_GET['export'], $exports[$_GET['export']])) {
    [$area, $head, $sql] = $exports[$_GET['export']];
    if (!pl_admin_can($area, 'export', $user)) pl_admin_denied('Your role cannot export this list.');
    pl_audit('export:' . $_GET['export'], null, null, $only ? pl_community_names()[$only] ?? '' : 'all communities', $only);
    pl_csv_out($_GET['export'], $head, rows($sql));
}

// report tables: key => [title, header, rows]
$mods = ['matrimony_profiles' => 'Matrimony', 'jobs' => 'Jobs', 'mp_listings' => 'Marketplace', 'directory_profiles' => 'Directory', 'events' => 'Events', 'advertisements' => 'Advertisements', 'support_requests' => 'Community support'];
$activity = [];
foreach ($mods as $t => $l) $activity[] = [$l, (int)scalar("SELECT COUNT(*) FROM $t WHERE 1=1" . $cw()), (int)scalar("SELECT COUNT(*) FROM $t WHERE created_at >= NOW() - INTERVAL 30 DAY" . $cw()), (int)scalar("SELECT COUNT(*) FROM $t WHERE status='pending'" . $cw())];
$usage = [];
foreach (['jobs' => 'Jobs', 'mp_listings' => 'Marketplace', 'directory_profiles' => 'Directory', 'events' => 'Events', 'advertisements' => 'Advertisements'] as $t => $l)
    $usage[] = [$l, (int)scalar("SELECT COUNT(*) FROM favourites WHERE entity='$t'"), (int)scalar("SELECT COUNT(*) FROM enquiries WHERE entity='$t'" . $cw()), (int)scalar("SELECT COALESCE(SUM(views),0) FROM $t WHERE 1=1" . $cw())];
$usage[] = ['Matrimony', (int)scalar('SELECT COUNT(*) FROM matrimony_saved'), 0, 0];
$usage[] = ['Job applications', 0, (int)scalar('SELECT COUNT(*) FROM job_applications a JOIN jobs j ON j.id=a.job_id WHERE 1=1' . $cw('j.community_id')), 0];
$R = [
    'users' => ['Users by community', ['Community', 'Users', 'Active', 'New (30 days)'], rows("SELECT c.name, COUNT(u.id) n, SUM(COALESCE(u.status,'active')='active') a, SUM(u.created_at >= NOW() - INTERVAL 30 DAY) nw
        FROM communities c LEFT JOIN users u ON u.community_id=c.id AND u.role='member' WHERE c.is_active=1" . $cw('c.id') . ' GROUP BY c.id ORDER BY n DESC')],
    'registrations' => ['New registrations by month', ['Month', 'Registrations'], rows("SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) n FROM users WHERE role='member' AND created_at >= NOW() - INTERVAL 12 MONTH" . $cw() . ' GROUP BY m ORDER BY m DESC')],
    'activity' => ['Module activity', ['Module', 'Total', 'New (30 days)', 'Pending approval'], $activity],
    'events' => ['Event registrations', ['Event', 'Date', 'Registrations', 'Seats'], rows("SELECT e.title, e.event_date, COUNT(q.id) n, COALESCE(SUM(q.seats),0) s FROM events e JOIN enquiries q ON q.entity='events' AND q.entity_id=e.id AND q.kind='register' AND q.status<>'cancelled'
        WHERE 1=1" . $cw('e.community_id') . ' GROUP BY e.id ORDER BY e.event_date DESC LIMIT 50')],
    'support' => ['Support requests by status', ['Status', 'Requests'], rows('SELECT status, COUNT(*) n FROM support_requests WHERE 1=1' . $cw() . ' GROUP BY status ORDER BY n DESC')],
    'payments' => ['Payment summary', ['Module', 'Status', 'Payments', 'Amount (₹)'], rows('SELECT COALESCE(module_key,\'-\'), status, COUNT(*) n, COALESCE(SUM(amount),0) s FROM transactions WHERE 1=1' . $cw() . ' GROUP BY module_key, status ORDER BY module_key, status')],
    'reported' => ['Reported content', ['Module', 'Status', 'Reports'], rows('SELECT COALESCE(module,\'-\'), status, COUNT(*) n FROM content_reports WHERE 1=1' . $cw() . ' GROUP BY module, status ORDER BY module, status')],
    'usage' => ['Module usage', ['Module', 'Saves', 'Enquiries / applications', 'Views'], $usage],
];
if (isset($_GET['csv'], $R[$_GET['csv']])) { [$t, $h, $rw] = $R[$_GET['csv']]; pl_csv_out('report-' . $_GET['csv'], $h, $rw); }

render_header('Analytics & Exports', 'auto', $user, $comm);
$q = fn(array $x) => '?' . http_build_query(['cf' => $only ?: 'all'] + $x); ?>
<div class="card anim">
  <form class="toolbar" method="get"><?= pl_community_select('cf', $only ? (string)$only : 'all', !$scope) ?><button class="btn btn-primary"><?= icon('fa-filter') ?> Show</button></form>
  <div class="actions mt"><b style="align-self:center">Export CSV:</b>
    <?php foreach ($exports as $k => [$area]): if (!pl_admin_can($area, 'export', $user)) continue; ?><a class="btn btn-sm btn-line" href="<?= e($q(['export' => $k])) ?>"><?= icon('fa-file-csv') ?> <?= e(ucfirst($k)) ?></a><?php endforeach; ?></div>
</div>
<div class="grid2 anim">
<?php foreach ($R as $k => [$title, $head, $rw]): ?>
  <div class="card"><div class="card-h"><h3><?= e($title) ?></h3><a class="btn btn-sm btn-line" href="<?= e($q(['csv' => $k])) ?>"><?= icon('fa-download') ?> CSV</a></div>
    <?php if (!$rw): ?><div class="empty"><?= icon('fa-chart-simple', 'big') ?>No data yet.</div><?php else: ?>
    <div class="tw"><table class="rt"><thead><tr><?php foreach ($head as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead><tbody>
    <?php foreach (array_slice($rw, 0, 15) as $r): $r = array_values($r); ?><tr><?php foreach ($head as $i => $h): ?><td data-label="<?= e($h) ?>"><?= e($r[$i] ?? '') ?></td><?php endforeach; ?></tr><?php endforeach; ?>
    </tbody></table></div><?php if (count($rw) > 15): ?><small class="muted"><?= count($rw) - 15 ?> more rows in the CSV.</small><?php endif; endif; ?></div>
<?php endforeach; ?>
</div>
<?php render_footer();
