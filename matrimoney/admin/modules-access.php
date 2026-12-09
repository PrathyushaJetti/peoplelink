<?php
// Switch modules on or off for the whole platform, or for single communities that do not use them.
require __DIR__ . '/_boot.php';
$comms = rows('SELECT id, name, is_active, modules_disabled FROM communities ORDER BY sort_order, name');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $mods = array_keys(PL_SITE_MODULES);
    $global = array_values(array_diff($mods, (array)($_POST['global'] ?? [])));
    pl_setting_set('modules_disabled', implode(',', $global));
    foreach ($comms as $c) {
        $off = implode(',', array_diff($mods, (array)($_POST['c'][$c['id']] ?? []))) ?: null;
        if ($off !== ($c['modules_disabled'] ?: null)) db()->prepare('UPDATE communities SET modules_disabled=? WHERE id=?')->execute([$off, $c['id']]);
    }
    pl_audit('modules:access', null, null, 'Switched off everywhere: ' . (implode(', ', $global) ?: 'none'));
    flash('Module access saved');
    header('Location: modules-access.php'); exit;
}

$gOff = array_filter(explode(',', (string)pl_setting('modules_disabled')));
render_header('Module Access', 'auto', $user, $comm); ?>
<div class="card anim"><div class="card-h"><div><h3>Module access</h3><small class="muted">Ticked = available. A module switched off for the whole platform is off for every community. Admins still see everything.</small></div></div>
<form method="post"><?= pl_csrf_field() ?>
  <div class="tw"><table class="rt"><thead><tr><th>Community</th><?php foreach (PL_SITE_MODULES as $k => $l): ?><th><?= e($l) ?></th><?php endforeach; ?></tr></thead><tbody>
    <tr style="background:#f4f8fc"><td data-label="Community"><b>Whole platform</b></td>
      <?php foreach (PL_SITE_MODULES as $k => $l): ?><td data-label="<?= e($l) ?>"><input type="checkbox" name="global[]" value="<?= $k ?>" <?= in_array($k, $gOff, true) ? '' : 'checked' ?> aria-label="<?= e($l) ?> on the whole platform"></td><?php endforeach; ?></tr>
    <?php foreach ($comms as $c): $off = array_filter(explode(',', (string)$c['modules_disabled'])); ?><tr>
      <td data-label="Community"><?= e($c['name']) ?><?= $c['is_active'] ? '' : ' <small class="muted">(inactive)</small>' ?></td>
      <?php foreach (PL_SITE_MODULES as $k => $l): ?><td data-label="<?= e($l) ?>"><input type="checkbox" name="c[<?= (int)$c['id'] ?>][]" value="<?= $k ?>" <?= in_array($k, $off, true) ? '' : 'checked' ?> aria-label="<?= e($l . ' in ' . $c['name']) ?>"></td><?php endforeach; ?></tr>
    <?php endforeach; ?></tbody></table></div>
  <button class="btn btn-primary mt"><?= icon('fa-floppy-disk') ?> Save module access</button></form></div>
<?php render_footer();
