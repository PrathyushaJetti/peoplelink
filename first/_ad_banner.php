<?php
// One approved, current advertisement as a banner strip (global ads + ads of the viewer's community).
// Include after first/_web.php has loaded. Shows nothing when there are no ads.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
if (!function_exists('web_ad_card')) return;
$plAdList = pl_ent_list(pl_entity('ad'), $GLOBALS['webCid'] ?? 0, [], $GLOBALS['webUid'] ?? null, 1, 10, "t.placement IN ('Home banner','Module banner')", [])['items'] ?? [];
if (!$plAdList) return;
$plAd = web_ad_card($plAdList[array_rand($plAdList)]);
?>
<aside class="pl-ad-strip" aria-label="Advertisement">
  <a href="<?= h($plAd['url']) ?>" class="pl-ad-strip__in">
    <img src="<?= h($plAd['image']) ?>" alt="" loading="lazy">
    <span class="pl-ad-strip__txt"><small>Advertisement · <?= h($plAd['scope_text']) ?></small><strong><?= h($plAd['title']) ?></strong><em><?= h($plAd['advertiser']) ?></em></span>
    <span class="pl-ad-strip__go">View <i class="fa-solid fa-arrow-right"></i></span>
  </a>
</aside>
<style>
.pl-ad-strip{max-width:1200px;margin:22px auto;padding:0 16px}
.pl-ad-strip__in{display:flex;align-items:center;gap:16px;background:#fff;border:1px solid #dfe9ef;border-radius:16px;padding:10px 18px 10px 10px;text-decoration:none;color:#092B4C;box-shadow:0 8px 24px rgba(9,43,76,.06)}
.pl-ad-strip__in img{width:120px;height:68px;object-fit:cover;border-radius:10px;flex:none}
.pl-ad-strip__txt{display:flex;flex-direction:column;min-width:0;flex:1}
.pl-ad-strip__txt small{font:600 11px Inter,sans-serif;color:#F58A16;text-transform:uppercase;letter-spacing:.06em}
.pl-ad-strip__txt strong{font:800 16px Manrope,sans-serif;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pl-ad-strip__txt em{font:500 13px Inter,sans-serif;color:#425d70;font-style:normal}
.pl-ad-strip__go{font:700 14px Inter,sans-serif;color:#07579D;white-space:nowrap}
@media(max-width:560px){.pl-ad-strip__in img{width:76px;height:56px}.pl-ad-strip__go{display:none}}
</style>
