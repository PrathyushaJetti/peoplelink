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
include 'header.php'; ?>

<main class="lp">
  <div class="lp-wrap">
    <section class="lp-card">
      <span class="lp-step"><i class="fas fa-check-circle"></i> Listing saved · <b>Last step</b></span>
      <h1>Pay to publish your listing</h1>
      <p class="lp-lead">A fee of <b>₹<?= number_format($plAmount) ?></b> is charged for each listing. <?= $plLive ? 'Your listing goes live as soon as the payment is confirmed.' : 'After payment, the admin checks your listing and it goes live once approved.' ?></p>

      <div class="lp-item">
        <?php if ($plCover): ?><img src="<?= h($plCover) ?>" alt=""><?php else: ?><span class="lp-noimg"><i class="fas fa-store"></i></span><?php endif; ?>
        <div>
          <?php if ($plCat !== ''): ?><small><?= h($plCat) ?></small><?php endif; ?>
          <strong><?= h($plRow['title']) ?></strong>
          <span><?= $plRow['price'] !== null && $plRow['price'] !== '' ? h(web_inr($plRow['price'])) : 'Price on request' ?><?= $plRow['city'] ? ' · ' . h($plRow['city']) : '' ?></span>
        </div>
      </div>

      <div class="lp-amount"><span>Listing fee</span><strong>₹<?= number_format($plAmount) ?></strong></div>

      <p class="lp-err" id="lpErr" role="alert" hidden></p>
      <div class="lp-done" id="lpDone" hidden><i class="fas fa-check-circle"></i><div><b>Payment successful.</b><span><?= $plLive ? 'Your listing is now live.' : 'Your listing is sent to the admin for approval.' ?> Taking you to My Listings…</span></div></div>
      <button type="button" class="lp-btn" id="lpPay"><i class="fas fa-lock"></i> Pay ₹<?= number_format($plAmount) ?> securely</button>
      <p class="lp-secure"><i class="fas fa-shield-alt"></i> Secure payment by Razorpay · UPI, cards, net banking and wallets</p>
      <p class="lp-links"><a href="post-marketplace-listing.php?edit=<?= $plId ?>">Edit listing</a> · <a href="my-marketplace-listings.php">Pay later</a> · <a href="/peoplelink/first/payment/my-payments.php">My payments</a></p>
    </section>
  </div>
