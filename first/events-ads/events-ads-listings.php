<?php
// Events & Ads listings (live: approved events and advertisements, with the advanced filters)
require_once dirname(__DIR__) . '/_web.php';
require_once dirname(__DIR__) . '/_filters.php';
$g = fn($k) => is_scalar($_GET[$k] ?? null) ? trim((string)$_GET[$k]) : '';
$has = fn($k) => (bool)pl_flt_vals($_GET[$k] ?? null);

// links from the home page, menus and older searches keep working
$elType = ['workshop' => 'event', 'announcement' => 'event', 'business' => 'advertisement', 'ad' => 'advertisement'][$g('type')] ?? $g('type');
if (!$has('event_category') && $elType !== 'advertisement') $_GET['event_category'] = $g('category') ?: (['workshop' => 'Educational', 'announcement' => 'Community Meet'][$g('type')] ?? '');
if (!$has('ad_category') && $elType === 'advertisement') $_GET['ad_category'] = $g('category');
if (!$has('city')) $_GET['city'] = $g('location') ?: ($g('event_location') ?: $g('ad_location'));
if ($g('keyword') === '') $_GET['keyword'] = $g('q') ?: $g('name');
if ($g('event_date') !== '') $_GET['event_between_from'] = $_GET['event_between_to'] = $g('event_date');
if (!$has('event_when')) $_GET['event_when'] = ['past' => 'Finished', 'completed' => 'Finished', 'ongoing' => 'Going on now', 'this-week' => 'This week', 'this-month' => 'This month'][$g('when')]
    ?? ['completed' => 'Finished', 'ongoing' => 'Going on now'][$g('event_status')] ?? ['this-week' => 'This week', 'this-month' => 'This month'][$g('date_range')] ?? '';
$_GET['type'] = in_array($elType, ['event', 'advertisement'], true) ? $elType : '';
$_GET = array_filter(array_diff_key($_GET, array_flip(['category', 'location', 'event_location', 'ad_location', 'q', 'name', 'event_date', 'when', 'event_status', 'date_range'])), fn($v) => $v !== '');
$elType = $g('type');

$elCats = fn(string $m) => array_column(pl_categories($m), 'name', 'slug');
$elEventCats = $elCats('events'); $elAdCats = $elCats('ads');
foreach (['event_category' => $elEventCats, 'ad_category' => $elAdCats] as $k => $list) if ($g($k) !== '' && !isset($list[$g($k)])) $_GET[$k] = pl_slugify($g($k));
$elGroups = array_values(array_filter([
    ['title' => 'Listing', 'icon' => 'fa-layer-group', 'fields' => ['type' => ['Show', 'select', ['event' => 'Events', 'advertisement' => 'Advertisements'], '', 'reload'], 'community']],
    $elType === 'advertisement' ? null : ['title' => 'Events', 'icon' => 'fa-calendar-days', 'open' => 1, 'fields' => ['event_category' => ['Event type', 'select', $elEventCats], 'event_when', 'event_between', 'event_time', 'event_mode', 'seats', 'organizer', 'with_photo']],
    $elType === 'event' ? null : ['title' => 'Advertisements', 'icon' => 'fa-bullhorn', 'open' => $elType !== '', 'fields' => ['ad_category' => ['Business type', 'select', $elAdCats], 'advertiser', 'ad_media', 'ad_between']],
    ['title' => 'Location', 'icon' => 'fa-location-dot', 'fields' => ['state', 'district', 'mandal', 'village', 'city', 'area']],
    ['title' => 'Posted', 'icon' => 'fa-clock', 'fields' => ['registered' => ['Posted between', 'date']]],
]));
$elAction = '/peoplelink/first/events-ads/events-ads-listings.php';
$elKeep = ['keyword', 'sort'];
$elSort = in_array($g('sort'), ['latest', 'upcoming'], true) ? $g('sort') : '';
$elPage = max(1, (int)$g('page')); $elPer = 12;

