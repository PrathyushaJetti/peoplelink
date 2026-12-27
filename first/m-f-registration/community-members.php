<?php
// PeopleLink - Community Members search: find members of your community with advanced filters
// (name, surname, gender, age, sub-caste, gothram, State > District > Mandal > Village, education, work, registration date ...).
// Only members of the same community; each member's privacy settings decide what is shown.
require_once dirname(__DIR__) . '/_web.php';
require_once dirname(__DIR__) . '/_filters.php';
web_require_login();
web_require_community();

$cmAction = '/peoplelink/first/m-f-registration/community-members.php';
$cmGroups = [
    ['title' => 'Location', 'icon' => 'fa-location-dot', 'fields' => ['country', 'state', 'district', 'mandal', 'village', 'city', 'area', 'native_place', 'pincode']],
    ['title' => 'Personal', 'icon' => 'fa-user', 'fields' => ['first_name', 'surname', 'gender', 'age', 'marital_status', 'sub_community', 'gothram', 'blood_group', 'with_photo']],
    ['title' => 'Education', 'icon' => 'fa-graduation-cap', 'fields' => ['education_level', 'qualification', 'specialization']],
    ['title' => 'Work & Profession', 'icon' => 'fa-briefcase', 'fields' => ['occupation', 'designation', 'company', 'industry', 'employment_type', 'experience']],
    ['title' => 'Profile & registration', 'icon' => 'fa-id-card', 'fields' => ['member_type', 'registered']],
];
$cmQ = trim((string)($_GET['q'] ?? ''));
$cmSort = in_array($_GET['sort'] ?? '', ['recent', 'oldest'], true) ? $_GET['sort'] : 'recent';
$cmPage = max(1, (int)($_GET['page'] ?? 1));

