<?php
// Issue 18: delivery log of the automatic matrimony emails, the admin on/off switches, preview and resend.
$GLOBALS['ROOT'] = '../';
require_once __DIR__ . '/../includes/auth.php'; require_once __DIR__ . '/../includes/layout.php';
[$user, $comm] = require_login(); $cid = (int)$comm['id'];
pl_ensure_schema();
$EV = PL_MAT_EMAIL_EVENTS;

// the email itself, shown inside the preview frame
if (isset($_GET['view'])) {
    $m = rows('SELECT body FROM mat_email_log WHERE id=? AND community_id=?', [(int)$_GET['view'], $cid])[0] ?? null;
    header('Content-Type: text/html; charset=UTF-8'); header("Content-Security-Policy: script-src 'none'");
    exit($m ? $m['body'] : 'Not found');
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
        pl_setting_set('mat_email_enabled', empty($_POST['enabled']) ? 0 : 1);
        pl_setting_set('mat_email_off', implode(',', array_keys(array_diff_key($EV, array_flip((array)($_POST['on'] ?? []))))));
        pl_audit('settings', 'mat_email', null, 'Matrimony email settings updated', $cid);
        flash('Email settings saved');
    } elseif ($act === 'resend') {
        $s = db()->prepare("UPDATE mat_email_log SET status='queued', error=NULL WHERE id=? AND community_id=? AND status='failed'"); $s->execute([(int)($_POST['id'] ?? 0), $cid]);
        if ($s->rowCount()) { $r = pl_mat_email_process(5); flash('Email sent again: ' . ($r['sent'] ? 'delivered to the mail server' : 'failed again, see the error'), $r['sent'] ? 'success' : 'error'); }
        else flash('Only a failed email can be sent again.', 'error');
    } elseif ($act === 'resend_failed') {
        $s = db()->prepare("UPDATE mat_email_log SET status='queued', error=NULL WHERE community_id=? AND status='failed' AND created_at >= NOW() - INTERVAL 7 DAY"); $s->execute([$cid]);
        $r = pl_mat_email_process(50); flash($s->rowCount() . ' failed email(s) retried: ' . $r['sent'] . ' sent, ' . $r['failed'] . ' failed');
    } elseif ($act === 'send_now') {
        $r = pl_mat_email_process(100); flash('Queue sent: ' . $r['sent'] . ' sent, ' . $r['failed'] . ' failed');
    }
    back(http_build_query(array_intersect_key($_POST, array_flip(['status', 'event', 'q', 'page']))));
}

