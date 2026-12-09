<?php
// Common notifications: send (one user, a community, everyone, or users of a module), sent log with delivery status, templates.
require __DIR__ . '/_boot.php';
require_once __DIR__ . '/../includes/notifications.php'; pl_notif_tables();
$tpls = pl_notif_templates();

// members who use a module, for "send by module"
$moduleUsers = [
    'matrimony' => 'SELECT user_id FROM matrimony_profiles', 'jobs' => 'SELECT user_id FROM jobs UNION SELECT user_id FROM job_applications',
    'marketplace' => 'SELECT user_id FROM mp_listings', 'directory' => 'SELECT user_id FROM directory_profiles',
    'events' => 'SELECT user_id FROM events UNION SELECT user_id FROM advertisements UNION SELECT user_id FROM enquiries', 'support' => 'SELECT user_id FROM support_requests',
    'payments' => "SELECT user_id FROM transactions WHERE status='paid'",
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['action'] ?? 'send');
    if ($act === 'tpl_toggle' || $act === 'tpl_save') {
        $k = (string)($_POST['tkey'] ?? '');
        if (isset($tpls[$k])) {
            if ($act === 'tpl_toggle') db()->prepare('UPDATE notification_templates SET is_active=1-is_active WHERE tkey=?')->execute([$k]);
            else db()->prepare('UPDATE notification_templates SET title=?, message=? WHERE tkey=?')->execute([mb_substr(trim((string)($_POST['title'] ?? '')), 0, 160) ?: null, trim((string)($_POST['message'] ?? '')) ?: null, $k]);
            pl_audit('notification_template:' . $act, null, null, $k);
            flash('Template saved');
        }
        header('Location: notifications.php?tab=templates'); exit;
    }
    $t = mb_substr(trim((string)($_POST['title'] ?? '')), 0, 160); $m = trim((string)($_POST['message'] ?? ''));
    $aud = (string)($_POST['audience'] ?? 'community');
    $type = isset($tpls[$_POST['type'] ?? '']) ? $_POST['type'] : 'general';
    $module = pl_notif_module($type);
    $target = ctype_digit((string)($_POST['community'] ?? '')) ? (int)$_POST['community'] : null;
    if ($t === '' || $m === '') { flash('Title and message are required.', 'error'); header('Location: notifications.php'); exit; }
    if (!(int)$tpls[$type]['is_active']) { flash('That notification type is switched off in Templates.', 'error'); header('Location: notifications.php'); exit; }
    if ($aud === 'user') {
        $u = rows('SELECT id, community_id FROM users WHERE email=? OR id=?', [trim((string)($_POST['user'] ?? '')), (int)($_POST['user'] ?? 0)])[0] ?? null;
        if (!$u) { flash('User not found (enter email or user ID).', 'error'); header('Location: notifications.php'); exit; }
        pl_notify_user((int)$u['id'], $u['community_id'] ? (int)$u['community_id'] : null, $t, $m, $type);
        flash('Notification sent to the user');
    } elseif ($aud === 'module') {
        $sql = $moduleUsers[$module] ?? null;
        if (!$sql) { flash('Choose a notification type that belongs to a module (Jobs, Marketplace, ...).', 'error'); header('Location: notifications.php'); exit; }
        $uids = array_column(rows("SELECT u.id, u.community_id FROM users u WHERE u.id IN (SELECT user_id FROM ($sql) x WHERE user_id IS NOT NULL) AND COALESCE(u.status,'active')='active'" . ($target ? ' AND u.community_id=?' : ''), $target ? [$target] : []), 'community_id', 'id');
        foreach ($uids as $id => $c) pl_notify_user((int)$id, $c ? (int)$c : null, $t, $m, $type);
        pl_audit('notification:module', null, null, PL_NOTIF_MODULES[$module] . ': ' . $t, $target);
        flash('Notification sent to ' . count($uids) . ' ' . PL_NOTIF_MODULES[$module] . ' user(s).');
    } else {
        $cidN = $aud === 'all' ? null : ($target ?: $cid);
        db()->prepare("INSERT INTO user_notifications (user_id, community_id, title, message, type, module, delivery_status, created_by) VALUES (NULL,?,?,?,?,?,'queued',?)")->execute([$cidN, $t, $m, $type, $module, (int)$user['id']]);
        $nid = (int)db()->lastInsertId();
        $uids = array_column(rows("SELECT id FROM users WHERE COALESCE(status,'active')='active'" . ($cidN ? ' AND community_id=?' : ''), $cidN ? [$cidN] : []), 'id');
        $hasTokens = $uids && FCM_SERVICE_ACCOUNT_FILE !== '' && scalar('SELECT COUNT(*) FROM device_tokens WHERE is_active=1 AND user_id IN (' . implode(',', array_map('intval', $uids)) . ')');
        $sent = $hasTokens ? pl_push_users($uids, $t, $m, ['type' => $type, 'module' => $module, 'notification_id' => (string)$nid]) : 0;
        db()->prepare('UPDATE user_notifications SET pushed=?, delivery_status=? WHERE id=?')->execute([$sent, $hasTokens && !$sent ? 'failed' : 'sent', $nid]);
        pl_audit('notification', null, $nid, $t, $cidN);
        flash('Notification sent to ' . ($cidN ? (pl_community_names()[$cidN] ?? 'community') . ' members' : 'all communities') . ': it shows on their website bell and in the app' . (FCM_SERVICE_ACCOUNT_FILE !== '' ? " (phone push: $sent device(s))" : '') . '.');
    }
    header('Location: notifications.php'); exit;
}

