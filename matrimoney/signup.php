<?php
require_once __DIR__ . '/includes/bridge.php';
require_once __DIR__ . '/includes/password_reset.php';
pl_ensure_schema(); // surname / district columns and optional email
$error = ''; $next = safe_next($_POST['next'] ?? $_GET['next'] ?? null);
// Dropdown lists: sub-community and surname per community, state and district (Admin -> Master Data). "Other" lets a member type a new one.
$suComms = rows('SELECT id, name, slug FROM communities WHERE is_active=1 ORDER BY sort_order, name');
$suSubs = [];
foreach ([['members', 'sub_community'], ['matrimony_profiles', 'sub_community']] as [$tbl, $key]) {
    try {
        foreach (rows("SELECT community_id c, TRIM(JSON_UNQUOTE(JSON_EXTRACT(details, '$.$key'))) v FROM $tbl WHERE JSON_VALID(details) AND JSON_EXTRACT(details, '$.$key') IS NOT NULL") as $r)
            if ($r['v'] !== '' && $r['v'] !== 'null') $suSubs[(int)$r['c']][strtolower($r['v'])] = $r['v'];
    } catch (Throwable $e) { /* table missing on an older install: no suggestions */ }
}
$suShow = pl_setting('master_values_need_approval') ? "('approved')" : "('approved','new')";
$suSurnames = [];
foreach (rows("SELECT field_key f, parent_id c, value v FROM master_values WHERE field_key IN ('sub_community','surname') AND status IN $suShow ORDER BY value") as $r) {
    if ($r['f'] === 'surname') $suSurnames[(int)$r['c']][strtolower($r['v'])] = $r['v'];
    else $suSubs[(int)$r['c']][strtolower($r['v'])] = $r['v'];
}
$suSort = function (array $a) { $a = array_values($a); natcasesort($a); return array_values($a); };
$suSubs = array_map($suSort, $suSubs);
$suSurnames = array_map($suSort, $suSurnames);
$suStates = pl_master_values('state', '', 0, '', 200); natcasesort($suStates); $suStates = array_values($suStates);
$suDistricts = [];
foreach (rows("SELECT d.value d, s.value s FROM master_values d JOIN master_values s ON s.id=d.parent_id AND s.field_key='state' WHERE d.field_key='district' AND d.status IN $suShow ORDER BY d.value") as $r) $suDistricts[$r['s']][] = $r['d'];
// a dropdown value, or the text typed under "Other"
$suVal = fn(string $k) => ($_POST[$k] ?? '') === '__other' ? trim(preg_replace('/\s+/', ' ', (string)($_POST[$k . '_other'] ?? ''))) : trim((string)($_POST[$k] ?? ''));
$suPick = (int)($_POST['community_id'] ?? 0) ?: (int)(current_community()['id'] ?? 0);
// "Join the [Community] Family" - the community picked on the Join the Community page (?c=slug) is selected automatically
$suJoinSlug = trim((string)($_POST['c'] ?? $_GET['c'] ?? ''));
$suJoin = $suJoinSlug !== '' ? (rows('SELECT id, name, slug, about, icon, icon_image FROM communities WHERE is_active=1 AND slug=? LIMIT 1', [$suJoinSlug])[0] ?? null) : null;
if ($suJoin) { $suPick = (int)$suJoin['id']; if ($_SERVER['REQUEST_METHOD'] === 'POST') $_POST['community_id'] = $suJoin['id']; }
$suIntro = $suJoin ? trim(preg_replace('/\s+/', ' ', (string)$suJoin['about'])) : '';
if ($suIntro !== '' && mb_strlen($suIntro) > 170) $suIntro = rtrim(mb_substr($suIntro, 0, 170)) . '…';
if ($suJoin && $suIntro === '') $suIntro = 'Connect with families, members, opportunities and services of the ' . $suJoin['name'] . ' community on PeopleLink.';
$suChange = FRONTEND_URL . 'community-page.php?join=1';
$suOtp = pl_signup_otp_required(); // The mobile number is verified with an SMS OTP before the account is made
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim(preg_replace('/\s+/', ' ', (string)($_POST['name'] ?? ''))); $email = strtolower(trim($_POST['email'] ?? ''));
    $suSub = $suVal('sub_community'); $suSur = $suVal('surname'); $suState = $suVal('state'); $suDist = $suVal('district');
    $suComm = array_values(array_filter($suComms, fn($c) => (int)$c['id'] === (int)($_POST['community_id'] ?? 0)))[0] ?? null;
    $phone = preg_replace('/\D/', '', (string)($_POST['phone'] ?? '')); $pw = $_POST['password'] ?? '';
    if (strlen($phone) === 12 && str_starts_with($phone, '91')) $phone = substr($phone, 2);
    $suWord = '/^[\p{L}][\p{L} .\'-]{1,59}$/u';
    if (!$suComm) $error = 'Please select your community.';
    elseif ($suSub === '' || mb_strlen($suSub) > 120) $error = 'Please select your sub-community.';
    elseif (!preg_match($suWord, $name)) $error = 'Please enter your name (letters only).';
    elseif (!preg_match($suWord, $suSur)) $error = 'Please select your surname.';
    elseif (!preg_match('/^[6-9]\d{9}$/', $phone)) $error = 'Please enter a valid 10-digit mobile number.';
    elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Please enter a valid email address, or leave it empty.';
    elseif (!in_array($suState, $suStates, true)) $error = 'Please select your state.';
    elseif ($suDist === '' || mb_strlen($suDist) > 80 || (!empty($suDistricts[$suState]) && ($_POST['district'] ?? '') !== '__other' && !in_array($suDist, $suDistricts[$suState], true))) $error = 'Please select your district.';
    elseif ($p = pl_password_problem($pw, (string)($_POST['confirm'] ?? ''))) $error = $p;
    else {
        if ($email !== '' && scalar('SELECT id FROM users WHERE email = ?', [$email])) $error = 'This email is already registered. Please login, or use Forgot password.';
        elseif (scalar("SELECT id FROM users WHERE phone<>'' AND RIGHT(REGEXP_REPLACE(phone, '[^0-9]', ''), 10)=? LIMIT 1", [$phone])) $error = 'This mobile number is already registered. Please login, or use Forgot password.';
        elseif ($suOtp && !empty($otpErr = pl_phone_otp_verify($phone, (string)($_POST['otp'] ?? ''), 'signup')['error'] ?? null)) $error = $otpErr;
        else {
            // the account belongs to the chosen community; the sub-community is kept with the account until the member profile is saved
            $isMember = SIGNUP_ROLE === 'member';
            db()->prepare('INSERT INTO users (name,surname,email,phone,state,district,password_hash,role,community_id,prefs) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([$name . ' ' . $suSur, $suSur, $email !== '' ? $email : null, $phone, $suState, $suDist, password_hash($pw, PASSWORD_DEFAULT), SIGNUP_ROLE, $isMember ? (int)$suComm['id'] : null, json_encode($suSub !== '' ? ['sub_community' => $suSub] : [], JSON_UNESCAPED_UNICODE)]);
            $newId = (int)db()->lastInsertId();
            if ($isMember) pl_reg_fee_mark_new($newId); // registration completes after the one-time fee
            admin_notify('user', 'New user registration', $name . ' (' . ($email ?: $phone) . ') joined the ' . $suComm['name'] . ' community.', 'admin/users.php?view=' . $newId, (int)$suComm['id'], 'users', $newId);
            pl_master_learn(['sub_community' => $suSub, 'surname' => $suSur, 'state' => $suState, 'district' => $suDist], (int)$suComm['id'], $newId); // reused by the next member
            pl_session_login(['id' => $newId, 'role' => SIGNUP_ROLE]);
            if ($isMember) $_SESSION['community_slug'] = $suComm['slug'];
            $go = $next ?: ($isMember ? FRONTEND_URL . 'community-home.php?c=' . urlencode($suComm['slug']) : 'select-community.php');
            header('Location: ' . ($isMember && pl_reg_fee_on() ? PL_REG_FEE_PAGE . '?next=' . urlencode($go) : $go)); exit;
        }
    }
}
$pageTitle = $suJoin ? 'Join the ' . $suJoin['name'] . ' Family' : 'Sign up'; include __DIR__ . '/includes/auth_top.php'; ?>
<?php if ($suJoin): ?>
<h2>Join the <span class="su-hl"><?= e($suJoin['name']) ?></span> Family</h2><div class="sub">Create your account to join your community on PeopleLink.</div>
<div class="su-comm">
  <?= pl_comm_icon_css() ?><?= pl_comm_icon($suJoin) ?>
  <div class="su-comm-txt"><small>Your community</small><b><?= e($suJoin['name']) ?></b><p><?= e($suIntro) ?></p></div>
  <a class="su-comm-change" href="<?= e($suChange) ?>"><i class="fa-solid fa-arrow-left"></i> Change community</a>
