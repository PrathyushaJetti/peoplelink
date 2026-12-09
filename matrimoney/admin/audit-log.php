<?php
// Audit log: who changed what, when, with the status before and after.
require __DIR__ . '/_boot.php';
$mods = array_filter(array_column(rows('SELECT DISTINCT module FROM audit_log WHERE module IS NOT NULL ORDER BY module'), 'module'));
$mod = in_array($_GET['module'] ?? '', $mods, true) ? $_GET['module'] : '';
$adm = (int)($_GET['admin'] ?? 0);
$q = trim((string)($_GET['q'] ?? '')); $all = ($_GET['cf'] ?? '') === 'all';
$w = $all ? '1=1' : '(a.community_id=? OR a.community_id IS NULL)'; $p = $all ? [] : [$cid];
if ($mod) { $w .= ' AND a.module=?'; $p[] = $mod; }
if ($adm) { $w .= ' AND a.user_id=?'; $p[] = $adm; }
if ($q !== '') { $w .= ' AND (a.action LIKE ? OR a.details LIKE ? OR u.name LIKE ? OR a.entity_id=?)'; array_push($p, "%$q%", "%$q%", "%$q%", (int)$q); }
if (isset($_GET['csv']) && pl_admin_can('audit', 'export', $user)) {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="audit-log-' . date('Ymd') . '.csv"');
    $o = fopen('php://output', 'w'); fputcsv($o, ['Date', 'Admin ID', 'Admin', 'Action', 'Module', 'Record', 'Record ID', 'Previous status', 'New status', 'Details', 'IP']);
    foreach (rows("SELECT a.*, u.name uname FROM audit_log a LEFT JOIN users u ON u.id=a.user_id WHERE $w ORDER BY a.id DESC LIMIT 20000", $p) as $l)
        fputcsv($o, [$l['created_at'], $l['user_id'], $l['uname'], $l['action'], $l['module'], $l['entity'], $l['entity_id'], $l['prev_status'], $l['new_status'], $l['details'], $l['ip']]);
    exit;
}
$page = max(1, (int)($_GET['page'] ?? 1));
$total = scalar("SELECT COUNT(*) FROM audit_log a LEFT JOIN users u ON u.id=a.user_id WHERE $w", $p);
$list = rows("SELECT a.*, u.name uname FROM audit_log a LEFT JOIN users u ON u.id=a.user_id WHERE $w ORDER BY a.id DESC LIMIT 50 OFFSET " . (($page - 1) * 50), $p);
$admins = rows("SELECT id, name FROM users WHERE role='admin' ORDER BY name");
render_header('Audit Log', 'auto', $user, $comm); ?>
<div class="card anim">
  <form class="toolbar" method="get"><input class="grow" name="q" value="<?= e($q) ?>" placeholder="Search action, details, admin or record ID">
    <select name="module"><option value="">All modules</option><?php foreach ($mods as $m): ?><option <?= $mod === $m ? 'selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?></select>
    <select name="admin"><option value="">Any admin</option><?php foreach ($admins as $a): ?><option value="<?= (int)$a['id'] ?>" <?= $adm === (int)$a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?></option><?php endforeach; ?></select>
    <select name="cf"><option value="">This community</option><option value="all" <?= $all ? 'selected' : '' ?>>All communities</option></select>
    <button class="btn btn-primary"><?= icon('fa-magnifying-glass') ?> Search</button>
    <?php if (pl_admin_can('audit', 'export', $user)): ?><a class="btn btn-line" href="?<?= e(http_build_query(['q' => $q, 'module' => $mod, 'admin' => $adm ?: '', 'cf' => $all ? 'all' : '', 'csv' => 1])) ?>"><?= icon('fa-file-csv') ?> CSV</a><?php endif; ?></form>
  <?php if (!$list): ?><div class="empty"><?= icon('fa-clock-rotate-left', 'big') ?>No activity recorded.</div><?php else: ?>
  <div class="tw"><table class="rt"><thead><tr><th>When</th><th>Who</th><th>Action</th><th>Module</th><th>Record</th><th>Status change</th><th>Details</th><th>IP</th></tr></thead><tbody>
  <?php foreach ($list as $l): $E = $l['entity'] ? pl_entity($l['entity']) : null; ?><tr>
    <td data-label="When"><?= e(date('d M Y, H:i', strtotime($l['created_at']))) ?></td><td data-label="Who"><?= e($l['uname'] ?? 'System / app user') ?><?= $l['user_id'] ? ' <small class="muted">#' . (int)$l['user_id'] . '</small>' : '' ?></td>
    <td data-label="Action"><b><?= e(pl_status_label(str_replace(':', ' → ', $l['action']))) ?></b></td><td data-label="Module"><?= e($l['module'] ?: '—') ?></td>
    <td data-label="Record"><?= $E ? '<a class="lnk" href="manage.php?e=' . e($E['key']) . '&view=' . (int)$l['entity_id'] . '">' . e($E['label']) . ' #' . (int)$l['entity_id'] . '</a>'
        : ($l['entity'] === 'content_reports' ? '<a class="lnk" href="abuse-reports.php?view=' . (int)$l['entity_id'] . '">Report #' . (int)$l['entity_id'] . '</a>' : ($l['entity_id'] ? '#' . (int)$l['entity_id'] : '—')) ?></td>
    <td data-label="Status change"><?= $l['prev_status'] !== null || $l['new_status'] !== null ? e(($l['prev_status'] ?: '—') . ' → ' . ($l['new_status'] ?: '—')) : '—' ?></td>
    <td data-label="Details"><small><?= e(mb_strimwidth((string)$l['details'], 0, 160, '…')) ?></small></td><td data-label="IP"><small><?= e($l['ip']) ?></small></td></tr>
  <?php endforeach; ?></tbody></table></div><?= pl_pager($page, (int)ceil($total / 50)) ?><?php endif; ?>
</div>
<?php render_footer();
