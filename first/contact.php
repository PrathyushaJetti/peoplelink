<?php
// Contact Us: company details, enquiry form, map and social links. Details come from Admin > Contact Enquiries.
require_once __DIR__ . '/_web.php';
$ctErr = []; $ctTop = ''; $ctOld = [];
$ctSent = !empty($_GET['sent']) ? ($_SESSION['contact_sent'] ?? null) : null;
unset($_SESSION['contact_sent']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ctOld = array_map(fn($v) => is_string($v) ? $v : '', $_POST);
    if (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($ctOld['csrf'] ?? ''))) $ctTop = 'This page was open for too long. Please press Send enquiry again.';
    else {
        $r = web_call('contact_submit', [], true);
        if (empty($r['error'])) {
            $_SESSION['contact_sent'] = ['ref' => $r['reference'] ?? '', 'text' => $r['message']];
            header('Location: contact.php?sent=1#enquiry'); exit;
        }
        $ctErr = $r['errors'] ?? []; $ctTop = $ctErr ? 'Please correct the marked fields.' : $r['error'];
    }
} elseif ($webUser) $ctOld = ['name' => $webUser['name'] ?? '', 'phone' => $webUser['phone'] ?? '', 'email' => $webUser['email'] ?? ''];
$ct = pl_contact_info();
$ctField = function (string $k, string $label, string $attrs, bool $area = false) use ($ctErr, $ctOld) {
    $bad = isset($ctErr[$k]); $id = 'ct-' . $k; $v = h($ctOld[$k] ?? '');
    $a = 'id="' . $id . '" name="' . $k . '" ' . $attrs . ' required' . ($bad ? ' aria-invalid="true"' : '') . ' aria-describedby="' . $id . '-e"';
    return '<div class="ct-f' . ($bad ? ' bad' : '') . ($k === 'subject' ? ' wide' : '') . ($area ? ' wide area' : '') . '"><label for="' . $id . '">' . $label . '</label>'
        . ($area ? "<textarea $a>$v</textarea>" : "<input $a value=\"$v\">") . '<p class="ct-e" id="' . $id . '-e">' . h($ctErr[$k] ?? '') . '</p></div>';
};
$pageTitle = 'Contact Us | PeopleLink Communities';
include 'header.php'; ?>
<main class="ct">
  <div class="ct-wrap">
    <header class="ct-head">
      <h1>Contact us</h1>
      <p>Ask about your account, a listing, a payment or your community. Send a message and our team will reply by email or phone.</p>
    </header>

    <div class="ct-grid">
      <section class="ct-card" id="enquiry" aria-labelledby="ct-form-title">
        <?php if ($ctSent): ?>
        <div class="ct-done" role="status">
          <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
          <h2>Enquiry sent</h2>
          <p><?= h($ctSent['text']) ?></p>
          <?php if ($ctSent['ref']): ?><p>Your reference number is <strong><?= h($ctSent['ref']) ?></strong>.</p><?php endif; ?>
          <a class="ct-btn ghost" href="contact.php">Send another enquiry</a>
        </div>
        <?php else: ?>
        <h2 id="ct-form-title">Send an enquiry</h2>
        <p class="ct-top" role="alert"<?= $ctTop ? '' : ' hidden' ?>><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> <span><?= h($ctTop) ?></span></p>
        <form method="post" action="contact.php#enquiry" id="ctForm" class="ct-form" novalidate>
          <?= web_csrf_field() ?>
          <?= $ctField('name', 'Name', 'type="text" maxlength="100" autocomplete="name"') ?>
          <?= $ctField('phone', 'Mobile number', 'type="tel" maxlength="20" inputmode="tel" autocomplete="tel" placeholder="10-digit number"') ?>
          <?= $ctField('email', 'Email', 'type="email" maxlength="160" autocomplete="email"') ?>
          <?= $ctField('subject', 'Subject', 'type="text" maxlength="150"') ?>
          <?= $ctField('message', 'Message', 'rows="6" maxlength="3000"', true) ?>
          <div class="ct-hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
          <div class="ct-f wide"><button type="submit" class="ct-btn" id="ctSend"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> <span>Send enquiry</span></button></div>
        </form>
        <?php endif; ?>
      </section>

      <div class="ct-side">
      <aside class="ct-info" aria-label="Contact details">
        <h2><?= h($ct['company']) ?></h2>
        <ul>
          <li><i class="fa-solid fa-location-dot" aria-hidden="true"></i><div><span>Address</span><strong><?= $ct['address'] !== '' ? nl2br(h($ct['address'])) : 'India' ?></strong></div></li>
          <?php if ($ct['phone'] !== ''): ?><li><i class="fa-solid fa-phone" aria-hidden="true"></i><div><span>Mobile</span><a href="<?= h($ct['phone_link']) ?>"><?= h($ct['phone']) ?></a></div></li><?php endif; ?>
          <li><i class="fa-solid fa-envelope" aria-hidden="true"></i><div><span>Email</span><a href="mailto:<?= h($ct['email']) ?>"><?= h($ct['email']) ?></a></div></li>
          <?php if ($ct['hours'] !== ''): ?><li><i class="fa-regular fa-clock" aria-hidden="true"></i><div><span>Working hours</span><strong><?= nl2br(h($ct['hours'])) ?></strong></div></li><?php endif; ?>
        </ul>
        <?php if ($ct['social']): ?>
        <div class="ct-social"><span>Follow us</span><div><?php foreach ($ct['social'] as $s): ?><a href="<?= h($s['url']) ?>" target="_blank" rel="noopener" aria-label="<?= h($s['label']) ?>" title="<?= h($s['label']) ?>"><i class="fa-brands <?= h($s['icon']) ?>" aria-hidden="true"></i></a><?php endforeach; ?></div></div>
        <?php endif; ?>
        <div class="ct-more">
          <span>Already a member?</span>
          <a href="/peoplelink/module-4/Frontend/pages/support.php"><i class="fa-solid fa-headset" aria-hidden="true"></i> Matrimony help desk</a>
          <a href="/peoplelink/first/profile/my-complaints.php"><i class="fa-solid fa-flag" aria-hidden="true"></i> Complaints and reports</a>
        </div>
      </aside>
      <section class="ct-map" aria-label="Map">
      <iframe src="<?= h($ct['map_embed']) ?>" title="Map showing <?= h($ct['company']) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
      <div class="ct-map-bar"><p><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= h($ct['address'] !== '' ? preg_replace('/\s*\n\s*/', ', ', $ct['address']) : 'India') ?></p>
        <a href="<?= h($ct['map_link']) ?>" target="_blank" rel="noopener">Open in Google Maps</a></div>
      </section>
      </div>
    </div>
  </div>