</div>
<?php else: ?>
<h2>Create your account</h2><div class="sub">Join PeopleLink in a minute. <a href="<?= e($suChange) ?>">Browse communities</a></div>
<?php endif; ?>
<?php if (SIGNUP_ROLE === 'member'): ?>
<div class="su-fee">
  <div class="su-fee-top"><span class="su-fee-amt">₹<?= number_format(pl_reg_fee_amount()) ?></span><div><b>One-time registration fee</b><small>Paid once after sign-up · no renewal · no hidden charges</small></div></div>
  <div class="su-fee-free"><span class="su-free-tag"><i class="fa-solid fa-circle-check"></i> FREE – No Additional Charges</span>
    <ul><?php foreach (PL_FREE_SERVICES as [$fsName, $fsIcon]): ?><li><i class="fa-solid <?= $fsIcon ?>"></i> <?= e($fsName) ?></li><?php endforeach; ?></ul></div>
</div>
<?php endif; ?>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form method="post" id="signupForm"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="next" value="<?= e($next) ?>"><?php if ($suJoin): ?><input type="hidden" name="c" value="<?= e($suJoin['slug']) ?>"><?php endif; ?>
  <div class="su-grid"><!-- two fields per row on large screens, one per row on tablets and phones -->
  <?php $suOld = fn($k) => e($_POST[$k] ?? ''); $suOther = fn($k) => ($_POST[$k] ?? '') === '__other'; ?>
  <?php if ($suJoin): /* community already chosen on the Join page */ ?>
  <input type="hidden" name="community_id" id="suComm" value="<?= (int)$suJoin['id'] ?>">
  <?php else: ?>
  <div class="su-f"><label for="suComm">Community <b class="su-req">*</b></label><select name="community_id" id="suComm" required>
    <option value="">Select your community</option>
    <?php foreach ($suComms as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$c['id'] === $suPick ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select></div>
  <?php endif; ?>
  <div class="su-f<?= $suJoin ? ' su-wide' : '' ?>"><label for="suSub">Sub-community <b class="su-req">*</b></label><select name="sub_community" id="suSub" required data-old="<?= $suOld('sub_community') ?>"><option value="">Select your sub-community</option></select>
    <input name="sub_community_other" id="suSubOther" class="su-other" maxlength="120" placeholder="Type your sub-community" value="<?= $suOld('sub_community_other') ?>"<?= $suOther('sub_community') ? '' : ' hidden' ?>></div>
  <div class="su-f"><label for="suName">Name <b class="su-req">*</b></label><input name="name" id="suName" required maxlength="60" autocomplete="given-name" placeholder="Your first name" value="<?= $suOld('name') ?>"></div>
  <div class="su-f"><label for="suSur">Surname <b class="su-req">*</b></label><select name="surname" id="suSur" required data-old="<?= $suOld('surname') ?>"><option value="">Select your surname</option></select>
    <input name="surname_other" id="suSurOther" class="su-other" maxlength="60" autocomplete="family-name" placeholder="Type your surname" value="<?= $suOld('surname_other') ?>"<?= $suOther('surname') ? '' : ' hidden' ?>></div>
  <div class="su-f"><label for="suPhone">Phone number <b class="su-req">*</b></label><?php if ($suOtp): ?><div class="su-otp-row"><?php endif; ?><input type="tel" name="phone" id="suPhone" required inputmode="numeric" maxlength="10" pattern="[6-9][0-9]{9}" placeholder="10-digit mobile number" title="10-digit mobile number" autocomplete="tel" value="<?= $suOld('phone') ?>"><?php if ($suOtp): ?><button type="button" class="su-otp-btn" id="suOtpSend">Send OTP</button></div><?php endif; ?></div>
  <div class="su-f"><label for="suEmail">Email <span class="auth-opt">(optional)</span></label><input type="email" name="email" id="suEmail" autocomplete="email" placeholder="name@example.com" value="<?= $suOld('email') ?>"></div>
  <?php if ($suOtp): ?><div class="su-f su-wide su-otp" id="suOtpBox"<?= !empty($_POST['otp']) || pl_phone_verified((string)($_POST['phone'] ?? '')) ? '' : ' hidden' ?>><label for="suOtp">Enter the OTP sent to your mobile</label><input name="otp" id="suOtp" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" autocomplete="one-time-code" placeholder="6-digit OTP" value="<?= $suOld('otp') ?>"><small class="auth-hint" id="suOtpMsg">The OTP is valid for 10 minutes.</small></div><?php endif; ?>
  <div class="su-f"><label for="suState">State <b class="su-req">*</b></label><select name="state" id="suState" required>
    <option value="">Select your state</option>
    <?php foreach ($suStates as $s): ?><option<?= ($_POST['state'] ?? '') === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
  </select></div>
  <div class="su-f"><label for="suDist">District <b class="su-req">*</b></label><select name="district" id="suDist" required data-old="<?= $suOld('district') ?>"><option value="">Select your state first</option></select>
    <input name="district_other" id="suDistOther" class="su-other" maxlength="80" placeholder="Type your district" value="<?= $suOld('district_other') ?>"<?= $suOther('district') ? '' : ' hidden' ?>></div>
  <div class="su-f"><label for="suPw">Password <b class="su-req">*</b></label><input type="password" name="password" id="suPw" required minlength="8" autocomplete="new-password">
  <small class="auth-hint">At least 8 characters, with letters and numbers.</small></div>
  <div class="su-f"><label for="suPw2">Confirm password <b class="su-req">*</b></label><input type="password" name="confirm" id="suPw2" required autocomplete="new-password">
  <small class="auth-hint" id="pwMatch" hidden></small></div>
  </div>
  <button class="btn btn-primary btn-block">Sign up</button>
</form>
<div class="alt">Already have an account? <a href="login.php<?= $next ? '?next=' . urlencode($next) : '' ?>">Login</a></div>
<style>
/* Join the [Community] Family */
.su-hl{color:var(--blue)}
.su-comm{display:grid;grid-template-columns:auto 1fr auto;gap:14px;align-items:center;border:1px solid #d7e6f3;background:linear-gradient(120deg,#f2f8fd,#f4fbf2);border-radius:16px;padding:14px 16px;margin:0 0 18px}
.su-comm .pl-ci{width:58px;height:58px;font-size:25px;border-radius:16px}
.su-comm-txt small{display:block;font-size:.72rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--muted)}
.su-comm-txt b{display:block;font:800 1.15rem Manrope,Inter,sans-serif;color:var(--navy);margin:2px 0 4px}
.su-comm-txt p{margin:0;font-size:.86rem;line-height:1.5;color:var(--muted)}
.su-comm-change{align-self:start;white-space:nowrap;font-size:.85rem;font-weight:700;color:var(--blue);text-decoration:none;border:1px solid #c9ddef;background:#fff;border-radius:10px;padding:7px 11px}
.su-comm-change:hover{background:#eef5fc}
@media(max-width:560px){.su-comm{grid-template-columns:auto 1fr}.su-comm-change{grid-column:1/-1;justify-self:start}}
</style>
<style>.su-fee{border:1px solid #d7e6f3;border-radius:14px;overflow:hidden;margin:0 0 18px}.su-fee-top{display:flex;align-items:center;gap:12px;padding:10px 14px;background:linear-gradient(120deg,#07579D,#1689CF);color:#fff}.su-fee-amt{font:800 1.6rem Manrope,Inter,sans-serif;line-height:1}.su-fee-top b{display:block;font-size:.92rem}.su-fee-top small{display:block;font-size:.76rem;opacity:.9}.su-fee-free{padding:10px 14px;background:#f2fbf6}.su-free-tag{display:inline-flex;align-items:center;gap:6px;background:#1fa37a;color:#fff;border-radius:20px;padding:3px 10px;font-size:.74rem;font-weight:700}.su-fee-free ul{list-style:none;margin:8px 0 0;padding:0;display:flex;flex-wrap:wrap;gap:6px}.su-fee-free li{font-size:.78rem;color:#13563f;background:#fff;border:1px solid #cdeedd;border-radius:20px;padding:3px 9px}.su-fee-free li i{color:#1fa37a;margin-right:3px}@media (min-width:1180px){.auth-card:has(#signupForm){max-width:600px}.su-grid{display:grid;grid-template-columns:1fr 1fr;column-gap:16px;align-items:start}.su-wide{grid-column:1/-1}}.su-f select,.su-f input{width:100%}.auth-opt{font-weight:400;color:#64748b;font-size:.85em}select#suComm{width:100%}.auth-hint{display:block;margin:6px 0 12px;color:#64748b;font-size:.82rem}.auth-hint.bad{color:#c0264f}.auth-hint.ok{color:#15803d}.su-otp-row{display:flex;gap:8px}.su-otp-row input{flex:1;min-width:0}.su-otp-btn{flex:none;border:1px solid var(--blue,#07579D);background:#fff;color:var(--blue,#07579D);font-weight:700;border-radius:10px;padding:0 14px;cursor:pointer;white-space:nowrap}.su-otp-btn:disabled{opacity:.6;cursor:default}.su-otp input{letter-spacing:.3em;font-weight:700}.su-req{color:#c0264f;font-weight:700}.su-other{margin-top:8px}.su-other[hidden]{display:none}.su-f select:disabled{background:#f1f5f9;color:#64748b;cursor:not-allowed}</style>
<script>
(function () {
  var f = document.getElementById('signupForm'); if (!f) return;
  var pw = f.password, cf = f.confirm, msg = document.getElementById('pwMatch');
  function check() {
    if (!cf.value) { msg.hidden = true; cf.setCustomValidity(''); return; }
    var same = pw.value === cf.value;
    msg.hidden = false; msg.className = 'auth-hint ' + (same ? 'ok' : 'bad');
    msg.textContent = same ? 'Passwords match.' : 'Passwords do not match.';
    cf.setCustomValidity(same ? '' : 'Passwords do not match.');
  }
  pw.addEventListener('input', check); cf.addEventListener('input', check);
  f.phone.addEventListener('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 10); });
  var lists = { sub: <?= json_encode($suSubs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>, sur: <?= json_encode($suSurnames, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>, dist: <?= json_encode($suDistricts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?> };
  // fill a dropdown, keep the earlier choice, and add "Other" so a missing value can be typed
  function fill(sel, other, items, empty, first) {
    var keep = sel.value || sel.getAttribute('data-old') || ''; sel.removeAttribute('data-old');
    sel.innerHTML = '';
    var add = function (v, t) { var o = document.createElement('option'); o.value = v; o.textContent = t; sel.appendChild(o); };
    add('', first ? empty : 'Select ' + empty);
    if (first) { sel.disabled = true; other.hidden = true; return; }
    sel.disabled = false;
    items.forEach(function (v) { add(v, v); });
    add('__other', items.length ? 'Other (type it)' : 'Type it below');
    if (keep && Array.prototype.some.call(sel.options, function (o) { return o.value === keep; })) sel.value = keep;
    else if (!items.length) sel.value = '__other';
    toggle(sel, other);
  }
  function toggle(sel, other) { other.hidden = sel.value !== '__other'; other.required = !other.hidden; if (!other.hidden && document.activeElement === sel) other.focus(); }
  var comm = f.community_id, sub = f.sub_community, subO = f.sub_community_other, sur = f.surname, surO = f.surname_other, st = f.state, dist = f.district, distO = f.district_other;
  function byComm() {
    var c = comm.value;
    fill(sub, subO, lists.sub[c] || [], c ? 'your sub-community' : 'Select your community first', !c);
    fill(sur, surO, lists.sur[c] || [], c ? 'your surname' : 'Select your community first', !c);
  }
  function byState() { fill(dist, distO, lists.dist[st.value] || [], st.value ? 'your district' : 'Select your state first', !st.value); }
  if (comm.tagName === 'SELECT') comm.addEventListener('change', byComm);
  st.addEventListener('change', byState);
  [[sub, subO], [sur, surO], [dist, distO]].forEach(function (p) { p[0].addEventListener('change', function () { toggle(p[0], p[1]); }); });
  byComm(); byState();
  // Send OTP / Resend OTP (30 s wait), 10-minute validity
  var send = document.getElementById('suOtpSend'); if (!send) return;
  var box = document.getElementById('suOtpBox'), om = document.getElementById('suOtpMsg'), timer = null;
  var api = <?= json_encode(DASHBOARD_URL . 'api.php') ?>, csrf = <?= json_encode(csrf_token()) ?>;
  function note(t, cls) { om.textContent = t; om.className = 'auth-hint' + (cls ? ' ' + cls : ''); }
  function wait(s) { clearInterval(timer); send.disabled = true; (function tick() { send.textContent = 'Resend in ' + s + 's'; if (s-- <= 0) { clearInterval(timer); send.disabled = false; send.textContent = 'Resend OTP'; } })(); timer = setInterval(function () { if (s <= 0) { clearInterval(timer); send.disabled = false; send.textContent = 'Resend OTP'; return; } send.textContent = 'Resend in ' + (s--) + 's'; }, 1000); }
  send.addEventListener('click', function () {
    if (!/^[6-9][0-9]{9}$/.test(f.phone.value)) { f.phone.reportValidity(); return; }
    send.disabled = true; send.textContent = 'Sending…';
    var fd = new FormData(); fd.set('action', 'phone_otp_send'); fd.set('csrf', csrf); fd.set('phone', f.phone.value);
    fetch(api, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).catch(function () { return { ok: false, error: 'Network error. Please try again.' }; }).then(function (r) {
      box.hidden = false;
      if (!r || r.ok === false || r.error) { note((r && r.error) || 'The OTP could not be sent.', 'bad'); if (r && r.wait) wait(r.wait); else { send.disabled = false; send.textContent = 'Send OTP'; } return; }
      note('OTP sent to ' + r.to + '. It is valid for 10 minutes.' + (r.dev_code ? ' (Test code on this computer: ' + r.dev_code + ')' : ''), 'ok');
      f.otp.focus(); wait(r.wait || 30);
    });
  });
  f.phone.addEventListener('change', function () { f.otp.value = ''; });
  f.otp.addEventListener('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 6); });
  f.addEventListener('submit', function (e) { if (!/^[0-9]{6}$/.test(f.otp.value)) { e.preventDefault(); box.hidden = false; note(send.textContent === 'Send OTP' ? 'Tap "Send OTP" to verify your mobile number.' : 'Enter the 6-digit OTP sent to your mobile.', 'bad'); f.otp.focus(); } });
})();
</script>
<?php include __DIR__ . '/includes/auth_bottom.php';
