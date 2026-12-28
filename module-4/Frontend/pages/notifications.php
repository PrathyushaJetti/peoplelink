<?php
require __DIR__ . '/../components/init.php';
mat_need_login();
$pageTitle = 'Notifications'; $active = 'notifications'; $scripts = ['notifications.js'];
include __DIR__ . '/../components/header.php';
?>
<div class="mat-wrap">
  <div class="mat-head"><div><span class="mat-eyebrow">Alerts</span><h1>Notifications</h1><p>New profiles, interests, contact requests, approvals and membership updates.</p></div>
    <div class="mat-actions" style="margin:0"><button class="mat-btn ghost" id="readAll"><i class="fa-solid fa-check-double"></i> Mark all as read</button><a class="mat-btn ghost" href="privacy.php#email"><i class="fa-solid fa-sliders"></i> Settings</a></div></div>
  <div class="mat-rows" id="noteList"></div>
  <div class="mat-pager" id="pager"></div>
</div>
<?php include __DIR__ . '/../components/footer.php'; ?>
