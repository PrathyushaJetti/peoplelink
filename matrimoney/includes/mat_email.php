<?php
/* Automatic matrimony emails.
   - Every email goes through pl_mat_email(): eligibility (active profile, valid email, same community), the admin's on/off switches,
     the member's own email settings, then a queue row in mat_email_log. The UNIQUE dedupe_key stops duplicates.
   - The queue is sent after the page has been delivered (shutdown), a few emails per request, and by cron-mat-email.php when a cron job is set.
   - mat_email_log is also the delivery log shown in Admin > Matrimony > Email Logs. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

const PL_MAT_EMAIL_TABLE = "CREATE TABLE IF NOT EXISTS mat_email_log (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, community_id INT NULL, profile_id INT NULL,
    event VARCHAR(40) NOT NULL, dedupe_key VARCHAR(190) NOT NULL, to_email VARCHAR(190) NOT NULL, to_name VARCHAR(150) NULL, subject VARCHAR(255) NOT NULL, body MEDIUMTEXT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'queued', attempts TINYINT NOT NULL DEFAULT 0, error VARCHAR(255) NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, sent_at DATETIME NULL,
    UNIQUE KEY uq_dedupe (dedupe_key), KEY idx_status (status, id), KEY idx_comm (community_id, created_at), KEY idx_profile (profile_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
pl_need_table('mat_email_log', PL_MAT_EMAIL_TABLE);
$GLOBALS['PL_SETTINGS']['mat_email_enabled'] = ['Matrimony: send automatic emails (each kind can be switched off in Matrimony > Email Logs)', 1, 'bool'];

/* the kinds of email a member can switch on / off (key => [label, help]) */
const PL_MAT_EMAIL_EVENTS = [
    'profile' => ['My profile: registration & approval', 'When your profile is received and when it is approved'],
    'new_profiles' => ['New profiles in my community', 'When a new bride / groom profile is approved in your community'],
    'matches' => ['New matching profiles', 'When a new profile matches your partner preferences'],
    'interests' => ['New interest received', 'When a member sends you an interest'],
    'interest_replies' => ['Interest accepted or declined', 'When a member answers your interest'],
    'mutual' => ['New mutual match', 'When you and another member are interested in each other'],
    'messages' => ['New messages & contact requests', 'Contact requests and replies from members'],
    'views' => ['Profile viewed', 'Who viewed your profile (at most one email a day)'],
    'offers' => ['Premium membership offers & updates', 'New matrimony packages and offers'],
];

/* ---------- switches ---------- */

/* admin: all matrimony emails on/off, and each kind on/off (settings table) */
function pl_mat_email_admin_on(string $event = ''): bool {
    if (!pl_setting('mat_email_enabled')) return false;
    return $event === '' || !in_array($event, explode(',', (string)(pl_setting('mat_email_off') ?? '')), true);
}

/* member: details.email_prefs = {all: bool, <event>: bool}; everything is on until the member turns it off */
function pl_mat_email_prefs(array $profileRow): array {
    $saved = (array)(pl_details($profileRow)['email_prefs'] ?? []);
    $out = ['all' => !array_key_exists('all', $saved) || !empty($saved['all'])];
    foreach (PL_MAT_EMAIL_EVENTS as $k => $_) $out[$k] = !array_key_exists($k, $saved) || !empty($saved[$k]);
    return $out;
}

function pl_mat_email_save_prefs(int $profileId, array $in): array {
    $row = rows('SELECT id, details FROM matrimony_profiles WHERE id=?', [$profileId])[0] ?? null;
    if (!$row) return [];
    $prefs = ['all' => !empty($in['email_all'])];
    foreach (PL_MAT_EMAIL_EVENTS as $k => $_) $prefs[$k] = !empty($in['email_' . $k]);
    $d = pl_details($row); $d['email_prefs'] = $prefs;
    db()->prepare('UPDATE matrimony_profiles SET details=? WHERE id=?')->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $profileId]);
    return $prefs;
}

