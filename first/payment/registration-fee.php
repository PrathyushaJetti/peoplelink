<?php
// Complete registration: the one-time registration fee (Rs 99) for new members, paid through Razorpay.
// The price comes from the "Registration fee" package on the server; the account is unlocked only after the server verifies the payment.
require_once dirname(__DIR__, 2) . '/matrimoney/includes/bridge.php';
require_once dirname(__DIR__, 2) . '/matrimoney/includes/payments.php';
pl_ensure_schema();
$rfUser = current_user();
$rfNext = safe_next($_GET['next'] ?? null) ?: '/peoplelink/first/community-home.php';
if (!$rfUser) { header('Location: ' . DASHBOARD_URL . 'signup.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? PL_REG_FEE_PAGE)); exit; }
$rfPreview = ($rfUser['role'] ?? '') === 'admin' && isset($_GET['preview']); // admins can look at the page
if (!pl_reg_fee_due($rfUser) && !$rfPreview) { header('Location: ' . $rfNext); exit; } // nothing to pay
$rfPkg = pl_reg_fee_package();
$rfAmount = pl_reg_fee_amount();
$rfComm = pl_resolve_community((int)$rfUser['id']);
$rfE = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$pageTitle = 'Complete your registration | PeopleLink';
include __DIR__ . '/header.php';
?>
<main class="rf">
  <div class="rf-wrap">
    <section class="rf-card rf-pay">
      <span class="rf-step"><i class="fa-solid fa-circle-check"></i> Account created · <b>Last step</b></span>
      <?php if ($rfComm): /* Issue 11: the chosen community stays visible through registration */ ?><div style="display:inline-flex;align-items:center;gap:8px;background:#eef6fd;border:1px solid #cfe2f3;color:#07579D;border-radius:30px;padding:6px 14px;font-weight:700;font-size:14px;margin-bottom:10px"><?= pl_comm_icon($rfComm, 'inline') ?> Joining the <?= $rfE($rfComm['name']) ?> Family</div><?php endif; ?>
      <h1>Complete your registration</h1>
      <p class="rf-lead">Pay a <b>one-time registration fee</b> to activate your PeopleLink account<?= $rfComm ? ' in the <b>' . $rfE($rfComm['name']) . '</b> community' : '' ?>.</p>

      <div class="rf-amount">
        <div><small>One-time registration fee</small><strong>₹<?= number_format($rfAmount) ?></strong><span>Pay once · no renewal · no hidden charges</span></div>
        <i class="fa-solid fa-id-card"></i>
      </div>

      <dl class="rf-who">
        <div><dt>Name</dt><dd><?= $rfE($rfUser['name']) ?></dd></div>
        <div><dt>Email</dt><dd><?= $rfE($rfUser['email']) ?></dd></div>
        <?php if (!empty($rfUser['phone'])): ?><div><dt>Mobile</dt><dd><?= $rfE($rfUser['phone']) ?></dd></div><?php endif; ?>
        <?php if ($rfComm): ?><div><dt>Community</dt><dd><?= $rfE($rfComm['name']) ?></dd></div><?php endif; ?>
      </dl>

      <p class="rf-err" id="rfErr" role="alert" hidden></p>
      <div class="rf-done" id="rfDone" hidden><i class="fa-solid fa-circle-check"></i><div><b>Payment successful — your registration is complete.</b><span id="rfDoneTxt">Taking you to your community…</span></div></div>
      <button type="button" class="rf-btn" id="rfPay"<?= $rfPreview ? ' disabled' : '' ?>><i class="fa-solid fa-lock"></i> Pay ₹<?= number_format($rfAmount) ?> securely</button>
      <p class="rf-secure"><i class="fa-solid fa-shield-halved"></i> Secure payment by Razorpay · UPI, cards, net banking and wallets</p>
      <p class="rf-links"><a href="/peoplelink/first/payment/my-payments.php">My payments</a> · <a href="/peoplelink/first/community/community-support.php">Need help?</a> · <a href="<?= $rfE(DASHBOARD_URL) ?>logout.php">Log out</a></p>
      <?php if ($rfPreview): ?><p class="rf-note"><i class="fa-solid fa-eye"></i> Admin preview — the Pay button is turned off here.<?= pl_reg_fee_on() ? '' : ' Online payment is not set up yet (Razorpay keys), so new members are not asked to pay.' ?></p><?php endif; ?>
    </section>

    <aside class="rf-card rf-free">
      <span class="rf-badge"><i class="fa-solid fa-gift"></i> Included with your registration</span>
      <h2>These services are <span>FREE</span></h2>
      <p class="rf-free-note"><i class="fa-solid fa-circle-check"></i> FREE – No Additional Charges</p>
      <ul>
        <?php foreach (PL_FREE_SERVICES as [$name, $icon]): ?>
        <li><i class="fa-solid <?= $icon ?>"></i><span><?= $rfE($name) ?></span><b>FREE</b></li>
        <?php endforeach; ?>
      </ul>
      <p class="rf-small">Your ₹<?= number_format($rfAmount) ?> registration covers these services. No extra payment is ever collected for them.</p>
    </aside>
  </div>
</main>
<style>
.rf { background: linear-gradient(180deg, #eef5fc 0%, #f6f9fc 60%); padding: 48px 16px 64px; font-family: Inter, system-ui, sans-serif; }
.rf-wrap { max-width: 1080px; margin: 0 auto; display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, .85fr); gap: 22px; align-items: start; }
.rf-card { background: #fff; border: 1px solid #dfe9ef; border-radius: 20px; box-shadow: 0 14px 40px rgba(9, 43, 76, .08); padding: 30px 30px 26px; }
.rf-step { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; color: #1a8a67; background: #eaf8f2; border-radius: 30px; padding: 6px 12px; }
.rf h1 { font: 800 30px Manrope, Inter, sans-serif; color: #092B4C; margin: 14px 0 6px; }
.rf-lead { color: #425d70; margin: 0 0 20px; line-height: 1.6; }
.rf-amount { display: flex; align-items: center; justify-content: space-between; gap: 14px; border-radius: 16px; padding: 18px 22px; background: linear-gradient(120deg, #07579D, #1689CF); color: #fff; }
.rf-amount small { display: block; font-size: 13px; opacity: .85; }
.rf-amount strong { display: block; font: 800 40px Manrope, sans-serif; line-height: 1.1; margin: 2px 0; }
.rf-amount span { font-size: 13px; opacity: .9; }
.rf-amount > i { font-size: 42px; opacity: .35; }
.rf-who { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 18px; margin: 20px 0; }
.rf-who div { min-width: 0; }
.rf-who dt { font-size: 12px; color: #6b8293; text-transform: uppercase; letter-spacing: .05em; }
.rf-who dd { margin: 2px 0 0; font-weight: 600; color: #092B4C; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.rf-btn { width: 100%; height: 54px; border: 0; border-radius: 14px; background: linear-gradient(120deg, #07579D, #1689CF); color: #fff; font: 700 17px Inter, sans-serif; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 10px; box-shadow: 0 10px 24px rgba(7, 87, 157, .28); }
.rf-btn:disabled { opacity: .6; cursor: not-allowed; }
.rf-secure, .rf-links { text-align: center; font-size: 13px; color: #6b8293; margin: 12px 0 0; }
.rf-links a { color: #07579D; font-weight: 600; text-decoration: none; }
.rf-err { background: #fff1f3; color: #b4233f; border-radius: 10px; padding: 10px 14px; font-size: 14px; margin: 0 0 12px; }
.rf-done { display: flex; gap: 12px; align-items: center; background: #eaf8f2; color: #136f52; border-radius: 12px; padding: 12px 16px; margin: 0 0 12px; }
.rf-done i { font-size: 24px; } .rf-done span { display: block; font-size: 13px; }
.rf-err[hidden], .rf-done[hidden] { display: none; }
.rf-note { margin: 14px 0 0; padding: 10px 12px; border-radius: 10px; background: #fff8e8; color: #6b4a00; font-size: 13px; }
.rf-free { border-color: #cdeedd; background: linear-gradient(180deg, #f2fbf6, #fff 55%); }
.rf-badge { display: inline-flex; gap: 8px; align-items: center; font-size: 12.5px; font-weight: 700; color: #1a8a67; text-transform: uppercase; letter-spacing: .05em; }
.rf h2 { font: 800 24px Manrope, sans-serif; color: #092B4C; margin: 10px 0 4px; }
.rf h2 span { color: #1fa37a; }
.rf-free-note { display: inline-flex; align-items: center; gap: 8px; margin: 4px 0 14px; padding: 6px 12px; border-radius: 30px; background: #1fa37a; color: #fff; font-weight: 700; font-size: 13.5px; }
.rf-free ul { list-style: none; margin: 0; padding: 0; display: grid; gap: 8px; }
.rf-free li { display: flex; align-items: center; gap: 12px; padding: 11px 12px; border: 1px solid #e3f3ea; border-radius: 12px; background: #fff; }
.rf-free li i { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; background: #eaf8f2; color: #1a8a67; flex: none; }
.rf-free li span { flex: 1; font-weight: 600; color: #092B4C; }
.rf-free li b { font-size: 12px; color: #1a8a67; background: #eaf8f2; border-radius: 20px; padding: 3px 10px; }
.rf-small { font-size: 13px; color: #6b8293; margin: 14px 0 0; }
@media (max-width: 860px) { .rf-wrap { grid-template-columns: 1fr; } .rf { padding-top: 28px; } }
@media (max-width: 480px) { .rf-card { padding: 22px 18px; } .rf h1 { font-size: 24px; } .rf-amount strong { font-size: 32px; } .rf-who { grid-template-columns: 1fr; } }
</style>
<script>
(function () {
  var api = <?= json_encode(DASHBOARD_URL . 'api.php') ?>, csrf = <?= json_encode(csrf_token()) ?>, next = <?= json_encode($rfNext) ?>;
  var pkg = <?= (int)($rfPkg['id'] ?? 0) ?>, btn = document.getElementById('rfPay'), err = document.getElementById('rfErr');
  var who = { name: <?= json_encode((string)$rfUser['name']) ?>, email: <?= json_encode((string)$rfUser['email']) ?>, contact: <?= json_encode((string)($rfUser['phone'] ?? '')) ?> };
  function fail(m) { err.textContent = m; err.hidden = false; btn.disabled = false; }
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
    post('payment_create_order', { package_id: pkg }).then(function (o) {
      if (!o || o.ok === false || o.error) return fail((o && o.error) || 'Payment could not be started.');
      return loadRzp().then(function () {
        var rz = new window.Razorpay({
          key: o.key_id, order_id: o.order_id, amount: o.amount, currency: o.currency || 'INR', name: 'PeopleLink', description: 'One-time registration fee',
          prefill: who, theme: { color: '#07579D' },
          handler: function (resp) {
            post('payment_verify', resp).then(function (v) {
              if (!v || v.ok === false || v.error) return fail((v && v.error) || 'Payment could not be verified. If money was deducted, it will update automatically.');
              document.getElementById('rfDone').hidden = false; btn.hidden = true;
              setTimeout(function () { location.href = next; }, 1600);
            });
          },
          modal: { ondismiss: function () { btn.disabled = false; } }
        });
        rz.on('payment.failed', function (e) { fail((e && e.error && e.error.description) || 'Payment failed. Please try again.'); });
        // Issue 20: "Scan UPI QR" or online checkout
        if (window.PLPay) PLPay.open(o, { post: post, checkout: function () { rz.open(); }, onClose: function () { btn.disabled = false; },
          onPaid: function () { document.getElementById('rfDone').hidden = false; btn.hidden = true; setTimeout(function () { location.href = next; }, 1200); } });
        else rz.open();
      });
    }).catch(function (e) { fail(e.message || 'Payment could not be started.'); });
  });
})();
</script>
<script src="pl-pay.js?v=1"></script>
<?php include __DIR__ . '/footer.php'; ?>