function plListingEscape($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

// a filter that only events (or only ads) have leaves the other kind out
$elOn = fn(array $keys) => (bool)array_filter($keys, fn($k) => $has($k) || $g($k . '_from') !== '' || $g($k . '_to') !== '');
$elEventOnly = $elOn(['event_category', 'event_when', 'event_between', 'event_time', 'event_mode', 'seats', 'organizer', 'with_photo']);
$elAdOnly = $elOn(['ad_category', 'advertiser', 'ad_media', 'ad_between']);
$elEvents = $elAds = ['items' => [], 'total' => 0, 'total_pages' => 0];
if ($elType !== 'advertisement' && !($elAdOnly && !$elEventOnly)) {
    $any = $has('event_when') || $g('event_between_from') !== '' || $g('event_between_to') !== ''; // no date chosen: events that are not over
    $elEvents = pl_ent_list(pl_entity('event'), $webCid, ['category' => $g('event_category'), 'sort' => $elSort === 'latest' ? 'recent' : ($g('event_when') === 'Finished' ? 'date_desc' : 'date')] + $_GET,
        $webUid, $elPage, $elPer, $any ? null : 'COALESCE(t.end_date, t.event_date) >= CURDATE()');
}
if ($elType !== 'event' && !($elEventOnly && !$elAdOnly)) {
    $elAds = pl_ent_list(pl_entity('ad'), $webCid, ['category' => $g('ad_category'), 'sort' => $elSort === 'latest' ? 'recent' : ''] + $_GET, $webUid, $elPage, $elPer);
}
$elTotal = $elEvents['total'] + $elAds['total'];
plf_count_reply($elTotal);

$visibleListings = [];
foreach ($elEvents['items'] as $e) { $c = web_event_card($e); $visibleListings[] = [
    'id' => $c['id'], 'url' => $c['url'], 'type' => 'event', 'title' => $c['title'], 'image' => $c['image'], 'category' => $c['category_text'],
    'date' => $c['event_date'], 'time' => $c['time_text'], 'location' => $c['location_text'], 'community' => $c['scope_text'],
    'price' => $c['max_registrations'] ? 'Limited seats' : 'Open entry', 'status' => $c['status_text'], 'description' => mb_strimwidth((string)$c['description'], 0, 160, '…')]; }
foreach ($elAds['items'] as $a) { $c = web_ad_card($a); $visibleListings[] = [
    'id' => $c['id'], 'url' => $c['url'], 'type' => 'advertisement', 'title' => $c['title'], 'image' => $c['image'], 'category' => $c['category_text'],
    'business' => $c['advertiser'], 'location' => $c['scope_text'], 'posted' => $c['posted'], 'featured' => false,
    'description' => mb_strimwidth((string)$c['description'], 0, 160, '…')]; }
include 'header.php';
?>
<style>
.pl-results-main .pl-results-grid:not(.is-list) { grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); }
.el-search { display: flex; align-items: center; height: 44px; margin: 0; border: 1px solid #d3e0ea; border-radius: 12px; background: #fff; overflow: hidden; }
.el-search:focus-within { border-color: #1261a8; box-shadow: 0 0 0 3px rgba(18, 97, 168, .13); }
.el-search input[type=search] { width: 230px; min-width: 0; height: 100%; padding: 0 12px; border: 0; outline: 0; background: transparent; font: 500 14px Inter, sans-serif; color: #092B4C; }
.el-search button { width: 44px; height: 100%; border: 0; background: #1261a8; color: #fff; cursor: pointer; }
@media (max-width: 600px) { .el-search, .el-search input[type=search] { width: 100%; } }
</style>
<?= web_flash_html() ?>
<main class="pl-results-page">
  <section class="pl-results-hero">
    <div class="pl-results-hero__content">
      <span class="pl-results-eyebrow"><i class="fa-solid fa-compass"></i> PEOPLELINK COMMUNITY BOARD</span>
      <h1>Events &amp; Advertisements</h1>
      <p>Explore community events, local business promotions and opportunities that bring people together.</p>
      <div class="pl-results-hero__actions">
        <a href="#plfPanel" data-plf-open="plfPanel" class="pl-results-btn pl-results-btn--light"><i class="fa-solid fa-sliders"></i> Choose Filters</a>
        <a href="events-ads-home.php" class="pl-results-btn pl-results-btn--outline"><i class="fa-solid fa-house"></i> Explore Home</a>
      </div>
    </div>
    <div class="pl-results-hero__visual" aria-hidden="true">
      <div class="pl-results-orbit pl-results-orbit--one"></div>
      <div class="pl-results-orbit pl-results-orbit--two"></div>
      <div class="pl-results-hero-icon"><i class="fa-solid fa-calendar-check"></i></div>
      <span class="pl-results-float pl-results-float--one"><i class="fa-solid fa-bullhorn"></i></span>
      <span class="pl-results-float pl-results-float--two"><i class="fa-solid fa-people-group"></i></span>
    </div>
  </section>

  <section class="pl-results-toolbar">
    <div class="pl-results-summary">
      <div class="pl-results-count"><strong id="plVisibleCount"><?php echo (int)$elTotal; ?></strong><span><?php echo $elTotal === 1 ? 'Listing found' : 'Listings found'; ?></span></div>
      <div class="pl-results-selected">
        <span><i class="fa-solid fa-layer-group"></i> <?php echo plListingEscape($elType === 'event' ? 'Events' : ($elType === 'advertisement' ? 'Advertisements' : 'All listings')); ?></span>
      </div>
    </div>
    <div class="pl-results-controls">
      <form class="el-search" method="get" action="<?= h($elAction) ?>" role="search"><input type="search" name="keyword" value="<?= h($g('keyword')) ?>" placeholder="Event, business or offer" aria-label="Search events and advertisements"><?php if ($elType !== ''): ?><input type="hidden" name="type" value="<?= h($elType) ?>"><?php endif; ?><button type="submit" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button></form>
      <label class="pl-results-sort"><span>Sort by</span><select id="plResultsSort" name="sort">
        <option value="">Upcoming First</option>
        <option value="latest"<?= $elSort === 'latest' ? ' selected' : '' ?>>Recently Added</option>
      </select></label>
    </div>
  </section>

  <section class="pl-results-main">
    <div class="pl-results-section-heading">
      <div><span class="pl-results-kicker">DISCOVER WHAT'S HAPPENING</span><h2>Matching listings</h2><p>Browse the latest events and advertisements from the community.</p></div>
      <div class="pl-results-view-switch" role="group" aria-label="Listing view">
        <button type="button" class="is-active" data-view="grid" aria-label="Grid view"><i class="fa-solid fa-grip"></i></button>
        <button type="button" data-view="list" aria-label="List view"><i class="fa-solid fa-list"></i></button>
      </div>
    </div>

    <div class="plf-layout">
    <?= plf_panel($elGroups, ['action' => $elAction, 'total' => $elTotal, 'noun' => 'listings', 'keep' => $elKeep, 'title' => 'Filter Listings']) ?>
    <div class="plf-results">
    <div class="plf-only-small"><?= plf_toggle($elGroups) ?></div>
    <?= plf_chips($elGroups, $elAction, $_GET, $elKeep) ?>
    <?php if (count($visibleListings) > 0): ?>
    <div class="pl-results-grid" id="plResultsGrid">
      <?php foreach ($visibleListings as $index => $item): ?>
        <?php if ($item['type'] === 'event'): ?>
          <article class="pl-result-card pl-event-result" data-kind="event" data-index="<?php echo $index; ?>" data-title="<?php echo plListingEscape(strtolower($item['title'])); ?>">
            <a class="pl-result-image" href="<?php echo plListingEscape($item['url']); ?>">
              <img src="<?php echo plListingEscape($item['image']); ?>" alt="<?php echo plListingEscape($item['title']); ?>" loading="lazy">
              <span class="pl-result-category"><i class="fa-solid fa-calendar-days"></i> <?php echo plListingEscape($item['category']); ?></span>
              <span class="pl-result-status <?php echo strtolower($item['status']) === 'ongoing' ? 'is-ongoing' : ''; ?>"><?php echo plListingEscape($item['status']); ?></span>
            </a>
            <div class="pl-result-card__body">
              <div class="pl-event-date"><strong><?php echo date('d', strtotime($item['date'])); ?></strong><span><?php echo strtoupper(date('M', strtotime($item['date']))); ?></span></div>
              <div class="pl-result-content">
                <h3><a href="<?php echo plListingEscape($item['url']); ?>"><?php echo plListingEscape($item['title']); ?></a></h3>
                <div class="pl-result-meta"><span><i class="fa-regular fa-clock"></i> <?php echo plListingEscape($item['time']); ?></span><span><i class="fa-solid fa-location-dot"></i> <?php echo plListingEscape($item['location']); ?></span></div>
                <p class="pl-result-description"><?php echo plListingEscape($item['description']); ?></p>
                <div class="pl-event-extra"><span class="pl-price-tag <?php echo $item['price'] === 'Open entry' ? 'is-free' : 'is-paid'; ?>"><?php echo plListingEscape($item['price']); ?></span><span><i class="fa-solid fa-people-group"></i> <?php echo plListingEscape($item['community']); ?></span></div>
                <div class="pl-result-actions"><a class="pl-result-primary" href="<?php echo plListingEscape($item['url']); ?>">View Details <i class="fa-solid fa-arrow-right"></i></a><a class="pl-result-secondary" href="<?php echo plListingEscape($item['url']); ?>#register">Register / Enquire</a></div>
              </div>
            </div>
          </article>
        <?php else: ?>
          <article class="pl-result-card pl-ad-result" data-kind="advertisement" data-index="<?php echo $index; ?>" data-title="<?php echo plListingEscape(strtolower($item['title'])); ?>">
            <a class="pl-result-image" href="<?php echo plListingEscape($item['url']); ?>">
              <img src="<?php echo plListingEscape($item['image']); ?>" alt="<?php echo plListingEscape($item['title']); ?>" loading="lazy">
              <span class="pl-result-category"><i class="fa-solid fa-bullhorn"></i> <?php echo plListingEscape($item['category']); ?></span>
              <?php if (!empty($item['featured'])): ?><span class="pl-result-featured"><i class="fa-solid fa-star"></i> Featured</span><?php endif; ?>
            </a>
            <div class="pl-result-card__body pl-ad-result__body">
              <div class="pl-ad-business"><span class="pl-ad-business__icon"><i class="fa-solid fa-store"></i></span><div><strong><?php echo plListingEscape($item['business']); ?></strong><small><i class="fa-solid fa-location-dot"></i> <?php echo plListingEscape($item['location']); ?></small></div></div>
              <h3><a href="<?php echo plListingEscape($item['url']); ?>"><?php echo plListingEscape($item['title']); ?></a></h3>
              <p class="pl-result-description"><?php echo plListingEscape($item['description']); ?></p>
              <div class="pl-ad-posted"><i class="fa-regular fa-clock"></i> Posted <?php echo plListingEscape($item['posted']); ?></div>
              <div class="pl-result-actions"><a class="pl-result-primary" href="<?php echo plListingEscape($item['url']); ?>">View Details <i class="fa-solid fa-arrow-right"></i></a><a class="pl-result-secondary" href="<?php echo plListingEscape($item['url']); ?>#contact">Contact / Enquire</a></div>
            </div>
          </article>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?= plf_pager($elAction, $elPage, (int)max($elEvents['total_pages'], $elAds['total_pages'])) ?>
    <?php else: ?>
    <div class="pl-results-empty">
      <div class="pl-results-empty__art"><i class="fa-solid fa-magnifying-glass"></i><span><i class="fa-solid fa-calendar-days"></i></span></div>
      <h2>No events or advertisements found</h2>
      <p>We couldn't find listings matching your search. Try changing your keywords or filters.</p>
      <div class="pl-results-empty__actions"><a href="#plfPanel" data-plf-open="plfPanel" class="pl-results-btn pl-results-btn--primary"><i class="fa-solid fa-sliders"></i> Change Filters</a><a href="events-ads-home.php" class="pl-results-btn pl-results-btn--soft">View All Events &amp; Ads</a></div>
    </div>
    <?php endif; ?>
    </div>
    </div>
  </section>

  <section class="pl-results-bottom-cta">
    <div class="pl-results-bottom-cta__icon"><i class="fa-solid fa-bullhorn"></i></div>
    <div><h2>Have an event or business to promote?</h2><p>Share your listing with the PeopleLink community.</p></div>
    <a href="post-event-ad.php" class="pl-results-btn pl-results-btn--light">Create a Listing <i class="fa-solid fa-arrow-right"></i></a>
  </section>
</main>

 
<?php include 'footer.php'; ?>