$tab = ($_GET['tab'] ?? '') === 'templates' ? 'templates' : 'send';
render_header('Notifications', 'auto', $user, $comm);
?>
<div class="tabs anim"><a class="<?= $tab === 'send' ? 'on' : '' ?>" href="notifications.php">Send &amp; sent log</a><a class="<?= $tab === 'templates' ? 'on' : '' ?>" href="notifications.php?tab=templates">Templates</a></div>
<?php if ($tab === 'templates'): ?>
<div class="card anim"><div class="card-h"><div><h3>Notification templates</h3><small class="muted">A switched-off type is not sent to anyone. Default title and message fill the Send form.</small></div></div>
  <div class="tw"><table class="rt"><thead><tr><th>Type</th><th>Module</th><th>Default title / message</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($tpls as $k => $tp): ?><tr>
    <td data-label="Type"><b><?= e($tp['label']) ?></b><br><small class="muted"><?= e($k) ?></small></td>
    <td data-label="Module"><?= e(PL_NOTIF_MODULES[$tp['module']] ?? $tp['module']) ?></td>
    <td data-label="Default text"><form method="post" class="toolbar" style="flex-wrap:wrap"><?= pl_csrf_field() ?><input type="hidden" name="action" value="tpl_save"><input type="hidden" name="tkey" value="<?= e($k) ?>">
      <input name="title" value="<?= e($tp['title'] ?? '') ?>" placeholder="Title" maxlength="160"><input class="grow" name="message" value="<?= e($tp['message'] ?? '') ?>" placeholder="Message"><button class="btn btn-sm btn-line">Save</button></form></td>
    <td data-label="Status"><?= badge($tp['is_active'] ? 'active' : 'inactive') ?></td>
    <td><form class="inline" method="post"><?= pl_csrf_field() ?><input type="hidden" name="action" value="tpl_toggle"><input type="hidden" name="tkey" value="<?= e($k) ?>">
      <button class="btn btn-sm <?= $tp['is_active'] ? 'btn-orange' : 'btn-line' ?>"><?= $tp['is_active'] ? 'Deactivate' : 'Activate' ?></button></form></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php else:
