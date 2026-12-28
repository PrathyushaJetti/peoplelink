<?php
// Directory Home (live: approved professionals and businesses of the member's community, in any city)
require_once __DIR__ . '/_web.php';
$dhAll = array_map('web_dir_card', web_ent_list('directory', ['sort' => 'recent'], 24)['items'] ?? []);
$dhPros = array_slice(array_values(array_filter($dhAll, fn($d) => !$d['is_business'])), 0, 3);
$dhBiz = array_slice(array_values(array_filter($dhAll, fn($d) => $d['is_business'])), 0, 3);
// Categories from the admin (Professionals / Businesses / both) and live counts of the member's community
$dhE = pl_entity('directory'); $dhA = []; $dhW = pl_ent_where($dhE, (int)$webCid, $dhA);
$dhCount = []; $dhTotals = ['Professional' => 0, 'Business' => 0];
foreach (rows("SELECT t.category_id, t.profile_type, COUNT(*) n FROM directory_profiles t WHERE $dhW GROUP BY t.category_id, t.profile_type", $dhA) as $r) {
    $dhCount[(int)$r['category_id']][$r['profile_type']] = (int)$r['n'];
    $dhTotals[$r['profile_type']] = ($dhTotals[$r['profile_type']] ?? 0) + (int)$r['n'];
}
$dhCats = array_values(array_filter(pl_categories('directory'), fn($c) => !$c['parent_id']));
$dhProCats = array_values(array_filter($dhCats, fn($c) => ($c['for_type'] ?? '') !== 'business'));
$dhBizCats = array_values(array_filter($dhCats, fn($c) => ($c['for_type'] ?? '') !== 'professional'));
$dhResults = 'bussiness/professional-and-business-directory-search-results.php';
$dhAdd = 'bussiness/submit-professional-business-listing.php?type=';
$dhUrl = fn(array $q) => $dhResults . '?' . http_build_query($q);
$dhTypes = [
    'Professional' => ['Find a professional', 'fa-user-tie', 'Doctors, lawyers, engineers, consultants', $dhTotals['Professional'] === 1 ? 'professional' : 'professionals', $dhProCats, $dhPros],
    'Business' => ['Find a business', 'fa-shop', 'Shops, hospitals, schools, companies', $dhTotals['Business'] === 1 ? 'business' : 'businesses', $dhBizCats, $dhBiz],
];
include 'header.php'; ?>

