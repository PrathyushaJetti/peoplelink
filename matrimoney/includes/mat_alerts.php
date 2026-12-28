<?php
/* Matrimony alerts. Every event is sent from here, once as a website notification (bell) and once as an email.
   - pl_mat_alert() checks the admin switches, the member's own ON/OFF settings and duplicates for both.
   - Which event belongs to which setting, and the page it opens, is in PL_MAT_NOTICE (notifications.php).
   - Mail queue, template and email log: mat_email.php. Admin page: Matrimony > Notification Logs. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
require_once __DIR__ . '/notifications.php';

$GLOBALS['PL_SETTINGS']['mat_site_enabled'] = ['Matrimony: website notifications', 1, 'bool', 'mat-alerts'];
$GLOBALS['PL_SETTINGS']['mat_site_off'] = ['Matrimony: website notification kinds switched off', '', 'text', 'mat-alerts'];
pl_need_column('user_notifications', 'dedupe_key', 'VARCHAR(190) NULL');
pl_need_column('matrimony_profiles', 'announced_at', 'DATETIME NULL');

/* sent to many members at once: only approved, visible profiles get these */
const PL_MAT_BROADCAST = ['new_profiles', 'matches', 'offers', 'views'];

/* ---------- switches ---------- */

function pl_mat_site_admin_on(string $kind = ''): bool {
    if (!pl_setting('mat_site_enabled')) return false;
    return $kind === '' || !in_array($kind, explode(',', (string)pl_setting('mat_site_off')), true);
}

/* member: details.site_prefs, same shape as email_prefs; everything is on until the member turns it off */
function pl_mat_site_prefs(array $profileRow): array {
    $saved = (array)(pl_details($profileRow)['site_prefs'] ?? []);
    $out = ['all' => !array_key_exists('all', $saved) || !empty($saved['all'])];
    foreach (PL_MAT_EMAIL_EVENTS as $k => $_) $out[$k] = !array_key_exists($k, $saved) || !empty($saved[$k]);
    return $out;
}

/* both lists for the settings page and the app */
function pl_mat_alert_settings(array $profileRow): array {
    $s = pl_mat_site_prefs($profileRow); $m = pl_mat_email_prefs($profileRow);
    return ['website' => $s['all'], 'email' => $m['all'],
        'kinds' => array_map(fn($k, $v) => ['key' => $k, 'label' => $v[0], 'help' => $v[1], 'website' => $s[$k], 'email' => $m[$k]], array_keys(PL_MAT_EMAIL_EVENTS), PL_MAT_EMAIL_EVENTS)];
}

/* change only what is sent: website, email, website_<kind>, email_<kind> = 1 / 0 */
function pl_mat_alert_settings_save(int $profileId, array $in): array {
    $row = rows('SELECT id, details FROM matrimony_profiles WHERE id=?', [$profileId])[0] ?? null;
    if (!$row) return [];
    $s = pl_mat_site_prefs($row); $m = pl_mat_email_prefs($row);
    $bit = fn($v) => in_array(strtolower((string)$v), ['1', 'true', 'yes', 'on'], true);
    if (isset($in['website'])) $s['all'] = $bit($in['website']);
    if (isset($in['email'])) $m['all'] = $bit($in['email']);
    foreach (PL_MAT_EMAIL_EVENTS as $k => $_) {
        if (isset($in['website_' . $k])) $s[$k] = $bit($in['website_' . $k]);
        if (isset($in['email_' . $k])) $m[$k] = $bit($in['email_' . $k]);
    }
    $d = pl_details($row); $d['site_prefs'] = $s; $d['email_prefs'] = $m;
    db()->prepare('UPDATE matrimony_profiles SET details=? WHERE id=?')->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $profileId]);
    return pl_mat_alert_settings(['details' => json_encode($d)]);
}

/* ---------- send ---------- */

/* Tell the owner of a profile about one event.
   $o: related (profile the event is about), email (subject, title, intro, rows, quote, button, button_url; false = no email),
       site_key / email_key when the two are limited differently, push = false when the phones are told in one go. */
