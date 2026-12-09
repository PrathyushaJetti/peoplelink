<?php
// Global Advertisements: home + listing of approved, current advertisements shown to ALL communities
// (visibility_type = global). Featured ads first; filter by category, city or keyword. Open to visitors.
require_once dirname(__DIR__) . '/_web.php';
$gaE = pl_entity('ad');
$gaCats = pl_categories('ads');
$gaF = ['q' => trim((string)($_GET['q'] ?? '')), 'advertiser_city' => trim((string)($_GET['city'] ?? ''))];
$gaCat = null;
foreach ($gaCats as $c) if ($c['slug'] === ($_GET['category'] ?? '')) { $gaCat = $c; $gaF['category_id'] = $c['id']; }
$gaPage = max(1, (int)($_GET['page'] ?? 1));
$gaRes = pl_ent_list($gaE, $webCid, $gaF, $webUid, $gaPage, 12, "t.visibility_type='global'", []);
$gaAds = array_map('web_ad_card', $gaRes['items']);
$gaFiltered = array_filter($gaF) !== [];
$gaFeatured = $gaFiltered ? [] : array_map('web_ad_card', pl_ent_list($gaE, $webCid, [], $webUid, 1, 3, "t.visibility_type='global' AND t.is_featured=1", [])['items']);
// counts per category (current global ads only)
$gaCount = [];
foreach ($gaCats as $c) $gaCount[$c['id']] = (int)pl_ent_list($gaE, $webCid, ['category_id' => $c['id']], $webUid, 1, 1, "t.visibility_type='global'", [])['total'];
$gaCities = array_column(rows("SELECT DISTINCT advertiser_city v FROM advertisements WHERE visibility_type='global' AND status='approved' AND is_active=1 AND advertiser_city IS NOT NULL AND advertiser_city<>'' ORDER BY v"), 'v');
$gaPages = max(1, (int)ceil($gaRes['total'] / 12));
$gaQs = fn(array $p) => '?' . http_build_query(array_filter($p + ['q' => $gaF['q'], 'city' => $gaF['advertiser_city'], 'category' => $gaCat['slug'] ?? ''], 'strlen'));
$gaPost = 'post-event-ad.php?kind=advertisement&visibility=global';
include 'header.php'; ?>
<?= web_flash_html() ?>

