<?php
// Events & Ads home (live: upcoming approved events + current advertisements for the viewer's community and global ones)
require_once dirname(__DIR__) . '/_web.php';
$ehEvents = array_map('web_event_card', pl_ent_list(pl_entity('event'), $webCid, ['sort' => 'date'], $webUid, 1, 6, 'COALESCE(t.end_date, t.event_date) >= CURDATE()', [])['items']);
$ehPast = array_map('web_event_card', pl_ent_list(pl_entity('event'), $webCid, ['sort' => 'date_desc'], $webUid, 1, 3, 'COALESCE(t.end_date, t.event_date) < CURDATE()', [])['items']); // Completed events
$ehAds = array_map('web_ad_card', pl_ent_list(pl_entity('ad'), $webCid, ['sort' => 'recent'], $webUid, 1, 6)['items']);
$ehCats = pl_categories('events');
$ehIcons = ['community-meet' => 'fa-people-group', 'cultural' => 'fa-masks-theater', 'educational' => 'fa-graduation-cap', 'sports' => 'fa-futbol', 'business-networking' => 'fa-briefcase',
    'health-camp' => 'fa-heart-pulse', 'charity' => 'fa-hand-holding-heart', 'celebration' => 'fa-champagne-glasses', 'live-program' => 'fa-tower-broadcast', 'other' => 'fa-shapes'];
include 'header.php'; ?>
<?= web_flash_html() ?>

