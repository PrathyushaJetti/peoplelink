<?php
// Pay the marketplace listing fee (Rs 100) for one listing through Razorpay.
// The price comes from the "Marketplace listing fee" package; the listing moves on only after the server verifies the payment.
require_once dirname(__DIR__) . '/_web.php';
require_once dirname(__DIR__, 2) . '/matrimoney/includes/payments.php';
web_require_login();
$plId = (int)($_GET['id'] ?? 0);
$plRow = $plId ? pl_api_own(pl_entity('mp_listing'), $plId, $webUid) : null;
if (!$plRow || $plRow['deleted_at']) { flash('Listing not found.', 'error'); header('Location: my-marketplace-listings.php'); exit; }
if ($plRow['payment_status'] === 'paid' || $plRow['status'] !== 'draft') { header('Location: my-marketplace-listings.php'); exit; }
if (!pl_mp_fee_on()) {
    // no fee is being collected right now: send it straight to the admin
    $r = web_call('marketplace_submit', ['id' => $plId], true);
    flash(empty($r['error']) ? 'Your listing is sent to the admin for approval.' : $r['error'], empty($r['error']) ? 'success' : 'error');
    header('Location: my-marketplace-listings.php'); exit;
}
$plPkg = pl_mp_fee_package();
$plAmount = pl_mp_fee_amount();
$plCover = pl_ent_covers(pl_entity('mp_listing'), [$plId])[$plId] ?? null;
$plCat = (string)(rows('SELECT name FROM categories WHERE id=?', [(int)$plRow['category_id']])[0]['name'] ?? '');
$plLive = (bool)pl_setting('mp_fee_auto_publish');
$PB = [
    'step' => 'Listing saved. Last step', 'title' => 'Pay to publish your listing',
    'lead' => 'A fee of ₹' . number_format($plAmount) . ' is charged for each listing. ' . ($plLive ? 'Your listing goes live as soon as the payment is confirmed.' : 'After payment, the admin checks your listing and it goes live once approved.'),
    'item' => ['img' => $plCover, 'icon' => 'fa-store', 'small' => $plCat, 'title' => $plRow['title'],
        'sub' => ($plRow['price'] !== null && $plRow['price'] !== '' ? web_inr($plRow['price']) : 'Price on request') . ($plRow['city'] ? ', ' . $plRow['city'] : '')],
    'label' => 'Listing fee', 'choices' => [[(int)($plPkg['id'] ?? 0), 'Listing fee', '', $plAmount]],
    'ref_entity' => 'mp_listing', 'ref_id' => $plId, 'description' => 'Marketplace listing fee', 'back' => 'my-marketplace-listings.php',
    'done' => ['Payment successful.', ($plLive ? 'Your listing is now live.' : 'Your listing is sent to the admin for approval.') . ' Taking you to My Listings…'],
    'links' => [['post-marketplace-listing.php?edit=' . $plId, 'Edit listing'], ['my-marketplace-listings.php', 'Pay later'], ['/peoplelink/first/payment/my-payments.php', 'My payments']],
];
include 'header.php';
include dirname(__DIR__) . '/payment/_pay_box.php';
include 'footer.php'; ?>
