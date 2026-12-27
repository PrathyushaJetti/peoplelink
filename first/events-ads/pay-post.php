<?php
// Pay for an event or advertisement, or renew an advertisement (&renew=1).
// The server works out the amount again for every order; the post moves on only after the payment is verified.
require_once dirname(__DIR__) . '/_web.php';
require_once dirname(__DIR__, 2) . '/matrimoney/includes/payments.php';
web_require_login();
$ppKind = ($_GET['kind'] ?? '') === 'event' ? 'event' : 'ad';
$ppE = pl_entity($ppKind); $ppId = (int)($_GET['id'] ?? 0);
$ppRow = $ppId ? pl_api_own($ppE, $ppId, $webUid) : null;
$ppLeave = function (string $msg, string $type = 'success') { flash($msg, $type); header('Location: my-events-ads.php'); exit; };
if (!$ppRow) $ppLeave('Listing not found.', 'error');
$ppRenew = $ppKind === 'ad' && pl_ads_can_renew($ppRow);
if (!$ppRenew && $ppRow['payment_status'] !== 'pending') $ppLeave('There is nothing to pay for this post.');
$ppName = $ppKind === 'ad' ? 'advertisement' : 'event';

if (!pl_ads_fee_on($ppKind)) {
    // no fee is being collected right now
    if (!$ppRenew) {
        $r = web_call($ppKind === 'ad' ? 'ads_update' : 'events_update', ['id' => $ppId], true);
        $ppLeave($r['error'] ?? 'Your ' . $ppName . ' is sent to the admin for approval.', empty($r['error']) ? 'success' : 'error');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') { $_POST['id'] = $ppId; web_post('ads_renew', 'my-events-ads.php'); }
}
$ppCover = $ppRow[$ppKind === 'ad' ? 'banner' : 'image'] ?: (pl_ent_covers($ppE, [$ppId])[$ppId] ?? null);
$ppCat = (string)(pl_cat_names()[(int)$ppRow['category_id']] ?? '');
$ppDate = fn($d) => date('d M Y', strtotime((string)$d));
$ppItem = ['img' => pl_thumb($ppCover), 'icon' => $ppKind === 'ad' ? 'fa-bullhorn' : 'fa-calendar-days', 'small' => $ppCat, 'title' => $ppRow['title']];

if ($ppKind === 'event') {
    $ppFee = pl_event_fee(); $ppDays = pl_event_due_days($ppRow);
    $ppItem['sub'] = $ppDate($ppRow['event_date']) . ($ppRow['end_date'] && $ppRow['end_date'] > $ppRow['event_date'] ? ' to ' . $ppDate($ppRow['end_date']) : '');
    $PB = ['step' => 'Event saved. Last step', 'title' => 'Pay to publish your event', 'lead' => 'The posting fee is ₹' . number_format((float)$ppFee['price']) . ' for each day of the event. After payment the admin checks it and it goes live once approved.',
        'label' => 'Posting fee, ' . $ppDays . ' day' . ($ppDays === 1 ? '' : 's'), 'choices' => [[(int)$ppFee['id'], $ppFee['name'], '', (float)$ppFee['price'] * $ppDays]], 'description' => 'Event posting fee',
        'done' => ['Payment successful.', 'Your event is sent to the admin for approval. Taking you to My posts…']];
} else {
    $ppPacks = pl_ads_packages(); $ppPicked = 0;
    foreach ($ppPacks as $i => $p) if ((int)$p['id'] === (int)$ppRow['package_id']) $ppPicked = $i;
    $ppChoices = array_map(fn($p) => [(int)$p['id'], $p['name'], (int)$p['validity_days'] . ' days', (float)$p['price']], $ppPacks);
    $ppItem['sub'] = $ppRow['advertiser'] . ($ppRenew ? ($ppRow['status'] === 'expired' ? ', ended ' : ', live until ') . $ppDate($ppRow['end_date']) : ', starts ' . $ppDate($ppRow['start_date']));
    $PB = $ppRenew
        ? ['step' => 'Renewal', 'title' => 'Renew your advertisement', 'lead' => $ppRow['status'] === 'expired' ? 'Your advertisement goes live again as soon as the payment is confirmed.' : 'The new period is added after the current last day, so you lose nothing by renewing early.',
            'done' => ['Payment successful.', 'Your advertisement is renewed. Taking you to My posts…']]
        : ['step' => 'Advertisement saved. Last step', 'title' => 'Pay to publish your advertisement', 'lead' => 'It is shown in all communities and in the homepage banner. After payment the admin checks it and it goes live once approved.',
            'done' => ['Payment successful.', 'Your advertisement is sent to the admin for approval. Taking you to My posts…']];
    $PB += ['label' => 'Advertisement package', 'choices' => $ppChoices, 'picked' => $ppPicked, 'description' => 'Advertisement package'];
}
$PB += ['item' => $ppItem, 'ref_entity' => $ppKind, 'ref_id' => $ppId, 'back' => 'my-events-ads.php',
    'links' => array_merge($ppRenew ? [] : [['post-event-ad.php?kind=' . ($ppKind === 'ad' ? 'advertisement' : 'event') . '&edit=' . $ppId, 'Edit ' . $ppName]], [['my-events-ads.php', $ppRenew ? 'Not now' : 'Pay later'], ['/peoplelink/first/payment/my-payments.php', 'My payments']])];
include 'header.php';
if (!pl_ads_fee_on($ppKind)):
    $ppFree = pl_ads_pick_package(0); ?>
<link rel="stylesheet" href="ads.css?v=<?= @filemtime(__DIR__ . '/ads.css') ?>">
<main class="pa"><div class="pa-wrap" style="padding-top:44px"><div class="pa-done">
  <h2>Renew “<?= h($ppRow['title']) ?>”</h2>
  <p>Online payment is not switched on yet, so this renewal is free for <?= (int)($ppFree['validity_days'] ?? 30) ?> days.</p>
  <form method="post"><?= web_csrf_field() ?><input type="hidden" name="package_id" value="<?= (int)($ppFree['id'] ?? 0) ?>"><div style="display:flex;gap:10px;justify-content:center"><a class="pa-btn pa-btn--line" href="my-events-ads.php">Not now</a><button class="pa-btn">Renew advertisement</button></div></form>
</div></div></main>
<?php else: include dirname(__DIR__) . '/payment/_pay_box.php'; endif;
include 'footer.php'; ?>