function pl_mat_alert(array|int $profile, string $event, string $dedupe, string $title, string $message, array $o = []): array {
    $kind = PL_MAT_NOTICE[$event][0] ?? null;
    $p = is_array($profile) ? $profile : pl_mat_email_profile($profile);
    if (!$kind || !$p) return ['site' => 'no profile', 'email' => 'no profile'];
    $many = in_array($kind, PL_MAT_BROADCAST, true);
    if ($many && ($p['status'] !== 'approved' || !(int)$p['is_active'])) return ['site' => 'profile not active', 'email' => 'profile not active'];
    $related = !empty($o['related']) ? (int)$o['related'] : null;
    $prefs = pl_mat_site_prefs($p);
    if (!pl_mat_site_admin_on($kind)) $site = 'off (admin)';
    elseif (!$p['user_id']) $site = 'no account';
    elseif (!$prefs['all'] || !$prefs[$kind]) $site = 'off (member)';
    else {
        $flag = ['interests' => 'notifyInterests', 'interest_replies' => 'notifyInterests', 'messages' => 'notifyContacts', 'membership' => 'notifyPackages', 'offers' => 'notifyPackages', 'profile' => 'notifyProfile'][$kind] ?? null;
        $push = ($o['push'] ?? true) && (!$flag || !empty(pl_mat_privacy($p)[$flag]));
        $site = pl_notify_user((int)$p['user_id'], (int)$p['community_id'] ?: null, $title, $message, 'matrimony', $event, $related, $push, 'mat:p' . $p['id'] . ':' . ($o['site_key'] ?? $dedupe)) ? 'sent' : 'duplicate or off';
    }
    $mail = $o['email'] ?? [];
    if ($mail !== false) {
        $mail += ['subject' => $title, 'title' => $title, 'intro' => $message, 'button' => 'Open PeopleLink', 'button_url' => pl_mat_notice_url($event, $related)];
        $mail = pl_mat_email($p, $kind, $o['email_key'] ?? $dedupe, $mail, !$many);
    }
    return ['site' => $site, 'email' => $mail === false ? 'not sent' : $mail];
}

function pl_mat_notice_url(string $event, ?int $related = null): string {
    $page = PL_MAT_NOTICE[$event][1] ?? 'notifications.php';
    return pl_mat_url(str_ends_with($page, '=') ? ($related ? $page . $related : 'notifications.php') : $page);
}

/* "PL-MAT-1033, 27 years, Software Engineer, Hyderabad" */
function pl_mat_short(array $p): string {
    return implode(', ', array_filter([$p['profile_code'] ?? '', !empty($p['age']) ? $p['age'] . ' years' : '', $p['profession'] ?? '', $p['city'] ?? ''], fn($v) => trim((string)$v) !== ''));
}
function pl_mat_role(array $p): string { return strcasecmp((string)($p['gender'] ?? ''), 'female') === 0 ? 'bride' : 'groom'; }

/* work for a whole community: after the page is delivered, then the first emails go out at once and the rest follow */
function pl_mat_later(callable $fn): void {
    pl_after_response(function () use ($fn) { @set_time_limit(600); $fn(); pl_mat_email_process(20); });
}

/* one push to many phones, for the events that go to a whole community */
function pl_mat_push_many(array $uids, string $title, string $body, string $event, ?int $related): void {
    if (!$uids || FCM_SERVICE_ACCOUNT_FILE === '') return;
    foreach (array_chunk($uids, 500) as $part) {
        $on = [];
        foreach (rows('SELECT id, prefs FROM users WHERE id IN (' . implode(',', array_map('intval', $part)) . ')') as $u)
            if (((json_decode((string)$u['prefs'], true) ?: [])['notify_modules']['matrimony'] ?? true) !== false) $on[] = (int)$u['id'];
        pl_push_users($on, $title, $body, ['type' => 'matrimony', 'module' => 'matrimony', 'entity' => $event, 'id' => (string)$related, 'route' => (string)pl_notif_link(['type' => 'matrimony', 'entity' => $event, 'entity_id' => $related, 'user_id' => 1])]);
    }
}

/* ---------- my profile ---------- */

function pl_mat_registered(int $id): void {
    $p = pl_mat_email_profile($id); if (!$p) return;
    pl_mat_alert($p, 'matrimony_profile_received', 'registered', 'Matrimony profile received', 'Your ' . pl_mat_role($p) . ' profile ' . $p['profile_code'] . ' is waiting for approval. We will tell you as soon as it is live.', ['email' => [
        'subject' => 'Your matrimony profile is received - ' . $p['profile_code'], 'title' => 'Welcome to PeopleLink Matrimony',
        'intro' => 'Thank you for registering your ' . pl_mat_role($p) . ' profile. Our team will review it shortly, and we will email you as soon as it is approved.',
        'rows' => ['Profile ID' => $p['profile_code'], 'Status' => 'Waiting for approval'], 'button' => 'View my profile']]);
}

