<?php
// Everything the member saved across the site, grouped by module.
require_once __DIR__ . '/_account.php';
$pageTitle = 'Saved Items';
$siAll = pl_saved_items($acUid, (int)$acCid, 12);
$siTotal = array_sum(array_column($siAll, 'count'));
$siIcons = ['matrimony' => 'bi-heart', 'job' => 'bi-briefcase', 'mp_listing' => 'bi-shop', 'directory' => 'bi-person-badge', 'event' => 'bi-calendar-event', 'ad' => 'bi-megaphone'];
include __DIR__ . '/header.php';
?>
<main class="pl-settings-page">
  <div class="pl-settings-container" style="max-width:960px">
    <a href="my-profile.php" class="pl-cp-back"><i class="bi bi-arrow-left"></i> Back to My Profile</a>
    <section class="pl-settings-card" style="margin-top:16px">
      <div class="pl-section-heading pl-cp-head">
        <div class="pl-section-icon blue"><i class="bi bi-bookmark"></i></div>
        <div><h2>Saved Items</h2><p><?= $siTotal ? $siTotal . ' saved item' . ($siTotal > 1 ? 's' : '') . ' across PeopleLink' : 'You have not saved anything yet.' ?></p></div>
      </div>
      <?php foreach ($siAll as $k => $sec): if (!$sec['count']) continue; ?>
        <div class="pl-si-sec">
          <div class="pl-si-head">
            <h3><i class="bi <?= $siIcons[$k] ?? 'bi-bookmark' ?>"></i> <?= ac_e($sec['label']) ?> <span><?= (int)$sec['count'] ?></span></h3>
            <?php if ($sec['all'] && $sec['count'] > count($sec['items'])): ?><a href="<?= ac_e($sec['all']) ?>">View all</a><?php endif; ?>
          </div>
          <div class="pl-si-grid">
            <?php foreach ($sec['items'] as $it): ?>
              <a class="pl-si-item" href="<?= ac_e($it['url']) ?>">
                <?php if ($it['image']): ?><img src="<?= ac_e($it['image']) ?>" alt="" loading="lazy"><?php else: ?><span class="pl-si-ph"><i class="bi <?= $siIcons[$k] ?? 'bi-bookmark' ?>"></i></span><?php endif; ?>
                <span class="pl-si-txt"><strong><?= ac_e($it['title']) ?></strong><?php if ($it['sub']): ?><small><?= ac_e($it['sub']) ?></small><?php endif; ?>
                  <small>Saved <?= ac_e(date('d M Y', strtotime((string)$it['saved_at']))) ?></small></span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!$siTotal): ?>
        <p style="margin-top:10px">Use the save button on jobs, listings, professionals, events, ads and matrimony profiles and they will show up here.</p>
      <?php endif; ?>
    </section>
  </div>
</main>
<style>
.pl-cp-back{display:inline-flex;align-items:center;gap:8px;color:#1261a8;font-weight:600;text-decoration:none}.pl-cp-back:hover{text-decoration:underline}
.pl-cp-head{display:flex !important;align-items:center;gap:14px;text-align:left !important;justify-content:flex-start !important}.pl-cp-head>div:last-child{text-align:left}
.pl-si-sec{margin-top:22px}
.pl-si-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px}
.pl-si-head h3{font-size:17px;margin:0;display:flex;align-items:center;gap:8px}.pl-si-head h3 i{color:#1261a8}
.pl-si-head h3 span{background:#eef4fb;color:#1261a8;border-radius:20px;padding:1px 10px;font-size:13px}
.pl-si-head a{color:#1261a8;font-weight:600;text-decoration:none}
.pl-si-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:12px}
.pl-si-item{display:flex;gap:12px;align-items:center;border:1px solid #e4e8ee;border-radius:14px;padding:10px;text-decoration:none;color:inherit}
.pl-si-item:hover{border-color:#1261a8}
.pl-si-item img,.pl-si-ph{width:56px;height:56px;border-radius:10px;object-fit:cover;flex:none}
.pl-si-ph{display:flex;align-items:center;justify-content:center;background:#eef4fb;color:#1261a8;font-size:22px}
.pl-si-txt{display:grid;gap:2px;min-width:0}.pl-si-txt strong{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.pl-si-txt small{color:#667085}
</style>
<?php include __DIR__ . '/footer.php'; ?>
