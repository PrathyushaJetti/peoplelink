<?php
// One payment card for a single item (marketplace listing, event, advertisement) through Razorpay.
// The page sets $PB before including this file:
//   step, title, lead, item [img, icon, small, title, sub], label, choices [[package_id, name, note, amount]], picked (index),
//   ref_entity, ref_id, description, done [title, text], back, links [[url, text]]
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
$pbPick = $PB['choices'][$PB['picked'] ?? 0] ?? $PB['choices'][0];
$pbMany = count($PB['choices']) > 1;
$pbInr = fn($n) => '₹' . number_format((float)$n);
?>
<main class="lp">
  <div class="lp-wrap">
    <section class="lp-card">
      <span class="lp-step"><?= h($PB['step']) ?></span>
      <h1><?= h($PB['title']) ?></h1>
      <p class="lp-lead"><?= h($PB['lead']) ?></p>

      <div class="lp-item">
        <?php if (!empty($PB['item']['img'])): ?><img src="<?= h($PB['item']['img']) ?>" alt=""><?php else: ?><span class="lp-noimg"><i class="fa-solid fas <?= h($PB['item']['icon']) ?>"></i></span><?php endif; ?>
        <div>
          <?php if (!empty($PB['item']['small'])): ?><small><?= h($PB['item']['small']) ?></small><?php endif; ?>
          <strong><?= h($PB['item']['title']) ?></strong>
          <span><?= h($PB['item']['sub']) ?></span>
        </div>
      </div>

      <?php if ($pbMany): ?>
      <div class="lp-packs" role="radiogroup" aria-label="Package">
        <?php foreach ($PB['choices'] as $i => $c): ?>
        <label><input type="radio" name="lpPack" value="<?= (int)$c[0] ?>" data-amount="<?= h($pbInr($c[3])) ?>"<?= $c === $pbPick ? ' checked' : '' ?>><span><b><?= h($c[1]) ?></b><small><?= h($c[2]) ?></small></span><em><?= h($pbInr($c[3])) ?></em></label>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <div class="lp-amount"><span><?= h($PB['label']) ?></span><strong data-lp-amount><?= h($pbInr($pbPick[3])) ?></strong></div>

      <p class="lp-err" id="lpErr" role="alert" hidden></p>
      <div class="lp-done" id="lpDone" role="status" hidden><i class="fa-solid fas fa-check-circle"></i><div><b><?= h($PB['done'][0]) ?></b><span><?= h($PB['done'][1]) ?></span></div></div>
      <button type="button" class="lp-btn" id="lpPay">Pay <span data-lp-amount><?= h($pbInr($pbPick[3])) ?></span> securely</button>
      <p class="lp-secure">Secure payment by Razorpay: UPI, cards, net banking and wallets</p>
      <p class="lp-links"><?php foreach ($PB['links'] as [$u, $t]): ?><a href="<?= h($u) ?>"><?= h($t) ?></a><?php endforeach; ?></p>
    </section>
  </div>
