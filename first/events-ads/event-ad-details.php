<?php
// Event / Advertisement details (live: events_details / ads_details). ?type=event|ad&id=
require_once dirname(__DIR__) . '/_web.php';
$listingId = (int)($_GET['id'] ?? 0);
$listingType = strtolower(trim((string)($_GET['type'] ?? 'event')));
$isAd = in_array($listingType, ['advertisement', 'ad'], true);
$isEvent = !$isAd;
$edRes = $listingId ? web_call($isAd ? 'ads_details' : 'events_details', ['id' => $listingId]) : ['error' => 'missing'];
if (!empty($edRes['error'])) {
    flash('This ' . ($isAd ? 'advertisement' : 'event') . ' is not available. It may be over or was removed.', 'error');
    header('Location: events-ads-listings.php?type=' . ($isAd ? 'advertisement' : 'event')); exit;
}
$c = $isAd ? web_ad_card($edRes['item']) : web_event_card($edRes['item']);
$edOwn = !empty($c['is_own']);
$edRow = pl_entity_row(pl_entity($isAd ? 'ad' : 'event'), $listingId);
$edLive = ($edRow['status'] ?? '') === 'approved';
$edPhone = (string)($c['contact_phone'] ?? '');
$edEmail = (string)($c['contact_email'] ?? '');
$edWa = preg_replace('/\D+/', '', (string)($c['whatsapp'] ?? '') ?: $edPhone); if (strlen($edWa) === 10) $edWa = '91' . $edWa;
if ($isEvent) {
    $edRegCount = (int)scalar("SELECT COUNT(*) FROM enquiries WHERE entity='events' AND entity_id=? AND kind='register'", [$listingId]);
    $edSeats = pl_event_seats_taken($listingId); // seats booked (a registration can book several)
    $edMySeats = $webUid ? (int)scalar("SELECT GREATEST(COALESCE(seats,1),1) FROM enquiries WHERE entity='events' AND entity_id=? AND kind='register' AND user_id=? LIMIT 1", [$listingId, $webUid]) : 0;
    $edRegistered = $edMySeats > 0;
    $edFull = $c['max_registrations'] && $edSeats >= $c['max_registrations'];
    $edDeadline = (string)($edRow['registration_deadline'] ?? '');
    $edRegOpen = (int)($edRow['registration_open'] ?? 1) === 1;
    $edClosed = $edDeadline !== '' && $edDeadline < date('Y-m-d');
    $item = [
        'title' => $c['title'], 'image' => $c['image'], 'category' => $c['category_text'], 'date' => $c['date_text'],
        'time' => $c['time_text'], 'venue' => $c['location_text'], 'community' => $c['scope_text'],
        'price' => $c['past'] ? 'Event completed' : ($edFull ? 'Registrations full' : ($c['max_registrations'] ? max(0, $c['max_registrations'] - $edSeats) . ' seats left' : 'Open entry')),
        'organiser' => $c['organizer'] ?: 'Community member', 'description' => (string)$c['description'],
        'address' => trim(implode(', ', array_filter([$c['venue'], $c['address'], $c['city'], $c['state']]))),
        'registration' => (string)$c['registration_details'], 'live_url' => (string)$c['live_link'], 'reg_link' => (string)$c['registration_link'],
    ];
} else {
    $item = [
        'title' => $c['title'], 'image' => $c['image'], 'business' => $c['advertiser'], 'category' => $c['category_text'], 'location' => $c['scope_text'],
        'posted' => $c['posted'], 'valid_until' => $c['end_date'] ? date('d M Y', strtotime($c['end_date'])) : '', 'description' => (string)$c['description'],
        'website' => (string)$c['link'], 'whatsapp' => $edWa ? 'https://wa.me/' . $edWa : '',
        'starts' => $c['start_date'] ? date('d M Y', strtotime($c['start_date'])) : '', 'about' => (string)($c['advertiser_about'] ?? ''), 'city' => (string)($c['advertiser_city'] ?? ''),
        'address' => implode(', ', array_filter([trim((string)($c['address'] ?? '')), trim((string)($c['advertiser_city'] ?? ''))])),
    ];
    // Call-to-action button (Call Now -> phone; others -> website, else the enquiry form)
    $edCtaLabel = (string)($c['cta_label'] ?? '') ?: 'Learn More';
    $edCtaUrl = $edCtaLabel === 'Call Now' && $edPhone ? 'tel:' . preg_replace('/[^\d+]/', '', $edPhone) : ($item['website'] ?: '');
}
$edMore = fn(array $f) => pl_ent_list(pl_entity($isAd ? 'ad' : 'event'), $isAd ? $webCid : $webViewCid, $f, $webUid, 1, 4)['items'];
$edRelated = [];
foreach ($isAd ? $edMore(['sort' => 'recent']) : array_merge($edMore(['category_id' => $c['category_id'], 'sort' => 'date']), $edMore(['sort' => 'date'])) as $r)
    if ((int)$r['id'] !== $listingId) $edRelated[$r['id']] = $isAd ? web_ad_card($r) : web_event_card($r);