<main class="pl-events-page">
  <section class="pl-events-hero">
    <div class="pl-events-hero__content">
      <span class="pl-events-eyebrow"><i class="fa-solid fa-calendar-days"></i> PEOPLELINK COMMUNITY</span>
      <h1>Events &amp; Advertisements</h1>
      <p>Discover community gatherings, local activities, business promotions and opportunities around you.</p>
      <div class="pl-events-hero__actions">
        <a class="pl-btn pl-btn--light" href="events-ads-listings.php"><i class="fa-solid fa-magnifying-glass"></i> Explore Listings</a>
        <a class="pl-btn pl-btn--outline" href="post-event-ad.php"><i class="fa-solid fa-plus"></i> Post an Event or Ad</a>
      </div>
      <div class="pl-events-hero__stats">
        <div><strong>Events</strong><span>Community meetups</span></div>
        <div><strong>Local Ads</strong><span>Promote your business</span></div>
        <div><strong>One Network</strong><span>More ways to connect</span></div>
      </div>
    </div>
    <div class="pl-events-hero__art" aria-hidden="true">
      <div class="pl-art-orbit pl-art-orbit--one"></div>
      <div class="pl-art-orbit pl-art-orbit--two"></div>
      <div class="pl-art-card pl-art-card--main"><i class="fa-solid fa-calendar-check"></i><span>Meet. Connect. Grow.</span></div>
      <div class="pl-art-card pl-art-card--small pl-art-card--top"><i class="fa-solid fa-bullhorn"></i></div>
      <div class="pl-art-card pl-art-card--small pl-art-card--bottom"><i class="fa-solid fa-people-group"></i></div>
    </div>
  </section>

  <section class="pl-events-search-panel" aria-label="Search events and advertisements">
    <div class="pl-section-heading pl-section-heading--compact">
      <div><span class="pl-section-kicker">FIND YOUR NEXT OPPORTUNITY</span><h2>What are you looking for?</h2></div>
    </div>
    <form class="pl-events-search" action="events-ads-listings.php" method="get">
      <label class="pl-search-field"><span>Keyword</span><span class="pl-search-input"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" placeholder="Event, workshop, business..." /></span></label>
      <label class="pl-search-field"><span>Listing type</span><span class="pl-search-input"><i class="fa-solid fa-layer-group"></i><select name="type"><option value="">All listings</option><option value="event">Events</option><option value="advertisement">Advertisements</option></select></span></label>
      <label class="pl-search-field"><span>Location</span><span class="pl-search-input"><i class="fa-solid fa-location-dot"></i><input type="text" name="city" placeholder="City" /></span></label>
      <button class="pl-btn pl-btn--primary" type="submit">Search <i class="fa-solid fa-arrow-right"></i></button>
    </form>
  </section>

  <?php include dirname(__DIR__) . '/_ads_slider.php'; ?>

  <section class="pl-events-section">
    <div class="pl-section-heading">
      <div><span class="pl-section-kicker">EXPLORE BY TYPE</span><h2>Browse the community board</h2><p>Choose a listing type to find what matters to you.</p></div>
      <a class="pl-text-link" href="events-ads-listings.php">View all listings <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="pl-events-type-grid">
      <a class="pl-type-card pl-type-card--blue" href="events-ads-listings.php?type=event"><span class="pl-type-card__icon"><i class="fa-solid fa-calendar-day"></i></span><span><strong>Community Events</strong><small>Gatherings, celebrations and meetups</small></span><i class="fa-solid fa-arrow-up-right-from-square pl-type-card__arrow"></i></a>
      <a class="pl-type-card pl-type-card--green" href="events-ads-listings.php?type=workshop"><span class="pl-type-card__icon"><i class="fa-solid fa-chalkboard-user"></i></span><span><strong>Workshops &amp; Learning</strong><small>Build skills and share knowledge</small></span><i class="fa-solid fa-arrow-up-right-from-square pl-type-card__arrow"></i></a>
      <a class="pl-type-card pl-type-card--orange" href="events-ads-listings.php?type=business"><span class="pl-type-card__icon"><i class="fa-solid fa-store"></i></span><span><strong>Business Promotions</strong><small>Discover local products and services</small></span><i class="fa-solid fa-arrow-up-right-from-square pl-type-card__arrow"></i></a>
      <a class="pl-type-card pl-type-card--purple" href="events-ads-listings.php?type=announcement"><span class="pl-type-card__icon"><i class="fa-solid fa-bullhorn"></i></span><span><strong>Announcements</strong><small>Share useful community updates</small></span><i class="fa-solid fa-arrow-up-right-from-square pl-type-card__arrow"></i></a>
    </div>
  </section>

  <section class="pl-events-section pl-events-section--soft">
    <div class="pl-section-heading">
      <div><span class="pl-section-kicker">SAVE THE DATE</span><h2>Upcoming events</h2><p>Meet people, learn something new and take part in your community.</p></div>
      <a class="pl-text-link" href="events-ads-listings.php?type=event">All events <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="pl-listing-grid">
      <?php if (!$ehEvents): ?>
      <p class="pl-listing-empty">No upcoming events yet. <a href="post-event-ad.php">Post the first event</a> for your community.</p>
      <?php endif; foreach ($ehEvents as $e): ?>
      <article class="pl-listing-card">
        <a class="pl-listing-image" href="<?= h($e['url']) ?>"><img src="<?= h($e['image']) ?>" alt="<?= h($e['title']) ?>" loading="lazy"><span class="pl-listing-label"><?= h($e['category_text']) ?></span></a>
        <div class="pl-listing-body"><div class="pl-event-date"><strong><?= h($e['day']) ?></strong><span><?= h($e['mon']) ?></span></div><div class="pl-listing-main"><h3><a href="<?= h($e['url']) ?>"><?= h($e['title']) ?></a></h3><p><i class="fa-solid fa-location-dot"></i> <?= h($e['location_text']) ?></p><p class="pl-listing-description"><?= h(mb_strimwidth((string)$e['description'], 0, 120, '…')) ?></p><a class="pl-card-link" href="<?= h($e['url']) ?>">View event <i class="fa-solid fa-arrow-right"></i></a></div></div>
      </article>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if ($ehPast): ?>
  <section class="pl-events-section">
    <div class="pl-section-heading">
      <div><span class="pl-section-kicker">LOOK BACK</span><h2>Completed events</h2><p>Recent events that have already taken place in your community.</p></div>
      <a class="pl-text-link" href="events-ads-listings.php?type=event&amp;when=past">All completed events <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="pl-listing-grid">
      <?php foreach ($ehPast as $e): ?>
      <article class="pl-listing-card">
        <a class="pl-listing-image" href="<?= h($e['url']) ?>"><img src="<?= h($e['image']) ?>" alt="<?= h($e['title']) ?>" loading="lazy"><span class="pl-listing-label">Completed</span></a>
        <div class="pl-listing-body"><div class="pl-event-date"><strong><?= h($e['day']) ?></strong><span><?= h($e['mon']) ?></span></div><div class="pl-listing-main"><h3><a href="<?= h($e['url']) ?>"><?= h($e['title']) ?></a></h3><p><i class="fa-solid fa-location-dot"></i> <?= h($e['location_text']) ?></p><a class="pl-card-link" href="<?= h($e['url']) ?>">View event <i class="fa-solid fa-arrow-right"></i></a></div></div>
      </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="pl-events-section">
    <div class="pl-section-heading">
      <div><span class="pl-section-kicker">FROM THE COMMUNITY</span><h2>Latest advertisements</h2><p>Explore services, offers and business announcements shared by members.</p></div>
      <span style="display:flex;gap:18px;flex-wrap:wrap"><a class="pl-text-link" href="global-advertisements.php"><i class="fa-solid fa-globe"></i> Global advertisements</a><a class="pl-text-link" href="events-ads-listings.php?type=advertisement">All advertisements <i class="fa-solid fa-arrow-right"></i></a></span>
    </div>
    <div class="pl-listing-grid pl-listing-grid--ads">
      <?php if (!$ehAds): ?>
      <p class="pl-listing-empty">No advertisements right now. <a href="post-event-ad.php?kind=advertisement">Promote your business</a> here.</p>
      <?php endif; foreach ($ehAds as $a): ?>
      <article class="pl-ad-card"><a class="pl-ad-card__image" href="<?= h($a['url']) ?>"><img src="<?= h($a['image']) ?>" alt="<?= h($a['title']) ?>" loading="lazy"><span><?= h($a['category_text']) ?></span></a><div class="pl-ad-card__body"><div class="pl-ad-meta"><span><i class="fa-solid fa-store"></i> <?= h($a['advertiser']) ?></span><span class="pl-featured-tag"><?= h($a['scope_text']) ?></span></div><h3><a href="<?= h($a['url']) ?>"><?= h($a['title']) ?></a></h3><p><?= h(mb_strimwidth((string)$a['description'], 0, 120, '…')) ?></p><a class="pl-card-link" href="<?= h($a['url']) ?>">View advertisement <i class="fa-solid fa-arrow-right"></i></a></div></article>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="pl-events-promo">
    <div class="pl-events-promo__icon"><i class="fa-solid fa-bullhorn"></i></div>
    <div><span class="pl-section-kicker">HAVE SOMETHING TO SHARE?</span><h2>Put your event or business in the spotlight.</h2><p>Reach people in your community by publishing an event, announcement or advertisement.</p></div>
    <a class="pl-btn pl-btn--primary" href="post-event-ad.php">Create a listing <i class="fa-solid fa-arrow-right"></i></a>
  </section>

  <section class="pl-events-section pl-events-section--categories">
    <div class="pl-section-heading"><div><span class="pl-section-kicker">QUICK DISCOVERY</span><h2>Explore popular categories</h2></div></div>
    <div class="pl-category-chips">
      <?php foreach ($ehCats as $c): ?><a href="events-ads-listings.php?type=event&amp;category=<?= h($c['slug']) ?>"><i class="fa-solid <?= h($ehIcons[$c['slug']] ?? 'fa-calendar-day') ?>"></i> <?= h($c['name']) ?></a><?php endforeach; ?>
    </div>
  </section>

  <section class="pl-events-bottom-cta">
    <div><h2>Your community. Your opportunities.</h2><p>Discover what's happening and stay connected with PeopleLink.</p></div>
    <div class="pl-events-bottom-cta__actions"><a class="pl-btn pl-btn--light" href="events-ads-listings.php">Browse listings</a><a class="pl-btn pl-btn--outline" href="my-events-ads.php">Manage my listings</a></div>
  </section>
</main>

 
<?php include 'footer.php'; ?>