$fm = isset(PL_NOTIF_MODULES[$_GET['module'] ?? '']) ? $_GET['module'] : ''; $fd = in_array($_GET['delivery'] ?? '', ['queued', 'sent', 'failed'], true) ? $_GET['delivery'] : '';
$fa = in_array($_GET['aud'] ?? '', ['broadcast', 'user'], true) ? $_GET['aud'] : '';
$w = '(n.community_id=? OR n.community_id IS NULL)'; $a = [$cid];
if ($fm) { $w .= ' AND n.module=?'; $a[] = $fm; }
if ($fd) { $w .= ' AND n.delivery_status=?'; $a[] = $fd; }
if ($fa) $w .= $fa === 'broadcast' ? ' AND n.user_id IS NULL' : ' AND n.user_id IS NOT NULL';
$list = rows("SELECT n.*, u.name uname, (SELECT COUNT(*) FROM notification_reads r WHERE r.notification_id=n.id) reads_n FROM user_notifications n LEFT JOIN users u ON u.id=n.user_id WHERE $w ORDER BY n.id DESC LIMIT 60", $a);
$memberCount = (int)scalar("SELECT COUNT(*) FROM users WHERE COALESCE(status,'active')='active' AND role='member' AND community_id=?", [$cid]);
$tplJs = array_map(fn($tp) => ['t' => $tp['title'] ?? '', 'm' => $tp['message'] ?? ''], $tpls); ?>
<div class="grid2 anim">
  <div class="card"><div class="card-h"><h3>Send a notification</h3></div>
    <?php if (FCM_SERVICE_ACCOUNT_FILE === ''): ?><div class="alert info" style="background:#eef5fc;color:#1d4e7e;border:1px solid #cfe0f2">Phone push alerts are not set up yet (FCM key in config.php). Notifications still appear on the website bell and in the app's notification list.</div><?php endif; ?>
    <form method="post"><?= pl_csrf_field() ?>
      <label>Type</label><select name="type" id="ntype"><?php foreach ($tpls as $k => $tp): if (!$tp['is_active']) continue; ?><option value="<?= e($k) ?>"><?= e(PL_NOTIF_MODULES[$tp['module']] ?? $tp['module']) ?>: <?= e($tp['label']) ?></option><?php endforeach; ?></select>
      <label>Title</label><input name="title" id="ntitle" required maxlength="160">
      <label>Message</label><textarea name="message" id="nmsg" required></textarea>
      <div class="row2"><div><label>Send to</label><select name="audience"><option value="community">A community</option><option value="all">All communities</option><option value="module">Users of the type's module</option><option value="user">One user</option></select></div>
        <div><label>Community</label><?= pl_community_select('community', (string)$cid, true, 'Any community (for module)') ?></div></div>
      <label>User email or ID (only for "One user")</label><input name="user" placeholder="name@example.com">
      <button class="btn btn-primary btn-block mt">Send notification</button></form></div>
  <div class="card"><div class="card-h"><h3>Sent notifications</h3></div>
    <form class="toolbar" method="get"><select name="module"><option value="">All modules</option><?php foreach (PL_NOTIF_MODULES as $k => $l): ?><option value="<?= $k ?>" <?= $fm === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
      <select name="delivery"><option value="">Any delivery</option><?php foreach (['queued', 'sent', 'failed'] as $s): ?><option <?= $fd === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
      <select name="aud"><option value="">Broadcasts &amp; personal</option><option value="broadcast" <?= $fa === 'broadcast' ? 'selected' : '' ?>>Broadcasts</option><option value="user" <?= $fa === 'user' ? 'selected' : '' ?>>Personal</option></select>
      <button class="btn btn-sm btn-line">Filter</button></form>
    <?php if (!$list): ?><div class="empty"><?= icon('fa-bell-slash', 'big') ?>Nothing sent yet.</div><?php else: foreach ($list as $n): ?>
      <div class="note"><div class="note-i"><?= icon('fa-bell') ?></div><div class="note-b"><b><?= e($n['title']) ?></b><div><?= e(mb_strimwidth((string)$n['message'], 0, 160, '…')) ?></div>
        <small class="muted"><?= dshort($n['created_at']) ?> · <?= $n['user_id'] ? e($n['uname'] ?? 'user') : ($n['community_id'] ? e(pl_community_names()[$n['community_id']] ?? 'community') : 'all communities') ?>
          · <?= e(PL_NOTIF_MODULES[$n['module'] ?? ''] ?? $n['type']) ?> · <?= e($n['delivery_status'] ?? 'sent') ?><?= $n['pushed'] ? ' · push ' . (int)$n['pushed'] : '' ?>
          <?= $n['user_id'] ? ($n['is_read'] ? ' · read' : ' · unread') : ' · read by ' . (int)$n['reads_n'] . ($n['community_id'] ? ' of ' . $memberCount : '') . ' members' ?></small></div></div>
    <?php endforeach; endif; ?></div>
</div>
<script>
(function () {
  var t = <?= json_encode($tplJs) ?>, s = document.getElementById('ntype');
  function fill() { var d = t[s.value] || {}; var a = document.getElementById('ntitle'), b = document.getElementById('nmsg'); if (d.t && !a.value) a.value = d.t; if (d.m && !b.value) b.value = d.m; }
  s.addEventListener('change', fill); fill();
})();
</script>
<?php endif;
render_footer();