$status = $_GET['status'] ?? ''; $event = $_GET['event'] ?? ''; $q = trim($_GET['q'] ?? ''); $page = max(1, (int)($_GET['page'] ?? 1)); $per = 50;
$where = 'l.community_id=?'; $p = [$cid];
if (in_array($status, ['queued', 'sent', 'failed'], true)) { $where .= $status === 'queued' ? " AND l.status IN ('queued','sending')" : ' AND l.status=?'; if ($status !== 'queued') $p[] = $status; }
if (isset($EV[$event])) { $where .= ' AND l.event=?'; $p[] = $event; }
if ($q !== '') { $where .= ' AND (l.to_email LIKE ? OR l.to_name LIKE ? OR l.subject LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
$total = (int)scalar("SELECT COUNT(*) FROM mat_email_log l WHERE $where", $p);
$list = rows("SELECT l.id, l.event, l.to_email, l.to_name, l.subject, l.status, l.attempts, l.error, l.created_at, l.sent_at, mp.profile_code
    FROM mat_email_log l LEFT JOIN matrimony_profiles mp ON mp.id=l.profile_id WHERE $where ORDER BY l.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $p);
$c = array_column(rows("SELECT CASE WHEN status='sending' THEN 'queued' ELSE status END s, COUNT(*) n FROM mat_email_log WHERE community_id=? GROUP BY s", [$cid]), 'n', 's');
$today = (int)scalar("SELECT COUNT(*) FROM mat_email_log WHERE community_id=? AND status='sent' AND sent_at >= CURDATE()", [$cid]);
$on = (bool)pl_setting('mat_email_enabled'); $off = array_filter(explode(',', (string)(pl_setting('mat_email_off') ?? '')));
$cronKey = substr(hash_hmac('sha256', 'cron', pl_mat_email_secret()), 0, 24);
$st = ['queued' => ['pending', 'queued'], 'sending' => ['pending', 'sending'], 'sent' => ['approved', 'sent'], 'failed' => ['rejected', 'failed']];
$qs = fn(array $x) => '?' . http_build_query(array_merge(['status' => $status, 'event' => $event, 'q' => $q], $x));
render_header('Email Logs', 'Matrimony/Email Logs', $user, $comm); ?>
<div class="stats anim">
  <div class="stat c-blue"><div class="ic"><?= icon('fa-envelope') ?></div><div class="n" data-count="<?= array_sum($c) ?>">0</div><div class="l">Total emails</div></div>
  <div class="stat c-purple"><div class="ic"><?= icon('fa-paper-plane') ?></div><div class="n" data-count="<?= (int)($c['sent'] ?? 0) ?>">0</div><div class="l">Sent (<?= $today ?> today)</div></div>
  <div class="stat c-orange"><div class="ic"><?= icon('fa-hourglass-half') ?></div><div class="n" data-count="<?= (int)($c['queued'] ?? 0) ?>">0</div><div class="l">Waiting to send</div></div>
  <div class="stat c-red"><div class="ic"><?= icon('fa-triangle-exclamation') ?></div><div class="n" data-count="<?= (int)($c['failed'] ?? 0) ?>">0</div><div class="l">Failed</div></div>
</div>
<div class="grid2 anim">
  <div class="card"><div class="card-h"><h3><?= icon('fa-toggle-on') ?> Automatic emails</h3><?= $on ? badge('approved', 'on') : badge('rejected', 'off') ?></div>
    <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="settings">
      <label class="chk"><input type="checkbox" name="enabled" value="1"<?= $on ? ' checked' : '' ?>> <b>Send automatic matrimony emails</b></label>
      <p class="muted" style="margin:6px 0 10px;font-size:13px">Members can also turn each kind off for themselves in their Privacy settings. Emails go only to approved, active profiles (registration and approval emails go to the member's own profile).</p>
      <?php foreach ($EV as $k => [$l, $help]): ?><label class="chk" style="display:flex;margin:6px 0"><input type="checkbox" name="on[]" value="<?= e($k) ?>"<?= in_array($k, $off, true) ? '' : ' checked' ?>>&nbsp;<span><?= e($l) ?><br><small class="muted"><?= e($help) ?></small></span></label><?php endforeach; ?>
      <button class="btn btn-primary mt"><?= icon('fa-floppy-disk') ?> Save</button></form></div>
  <div class="card"><div class="card-h"><h3><?= icon('fa-eye') ?> Email template</h3><a class="btn btn-sm btn-line" href="?sample=1" target="_blank" rel="noopener"><?= icon('fa-up-right-from-square') ?> Open</a></div>
    <iframe src="?sample=1" title="Sample email" style="width:100%;height:430px;border:1px solid #e3ebf3;border-radius:10px;background:#eef3f8" loading="lazy"></iframe>
    <div class="mt" style="display:flex;gap:8px;flex-wrap:wrap">
      <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="send_now"><button class="btn btn-sm btn-primary"><?= icon('fa-paper-plane') ?> Send waiting emails now</button></form>
      <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="resend_failed"><button class="btn btn-sm btn-line"><?= icon('fa-rotate-right') ?> Retry failed (last 7 days)</button></form>
    </div>
    <details class="mt"><summary class="muted">Cron job (optional backup sender)</summary><p class="muted" style="word-break:break-all">Every 5 minutes: <code>curl -s "<?= e(DASHBOARD_URL . 'cron-mat-email.php?key=' . $cronKey) ?>"</code></p></details>
  </div>
</div>
<div class="tabs anim"><?php foreach (['' => 'All', 'sent' => 'Sent', 'queued' => 'Waiting', 'failed' => 'Failed'] as $k => $l): ?><a class="<?= $status === (string)$k ? 'on' : '' ?>" href="<?= e($qs(['status' => $k, 'page' => 1])) ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="card anim">
  <form class="toolbar" method="get"><input type="hidden" name="status" value="<?= e($status) ?>">
    <select name="event"><option value="">All kinds</option><?php foreach ($EV as $k => [$l]): ?><option value="<?= e($k) ?>"<?= $event === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <input class="grow" name="q" value="<?= e($q) ?>" placeholder="Search email, name or subject"><button class="btn btn-primary"><?= icon('fa-magnifying-glass') ?> Search</button></form>
  <?php if (!$list): ?><div class="empty"><?= icon('fa-envelope-open','big') ?>No emails yet.</div><?php else: ?>
  <div class="tw"><table class="rt"><thead><tr><th>Date</th><th>To</th><th>Kind</th><th>Subject</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $r): [$bc, $bl] = $st[$r['status']] ?? ['pending', $r['status']]; ?><tr>
    <td data-label="Date"><?= e(date('d M Y, h:i A', strtotime($r['created_at']))) ?></td>
    <td data-label="To"><b><?= e($r['to_name']) ?></b><?= $r['profile_code'] ? ' <small class="muted">' . e($r['profile_code']) . '</small>' : '' ?><br><small><?= e($r['to_email']) ?></small></td>
    <td data-label="Kind"><?= e($EV[$r['event']][0] ?? $r['event']) ?></td>
    <td data-label="Subject"><?= e($r['subject']) ?></td>
    <td data-label="Status"><?= badge($bc, $bl) ?><?= $r['status'] === 'sent' && $r['sent_at'] ? '<br><small class="muted">' . e(date('d M, h:i A', strtotime($r['sent_at']))) . '</small>' : '' ?><?= $r['error'] ? '<br><small style="color:#c0392b" title="' . e($r['error']) . '">' . e(mb_strimwidth($r['error'], 0, 60, '…')) . '</small>' : '' ?></td>
    <td data-label=""><a class="btn btn-sm btn-line" href="?view=<?= (int)$r['id'] ?>" target="_blank" rel="noopener" title="See the email"><?= icon('fa-eye') ?> View</a>
      <?php if ($r['status'] === 'failed'): ?><form method="post" style="display:inline"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="resend"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><?php foreach (['status', 'event', 'q', 'page'] as $k): ?><input type="hidden" name="<?= $k ?>" value="<?= e($$k) ?>"><?php endforeach; ?><button class="btn btn-sm btn-primary"><?= icon('fa-rotate-right') ?> Resend</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php if ($total > $per): ?><div class="toolbar" style="justify-content:center"><?php if ($page > 1): ?><a class="btn btn-sm btn-line" href="<?= e($qs(['page' => $page - 1])) ?>">‹ Newer</a><?php endif; ?><span class="muted">Page <?= $page ?> of <?= (int)ceil($total / $per) ?></span><?php if ($page * $per < $total): ?><a class="btn btn-sm btn-line" href="<?= e($qs(['page' => $page + 1])) ?>">Older ›</a><?php endif; ?></div><?php endif; ?>
  <?php endif; ?></div>
<?php render_footer();
