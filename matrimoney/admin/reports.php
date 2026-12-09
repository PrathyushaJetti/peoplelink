<?php
// Module reports: counts per module and revenue. Reported content lives in abuse-reports.php.
require __DIR__ . '/_boot.php';
$tab = ($_GET['tab'] ?? '') === 'reported' ? 'reported' : 'summary';

if ($tab === 'reported') {
    $map = ['mp_listing' => 'marketplace', 'job' => 'jobs', 'directory' => 'directory', 'event' => 'events', 'ad' => 'ads', 'support' => 'support'];
    header('Location: abuse-reports.php' . (isset($map[$_GET['e'] ?? '']) ? '?module=' . $map[$_GET['e']] : ''), true, 301); exit;
}

render_header('Module Reports', 'auto', $user, $comm); ?>
<div class="tabs anim"><a class="on" href="reports.php">Module summary</a><a href="abuse-reports.php">Reports &amp; complaints</a></div>
<?php
    $cf = (string)($_GET['cf'] ?? '');
    $g = ['cf' => $cf];
    $rowsOut = [];
    foreach (pl_entity_keys() as $k) {
        $E = pl_entity($k); if ($k === 'package') continue;
        $a = []; $base = pl_admin_base($E, $cid, $a, $g);
        $c = fn($sql) => scalar("SELECT COUNT(*) FROM {$E['table']} t WHERE $base AND $sql", $a);
        $rowsOut[] = [$E, $c('1=1'), $E['statuses'] ? $c("t.{$E['status_col']}='pending'") : null, $E['statuses'] ? $c("t.{$E['status_col']}='" . ($E['public_statuses'][0] ?? 'approved') . "'") : null,
            $c("t.{$E['active_col']}=1"), $c("t.created_at >= '" . date('Y-m-01') . "'"),
            $E['save'] ? scalar('SELECT COUNT(*) FROM favourites WHERE entity=?', [$E['table']]) : null, $E['enquiry'] ? scalar("SELECT COUNT(*) FROM enquiries q JOIN {$E['table']} t ON t.id=q.entity_id WHERE q.entity=? AND $base", array_merge([$E['table']], $a)) : null];
    }
    $rev = rows("SELECT module_key, COUNT(*) n, SUM(amount) s FROM transactions WHERE status='paid'" . ($cf === 'all' ? '' : ' AND community_id=?') . ' GROUP BY module_key ORDER BY s DESC', $cf === 'all' ? [] : [ctype_digit($cf) ? (int)$cf : $cid]); ?>
<div class="card anim">
  <form class="toolbar" method="get"><?= pl_community_select('cf', $cf === '' ? (string)$cid : $cf, true) ?><button class="btn btn-primary">Show</button></form>
  <div class="tw"><table class="rt"><thead><tr><th>Module</th><th>Total</th><th>Pending</th><th>Approved</th><th>Active</th><th>New this month</th><th>Saved</th><th>Enquiries</th></tr></thead><tbody>
  <?php foreach ($rowsOut as [$E, $t, $p, $ap, $ac, $nm, $sv, $eq]): ?><tr>
    <td data-label="Module"><a class="lnk" href="manage.php?e=<?= e($E['key']) ?><?= $cf ? '&cf=' . e($cf) : '' ?>"><?= icon($E['icon']) ?> <?= e($E['plural']) ?></a></td>
    <td data-label="Total"><b><?= $t ?></b></td><td data-label="Pending"><?= $p ?? '—' ?></td><td data-label="Approved"><?= $ap ?? '—' ?></td><td data-label="Active"><?= $ac ?></td><td data-label="New this month"><?= $nm ?></td><td data-label="Saved"><?= $sv ?? '—' ?></td><td data-label="Enquiries"><?= $eq ?? '—' ?></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<div class="card anim"><div class="card-h"><h3>Revenue by module (paid transactions)</h3><a class="btn btn-line btn-sm" href="transactions.php">Transactions</a></div>
  <?php if (!$rev): ?><div class="empty"><?= icon('fa-indian-rupee-sign', 'big') ?>No paid transactions yet.</div><?php else: ?>
  <div class="tw"><table class="rt"><thead><tr><th>Module</th><th>Payments</th><th>Revenue</th></tr></thead><tbody><?php foreach ($rev as $r): ?><tr><td data-label="Module"><?= e(PL_PACKAGE_MODULES[$r['module_key']] ?? $r['module_key']) ?></td><td data-label="Payments"><?= (int)$r['n'] ?></td><td data-label="Revenue"><b><?= money($r['s']) ?></b></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php
render_footer();
