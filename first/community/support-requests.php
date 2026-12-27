<?php
// All support requests (live: approved / in-progress requests of the member's community, with filters)
require_once dirname(__DIR__) . '/_web.php';
web_require_login();
web_require_community();
require_once dirname(__DIR__) . '/_filters.php';
$g = fn($k) => is_scalar($_GET[$k] ?? null) ? trim((string)$_GET[$k]) : '';
if (!isset($_GET['keyword']) && $g('q') !== '') $_GET['keyword'] = $g('q');
if (!isset($_GET['city']) && $g('location') !== '') $_GET['city'] = $g('location');
unset($_GET['q'], $_GET['location']);
$srTop = $srSubs = []; $srCat = null;
foreach (pl_categories('support') as $c) {
    $srTop[$c['slug']] = $c['name'];
    if (!$srCat && $g('category') !== '' && (str_starts_with($c['slug'], pl_slugify($g('category'))) || (string)$c['id'] === $g('category'))) $srCat = $c; // "emergency" is Emergency Help
}
if ($srCat) { $_GET['category'] = $srCat['slug']; $srSubs = array_column($srCat['subcategories'], 'name', 'id'); } else unset($_GET['category']);
if (!isset($srSubs[(int)$g('subcategory')])) unset($_GET['subcategory']);
$srCatName = $srCat['name'] ?? '';
$srGroups = [
    ['title' => 'Request', 'icon' => 'fa-hand-holding-heart', 'fields' => array_filter(['category' => ['Type of help', 'select', $srTop, '', 'reload'], 'subcategory' => $srSubs ? ['Need', 'select', $srSubs] : null,
        'urgency' => plf_def('urgency'), 'request_status' => plf_def('request_status'), 'amount' => plf_def('amount')])],
    ['title' => 'Location', 'icon' => 'fa-location-dot', 'fields' => ['state', 'district', 'mandal', 'village', 'city', 'area']],
    ['title' => 'Medical', 'icon' => 'fa-droplet', 'fields' => ['blood_group' => ['Blood group needed', 'checks', PL_BLOOD_GROUPS], 'hospital']],
    ['title' => 'Dates', 'icon' => 'fa-calendar-days', 'fields' => ['needed_by', 'registered' => ['Posted between', 'date']]],
];
$srAction = '/peoplelink/first/community/support-requests.php'; $srKeep = ['keyword'];
$srPage = max(1, (int)$g('page'));
$srRes = pl_ent_list(pl_entity('support'), $webCid, $_GET, $webUid, $srPage, 10);
plf_count_reply((int)$srRes['total']);
include 'header.php'; ?>
<?= web_flash_html() ?>

<main class="support-home-page">
    <section class="pl-support-hero" style="padding-bottom:60px">
        <div class="pl-support-hero-orb pl-orb-one"></div>
        <div class="pl-support-hero-orb pl-orb-two"></div>
        <div class="pl-support-container">
            <div class="pl-support-hero-copy">
                <a href="community-support.php" class="pl-back-link">← Community Support</a>
                <span class="pl-eyebrow"><span class="pl-eyebrow-dot"></span> COMMUNITY NEEDS</span>
                <h1><?= $srCatName !== '' ? h($srCatName) . ' requests' : 'Support requests' ?><br><span>Find a way to help.</span></h1>
                <p class="pl-hero-lead">Approved requests from members of <?= h($webComm['name'] ?? 'your community') ?>. Every request is checked by the PeopleLink team.</p>
                <div class="pl-hero-actions"><?php if (str_starts_with($g('category'), 'emergency')): ?><a href="emergency-help.php" class="pl-btn pl-btn-light">Request Emergency Help <span aria-hidden="true">↗</span></a><?php else: ?><a href="request-support.php" class="pl-btn pl-btn-light">Request Support <span aria-hidden="true">↗</span></a><?php endif; ?></div>
            </div>
        </div>
    </section>

    <section class="pl-search-section">
        <div class="pl-support-container pl-search-layout">
            <div class="pl-search-copy"><span class="pl-section-kicker">SEARCH</span><h2><?= (int)$srRes['total'] ?> request<?= $srRes['total'] == 1 ? '' : 's' ?> found</h2><p>Search by a word, then narrow the list with the filters.</p></div>
            <form action="support-requests.php" method="GET" class="pl-search-form" style="grid-template-columns:minmax(0,1fr) auto">
                <div class="pl-field"><label for="sr-keyword">Keyword</label><input type="search" id="sr-keyword" name="keyword" value="<?= h($g('keyword')) ?>" placeholder="e.g. books, blood, surgery"></div>
                <?php if ($srCat): ?><input type="hidden" name="category" value="<?= h($srCat['slug']) ?>"><?php endif; ?>
                <button type="submit" class="pl-btn pl-btn-blue pl-search-submit">Search requests <span>↗</span></button>
            </form>
        </div>
    </section>

    <section class="pl-support-section pl-request-list-section">
        <div class="pl-support-container plf-layout">
            <?= plf_panel($srGroups, ['action' => $srAction, 'total' => (int)$srRes['total'], 'noun' => 'requests', 'keep' => $srKeep, 'title' => 'Filter Requests']) ?>
            <div class="plf-results">
            <div class="plf-only-small"><?= plf_toggle($srGroups) ?></div>
            <?= plf_chips($srGroups, $srAction, $_GET, $srKeep) ?>
            <?php foreach ($srRes['items'] as $r): ?>
            <article class="pl-request-card">
                <div class="pl-request-main">
                    <div class="pl-request-badges"><span class="pl-status-pill pl-status-open"><?= $r['status'] === 'in_progress' ? 'Help in progress' : 'Open request' ?></span><span class="pl-category-pill"><?= h(trim(($r['category_name'] ?? 'Support') . (!empty($r['subcategory_name']) ? ' · ' . $r['subcategory_name'] : ''))) ?></span></div>
                    <h3><?= h($r['title']) ?></h3>
                    <p><?= h(mb_strimwidth((string)$r['description'], 0, 200, '…')) ?></p>
                    <div class="pl-request-meta"><span>⌖ <?= h($r['city'] ?: 'Community') ?></span><span>◷ <?= h(web_ago($r['created_at'])) ?></span><?php if ($r['amount_required']): ?><span><?= h(web_inr($r['amount_required'])) ?> needed</span><?php endif; ?><span>◎ <?= h($r['request_code']) ?></span></div>
                </div>
                <div class="pl-request-side"><span class="pl-request-urgency"><?= h($r['urgency'] ?: 'Medium') ?> priority</span><a class="pl-btn pl-btn-blue" href="support-request-details.php?id=<?= (int)$r['id'] ?>">View details</a><?php if (empty($r['is_own'])): ?><a class="pl-btn pl-btn-soft" href="offer-help.php?id=<?= (int)$r['id'] ?>">Offer help</a><?php endif; ?></div>
            </article>
            <?php endforeach; ?>
            <?php if (!$srRes['items']): ?>
            <div class="pl-empty-state"><span class="pl-empty-icon">♡</span><div><strong>No requests match your search.</strong><p>Try another category or city — or <a href="request-support.php">create a request</a> if you need help.</p></div></div>
            <?php endif; ?>
            <?= plf_pager($srAction, $srPage, (int)$srRes['total_pages']) ?>
            </div>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
