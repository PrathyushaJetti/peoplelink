<?php
// Matrimony notifications: ON / OFF for the website and for email, the delivery log of both, email preview and resend.
$GLOBALS['ROOT'] = '../';
require_once __DIR__ . '/../includes/auth.php'; require_once __DIR__ . '/../includes/layout.php';
[$user, $comm] = require_login(); $cid = (int)$comm['id'];
pl_ensure_schema();
$EV = PL_MAT_EMAIL_EVENTS;

// the email itself, shown inside the preview frame
if (isset($_GET['view'])) {
    $m = rows('SELECT body FROM mat_email_log WHERE id=? AND community_id=?', [(int)$_GET['view'], $cid])[0] ?? null;
    header('Content-Type: text/html; charset=UTF-8'); header("Content-Security-Policy: script-src 'none'");
    exit(!$m ? 'Not found' : ($m['body'] ?? 'The text of this email was cleared after 90 days. The log entry stays.'));
}
if (isset($_GET['sample'])) {
    header('Content-Type: text/html; charset=UTF-8');
    exit(pl_mat_email_html(['subject' => 'Sample', 'title' => 'New matching profile for you', 'name' => 'Member', 'community' => $comm['name'] ?? '',
        'intro' => 'A newly approved profile matches 80% of your partner preferences. Have a look and send an interest if you like it.',
        'rows' => ['Name' => 'Sample Profile', 'Profile ID' => 'PL-MAT-1000', 'Age' => '27 years', 'Education' => 'B.Tech', 'Profession' => 'Software Engineer', 'Location' => 'Hyderabad, Telangana'],
        'button' => 'View profile', 'button_url' => pl_mat_url('search.php')]));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? '';
    if ($act === 'settings') {
        foreach (['site', 'email'] as $ch) {
            pl_setting_set("mat_{$ch}_enabled", empty($_POST[$ch . '_enabled']) ? 0 : 1);
            pl_setting_set("mat_{$ch}_off", implode(',', array_keys(array_diff_key($EV, array_flip((array)($_POST[$ch . '_on'] ?? []))))));
        }
        pl_setting_set('mat_email_hourly', max(10, min(5000, (int)($_POST['hourly'] ?? 200))));
        pl_audit('settings', 'mat_alerts', null, 'Matrimony notification settings updated', $cid);
        flash('Notification settings saved');
    } elseif ($act === 'resend') {
        $s = db()->prepare("UPDATE mat_email_log SET status='queued', error=NULL WHERE id=? AND community_id=? AND status='failed'"); $s->execute([(int)($_POST['id'] ?? 0), $cid]);
        if ($s->rowCount()) { $r = pl_mat_email_process(5); flash('Email sent again: ' . ($r['sent'] ? 'delivered to the mail server' : 'failed again, see the error'), $r['sent'] ? 'success' : 'error'); }
        else flash('Only a failed email can be sent again.', 'error');
    } elseif ($act === 'resend_failed') {
        $s = db()->prepare("UPDATE mat_email_log SET status='queued', error=NULL WHERE community_id=? AND status='failed' AND created_at >= NOW() - INTERVAL 7 DAY"); $s->execute([$cid]);
        $r = pl_mat_email_process(50); flash($s->rowCount() . ' failed email(s) retried: ' . $r['sent'] . ' sent, ' . $r['failed'] . ' failed');
    } elseif ($act === 'send_now') {
        $r = pl_mat_email_process(100); flash($r['sent'] + $r['failed'] === 0 && !pl_mat_email_left() ? 'The hourly limit is reached. The waiting emails go out in the next hour.' : 'Queue sent: ' . $r['sent'] . ' sent, ' . $r['failed'] . ' failed', $r['failed'] ? 'error' : 'success');
    }
    back(http_build_query(array_intersect_key($_POST, array_flip(['log', 'status', 'event', 'q', 'page']))));
}