/* admin decision; call it only when the status really changed */
function pl_mat_reviewed(int $id): void {
    $p = pl_mat_email_profile($id); if (!$p) return;
    if ($p['status'] === 'approved') {
        pl_mat_alert($p, 'matrimony_profile_approved', 'approved:' . date('YmdHi'), 'Your profile is approved', 'Your matrimony profile is now live in your community. Start looking for matches.', ['email' => [
            'subject' => 'Your matrimony profile is approved', 'title' => 'Your profile is live!',
            'intro' => 'Good news! Your matrimony profile has been approved and is now visible to members of your community. Start exploring matches and send interests to profiles you like.',
            'rows' => ['Profile ID' => $p['profile_code'], 'Status' => 'Approved'], 'button' => 'Find matches', 'button_url' => pl_mat_url('search.php')]]);
        pl_mat_later(fn() => pl_mat_announce($id));
    } elseif ($p['status'] === 'rejected') {
        pl_mat_alert($p, 'matrimony_profile_rejected', 'rejected:' . date('YmdHi'), 'Your profile needs changes', 'Your matrimony profile was not approved. Please check your details and photo, update them and save, and we will review it again.', ['email' => [
            'subject' => 'Your matrimony profile needs changes', 'intro' => 'Your matrimony profile was not approved this time. Please check your details and photo, update anything that is missing or incorrect and save. Your profile then comes back to us for review.',
            'rows' => ['Profile ID' => $p['profile_code'], 'Status' => 'Not approved'], 'button' => 'Update my profile']]);
    }
}

/* at most one "approved" and one "not approved" message a day, however many photos were checked */
function pl_mat_photo_reviewed(int $id, bool $ok): void {
    if ($ok) pl_mat_alert($id, 'matrimony_photo_approved', 'photo-ok:' . date('Y-m-d'), 'Your photo is approved', 'Your new photo is approved and now shows on your matrimony profile.', ['email' => ['button' => 'See my photos']]);
    else pl_mat_alert($id, 'matrimony_photo_rejected', 'photo-no:' . date('Y-m-d'), 'A photo was not approved', 'One of your matrimony photos was not approved. Please add a clear, recent photo of yourself.', ['email' => ['button' => 'Add another photo']]);
}

/* ---------- a new profile, told to its community ---------- */

/* Members whose partner preferences fit get "matching profile", the others "new profile". Told once per profile. */
function pl_mat_announce(int $id): int {
    $p = pl_mat_email_profile($id);
    if (!$p || $p['status'] !== 'approved' || !(int)$p['is_active'] || scalar('SELECT announced_at FROM matrimony_profiles WHERE id=?', [$id])) return 0;
    $n = 0;
    if ((pl_mat_privacy($p)['profileVisibility'] ?? 'visible') === 'visible' && pl_module_enabled('matrimony', (int)$p['community_id'])) {
        if (!function_exists('mat_match') && is_file($f = __DIR__ . '/../../module-4/Backend/models/ProfileModel.php')) require_once $f;
        $card = pl_card($p + ['photo' => null]); $role = pl_mat_role($p); $uids = ['matrimony_new_match' => [], 'matrimony_new_profile' => []];
        $others = array_column(rows("SELECT id FROM matrimony_profiles WHERE community_id=? AND status='approved' AND is_active=1 AND id<>? AND (user_id IS NULL OR user_id<>?)
            AND (user_id IS NOT NULL OR COALESCE(email,'')<>'') AND (gender IS NULL OR gender='' OR ?='' OR LOWER(gender)<>LOWER(?)) ORDER BY id DESC LIMIT 5000",
            [$p['community_id'], $id, (int)$p['user_id'], (string)$p['gender'], (string)$p['gender']]), 'id');
        foreach ($others as $oid) {
            $o = pl_mat_email_profile((int)$oid);
            if (!$o || ($o['user_id'] && pl_is_blocked((int)$o['user_id'], $id)) || ($p['user_id'] && pl_is_blocked((int)$p['user_id'], (int)$oid))) continue;
            $score = function_exists('mat_match') ? mat_match(pl_prefs((int)$oid) ?: null, $card) : null;
            $match = $score !== null && $score >= 60; $ev = $match ? 'matrimony_new_match' : 'matrimony_new_profile';
            $r = pl_mat_alert($o, $ev, 'newp:' . $id, $match ? "New matching profile ($score% match)" : "New $role profile in your community", $p['full_name'] . ' (' . pl_mat_short($p) . ')', ['related' => $id, 'push' => false, 'email' => [
                'subject' => $match ? "A new profile matches your preferences ($score% match)" : "New $role profile in your community", 'title' => $match ? 'New matching profile for you' : 'A new profile has joined',
                'intro' => $match ? "A newly approved profile matches $score% of your partner preferences. Have a look and send an interest if you like it." : 'A new profile has been approved in your community. Take a look - it could be the one!',
                'rows' => ['Name' => $p['full_name']] + pl_mat_email_card_rows($p), 'button' => 'View profile']]);
            if ($r['site'] === 'sent') $uids[$ev][] = (int)$o['user_id'];
            if ($r['site'] === 'sent' || $r['email'] === 'queued') $n++;
        }
        pl_mat_push_many($uids['matrimony_new_match'], 'New matching profile for you', $p['full_name'] . ' (' . pl_mat_short($p) . ')', 'matrimony_new_match', $id);
        pl_mat_push_many($uids['matrimony_new_profile'], "New $role profile in your community", $p['full_name'] . ' (' . pl_mat_short($p) . ')', 'matrimony_new_profile', $id);
    }
    db()->prepare('UPDATE matrimony_profiles SET announced_at=NOW() WHERE id=?')->execute([$id]);
    return $n;
}

