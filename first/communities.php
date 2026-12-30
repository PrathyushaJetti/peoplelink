<?php
// All communities: every active community with its photo, name and link ("View All Communities").
require_once dirname(__DIR__) . '/matrimoney/includes/bridge.php';
pl_ensure_schema();
require_once __DIR__ . '/_member_comm.php';
$own = pl_member_comm(); // members can open only their own community
$all = rows('SELECT * FROM communities WHERE is_active=1 ORDER BY sort_order, name');
if ($own) usort($all, fn($a, $b) => ($b['id'] == $own['id']) <=> ($a['id'] == $own['id']));
$pageTitle = 'All Communities | PeopleLink';
include 'header.php';
?>
<style>
.ac { background: #f5f8fc; padding: 34px 0 60px; font-family: "Inter", "Segoe UI", Arial, sans-serif; color: #10233f; }
.ac-wrap { width: min(1360px, calc(100% - 48px)); margin: 0 auto; }
.ac-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 18px 32px; flex-wrap: wrap; margin-bottom: 24px; }
.ac-head h1 { font: 800 clamp(26px, 3vw, 38px)/1.15 "Manrope", "Inter", sans-serif; letter-spacing: -.02em; color: #092b4c; margin: 0 0 6px; }
.ac-head p { margin: 0; font-size: 16px; line-height: 1.55; color: #52647a; }
.ac-search { position: relative; flex: 0 1 340px; }
.ac-search i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #1261a8; }
.ac-search input { width: 100%; height: 48px; padding: 0 16px 0 44px; border: 1px solid #cbd9e8; border-radius: 12px; background: #fff; font: 500 15px "Inter", sans-serif; color: #10233f; }
.ac-search input:focus { outline: 3px solid rgba(22, 137, 207, .3); border-color: #1689cf; }
.ac-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 20px; list-style: none; margin: 0; padding: 0; }
.ac-card { --ac: #1261a8; display: flex; flex-direction: column; height: 100%; background: #fff; border: 1px solid #dfe8f1; border-radius: 14px; overflow: hidden; text-decoration: none !important; color: inherit !important; }
a.ac-card { transition: border-color .2s, box-shadow .2s; }
a.ac-card:hover { border-color: var(--ac); box-shadow: 0 12px 28px rgba(9, 43, 76, .13); }
a.ac-card:focus-visible { outline: 3px solid #f58a16; outline-offset: 2px; }
.ac-photo { display: block; aspect-ratio: 3 / 2; background: var(--ac); overflow: hidden; }
.ac-photo img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .35s ease; }
a.ac-card:hover .ac-photo img { transform: scale(1.04); }
.ac-photo .pl-cv { min-height: 0 !important; border-radius: 0; }
.ac-photo .pl-cv-name { display: none; }
.ac-body { display: flex; flex-direction: column; gap: 4px; flex: 1; padding: 13px 15px 14px; border-top: 3px solid var(--ac); }
.ac-name { font: 800 17px/1.25 "Manrope", "Inter", sans-serif; color: #092b4c; overflow-wrap: anywhere; }
.ac-go { margin-top: auto; font-size: 14px; font-weight: 600; color: #1261a8; }
.ac-card:hover .ac-go { text-decoration: underline; }
.ac-mine { border-color: #1e9e57; box-shadow: 0 0 0 1px #1e9e57; }
.ac-mine .ac-go { color: #1b8a4c; }
.ac-none { display: none; padding: 40px 0; text-align: center; font-size: 16px; color: #52647a; }
.ac-credits { margin-top: 30px; font-size: 13px; line-height: 1.7; color: #52647a; }
.ac-credits summary { cursor: pointer; font-weight: 600; width: max-content; }
.ac-credits a { color: #475569; }
@media (max-width: 1099px) { .ac-grid { grid-template-columns: repeat(3, 1fr); gap: 16px; } }
@media (max-width: 640px) {
    .ac { padding: 22px 0 40px; } .ac-wrap { width: calc(100% - 28px); }
    .ac-search { flex: 1 1 100%; } .ac-head { margin-bottom: 18px; } .ac-head p { font-size: 15px; }
    .ac-grid { grid-template-columns: 1fr 1fr; gap: 12px; } .ac-body { padding: 10px 12px 12px; } .ac-name { font-size: 15px; } .ac-go { font-size: 13px; }
    /* an odd number of cards: the last one fills the row */
    .ac-grid:not(.is-filtered) > li:last-child:nth-child(odd) { grid-column: 1 / -1; } .ac-grid:not(.is-filtered) > li:last-child:nth-child(odd) .ac-photo { aspect-ratio: 3 / 1; }
}
</style>
<main class="ac">
    <div class="ac-wrap">
        <div class="ac-head">
            <div>
                <h1>All communities</h1>
                <p><?php if ($own): ?><?= count($all) ?> communities are on PeopleLink. As a member, you can open your own community, <?= e($own['name']) ?>.
                <?php else: ?><?= count($all) ?> communities are on PeopleLink. Open one to see its history, culture and services.<?php endif; ?></p>
            </div>
            <label class="ac-search"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input type="search" id="acSearch" placeholder="Search by community name" aria-label="Search by community name" autocomplete="off"></label>
        </div>
        <ul class="ac-grid" id="acGrid">
            <?php foreach ($all as $i => $c):
                $mine = $own && $own['id'] == $c['id']; $open = !$own || $mine; $photo = pl_comm_card_photo($c);
                $tag = $open ? 'a' : 'div'; ?>
            <li data-name="<?= e(mb_strtolower($c['name'])) ?>">
                <<?= $tag ?> class="ac-card<?= $mine ? ' ac-mine' : '' ?>" style="--ac: <?= e(pl_comm_icon_data($c)[1]) ?>"<?= $open ? ' href="' . ($mine ? 'community-home.php' : 'community-page.php') . '?c=' . urlencode($c['slug']) . '"' : '' ?>>
                    <span class="ac-photo"><?php if ($photo !== ''): ?><img src="<?= e($photo) ?>" alt="" width="480" height="320" decoding="async"<?= $i > 9 ? ' loading="lazy"' : '' ?>><?php else: echo pl_comm_visual($c, null, '', 'sm'); endif; ?></span>
                    <span class="ac-body"><span class="ac-name"><?= e($c['name']) ?></span><?php if ($open): ?><span class="ac-go"><?= $mine ? 'Open my community' : 'View community' ?></span><?php endif; ?></span>
                </<?= $tag ?>>
            </li>
            <?php endforeach; ?>
        </ul>
        <p class="ac-none" id="acNone" role="status">No community has that name. Check the spelling, or clear the search to see all of them.</p>
        <?php $credits = [];
        foreach ($all as $c) foreach (pl_comm_photo_credits($c, ['banner']) as $p)
            $credits[] = e($c['name']) . ': <a href="' . e($p['source']) . '" target="_blank" rel="noopener">' . e($p['author']) . '</a>, ' . ($p['license_url'] !== '' ? '<a href="' . e($p['license_url']) . '" target="_blank" rel="noopener">' . e($p['license']) . '</a>' : e($p['license']));
        if ($credits): ?>
        <details class="ac-credits"><summary>Photo credits</summary>Photos from Wikimedia Commons, cropped and resized for this page. <?= implode('; ', $credits) ?>.</details>
        <?php endif; ?>
    </div>
</main>
<script>
(function () {
    var box = document.getElementById('acSearch'), grid = document.getElementById('acGrid'), none = document.getElementById('acNone');
    function filter() {
        var q = box.value.trim().toLowerCase(), n = 0;
        [].forEach.call(grid.children, function (li) { var show = li.dataset.name.indexOf(q) !== -1; li.hidden = !show; if (show) n++; });
        grid.classList.toggle('is-filtered', q !== '');
        none.style.display = n ? 'none' : 'block';
    }
    box.addEventListener('input', filter); if (box.value) filter();
})();
</script>
<?php include 'footer.php';