</main>
<style>
.lp, .lp * { box-sizing: border-box; }
.lp { background: #f4f7fb; padding: 44px 16px 64px; font-family: Inter, "Segoe UI", sans-serif; }
.lp-wrap { max-width: 620px; margin: 0 auto; }
.lp-card { background: #fff; border: 1px solid #dfe8f1; border-radius: 18px; box-shadow: 0 12px 34px rgba(9, 43, 76, .07); padding: 28px; }
.lp-step { display: inline-block; font-size: 13px; font-weight: 600; color: #14684f; background: #eaf8f2; border-radius: 8px; padding: 6px 12px; }
.lp .lp-card h1 { font: 800 26px/1.25 Manrope, Inter, sans-serif; color: #0d2a4a; margin: 14px 0 6px; }
.lp .lp-lead { color: #4a6075; line-height: 1.6; margin: 0 0 18px; font-size: 15px; }
.lp-item { display: flex; gap: 14px; align-items: center; border: 1px solid #e3ebf3; border-radius: 14px; padding: 12px; }
.lp-item img, .lp-noimg { flex: none; width: 76px; height: 76px; border-radius: 10px; object-fit: cover; }
.lp-noimg { display: grid; place-items: center; background: #eef4fb; color: #07579D; font-size: 24px; }
.lp-item div { min-width: 0; display: grid; gap: 3px; }
.lp-item small { font-size: 13px; color: #07579D; font-weight: 600; }
.lp-item strong { font-size: 16px; color: #0d2a4a; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.lp-item span { font-size: 14px; color: #4a6075; }
.lp-packs { display: grid; gap: 9px; margin-top: 18px; }
.lp-packs label { display: flex; align-items: center; gap: 12px; padding: 13px 16px; border: 1px solid #c9d8e5; border-radius: 12px; cursor: pointer; }
.lp-packs input { width: 18px; height: 18px; margin: 0; accent-color: #07579D; }
.lp-packs span { flex: 1; display: grid; } .lp-packs b { font-size: 15px; color: #0d2a4a; } .lp-packs small { font-size: 13px; color: #56708a; }
.lp-packs em { font: 800 18px Manrope, Inter, sans-serif; color: #0d2a4a; }
.lp-packs label:has(:checked) { border-color: #07579D; background: #f0f7fd; box-shadow: inset 0 0 0 1px #07579D; }
.lp-amount { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin: 18px 0; padding: 14px 18px; border-radius: 12px; background: #eef4fb; color: #0d2a4a; font-size: 15px; }
.lp-amount strong { font: 800 26px Manrope, Inter, sans-serif; color: #07579D; }
.lp-btn { width: 100%; height: 52px; border: 0; border-radius: 12px; background: #07579D; color: #fff; font: 700 16px Inter, sans-serif; cursor: pointer; }
.lp-btn:hover { background: #092B4C; }
.lp-btn:disabled { opacity: .6; cursor: progress; }
.lp-btn:focus-visible, .lp-packs label:has(:focus-visible) { outline: 3px solid #F58A16; outline-offset: 2px; }
.lp .lp-secure, .lp .lp-links { text-align: center; font-size: 13px; color: #5d7286; margin: 12px 0 0; }
.lp-links { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px 20px; }
.lp-links a { color: #07579D; font-weight: 600; font-size: 14px; }
.lp .lp-err { background: #fff1f3; color: #b4233f; border-radius: 10px; padding: 10px 14px; font-size: 14px; margin: 0 0 12px; }
.lp-done { display: flex; gap: 12px; align-items: flex-start; background: #eaf8f2; color: #14684f; border-radius: 12px; padding: 14px; margin: 0 0 12px; }
.lp-done i { font-size: 22px; } .lp-done div { display: grid; gap: 2px; font-size: 14px; }
.lp-done[hidden], .lp-err[hidden], .lp-btn[hidden] { display: none !important; }
@media (max-width: 480px) { .lp-card { padding: 20px 16px; } .lp .lp-card h1 { font-size: 22px; } }
</style>
<script>
(function () {
  var P = <?= json_encode(['api' => DASHBOARD_URL . 'api.php', 'csrf' => csrf_token(), 'pkg' => (int)$pbPick[0], 'entity' => $PB['ref_entity'], 'ref' => (int)$PB['ref_id'], 'about' => $PB['description'], 'back' => $PB['back'],
      'who' => ['name' => (string)$webUser['name'], 'email' => (string)$webUser['email'], 'contact' => (string)($webUser['phone'] ?? '')]], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?>;
  var btn = document.getElementById('lpPay'), err = document.getElementById('lpErr'), packs = document.querySelectorAll('[name=lpPack]');
  function lock(v) { btn.disabled = v; packs.forEach(function (p) { p.disabled = v; }); }
  function fail(m) { err.textContent = m; err.hidden = false; lock(false); }
  function done() { document.getElementById('lpDone').hidden = false; btn.hidden = true; err.hidden = true; setTimeout(function () { location.href = P.back; }, 1800); }
  packs.forEach(function (p) {
    p.addEventListener('change', function () { P.pkg = +p.value; document.querySelectorAll('[data-lp-amount]').forEach(function (s) { s.textContent = p.dataset.amount; }); });
  });
  function post(action, data) {
    var fd = new FormData(); fd.set('action', action); fd.set('csrf', P.csrf);
    Object.keys(data).forEach(function (k) { fd.set(k, data[k]); });
    return fetch(P.api, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json' } })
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
    err.hidden = true; lock(true);
    post('payment_create_order', { package_id: P.pkg, ref_entity: P.entity, ref_id: P.ref }).then(function (o) {
      if (!o || o.ok === false || o.error) return fail((o && o.error) || 'Payment could not be started.');
      return loadRzp().then(function () {
        var rz = new window.Razorpay({
          key: o.key_id, order_id: o.order_id, amount: o.amount, currency: o.currency || 'INR', name: 'PeopleLink', description: P.about, prefill: P.who, theme: { color: '#07579D' },
          handler: function (resp) {
            post('payment_verify', resp).then(function (v) {
              if (!v || v.ok === false || v.error) return fail((v && v.error) || 'Payment could not be verified. If money was deducted, it will update automatically.');
              done();
            });
          },
          modal: { ondismiss: function () { lock(false); } }
        });
        rz.on('payment.failed', function (e) { fail((e && e.error && e.error.description) || 'Payment failed. Please try again.'); });
        if (window.PLPay) PLPay.open(o, { post: post, color: '#07579D', checkout: function () { rz.open(); }, onClose: function () { lock(false); }, onPaid: done });
        else rz.open();
      });
    }).catch(function (e) { fail(e.message || 'Payment could not be started.'); });
  });
})();
</script>
<script src="/peoplelink/first/payment/pl-pay.js?v=1"></script>
