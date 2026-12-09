<?php
// Reports & complaints from every module: review, act on the user or content, resolve.
require __DIR__ . '/_boot.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $r = pl_report_get((int)($_POST['id'] ?? 0));
    $act = (string)($_POST['action'] ?? '');
    if ($r) {
        if ($act === 'status' && isset(PL_REPORT_STATUSES[$_POST['status'] ?? ''])) { pl_report_set_status($r, $_POST['status'], (int)$user['id'], (string)($_POST['admin_notes'] ?? '')); flash('Status updated'); }
        elseif ($act === 'notes') {
            db()->prepare('UPDATE content_reports SET admin_notes=?, updated_at=NOW() WHERE id=?')->execute([mb_substr(trim((string)($_POST['admin_notes'] ?? '')), 0, 2000), $r['id']]);
            flash('Notes saved');
        } elseif (isset(PL_REPORT_ACTIONS[$act])) {
            $res = pl_report_take_action($r, $act, (int)$user['id'], (string)($_POST['admin_notes'] ?? ''));
            flash($res['error'] ?? $res['message'], isset($res['error']) ? 'error' : 'success');
        }
    }
    header('Location: abuse-reports.php?view=' . (int)($_POST['id'] ?? 0)); exit;
}

$names = fn(array $ids) => $ids ? array_column(rows('SELECT id, name, email FROM users WHERE id IN (' . implode(',', array_map('intval', $ids)) . ')'), null, 'id') : [];

if (isset($_GET['view']) && ($r = pl_report_get((int)$_GET['view']))):
    $o = pl_report_out($r, true);
    $t = $r['entity_id'] ? pl_report_target($o['module'], (int)$r['entity_id']) : null;
    $u = $names(array_filter([$r['user_id'], $r['reported_user_id'], $r['reviewed_by']]));
    $link = null;
    if ($t && $o['module'] === 'user') $link = 'users.php?view=' . $t['id'];
    elseif ($t && $o['module'] === 'matrimony') $link = '../matrimony/profiles.php?q=' . urlencode((string)(rows('SELECT profile_code FROM matrimony_profiles WHERE id=?', [$t['id']])[0]['profile_code'] ?? ''));
    elseif ($t) $link = 'manage.php?e=' . e($t['entity_key']) . '&view=' . $t['id'];
    $others = $r['entity_id'] ? (int)scalar('SELECT COUNT(*) FROM content_reports WHERE entity=? AND entity_id=? AND id<>?', [$r['entity'], $r['entity_id'], $r['id']]) : 0;
    render_header(($o['kind'] === 'complaint' ? 'Complaint' : 'Report') . ' #' . $r['id'], 'auto', $user, $comm); ?>
<div class="card anim"><div class="card-h"><div><h3><?= e($o['reason']) ?></h3><small class="muted"><?= e(ucfirst($o['kind'])) ?> · <?= e($o['module_label']) ?> · <?= dshort($r['created_at']) ?></small></div><div class="actions"><?= pl_status_badge($r['status']) ?></div></div>
  <div class="actions"><a class="btn btn-sm btn-line" href="abuse-reports.php"><?= icon('fa-arrow-left') ?> All reports</a></div></div>
