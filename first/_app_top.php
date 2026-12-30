<?php
// App buttons at the top of the page: in the blue bar of every site header, or on their own bar ($plAppBar = true).
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
require_once __DIR__ . '/_app_store.php';
?>
<?= pl_app_css() ?>
<div class="pl-app-top<?= !empty($plAppBar) ? ' pl-app-bar' : '' ?>" role="group" aria-label="Download the PeopleLink Communities app">
    <span class="pl-app-top-text"><?= array_filter(pl_app_links()) ? 'Download the app' : 'App coming soon' ?></span>
    <?= pl_app_button('android') ?>
    <?= pl_app_button('ios') ?>
</div>