</main>
<style>
.lp { background: #f4f7fb; padding: 44px 16px 64px; }
.lp-wrap { max-width: 620px; margin: 0 auto; }
.lp-card { background: #fff; border: 1px solid #dfe8f1; border-radius: 18px; box-shadow: 0 12px 34px rgba(9, 43, 76, .07); padding: 28px; }
.lp-step { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; color: #1a8a67; background: #eaf8f2; border-radius: 30px; padding: 6px 12px; }
.lp h1 { font-size: 26px; font-weight: 800; color: #0d2a4a; margin: 14px 0 6px; }
.lp-lead { color: #4a6075; line-height: 1.6; margin: 0 0 18px; font-size: 15px; }
.lp-item { display: flex; gap: 14px; align-items: center; border: 1px solid #e3ebf3; border-radius: 14px; padding: 12px; }
.lp-item img, .lp-noimg { flex: none; width: 76px; height: 76px; border-radius: 10px; object-fit: cover; }
.lp-noimg { display: grid; place-items: center; background: #eef4fb; color: #1d4ed8; font-size: 24px; }
.lp-item div { min-width: 0; display: grid; gap: 3px; }
.lp-item small { font-size: 12px; color: #1d4ed8; font-weight: 600; }
.lp-item strong { font-size: 16px; color: #0d2a4a; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.lp-item span { font-size: 14px; color: #4a6075; }
.lp-amount { display: flex; justify-content: space-between; align-items: center; margin: 18px 0; padding: 14px 18px; border-radius: 12px; background: #eef4fb; color: #0d2a4a; font-size: 15px; }
.lp-amount strong { font-size: 26px; font-weight: 800; color: #1d4ed8; }
.lp-btn { width: 100%; height: 52px; border: 0; border-radius: 12px; background: #1d4ed8; color: #fff; font-size: 16px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 10px; }
.lp-btn:hover { background: #1a43bd; }
.lp-btn:disabled { opacity: .6; cursor: not-allowed; }
.lp-btn:focus-visible { outline: 3px solid #93b4f5; outline-offset: 2px; }
.lp-secure, .lp-links { text-align: center; font-size: 13px; color: #5d7286; margin: 12px 0 0; }
.lp-links a { color: #1d4ed8; font-weight: 600; text-decoration: none; }
.lp-err { background: #fff1f3; color: #b4233f; border-radius: 10px; padding: 10px 14px; font-size: 14px; margin: 0 0 12px; }
.lp-done { display: flex; gap: 12px; align-items: flex-start; background: #eaf8f2; color: #14684f; border-radius: 12px; padding: 14px; margin: 0 0 12px; }
.lp-done i { font-size: 22px; } .lp-done div { display: grid; gap: 2px; font-size: 14px; }
.lp-done[hidden], .lp-err[hidden], .lp-btn[hidden] { display: none; }
@media (max-width: 480px) { .lp-card { padding: 20px 16px; } .lp h1 { font-size: 22px; } }
</style>
<script>
(function () {
  var api = <?= json_encode(DASHBOARD_URL . 'api.php') ?>, csrf = <?= json_encode(csrf_token()) ?>;
  var pkg = <?= (int)($plPkg['id'] ?? 0) ?>, ref = <?= $plId ?>, btn = document.getElementById('lpPay'), err = document.getElementById('lpErr');
  var who = { name: <?= json_encode((string)$webUser['name']) ?>, email: <?= json_encode((string)$webUser['email']) ?>, contact: <?= json_encode((string)($webUser['phone'] ?? '')) ?> };
  function fail(m) { err.textContent = m; err.hidden = false; btn.disabled = false; }
  function done() { document.getElementById('lpDone').hidden = false; btn.hidden = true; err.hidden = true; setTimeout(function () { location.href = 'my-marketplace-listings.php'; }, 1600); }
  function post(action, data) {
    var fd = new FormData(); fd.set('action', action); fd.set('csrf', csrf);
    Object.keys(data).forEach(function (k) { fd.set(k, data[k]); });
    return fetch(api, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json(); }).catch(function () { return { ok: false, error: 'Network error. Check your connection and try again.' }; });
  }
  function loadRzp() {
    return new Promise(function (ok, no) {
      if (window.Razorpay) return ok();
      var s = document.createElement('script'); s.src = 'https://checkout.razorpay.com/v1/checkout.js';
      s.onload = ok; s.onerror = function () { no(new Error('The payment window could not load. Please try again.')); }; document.head.appendChild(s);
    });
  }
  btn.addEventListener('click', function () {
    err.hidden = true; btn.disabled = true;
    post('payment_create_order', { package_id: pkg, ref_entity: 'mp_listing', ref_id: ref }).then(function (o) {
      if (!o || o.ok === false || o.error) return fail((o && o.error) || 'Payment could not be started.');
      return loadRzp().then(function () {
        var rz = new window.Razorpay({
          key: o.key_id, order_id: o.order_id, amount: o.amount, currency: o.currency || 'INR', name: 'PeopleLink', description: 'Marketplace listing fee',
          prefill: who, theme: { color: '#1d4ed8' },
          handler: function (resp) {
            post('payment_verify', resp).then(function (v) {
              if (!v || v.ok === false || v.error) return fail((v && v.error) || 'Payment could not be verified. If money was deducted, it will update automatically.');
              done();
            });
          },
          modal: { ondismiss: function () { btn.disabled = false; } }
        });
        rz.on('payment.failed', function (e) { fail((e && e.error && e.error.description) || 'Payment failed. Please try again.'); });
        if (window.PLPay) PLPay.open(o, { post: post, color: '#1d4ed8', checkout: function () { rz.open(); }, onClose: function () { btn.disabled = false; }, onPaid: done });
        else rz.open();
      });
    }).catch(function (e) { fail(e.message || 'Payment could not be started.'); });
  });
})();
</script>
<script src="/peoplelink/first/payment/pl-pay.js?v=1"></script>
<?php include 'footer.php'; ?>