</main>
<style>
.ct { background: #f4f8fc; padding: 40px 0 64px; font-family: Inter, sans-serif; color: #092B4C; }
.ct * { box-sizing: border-box; }
.ct-wrap { max-width: 1240px; margin: 0 auto; padding: 0 20px; }
.ct-head { margin: 0 0 26px; max-width: 68ch; }
.ct h1 { margin: 0 0 8px; font: 800 38px/1.15 Manrope, sans-serif; color: #092B4C; }
.ct-head p { margin: 0; font-size: 16.5px; line-height: 1.6; color: #425d70; }
.ct h2 { margin: 0; font: 800 22px/1.3 Manrope, sans-serif; }
.ct-grid { display: grid; grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr); gap: 22px; align-items: stretch; }
.ct-card { background: #fff; border: 1px solid #dfe9f2; border-radius: 18px; padding: 30px; scroll-margin-top: 110px; display: flex; flex-direction: column; }
.ct-form { flex: 1; display: grid; grid-template-columns: 1fr 1fr; grid-template-rows: auto auto auto 1fr auto; gap: 4px 18px; margin-top: 18px; }
.ct-f.area { display: flex; flex-direction: column; }
.ct-f.area textarea { flex: 1; }
.ct-form .ct-f:nth-of-type(3) { grid-column: 1 / -1; }
.ct-f.wide { grid-column: 1 / -1; }
.ct-f label { display: block; margin: 0 0 6px; font-size: 14px; font-weight: 700; color: #23405a; }
.ct-f input, .ct-f textarea { width: 100%; padding: 12px 14px; border: 1px solid #bdd0e0; border-radius: 10px; background: #fff; font: 500 15.5px/1.5 Inter, sans-serif; color: #092B4C; }
.ct-f textarea { resize: vertical; min-height: 140px; display: block; }
.ct-f input::placeholder { color: #7489a0; }
.ct-f input:focus, .ct-f textarea:focus { outline: 3px solid rgba(22,137,207,.3); border-color: #1689CF; }
.ct-f.bad input, .ct-f.bad textarea { border-color: #c92a2a; background: #fff8f8; }
.ct-e { min-height: 20px; margin: 3px 0 4px; font-size: 13px; line-height: 1.4; color: #b42318; }
.ct-top { display: flex; gap: 10px; align-items: baseline; margin: 16px 0 0; padding: 12px 14px; border-radius: 10px; background: #fdeeee; color: #9b1c1c; font-size: 14.5px; font-weight: 600; }
.ct-top[hidden] { display: none; }
.ct-hp { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }
.ct-btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; min-height: 48px; padding: 12px 26px; border: 0; border-radius: 10px; background: #07579D; color: #fff; font: 700 15.5px Inter, sans-serif; text-decoration: none; cursor: pointer; transition: background .2s; }
.ct-btn:hover { background: #092B4C; color: #fff; }
.ct-btn:focus-visible, .ct a:focus-visible { outline: 3px solid #1689CF; outline-offset: 2px; }
.ct-btn[disabled] { opacity: .65; cursor: default; }
.ct-btn.ghost { background: #e8f3fb; color: #07579D; }
.ct-btn.ghost:hover { background: #d6e9f7; }
.ct-side { display: flex; flex-direction: column; gap: 22px; min-width: 0; }
.ct-info { display: flex; flex-direction: column; gap: 22px; padding: 30px; border-radius: 18px; background: #092B4C; color: #fff; }
.ct-info h2 { color: #fff; }
.ct-info ul { list-style: none; margin: 0; padding: 0; display: grid; gap: 18px; }
.ct-info li { display: flex; gap: 14px; align-items: flex-start; }
.ct-info li > i { flex: none; width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; border-radius: 12px; background: rgba(255,255,255,.12); font-size: 16px; }
.ct-info li div { min-width: 0; }
.ct-info span { display: block; font-size: 13px; color: #b9d3e8; margin-bottom: 2px; }
.ct-info strong, .ct-info li a { font-size: 15.5px; line-height: 1.5; font-weight: 600; color: #fff; text-decoration: none; overflow-wrap: anywhere; }
.ct-info li a:hover { text-decoration: underline; }
.ct-social > div { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 8px; }
.ct-social a { width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; border-radius: 12px; background: #fff; color: #07579D; font-size: 17px; text-decoration: none; }
.ct-social a:hover { background: #1689CF; color: #fff; }
.ct-more { padding-top: 18px; border-top: 1px solid rgba(255,255,255,.18); display: grid; gap: 4px; }
.ct-more a { display: flex; align-items: center; gap: 10px; min-height: 40px; color: #fff; font-size: 15px; font-weight: 600; text-decoration: none; }
.ct-more a:hover { text-decoration: underline; }
.ct-more a i { width: 18px; color: #8cc6ee; }
.ct-map { flex: 1; display: flex; flex-direction: column; background: #fff; border: 1px solid #dfe9f2; border-radius: 18px; overflow: hidden; }
.ct-map iframe { flex: 1; display: block; width: 100%; min-height: 240px; border: 0; background: #e8f0f7; }
.ct-map-bar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px 20px; padding: 14px 20px; }
.ct-map-bar p { margin: 0; font-size: 15px; font-weight: 600; }
.ct-map-bar p i { color: #1689CF; margin-right: 6px; }
.ct-map-bar a { color: #07579D; font-size: 15px; font-weight: 700; }
.ct-done { margin: auto; text-align: center; padding: 34px 10px; }
.ct-done > i { font-size: 54px; color: #1a8a5b; margin-bottom: 16px; }
.ct-done p { margin: 10px auto 0; max-width: 46ch; font-size: 16px; line-height: 1.6; color: #425d70; }
.ct-done .ct-btn { margin-top: 24px; }
@media (max-width: 900px) { .ct-grid { grid-template-columns: 1fr; } .ct-map iframe { min-height: 320px; } }
@media (max-width: 600px) {
    .ct { padding: 26px 0 44px; } .ct h1 { font-size: 30px; } .ct-wrap { padding: 0 16px; }
    .ct-card, .ct-info { padding: 22px 18px; border-radius: 16px; } .ct-form { grid-template-columns: 1fr; grid-template-rows: none; } .ct-btn { width: 100%; } .ct-map iframe { min-height: 300px; }
}
</style>
<script>
(function () {
    var f = document.getElementById('ctForm'); if (!f) return;
    var top = f.parentNode.querySelector('.ct-top');
    var rules = {
        name: function (v) { return v.length < 2 ? 'Enter your name.' : (/[0-9<>@#$%*=_]/.test(v) ? 'Use letters only in the name.' : ''); },
        phone: function (v) { v = v.replace(/[\s().-]/g, ''); return !v ? 'Enter your mobile number.' : (/^(\+91|0)?[6-9]\d{9}$/.test(v) || /^\+(?!91)[1-9]\d{7,14}$/.test(v) ? '' : 'Enter a 10-digit mobile number, or start with + and the country code.'); },
        email: function (v) { return !v ? 'Enter your email address.' : (/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) ? '' : 'Enter a valid email address, like name@example.com.'); },
        subject: function (v) { return v.length < 3 ? 'Enter a subject.' : ''; },
        message: function (v) { return v.length < 10 ? 'Write your message (at least 10 characters).' : ''; }
    };
    function check(k) {
        var i = f.elements[k], m = rules[k](i.value.trim()), box = i.closest('.ct-f');
        box.classList.toggle('bad', !!m); box.querySelector('.ct-e').textContent = m;
        if (m) i.setAttribute('aria-invalid', 'true'); else i.removeAttribute('aria-invalid');
        return !m;
    }
    Object.keys(rules).forEach(function (k) {
        f.elements[k].addEventListener('blur', function () { if (this.value.trim() !== '' || this.closest('.ct-f').classList.contains('bad')) check(k); });
        f.elements[k].addEventListener('input', function () { if (this.closest('.ct-f').classList.contains('bad')) check(k); });
    });
    f.addEventListener('submit', function (e) {
        var bad = Object.keys(rules).filter(function (k) { return !check(k); });
        if (bad.length) { e.preventDefault(); top.hidden = false; top.querySelector('span').textContent = 'Please correct the marked fields.'; f.elements[bad[0]].focus(); return; }
        var b = document.getElementById('ctSend'); b.disabled = true; b.querySelector('span').textContent = 'Sending…';
    });
    window.addEventListener('pageshow', function () { var b = document.getElementById('ctSend'); b.disabled = false; b.querySelector('span').textContent = 'Send enquiry'; });
})();
</script>
<?php include 'footer.php'; ?>
