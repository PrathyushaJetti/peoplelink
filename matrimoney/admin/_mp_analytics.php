<?php
// Marketplace analytics (spec 5B section 43), shown on module.php?m=marketplace. Uses $base / $a (admin scope) from module.php.
if (!isset($base, $a)) exit;
$mpBars = function (string $title, array $data, string $empty = 'No data yet.'): string {
    $max = max(1, $data ? max($data) : 1);
    $h = '<div class="card"><div class="card-h"><h3>' . e($title) . '</h3></div>';
    if (!$data) return $h . '<div class="empty">' . icon('fa-chart-simple', 'big') . e($empty) . '</div></div>';
    foreach ($data as $l => $n) $h .= '<div class="hrow"><span>' . e((string)$l) . '</span><div class="hb"><i style="width:' . max(4, $n / $max * 100) . '%"></i></div><b>' . (int)$n . '</b></div>';
    return $h . '</div>';
};
$live = "t.status<>'draft'";
$byStatus = [];
foreach (rows("SELECT t.status k, COUNT(*) n FROM mp_listings t WHERE $base AND $live GROUP BY t.status ORDER BY n DESC", $a) as $r) $byStatus[PL_MP_STATUS_LABEL[$r['k']] ?? pl_status_label((string)$r['k'])] = (int)$r['n'];
$byComm = [];
foreach (rows("SELECT IF(t.visibility_type='global', 'Global (all communities)', c.name) k, COUNT(*) n FROM mp_listings t LEFT JOIN communities c ON c.id=t.community_id
    WHERE $base AND $live GROUP BY k ORDER BY n DESC LIMIT 8", $a) as $r) $byComm[$r['k'] ?? 'Unknown'] = (int)$r['n'];
$byCity = [];
foreach (rows("SELECT TRIM(t.city) k, COUNT(*) n FROM mp_listings t WHERE $base AND $live AND TRIM(IFNULL(t.city,''))<>'' GROUP BY k ORDER BY n DESC LIMIT 8", $a) as $r) $byCity[$r['k']] = (int)$r['n'];
$views = [];
foreach (rows("SELECT t.category_id k, SUM(t.views) n FROM mp_listings t WHERE $base AND $live GROUP BY t.category_id HAVING n>0 ORDER BY n DESC LIMIT 8", $a) as $r) $views[pl_cat_names()[$r['k']] ?? 'Uncategorised'] = (int)$r['n'];
$enq = [];
foreach (rows("SELECT t.category_id k, COUNT(q.id) n FROM mp_listings t JOIN enquiries q ON q.entity='mp_listings' AND q.entity_id=t.id WHERE $base GROUP BY t.category_id ORDER BY n DESC LIMIT 8", $a) as $r) $enq[pl_cat_names()[$r['k']] ?? 'Uncategorised'] = (int)$r['n'];
$sold = $byStatus['Sold'] ?? 0; $active = $byStatus['Active'] ?? 0; ?>
<div class="card anim"><div class="card-h"><h3>Marketplace analytics</h3>
  <div style="display:flex;gap:8px;flex-wrap:wrap"><a class="btn btn-line btn-sm" href="marketplace-fields.php"><?= icon('fa-sliders') ?> Category fields</a><a class="btn btn-line btn-sm" href="categories.php?m=marketplace"><?= icon('fa-tags') ?> Categories</a></div></div>
  <p class="muted" style="margin:0 0 6px">Active vs sold: <b><?= $active ?></b> active, <b><?= $sold ?></b> sold<?= $active + $sold ? ' (' . round($sold / ($active + $sold) * 100) . '% sold)' : '' ?>.</p>
</div>
<div class="grid2 anim"><?= $mpBars('Listings by status', $byStatus) ?><?= $mpBars('Listings by community', $byComm) ?></div>
<div class="grid2 anim"><?= $mpBars('Listings by location (city)', $byCity) ?><?= $mpBars('Most viewed categories', $views, 'No views yet.') ?></div>
<div class="grid2 anim"><?= $mpBars('Enquiries by category', $enq, 'No enquiries yet.') ?><div></div></div>