<div class="grid2 anim">
  <div class="card"><div class="card-h"><h3>Details</h3></div><div class="kv one">
    <div><span>Reported by</span><b><?= isset($u[$r['user_id']]) ? '<a class="lnk" href="users.php?view=' . (int)$r['user_id'] . '">' . e($u[$r['user_id']]['name']) . '</a>' : '—' ?></b></div>
    <div><span>Reported content</span><b><?= $t ? ($link ? '<a class="lnk" href="' . $link . '">' . e($t['title']) . '</a>' : e($t['title'])) . ' <small>(' . ($t['active'] ? 'visible' : 'hidden / inactive') . ')</small>' : ($r['entity_id'] ? 'Removed' : 'No item (general complaint)') ?></b></div>
    <div><span>Reported user</span><b><?= $r['reported_user_id'] && isset($u[$r['reported_user_id']]) ? '<a class="lnk" href="users.php?view=' . (int)$r['reported_user_id'] . '">' . e($u[$r['reported_user_id']]['name']) . '</a>' : '—' ?></b></div>
    <div><span>Description</span><b><?= nl2br(e($r['details'] ?: '—')) ?></b></div>
    <div><span>Attachment</span><b><?= $r['attachment'] ? '<a class="lnk" target="_blank" rel="noopener" href="' . e($r['attachment']) . '">Open file</a>' : '—' ?></b></div>
    <div><span>Community</span><b><?= e(pl_community_names()[$r['community_id']] ?? '—') ?></b></div>
    <div><span>Action taken</span><b><?= e(PL_REPORT_ACTIONS[$r['action_taken']] ?? ($r['action_taken'] ?: '—')) ?></b></div>
    <div><span>Resolved</span><b><?= $r['resolved_at'] ? dshort($r['resolved_at']) : '—' ?><?= isset($u[$r['reviewed_by']]) ? ' · by ' . e($u[$r['reviewed_by']]['name']) : '' ?></b></div>
    <?php if ($others): ?><div><span>Other reports</span><b><a class="lnk" href="abuse-reports.php?module=<?= e($o['module']) ?>&record=<?= (int)$r['entity_id'] ?>&status=all"><?= $others ?> more on this item</a></b></div><?php endif; ?>
  </div></div>
  <div class="card"><div class="card-h"><h3>Review</h3></div>
    <form method="post"><?= pl_csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <label>Internal notes (not shown to the member)</label><textarea name="admin_notes" rows="4"><?= e($r['admin_notes'] ?? '') ?></textarea>
      <div class="row2"><div><label>Status</label><select name="status"><?php foreach (PL_REPORT_STATUSES as $k => $l): ?><option value="<?= $k ?>" <?= $r['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div style="display:flex;align-items:flex-end;gap:8px"><button class="btn btn-primary" name="action" value="status">Update status</button><button class="btn btn-line" name="action" value="notes">Save notes</button></div></div>
      <label class="mt">Take action</label>
      <div class="actions">
        <?php if ($r['reported_user_id'] || ($t['owner'] ?? null)): ?>
        <button class="btn btn-sm btn-orange" name="action" value="warn_user"><?= icon('fa-triangle-exclamation') ?> Warn user</button>
        <button class="btn btn-sm btn-red" name="action" value="suspend_user" onclick="return confirm('Suspend this member's account?')"><?= icon('fa-user-slash') ?> Suspend user</button>
        <?php endif; ?>
        <?php if ($t && $o['module'] !== 'user'): ?>
        <button class="btn btn-sm btn-red" name="action" value="suspend_content" onclick="return confirm('Hide this content?')"><?= icon('fa-eye-slash') ?> Suspend content</button>
        <button class="btn btn-sm btn-red" name="action" value="remove_content" onclick="return confirm('Remove this content?')"><?= icon('fa-trash') ?> Remove content</button>
        <?php endif; ?>
      </div></form></div>
</div>
<?php render_footer(); exit; endif;

$kind = ($_GET['kind'] ?? '') === 'complaint' ? 'complaint' : (($_GET['kind'] ?? '') === 'all' ? '' : 'report');
$mod = array_key_exists($_GET['module'] ?? '', PL_REPORT_MODULES) || ($_GET['module'] ?? '') === 'general' ? (string)$_GET['module'] : '';
$st = (string)($_GET['status'] ?? 'open');
$cf = (string)($_GET['cf'] ?? ''); $q = trim((string)($_GET['q'] ?? '')); $rec = (int)($_GET['record'] ?? 0);
$w = '1=1'; $a = [];
if ($kind) { $w .= ' AND r.kind=?'; $a[] = $kind; }
if ($mod) { $w .= ' AND r.module=?'; $a[] = $mod; }
if ($rec) { $w .= ' AND r.entity_id=?'; $a[] = $rec; }
if ($cf !== 'all') { $w .= ' AND (r.community_id=? OR r.community_id IS NULL)'; $a[] = ctype_digit($cf) ? (int)$cf : $cid; }
if ($q !== '') { $w .= ' AND (u.name LIKE ? OR u.email LIKE ? OR ru.name LIKE ? OR ru.email LIKE ? OR r.id=?)'; array_push($a, "%$q%", "%$q%", "%$q%", "%$q%", (int)$q); }
$from = 'FROM content_reports r LEFT JOIN users u ON u.id=r.user_id LEFT JOIN users ru ON ru.id=r.reported_user_id';
$counts = array_column(rows("SELECT r.status, COUNT(*) c $from WHERE $w GROUP BY r.status", $a), 'c', 'status');
if ($st === 'open') $w .= " AND r.status IN ('submitted','under_review')";
elseif (isset(PL_REPORT_STATUSES[$st])) { $w .= ' AND r.status=?'; $a[] = $st; }
else $st = 'all';
$page = max(1, (int)($_GET['page'] ?? 1));
$total = (int)scalar("SELECT COUNT(*) $from WHERE $w", $a);
$list = rows("SELECT r.*, u.name uname, ru.name runame $from WHERE $w ORDER BY r.id DESC LIMIT 30 OFFSET " . (($page - 1) * 30), $a);
$keep = ['kind' => $_GET['kind'] ?? '', 'module' => $mod, 'cf' => $cf, 'q' => $q];
render_header('Reports & Complaints', 'auto', $user, $comm); ?>
<div class="tabs anim"><?php foreach (['report' => 'Reports', 'complaint' => 'Complaints', 'all' => 'Both'] as $k => $l): ?><a class="<?= ($kind ?: 'all') === $k ? 'on' : '' ?>" href="<?= e(pl_url(['kind' => $k, 'module' => $mod, 'cf' => $cf], 'abuse-reports.php')) ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="tabs anim"><?php foreach (['open' => 'Open', 'action_taken' => 'Action taken', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed', 'closed' => 'Closed', 'all' => 'All'] as $k => $l):
  $n = $k === 'open' ? (int)($counts['submitted'] ?? 0) + (int)($counts['under_review'] ?? 0) : ($k === 'all' ? array_sum($counts) : (int)($counts[$k] ?? 0)); ?>
  <a class="<?= $st === $k ? 'on' : '' ?>" href="<?= e(pl_url($keep + ['status' => $k], 'abuse-reports.php')) ?>"><?= $l ?> (<?= $n ?>)</a><?php endforeach; ?></div>
<div class="card anim">
  <form class="toolbar" method="get"><input type="hidden" name="kind" value="<?= e($_GET['kind'] ?? '') ?>"><input type="hidden" name="status" value="<?= e($st) ?>">
    <input class="grow" name="q" value="<?= e($q) ?>" placeholder="Reporter or reported user (name / email), report #">
    <select name="module"><option value="">All modules</option><?php foreach (array_merge(array_keys(PL_REPORT_MODULES), ['general']) as $m): ?><option value="<?= $m ?>" <?= $mod === $m ? 'selected' : '' ?>><?= e(pl_report_module_label($m)) ?></option><?php endforeach; ?></select>
    <?= pl_community_select('cf', $cf === '' ? (string)$cid : $cf, true) ?><button class="btn btn-primary"><?= icon('fa-magnifying-glass') ?> Filter</button></form>
  <?php if (!$list): ?><div class="empty"><?= icon('fa-shield-halved', 'big') ?>No reports here.</div><?php else: ?>
  <div class="tw"><table class="rt"><thead><tr><th>#</th><th>Type</th><th>Module / item</th><th>Reason</th><th>Reported by</th><th>Reported user</th><th>Date</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $r): $m = $r['module'] ?: pl_report_module_of((string)$r['entity']); $t = $r['entity_id'] ? pl_report_target($m, (int)$r['entity_id']) : null; ?><tr>
    <td data-label="#"><?= (int)$r['id'] ?></td><td data-label="Type"><?= e(ucfirst($r['kind'] ?? 'report')) ?><?= $r['action_type'] === 'block' ? '<br><small>+ block</small>' : '' ?></td>
    <td data-label="Item"><?= e(pl_report_module_label($m)) ?><br><small><?= $t ? e(mb_strimwidth($t['title'], 0, 50, '…')) : ($r['entity_id'] ? 'Removed' : '—') ?></small></td>
    <td data-label="Reason"><b><?= e($r['reason']) ?></b><br><small><?= e(mb_strimwidth((string)$r['details'], 0, 90, '…')) ?></small></td>
    <td data-label="By"><?= e($r['uname'] ?? '—') ?></td><td data-label="Reported user"><?= e($r['runame'] ?? '—') ?></td>
    <td data-label="Date"><?= dshort($r['created_at']) ?></td><td data-label="Status"><?= pl_status_badge($r['status']) ?></td>
    <td><a class="btn btn-sm btn-blue" href="abuse-reports.php?view=<?= (int)$r['id'] ?>"><?= icon('fa-eye') ?> Review</a></td></tr>
  <?php endforeach; ?></tbody></table></div><?= pl_pager($page, (int)ceil($total / 30)) ?><?php endif; ?>
</div>
<?php render_footer();
