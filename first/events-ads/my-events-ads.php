<?php
// My Events & Advertisements (live: events_my / ads_my, registrations and enquiries received, events I registered for)
require_once dirname(__DIR__) . '/_web.php';
web_require_login();
if (isset($_GET['deleted'])) { flash('Your post was deleted.'); header('Location: my-events-ads.php'); exit; }
$myEv = web_call('events_my', ['per' => 50])['items'] ?? [];
$myAd = web_call('ads_my', ['per' => 50])['items'] ?? [];
$EE = pl_entity('event'); $AE = pl_entity('ad');
$statusOf = function (array $row, bool $isEvent): array {
    $s = $row['status'] ?? 'pending';
    if ($s === 'draft') return ['Payment pending', 'draft'];
    if ($s === 'expired') return [$isEvent ? 'Completed' : 'Expired', 'expired'];
    if ($s === 'pending') return ['Pending Approval', 'pending'];
    if ($s === 'rejected') return ['Rejected', 'rejected'];
    if (empty($row['is_active'])) return ['Closed', 'closed'];
    if ($isEvent && strtotime((string)($row['end_date'] ?: $row['event_date'])) < strtotime('today')) return ['Completed', 'completed'];
    if (!$isEvent && !empty($row['expired'])) return ['Expired', 'expired'];
    if (!$isEvent && $row['start_date'] && $row['start_date'] > date('Y-m-d')) return ['Starts ' . date('d M', strtotime($row['start_date'])), 'active'];
    return ['Active', 'active'];
};
$cnt = fn(string $table, int $id, string $kind) => (int)scalar('SELECT COUNT(*) FROM enquiries WHERE entity=? AND entity_id=? AND kind=?', [$table, $id, $kind]);
$items = [];
foreach ($myEv as $e) {
    $c = web_event_card($e); $raw = pl_entity_row($EE, (int)$e['id']); [$label, $key] = $statusOf($e + ['status' => $raw['status']], true);
    $items[] = ['id' => $c['id'], 'title' => $c['title'], 'type' => 'event', 'api' => 'events', 'category' => $c['category_text'], 'date_label' => $c['date_text'] . ' · ' . $c['time_text'],
        'location' => $c['location_text'], 'submitted' => date('d M Y', strtotime($c['created_at'])), 'status' => $label, 'status_key' => $key, 'image' => $c['image'], 'url' => $c['url'],
        'registrations' => $cnt('events', $c['id'], 'register'), 'enquiries' => $cnt('events', $c['id'], 'enquiry'), 'views' => (int)$raw['views'], 'reason' => (string)($raw['rejection_reason'] ?? ''), 'pay' => $e['payment'] ?? null, 'renew' => false, 'left' => null,
        'delete_on' => in_array($key, ['expired', 'completed'], true) ? pl_post_delete_on($raw['end_date'] ?: $raw['event_date']) : null, 'paid' => $raw['payment_status'] === 'paid'];
}
foreach ($myAd as $a) {
    $c = web_ad_card($a); $raw = pl_entity_row($AE, (int)$a['id']); [$label, $key] = $statusOf($a + ['status' => $raw['status']], false);
    $items[] = ['id' => $c['id'], 'title' => $c['title'], 'type' => 'advertisement', 'api' => 'ads', 'category' => $c['category_text'],
        'date_label' => $c['start_date'] || $c['end_date'] ? 'Valid ' . ($c['start_date'] ? date('d M', strtotime($c['start_date'])) : 'now') . ' – ' . ($c['end_date'] ? date('d M Y', strtotime($c['end_date'])) : 'ongoing') : 'No end date',
        'location' => $c['scope_text'], 'submitted' => date('d M Y', strtotime($c['created_at'])), 'status' => $label, 'status_key' => $key, 'image' => $c['image'], 'url' => $c['url'],
        'registrations' => null, 'enquiries' => $cnt('advertisements', $c['id'], 'enquiry'), 'views' => (int)$raw['views'], 'reason' => (string)($raw['rejection_reason'] ?? ''), 'pay' => $a['payment'] ?? null,
        // with the fee off an ad is renewed in its last days or after it ends
        'renew' => !empty($a['can_renew']) && (pl_ads_fee_on('ad') || $raw['status'] === 'expired' || (int)$a['days_left'] <= max(PL_ADS_REMIND)), 'left' => $a['days_left'] ?? null,
        'delete_on' => $key === 'expired' ? pl_post_delete_on($raw['end_date']) : null, 'paid' => $raw['payment_status'] === 'paid'];
}
usort($items, fn($x, $y) => strcmp($y['submitted'] . $y['id'], $x['submitted'] . $x['id']));
// people who registered / enquired on my events and ads
$myReceived = rows("SELECT q.*, COALESCE(e.title, a.title) item_title FROM enquiries q LEFT JOIN events e ON q.entity='events' AND e.id=q.entity_id LEFT JOIN advertisements a ON q.entity='advertisements' AND a.id=q.entity_id
    WHERE q.owner_user_id=? AND q.entity IN ('events','advertisements') ORDER BY q.id DESC LIMIT 100", [$webUid]);
// Attendees list for one of my events (?attendees=ID), with CSV export (&csv=1)
$attId = (int)($_GET['attendees'] ?? 0);
$att = $attId ? web_call('events_attendees', ['id' => $attId]) : null;
if ($att && !empty($att['error'])) { $att = null; }
if ($att && !empty($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendees-event-' . $attId . '.csv"');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['#', 'Name', 'Mobile', 'Email', 'Seats', 'Registered on', 'Message']);
    foreach ($att['attendees'] as $i => $p) fputcsv($out, [$i + 1, $p['name'], $p['phone'], $p['email'], $p['seats'], date('d M Y H:i', strtotime($p['created_at'])), $p['message']]);
    fclose($out); exit;
}
// Saved events and advertisements
$mySavedEv = array_map('web_event_card', web_call('events_saved', ['per' => 50])['items'] ?? []);
$mySavedAd = array_map('web_ad_card', web_call('ads_saved', ['per' => 50])['items'] ?? []);
// events I registered for
$myRegs = rows("SELECT q.created_at reg_at, GREATEST(COALESCE(q.seats,1),1) reg_seats, e.* FROM enquiries q JOIN events e ON e.id=q.entity_id WHERE q.entity='events' AND q.kind='register' AND q.user_id=? ORDER BY e.event_date DESC LIMIT 50", [$webUid]);
include 'header.php';
function plma_e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<link rel="stylesheet" href="ads.css?v=<?= @filemtime(__DIR__ . '/ads.css') ?>">
<?= web_flash_html() ?>
<?= web_js_boot() ?>

<main class="plma-page">
  <section class="plma-hero">
    <div class="plma-wrap plma-hero-inner">
      <div class="plma-hero-copy">
        <span class="plma-eyebrow"><i class="fa-solid fa-folder-open"></i> YOUR PEOPLELINK ACTIVITY</span>
        <h1>My Events & <span>Advertisements</span></h1>
        <p>Keep track of your submissions, update your posts, and manage what your community sees — all in one place.</p>
        <div class="plma-hero-points"><span><i class="fa-solid fa-check-circle"></i> One simple dashboard</span><span><i class="fa-solid fa-shield-halved"></i> Approval status at a glance</span></div>
      </div>
      <a class="plma-add-btn" href="post-event-ad.php"><i class="fa-solid fa-plus"></i><span>Post Event / Advertisement</span><i class="fa-solid fa-arrow-up-right-from-square plma-add-arrow"></i></a>
    </div>
  </section>

  <section class="plma-wrap plma-main">
    <div class="plma-page-heading">
      <div><span class="plma-kicker">MANAGE YOUR POSTS</span><h2>Your submissions</h2><p>View status, check performance, and take action on each post.</p></div>
      <div class="plma-total"><span class="plma-total-icon"><i class="fa-solid fa-layer-group"></i></span><span><strong id="plmaTotalCount"><?= count($items) ?></strong><small>Total posts</small></span></div>
    </div>

    <div class="plma-stats" aria-label="Submission summary">
      <button type="button" class="plma-stat is-active" data-stat-filter="all"><span class="plma-stat-icon plma-stat-blue"><i class="fa-solid fa-border-all"></i></span><span><small>All posts</small><strong data-stat-count="all">6</strong></span></button>
      <button type="button" class="plma-stat" data-stat-filter="active"><span class="plma-stat-icon plma-stat-green"><i class="fa-solid fa-circle-check"></i></span><span><small>Active</small><strong data-stat-count="active">1</strong></span></button>
      <button type="button" class="plma-stat" data-stat-filter="pending"><span class="plma-stat-icon plma-stat-orange"><i class="fa-regular fa-hourglass-half"></i></span><span><small>Pending approval</small><strong data-stat-count="pending">1</strong></span></button>
      <button type="button" class="plma-stat" data-stat-filter="rejected"><span class="plma-stat-icon plma-stat-purple"><i class="fa-solid fa-circle-xmark"></i></span><span><small>Rejected</small><strong data-stat-count="rejected">0</strong></span></button>
    </div>

    <?php $myDue = array_filter($items, fn($i) => $i['pay']); if ($myDue): ?><p class="plma-due"><i class="fa-solid fa-wallet"></i> <?= count($myDue) === 1 ? 'One post is' : count($myDue) . ' posts are' ?> waiting for payment. Pay to send <?= count($myDue) === 1 ? 'it' : 'them' ?> for approval.</p><?php endif; ?>
    <div class="plma-toolbar">
      <div class="plma-tabs" role="tablist" aria-label="Filter submissions by status">
        <button type="button" role="tab" aria-selected="true" class="is-active" data-tab="all">All Posts <span data-tab-count="all">6</span></button>
        <button type="button" role="tab" aria-selected="false" data-tab="active">Active</button>
        <button type="button" role="tab" aria-selected="false" data-tab="drafts">Payment pending</button>
        <button type="button" role="tab" aria-selected="false" data-tab="pending">Pending Approval</button>
        
        <button type="button" role="tab" aria-selected="false" data-tab="completed">Completed / Expired</button>
        <button type="button" role="tab" aria-selected="false" data-tab="rejected">Rejected</button>
      </div>
      <div class="plma-filters">
        <label class="plma-search"><i class="fa-solid fa-magnifying-glass"></i><input id="plmaSearch" type="search" placeholder="Search your posts..." aria-label="Search your posts"></label>
        <select id="plmaTypeFilter" aria-label="Filter by type"><option value="all">All types</option><option value="event">Events</option><option value="advertisement">Advertisements</option></select>
        <select id="plmaStatusFilter" aria-label="Filter by status"><option value="all">All statuses</option><option value="draft">Payment pending</option><option value="pending">Pending Approval</option><option value="active">Active</option><option value="rejected">Rejected</option><option value="completed">Completed</option><option value="expired">Expired</option><option value="closed">Closed</option></select>
      </div>
    </div>

    <div class="plma-results-head"><p id="plmaResultSummary">Showing <?= count($items) ?> posts</p><span><i class="fa-solid fa-sliders"></i> Filter your submissions</span></div>
    <div class="plma-list" id="plmaList">
      <?php foreach ($items as $item): ?>
      <?php
        $statusKey = $item['status_key'];
        $isEvent = $item['type'] === 'event';
      ?>
      <article class="plma-item" data-api="<?= plma_e($item['api']) ?>" data-id="<?= (int)$item['id'] ?>" data-type="<?= plma_e($item['type']) ?>" data-status="<?= plma_e($statusKey) ?>" data-title="<?= plma_e(strtolower($item['title'])) ?>" data-category="<?= plma_e(strtolower($item['category'])) ?>" data-location="<?= plma_e(strtolower($item['location'])) ?>" data-reason="<?= plma_e($item['reason']) ?>" data-delete-note="<?= plma_e(web_delete_note($isEvent, (int)$item['registrations'], $item['paid'], (bool)$item['delete_on'])) ?>">
        <div class="plma-item-image">
          <img src="<?= plma_e($item['image']) ?>" alt="<?= plma_e($item['title']) ?>" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.style.display='grid'">
          <span class="plma-image-fallback" style="display:none"><i class="fa-solid <?= $isEvent ? 'fa-calendar-days' : 'fa-bullhorn' ?>"></i></span>
          <span class="plma-type-tag <?= $isEvent ? 'is-event' : 'is-ad' ?>"><i class="fa-solid <?= $isEvent ? 'fa-calendar-days' : 'fa-bullhorn' ?>"></i><?= $isEvent ? 'Event' : 'Advertisement' ?></span>
        </div>
        <div class="plma-item-content">
          <div class="plma-item-topline"><span class="plma-category"><?= plma_e($item['category']) ?></span><span class="plma-status plma-status-<?= plma_e($statusKey) ?>"><b></b><?= plma_e($item['status']) ?></span></div>
          <h3><?= plma_e($item['title']) ?></h3>
          <div class="plma-meta-row">
            <span><i class="fa-regular fa-calendar"></i><?= plma_e($item['date_label']) ?></span>
            <?php if ($item['left'] !== null && $statusKey === 'active'): ?><span class="<?= $item['left'] <= max(PL_ADS_REMIND) ? 'plma-soon' : '' ?>"><i class="fa-regular fa-hourglass-half"></i><?= $item['left'] ? $item['left'] . ' day' . ($item['left'] === 1 ? '' : 's') . ' left' : 'Ends today' ?></span><?php endif; ?>
            <?php if ($item['delete_on']): ?><span class="plma-soon"><i class="fa-regular fa-trash-can"></i>Deleted on <?= date('d M Y', strtotime($item['delete_on'])) ?></span><?php endif; ?>
            <span><i class="fa-solid fa-location-dot"></i><?= plma_e($item['location']) ?></span>
            <span><i class="fa-regular fa-paper-plane"></i>Submitted <?= plma_e($item['submitted']) ?></span>
          </div>
          <?php if ($item['status'] === 'Rejected'): ?>
            <div class="plma-rejection-note"><i class="fa-solid fa-circle-exclamation"></i><span><strong>Changes requested</strong><small><?= plma_e($item['reason']) ?></small></span><button type="button" class="plma-text-action" data-action="reason">View reason</button></div>
          <?php endif; ?>
          <div class="plma-item-bottom">
            <div class="plma-mini-stats">
              <?php if ($isEvent): ?>
                <?php if ($item['registrations'] !== null): ?><span><i class="fa-solid fa-user-check"></i><strong><?= (int)$item['registrations'] ?></strong> Registrations</span><?php endif; ?>
                <?php if ($item['enquiries'] !== null): ?><span><i class="fa-regular fa-message"></i><strong><?= (int)$item['enquiries'] ?></strong> Enquiries</span><?php endif; ?>
              <?php else: ?>
                <?php if ($item['enquiries'] !== null): ?><span><i class="fa-regular fa-message"></i><strong><?= (int)$item['enquiries'] ?></strong> Enquiries</span><?php endif; ?>
                <?php endif; ?>
              <?php if ($item['views'] !== null): ?><span><i class="fa-regular fa-eye"></i><strong><?= (int)$item['views'] ?></strong> Views</span><?php endif; ?>
            </div>
            <div class="plma-item-actions">
              <?php if ($item['pay']): ?><a class="plma-action plma-action-pay" href="<?= plma_e($item['pay']['pay_url']) ?>"><i class="fa-solid fa-wallet"></i> Pay ₹<?= number_format($item['pay']['amount']) ?></a><?php endif; ?>
              <?php if ($item['renew']): ?><a class="plma-action plma-action-pay" href="pay-post.php?kind=ad&amp;renew=1&amp;id=<?= (int)$item['id'] ?>"><i class="fa-solid fa-rotate-right"></i> Renew</a><?php endif; ?>
              <a class="plma-action plma-action-view" href="<?= plma_e($item['url']) ?>"><i class="fa-regular fa-eye"></i> View</a>
              <?php if ($isEvent): ?><a class="plma-action" href="my-events-ads.php?attendees=<?= (int)$item['id'] ?>#attendees"><i class="fa-solid fa-users"></i> Attendees</a><?php endif; ?>
              <?php if (!in_array($item['status'], ['Completed', 'Expired'], true)): ?>
                <a class="plma-action" href="post-event-ad.php?edit=<?= (int)$item['id'] ?>&amp;kind=<?= plma_e($item['type']) ?>"><i class="fa-regular fa-pen-to-square"></i> <?= $item['status'] === 'Rejected' ? 'Edit & Resubmit' : 'Edit' ?></a>
              <?php endif; ?>
              <button class="plma-action plma-action-delete" type="button" data-action="delete"><i class="fa-regular fa-trash-can"></i> Delete</button>
            </div>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>

    <div class="plma-empty" id="plmaEmpty" hidden><span><i class="fa-regular fa-calendar-xmark"></i></span><h3>You have not posted any events or advertisements yet.</h3><p>Start by sharing an event or promoting something useful with your community.</p><a class="plma-primary-btn" href="post-event-ad.php"><i class="fa-solid fa-plus"></i> Post Now</a></div>
    <div class="plma-no-results" id="plmaNoResults" hidden><i class="fa-solid fa-magnifying-glass"></i><strong>No matching posts found</strong><p>Try changing your search or filters.</p><button type="button" id="plmaResetFilters">Clear filters</button></div>
    <?php if ($att): ?>
    <div class="plv-card" id="attendees" style="margin-top:28px">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap">
        <div><h2 style="margin:0 0 6px"><i class="fa-solid fa-users"></i> Attendees — <?= plma_e($att['event']['title']) ?></h2>
        <p style="margin:0 0 14px"><?= date('D, d M Y', strtotime($att['event']['event_date'])) ?> · <?= (int)$att['registrations'] ?> registration<?= $att['registrations'] == 1 ? '' : 's' ?> · <?= (int)$att['seats_taken'] ?> seat<?= $att['seats_taken'] == 1 ? '' : 's' ?> booked<?= $att['capacity'] ? ' of ' . (int)$att['capacity'] . ' (' . (int)$att['seats_left'] . ' left)' : '' ?></p></div>
        <div style="display:flex;gap:8px"><?php if ($att['attendees']): ?><a class="plma-action" href="my-events-ads.php?attendees=<?= $attId ?>&amp;csv=1"><i class="fa-solid fa-file-csv"></i> Download CSV</a><?php endif; ?><a class="plma-action" href="my-events-ads.php"><i class="fa-solid fa-xmark"></i> Close</a></div>
      </div>
      <?php if (!$att['attendees']): ?><p class="plv-muted">No one has registered yet.</p><?php else: ?>
      <div style="overflow-x:auto"><table class="plma-att-table" style="width:100%;border-collapse:collapse;font-size:14px">
        <thead><tr style="text-align:left;border-bottom:1px solid #e5e7eb"><th style="padding:8px">#</th><th style="padding:8px">Name</th><th style="padding:8px">Mobile</th><th style="padding:8px">Email</th><th style="padding:8px">Seats</th><th style="padding:8px">Registered</th></tr></thead>
        <tbody><?php foreach ($att['attendees'] as $i => $p): ?><tr style="border-bottom:1px solid #f1f5f9"><td style="padding:8px"><?= $i + 1 ?></td><td style="padding:8px"><strong><?= plma_e($p['name']) ?></strong></td>
          <td style="padding:8px"><?php if ($p['phone']): ?><a href="tel:<?= plma_e($p['phone']) ?>"><?= plma_e($p['phone']) ?></a><?php endif; ?></td><td style="padding:8px"><?php if ($p['email']): ?><a href="mailto:<?= plma_e($p['email']) ?>"><?= plma_e($p['email']) ?></a><?php endif; ?></td>
          <td style="padding:8px"><?= (int)$p['seats'] ?></td><td style="padding:8px"><?= plma_e(date('d M Y, g:i A', strtotime($p['created_at']))) ?></td></tr><?php endforeach; ?></tbody>
      </table></div><?php endif; ?>
    </div>
    <?php endif; ?>
    <div class="plv-card" id="received" style="margin-top:28px">
      <h2 style="margin:0 0 6px"><i class="fa-solid fa-inbox"></i> Registrations &amp; enquiries received</h2>
      <p style="margin:0 0 14px">People who registered for your events or sent an enquiry about your posts.</p>
      <?php if (!$myReceived): ?><p class="plv-muted">Nothing yet. They will appear here (and in your notifications) when members respond.</p><?php endif; ?>
      <?php foreach ($myReceived as $q): ?>
      <div class="plv-enquiry">
        <div><strong><?= plma_e($q['name']) ?></strong> <span class="plv-status <?= $q['kind'] === 'register' ? 'is-approved' : 'is-pending' ?>"><?= $q['kind'] === 'register' ? 'Registered' : 'Enquiry' ?></span>
          <small style="display:block">on “<?= plma_e($q['item_title'] ?? 'Removed post') ?>” · <?= plma_e(web_ago($q['created_at'])) ?></small></div>
        <?php if (trim((string)$q['message']) !== ''): ?><p style="margin:6px 0;white-space:pre-line"><?= plma_e($q['message']) ?></p><?php endif; ?>
        <div style="display:flex;gap:14px;flex-wrap:wrap"><?php if ($q['phone']): ?><a href="tel:<?= plma_e($q['phone']) ?>"><i class="fa-solid fa-phone"></i> <?= plma_e($q['phone']) ?></a><?php endif; ?><?php if ($q['email']): ?><a href="mailto:<?= plma_e($q['email']) ?>"><i class="fa-regular fa-envelope"></i> <?= plma_e($q['email']) ?></a><?php endif; ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="plv-card" id="registrations" style="margin-top:20px">
      <h2 style="margin:0 0 6px"><i class="fa-solid fa-ticket"></i> Events I registered for</h2>
      <?php if (!$myRegs): ?><p class="plv-muted">You have not registered for any events yet. <a href="events-ads-listings.php?type=event">Find events</a></p><?php endif; ?>
      <?php foreach ($myRegs as $r): ?>
      <div class="plv-item" style="display:flex;justify-content:space-between;align-items:center;gap:12px"><div><?php if (strtotime($r['end_date'] ?: $r['event_date']) >= strtotime('today')): ?><a href="event-ad-details.php?type=event&amp;id=<?= (int)$r['id'] ?>"><strong><?= plma_e($r['title']) ?></strong></a><?php else: ?><strong><?= plma_e($r['title']) ?></strong><?php endif; ?>
        <small style="display:block"><i class="fa-regular fa-calendar"></i> <?= date('D, d M Y', strtotime($r['event_date'])) ?><?= $r['venue'] ? ' · ' . plma_e($r['venue']) : '' ?> · registered <?= plma_e(web_ago($r['reg_at'])) ?></small></div>
        <span style="display:flex;gap:8px;align-items:center"><span class="plv-status <?= strtotime($r['end_date'] ?: $r['event_date']) < strtotime('today') ? 'is-closed' : 'is-approved' ?>"><?= strtotime($r['end_date'] ?: $r['event_date']) < strtotime('today') ? 'Completed' : 'Upcoming' ?><?= $r['reg_seats'] > 1 ? ' · ' . (int)$r['reg_seats'] . ' seats' : '' ?></span>
        <?php if (strtotime($r['end_date'] ?: $r['event_date']) >= strtotime('today')): ?><button type="button" class="plma-action plma-action-delete" data-cancel-reg="<?= (int)$r['id'] ?>"><i class="fa-solid fa-xmark"></i> Cancel</button><?php endif; ?></span></div>
      <?php endforeach; ?>
    </div>
    <div class="plv-card" id="saved" style="margin-top:20px">
      <h2 style="margin:0 0 6px"><i class="fa-solid fa-bookmark"></i> Saved events &amp; advertisements</h2>
      <?php if (!$mySavedEv && !$mySavedAd): ?><p class="plv-muted">Nothing saved yet. Tap <i class="fa-regular fa-bookmark"></i> Save on an event or advertisement to keep it here.</p><?php endif; ?>
      <?php foreach (array_merge($mySavedEv, $mySavedAd) as $s): $sEv = $s['type'] === 'event'; ?>
      <div class="plv-item" style="display:flex;justify-content:space-between;align-items:center;gap:12px"><div><a href="<?= plma_e($s['url']) ?>"><strong><?= plma_e($s['title']) ?></strong></a>
        <small style="display:block"><i class="fa-solid <?= $sEv ? 'fa-calendar-days' : 'fa-bullhorn' ?>"></i> <?= $sEv ? 'Event · ' . plma_e($s['date_text']) . ' · ' . plma_e($s['location_text']) : 'Advertisement · ' . plma_e($s['advertiser']) . ($s['valid_text'] ? ' · ' . plma_e($s['valid_text']) : '') ?></small></div>
        <span style="display:flex;gap:8px;align-items:center"><?php if ($sEv && $s['past']): ?><span class="plv-status is-closed">Completed</span><?php endif; ?><button type="button" class="plma-action" data-unsave="<?= $sEv ? 'events' : 'ads' ?>" data-id="<?= (int)$s['id'] ?>"><i class="fa-solid fa-bookmark"></i> Remove</button></span></div>
      <?php endforeach; ?>
    </div>
    <script>
    document.addEventListener('click', async function (e) {
      var b = e.target.closest('[data-cancel-reg],[data-unsave]'); if (!b) return;
      if (b.dataset.cancelReg) {
        if (!confirm('Cancel your registration for this event?')) return;
        b.disabled = true; var r = await PL.post('events_cancel_registration', { id: b.dataset.cancelReg });
      } else {
        b.disabled = true; var r = await PL.post(b.dataset.unsave + '_save', { id: b.dataset.id });
      }
      if (r.error) { b.disabled = false; return PL.toast(r.error, true); }
      PL.toast(b.dataset.cancelReg ? r.message : 'Removed from saved.'); b.closest('.plv-item').remove();
    });
    </script>
  </section>
</main>

<div class="plma-modal" id="plmaModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="plmaModalTitle">
  <div class="plma-modal-shade" data-modal-close></div><div class="plma-modal-box"><header><span class="plma-modal-icon"><i class="fa-solid fa-circle-info"></i></span><button type="button" aria-label="Close dialog" data-modal-close><i class="fa-solid fa-xmark"></i></button></header><h2 id="plmaModalTitle">Confirm action</h2><p id="plmaModalMessage"></p><div class="plma-modal-reason" id="plmaModalReason" hidden></div><footer><button type="button" class="plma-btn plma-btn-light" data-modal-close>Cancel</button><button type="button" class="plma-btn plma-btn-primary" id="plmaModalConfirm">Confirm</button></footer></div>
</div>
<div class="plma-toast" id="plmaToast" role="status" aria-live="polite"><i class="fa-solid fa-circle-check"></i><span><strong id="plmaToastTitle">Done</strong><small id="plmaToastMessage"></small></span><button type="button" id="plmaToastClose" aria-label="Dismiss"><i class="fa-solid fa-xmark"></i></button></div>
 
<?php include 'footer.php'; ?>