/* ---------- between two members ---------- */

/* interests and contact requests (called from mat_notify) */
function pl_mat_between(int $profileId, string $title, string $message, string $event, int $otherId): void {
    $kind = PL_MAT_NOTICE[$event][0] ?? null; if (!$kind) return;
    $o = $otherId ? pl_mat_email_profile($otherId) : null; $quote = '';
    if ($event === 'matrimony_new_interest') $quote = (string)(rows('SELECT message FROM matrimony_interests WHERE sender_id=? AND receiver_id=? ORDER BY id DESC LIMIT 1', [$otherId, $profileId])[0]['message'] ?? '');
    if ($event === 'matrimony_contact_request') $quote = (string)(rows('SELECT message FROM matrimony_contact_requests WHERE requester_profile_id=? AND target_profile_id=? ORDER BY id DESC LIMIT 1', [$otherId, $profileId])[0]['message'] ?? '');
    $btn = ['interests' => 'View interest', 'interest_replies' => $event === 'matrimony_interest_accepted' ? 'View profile' : 'View interests', 'messages' => 'Open contact requests'][$kind];
    // an interest taken back and sent again the same day is told once; a contact request uses a credit, so each one counts
    $key = $event . ':' . $otherId . ':' . date($kind === 'messages' ? 'Y-m-d H:i' : 'Y-m-d');
    pl_mat_alert($profileId, $event, $key, $title, $message . (trim($quote) !== '' ? "\n“" . mb_strimwidth(trim($quote), 0, 160, '…') . '”' : ''), ['related' => $otherId,
        'email' => ['subject' => $title . ($o ? ' - ' . $o['full_name'] : ''), 'intro' => $message, 'quote' => $quote, 'rows' => $o ? ['Name' => $o['full_name']] + pl_mat_email_card_rows($o) : [], 'button' => $btn]]);
    // the member who accepted hears about the match too; the sender already gets "Interest accepted"
    if ($event === 'matrimony_interest_accepted' && $otherId) pl_mat_mutual($otherId, $profileId);
}

/* both are interested in each other: once per pair and member */
function pl_mat_mutual(int $profileId, int $otherId): void {
    $o = pl_mat_email_profile($otherId); if (!$o) return;
    pl_mat_alert($profileId, 'matrimony_mutual_match', 'mutual:' . min($profileId, $otherId) . '-' . max($profileId, $otherId), "It's a match!", 'You and ' . $o['full_name'] . ' are interested in each other. Open the profile to take the next step.', ['related' => $otherId, 'email' => [
        'subject' => "It's a match! You and " . $o['full_name'] . ' are interested in each other', 'title' => "It's a mutual match!",
        'intro' => 'You and ' . $o['full_name'] . ' have shown interest in each other. Open the profile to take the next step.', 'rows' => ['Name' => $o['full_name']] + pl_mat_email_card_rows($o), 'button' => 'View profile']]);
}

