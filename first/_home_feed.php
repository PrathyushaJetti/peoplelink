<?php
// Homepage: approved posts in scrolling rows, open to visitors. A row is left out while it has nothing to show.
// The page must load matrimoney/includes/bridge.php before any output.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
if (!function_exists('pl_home_feed')) return;
require_once __DIR__ . '/_cards.php';
$hf = pl_home_feed(PL_ANY_COMMUNITY, null);
if (!array_filter($hf)) return;
$hfE = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$hfCut = fn($v, int $n) => $hfE(mb_strimwidth(trim(preg_replace('/\s+/', ' ', (string)$v)), 0, $n, '…'));
/* the whole photo or poster is shown on a soft copy of itself */
$hfPic = fn(string $src, string $alt) => '<img class="hf-blur" src="' . $hfE($src) . '" alt="" aria-hidden="true" loading="lazy"><img class="hf-photo" src="' . $hfE($src) . '" alt="' . $hfE($alt) . '" loading="lazy">';
$hfHead = function (string $title, string $text, string $all, string $url) use ($hfE) { ?>
    <div class="hf-head">
      <div><h2><?= $hfE($title) ?></h2><p><?= $hfE($text) ?></p></div>
      <div class="hf-go"><a href="<?= $hfE($url) ?>"><?= $hfE($all) ?></a>
        <span class="hf-ctrl" hidden><button type="button" data-hf="prev" aria-label="Back"><i class="fa-solid fa-chevron-left"></i></button><button type="button" data-hf="pause" aria-label="Pause"><i class="fa-solid fa-pause"></i></button><button type="button" data-hf="next" aria-label="Next"><i class="fa-solid fa-chevron-right"></i></button></span></div>
    </div>
<?php };
$hfInvite = function (string $title, string $text, string $btn, string $url) use ($hfE) { ?>
        <a class="hf-invite" href="<?= $hfE($url) ?>"><strong><?= $hfE($title) ?></strong><span><?= $hfE($text) ?></span><b><?= $hfE($btn) ?></b></a>
<?php };
?>
<link rel="stylesheet" href="/peoplelink/first/css/home-feed.css?v=<?= @filemtime(__DIR__ . '/css/home-feed.css') ?>">
<?php if ($hf['events']): ?>
<section class="hf hf--events" aria-label="Events">
  <div class="hf-wrap">
    <?php $hfHead('Events coming up', 'Weddings, birthdays, festivals and community meets from every community.', 'All events', '/peoplelink/first/events-ads/events-ads-listings.php?type=event'); ?>
    <div class="hf-rail">
      <?php foreach (array_map('web_event_card', $hf['events']) as $e): $hfLast = $e['end_date'] && $e['end_date'] > $e['event_date'] ? $e['end_date'] : null; ?>
      <article class="hf-ev">
        <div class="hf-pic"><?= $hfPic($e['image'], $e['title']) ?>
          <span class="hf-date"><b><?= $hfE($e['day']) ?></b><?= $hfE($e['mon']) ?></span>
          <?php if (!empty($e['video_link']) || !empty($e['video_file'])): ?><span class="hf-video"><i class="fa-solid fa-play" aria-hidden="true"></i> Video</span><?php endif; ?>
        </div>
        <div class="hf-info">
          <small><?= $hfE($e['category_text']) ?></small>
          <h3><a href="<?= $hfE($e['url']) ?>"><?= $hfE($e['title']) ?></a></h3>
          <?php if (trim((string)$e['description']) !== ''): ?><p><?= $hfCut($e['description'], 130) ?></p><?php endif; ?>
          <ul>
            <li><i class="fa-regular fa-calendar" aria-hidden="true"></i><span><?= $hfLast ? 'Starts ' : '' ?><?= date('D, d M Y', strtotime($e['event_date'])) ?><?php if ($hfLast): ?><br>Ends <?= date('D, d M Y', strtotime($hfLast)) ?><?php endif; ?></span></li>
            <?php if ($e['start_time']): ?><li><i class="fa-regular fa-clock" aria-hidden="true"></i><span><?= $hfE($e['time_text']) ?></span></li><?php endif; ?>
            <li><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span><?= $hfE($e['location_text']) ?></span></li>
            <?php if (!empty($e['contact_phone'])): ?><li><i class="fa-solid fa-phone" aria-hidden="true"></i><span><a class="hf-tel" href="tel:<?= $hfE(preg_replace('/[^\d+]/', '', $e['contact_phone'])) ?>"><?= $hfE($e['contact_phone']) ?></a></span></li><?php endif; ?>
          </ul>
        </div>
      </article>
      <?php endforeach; ?>
      <?php $hfInvite('Have a function coming up?', 'Birthdays, anniversaries, weddings, family functions and live streams.', 'Post your event', '/peoplelink/first/events-ads/post-event-ad.php'); ?>
    </div>
  </div>
</section>
<?php endif; ?>
<script src="/peoplelink/first/js/home-feed.js?v=<?= @filemtime(__DIR__ . '/js/home-feed.js') ?>" defer></script>