$edRelated = array_slice($edRelated, 0, 3);
$edPhotos = pl_media(pl_entity($isAd ? 'ad' : 'event'), $listingId, 'image');
if (!empty($edRow[$isAd ? 'banner' : 'image'])) array_unshift($edPhotos, ['url' => $edRow[$isAd ? 'banner' : 'image'], 'thumbnail_url' => pl_thumb($edRow[$isAd ? 'banner' : 'image'])]);
$edVideo = pl_video_embed($c['video_link'] ?? null);
$edStream = $isEvent ? pl_video_embed($c['live_link'] ?? null) : null;
// opened from a shared link by a member of another community: reading only
$edOther = $isEvent && $webUser && !$edOwn && $webUser['role'] !== 'admin' && $c['visibility_type'] !== 'global' && (int)$c['community_id'] !== $webCid;
$edEnqUrl = 'event-registration-enquiry.php?type=' . ($isAd ? 'advertisement-enquiry' : 'event-enquiry') . '&id=' . $listingId;
$edRegUrl = 'event-registration-enquiry.php?type=event-registration&id=' . $listingId;
$edPara = fn($s) => nl2br(htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'));

function plDetailEscape($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$plMeta = ['title' => $item['title'], 'url' => pl_share_links($isAd, $listingId, '')['url'], 'image' => $edPhotos[0]['url'] ?? $item['image'],
    'text' => implode('. ', array_filter([$isEvent ? $item['date'] . ', ' . $item['venue'] : $item['business'] . ($item['city'] !== '' ? ', ' . $item['city'] : ''), $item['description']]))];
include 'header.php';
?>
<?= web_flash_html() ?>
<?= web_js_boot() ?>
<link rel="stylesheet" href="ads.css?v=<?= @filemtime(__DIR__ . '/ads.css') ?>">
<main class="pl-detail-page">
  <section class="pl-detail-hero">
    <div class="pl-detail-hero__content">
      <?php if (!$edLive): ?><div class="plv-flash is-error" style="margin:0 0 14px"><i class="fa-solid fa-circle-info"></i><span>Only you can see this listing. Status: <?= h(pl_status_label($edRow['status'] ?? 'pending')) ?><?= ($edRow['status'] ?? '') === 'pending' ? ' — waiting for admin approval.' : '' ?></span></div><?php endif; ?>
      <a href="events-ads-listings.php?type=<?php echo $isEvent ? 'event' : 'advertisement'; ?>" class="pl-detail-back"><i class="fa-solid fa-arrow-left"></i> <?php echo $isEvent ? 'All events' : 'All advertisements'; ?></a>
      <span class="pl-detail-eyebrow"><i class="fa-solid <?php echo $isEvent ? 'fa-calendar-days' : 'fa-bullhorn'; ?>"></i> PEOPLELINK <?php echo $isEvent ? 'COMMUNITY EVENT' : 'COMMUNITY ADVERTISEMENT'; ?></span>
      <h1><?php echo plDetailEscape($item['title']); ?></h1>
      <p><?php echo plDetailEscape(mb_strimwidth($item['description'], 0, 180, '…')); ?></p>
      <div class="pl-detail-hero__tags">
        <span><i class="fa-solid fa-shapes"></i> <?php echo plDetailEscape($item['category']); ?></span>
        <span><i class="fa-solid fa-location-dot"></i> <?php echo plDetailEscape($isEvent ? $item['venue'] : $item['location']); ?></span>
        <?php if ($isEvent): ?><span class="pl-detail-status"><i class="fa-solid fa-circle-check"></i> <?php echo plDetailEscape($item['price']); ?></span><?php endif; ?>
      </div>
    </div>
    <div class="pl-detail-hero__art" aria-hidden="true">
      <div class="pl-detail-orbit pl-detail-orbit--one"></div>
      <div class="pl-detail-orbit pl-detail-orbit--two"></div>
      <div class="pl-detail-hero-icon"><i class="fa-solid <?php echo $isEvent ? 'fa-calendar-check' : 'fa-store'; ?>"></i></div>
      <span class="pl-detail-float pl-detail-float--one"><i class="fa-solid fa-star"></i></span>
      <span class="pl-detail-float pl-detail-float--two"><i class="fa-solid fa-people-group"></i></span>
    </div>
  </section>

  <section class="pl-detail-layout">
    <div class="pl-detail-main">
      <article class="pl-detail-media-card">
        <?php if ($edPhotos): ?>
        <div class="pg-main"><img class="pg-bg" src="<?php echo h($edPhotos[0]['url']); ?>" alt="" aria-hidden="true"><img class="pg-img" src="<?php echo h($edPhotos[0]['url']); ?>" alt="<?php echo h($item['title']); ?>"></div>
        <?php if (count($edPhotos) > 1): ?><div class="pg-thumbs"><?php foreach ($edPhotos as $i => $m): ?><button type="button" data-url="<?php echo h($m['url']); ?>" aria-label="Photo <?php echo $i + 1; ?>"<?php echo $i ? '' : ' class="is-on"'; ?>><img src="<?php echo h($m['thumbnail_url']); ?>" alt="" loading="lazy"></button><?php endforeach; ?></div><?php endif; ?>
        <?php else: ?>
        <div class="pl-detail-main-image">
          <img src="<?php echo plDetailEscape($item['image']); ?>" alt="<?php echo plDetailEscape($item['title']); ?>">
          <span class="pl-detail-image-label"><i class="fa-solid <?php echo $isEvent ? 'fa-calendar-days' : 'fa-bullhorn'; ?>"></i> <?php echo $isEvent ? 'Event details' : 'Advertisement details'; ?></span>
        </div>
        <?php endif; ?>
        <div class="pl-detail-main-content">
          <?php if ($isEvent): ?>
            <div class="pl-detail-date-tile"><strong><?php echo h($c['day']); ?></strong><span><?php echo h($c['mon']); ?></span><small><?php echo date('Y', strtotime($c['event_date'])); ?></small></div>
          <?php else: ?>
            <div class="pl-detail-business-avatar"><i class="fa-solid fa-store"></i></div>
          <?php endif; ?>
          <div class="pl-detail-main-title">
            <span class="pl-detail-kicker"><?php echo $isEvent ? 'SAVE THE DATE' : 'COMMUNITY BUSINESS LISTING'; ?></span>
            <h2><?php echo plDetailEscape($item['title']); ?></h2>
            <p><?php echo $isEvent ? '<i class="fa-solid fa-location-dot"></i> ' . plDetailEscape($item['venue']) : '<i class="fa-solid fa-building"></i> ' . plDetailEscape($item['business']); ?></p>
          </div>
          <?php if ($edLive): ?><button type="button" class="pl-detail-icon-button" id="plShareButton" aria-label="Share"><i class="fa-solid fa-share-nodes"></i></button><?php endif; ?>
        </div>
      </article>

      <?php if ($isEvent): ?>
        <section class="pl-detail-panel">
          <div class="pl-detail-panel-heading"><span class="pl-detail-panel-icon pl-icon-blue"><i class="fa-regular fa-file-lines"></i></span><div><span class="pl-detail-kicker">EVENT OVERVIEW</span><h2>About the Event</h2></div></div>
          <p class="pl-detail-body-copy"><?php echo $item['description'] !== '' ? $edPara($item['description']) : 'Details will be shared soon.'; ?></p>
          <h3 class="pl-detail-subheading">Who Can Attend</h3>
          <p class="pl-detail-body-copy"><?php echo plDetailEscape($c['visibility_type'] === 'global' ? 'Open to members of all communities on PeopleLink.' : 'Members of the ' . ($c['community_name'] ?: 'community') . ' community.'); ?></p>
          <?php if ($item['registration'] !== ''): ?><h3 class="pl-detail-subheading">Registration Information</h3>
          <p class="pl-detail-body-copy"><?php echo $edPara($item['registration']); ?></p><?php endif; ?>
        </section>

        <section class="pl-detail-panel">
          <div class="pl-detail-panel-heading"><span class="pl-detail-panel-icon pl-icon-green"><i class="fa-solid fa-list-check"></i></span><div><span class="pl-detail-kicker">PLAN YOUR VISIT</span><h2>Date &amp; Time</h2></div></div>
          <div class="pl-detail-timeline">
            <div class="pl-detail-timeline-item"><span class="pl-detail-timeline-dot"></span><time><?php echo plDetailEscape($item['date']); ?></time><strong><?php echo plDetailEscape($item['time']); ?></strong></div>
            <?php if ($c['max_registrations']): ?><div class="pl-detail-timeline-item"><span class="pl-detail-timeline-dot"></span><time>Seats</time><strong><?php echo (int)$edSeats; ?> of <?php echo (int)$c['max_registrations']; ?> seats booked</strong></div><?php endif; ?>
            <?php if ($edDeadline !== ''): ?><div class="pl-detail-timeline-item"><span class="pl-detail-timeline-dot"></span><time>Registration closes</time><strong><?php echo h(date('D, d M Y', strtotime($edDeadline))); ?><?php echo $edClosed ? ' (closed)' : ''; ?></strong></div><?php endif; ?>
          </div>
        </section>

        <section class="pl-detail-panel">
          <div class="pl-detail-panel-heading"><span class="pl-detail-panel-icon pl-icon-orange"><i class="fa-solid fa-map-location-dot"></i></span><div><span class="pl-detail-kicker">GETTING THERE</span><h2>Venue Information</h2></div></div>
          <div class="pl-detail-location-box"><span class="pl-detail-location-icon"><i class="fa-solid fa-location-dot"></i></span><div><h3><?php echo plDetailEscape($item['venue']); ?></h3><p><?php echo plDetailEscape($item['address'] ?: 'Please contact the organiser for directions.'); ?></p><?php if ($item['address']): ?><p><a href="https://www.google.com/maps/search/?api=1&amp;query=<?php echo urlencode($item['address']); ?>" target="_blank" rel="noopener">Open in Google Maps <i class="fa-solid fa-arrow-up-right-from-square"></i></a></p><?php endif; ?></div></div>
        </section>
      <?php else: ?>
        <section class="pl-detail-panel">
          <div class="pl-detail-panel-heading"><span class="pl-detail-panel-icon pl-icon-blue"><i class="fa-regular fa-file-lines"></i></span><div><span class="pl-detail-kicker">ADVERTISEMENT OVERVIEW</span><h2>About This Listing</h2></div></div>
          <p class="pl-detail-body-copy"><?php echo $item['description'] !== '' ? $edPara($item['description']) : 'Details will be shared soon.'; ?></p>
        </section>
        <section class="pl-detail-panel">
          <div class="pl-detail-panel-heading"><span class="pl-detail-panel-icon pl-icon-green"><i class="fa-solid fa-tags"></i></span><div><span class="pl-detail-kicker">PRICE &amp; VALIDITY</span><h2>Offer Details</h2></div></div>
          <div class="pl-detail-offer-grid"><div><span>Advertiser</span><strong><?php echo plDetailEscape($item['business']); ?></strong></div><div><span>Posted on</span><strong><?php echo plDetailEscape($item['posted']); ?></strong></div><div><span>Campaign runs</span><strong><?php echo plDetailEscape(($item['starts'] ?: 'Now') . ' – ' . ($item['valid_until'] ?: 'Ongoing')); ?></strong></div></div>
          <?php if ($item['about'] !== ''): ?><h3 class="pl-detail-subheading" style="margin-top:18px">About <?php echo plDetailEscape($item['business']); ?></h3><p class="pl-detail-body-copy"><?php echo $edPara($item['about']); ?></p><?php endif; ?>
        </section>
      <?php endif; ?>

      <?php if ($edVideo || !empty($c['video_file'])): ?>
        <section class="pl-detail-panel">
          <div class="pl-detail-panel-heading"><span class="pl-detail-panel-icon pl-icon-orange"><i class="fa-solid fa-play"></i></span><div><h2>Video</h2></div></div>
          <?php if ($edVideo): ?><iframe class="pg-video" src="<?php echo h($edVideo); ?>" title="<?php echo h($item['title']); ?>" loading="lazy" allow="encrypted-media; picture-in-picture" allowfullscreen></iframe><?php endif; ?>
          <?php if (!empty($c['video_file'])): ?><video class="pg-video" src="<?php echo h($c['video_file']); ?>" controls preload="metadata" style="<?php echo $edVideo ? 'margin-top:14px' : ''; ?>"></video><?php endif; ?>
        </section>
      <?php endif; ?>
      <?php if ($isEvent && !empty($item['live_url'])): ?>
        <section class="pl-detail-live-card"><span class="pl-detail-live-icon"><i class="fa-solid fa-play"></i></span><div><h2>Join the live program</h2><p>The organiser has provided an external live program link.</p></div><a href="<?php echo plDetailEscape($item['live_url']); ?>" target="_blank" rel="noopener noreferrer" class="pl-detail-primary-button">Watch Live / Join Live <i class="fa-solid fa-arrow-up-right-from-square"></i></a></section>
        <?php if ($edStream): ?><iframe class="pg-video" src="<?php echo h($edStream); ?>" title="<?php echo h($item['title']); ?>, live" loading="lazy" allow="encrypted-media; picture-in-picture" allowfullscreen></iframe><?php endif; ?>
      <?php endif; ?>
    </div>

    <aside class="pl-detail-sidebar">
      <section class="pl-detail-side-card">
        <span class="pl-detail-kicker"><?php echo $isEvent ? 'EVENT INFORMATION' : 'ADVERTISEMENT INFORMATION'; ?></span>
        <h2><?php echo $isEvent ? 'At a glance' : 'Listing at a glance'; ?></h2>
        <?php if ($isEvent): ?>
          <div class="pl-detail-info-row"><span class="pl-detail-info-icon pl-icon-blue"><i class="fa-regular fa-calendar"></i></span><div><small>Date</small><strong><?php echo plDetailEscape($item['date']); ?></strong></div></div>
          <div class="pl-detail-info-row"><span class="pl-detail-info-icon pl-icon-green"><i class="fa-regular fa-clock"></i></span><div><small>Time</small><strong><?php echo plDetailEscape($item['time']); ?></strong></div></div>
          <div class="pl-detail-info-row"><span class="pl-detail-info-icon pl-icon-orange"><i class="fa-solid fa-ticket"></i></span><div><small>Entry</small><strong><?php echo plDetailEscape($item['price']); ?></strong></div></div>
          <?php if ($edDeadline !== '' && !$c['past']): ?><div class="pl-detail-info-row"><span class="pl-detail-info-icon pl-icon-blue"><i class="fa-solid fa-hourglass-half"></i></span><div><small>Register by</small><strong><?php echo h(date('d M Y', strtotime($edDeadline))); ?><?php echo $edClosed ? ' — closed' : ''; ?></strong></div></div><?php endif; ?>
          <div class="pl-detail-info-row"><span class="pl-detail-info-icon pl-icon-purple"><i class="fa-solid fa-people-group"></i></span><div><small>Community</small><strong><?php echo plDetailEscape($item['community']); ?></strong></div></div>
          <div class="pl-detail-info-row"><span class="pl-detail-info-icon pl-icon-pink"><i class="fa-solid fa-user-tie"></i></span><div><small>Organiser</small><strong><?php echo plDetailEscape($item['organiser']); ?></strong></div></div>
        <?php else: ?>
          <?php if (!empty($c['is_featured'])): ?><div class="pl-detail-info-row"><span class="pl-detail-info-icon pl-icon-orange"><i class="fa-solid fa-star"></i></span><div><small>Placement</small><strong>Featured advertisement</strong></div></div><?php endif; ?>
          <div class="pl-detail-info-row"><span class="pl-detail-info-icon pl-icon-blue"><i class="fa-solid fa-store"></i></span><div><small>Advertiser</small><strong><?php echo plDetailEscape($item['business']); ?><?php echo $item['city'] !== '' ? ' · ' . plDetailEscape($item['city']) : ''; ?></strong></div></div>
          <div class="pl-detail-info-row"><span class="pl-detail-info-icon pl-icon-green"><i class="fa-solid fa-shapes"></i></span><div><small>Category</small><strong><?php echo plDetailEscape($item['category']); ?></strong></div></div>
          <div class="pl-detail-info-row"><span class="pl-detail-info-icon pl-icon-orange"><i class="fa-solid fa-location-dot"></i></span><div><small>Location</small><strong><?php echo plDetailEscape($item['location']); ?></strong></div></div>
          <div class="pl-detail-info-row"><span class="pl-detail-info-icon pl-icon-purple"><i class="fa-regular fa-calendar"></i></span><div><small>Posted</small><strong><?php echo plDetailEscape($item['posted']); ?></strong></div></div>
          <?php if (!empty($item['valid_until'])): ?><div class="pl-detail-info-row"><span class="pl-detail-info-icon pl-icon-pink"><i class="fa-solid fa-hourglass-end"></i></span><div><small>Offer ends</small><strong><?php echo plDetailEscape($item['valid_until']); ?></strong></div></div><?php endif; ?>
        <?php endif; ?>
        <div class="pl-detail-side-actions">
          <?php if ($isEvent): ?>
            <?php if ($edOwn): ?>
            <a href="post-event-ad.php?edit=<?php echo $listingId; ?>&amp;kind=event" class="pl-detail-primary-button"><i class="fa-solid fa-pen"></i> Edit Event</a>
            <a href="my-events-ads.php?attendees=<?php echo $listingId; ?>#attendees" class="pl-detail-secondary-button"><i class="fa-solid fa-users"></i> Attendees (<?php echo (int)$edRegCount; ?>)</a>
            <?php elseif ($c['past']): ?>
            <span class="pl-detail-secondary-button"><i class="fa-solid fa-circle-check"></i> This event is over</span>
            <?php elseif ($edOther): ?>
            <span class="pl-detail-secondary-button"><i class="fa-solid fa-circle-info"></i> For <?php echo h($c['community_name'] ?: 'community'); ?> members</span>
            <?php elseif ($edRegistered): ?>
            <span class="pl-detail-primary-button"><i class="fa-solid fa-circle-check"></i> You are registered<?php echo $edMySeats > 1 ? ' (' . $edMySeats . ' seats)' : ''; ?></span>
            <button type="button" class="pl-detail-secondary-button" id="edCancelReg"><i class="fa-solid fa-xmark"></i> Cancel registration</button>
            <?php elseif (!$edRegOpen): ?>
            <?php if (!$item['reg_link']): ?><span class="pl-detail-secondary-button"><i class="fa-solid fa-circle-info"></i> No registration needed</span><?php endif; ?>
            <?php elseif ($edClosed): ?>
            <span class="pl-detail-secondary-button"><i class="fa-solid fa-lock"></i> Registration closed</span>
            <?php elseif ($edFull): ?>
            <span class="pl-detail-secondary-button"><i class="fa-solid fa-ban"></i> Registrations full</span>
            <?php elseif ($edLive): ?>
            <a href="<?php echo h($edRegUrl); ?>" class="pl-detail-primary-button"><i class="fa-solid fa-ticket"></i> Register</a>
            <?php endif; ?>
            <?php if ($item['reg_link']): ?><a href="<?php echo h($item['reg_link']); ?>" target="_blank" rel="noopener noreferrer" class="pl-detail-secondary-button"><i class="fa-solid fa-arrow-up-right-from-square"></i> Organiser's registration page</a><?php endif; ?>
            <?php if (!$edOwn && $edLive && !$edOther): ?><a href="<?php echo h($edEnqUrl); ?>" class="pl-detail-secondary-button"><i class="fa-regular fa-message"></i> Enquire</a>
            <button type="button" class="pl-detail-secondary-button" id="edSaveBtn"><i class="<?php echo !empty($c['saved']) ? 'fa-solid' : 'fa-regular'; ?> fa-bookmark"></i> <span><?php echo !empty($c['saved']) ? 'Saved' : 'Save Event'; ?></span></button><?php endif; ?>
          <?php else: ?>
            <?php if ($edOwn): ?><a href="post-event-ad.php?edit=<?php echo $listingId; ?>&amp;kind=advertisement" class="pl-detail-primary-button"><i class="fa-solid fa-pen"></i> Edit Advertisement</a><?php elseif ($edLive): ?><?php if ($edCtaUrl !== ''): ?><a href="<?php echo h($edCtaUrl); ?>"<?php echo strpos($edCtaUrl, 'tel:') === 0 ? '' : ' target="_blank" rel="noopener noreferrer sponsored"'; ?> class="pl-detail-primary-button" data-ad-cta><i class="fa-solid <?php echo $edCtaLabel === 'Call Now' ? 'fa-phone' : 'fa-arrow-up-right-from-square'; ?>"></i> <?php echo plDetailEscape($edCtaLabel); ?></a><?php endif; ?>
            <a href="<?php echo h($edEnqUrl); ?>" class="<?php echo $edCtaUrl !== '' ? 'pl-detail-secondary-button' : 'pl-detail-primary-button'; ?>"><i class="fa-regular fa-message"></i> Contact / Enquire</a>
            <button type="button" class="pl-detail-secondary-button" id="edSaveBtn"><i class="<?php echo !empty($c['saved']) ? 'fa-solid' : 'fa-regular'; ?> fa-bookmark"></i> <span><?php echo !empty($c['saved']) ? 'Saved' : 'Save Advertisement'; ?></span></button><?php endif; ?>
            <?php if (!empty($item['whatsapp'])): ?><a href="<?php echo plDetailEscape($item['whatsapp']); ?>" target="_blank" rel="noopener noreferrer" class="pl-detail-whatsapp-button"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a><?php endif; ?>
            <?php if (!empty($item['website']) && ($edOwn || !$edLive || $edCtaUrl !== $item['website'])): ?><a href="<?php echo plDetailEscape($item['website']); ?>" target="_blank" rel="noopener noreferrer" class="pl-detail-secondary-button"><i class="fa-solid fa-arrow-up-right-from-square"></i> Visit Website</a><?php endif; ?>
          <?php endif; ?>
          <?php if ($edOwn): ?><button type="button" class="pl-detail-secondary-button pl-detail-delete" id="edDeleteBtn"><i class="fa-regular fa-trash-can"></i> Delete <?php echo $isEvent ? 'Event' : 'Advertisement'; ?></button><?php endif; ?>
        </div>
        <?php if ($edLive) include __DIR__ . '/_share.php'; ?>
      </section>

      <section class="pl-detail-side-card pl-detail-contact-card" id="contact">
        <span class="pl-detail-kicker">NEED MORE INFORMATION?</span>
        <h2><?php echo $isEvent ? 'Contact the organiser' : 'Contact the advertiser'; ?></h2>
        <?php if (!$webUser && $isEvent && !$edPhone && !$edEmail): ?>
        <p>Login to see the organiser's contact details.</p>
        <a href="<?php echo h(DASHBOARD_URL . 'login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '')); ?>" class="pl-detail-primary-button"><i class="fa-regular fa-user"></i> Login</a>
        <?php else: ?>
        <?php if ($edPhone): ?><p><i class="fa-solid fa-phone"></i> <a href="tel:<?php echo h(preg_replace('/[^\d+]/', '', $edPhone)); ?>"><?php echo h($edPhone); ?></a></p><?php endif; ?>
        <?php if ($edEmail): ?><p><i class="fa-regular fa-envelope"></i> <a href="mailto:<?php echo h($edEmail); ?>"><?php echo h($edEmail); ?></a></p><?php endif; ?>
        <?php if ($isAd && trim($item['address']) !== ''): ?><p><i class="fa-solid fa-location-dot"></i> <?php echo h($item['address']); ?></p><?php endif; ?>
        <?php if (!$edPhone && !$edEmail): ?><p>Send a message through PeopleLink and the <?php echo $isEvent ? 'organiser' : 'advertiser'; ?> will reply to you.</p><?php endif; ?>
        <?php if (!$edOwn && $edLive && !$edOther): ?><a href="<?php echo h($edEnqUrl); ?>" class="pl-detail-primary-button"><i class="fa-regular fa-paper-plane"></i> Send an Enquiry</a>
        <button type="button" class="pl-detail-secondary-button" id="edReportBtn" style="margin-top:10px"><i class="fa-regular fa-flag"></i> Report this listing</button><?php endif; ?>
        <?php endif; ?>
      </section>
    </aside>
  </section>

  <section class="pl-detail-related">
    <div class="pl-detail-related-heading"><div><span class="pl-detail-kicker">KEEP EXPLORING</span><h2>More <?php echo $isEvent ? 'Events' : 'Advertisements'; ?></h2></div><a href="events-ads-listings.php?type=<?php echo $isEvent ? 'event' : 'advertisement'; ?>" class="pl-detail-view-more">View More <i class="fa-solid fa-arrow-right"></i></a></div>
    <div class="pl-detail-related-grid">
      <?php foreach ($edRelated as $r): ?>
      <article class="pl-detail-related-card"><a href="<?php echo h($r['url']); ?>" class="pl-detail-related-image"><img src="<?php echo h($r['image']); ?>" alt="<?php echo h($r['title']); ?>" loading="lazy"><span><?php echo h($r['category_text']); ?></span></a><div><h3><?php echo h($r['title']); ?></h3><p><i class="fa-solid <?php echo $isEvent ? 'fa-calendar-days' : 'fa-store'; ?>"></i> <?php echo h($isEvent ? $r['date_text'] : $r['advertiser']); ?></p><a href="<?php echo h($r['url']); ?>">View Details <i class="fa-solid fa-arrow-right"></i></a></div></article>
      <?php endforeach; ?>
      <?php if (count($edRelated) < 3): ?>
      <article class="pl-detail-related-card"><a href="events-ads-listings.php?type=<?php echo $isEvent ? 'event' : 'advertisement'; ?>" class="pl-detail-related-image pl-detail-related-placeholder"><i class="fa-solid <?php echo $isEvent ? 'fa-calendar-days' : 'fa-bullhorn'; ?>"></i><span>Explore more</span></a><div><h3>Explore more community listings</h3><p><i class="fa-solid fa-people-group"></i> PeopleLink Community</p><a href="events-ads-listings.php?type=<?php echo $isEvent ? 'event' : 'advertisement'; ?>">Browse Listings <i class="fa-solid fa-arrow-right"></i></a></div></article>
      <?php endif; ?>
    </div>
  </section>

  <?php if ($edOwn): ?>
  <div class="plma-modal" id="edDeleteBox" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="edDeleteTitle">
    <div class="plma-modal-shade" data-close></div>
    <div class="plma-modal-box">
      <header><span class="plma-modal-icon is-danger"><i class="fa-regular fa-trash-can"></i></span><button type="button" aria-label="Close" data-close><i class="fa-solid fa-xmark"></i></button></header>
      <h2 id="edDeleteTitle">Delete “<?php echo h($item['title']); ?>”?</h2>
      <p><?php echo h(web_delete_note($isEvent, $isEvent ? $edRegCount : 0, ($edRow['payment_status'] ?? '') === 'paid', !empty($c['past']))); ?></p>
      <footer><button type="button" class="plma-btn plma-btn-light" data-close>Keep it</button><button type="button" class="plma-btn plma-btn-danger" id="edDeleteYes">Delete</button></footer>
    </div>
  </div>
  <?php endif; ?>
  <script>
  (function () {
    document.querySelectorAll('.pg-thumbs button').forEach(function (b) {
      b.addEventListener('click', function () {
        document.querySelectorAll('.pg-main img').forEach(function (i) { i.src = b.dataset.url; });
        document.querySelector('.pg-thumbs .is-on').classList.remove('is-on'); b.classList.add('is-on');
      });
    });
    var api = <?php echo json_encode($isAd ? 'ads' : 'events'); ?>, id = <?php echo $listingId; ?>;
    var s = document.getElementById('edSaveBtn');
    if (s) s.addEventListener('click', async function () {
      if (!PL.requireLogin()) return;
      var r = await PL.post(api + '_save', { id: id });
      if (r.error) return PL.toast(r.error, true);
      s.querySelector('i').className = (r.saved ? 'fa-solid' : 'fa-regular') + ' fa-bookmark';
      s.querySelector('span').textContent = r.saved ? 'Saved' : (api === 'ads' ? 'Save Advertisement' : 'Save Event'); PL.toast(r.message);
    });
    var cr = document.getElementById('edCancelReg');
    if (cr) cr.addEventListener('click', async function () {
      if (!confirm('Cancel your registration for this event?')) return;
      cr.disabled = true;
      var r = await PL.post('events_cancel_registration', { id: id });
      if (r.error) { cr.disabled = false; return PL.toast(r.error, true); }
      PL.toast(r.message); setTimeout(function () { location.reload(); }, 700);
    });
    var del = document.getElementById('edDeleteBtn'), box = document.getElementById('edDeleteBox');
    if (del) {
      var show = function (on) { box.classList.toggle('open', on); box.setAttribute('aria-hidden', on ? 'false' : 'true'); document.body.style.overflow = on ? 'hidden' : ''; (on ? box.querySelector('footer [data-close]') : del).focus(); };
      del.addEventListener('click', function () { show(true); });
      box.addEventListener('click', function (e) { if (e.target.closest('[data-close]')) show(false); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && box.classList.contains('open')) show(false); });
      document.getElementById('edDeleteYes').addEventListener('click', async function () {
        this.disabled = true;
        var r = await PL.post(api + '_delete', { id: id });
        if (r.error) { this.disabled = false; show(false); return PL.toast(r.error, true); }
        location.href = 'my-events-ads.php?deleted=1';
      });
    }
    var rp = document.getElementById('edReportBtn');
    if (rp) rp.addEventListener('click', async function () {
      var reason = prompt('Why are you reporting this listing? (for example: misleading, spam, offensive)');
      if (!reason) return;
      var r = await PL.post(api + '_report', { id: id, reason: reason });
      PL.toast(r.error || r.message, !!r.error);
    });
  })();
  </script>
</main>

 
<?php include 'footer.php'; ?>