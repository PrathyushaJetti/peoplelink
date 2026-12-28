<?php
/* Matrimony emails: settings, queue, sender and template. The events themselves are in mat_alerts.php.
   - Every email goes through pl_mat_email(): valid address, the admin's on/off switches, the member's own settings, then a queue row
     in mat_email_log. The UNIQUE dedupe_key stops duplicates.
   - The queue is sent after a page has been delivered, a few emails at a time and never more than the hourly limit.
   - mat_email_log is also the delivery log shown in Admin > Matrimony > Notification Logs. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

const PL_MAT_EMAIL_TABLE = "CREATE TABLE IF NOT EXISTS mat_email_log (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, community_id INT NULL, profile_id INT NULL,
    event VARCHAR(40) NOT NULL, dedupe_key VARCHAR(190) NOT NULL, to_email VARCHAR(190) NOT NULL, to_name VARCHAR(150) NULL, subject VARCHAR(255) NOT NULL, body MEDIUMTEXT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'queued', attempts TINYINT NOT NULL DEFAULT 0, error VARCHAR(255) NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, sent_at DATETIME NULL,
    UNIQUE KEY uq_dedupe (dedupe_key), KEY idx_status (status, id), KEY idx_comm (community_id, created_at), KEY idx_profile (profile_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
pl_need_table('mat_email_log', PL_MAT_EMAIL_TABLE);
$GLOBALS['PL_SETTINGS']['mat_email_enabled'] = ['Matrimony: emails', 1, 'bool', 'mat-alerts'];
$GLOBALS['PL_SETTINGS']['mat_email_hourly'] = ['Matrimony: most emails sent in one hour', 200, 'int', 'mat-alerts']; // shared hosting limits outgoing mail

/* the kinds a member can switch on / off, for the website and for email (key => [label, help]) */
const PL_MAT_EMAIL_EVENTS = [
    'profile' => ['My profile', 'Registration received, approved or needs changes, and photo approval'],
    'new_profiles' => ['New profiles in my community', 'When a new bride / groom profile is approved in your community'],
    'matches' => ['New matching profiles', 'When a new profile matches your partner preferences'],
    'interests' => ['New interest received', 'When a member sends you an interest'],
    'interest_replies' => ['Interest accepted or declined', 'When a member answers your interest'],
    'mutual' => ['New mutual match', 'When you and another member are interested in each other'],
    'messages' => ['New messages & contact requests', 'Contact requests and replies from members'],
    'views' => ['Profile viewed', 'Who viewed your profile (at most one email a day)'],
    'membership' => ['My premium membership', 'When your membership starts, is about to end and has ended'],
    'offers' => ['New membership packages', 'New matrimony packages and prices'],
    'team' => ['Messages from PeopleLink', 'News and updates from the PeopleLink team'],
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
            COALESCE(NULLIF(TRIM(p.email), ''), u.email) mail_to, u.prefs user_prefs, c.name community_name
        FROM matrimony_profiles p LEFT JOIN users u ON u.id=p.user_id LEFT JOIN communities c ON c.id=p.community_id WHERE p.id=?", [$profileId])[0] ?? null;
    if ($r) $r['mail_to'] = filter_var(trim((string)$r['mail_to']), FILTER_VALIDATE_EMAIL) ?: '';
    return $r;
}

/* ---------- queue ---------- */

/* Queue one email to the owner of a profile (a row of pl_mat_email_profile). $mail: subject, title, intro, rows, quote, button, button_url.
   $ownProfile = about the member's own profile, interests or membership, so it may go before approval too.
   Returns 'queued' | 'duplicate' | a reason it was not sent. */
function pl_mat_email(array $p, string $event, string $dedupe, array $mail, bool $ownProfile = false): string {
    if (!isset(PL_MAT_EMAIL_EVENTS[$event])) return 'unknown event';
    if (!pl_mat_email_admin_on($event)) return 'off (admin)';
    if (!$ownProfile && ($p['status'] !== 'approved' || !(int)$p['is_active'])) return 'profile not active';
    if ($p['mail_to'] === '') return 'no email';
    $prefs = pl_mat_email_prefs($p);
    if (!$prefs['all'] || !$prefs[$event]) return 'off (member)';
    if (((json_decode((string)($p['user_prefs'] ?? ''), true) ?: [])['email_enabled'] ?? true) === false) return 'off (account)'; // Account Settings > Email Notifications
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
    pl_after_response(fn() => pl_mat_email_process(20));
}

