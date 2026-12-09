<?php
// My Enquiries (buyer side, spec 5B): enquiries I sent to sellers, with their status (live: marketplace_my_enquiries / marketplace_enquiry_status)
require_once dirname(__DIR__) . '/_web.php';
web_require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'close') {
    $_POST['status'] = 'closed';
    web_post('marketplace_enquiry_status', 'my-marketplace-enquiries.php');
}
$_REQUEST['per'] = 50; $_REQUEST['page'] = 1;
$meList = web_call('marketplace_my_enquiries', ['per' => 50])['enquiries'] ?? [];
$meStatus = ['sent' => 'Sent', 'viewed' => 'Seen by seller', 'responded' => 'Seller responded', 'closed' => 'Closed'];
$meListing = ['active' => 'Available', 'sold' => 'Sold', 'closed' => 'Closed', 'expired' => 'Expired', 'pending_approval' => 'Under review', 'suspended' => 'Unavailable', 'rejected' => 'Unavailable', 'draft' => 'Unavailable'];
include 'header.php'; ?>

<main class="pl-my-market">
    <section class="pl-mm-hero">
        <div class="pl-mm-container pl-mm-hero-inner">
            <div>
                <span class="pl-mm-eyebrow">PEOPLELINK MARKETPLACE</span>
                <h1>My Enquiries</h1>
                <p>Enquiries you have sent to sellers and where each one stands.</p>
            </div>
            <a href="marketplace-search-results.php" class="pl-mm-btn pl-mm-btn-primary"><i class="fa-solid fa-store"></i> Browse Marketplace</a>
        </div>
    </section>
    <?= web_flash_html() ?>
    <div class="pl-mm-container pl-mm-content">
        <section class="plv-card plv-section">
            <div class="plv-section-head">
                <span class="plv-section-icon orange"><i class="fa-solid fa-paper-plane"></i></span>
                <div><h2>Enquiries Sent</h2><p>You are notified when a seller responds.</p></div>
                <span class="plv-count"><?= count($meList) ?> enquir<?= count($meList) === 1 ? 'y' : 'ies' ?></span>
            </div>
            <?php if (!$meList): ?><div class="plv-empty"><i class="fa-regular fa-comments"></i><h3>No enquiries yet</h3><p>When you contact a seller about a listing, it appears here.</p></div><?php endif; ?>
            <?php foreach ($meList as $q): ?>
            <article class="plv-enquiry pl-me-row">
                <a class="pl-me-cover" href="marketplace-listing-details.php?id=<?= (int)$q['listing_id'] ?>"><img src="<?= h($q['listing_cover'] ?: 'images/no-photo.svg') ?>" alt="" loading="lazy"></a>
                <div class="pl-me-body">
                    <div class="plv-enquiry-top"><strong><a href="marketplace-listing-details.php?id=<?= (int)$q['listing_id'] ?>"><?= h($q['listing_title'] ?? 'Listing') ?></a>
                        <span class="pl-mm-enq-st st-<?= h($q['status']) ?>"><?= h($meStatus[$q['status']] ?? ucfirst($q['status'])) ?></span></strong>
                        <small><?= h(date('d M Y, h:i A', strtotime($q['created_at']))) ?> · Seller: <?= h($q['seller'] ?: 'Member') ?> · Listing: <?= h($meListing[$q['listing_status']] ?? 'Unavailable') ?></small></div>
                    <?php if (trim((string)$q['message']) !== ''): ?><p><?= h($q['message']) ?></p><?php endif; ?>
                    <?php if ($q['responded_at']): ?><p class="pl-mm-reason pl-mm-note"><i class="fa-solid fa-reply"></i> Seller responded on <?= h(date('d M Y', strtotime($q['responded_at']))) ?>. Check your notifications for their message.</p><?php endif; ?>
                    <?php if ($q['status'] !== 'closed'): ?><form method="post" class="pl-mm-enq-actions" onsubmit="return confirm('Close this enquiry?')"><?= web_csrf_field() ?><input type="hidden" name="do" value="close"><input type="hidden" name="enquiry_id" value="<?= (int)$q['id'] ?>"><button class="pl-mm-action action-close"><i class="fa-solid fa-lock"></i> Close enquiry</button></form><?php endif; ?>
                </div>
            </article>
            <?php endforeach; ?>
        </section>
    </div>
</main>

<?php include 'footer.php'; ?>
