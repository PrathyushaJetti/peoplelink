<?php if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; } // include only
// Profile photo with upload, change and remove. Saved at once and shown on every page.
$phHas = (bool)$acUser['photo'];
?>
<div class="pp" id="myPhoto" data-csrf="<?= ac_e(csrf_token()) ?>" data-max="<?= (int)pl_setting('max_upload_mb') ?>">
    <div class="pp-face">
        <?= pl_avatar($acUser['photo'], $acUser['name'], 'pl-ava-me pl-ava-big') ?>
        <button type="button" class="pp-cam" data-pp="pick" aria-label="<?= $phHas ? 'Change' : 'Upload' ?> profile photo" title="<?= $phHas ? 'Change' : 'Upload' ?> photo"><i class="fa-solid fa-camera" aria-hidden="true"></i></button>
    </div>
    <div class="pp-links">
        <button type="button" data-pp="pick" class="pp-pick"><?= $phHas ? 'Change photo' : 'Upload photo' ?></button>
        <button type="button" data-pp="remove" class="pp-remove"<?= $phHas ? '' : ' hidden' ?>>Remove</button>
    </div>
    <input type="file" accept="image/jpeg,image/png,image/webp" hidden>
    <p class="pp-msg" role="status" aria-live="polite" hidden></p>
</div>
<?php if (empty($GLOBALS['PL_PP_JS'])): $GLOBALS['PL_PP_JS'] = true; ?><script src="/peoplelink/first/js/profile-photo.js?v=<?= @filemtime(dirname(__DIR__) . '/js/profile-photo.js') ?>" defer></script><?php endif; ?>