/* website: once a day for each visitor; email: one a day, naming the first visitor */
function pl_mat_viewed(int $profileId, int $viewerId): void {
    if ($profileId === $viewerId) return;
    $v = pl_mat_email_profile($viewerId); $p = pl_mat_email_profile($profileId);
    if (!$v || !$p || $v['status'] !== 'approved' || !(int)$v['is_active']) return;
    if (($p['user_id'] && pl_is_blocked((int)$p['user_id'], $viewerId)) || ($v['user_id'] && pl_is_blocked((int)$v['user_id'], $profileId))) return;
    pl_mat_alert($p, 'matrimony_profile_viewed', '', $v['full_name'] . ' viewed your profile', pl_mat_short($v) . '. See who visited you and send an interest if you like them.', ['related' => $viewerId,
        'site_key' => 'view:' . $viewerId . ':' . date('Y-m-d'), 'email_key' => 'views:' . date('Y-m-d'), 'email' => ['subject' => $v['full_name'] . ' viewed your matrimony profile', 'title' => 'Someone viewed your profile',
        'intro' => $v['full_name'] . ' viewed your profile today. See who else visited, and send an interest if you like them.', 'rows' => ['Name' => $v['full_name']] + pl_mat_email_card_rows($v), 'button' => 'See my visitors']]);
}

/* ---------- premium membership ---------- */

/* started | ending | ended, for one bought package */
function pl_mat_membership(array $up, string $what, int $left = 0): void {
    $end = date('d M Y', strtotime($up['expires_at'])); $name = (string)($up['name'] ?? 'Your package');
    [$event, $key, $title, $msg, $btn] = ['started' => ['matrimony_package_active', 'started', 'Premium membership started', "$name is active until $end. You can now contact your matches.", 'See my membership'],
        'ending' => ['matrimony_package_ending', 'ending' . ($left <= 1 ? 1 : 7), 'Premium membership ending ' . ($left <= 0 ? 'today' : ($left === 1 ? 'tomorrow' : 'soon')), "$name ends on $end. Renew now to keep contacting your matches.", 'Renew membership'],
        'ended' => ['matrimony_package_ended', 'ended', 'Premium membership ended', "$name ended on $end. Choose a package to contact your matches again.", 'See packages']][$what];
    $key = 'pkg:' . $up['id'] . ':' . $key; $uid = (int)$up['user_id'];
    $me = pl_my_profile($uid, (int)$up['community_id'] ?: null) ?: pl_my_profile($uid);
    if (!$me) { pl_notify_user($uid, (int)$up['community_id'] ?: null, $title, $msg, 'matrimony', $event, null, true, 'mat:u' . $uid . ':' . $key); return; } // bought before making a profile
    pl_mat_alert((int)$me['id'], $event, $key, $title, $msg, ['email' => ['rows' => ['Package' => $name, 'Started' => date('d M Y', strtotime($up['starts_at'])), ($what === 'ended' ? 'Ended' : 'Valid until') => $end], 'button' => $btn]]);
}
function pl_mat_membership_started(int $userPackageId): void {
    $up = rows('SELECT up.*, p.name FROM user_packages up LEFT JOIN packages p ON p.id=up.package_id WHERE up.id=?', [$userPackageId])[0] ?? null;
    if ($up) pl_mat_membership($up, 'started');
}

/* a new or changed package, to every member it is for */
function pl_mat_new_package(array $pk): void {
    if (empty($pk['id']) || (int)($pk['is_active'] ?? 1) !== 1) return;
    pl_mat_later(function () use ($pk) {
        $cid = (int)($pk['community_id'] ?? 0); $global = ($pk['visibility_type'] ?? '') === 'global' || !$cid;
        $key = 'offer:' . $pk['id'] . ':' . substr(md5(($pk['name'] ?? '') . '|' . ($pk['price'] ?? '') . '|' . ($pk['validity_days'] ?? '')), 0, 10);
        $price = isset($pk['price']) ? '₹' . number_format((float)$pk['price'], (float)$pk['price'] == (int)$pk['price'] ? 0 : 2) : '';
        $days = !empty($pk['validity_days']) ? $pk['validity_days'] . ' days' : ''; $uids = [];
        $title = 'New membership: ' . $pk['name']; $msg = trim($price . ($days ? ' for ' . $days : '') . '. Contact more matches and get noticed first.', '. ') . '.';
        foreach (array_column(rows("SELECT id FROM matrimony_profiles WHERE status='approved' AND is_active=1 AND (user_id IS NOT NULL OR COALESCE(email,'')<>'')" . ($global ? '' : ' AND community_id=?') . ' LIMIT 20000', $global ? [] : [$cid]), 'id') as $id) {
            $p = pl_mat_email_profile((int)$id);
            if (!$p || !pl_module_enabled('matrimony', (int)$p['community_id'])) continue;
            $r = pl_mat_alert($p, 'matrimony_new_package', $key, $title, $msg, ['push' => false, 'email' => ['subject' => 'New matrimony membership: ' . $pk['name'], 'title' => 'A new premium membership is available',
                'intro' => trim((string)($pk['description'] ?? '')) !== '' ? (string)$pk['description'] : 'Upgrade your matrimony membership to contact more matches and get noticed first.',
                'rows' => ['Package' => $pk['name'], 'Price' => $price, 'Validity' => $days], 'button' => 'See packages']]);
            if ($r['site'] === 'sent') $uids[] = (int)$p['user_id'];
        }
        pl_mat_push_many($uids, $title, $msg, 'matrimony_new_package', null);
    });
}