<main class="dh">
    <section class="dh-hero">
        <div class="dh-wrap">
            <h1>Professional &amp; Business Directory</h1>
            <p>Find people and businesses from <?= h($webComm['name'] ?? 'your community') ?> by profession, name or place. You can search any city, not only your own.</p>
            <div class="dh-pick">
                <?php foreach ($dhTypes as $k => [$name, $icon, $eg, $noun]): ?>
                <a href="<?= h($dhUrl(['profile_type' => $k])) ?>">
                    <i class="fa-solid <?= $icon ?>" aria-hidden="true"></i>
                    <span><strong><?= $name ?></strong><small><?= $eg ?></small></span>
                    <em><?= number_format($dhTotals[$k]) ?> <?= $noun ?></em>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <div class="dh-wrap dh-body">
        <?php $plHere = 'directory'; include __DIR__ . '/_near_or_directory.php'; ?>

        <form class="dh-search" id="directory-search" action="<?= h($dhResults) ?>" method="get">
            <h2>Search the directory</h2>
            <div class="dh-seg" role="radiogroup" aria-label="Who are you looking for?">
                <?php foreach (['' => 'Everyone', 'Professional' => 'Professionals', 'Business' => 'Businesses'] as $v => $l): ?>
                <label><input type="radio" name="profile_type" value="<?= $v ?>"<?= $v === '' ? ' checked' : '' ?>><span><?= $l ?></span></label>
                <?php endforeach; ?>
            </div>
            <div class="dh-fields">
                <label class="dh-wide">Name, profession or service<input type="search" name="keyword" placeholder="e.g. Dentist, Tax filing, Lakshmi Stores" maxlength="80"></label>
                <label><span id="dhCatLabel">Category</span><select name="category" id="dhCategory"><option value="">Any category</option>
                    <?php foreach ($dhCats as $c): ?><option value="<?= (int)$c['id'] ?>" data-for="<?= h($c['for_type'] ?? '') ?>"><?= h($c['name']) ?></option><?php endforeach; ?></select></label>
                <label>State<input type="text" name="state" data-master="state" placeholder="Any state" autocomplete="off"></label>
                <label>City<input type="text" name="city" data-master="city" placeholder="Any city" autocomplete="off"></label>
                <button type="submit"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Search</button>
            </div>
            <a class="dh-more" href="<?= h($dhResults) ?>">More filters: district, qualification, experience, verified</a>
        </form>

        <?php foreach ($dhTypes as $k => [$name, $icon, $eg, $noun, $cats, $list]): $biz = $k === 'Business'; ?>
        <section class="dh-sec" id="<?= $biz ? 'businesses' : 'professionals' ?>">
            <div class="dh-head"><h2><?= $biz ? 'Businesses by category' : 'Professionals by category' ?></h2><a href="<?= h($dhUrl(['profile_type' => $k])) ?>">See all <?= $biz ? 'businesses' : 'professionals' ?></a></div>
            <div class="dh-cats">
                <?php foreach ($cats as $c): $n = $dhCount[(int)$c['id']][$k] ?? 0; ?>
                <a href="<?= h($dhUrl(['category' => $c['id'], 'profile_type' => $k])) ?>"><i class="<?= h(web_dir_cat_icon($c)) ?>" aria-hidden="true"></i><span><?= h($c['name']) ?></span><?php if ($n): ?><b><?= $n ?></b><?php endif; ?></a>
                <?php endforeach; ?>
                <?php if (!$cats): ?><p>Categories will appear here once the admin adds them.</p><?php endif; ?>
            </div>
            <?php if ($list): ?>
            <h3 class="dh-new">Recently added</h3>
            <div class="dh-list">
                <?php foreach ($list as $d): ?>
                <a class="dh-card" href="<?= h($d['url']) ?>">
                    <span class="dh-pic"><?php if ($d['image']): ?><img src="<?= h($d['image']) ?>" alt=""><?php else: ?><i class="fa-solid <?= $icon ?>" aria-hidden="true"></i><?php endif; ?></span>
                    <span class="dh-info"><strong><?= h($d['title']) ?><?php if (!empty($d['is_verified'])): ?> <i class="fa-solid fa-circle-check" title="Verified by the admin"></i><?php endif; ?></strong>
                        <small><?= h($d['category_text'] ?: $d['category_name']) ?><?= !$biz && !empty($d['experience_years']) ? ', ' . (int)$d['experience_years'] . ' years of experience' : '' ?></small>
                        <small><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= h($d['location_text']) ?></small></span>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>
        <?php endforeach; ?>

        <section class="dh-add">
            <div>
                <h2>Are you a professional or a business owner?</h2>
                <p>Add your listing so members can find you here and in Near Me. The admin checks every new listing, and you choose whether your phone number is shown.</p>
            </div>
            <div class="dh-add-go">
                <a href="<?= h($dhAdd . 'Professional') ?>"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Add my professional profile</a>
                <a href="<?= h($dhAdd . 'Business') ?>"><i class="fa-solid fa-shop" aria-hidden="true"></i> Add my business</a>
            </div>
        </section>
    </div>
</main>