// visible profiles: 'public' and 'members' (same community, logged in); the advanced filters on top
$cmArgs = [];
$cmWhere = "COALESCE(t.profile_visibility, 'members') IN ('public','members')" . pl_flt_sql(pl_flt_members(), $_GET, $cmArgs);
if ($cmQ !== '') { // name, city or occupation (never phone / email: they are private)
    $cmWhere .= ' AND (t.full_name LIKE ? OR t.city LIKE ? OR t.occupation LIKE ?)';
    array_push($cmArgs, ...array_fill(0, 3, '%' . addcslashes($cmQ, '%_\\') . '%'));
}
$cmRes = pl_ent_list(pl_entity('member'), $webCid, ['sort' => $cmSort], $webUid, $cmPage, 24, $cmWhere, $cmArgs);
plf_count_reply((int)$cmRes['total']);
$cmIds = array_column($cmRes['items'], 'id');
$cmRows = $cmIds ? array_column(rows('SELECT * FROM members WHERE id IN (' . implode(',', array_map('intval', $cmIds)) . ')'), null, 'id') : [];
$cmX = ['uid' => $webUid, 'cid' => $webCid, 'user' => $webUser];
$cmItems = [];
foreach ($cmIds as $id) {
    $r = $cmRows[$id]; $o = pl_member_out($r, $cmX);
    $d = json_decode((string)($r['details'] ?? ''), true) ?: [];
    $o['_d'] = $d;
    $o['_age'] = $r['dob'] && strtotime($r['dob']) ? (int)floor((time() - strtotime($r['dob'])) / 31557600) : null;
    $cmItems[] = $o;
}
$cmTotal = (int)$cmRes['total'];
$cmN = plf_count($cmGroups, $_GET);
$plPageTitle = 'Community Members';
include __DIR__ . '/header.php';
$e = 'plf_e';
?>
<style>
.cm-page .visually-hidden { position: absolute !important; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
.cm-page { font-family: Inter, system-ui, sans-serif; color: #092B4C; background: #f5f9fc; padding-bottom: 60px; }
.cm-hero { background: linear-gradient(116deg, #073b70 0%, #1261a8 56%, #1685c8 100%); color: #fff; padding: 44px 0 70px; }
.cm-wrap { width: min(1240px, 100% - 32px); margin: 0 auto; }
.cm-kicker { display: inline-flex; align-items: center; gap: 8px; padding: 6px 13px; border-radius: 30px; background: rgba(255,255,255,.14); font-size: 12px; font-weight: 800; letter-spacing: .06em; }
.cm-hero h1 { margin: 14px 0 8px; font: 800 clamp(26px, 3.4vw, 40px)/1.15 Manrope, Inter, sans-serif; color: #fff; }
.cm-hero h1 span { color: #8ee8b3; }
.cm-hero p { margin: 0; max-width: 640px; color: rgba(255,255,255,.86); font-size: 15.5px; line-height: 1.6; }
.cm-search { display: flex; gap: 10px; margin-top: 22px; max-width: 720px; background: #fff; padding: 8px; border-radius: 16px; box-shadow: 0 18px 40px rgba(4, 30, 60, .25); }
.cm-search label { flex: 1; display: flex; align-items: center; gap: 10px; padding: 0 12px; color: #6b8293; }
.cm-search input { flex: 1; border: 0; outline: none; height: 44px; font: 500 15px Inter, sans-serif; color: #092B4C; background: transparent; min-width: 0; }
.cm-search button { border: 0; border-radius: 12px; padding: 0 22px; background: linear-gradient(135deg, #42b72a, #2e9a1c); color: #fff; font: 800 15px Inter, sans-serif; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; }
.cm-layout { display: grid; grid-template-columns: 330px minmax(0, 1fr); gap: 26px; margin-top: -40px; align-items: start; }
.cm-layout > .plf { position: sticky; top: calc(var(--pl-header-h, 80px) + 14px); max-height: calc(100vh - var(--pl-header-h, 80px) - 28px); display: flex; flex-direction: column; }
.cm-layout > .plf .plf-form { min-height: 0; flex: 1; display: flex; flex-direction: column; }
.cm-layout > .plf .plf-body { overflow-y: auto; flex: 1; min-height: 0; }
.cm-main { min-width: 0; }
.cm-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; justify-content: space-between; background: #fff; border: 1px solid #dbe7f1; border-radius: 18px; padding: 14px 18px; margin-bottom: 16px; box-shadow: 0 14px 36px rgba(9, 43, 76, .06); }
.cm-count { display: flex; align-items: center; gap: 12px; }
.cm-count-icon { width: 42px; height: 42px; border-radius: 13px; background: #eaf8e6; color: #2e9a1c; display: flex; align-items: center; justify-content: center; font-size: 17px; }
.cm-count strong { display: block; font: 800 17px Manrope, Inter, sans-serif; color: #073b70; }
.cm-count span { font-size: 13px; color: #5d7387; }
.cm-bar-right { display: flex; gap: 10px; align-items: center; }
.cm-sort { height: 42px; border: 1px solid #d3e0ea; border-radius: 12px; padding: 0 12px; font: 600 14px Inter, sans-serif; color: #073b70; background: #fff; }
.cm-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); gap: 16px; }
.cm-card { background: #fff; border: 1px solid #dbe7f1; border-radius: 18px; padding: 18px; display: flex; flex-direction: column; gap: 12px; box-shadow: 0 10px 26px rgba(9, 43, 76, .05); transition: transform .2s, box-shadow .2s; }
.cm-card:hover { transform: translateY(-3px); box-shadow: 0 18px 36px rgba(9, 43, 76, .1); }
.cm-top { display: flex; gap: 13px; align-items: center; }
.cm-av { width: 58px; height: 58px; flex: none; border-radius: 50%; overflow: hidden; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #1261a8, #1685c8); color: #fff; font: 800 19px Manrope, sans-serif; }
.cm-av img { width: 100%; height: 100%; object-fit: cover; }
.cm-top h3 { margin: 0; font: 800 16.5px/1.25 Manrope, Inter, sans-serif; color: #073b70; overflow-wrap: anywhere; }
.cm-top p { margin: 3px 0 0; font-size: 13px; color: #5d7387; }
.cm-you { font-size: 10.5px; font-weight: 800; background: #eaf8e6; color: #2e8a1c; border-radius: 20px; padding: 2px 8px; margin-left: 6px; vertical-align: middle; }
.cm-facts { list-style: none; margin: 0; padding: 0; display: grid; gap: 7px; font-size: 13.5px; color: #33495d; }
.cm-facts li { display: flex; gap: 9px; align-items: flex-start; }
.cm-facts i { width: 16px; margin-top: 2px; text-align: center; color: #1261a8; font-size: 13px; }
.cm-tags { display: flex; flex-wrap: wrap; gap: 6px; }
.cm-tags span { font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 20px; background: #eef5fc; color: #0b4f8c; }
.cm-contact { margin-top: auto; display: flex; gap: 8px; flex-wrap: wrap; padding-top: 4px; border-top: 1px dashed #e1eaf2; }
.cm-contact a { flex: 1; min-width: 110px; display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 38px; border-radius: 11px; font-size: 13px; font-weight: 700; text-decoration: none; color: #1261a8; background: #eef5fc; }
.cm-contact a.cm-wa { color: #1f8a3a; background: #eaf8ee; }
.cm-hidden { font-size: 12.5px; color: #7b8fa1; display: flex; align-items: center; gap: 7px; padding-top: 10px; }
.cm-empty { text-align: center; background: #fff; border: 1px dashed #cbdbe8; border-radius: 18px; padding: 46px 20px; }
.cm-empty i.fa-users-slash { font-size: 34px; color: #1261a8; }
.cm-empty h3 { font: 800 19px Manrope, sans-serif; color: #073b70; margin: 12px 0 6px; }
.cm-empty p { color: #5d7387; margin: 0 0 16px; }
.cm-empty a { display: inline-flex; gap: 8px; align-items: center; padding: 11px 18px; border-radius: 12px; background: #1261a8; color: #fff; font-weight: 700; text-decoration: none; }
@media (max-width: 960px) {
    .cm-layout { grid-template-columns: 1fr; margin-top: -40px; }
    .cm-layout > .plf { position: fixed; top: 0; max-height: none; }
}
@media (max-width: 560px) {
    .cm-hero { padding: 30px 0 64px; }
    .cm-search { flex-direction: column; }
    .cm-search button { height: 44px; justify-content: center; }
    .cm-bar { padding: 12px 14px; }
    .cm-bar-right { width: 100%; }
    .cm-bar-right .plf-toggle, .cm-sort { flex: 1; }
}
</style>

<main class="cm-page">
    <section class="cm-hero">
        <div class="cm-wrap">
            <span class="cm-kicker"><i class="fa-solid fa-users"></i> <?= $e(strtoupper($webComm['name'])) ?> COMMUNITY</span>
            <h1>Find <span>Community Members</span></h1>
            <p>Search members of the <?= $e($webComm['name']) ?> community by name, place, sub-caste, gothram, education or work. Use the filters to narrow the list down.</p>
            <form class="cm-search" method="get" action="<?= $e($cmAction) ?>" role="search">
                <?php foreach ($_GET as $k => $v) if (!in_array($k, ['q', 'page'], true)) foreach ((array)$v as $x) echo '<input type="hidden" name="' . $e($k) . (is_array($v) ? '[]' : '') . '" value="' . $e($x) . '">'; ?>
                <label><i class="fa-solid fa-magnifying-glass"></i><span class="visually-hidden">Search members</span>
                    <input type="search" name="q" value="<?= $e($cmQ) ?>" placeholder="Name, city or occupation"></label>
                <button type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
            </form>
        </div>
    </section>

    <div class="cm-wrap">
        <div class="cm-layout">
            <?= plf_panel($cmGroups, ['action' => $cmAction, 'total' => $cmTotal, 'noun' => 'members', 'keep' => ['q', 'sort'], 'community_id' => $webCid, 'title' => 'Filter Members']) ?>

            <div class="cm-main">
                <div class="cm-bar">
                    <div class="cm-count">
                        <span class="cm-count-icon"><i class="fa-solid fa-user-check"></i></span>
                        <div><strong><?= number_format($cmTotal) ?> member<?= $cmTotal === 1 ? '' : 's' ?> found</strong>
                            <span><?= $cmN ? $cmN . ' filter' . ($cmN > 1 ? 's' : '') . ' applied' : 'All members you can see' ?><?= $cmQ !== '' ? ' · “' . $e($cmQ) . '”' : '' ?></span></div>
                    </div>
                    <div class="cm-bar-right">
                        <?= plf_toggle($cmGroups) ?>
                        <select class="cm-sort" aria-label="Sort members" onchange="location.href=this.value">
                            <option value="<?= $e(plf_url($cmAction, $_GET, ['sort' => null])) ?>">Newest first</option>
                            <option value="<?= $e(plf_url($cmAction, $_GET, ['sort' => 'oldest'])) ?>"<?= $cmSort === 'oldest' ? ' selected' : '' ?>>Oldest first</option>
                        </select>
                    </div>
                </div>

                <?= plf_chips($cmGroups, $cmAction, $_GET, ['q', 'sort']) ?>

                <?php if (!$cmItems): ?>
                <div class="cm-empty">
                    <i class="fa-solid fa-users-slash"></i>
                    <h3>No members match these filters</h3>
                    <p>Try removing a filter or searching a nearby place.</p>
                    <a href="<?= $e($cmAction) ?>"><i class="fa-solid fa-rotate-left"></i> Show all members</a>
                </div>
                <?php else: ?>
                <div class="cm-grid">
                    <?php foreach ($cmItems as $m): $d = $m['_d'];
                        $ini = strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim((string)$m['full_name'])), 0, 2))));
                        $work = trim(implode(' at ', array_filter([$d['designation'] ?? ($m['occupation'] ?? ''), $d['company'] ?? ''])));
                        if ($work === '' ) $work = (string)($m['occupation'] ?? '');
                        $place = implode(', ', array_unique(array_filter([$m['city'] ?? '', $d['mandal'] ?? '', $d['district'] ?? '', $m['state'] ?? ''])));
                        $edu = trim(implode(' – ', array_filter([$m['education'] ?? ($d['qualification'] ?? ''), $d['specialization'] ?? ''])));
                        $tags = array_filter([$d['sub_community'] ?? '', ($g = $d['gotram'] ?? $d['gothram'] ?? '') ? 'Gothram: ' . $g : '', ($b = $d['blood_group'] ?? '') ? 'Blood: ' . $b : '', $d['employment_type'] ?? '']);
                        $phone = preg_replace('/\D+/', '', (string)($m['phone'] ?? '')); ?>
                    <article class="cm-card">
                        <div class="cm-top">
                            <span class="cm-av"><?php if (!empty($m['photo_thumbnail'] ?? $m['photo'])): ?><img src="<?= $e($m['photo_thumbnail'] ?? $m['photo']) ?>" alt="" loading="lazy"><?php else: ?><?= $e($ini ?: 'PL') ?><?php endif; ?></span>
                            <div><h3><?= $e($m['full_name']) ?><?= !empty($m['is_own']) ? '<span class="cm-you">YOU</span>' : '' ?></h3>
                                <p><?= $e(implode(' · ', array_filter([$m['gender'] ?? '', $m['_age'] ? $m['_age'] . ' yrs' : '', $m['marital_status'] ?? '']))) ?></p></div>
                        </div>
                        <ul class="cm-facts">
                            <?php if ($work !== ''): ?><li><i class="fa-solid fa-briefcase"></i><span><?= $e($work) ?><?= !empty($d['industry']) ? ' · ' . $e($d['industry']) : '' ?></span></li><?php endif; ?>
                            <?php if ($edu !== ''): ?><li><i class="fa-solid fa-graduation-cap"></i><span><?= $e($edu) ?></span></li><?php endif; ?>
                            <?php if ($place !== ''): ?><li><i class="fa-solid fa-location-dot"></i><span><?= $e($place) ?></span></li><?php endif; ?>
                            <?php if (!empty($d['native_place'])): ?><li><i class="fa-solid fa-house-chimney"></i><span>Native: <?= $e($d['native_place']) ?></span></li><?php endif; ?>
                        </ul>
                        <?php if ($tags): ?><div class="cm-tags"><?php foreach ($tags as $t): ?><span><?= $e($t) ?></span><?php endforeach; ?></div><?php endif; ?>
                        <?php if (empty($m['contact_hidden']) && ($phone || !empty($m['email'])) && empty($m['is_own'])): ?>
                        <div class="cm-contact">
                            <?php if ($phone): ?><a href="tel:<?= $e($phone) ?>"><i class="fa-solid fa-phone"></i> Call</a><a class="cm-wa" href="https://wa.me/<?= $e(strlen($phone) === 10 ? '91' . $phone : $phone) ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a><?php endif; ?>
                            <?php if (!empty($m['email'])): ?><a href="mailto:<?= $e($m['email']) ?>"><i class="fa-solid fa-envelope"></i> Email</a><?php endif; ?>
                        </div>
                        <?php elseif (empty($m['is_own'])): ?>
                        <div class="cm-hidden"><i class="fa-solid fa-lock"></i> Contact details are private</div>
                        <?php endif; ?>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?= plf_pager($cmAction, $cmPage, (int)$cmRes['total_pages']) ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/footer.php'; ?>
