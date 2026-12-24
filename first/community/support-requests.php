<?php
// All support requests (live: approved / in-progress requests of the member's community, with filters)
require_once dirname(__DIR__) . '/_web.php';
web_require_login();
web_require_community();
$srCats = pl_categories('support');
$srF = ['q' => trim((string)($_GET['keyword'] ?? $_GET['q'] ?? '')), 'category' => (string)($_GET['category'] ?? ''), 'city' => trim((string)($_GET['city'] ?? $_GET['location'] ?? '')),
    'urgency' => in_array($_GET['urgency'] ?? '', ['Low', 'Medium', 'High', 'Critical'], true) ? $_GET['urgency'] : ''];
$srPage = max(1, (int)($_GET['page'] ?? 1));
$srRes = pl_ent_list(pl_entity('support'), $webCid, $srF, $webUid, $srPage, 10);
$srCatName = '';
foreach ($srCats as $c) if ($c['slug'] === $srF['category'] || (string)$c['id'] === $srF['category']) $srCatName = $c['name'];
include 'header.php'; ?>
<?= web_flash_html() ?>

<main class="support-home-page">
    <section class="pl-support-hero" style="padding-bottom:60px">
        <div class="pl-support-hero-orb pl-orb-one"></div>
        <div class="pl-support-hero-orb pl-orb-two"></div>
        <div class="pl-support-container">
            <div class="pl-support-hero-copy">
                <a href="community-support.php" class="pl-back-link" style="color:#fff">← Community Support</a>
                <span class="pl-eyebrow"><span class="pl-eyebrow-dot"></span> COMMUNITY NEEDS</span>
                <h1><?= $srCatName !== '' ? h($srCatName) . ' requests' : 'Support requests' ?><br><span>Find a way to help.</span></h1>
                <p class="pl-hero-lead">Approved requests from members of <?= h($webComm['name'] ?? 'your community') ?>. Every request is checked by the PeopleLink team.</p>
                <div class="pl-hero-actions"><?php if (str_starts_with((string)($_GET['category'] ?? ''), 'emergency')): ?><a href="emergency-help.php" class="pl-btn pl-btn-light">Request Emergency Help <span aria-hidden="true">↗</span></a><?php else: ?><a href="request-support.php" class="pl-btn pl-btn-light">Request Support <span aria-hidden="true">↗</span></a><?php endif; ?></div>
            </div>
        </div>
    </section>

    <section class="pl-search-section">
        <div class="pl-support-container pl-search-layout">
            <div class="pl-search-copy"><span class="pl-section-kicker">FILTER</span><h2><?= (int)$srRes['total'] ?> request<?= $srRes['total'] == 1 ? '' : 's' ?> found</h2><p>Search by keyword, category, city or urgency.</p></div>
            <form action="support-requests.php" method="GET" class="pl-search-form">
                <div class="pl-field"><label for="sr-keyword">Keyword</label><input type="search" id="sr-keyword" name="keyword" value="<?= h($srF['q']) ?>" placeholder="e.g. books, blood, surgery"></div>
                <div class="pl-field"><label for="sr-category">Category</label><select id="sr-category" name="category"><option value="">All categories</option><?php foreach ($srCats as $c): ?><option value="<?= h($c['slug']) ?>"<?= $srF['category'] === $c['slug'] ? ' selected' : '' ?>><?= h($c['name']) ?></option><?php endforeach; ?></select></div>
                <div class="pl-field"><label for="sr-city">City</label><input type="text" id="sr-city" name="city" value="<?= h($srF['city']) ?>" placeholder="City"></div>
                <div class="pl-field"><label for="sr-urgency">Urgency</label><select id="sr-urgency" name="urgency"><option value="">Any urgency</option><?php foreach (['Critical', 'High', 'Medium', 'Low'] as $u): ?><option<?= $srF['urgency'] === $u ? ' selected' : '' ?>><?= $u ?></option><?php endforeach; ?></select></div>
                <button type="submit" class="pl-btn pl-btn-blue pl-search-submit">Search requests <span>↗</span></button>
            </form>
        </div>
    </section>

    <section class="pl-support-section pl-request-list-section">
        <div class="pl-support-container">
            <?php foreach ($srRes['items'] as $r): ?>
            <article class="pl-request-card">
                <div class="pl-request-main">
                    <div class="pl-request-badges"><span class="pl-status-pill pl-status-open"><?= $r['status'] === 'in_progress' ? 'Help in progress' : 'Open request' ?></span><span class="pl-category-pill"><?= h(trim(($r['category_name'] ?? 'Support') . (!empty($r['subcategory_name']) ? ' · ' . $r['subcategory_name'] : ''))) ?></span></div>
                    <h3><?= h($r['title']) ?></h3>
                    <p><?= h(mb_strimwidth((string)$r['description'], 0, 200, '…')) ?></p>
                    <div class="pl-request-meta"><span>⌖ <?= h($r['city'] ?: 'Community') ?></span><span>◷ <?= h(web_ago($r['created_at'])) ?></span><?php if ($r['amount_required']): ?><span>₹ <?= h(web_inr($r['amount_required'])) ?> needed</span><?php endif; ?><span>◎ <?= h($r['request_code']) ?></span></div>
                </div>
                <div class="pl-request-side"><span class="pl-request-urgency"><?= h($r['urgency'] ?: 'Medium') ?> priority</span><a class="pl-btn pl-btn-blue" href="support-request-details.php?id=<?= (int)$r['id'] ?>">View details</a><?php if (empty($r['is_own'])): ?><a class="pl-btn pl-btn-soft" href="offer-help.php?id=<?= (int)$r['id'] ?>">Offer help</a><?php endif; ?></div>
            </article>
            <?php endforeach; ?>
            <?php if (!$srRes['items']): ?>
            <div class="pl-empty-state"><span class="pl-empty-icon">♡</span><div><strong>No requests match your search.</strong><p>Try another category or city — or <a href="request-support.php">create a request</a> if you need help.</p></div></div>
            <?php endif; ?>
            <?php if ($srRes['total_pages'] > 1): ?>
            <div style="display:flex;gap:10px;justify-content:center;margin-top:24px">
                <?php if ($srPage > 1): ?><a class="pl-btn pl-btn-soft" href="<?= h(web_qs(['page' => $srPage - 1])) ?>">← Previous</a><?php endif; ?>
                <span style="align-self:center">Page <?= $srPage ?> of <?= (int)$srRes['total_pages'] ?></span>
                <?php if ($srPage < $srRes['total_pages']): ?><a class="pl-btn pl-btn-soft" href="<?= h(web_qs(['page' => $srPage + 1])) ?>">Next →</a><?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
