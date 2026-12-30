<?php
// Scrolling advertisement banner (homepage, community dashboard, Events & Ads home).
// Every live ad takes its turn in all communities; the last slide invites businesses to advertise.
// Package prices are for logged-in users only; visitors see what an advertisement includes.
// The page must load matrimoney/includes/bridge.php before any output.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
if (!function_exists('pl_ads_banner')) return;
$asAds = pl_ads_banner(0, null);
$asLogged = (bool)current_user();
$asPackages = $asLogged ? pl_ads_packages() : [];
$asComms = (int)scalar('SELECT COUNT(*) FROM communities WHERE is_active=1');
$asE = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$asPost = '/peoplelink/first/events-ads/post-event-ad.php?kind=advertisement';
?>
<section class="as" aria-roledescription="carousel" aria-label="Advertisements" data-seconds="<?= max(2, (int)pl_setting('ads_banner_seconds')) ?>">
  <div class="as-wrap">
    <div class="as-top">
      <h2>Businesses and services to know</h2>
      <a href="<?= $asPost ?>">Post your ad</a>
    </div>
    <div class="as-frame">
      <div class="as-track" tabindex="0">
        <?php foreach ($asAds as $i => $a): $asPlace = $a['advertiser_city'] ?? ''; ?>
        <a class="as-slide" href="/peoplelink/first/events-ads/event-ad-details.php?type=ad&amp;id=<?= (int)$a['id'] ?>">
          <span class="as-pic">
            <?php if ($a['banner']): ?>
            <img class="as-pic-bg" src="<?= $asE(pl_thumb($a['banner'])) ?>" alt="" aria-hidden="true"<?= $i ? ' loading="lazy"' : '' ?>>
            <img class="as-pic-main" src="<?= $asE($a['banner']) ?>" alt="<?= $asE($a['title']) ?>"<?= $i ? ' loading="lazy"' : '' ?>>
            <?php else: ?><i class="fa-solid fa-bullhorn" aria-hidden="true"></i><?php endif; ?>
          </span>
          <span class="as-info">
            <small><?= $asE($a['category_name'] ?? '' ?: 'Advertisement') ?></small>
            <strong><?= $asE($a['title']) ?></strong>
            <span class="as-by"><i class="fa-solid fa-store" aria-hidden="true"></i> <?= $asE($a['advertiser']) ?><?= $asPlace !== '' && $asPlace !== null ? ', ' . $asE($asPlace) : '' ?></span>
            <?php if (trim((string)$a['description']) !== ''): ?><span class="as-text"><?= $asE(mb_strimwidth(preg_replace('/\s+/', ' ', (string)$a['description']), 0, 170, '…')) ?></span><?php endif; ?>
            <b class="as-btn">View details</b>
          </span>
        </a>
        <?php endforeach; ?>
        <a class="as-slide as-slide--own" href="<?= $asPost ?>">
          <span class="as-own">
            <strong>Show your business in all <?= $asComms ?> communities</strong>
            <?php if ($asLogged): ?>
            <span class="as-text">Hospitals, clinics, shops, schools and organisations: add your photos, video and contact details. Your advertisement runs here on the homepage.</span>
            <b class="as-btn">Post an advertisement</b>
            <?php else: ?>
            <span class="as-text">For hospitals, clinics, shops, schools, businesses and organisations of every size.</span>
            <b class="as-btn">Post an advertisement</b>
            <span class="as-login"><i class="fa-solid fa-lock" aria-hidden="true"></i> Login to see packages and post your ad</span>
            <?php endif; ?>
          </span>
          <?php if ($asPackages): ?>
          <span class="as-prices">
            <?php foreach (array_slice($asPackages, 0, 4) as $p): ?><span><em>₹<?= number_format((float)$p['price']) ?></em><?= $asE($p['name']) ?></span><?php endforeach; ?>
          </span>
          <?php elseif (!$asLogged): ?>
          <span class="as-prices as-gets">
            <span><i class="fa-solid fa-people-group" aria-hidden="true"></i><em>All <?= $asComms ?> communities</em><small>Not only your own</small></span>
            <span><i class="fa-solid fa-images" aria-hidden="true"></i><em>Photos and video</em><small>Show what you offer</small></span>
            <span><i class="fa-solid fa-phone" aria-hidden="true"></i><em>Call and WhatsApp</em><small>Customers reach you directly</small></span>
            <span><i class="fa-solid fa-house" aria-hidden="true"></i><em>Homepage banner</em><small>Seen by every visitor</small></span>
          </span>
          <?php endif; ?>
        </a>
      </div>
      <?php if ($asAds): ?>
      <button type="button" class="as-nav as-prev" aria-label="Previous advertisement"><i class="fa-solid fa-chevron-left"></i></button>
      <button type="button" class="as-nav as-next" aria-label="Next advertisement"><i class="fa-solid fa-chevron-right"></i></button>
      <?php endif; ?>
    </div>
    <?php if ($asAds): ?>
    <div class="as-foot">
      <div class="as-dots"><?php for ($i = 0; $i <= count($asAds); $i++): ?><button type="button" aria-label="Show advertisement <?= $i + 1 ?>"></button><?php endfor; ?></div>
      <button type="button" class="as-pause" aria-label="Pause the banner"><i class="fa-solid fa-pause"></i></button>
    </div>
    <?php endif; ?>
  </div>
</section>
<link rel="stylesheet" href="/peoplelink/first/css/ads-slider.css?v=<?= @filemtime(__DIR__ . '/css/ads-slider.css') ?>">
<script src="/peoplelink/first/js/ads-slider.js?v=<?= @filemtime(__DIR__ . '/js/ads-slider.js') ?>" defer></script>