$log = ($_GET['log'] ?? '') === 'site' ? 'site' : 'email';
$status = $_GET['status'] ?? ''; $event = $_GET['event'] ?? ''; $q = trim($_GET['q'] ?? ''); $page = max(1, (int)($_GET['page'] ?? 1)); $per = 50; $from = ($page - 1) * $per;
if ($log === 'site') {
    $where = "n.type='matrimony' AND n.community_id=?"; $p = [$cid];
    if ($status === 'read' || $status === 'unread') $where .= ' AND n.is_read=' . ($status === 'read' ? 1 : 0);
    if ($status === 'failed') $where .= " AND n.delivery_status='failed'";
    if (isset($EV[$event])) { $keys = array_keys(array_filter(PL_MAT_NOTICE, fn($v) => $v[0] === $event)); $where .= ' AND n.entity IN (' . implode(',', array_fill(0, count($keys), '?')) . ')'; $p = array_merge($p, $keys); }
    if ($q !== '') { $where .= ' AND (u.name LIKE ? OR n.title LIKE ? OR n.message LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
    $total = (int)scalar("SELECT COUNT(*) FROM user_notifications n LEFT JOIN users u ON u.id=n.user_id WHERE $where", $p);
    $list = rows("SELECT n.*, u.name uname FROM user_notifications n LEFT JOIN users u ON u.id=n.user_id WHERE $where ORDER BY n.id DESC LIMIT $per OFFSET $from", $p);
} else {
    $where = 'l.community_id=?'; $p = [$cid];
    if (in_array($status, ['queued', 'sent', 'failed'], true)) { $where .= $status === 'queued' ? " AND l.status IN ('queued','sending')" : ' AND l.status=?'; if ($status !== 'queued') $p[] = $status; }
    if (isset($EV[$event])) { $where .= ' AND l.event=?'; $p[] = $event; }
    if ($q !== '') { $where .= ' AND (l.to_email LIKE ? OR l.to_name LIKE ? OR l.subject LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
    $total = (int)scalar("SELECT COUNT(*) FROM mat_email_log l WHERE $where", $p);
    $list = rows("SELECT l.id, l.event, l.to_email, l.to_name, l.subject, l.status, l.attempts, l.error, l.created_at, l.sent_at, mp.profile_code
        FROM mat_email_log l LEFT JOIN matrimony_profiles mp ON mp.id=l.profile_id WHERE $where ORDER BY l.id DESC LIMIT $per OFFSET $from", $p);
}
$siteN = rows("SELECT COUNT(*) n, COALESCE(SUM(created_at >= CURDATE()),0) today FROM user_notifications WHERE type='matrimony' AND community_id=?", [$cid])[0];
$c = array_column(rows("SELECT CASE WHEN status='sending' THEN 'queued' ELSE status END s, COUNT(*) n FROM mat_email_log WHERE community_id=? GROUP BY s", [$cid]), 'n', 's');
$today = (int)scalar("SELECT COUNT(*) FROM mat_email_log WHERE community_id=? AND status='sent' AND sent_at >= CURDATE()", [$cid]);
$sw = []; foreach (['site', 'email'] as $ch) $sw[$ch] = [(bool)pl_setting("mat_{$ch}_enabled"), array_filter(explode(',', (string)(pl_setting("mat_{$ch}_off") ?? '')))];
$cronKey = substr(hash_hmac('sha256', 'cron', pl_mat_email_secret()), 0, 24);
$st = ['queued' => ['pending', 'queued'], 'sending' => ['pending', 'sending'], 'sent' => ['approved', 'sent'], 'failed' => ['rejected', 'failed']];
$qs = fn(array $x) => '?' . http_build_query(array_merge(['log' => $log, 'status' => $status, 'event' => $event, 'q' => $q], $x));
render_header('Notification Logs', 'Matrimony/Notification Logs', $user, $comm); ?>
<div class="stats anim">
  <div class="stat c-blue"><div class="ic"><?= icon('fa-bell') ?></div><div class="n" data-count="<?= (int)$siteN['n'] ?>">0</div><div class="l">Website notifications (<?= (int)$siteN['today'] ?> today)</div></div>
  <div class="stat c-purple"><div class="ic"><?= icon('fa-paper-plane') ?></div><div class="n" data-count="<?= (int)($c['sent'] ?? 0) ?>">0</div><div class="l">Emails sent (<?= $today ?> today)</div></div>
  <div class="stat c-orange"><div class="ic"><?= icon('fa-hourglass-half') ?></div><div class="n" data-count="<?= (int)($c['queued'] ?? 0) ?>">0</div><div class="l">Emails waiting</div></div>
  <div class="stat c-red"><div class="ic"><?= icon('fa-triangle-exclamation') ?></div><div class="n" data-count="<?= (int)($c['failed'] ?? 0) ?>">0</div><div class="l">Emails failed</div></div>
</div>
<div class="grid2 anim">
  <div class="card"><div class="card-h"><h3><?= icon('fa-toggle-on') ?> Automatic notifications</h3></div>
    <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="settings">
      <p class="muted" style="margin:0 0 10px;font-size:13px">These switches are for all communities. Members can also turn each kind off for themselves in Matrimony, Privacy &amp; notifications.</p>
      <?php if (!(int)(pl_notif_templates()['matrimony']['is_active'] ?? 1)): ?><p class="alert error">Website notifications are off because the “Matrimony activity” template is off in Notifications, Templates.</p><?php endif; ?>
      <table class="ma-sw"><thead><tr><th>Kind</th><th>Website</th><th>Email</th></tr></thead><tbody>
        <tr><td><b>All matrimony notifications</b></td><?php foreach (['site' => 'website', 'email' => 'email'] as $ch => $cl): ?><td><input type="checkbox" name="<?= $ch ?>_enabled" value="1" aria-label="All: <?= $cl ?>"<?= $sw[$ch][0] ? ' checked' : '' ?>></td><?php endforeach; ?></tr>
        <?php foreach ($EV as $k => [$l, $help]): ?><tr><td><?= e($l) ?><br><small class="muted"><?= e($help) ?></small></td>
          <?php foreach (['site' => 'website', 'email' => 'email'] as $ch => $cl): ?><td><input type="checkbox" name="<?= $ch ?>_on[]" value="<?= e($k) ?>" aria-label="<?= e($l) ?>: <?= $cl ?>"<?= in_array($k, $sw[$ch][1], true) ? '' : ' checked' ?>></td><?php endforeach; ?></tr><?php endforeach; ?>
      </tbody></table>
      <label for="maHour">Most emails sent in one hour</label><input id="maHour" type="number" name="hourly" min="10" max="5000" value="<?= (int)pl_setting('mat_email_hourly') ?>" style="max-width:140px">
      <small class="muted" style="display:block">Hosting companies limit outgoing mail. The rest wait and go out in the next hour, personal emails first.</small>
      <button class="btn btn-primary mt"><?= icon('fa-floppy-disk') ?> Save</button></form></div>
  <div class="card"><div class="card-h"><h3><?= icon('fa-eye') ?> Email template</h3><a class="btn btn-sm btn-line" href="?sample=1" target="_blank" rel="noopener"><?= icon('fa-up-right-from-square') ?> Open</a></div>
    <iframe src="?sample=1" title="Sample email" style="width:100%;height:560px;border:1px solid #e3ebf3;border-radius:10px;background:#eef3f8" loading="lazy"></iframe>
    <div class="mt" style="display:flex;gap:8px;flex-wrap:wrap">
      <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="send_now"><button class="btn btn-sm btn-primary"><?= icon('fa-paper-plane') ?> Send waiting emails now</button></form>
      <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="resend_failed"><button class="btn btn-sm btn-line"><?= icon('fa-rotate-right') ?> Retry failed (last 7 days)</button></form>
    </div>
    <details class="mt"><summary class="muted">Cron job (optional backup sender)</summary><p class="muted" style="word-break:break-all">Every 5 minutes: <code>curl -s "<?= e(DASHBOARD_URL . 'cron-mat-email.php?key=' . $cronKey) ?>"</code></p></details>
  </div>
</div>
<style>.ma-sw{width:100%;border-collapse:collapse;margin-bottom:12px}.ma-sw th,.ma-sw td{padding:8px 6px;border-bottom:1px solid #edf1f6;text-align:left;font-size:14px}.ma-sw th:not(:first-child),.ma-sw td:not(:first-child){width:76px;text-align:center}.ma-sw input{width:18px;height:18px;margin:0}.ma-sw tr:first-child td{background:#f5f9fd}</style>
<div class="tabs anim" style="margin-bottom:8px"><a class="<?= $log === 'email' ? 'on' : '' ?>" href="?log=email"><?= icon('fa-envelope') ?> Email log</a><a class="<?= $log === 'site' ? 'on' : '' ?>" href="?log=site"><?= icon('fa-bell') ?> Website notification log</a></div>
<div class="tabs anim"><?php foreach ($log === 'site' ? ['' => 'All', 'unread' => 'Unread', 'read' => 'Read', 'failed' => 'Failed'] : ['' => 'All', 'sent' => 'Sent', 'queued' => 'Waiting', 'failed' => 'Failed'] as $k => $l): ?><a class="<?= $status === (string)$k ? 'on' : '' ?>" href="<?= e($qs(['status' => $k, 'page' => 1])) ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="card anim">
  <form class="toolbar" method="get"><input type="hidden" name="log" value="<?= $log ?>"><input type="hidden" name="status" value="<?= e($status) ?>">
    <select name="event"><option value="">All kinds</option><?php foreach ($EV as $k => [$l]): ?><option value="<?= e($k) ?>"<?= $event === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <input class="grow" name="q" value="<?= e($q) ?>" placeholder="<?= $log === 'site' ? 'Search member, title or message' : 'Search email, name or subject' ?>"><button class="btn btn-primary"><?= icon('fa-magnifying-glass') ?> Search</button></form>
  <?php if (!$list): ?><div class="empty"><?= icon($log === 'site' ? 'fa-bell-slash' : 'fa-envelope-open','big') ?><?= $log === 'site' ? 'No notifications here yet.' : 'No emails here yet.' ?></div><?php elseif ($log === 'site'): ?>
  <div class="tw"><table class="rt"><thead><tr><th>Date</th><th>Member</th><th>Kind</th><th>Notification</th><th>Delivery</th><th>Read</th></tr></thead><tbody>
  <?php foreach ($list as $r): ?><tr>
    <td data-label="Date"><?= e(date('d M Y, h:i A', strtotime($r['created_at']))) ?></td>
    <td data-label="Member"><b><?= e($r['uname'] ?? 'Deleted member') ?></b></td>
    <td data-label="Kind"><?= e($EV[PL_MAT_NOTICE[$r['entity']][0] ?? ''][0] ?? 'Other') ?></td>
    <td data-label="Notification"><b><?= e($r['title']) ?></b><br><small><?= e(mb_strimwidth((string)$r['message'], 0, 140, '…')) ?></small></td>
    <td data-label="Delivery"><?= $r['delivery_status'] === 'failed' ? badge('pending', 'website only') : badge('approved', 'delivered') ?><br><small class="muted"><?= (int)$r['pushed'] ? 'and ' . (int)$r['pushed'] . ' phone(s)' : 'website' ?></small></td>
    <td data-label="Read"><?= $r['is_read'] ? badge('approved', 'read') : badge('pending', 'unread') ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php else: ?>
  <div class="tw"><table class="rt"><thead><tr><th>Date</th><th>To</th><th>Kind</th><th>Subject</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $r): [$bc, $bl] = $st[$r['status']] ?? ['pending', $r['status']]; ?><tr>
    <td data-label="Date"><?= e(date('d M Y, h:i A', strtotime($r['created_at']))) ?></td>
    <td data-label="To"><b><?= e($r['to_name']) ?></b><?= $r['profile_code'] ? ' <small class="muted">' . e($r['profile_code']) . '</small>' : '' ?><br><small><?= e($r['to_email']) ?></small></td>
    <td data-label="Kind"><?= e($EV[$r['event']][0] ?? $r['event']) ?></td>
    <td data-label="Subject"><?= e($r['subject']) ?></td>
    <td data-label="Status"><?= badge($bc, $bl) ?><?= $r['status'] === 'sent' && $r['sent_at'] ? '<br><small class="muted">' . e(date('d M, h:i A', strtotime($r['sent_at']))) . '</small>' : '' ?><?= $r['error'] ? '<br><small style="color:#c0392b" title="' . e($r['error']) . '">' . e(mb_strimwidth($r['error'], 0, 60, '…')) . '</small>' : '' ?></td>
    <td data-label=""><a class="btn btn-sm btn-line" href="?view=<?= (int)$r['id'] ?>" target="_blank" rel="noopener" title="See the email"><?= icon('fa-eye') ?> View</a>
      <?php if ($r['status'] === 'failed'): ?><form method="post" style="display:inline"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="resend"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><?php foreach (['log', 'status', 'event', 'q', 'page'] as $k): ?><input type="hidden" name="<?= $k ?>" value="<?= e($$k) ?>"><?php endforeach; ?><button class="btn btn-sm btn-primary"><?= icon('fa-rotate-right') ?> Resend</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php endif; if ($total > $per): ?><div class="toolbar" style="justify-content:center"><?php if ($page > 1): ?><a class="btn btn-sm btn-line" href="<?= e($qs(['page' => $page - 1])) ?>">‹ Newer</a><?php endif; ?><span class="muted">Page <?= $page ?> of <?= (int)ceil($total / $per) ?></span><?php if ($page * $per < $total): ?><a class="btn btn-sm btn-line" href="<?= e($qs(['page' => $page + 1])) ?>">Older ›</a><?php endif; ?></div><?php endif; ?>
  </div>
<?php render_footer();
