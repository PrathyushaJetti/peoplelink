<?php
// What Near Me is for and what the Directory is for; shown on both pages. Set $plHere to 'near' or 'directory' first.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
$plHere = $plHere ?? 'near';
$plTwo = [
    'near' => ['Near Me', 'fa-location-dot', 'What is close to me right now?', 'Uses your current location and lists the nearest first: shops, hospitals, restaurants, professionals and services.', '/peoplelink/first/near-me/near-me.php', 'Open Near Me'],
    'directory' => ['Directory', 'fa-address-book', 'Who can I find, in any city?', 'Search by name, profession and place: doctors, lawyers, engineers, consultants, and shops, hospitals, schools, companies.', '/peoplelink/first/professional-and-business-directory.php', 'Open the Directory'],
];
?>
<section class="pl-two" aria-label="Near Me and Directory">
    <?php foreach ($plTwo as $k => [$name, $icon, $ask, $text, $url, $go]): ?>
    <div class="pl-two-card<?= $k === $plHere ? ' is-here' : '' ?>">
        <i class="fa-solid <?= $icon ?>" aria-hidden="true"></i>
        <div>
            <strong><?= $name ?>: <?= $ask ?></strong>
            <p><?= $text ?></p>
            <?php if ($k === $plHere): ?><span class="pl-two-here">You are on this page</span><?php else: ?><a href="<?= $url ?>"><?= $go ?></a><?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
    <p class="pl-two-note"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Add your profession or business once. It shows in both places. <a href="/peoplelink/first/bussiness/submit-professional-business-listing.php">Add a listing</a></p>
</section>
<style>
.pl-two { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin: 0 0 26px; font-family: Inter, sans-serif; }
.pl-two-card { display: flex; gap: 16px; padding: 18px 20px; background: #fff; border: 1px solid #dfe9f2; border-radius: 14px; }
.pl-two-card.is-here { background: #eef6fc; border-color: #1689CF; }
.pl-two-card > i { flex: none; width: 46px; height: 46px; display: flex; align-items: center; justify-content: center; border-radius: 12px; background: #e8f3fb; color: #07579D; font-size: 19px; }
.pl-two-card.is-here > i { background: #07579D; color: #fff; }
.pl-two-card strong { display: block; font: 800 17px/1.35 Manrope, sans-serif; color: #092B4C; }
.pl-two-card p { margin: 5px 0 8px; font-size: 14.5px; line-height: 1.5; color: #48607a; }
.pl-two-card a, .pl-two-note a { color: #07579D; font-weight: 700; text-decoration: underline; text-underline-offset: 3px; }
.pl-two-card a { font-size: 14.5px; }
.pl-two-here { font-size: 13.5px; font-weight: 700; color: #1261a8; }
.pl-two-note { grid-column: 1 / -1; margin: 0; font-size: 14px; color: #48607a; }
.pl-two-note i { color: #1689CF; margin-right: 4px; }
@media (max-width: 760px) { .pl-two { grid-template-columns: 1fr; gap: 10px; } .pl-two-card { padding: 15px; gap: 13px; } }
</style>