<main class="pl-events-page">
  <section class="pl-events-hero">
    <div class="pl-events-hero__content">
      <span class="pl-events-eyebrow"><i class="fa-solid fa-globe"></i> PEOPLELINK GLOBAL</span>
      <h1>Global Advertisements</h1>
      <p>Offers, services and announcements shown to members of every community on PeopleLink.</p>
      <div class="pl-events-hero__actions">
        <a class="pl-btn pl-btn--light" href="#ga-list"><i class="fa-solid fa-magnifying-glass"></i> Browse advertisements</a>
        <a class="pl-btn pl-btn--outline" href="<?= h($gaPost) ?>"><i class="fa-solid fa-plus"></i> Advertise to all communities</a>
      </div>
      <div class="pl-events-hero__stats">
        <div><strong><?= (int)array_sum($gaCount) ?></strong><span>Live global ads</span></div>
        <div><strong><?= count(array_filter($gaCount)) ?></strong><span>Categories</span></div>
        <div><strong>Reviewed</strong><span>Approved by admin</span></div>
      </div>
    </div>
    <div class="pl-events-hero__art" aria-hidden="true">
      <div class="pl-art-orbit pl-art-orbit--one"></div>
      <div class="pl-art-orbit pl-art-orbit--two"></div>
      <div class="pl-art-card pl-art-card--main"><i class="fa-solid fa-globe"></i><span>Reach every community.</span></div>
      <div class="pl-art-card pl-art-card--small pl-art-card--top"><i class="fa-solid fa-bullhorn"></i></div>
      <div class="pl-art-card pl-art-card--small pl-art-card--bottom"><i class="fa-solid fa-star"></i></div>
    </div>
  </section>

  <section class="pl-events-search-panel" aria-label="Search global advertisements">
    <div class="pl-section-heading pl-section-heading--compact"><div><span class="pl-section-kicker">FIND AN OFFER</span><h2>Search global advertisements</h2></div></div>
    <form class="pl-events-search" action="global-advertisements.php#ga-list" method="get">
      <label class="pl-search-field"><span>Keyword</span><span class="pl-search-input"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="<?= h($gaF['q']) ?>" placeholder="Business, product, offer..."></span></label>
      <label class="pl-search-field"><span>Category</span><span class="pl-search-input"><i class="fa-solid fa-layer-group"></i><select name="category"><option value="">All categories</option><?php foreach ($gaCats as $c): ?><option value="<?= h($c['slug']) ?>"<?= ($gaCat['id'] ?? 0) === $c['id'] ? ' selected' : '' ?>><?= h($c['name']) ?></option><?php endforeach; ?></select></span></label>
      <label class="pl-search-field"><span>City</span><span class="pl-search-input"><i class="fa-solid fa-location-dot"></i><select name="city"><option value="">Any city</option><?php foreach ($gaCities as $o): ?><option<?= $gaF['advertiser_city'] === $o ? ' selected' : '' ?>><?= h($o) ?></option><?php endforeach; ?></select></span></label>
      <button class="pl-btn pl-btn--primary" type="submit">Search <i class="fa-solid fa-arrow-right"></i></button>
    </form>
  </section>

  <?php if ($gaFeatured): ?>
  <section class="pl-events-section pl-events-section--soft">
    <div class="pl-section-heading"><div><span class="pl-section-kicker">SPOTLIGHT</span><h2>Featured advertisements</h2><p>Highlighted by the PeopleLink team.</p></div></div>
    <div class="pl-listing-grid pl-listing-grid--ads">
      <?php foreach ($gaFeatured as $a): ?>
      <article class="pl-ad-card"><a class="pl-ad-card__image" href="<?= h($a['url']) ?>"><img src="<?= h($a['image']) ?>" alt="<?= h($a['title']) ?>" loading="lazy"><span><i class="fa-solid fa-star"></i> Featured</span></a><div class="pl-ad-card__body"><div class="pl-ad-meta"><span><i class="fa-solid fa-store"></i> <?= h($a['advertiser']) ?></span><span class="pl-featured-tag"><?= h($a['category_text']) ?></span></div><h3><a href="<?= h($a['url']) ?>"><?= h($a['title']) ?></a></h3><p><?= h(mb_strimwidth((string)$a['description'], 0, 120, '…')) ?></p><a class="pl-card-link" href="<?= h($a['url']) ?>">View advertisement <i class="fa-solid fa-arrow-right"></i></a></div></article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="pl-events-section pl-events-section--categories">
    <div class="pl-section-heading"><div><span class="pl-section-kicker">CATEGORIES</span><h2>Browse by category</h2></div></div>
    <div class="pl-category-chips">
      <a href="global-advertisements.php#ga-list"<?= !$gaCat ? ' style="background:#07579D;color:#fff"' : '' ?>><i class="fa-solid fa-border-all"></i> All</a>
      <?php foreach ($gaCats as $c): ?><a href="global-advertisements.php?category=<?= h($c['slug']) ?>#ga-list"<?= ($gaCat['id'] ?? 0) === $c['id'] ? ' style="background:#07579D;color:#fff"' : '' ?>><i class="fa-solid fa-tag"></i> <?= h($c['name']) ?> <small>(<?= (int)$gaCount[$c['id']] ?>)</small></a><?php endforeach; ?>
    </div>
  </section>

  <section class="pl-events-section" id="ga-list">
    <div class="pl-section-heading">
      <div><span class="pl-section-kicker">ALL COMMUNITIES</span><h2><?= $gaFiltered ? (int)$gaRes['total'] . ' advertisement' . ($gaRes['total'] == 1 ? '' : 's') . ' found' : 'Global advertisements' ?></h2><p><?= $gaCat ? h($gaCat['name']) : 'Current, approved advertisements visible to every community.' ?></p></div>
      <?php if ($gaFiltered): ?><a class="pl-text-link" href="global-advertisements.php#ga-list">Clear filters <i class="fa-solid fa-xmark"></i></a><?php endif; ?>
    </div>
    <div class="pl-listing-grid pl-listing-grid--ads">
      <?php if (!$gaAds): ?>
      <p class="pl-listing-empty"><?= $gaFiltered ? 'No global advertisements match your search.' : 'No global advertisements right now.' ?> <a href="<?= h($gaPost) ?>">Advertise to all communities</a>.</p>
      <?php endif; foreach ($gaAds as $a): ?>
      <article class="pl-ad-card"><a class="pl-ad-card__image" href="<?= h($a['url']) ?>"><img src="<?= h($a['image']) ?>" alt="<?= h($a['title']) ?>" loading="lazy"><span><?= !empty($a['is_featured']) ? '<i class="fa-solid fa-star"></i> ' : '' ?><?= h($a['category_text']) ?></span></a><div class="pl-ad-card__body"><div class="pl-ad-meta"><span><i class="fa-solid fa-store"></i> <?= h($a['advertiser']) ?></span><?php if ($a['valid_text']): ?><span class="pl-featured-tag"><?= h($a['valid_text']) ?></span><?php endif; ?></div><h3><a href="<?= h($a['url']) ?>"><?= h($a['title']) ?></a></h3><p><?= h(mb_strimwidth((string)$a['description'], 0, 120, '…')) ?></p><a class="pl-card-link" href="<?= h($a['url']) ?>">View advertisement <i class="fa-solid fa-arrow-right"></i></a></div></article>
      <?php endforeach; ?>
    </div>
    <?php if ($gaPages > 1): ?>
    <nav style="display:flex;gap:8px;justify-content:center;margin-top:24px" aria-label="Pages">
      <?php for ($p = 1; $p <= $gaPages; $p++): ?><a class="pl-btn <?= $p === $gaPage ? 'pl-btn--primary' : 'pl-btn--outline' ?>" href="<?= h($gaQs(['page' => $p])) ?>#ga-list"><?= $p ?></a><?php endfor; ?>
    </nav>
    <?php endif; ?>
  </section>

  <section class="pl-events-promo">
    <div class="pl-events-promo__icon"><i class="fa-solid fa-globe"></i></div>
    <div><span class="pl-section-kicker">GROW YOUR BUSINESS</span><h2>Advertise to every PeopleLink community.</h2><p>Add your banner, campaign dates, website and button. The admin reviews every advertisement before it goes live.</p></div>
    <a class="pl-btn pl-btn--primary" href="<?= h($gaPost) ?>">Create a global ad <i class="fa-solid fa-arrow-right"></i></a>
  </section>
</main>

<?php include 'footer.php'; ?>
