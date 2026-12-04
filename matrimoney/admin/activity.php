<?php
// Issue 21: full history of the admin bell notifications, with filters and read/unread per admin.
require __DIR__ . '/_boot.php';
$aid = (int)$user['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    if ($act === 'read_all') { pl_an_mark_all($aid); flash('All notifications marked as read.'); }
    elseif (in_array($act, ['read', 'unread'], true)) {
        foreach (array_slice(array_map('intval', (array)($_POST['ids'] ?? [$_POST['id'] ?? 0])), 0, 200) as $id) if ($id > 0) pl_an_mark($aid, $id, $act === 'read');
    }
    header('Location: activity.php' . (($_POST['back'] ?? '') !== '' ? '?' . preg_replace('/[^\w=&%\-.+]/', '', (string)$_POST['back']) : '')); exit;
}
$f = [
    'type' => isset(PL_AN_TYPES[$_GET['type'] ?? '']) ? $_GET['type'] : '',
    'state' => in_array($_GET['state'] ?? '', ['read', 'unread'], true) ? $_GET['state'] : '',
    'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80),
    'day' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['day'] ?? '') ? $_GET['day'] : '',
];
$page = max(1, (int)($_GET['page'] ?? 1));
$list = pl_an_list($aid, $f, 30, ($page - 1) * 30);
// count with the same filters
$w = '1=1'; $a = [$aid];
if ($f['type']) { $w .= ' AND n.type=?'; $a[] = $f['type']; }
if ($f['state'] === 'unread') $w .= ' AND r.notification_id IS NULL';
if ($f['state'] === 'read') $w .= ' AND r.notification_id IS NOT NULL';
if ($f['q'] !== '') { $w .= ' AND (n.title LIKE ? OR n.message LIKE ?)'; array_push($a, '%' . $f['q'] . '%', '%' . $f['q'] . '%'); }
if ($f['day']) { $w .= ' AND DATE(n.created_at)=?'; $a[] = $f['day']; }
$total = (int)scalar("SELECT COUNT(*) FROM admin_notifications n LEFT JOIN admin_notification_reads r ON r.notification_id=n.id AND r.admin_id=? WHERE $w", $a);
$unread = pl_an_unread($aid);
$today = (int)scalar('SELECT COUNT(*) FROM admin_notifications WHERE created_at >= CURDATE()');
$week = (int)scalar('SELECT COUNT(*) FROM admin_notifications WHERE created_at >= (CURDATE() - INTERVAL 6 DAY)');
$keep = array_filter($f + ['page' => $page > 1 ? $page : '']);
render_header('Admin Alerts', 'auto', $user, $comm);
echo pl_stat_cards([['Unread', $unread, 'fa-bell'], ['Today', $today, 'fa-calendar-day'], ['Last 7 days', $week, 'fa-calendar-week'], ['All notifications', (int)scalar('SELECT COUNT(*) FROM admin_notifications'), 'fa-list']]); ?>
<div class="tabs anim"><?php foreach (['' => 'All', 'unread' => 'Unread', 'read' => 'Read'] as $k => $l): ?><a class="<?= $f['state'] === $k ? 'on' : '' ?>" href="?<?= e(http_build_query(['state' => $k] + array_diff_key($keep, ['state' => 1, 'page' => 1]))) ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="card anim">
  <form class="toolbar" method="get"><input type="hidden" name="state" value="<?= e($f['state']) ?>">
    <select name="type" aria-label="Activity type"><option value="">All activity</option><?php foreach (PL_AN_TYPES as $k => [$l]): ?><option value="<?= $k ?>"<?= $f['type'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <input type="date" name="day" value="<?= e($f['day']) ?>" aria-label="Date"><input class="grow" name="q" value="<?= e($f['q']) ?>" placeholder="Search notifications">
    <button class="btn btn-primary"><?= icon('fa-magnifying-glass') ?> Search</button></form>
  <?php if ($unread): ?><form method="post" class="mt" style="margin-bottom:10px"><?= pl_csrf_field() ?><input type="hidden" name="action" value="read_all"><button class="btn"><?= icon('fa-check-double') ?> Mark all as read</button></form><?php endif; ?>
  <?php if (!$list): ?><div class="empty"><?= icon('fa-bell-slash', 'big') ?>No notifications<?= array_filter($f) ? ' match these filters' : ' yet' ?>.</div><?php else: ?>
  <div class="tw"><table class="rt"><thead><tr><th>Activity</th><th>Type</th><th>Community</th><th>Date &amp; time</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $r): $o = pl_an_out($r); ?><tr<?= $o['read'] ? '' : ' style="background:#f1f8ff"' ?>>
    <td data-label="Activity"><b><?= e($o['title']) ?></b><?= $o['message'] !== '' ? '<br><small class="muted">' . e($o['message']) . '</small>' : '' ?></td>
    <td data-label="Type"><span style="color:<?= e($o['color']) ?>"><?= icon($o['icon']) ?></span> <?= e($o['type_label']) ?></td>
    <td data-label="Community"><?= e($o['community'] ?? '—') ?></td>
    <td data-label="Date &amp; time"><?= e($o['when']) ?></td>
    <td data-label="Status"><?= $o['read'] ? badge('approved', 'read') : badge('pending', 'unread') ?></td>
    <td data-label=""><div style="display:flex;gap:6px;flex-wrap:wrap">
      <?php if ($o['has_link']): ?><a class="btn btn-sm btn-primary" href="notify-feed.php?go=<?= $o['id'] ?>"><?= icon('fa-arrow-up-right-from-square') ?> Open</a><?php endif; ?>
      <form method="post"><?= pl_csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="back" value="<?= e(http_build_query($keep)) ?>">
        <input type="hidden" name="action" value="<?= $o['read'] ? 'unread' : 'read' ?>"><button class="btn btn-sm"><?= icon($o['read'] ? 'fa-envelope' : 'fa-check') ?> Mark <?= $o['read'] ? 'unread' : 'read' ?></button></form>
    </div></td></tr>
  <?php endforeach; ?></tbody></table></div><?= pl_pager($page, (int)ceil($total / 30)) ?><?php endif; ?>
</div>
<?php render_footer();
