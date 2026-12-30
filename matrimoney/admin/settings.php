<?php
// Settings stored in the settings table (keys / secrets stay in config.php).
require __DIR__ . '/_boot.php';
$S = array_filter($GLOBALS['PL_SETTINGS'], fn($d) => empty($d[3])); // the others have their own page (Contact Us)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $err = null;
    foreach ($S as $k => [$l, $def, $type]) {
        if ($type === 'image') {
            if (!empty($_POST[$k . '_remove'])) pl_setting_set($k, '');
            elseif (($_FILES[$k]['error'] ?? 4) !== UPLOAD_ERR_NO_FILE) {
                $up = pl_store_upload($_FILES[$k], 'branding');
                if (!empty($up['error'])) $err = $l . ': ' . $up['error']; else pl_setting_set($k, $up['url']);
            }
            continue;
        }
        if ($type === 'bool') $v = empty($_POST[$k]) ? 0 : 1;
        elseif ($type === 'int') $v = max(0, (int)($_POST[$k] ?? $def));
        elseif (str_starts_with($type, 'cats:')) $v = implode(',', array_map('intval', (array)($_POST[$k] ?? [])));
        elseif (str_starts_with($type, 'store:')) {
            $v = mb_substr(trim((string)($_POST[$k] ?? '')), 0, 500); $host = substr($type, 6);
            if ($v !== '' && (parse_url($v, PHP_URL_SCHEME) !== 'https' || parse_url($v, PHP_URL_HOST) !== $host || !filter_var($v, FILTER_VALIDATE_URL))) { $err = 'App link not saved. Paste the full link from the store, starting with https://' . $host . '/'; continue; }
        }
        else $v = mb_substr(trim((string)($_POST[$k] ?? '')), 0, 500);
        pl_setting_set($k, $v);
    }
    pl_audit('settings', null, null, 'Settings updated');
    $err ? flash($err, 'error') : flash('Settings saved');
    header('Location: ' . pl_ret('settings.php')); exit;
}

function pl_setting_control(string $k, array $def): string {
    [$l, $d, $type] = $def; $v = pl_setting($k);
    if ($type === 'bool') return '<label class="chk"><input type="checkbox" name="' . e($k) . '" value="1"' . ($v ? ' checked' : '') . '> ' . e($l) . '</label>';
    if ($type === 'image') return '<label>' . e($l) . '</label><div class="logo-set">' . ($v ? '<img src="' . e($v) . '" alt="">' : '<small>Using the default PeopleLink logo.</small>')
        . '<input type="file" name="' . e($k) . '" accept="image/png,image/jpeg,image/webp">'
        . ($v ? '<label class="chk"><input type="checkbox" name="' . e($k) . '_remove" value="1"> Go back to the default logo</label>' : '') . '</div>';
    if (str_starts_with($type, 'cats:')) {
        $on = array_filter(explode(',', (string)$v));
        $h = '<label>' . e($l) . '</label><div class="chips">';
        foreach (pl_categories(substr($type, 5), false) as $c) $h .= '<label class="chk"><input type="checkbox" name="' . e($k) . '[]" value="' . (int)$c['id'] . '"' . (in_array((string)$c['id'], $on, true) ? ' checked' : '') . '> ' . e($c['name']) . '</label>';
        return $h . '</div>';
    }
    if (str_starts_with($type, 'store:')) return '<label>' . e($l) . '</label><input type="url" name="' . e($k) . '" value="' . e($v) . '" placeholder="https://' . e(substr($type, 6)) . '/...">';
    return '<label>' . e($l) . '</label><input name="' . e($k) . '" value="' . e($v) . '"' . ($type === 'int' ? ' type="number" min="0"' : '') . '>';
}

render_header('Settings', 'auto', $user, $comm); ?>
<div class="grid2 anim">
  <div class="card"><div class="card-h"><h3>General settings</h3></div>
    <form method="post" enctype="multipart/form-data"><?= pl_csrf_field() ?><input type="hidden" name="ret" value="settings.php">
      <?php foreach ($S as $k => $def): ?><div class="mt"><?= pl_setting_control($k, $def) ?></div><?php endforeach; ?>
      <button class="btn btn-primary mt"><?= icon('fa-floppy-disk') ?> Save settings</button></form></div>
  <div class="card"><div class="card-h"><h3>Connections</h3><a class="btn btn-sm btn-line" href="integrations.php"><?= icon('fa-plug') ?> Payments &amp; SMS Setup</a></div><div class="kv one">
    <div><span>Razorpay keys</span><b><?= pl_rzp_ready() ? badge('approved', 'set') : badge('pending', 'not set') ?></b></div>
    <div><span>Razorpay webhook</span><b><?= pl_rzp_webhook_secret() !== '' ? badge('approved', 'set') : badge('pending', 'not set') ?><br><small><?= e(DASHBOARD_URL . 'razorpay-webhook.php') ?></small></b></div>
    <div><span>FCM push</span><b><?= FCM_SERVICE_ACCOUNT_FILE !== '' && is_file(FCM_SERVICE_ACCOUNT_FILE) ? badge('approved', 'ready') : badge('pending', 'not set') ?></b></div>
    <div><span>SMS provider</span><b><?= pl_sms_ready() ? badge('approved', 'set') : badge('pending', 'not set') ?></b></div>
    <div><span>Upload folder</span><b><?= is_writable(dirname(PL_FILES_DIR)) ? badge('approved', 'writable') : badge('rejected', 'not writable') ?></b></div>
  </div></div>
</div>
<style>.logo-set{display:grid;gap:8px;justify-items:start}.logo-set img{max-height:64px;max-width:220px;border:1px solid #e4e8ee;border-radius:8px;padding:6px;background:#fff}</style>
<?php render_footer();