/* ---------- a message from the admin ---------- */

/* $audience: all | approved | pending. Returns how many profiles it is for. */
function pl_mat_team_message(int $noticeId, int $cid, string $title, string $message, string $audience, bool $email): int {
    $ids = array_column(rows('SELECT id FROM matrimony_profiles WHERE community_id=? AND (user_id IS NOT NULL OR COALESCE(email,\'\')<>\'\')' . ($audience === 'all' ? '' : ' AND status=?'), $audience === 'all' ? [$cid] : [$cid, $audience]), 'id');
    pl_mat_later(function () use ($ids, $noticeId, $title, $message, $email) {
        $uids = [];
        foreach ($ids as $id) if (($p = pl_mat_email_profile((int)$id)) && pl_mat_alert($p, 'matrimony_team_message', 'team:' . $noticeId, $title, $message, ['push' => false, 'email' => $email ? [] : false])['site'] === 'sent') $uids[] = (int)$p['user_id'];
        pl_mat_push_many($uids, $title, $message, 'matrimony_team_message', null);
    });
    return count($ids);
}

/* ---------- background work ---------- */

/* once a day: memberships that end in 7 days, in 1 day, or have ended (unless a later one is already bought) */
function pl_mat_daily(bool $force = false): void {
    $today = date('Y-m-d');
    if (!$force && (string)pl_setting('mat_daily_run') === $today) return;
    pl_setting_set('mat_daily_run', $today);
    $now = date('Y-m-d H:i:s');
    foreach (rows("SELECT up.*, p.name FROM user_packages up LEFT JOIN packages p ON p.id=up.package_id WHERE up.module_key='matrimony' AND up.status IN ('active','expired') AND up.expires_at BETWEEN ? AND ?
        AND NOT EXISTS (SELECT 1 FROM user_packages n WHERE n.user_id=up.user_id AND n.module_key='matrimony' AND n.status='active' AND n.expires_at>up.expires_at)",
        [date('Y-m-d H:i:s', strtotime('-3 days')), date('Y-m-d 23:59:59', strtotime('+7 days'))]) as $up) {
        if ($up['expires_at'] <= $now) { pl_mat_membership($up, 'ended'); continue; }
        if ($up['starts_at'] > date('Y-m-d H:i:s', strtotime('-1 day'))) continue; // bought just now
        pl_mat_membership($up, 'ending', (int)round((strtotime(substr($up['expires_at'], 0, 10)) - strtotime($today)) / 86400));
    }
    // the log stays; the text of old emails is cleared so the table does not keep growing
    db()->exec("UPDATE mat_email_log SET body=NULL WHERE body IS NOT NULL AND status='sent' AND created_at < NOW() - INTERVAL 90 DAY LIMIT 5000");
}

/* waiting emails, daily reminders and approved profiles that were not announced yet (also used by the cron job) */
function pl_mat_background(int $emails = 20): array {
    pl_mat_daily();
    foreach (array_column(rows("SELECT id FROM matrimony_profiles WHERE status='approved' AND is_active=1 AND announced_at IS NULL ORDER BY id LIMIT 3"), 'id') as $id) pl_mat_announce((int)$id);
    db()->exec("UPDATE mat_email_log SET status='failed', error='Stopped while sending' WHERE status='sending' AND created_at < NOW() - INTERVAL 1 HOUR");
    return $emails > 0 ? pl_mat_email_process($emails) : ['sent' => 0, 'failed' => 0];
}

/* at most once a minute, after a normal page has been delivered: no cron job is needed */
function pl_mat_tick(): void {
    if (PHP_SAPI === 'cli') return;
    $f = sys_get_temp_dir() . '/pl_mat_tick_' . md5(__DIR__);
    if (@filemtime($f) > time() - 60 || !@touch($f)) return;
    pl_mat_later(fn() => pl_mat_background(0));
}