/* secret for unsubscribe links and the cron URL (made once, kept in settings; nothing to add to config.php) */
function pl_mat_email_secret(): string {
    static $s = null;
    if ($s !== null) return $s;
    $s = (string)(rows("SELECT v FROM settings WHERE k='mat_email_secret'")[0]['v'] ?? '');
    if (strlen($s) < 32) { $s = bin2hex(random_bytes(24)); pl_setting_set('mat_email_secret', $s); }
    return $s;
}
function pl_mat_email_token(int $profileId, string $event): string { return substr(hash_hmac('sha256', "unsub:$profileId:$event", pl_mat_email_secret()), 0, 32); }
function pl_mat_email_unsub_url(int $profileId, string $event): string {
    return DASHBOARD_URL . 'email-prefs.php?' . http_build_query(['p' => $profileId, 'e' => $event, 't' => pl_mat_email_token($profileId, $event)]);
}
function pl_mat_url(string $page = ''): string {
    return (defined('MAT_URL') ? MAT_URL : preg_replace('#matrimoney/$#', 'module-4/Frontend/pages/', DASHBOARD_URL)) . $page;
}

/* ---------- recipient ---------- */

/* the profile with its email (profile email, else the account email) and community name */
function pl_mat_email_profile(int $profileId): ?array {
    $r = rows("SELECT p.id, p.user_id, p.community_id, p.profile_code, p.full_name, p.gender, p.age, p.education, p.profession, p.city, p.district, p.state, p.country,
            p.marital_status, p.mother_tongue, p.height, p.status, p.is_active, p.details, p.about, p.created_at, p.phone, p.email,
            COALESCE(NULLIF(TRIM(p.email), ''), u.email) mail_to, c.name community_name
        FROM matrimony_profiles p LEFT JOIN users u ON u.id=p.user_id LEFT JOIN communities c ON c.id=p.community_id WHERE p.id=?", [$profileId])[0] ?? null;
    if ($r) $r['mail_to'] = filter_var(trim((string)$r['mail_to']), FILTER_VALIDATE_EMAIL) ?: '';
    return $r;
}

/* ---------- queue ---------- */

/* Queue one email to the owner of $profileId. $mail: subject, title, intro, rows, quote, button, button_url.
   $ownProfile = the email is about the member's own profile (registration / approval), so it may go before approval.
   Returns 'queued' | 'duplicate' | a reason it was not sent. */
function pl_mat_email(int $profileId, string $event, string $dedupe, array $mail, bool $ownProfile = false): string {
    if (!isset(PL_MAT_EMAIL_EVENTS[$event])) return 'unknown event';
    if (!pl_mat_email_admin_on($event)) return 'off (admin)';
    $p = pl_mat_email_profile($profileId);
    if (!$p) return 'no profile';
    if (!$ownProfile && ($p['status'] !== 'approved' || !(int)$p['is_active'])) return 'profile not active';
    if ($p['mail_to'] === '') return 'no email';
    $prefs = pl_mat_email_prefs($p);
    if (!$prefs['all'] || !$prefs[$event]) return 'off (member)';
    $mail += ['community' => $p['community_name'] ?? '', 'name' => $p['full_name']];
    $html = pl_mat_email_html($mail, (int)$p['id'], $event);
    $key = substr('p' . $p['id'] . ':' . $dedupe, 0, 190);
    $sql = 'INSERT IGNORE INTO mat_email_log (user_id, community_id, profile_id, event, dedupe_key, to_email, to_name, subject, body) VALUES (?,?,?,?,?,?,?,?,?)';
    $args = [$p['user_id'] ?: null, $p['community_id'] ?: null, $p['id'], $event, $key, $p['mail_to'], mb_substr($p['full_name'], 0, 150), mb_substr($mail['subject'], 0, 255), $html];
    try { $s = db()->prepare($sql); $s->execute($args); }
    catch (Throwable $e) { db()->exec(PL_MAT_EMAIL_TABLE); $s = db()->prepare($sql); $s->execute($args); } // first email before the schema check ran
    if ($s->rowCount() !== 1) return 'duplicate';
    pl_mat_email_send_later();
    return 'queued';
}

/* send the queue after this request has answered the visitor */
function pl_mat_email_send_later(): void {
    static $on = false;
    if ($on) return;
    $on = true;
    register_shutdown_function(function () {
        ignore_user_abort(true);
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
        elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
        try { pl_mat_email_process(20); } catch (Throwable $e) { error_log('PL mat email: ' . $e->getMessage()); }
    });
}

/* send up to $limit queued emails; each row is claimed first so two requests never send the same email */
function pl_mat_email_process(int $limit = 20): array {
    $done = ['sent' => 0, 'failed' => 0];
    try { $ids = array_column(rows("SELECT id FROM mat_email_log WHERE status='queued' ORDER BY id LIMIT " . max(1, min(200, $limit))), 'id'); }
    catch (Throwable $e) { return $done; }
    foreach ($ids as $id) {
        $claim = db()->prepare("UPDATE mat_email_log SET status='sending', attempts=attempts+1 WHERE id=? AND status='queued'");
        $claim->execute([$id]);
        if ($claim->rowCount() !== 1) continue;
        $m = rows('SELECT * FROM mat_email_log WHERE id=?', [$id])[0];
        $err = pl_mat_email_send($m);
        db()->prepare('UPDATE mat_email_log SET status=?, error=?, sent_at=? WHERE id=?')
            ->execute([$err === '' ? 'sent' : 'failed', $err === '' ? null : mb_substr($err, 0, 255), $err === '' ? date('Y-m-d H:i:s') : null, $id]);
        $done[$err === '' ? 'sent' : 'failed']++;
    }
    return $done;
}

/* one email (HTML with a plain-text part); returns '' when the mail server accepted it, else the error */
function pl_mat_email_send(array $m): string {
    $from = 'no-reply@' . BASE_DOMAIN;
    $b = 'plb' . bin2hex(random_bytes(8));
    $text = trim(html_entity_decode(strip_tags(preg_replace(['#<(style|head)[^>]*>.*?</\1>#is', '#<br\s*/?>|</(p|tr|h1|h2|div)>#i'], ['', "\n"], $m['body'])), ENT_QUOTES, 'UTF-8'));
    $text = preg_replace("/\n[ \t]+/", "\n", preg_replace("/\n{3,}/", "\n\n", $text));
    $unsub = pl_mat_email_unsub_url((int)$m['profile_id'], $m['event']);
    $headers = implode("\r\n", [
        'From: =?UTF-8?B?' . base64_encode('PeopleLink Communities') . "?= <$from>", "Reply-To: $from", 'MIME-Version: 1.0',
        "Content-Type: multipart/alternative; boundary=\"$b\"", "List-Unsubscribe: <$unsub>", 'List-Unsubscribe-Post: List-Unsubscribe=One-Click',
        'X-PL-Event: ' . $m['event'], 'X-Auto-Response-Suppress: All', 'Auto-Submitted: auto-generated']);
    $body = "--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text))
        . "--$b\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($m['body'])) . "--$b--\r\n";
    $to = $m['to_name'] ? '=?UTF-8?B?' . base64_encode($m['to_name']) . '?= <' . $m['to_email'] . '>' : $m['to_email'];
    error_clear_last();
    $ok = @mail($to, '=?UTF-8?B?' . base64_encode($m['subject']) . '?=', $body, $headers, '-f' . $from);
    if ($ok) return '';
    return trim(html_entity_decode(strip_tags((string)(error_get_last()['message'] ?? '')), ENT_QUOTES, 'UTF-8')) ?: 'The mail server did not accept the email.';
}

/* ---------- branded template ---------- */

function pl_mat_email_html(array $m, int $profileId = 0, string $event = ''): string {
    $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $rows = '';
    foreach ((array)($m['rows'] ?? []) as $k => $v) if (trim((string)$v) !== '')
        $rows .= '<tr><td style="padding:7px 12px;color:#5b6b7b;font-size:13px;width:38%;border-bottom:1px solid #edf2f7">' . $h($k) . '</td><td style="padding:7px 12px;color:#0f2742;font-size:14px;font-weight:600;border-bottom:1px solid #edf2f7">' . $h($v) . '</td></tr>';
    $rows = $rows ? '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e3ebf3;border-radius:10px;border-collapse:separate;margin:18px 0;overflow:hidden">' . $rows . '</table>' : '';
    $quote = trim((string)($m['quote'] ?? '')) !== '' ? '<div style="margin:16px 0;padding:12px 16px;background:#f3f8fd;border-left:4px solid #1261a8;border-radius:6px;color:#26415c;font-size:14px;font-style:italic">“' . nl2br($h($m['quote'])) . '”</div>' : '';
    $btn = !empty($m['button_url']) ? '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:22px 0 6px"><tr><td style="border-radius:8px;background:#e8572a"><a href="' . $h($m['button_url']) . '" style="display:inline-block;padding:12px 26px;color:#ffffff;font-weight:700;font-size:15px;text-decoration:none;border-radius:8px">' . $h($m['button'] ?? 'Open PeopleLink') . '</a></td></tr></table>' : '';
    $prefs = $h(pl_mat_url('privacy.php'));
    $unsub = $profileId && $event ? $h(pl_mat_email_unsub_url($profileId, $event)) : '';
    $comm = trim((string)($m['community'] ?? ''));
    $intro = nl2br($h($m['intro'] ?? ''));
    return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $h($m['subject'] ?? '') . '</title></head>
<body style="margin:0;padding:0;background:#eef3f8;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef3f8"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 4px 18px rgba(7,59,112,.08)">
<tr><td style="background:#073b70;background:linear-gradient(135deg,#073b70,#1261a8);padding:22px 28px">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
    <td style="vertical-align:middle"><img src="' . $h(function_exists('pl_logo_url') ? pl_logo_url() : LOGO_URL) . '" alt="PeopleLink Communities" height="46" style="display:block;height:46px;border-radius:8px;background:#ffffff;padding:3px"></td>
    <td align="right" style="vertical-align:middle;color:#cfe3f7;font-size:12px;letter-spacing:.06em;text-transform:uppercase">Matrimony' . ($comm !== '' ? '<br><b style="color:#ffffff;font-size:13px;letter-spacing:0;text-transform:none">' . $h($comm) . '</b>' : '') . '</td>
  </tr></table></td></tr>
<tr><td style="padding:28px 28px 8px">
  <h1 style="margin:0 0 14px;font-size:22px;line-height:1.3;color:#073b70">' . $h($m['title'] ?? $m['subject'] ?? '') . '</h1>
  <p style="margin:0 0 6px;color:#0f2742;font-size:15px">Dear ' . $h($m['name'] ?? 'Member') . ',</p>
  <p style="margin:0;color:#3a4d61;font-size:15px;line-height:1.6">' . $intro . '</p>' . $quote . $rows . $btn . '
</td></tr>
<tr><td style="padding:18px 28px 24px;color:#3a4d61;font-size:14px">With best wishes,<br><b style="color:#073b70">PeopleLink Communities</b></td></tr>
<tr><td style="background:#f5f8fb;border-top:1px solid #e3ebf3;padding:18px 28px;color:#7b8fa1;font-size:12px;line-height:1.6">
  You received this email because you have a matrimony profile' . ($comm !== '' ? ' in the ' . $h($comm) . ' community' : '') . ' on PeopleLink Communities.<br>
  <a href="' . $prefs . '" style="color:#1261a8">Manage email settings</a>' . ($unsub ? ' &nbsp;·&nbsp; <a href="' . $unsub . '" style="color:#1261a8">Unsubscribe from these emails</a>' : '') . '<br>
  PeopleLink Communities is a product of PeopleLink Technologies. Please do not reply to this automatic email.
</td></tr>
</table></td></tr></table></body></html>';
}

/* ---------- the events ---------- */

function pl_mat_email_card_rows(array $p): array {
    $loc = implode(', ', array_filter([$p['city'] ?? '', $p['district'] ?? '', $p['state'] ?? '']));
    return ['Profile ID' => $p['profile_code'] ?? '', 'Age' => !empty($p['age']) ? $p['age'] . ' years' : '', 'Education' => $p['education'] ?? '',
        'Profession' => $p['profession'] ?? '', 'Location' => $loc, 'Marital status' => $p['marital_status'] ?? ''];
}

/* 1. a new bride / groom profile is registered: confirmation to the member */
function pl_mat_email_registered(int $profileId): void {
    $p = pl_mat_email_profile($profileId); if (!$p) return;
    pl_mat_email($profileId, 'profile', 'registered', ['subject' => 'Your matrimony profile is received - ' . $p['profile_code'],
        'title' => 'Welcome to PeopleLink Matrimony', 'intro' => "Thank you for registering your " . (strcasecmp((string)$p['gender'], 'female') === 0 ? 'bride' : 'groom') . " profile. Our team will review it shortly, and we will email you as soon as it is approved.",
        'rows' => ['Profile ID' => $p['profile_code'], 'Status' => 'Waiting for approval'], 'button' => 'View my profile', 'button_url' => pl_mat_url('my-profile.php')], true);
}

/* 2 + 3 + 4. profile approved: email the member, then tell the community (matching profiles get the "match" email instead) */
function pl_mat_email_approved(int $profileId): array {
    $p = pl_mat_email_profile($profileId);
    if (!$p || $p['status'] !== 'approved') return ['owner' => 'not approved', 'community' => 0];
    $own = pl_mat_email($profileId, 'profile', 'approved:' . date('Y-m-d'), ['subject' => 'Your matrimony profile is approved', 'title' => 'Your profile is live!',
        'intro' => 'Good news! Your matrimony profile has been approved and is now visible to members of your community. Start exploring matches and send interests to profiles you like.',
        'rows' => ['Profile ID' => $p['profile_code'], 'Status' => 'Approved'], 'button' => 'Find matches', 'button_url' => pl_mat_url('search.php')], true);
    $n = 0;
    // the community is told once per profile (a re-approval after an edit does not repeat it), and never about a hidden profile
    if ((int)$p['is_active'] && (pl_mat_privacy($p)['profileVisibility'] ?? 'visible') === 'visible' && pl_mat_email_admin_on()) {
        if (!function_exists('mat_match') && is_file($f = __DIR__ . '/../../module-4/Backend/models/ProfileModel.php')) require_once $f;
        $card = pl_card($p + ['photo' => null]);
        $others = rows("SELECT id, user_id FROM matrimony_profiles WHERE community_id=? AND status='approved' AND is_active=1 AND id<>? AND (user_id IS NULL OR user_id<>?)
            AND (gender IS NULL OR gender='' OR ? = '' OR LOWER(gender)<>LOWER(?)) LIMIT 2000",
            [$p['community_id'], $p['id'], (int)$p['user_id'], (string)$p['gender'], (string)$p['gender']]);
        foreach ($others as $o) {
            if ($o['user_id'] && pl_is_blocked((int)$o['user_id'], (int)$p['id'])) continue;
            if ($p['user_id'] && pl_is_blocked((int)$p['user_id'], (int)$o['id'])) continue;
            $score = function_exists('mat_match') ? mat_match(pl_prefs((int)$o['id']) ?: null, $card) : null;
            $match = $score !== null && $score >= 60;
            $r = pl_mat_email((int)$o['id'], $match ? 'matches' : 'new_profiles', 'newp:' . $p['id'], [
                'subject' => $match ? 'A new profile matches your preferences (' . $score . '% match)' : 'New ' . (strcasecmp((string)$p['gender'], 'female') === 0 ? 'bride' : 'groom') . ' profile in your community',
                'title' => $match ? 'New matching profile for you' : 'A new profile has joined',
                'intro' => $match ? 'A newly approved profile matches ' . $score . '% of your partner preferences. Have a look and send an interest if you like it.'
                    : 'A new profile has been approved in your community. Take a look - it could be the one!',
                'rows' => ['Name' => $p['full_name']] + pl_mat_email_card_rows($p), 'button' => 'View profile', 'button_url' => pl_mat_url('profile.php?id=' . $p['id'])]);
            if ($r === 'queued') $n++;
        }
    }
    return ['owner' => $own, 'community' => $n];
}

/* 5 - 8. called from mat_notify(): the same events that make an app notification also make an email */
function pl_mat_email_from_notice(int $profileId, string $title, string $message, string $event, ?int $relatedId): void {
    $map = ['matrimony_new_interest' => 'interests', 'matrimony_interest_accepted' => 'interest_replies', 'matrimony_interest_declined' => 'interest_replies',
        'matrimony_contact_request' => 'messages', 'matrimony_contact_approved' => 'messages', 'matrimony_contact_declined' => 'messages'];
    $kind = $map[$event] ?? null;
    if (!$kind) return;
    $other = $relatedId ? pl_mat_email_profile($relatedId) : null;
    $quote = '';
    if ($event === 'matrimony_new_interest' && $relatedId)
        $quote = (string)(rows('SELECT message FROM matrimony_interests WHERE sender_id=? AND receiver_id=? ORDER BY id DESC LIMIT 1', [$relatedId, $profileId])[0]['message'] ?? '');
    if ($event === 'matrimony_contact_request' && $relatedId)
        try { $quote = (string)(rows("SELECT message FROM matrimony_contact_requests WHERE requester_profile_id=? AND target_profile_id=? ORDER BY id DESC LIMIT 1", [$relatedId, $profileId])[0]['message'] ?? ''); } catch (Throwable $e) {}
    $btn = ['interests' => ['View interest', 'interests.php'], 'interest_replies' => ['View interests', 'interests.php'], 'messages' => ['Open contact requests', 'contacts.php']][$kind];
    if (!is_file(__DIR__ . '/../../module-4/Frontend/pages/' . $btn[1])) $btn[1] = 'notifications.php';
    pl_mat_email($profileId, $kind, $event . ':' . (int)$relatedId . ':' . date('Y-m-d'), ['subject' => $title . ($other ? ' - ' . $other['full_name'] : ''), 'title' => $title,
        'intro' => $message, 'quote' => $quote, 'rows' => $other ? ['Name' => $other['full_name']] + pl_mat_email_card_rows($other) : [],
        'button' => $btn[0], 'button_url' => pl_mat_url($btn[1])]);
    // an accepted interest is a mutual match: tell the member who accepted too (the sender already gets "Interest accepted")
    if ($event === 'matrimony_interest_accepted' && $relatedId) pl_mat_email_mutual($relatedId, $profileId);
}

/* 7. mutual match: email $profileId about $otherId (each pair once per member) */
function pl_mat_email_mutual(int $profileId, int $otherId): void {
    $o = pl_mat_email_profile($otherId); if (!$o) return;
    pl_mat_email($profileId, 'mutual', 'mutual:' . min($profileId, $otherId) . '-' . max($profileId, $otherId), ['subject' => "It's a match! You and " . $o['full_name'] . ' are interested in each other',
        'title' => "It's a mutual match!", 'intro' => 'You and ' . $o['full_name'] . ' have shown interest in each other. Open the profile to take the next step.',
        'rows' => ['Name' => $o['full_name']] + pl_mat_email_card_rows($o), 'button' => 'View profile', 'button_url' => pl_mat_url('profile.php?id=' . $otherId)]);
}

/* 9. profile viewed: at most one email a day per member, naming the first visitor of the day */
function pl_mat_email_viewed(int $profileId, int $viewerId): void {
    if ($profileId === $viewerId) return;
    $v = pl_mat_email_profile($viewerId); if (!$v) return;
    $p = pl_mat_email_profile($profileId);
    if ($p && $v['user_id'] && pl_is_blocked((int)$p['user_id'], $viewerId)) return;
    pl_mat_email($profileId, 'views', 'views:' . date('Y-m-d'), ['subject' => $v['full_name'] . ' viewed your matrimony profile', 'title' => 'Someone viewed your profile',
        'intro' => $v['full_name'] . ' viewed your profile today. See who else visited, and send an interest if you like them.',
        'rows' => ['Name' => $v['full_name']] + pl_mat_email_card_rows($v), 'button' => 'See my visitors', 'button_url' => pl_mat_url('visitors.php')]);
}

/* 10. premium membership offers: a new / changed active matrimony package goes to every active profile it is for */
function pl_mat_email_offer(array $pk): int {
    if (empty($pk['id']) || (int)($pk['is_active'] ?? 1) !== 1 || !pl_mat_email_admin_on('offers')) return 0;
    $cid = (int)($pk['community_id'] ?? 0);
    $global = ($pk['visibility_type'] ?? '') === 'global' || !$cid;
    $ids = array_column(rows("SELECT id FROM matrimony_profiles WHERE status='approved' AND is_active=1" . ($global ? '' : ' AND community_id=?') . ' LIMIT 5000', $global ? [] : [$cid]), 'id');
    $key = 'offer:' . $pk['id'] . ':' . substr(md5(($pk['name'] ?? '') . '|' . ($pk['price'] ?? '') . '|' . ($pk['validity_days'] ?? '')), 0, 10);
    $price = isset($pk['price']) ? '₹' . number_format((float)$pk['price'], (float)$pk['price'] == (int)$pk['price'] ? 0 : 2) : '';
    $n = 0;
    foreach ($ids as $id) {
        $r = pl_mat_email((int)$id, 'offers', $key, ['subject' => 'New matrimony membership: ' . $pk['name'], 'title' => 'A new premium membership is available',
            'intro' => trim((string)($pk['description'] ?? '')) !== '' ? (string)$pk['description'] : 'Upgrade your matrimony membership to contact more matches and get noticed first.',
            'rows' => ['Package' => $pk['name'], 'Price' => $price, 'Validity' => !empty($pk['validity_days']) ? $pk['validity_days'] . ' days' : ''],
            'button' => 'See packages', 'button_url' => pl_mat_url('packages.php')]);
        if ($r === 'queued') $n++;
    }
    return $n;
}
