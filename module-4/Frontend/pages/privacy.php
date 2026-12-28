<?php
require __DIR__ . '/../components/init.php';
mat_need_profile();
$pv = pl_mat_privacy($me);
$chk = fn($k) => !empty($pv[$k]) ? ' checked' : '';
$sp = pl_mat_site_prefs($me); $ep = pl_mat_email_prefs($me);
$to = pl_mat_email_profile((int)$me['id']); $mailTo = $to['mail_to'] ?? '';
$mailOn = ((json_decode((string)($to['user_prefs'] ?? ''), true) ?: [])['email_enabled'] ?? true) !== false;
$pageTitle = 'Privacy & notifications'; $active = 'me'; $scripts = ['privacy.js'];
include __DIR__ . '/../components/header.php';
?>
<div class="mat-wrap">
  <div class="mat-head"><div><span class="mat-eyebrow">Privacy</span><h1>Privacy &amp; notifications</h1><p>Control who sees your profile, photos and contact details, and what we tell you about.</p></div></div>
  <div class="mat-grid2 r">
    <form class="mat-panel" id="privForm" novalidate>
      <h2><i class="fa-solid fa-eye"></i> Visibility</h2>
      <div class="mat-form">
        <div class="mat-f"><label for="pv">Profile visibility</label><select id="pv" name="profile_visibility">
          <option value="visible"<?= $pv['profileVisibility'] === 'visible' ? ' selected' : '' ?>>Visible to my community</option>
          <option value="hidden"<?= $pv['profileVisibility'] !== 'visible' ? ' selected' : '' ?>>Hidden from search</option></select></div>
        <div class="mat-f"><label for="pp">Who can see my photos</label><select id="pp" name="photo_privacy">
          <?php foreach (['eligible' => 'All members who can see my profile', 'interest' => 'Only members with an interest between us', 'contact' => 'Only after interest is accepted', 'private' => 'Nobody (photos hidden)'] as $k => $l): ?>
          <option value="<?= $k ?>"<?= $pv['photoPrivacy'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
      </div>
      <h2 style="margin-top:18px"><i class="fa-solid fa-handshake"></i> Connections</h2>
      <label class="mat-check"><input type="checkbox" name="receive_interests" value="1"<?= $chk('receiveInterests') ?>><span><b>Receive new interests</b><small>Turn off to stop new interests for now.</small></span></label>
      <label class="mat-check"><input type="checkbox" name="allow_contact_requests" value="1"<?= $chk('allowContactRequests') ?>><span><b>Allow contact requests</b><small>Members with a package can ask for your contact details.</small></span></label>
      <label class="mat-check"><input type="checkbox" name="profile_recommendations" value="1"<?= $chk('profileRecommendations') ?>><span><b>Show me in recommendations</b></span></label>
      <h2 style="margin-top:18px" id="email"><i class="fa-solid fa-bell"></i> Notifications</h2>
      <p class="mat-hint">Choose what we tell you about, on the website and by email.<?php if ($mailTo === ''): ?> <b>To get emails, add your email address in <a href="my-profile.php">My profile</a>.</b><?php else: ?> Emails go to <?= e($mailTo) ?>.<?php endif; ?></p>
      <?php if (!$mailOn): ?><p class="mat-hint"><b>All PeopleLink emails are turned off in your <a href="/peoplelink/first/profile/account-settings.php#notifications">account settings</a>.</b></p><?php endif; ?>
      <input type="hidden" name="email_form" value="1"><input type="hidden" name="site_form" value="1">
      <table class="mat-alerts">
        <thead><tr><th scope="col">Tell me about</th><th scope="col">Website</th><th scope="col">Email</th></tr></thead>
        <tbody>
          <tr class="all"><th scope="row"><b>All matrimony notifications</b><small>The main ON / OFF switch</small></th>
            <td><label class="mat-switch"><input type="checkbox" name="site_all" value="1" data-col="site" aria-label="All website notifications"<?= $sp['all'] ? ' checked' : '' ?>><i></i></label></td>
            <td><label class="mat-switch"><input type="checkbox" name="email_all" value="1" data-col="email" aria-label="All emails"<?= $ep['all'] ? ' checked' : '' ?>><i></i></label></td></tr>
          <?php foreach (PL_MAT_EMAIL_EVENTS as $k => [$l, $help]): ?>
          <tr><th scope="row"><b><?= e($l) ?></b><small><?= e($help) ?></small></th>
            <?php foreach (['site' => $sp, 'email' => $ep] as $ch => $on): ?>
            <td><label class="mat-switch <?= $ch ?>"><input type="checkbox" name="<?= $ch ?>_<?= $k ?>" value="1" aria-label="<?= e($l) ?>: <?= $ch === 'site' ? 'website' : 'email' ?>"<?= $on[$k] ? ' checked' : '' ?>><i></i></label></td><?php endforeach; ?></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div class="mat-actions"><button class="mat-btn" type="submit" data-busy="Saving"><i class="fa-solid fa-floppy-disk"></i> Save settings</button></div>
    </form>
    <aside class="mat-panel"><h2><i class="fa-solid fa-ban"></i> Blocked profiles</h2><div id="blocked">Loading…</div></aside>
  </div>
</div>
<?php include __DIR__ . '/../components/footer.php'; ?>