<style>
.dh { background: #f4f8fc; font-family: Inter, sans-serif; color: #092B4C; }
.dh-wrap { max-width: 1240px; margin: 0 auto; padding: 0 20px; }
.dh h1, .dh h2, .dh h3 { font-family: Manrope, sans-serif; font-weight: 800; color: #092B4C; }
.dh-hero { padding: 40px 0 78px; background: linear-gradient(120deg, #092B4C, #07579D 60%, #1689CF); }
.dh-hero h1 { margin: 0 0 10px; font-size: clamp(27px, 3.4vw, 40px); line-height: 1.2; color: #fff; }
.dh-hero p { max-width: 720px; margin: 0; font-size: 16.5px; line-height: 1.6; color: #e3f0fa; }
.dh-pick { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin: 26px 0 -120px; }
.dh-pick a { display: flex; align-items: center; gap: 16px; padding: 22px; background: #fff; border: 1px solid #dfe9f2; border-radius: 16px; color: #092B4C; text-decoration: none; box-shadow: 0 10px 26px rgba(9,43,76,.12); }
.dh-pick a:hover { border-color: #1689CF; }
.dh-pick i { flex: none; width: 56px; height: 56px; display: flex; align-items: center; justify-content: center; border-radius: 14px; background: #07579D; color: #fff; font-size: 22px; }
.dh-pick span { flex: 1; min-width: 0; }
.dh-pick strong { display: block; font: 800 20px/1.3 Manrope, sans-serif; }
.dh-pick small { display: block; margin-top: 3px; font-size: 14.5px; line-height: 1.45; color: #48607a; }
.dh-pick em { flex: none; font: 700 14px Inter, sans-serif; color: #07579D; }
.dh-body { padding-top: 66px; padding-bottom: 48px; }
.dh a:focus-visible, .dh button:focus-visible, .dh input:focus-visible, .dh select:focus-visible { outline: 3px solid #1689CF; outline-offset: 2px; }
.dh-search { margin-bottom: 32px; padding: 24px; background: #fff; border: 1px solid #dfe9f2; border-radius: 16px; }
.dh-search h2, .dh-head h2 { margin: 0; font-size: 23px; line-height: 1.3; }
.dh-seg { display: inline-flex; margin: 14px 0 18px; padding: 4px; background: #e8f1f8; border-radius: 12px; }
.dh-seg input { position: absolute; opacity: 0; }
.dh-seg span { display: block; padding: 9px 18px; border-radius: 9px; font-size: 14.5px; font-weight: 700; color: #48607a; cursor: pointer; }
.dh-seg input:checked + span { background: #07579D; color: #fff; }
.dh-seg input:focus-visible + span { outline: 3px solid #1689CF; outline-offset: 2px; }
.dh-fields { display: grid; grid-template-columns: 1.6fr 1.1fr 1fr 1fr auto; gap: 14px; align-items: end; }
.dh-fields label { position: relative; display: block; min-width: 0; font-size: 14px; font-weight: 700; color: #274760; }
.dh-fields input, .dh-fields select { display: block; width: 100%; height: 48px; margin-top: 6px; padding: 0 14px; border: 1px solid #c9d8e5; border-radius: 10px; background: #fff; font: 500 15px Inter, sans-serif; color: #092B4C; }
.dh-fields button { height: 48px; padding: 0 24px; border: 0; border-radius: 10px; background: #07579D; color: #fff; font: 800 15px Inter, sans-serif; cursor: pointer; white-space: nowrap; }
.dh-fields button:hover { background: #092B4C; }
.dh-more { display: inline-block; margin-top: 14px; font-size: 14.5px; font-weight: 600; color: #07579D; text-underline-offset: 3px; }
.dh-sec { margin-bottom: 32px; }
.dh-head { display: flex; align-items: baseline; justify-content: space-between; gap: 14px; margin-bottom: 14px; }
.dh-head a { font-size: 14.5px; font-weight: 700; color: #07579D; text-underline-offset: 3px; white-space: nowrap; }
.dh-cats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
.dh-cats a { display: flex; align-items: center; gap: 12px; min-width: 0; padding: 13px 15px; background: #fff; border: 1px solid #dfe9f2; border-radius: 12px; color: #092B4C; font-size: 15px; font-weight: 700; line-height: 1.35; text-decoration: none; }
.dh-cats a:hover { border-color: #1689CF; background: #f7fbfe; }
.dh-cats i { flex: none; width: 38px; height: 38px; display: flex; align-items: center; justify-content: center; border-radius: 10px; background: #e8f3fb; color: #07579D; font-size: 17px; }
#businesses .dh-cats i { background: #e7f6ee; color: #14704f; }
.dh-cats span { flex: 1; min-width: 0; }
.dh-cats b { flex: none; min-width: 24px; padding: 3px 7px; border-radius: 20px; background: #07579D; color: #fff; font-size: 12.5px; text-align: center; }
.dh-new { margin: 20px 0 12px; font-size: 17px; }
.dh-list { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
.dh-card { display: flex; gap: 14px; min-width: 0; padding: 16px; background: #fff; border: 1px solid #dfe9f2; border-radius: 14px; color: #092B4C; text-decoration: none; }
.dh-card:hover { border-color: #1689CF; }
.dh-pic { flex: none; width: 64px; height: 64px; display: flex; align-items: center; justify-content: center; overflow: hidden; border-radius: 12px; background: #e8f3fb; color: #07579D; font-size: 24px; }
.dh-pic img { width: 100%; height: 100%; object-fit: cover; }
.dh-info { min-width: 0; }
.dh-info strong { display: block; font: 800 16.5px/1.35 Manrope, sans-serif; overflow-wrap: anywhere; }
.dh-info strong i { color: #12804a; font-size: 14px; }
.dh-info small { display: block; margin-top: 3px; font-size: 14px; line-height: 1.45; color: #48607a; }
.dh-add { display: grid; grid-template-columns: 1fr auto; gap: 24px; align-items: center; padding: 26px; background: #092B4C; border-radius: 16px; }
.dh .dh-add h2 { margin: 0 0 6px; font-size: 22px; line-height: 1.3; color: #fff; }
.dh-add p { max-width: 640px; margin: 0; font-size: 15px; line-height: 1.6; color: #d5e6f3; }
.dh-add-go { display: grid; gap: 10px; }
.dh-add-go a { padding: 13px 20px; border-radius: 10px; background: #fff; color: #07579D; font-size: 15px; font-weight: 800; text-align: center; text-decoration: none; }
.dh-add-go a:hover { background: #e8f3fb; }
@media (max-width: 1000px) { .dh-fields { grid-template-columns: 1fr 1fr; } .dh-wide, .dh-fields button { grid-column: 1 / -1; } .dh-cats { grid-template-columns: repeat(3, 1fr); } .dh-list { grid-template-columns: 1fr 1fr; } }
@media (max-width: 760px) {
    .dh-hero { padding: 26px 0 24px; } .dh-pick { grid-template-columns: 1fr; gap: 10px; margin: 18px 0 0; } .dh-pick a { padding: 15px; gap: 13px; } .dh-pick i { width: 46px; height: 46px; font-size: 19px; } .dh-pick strong { font-size: 17.5px; }
    .dh-body { padding-top: 20px; padding-bottom: 32px; } .dh-search { padding: 18px 16px; } .dh-seg { display: flex; } .dh-seg label { flex: 1; } .dh-seg span { padding: 10px 4px; text-align: center; font-size: 14px; }
    .dh-cats { grid-template-columns: 1fr 1fr; gap: 9px; } .dh-cats a { padding: 11px; gap: 9px; font-size: 14px; } .dh-cats i { width: 32px; height: 32px; font-size: 14px; }
    .dh-list { grid-template-columns: 1fr; } .dh-add { grid-template-columns: 1fr; padding: 20px; gap: 16px; }
}
@media (max-width: 480px) { .dh-fields { grid-template-columns: 1fr; } .dh-pick em { display: none; } .dh-head { flex-direction: column; gap: 4px; } }
</style>
<script>
// only the categories that fit the chosen type (Professionals / Businesses)
(function () {
    var form = document.getElementById('directory-search'), cat = document.getElementById('dhCategory');
    var all = Array.prototype.slice.call(cat.options);
    function fit() {
        var t = form.querySelector('input[name=profile_type]:checked').value.toLowerCase(), was = cat.value;
        cat.innerHTML = '';
        all.forEach(function (o) { if (!t || !o.dataset.for || o.dataset.for === t) cat.appendChild(o); });
        cat.value = was; if (cat.selectedIndex < 0) cat.selectedIndex = 0;
        document.getElementById('dhCatLabel').textContent = t === 'professional' ? 'Profession' : t === 'business' ? 'Type of business' : 'Category';
    }
    form.addEventListener('change', function (e) { if (e.target.name === 'profile_type') fit(); });
    form.addEventListener('submit', function () { Array.prototype.forEach.call(form.elements, function (el) { if (el.name && el.type !== 'radio' && !el.value.trim()) el.disabled = true; }); });
    window.addEventListener('pageshow', function () { Array.prototype.forEach.call(form.elements, function (el) { el.disabled = false; }); fit(); });
})();
</script>
<?php include 'footer.php'; ?>
