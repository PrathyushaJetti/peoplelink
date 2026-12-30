<?php
// "Download the app" band at the bottom of every page, just above the footer.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
require_once __DIR__ . '/_app_store.php';
?>
<?= pl_app_css() ?>
<section class="pl-app-band" aria-labelledby="plAppTitle">
    <div class="pl-app-band-in">
        <div class="pl-app-band-text">
            <h2 id="plAppTitle">Your community on your phone</h2>
            <p>Matrimony, jobs, family tree, events and community help, together in the PeopleLink Communities app for Android and iPhone.</p>
            <div class="pl-app-stores"><?= pl_app_button('android', true) ?><?= pl_app_button('ios', true) ?></div>
        </div>
        <div class="pl-app-pic"><img src="/peoplelink/first/images/app-phones.webp" alt="" width="1120" height="920" loading="lazy" decoding="async"></div>
    </div>
</section>
