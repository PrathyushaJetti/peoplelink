<?php
// Unsubscribe link in every matrimony email (no login needed; the signed link is the proof).
// GET shows a confirm button; POST turns the email kind (or all matrimony emails) off. Mail apps send a one-click POST.
require_once __DIR__ . '/includes/bridge.php';
pl_ensure_schema();

$pid = (int)($_GET['p'] ?? 0); $ev = (string)($_GET['e'] ?? ''); $t = (string)($_GET['t'] ?? '');
$valid = $pid > 0 && (isset(PL_MAT_EMAIL_EVENTS[$ev]) || $ev === 'all') && hash_equals(pl_mat_email_token($pid, $ev), $t);
$row = $valid ? (rows('SELECT id, full_name, details FROM matrimony_profiles WHERE id=?', [$pid])[0] ?? null) : null;
$done = false;
if ($row && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $scope = ($_POST['scope'] ?? '') === 'all' || $ev === 'all' ? 'all' : $ev;
    $prefs = pl_mat_email_prefs($row); $prefs[$scope] = false;
    $in = ['email_all' => $prefs['all']]; foreach (PL_MAT_EMAIL_EVENTS as $k => $_) $in['email_' . $k] = $prefs[$k];
    pl_mat_email_save_prefs($pid, $in);
    $done = $scope;
    if (($_POST['List-Unsubscribe'] ?? '') === 'One-Click') { http_response_code(200); exit('Unsubscribed'); }
}
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$label = $ev === 'all' ? 'all matrimony emails' : '“' . (PL_MAT_EMAIL_EVENTS[$ev][0] ?? '') . '” emails';
$settings = $h(pl_mat_url('privacy.php') . '#email');
?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Email settings - PeopleLink Communities</title>
<style>
body{margin:0;background:#eef3f8;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:#0f2742;display:flex;flex-direction:column;min-height:100vh;box-sizing:border-box}
.box{margin:32px auto;background:#fff;max-width:460px;width:calc(100% - 32px);border-radius:14px;overflow:hidden;box-shadow:0 4px 18px rgba(7,59,112,.1)}
.top{background:linear-gradient(135deg,#073b70,#1261a8);padding:18px 24px}.top img{height:44px;border-radius:8px;background:#fff;padding:3px;display:block}
.in{padding:24px}h1{font-size:20px;margin:0 0 10px;color:#073b70}p{line-height:1.6;color:#3a4d61;margin:0 0 14px}
button{border:0;border-radius:8px;padding:11px 20px;font-weight:700;font-size:15px;cursor:pointer;background:#e8572a;color:#fff;margin:0 8px 8px 0}
button.ghost{background:#eef3f8;color:#073b70}a{color:#1261a8}
</style></head><body>
<?php $plAppBar = true; include dirname(__DIR__) . '/first/_app_top.php'; ?>
<div class="box"><div class="top"><img src="<?= $h(pl_logo_url()) ?>" alt="PeopleLink Communities"></div><div class="in">
<?php if (!$row): ?>
  <h1>Link not valid</h1><p>This link is not valid or has expired. You can change your email settings after logging in.</p><p><a href="<?= $settings ?>">Open email settings</a></p>
<?php elseif ($done): ?>
  <h1>You are unsubscribed</h1><p><?= $h($row['full_name']) ?>, you will no longer receive <?= $done === 'all' ? 'any matrimony emails' : $h($label) ?>.</p>
  <p>Changed your mind? <a href="<?= $settings ?>">Turn emails back on in your settings</a>.</p>
<?php else: ?>
  <h1>Stop these emails?</h1><p><?= $h($row['full_name']) ?>, do you want to stop receiving <?= $h($label) ?> from PeopleLink Communities?</p>
  <form method="post"><button name="scope" value="event">Yes, unsubscribe</button><?php if ($ev !== 'all'): ?><button class="ghost" name="scope" value="all">Stop all matrimony emails</button><?php endif; ?></form>
  <p><a href="<?= $settings ?>">Choose exactly which emails I get</a></p>
<?php endif; ?>
</div></div>
<?php include dirname(__DIR__) . '/first/_app_download.php'; ?>
</body></html>