/* how many more emails may go out in this hour */
function pl_mat_email_left(): int {
    return max(0, max(1, (int)pl_setting('mat_email_hourly')) - (int)scalar("SELECT COUNT(*) FROM mat_email_log WHERE status='sent' AND sent_at > ?", [date('Y-m-d H:i:s', time() - 3600)]));
}

/* send up to $limit queued emails, personal ones before those for a whole community; each row is claimed first so two requests never send the same email */
function pl_mat_email_process(int $limit = 20): array {
    $done = ['sent' => 0, 'failed' => 0];
    try {
        $limit = min(200, $limit, pl_mat_email_left());
        if ($limit < 1) return $done;
        $ids = array_column(rows("SELECT id FROM mat_email_log WHERE status='queued' ORDER BY event IN ('new_profiles','matches','offers','team'), id LIMIT $limit"), 'id');
    }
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

/* one email; returns '' when the mail server accepted it, else the error */
function pl_mat_email_send(array $m): string {
    $unsub = pl_mat_email_unsub_url((int)$m['profile_id'], $m['event']);
    return pl_mail_html($m['to_email'], (string)$m['to_name'], $m['subject'], (string)$m['body'],
        ["List-Unsubscribe: <$unsub>", 'List-Unsubscribe-Post: List-Unsubscribe=One-Click', 'X-PL-Event: ' . $m['event']]);
}

/* ---------- branded template ---------- */

function pl_mat_email_html(array $m, int $profileId = 0, string $event = ''): string {
    $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $quote = trim((string)($m['quote'] ?? '')) !== '' ? '<div style="margin:16px 0;padding:12px 16px;background:#f3f8fd;border-left:4px solid #1261a8;border-radius:6px;color:#26415c;font-size:14px;font-style:italic">“' . nl2br($h($m['quote'])) . '”</div>' : '';
    $unsub = $profileId && $event ? $h(pl_mat_email_unsub_url($profileId, $event)) : '';
    $comm = trim((string)($m['community'] ?? ''));
    $inner = '
  <p style="margin:0 0 6px;color:#0f2742;font-size:15px">Dear ' . $h($m['name'] ?? 'Member') . ',</p>
  <p style="margin:0;color:#3a4d61;font-size:15px;line-height:1.6">' . nl2br($h($m['intro'] ?? '')) . '</p>' . $quote . pl_email_rows((array)($m['rows'] ?? []))
        . (!empty($m['button_url']) ? pl_email_button($m['button_url'], $m['button'] ?? 'Open PeopleLink') : '');
    $footer = 'You received this email because you have a matrimony profile' . ($comm !== '' ? ' in the ' . $h($comm) . ' community' : '') . ' on PeopleLink Communities.<br>
  <a href="' . $h(pl_mat_url('privacy.php#email')) . '" style="color:#1261a8">Manage email settings</a>' . ($unsub ? ' &nbsp;·&nbsp; <a href="' . $unsub . '" style="color:#1261a8">Unsubscribe from these emails</a>' : '') . '<br>
  PeopleLink Communities is a product of PeopleLink Technologies. Please do not reply to this automatic email.';
    return pl_email_shell($m['title'] ?? $m['subject'] ?? '', $inner, $footer,
        'Matrimony' . ($comm !== '' ? '<br><b style="color:#ffffff;font-size:13px;letter-spacing:0;text-transform:none">' . $h($comm) . '</b>' : ''));
}

/* ---------- the events ---------- */

function pl_mat_email_card_rows(array $p): array {
    $loc = implode(', ', array_filter([$p['city'] ?? '', $p['district'] ?? '', $p['state'] ?? '']));
    return ['Profile ID' => $p['profile_code'] ?? '', 'Age' => !empty($p['age']) ? $p['age'] . ' years' : '', 'Education' => $p['education'] ?? '',
        'Profession' => $p['profession'] ?? '', 'Location' => $loc, 'Marital status' => $p['marital_status'] ?? ''];
}

