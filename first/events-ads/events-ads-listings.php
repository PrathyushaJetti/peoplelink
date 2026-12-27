<?php
// Events & Ads listings (live: events_list / ads_list with the visitor's filters)
require_once dirname(__DIR__) . '/_web.php';

$selectedType = isset($_GET['type']) ? trim($_GET['type']) : 'all';
$selectedCategory = isset($_GET['category']) ? trim($_GET['category']) : '';
$selectedLocation = isset($_GET['city']) ? trim($_GET['city']) : (isset($_GET['location']) ? trim($_GET['location']) : '');
$selectedDate = isset($_GET['event_date']) ? trim($_GET['event_date']) : '';
$selectedKeyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : (isset($_GET['q']) ? trim($_GET['q']) : '');
$selectedSort = isset($_GET['sort']) ? trim($_GET['sort']) : 'relevant';
$selectedWhen = isset($_GET['when']) ? trim($_GET['when']) : 'upcoming';
$elPage = max(1, (int)($_GET['page'] ?? 1));
$elPer = 12;

function plListingEscape($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function plListingDate($date) { $timestamp = strtotime($date); return $timestamp ? date('d M Y', $timestamp) : $date; }

/* "type" from the home page cards: workshop / business / announcement -> an event category or ads */
$elTypeCat = ['workshop' => 'Educational', 'announcement' => 'Community Meet'];
$elWantEvents = in_array($selectedType, ['all', '', 'event', 'workshop', 'announcement'], true);
$elWantAds = in_array($selectedType, ['all', '', 'advertisement', 'business'], true);
$elCat = $selectedCategory !== '' ? $selectedCategory : ($elTypeCat[$selectedType] ?? '');
$elSort = ['latest' => 'recent', 'recently-added' => 'recent', 'upcoming' => 'date'][$selectedSort] ?? '';

$elEvents = ['items' => [], 'total' => 0, 'total_pages' => 0];
$elAds = ['items' => [], 'total' => 0, 'total_pages' => 0];
$selectedName = trim((string)($_GET['name'] ?? ''));
if ($selectedKeyword === '' && $selectedName !== '') $selectedKeyword = $selectedName;
if ($elCat === '' && !empty($_GET['event_category'])) $elCat = trim((string)$_GET['event_category']);
if ($selectedLocation === '' && !empty($_GET['event_location'])) $selectedLocation = trim((string)$_GET['event_location']);
$selectedStatus = (string)($_GET['event_status'] ?? '');
if ($selectedStatus === 'completed') $selectedWhen = 'past';
if ($elWantEvents) {
    $f = ['q' => $selectedKeyword, 'city' => $selectedLocation, 'category' => $elCat, 'sort' => $elSort ?: ($selectedWhen === 'past' ? 'date_desc' : 'date')];
    $w = [$selectedWhen === 'past' ? 'COALESCE(t.end_date, t.event_date) < CURDATE()' : ($selectedWhen === 'all' ? '1=1' : 'COALESCE(t.end_date, t.event_date) >= CURDATE()')];
    $wa = [];
    if ($selectedDate !== '' && strtotime($selectedDate)) { $w[] = '? BETWEEN t.event_date AND COALESCE(t.end_date, t.event_date)'; $wa[] = date('Y-m-d', strtotime($selectedDate)); }
    if ($selectedStatus === 'ongoing') $w[] = 't.event_date <= CURDATE() AND COALESCE(t.end_date, t.event_date) >= CURDATE()';
    $range = (string)($_GET['date_range'] ?? '');
    if ($range === 'this-week') $w[] = 't.event_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY';
    if ($range === 'this-month') $w[] = 't.event_date BETWEEN CURDATE() AND LAST_DAY(CURDATE())';
    $times = ['morning' => "t.start_time < '12:00'", 'afternoon' => "t.start_time >= '12:00' AND t.start_time < '17:00'", 'evening' => "t.start_time >= '17:00' AND t.start_time < '21:00'", 'night' => "t.start_time >= '21:00'"];
    if (isset($times[$_GET['event_time'] ?? ''])) $w[] = $times[$_GET['event_time']];
    if (!empty($_GET['area'])) { $w[] = '(t.venue LIKE ? OR t.address LIKE ?)'; $wa[] = '%' . $_GET['area'] . '%'; $wa[] = '%' . $_GET['area'] . '%'; }
    $elEvents = pl_ent_list(pl_entity('event'), $webCid, $f, $webUid, $elPage, $elPer, implode(' AND ', $w), $wa);
}
$selectedAdLoc = trim((string)($_GET['ad_location'] ?? '')) ?: $selectedLocation;
/* an event category filter does not apply to ads */
if ($elWantAds && ($selectedCategory === '' || $selectedType === 'advertisement')) {
    $aw = '1=1'; $aa = [];
    if ($selectedAdLoc !== '') { $aw = '(t.description LIKE ? OR t.title LIKE ? OR t.advertiser LIKE ?)'; $aa = array_fill(0, 3, "%$selectedAdLoc%"); }
    $elAds = pl_ent_list(pl_entity('ad'), $webCid, ['q' => $selectedKeyword, 'placement' => $_GET['placement'] ?? '', 'sort' => 'recent'], $webUid, $elPage, $elPer, $aw, $aa);
}
$elTotal = $elEvents['total'] + $elAds['total'];
$elMore = $elPage < max($elEvents['total_pages'], $elAds['total_pages']);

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
<?= web_flash_html() ?>
<main class="pl-results-page">
  <section class="pl-results-hero">
    <div class="pl-results-hero__content">
      <span class="pl-results-eyebrow"><i class="fa-solid fa-compass"></i> PEOPLELINK COMMUNITY BOARD</span>
      <h1>Events &amp; Advertisements</h1>
      <p>Explore community events, local business promotions and opportunities that bring people together.</p>
      <div class="pl-results-hero__actions">
        <a href="events-ads-search.php" class="pl-results-btn pl-results-btn--light"><i class="fa-solid fa-sliders"></i> Edit Filters</a>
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
        <span><i class="fa-solid fa-layer-group"></i> <?php echo plListingEscape($selectedType === 'event' ? 'Events' : ($selectedType === 'advertisement' ? 'Advertisements' : 'All listings')); ?></span>
        <?php if ($selectedCategory !== ''): ?><span><i class="fa-solid fa-shapes"></i> <?php echo plListingEscape($selectedCategory); ?></span><?php endif; ?>
        <?php if ($selectedLocation !== ''): ?><span><i class="fa-solid fa-location-dot"></i> <?php echo plListingEscape($selectedLocation); ?></span><?php endif; ?>
        <?php if ($selectedDate !== ''): ?><span><i class="fa-regular fa-calendar"></i> <?php echo plListingEscape($selectedDate); ?></span><?php endif; ?>
        <?php if ($selectedKeyword !== ''): ?><span><i class="fa-solid fa-magnifying-glass"></i> <?php echo plListingEscape($selectedKeyword); ?></span><?php endif; ?>
      </div>
    </div>
    <div class="pl-results-controls">
      <a href="events-ads-search.php" class="pl-results-edit"><i class="fa-solid fa-pen-to-square"></i> Edit Filters</a>
      <label class="pl-results-sort"><span>Sort by</span><select id="plResultsSort" name="sort">
        <option value="relevant" <?php echo $selectedSort === 'relevant' ? 'selected' : ''; ?>>Most Relevant</option>
        <option value="latest" <?php echo $selectedSort === 'latest' ? 'selected' : ''; ?>>Latest</option>
        <option value="upcoming" <?php echo $selectedSort === 'upcoming' ? 'selected' : ''; ?>>Upcoming First</option>
        <option value="recently-added" <?php echo $selectedSort === 'recently-added' ? 'selected' : ''; ?>>Recently Added</option>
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
    <?php if ($elMore): ?><div class="pl-results-load-wrap"><a class="pl-results-load" href="<?php echo plListingEscape(web_qs(['page' => $elPage + 1])); ?>">Next page <i class="fa-solid fa-chevron-right"></i></a></div><?php endif; ?>
    <?php else: ?>
    <div class="pl-results-empty">
      <div class="pl-results-empty__art"><i class="fa-solid fa-magnifying-glass"></i><span><i class="fa-solid fa-calendar-days"></i></span></div>
      <h2>No events or advertisements found</h2>
      <p>We couldn't find listings matching your search. Try changing your keywords or filters.</p>
      <div class="pl-results-empty__actions"><a href="events-ads-search.php" class="pl-results-btn pl-results-btn--primary"><i class="fa-solid fa-sliders"></i> Modify Filters</a><a href="events-ads-home.php" class="pl-results-btn pl-results-btn--soft">View All Events &amp; Ads</a></div>
    </div>
    <?php endif; ?>
  </section>

  <section class="pl-results-bottom-cta">
    <div class="pl-results-bottom-cta__icon"><i class="fa-solid fa-bullhorn"></i></div>
    <div><h2>Have an event or business to promote?</h2><p>Share your listing with the PeopleLink community.</p></div>
    <a href="post-event-ad.php" class="pl-results-btn pl-results-btn--light">Create a Listing <i class="fa-solid fa-arrow-right"></i></a>
  </section>
</main>

 
<?php include 'footer.php'; ?>