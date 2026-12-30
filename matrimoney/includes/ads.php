<?php
// Events & Advertisements: posting fees, ad packages, expiry, renewal and the homepage banner.
// Advertisement: one package (1 / 3 / 6 / 12 months). Event: a fee for each day. Order: payment, admin approval, live.
// The prices are ordinary packages (Admin > Packages, module Advertisements / Events). API actions: includes/ext/post_fees_api.php

pl_need_column('advertisements', 'video_link', 'VARCHAR(500) NULL');
pl_need_column('advertisements', 'video_file', 'VARCHAR(500) NULL');
pl_need_column('advertisements', 'whatsapp', 'VARCHAR(30) NULL');
pl_need_column('advertisements', 'address', 'TEXT NULL');
pl_need_column('advertisements', 'renewed_at', 'DATETIME NULL');
pl_need_column('advertisements', 'expiry_notice', 'INT NULL');
pl_need_column('events', 'payment_status', "VARCHAR(60) NULL DEFAULT 'not_required'");
pl_need_column('events', 'paid_days', 'INT NULL');
pl_need_column('events', 'video_link', 'VARCHAR(500) NULL');
pl_need_column('events', 'video_file', 'VARCHAR(500) NULL');
// 1 = visitors see the organiser's contact details too. Older events were posted for members only and stay that way until they are saved again.
pl_need_column('events', 'contact_public', 'TINYINT NOT NULL DEFAULT 0');
foreach (['advertisements', 'events'] as $__t) {
    pl_need_column($__t, 'paid_txn_id', 'INT NULL');
    pl_need_column($__t, 'rejection_reason', 'VARCHAR(500) NULL');
}
unset($__t);
pl_need_column('transactions', 'qty', 'INT NOT NULL DEFAULT 1');

$GLOBALS['PL_SETTINGS']['ads_fee_enabled'] = ['Advertisements: members pay for a package (Admin > Packages, module Advertisements) before an ad is published', 1, 'bool'];
$GLOBALS['PL_SETTINGS']['event_fee_enabled'] = ['Events: members pay the posting fee for each day (Admin > Packages, module Events) before an event is published', 1, 'bool'];
$GLOBALS['PL_SETTINGS']['ads_banner_seconds'] = ['Advertisement banner: seconds before the next ad', 5, 'int'];
$GLOBALS['PL_SETTINGS']['ads_photo_mb'] = ['Events & Advertisements: largest photo (MB)', 15, 'int'];
$GLOBALS['PL_SETTINGS']['ads_video_mb'] = ['Events & Advertisements: largest video (MB)', 30, 'int'];

$GLOBALS['PL_SETTINGS']['posts_delete_days'] = ['Events & Advertisements: days a finished post is kept before it is deleted for good, with its photos and videos (0 = no waiting)', 7, 'int'];

const PL_ADS_PACKAGES = [['1 Month', 199, 30], ['3 Months', 399, 90], ['6 Months', 699, 180], ['12 Months', 1299, 365]];
const PL_EVENT_FEE = 100;
const PL_EVENT_MAX_DAYS = 31;
const PL_EVENT_TYPES = ['Birthday Celebrations', 'Marriage Anniversaries', 'Wedding Invitations', 'Family Functions', 'Live Streaming Events', 'Other Celebrations and Events'];
const PL_AD_TYPES = ['Hospitals & Clinics', 'Organizations & Associations']; // added to the shop, business and education categories already there
const PL_ADS_REMIND = [7, 1]; // days before the end date

/* ---------- packages and fees ---------- */

function pl_ads_packages(): array {
    return rows("SELECT * FROM packages WHERE module_key='ads' AND is_active=1 AND visibility_type='global' AND price>0 AND validity_days>0 ORDER BY sort_order, price");
}
function pl_event_fee(): ?array {
    return rows("SELECT * FROM packages WHERE module_key='events' AND is_active=1 AND visibility_type='global' AND price>0 ORDER BY sort_order, id LIMIT 1")[0] ?? null;
}
/* the fee is collected only while Razorpay is set up */
function pl_ads_fee_on(string $kind): bool {
    if (!pl_rzp_ready() || !pl_setting($kind === 'ad' ? 'ads_fee_enabled' : 'event_fee_enabled')) return false;
    return $kind === 'ad' ? (bool)pl_ads_packages() : (bool)pl_event_fee();
}
/* no fee being collected: ads run for the shortest package, so a year is never given away */
function pl_ads_pick_package(int $id): ?array {
    $list = pl_ads_packages();
    if (!pl_ads_fee_on('ad')) { usort($list, fn($a, $b) => $a['validity_days'] <=> $b['validity_days']); return $list[0] ?? null; }
    foreach ($list as $p) if ((int)$p['id'] === $id) return $p;
    return null;
}
function pl_ads_package_out(array $p): array {
    return ['id' => (int)$p['id'], 'name' => $p['name'], 'price' => (float)$p['price'], 'validity_days' => (int)$p['validity_days'], 'description' => $p['description'],
        'features' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$p['features']))))];
}

function pl_event_days(?string $from, ?string $to): int {
    if (!$from) return 1;
    $d = $to && $to > $from ? (int)round((strtotime($to) - strtotime($from)) / 86400) + 1 : 1;
    return max(1, $d);
}
/* days of this event that are not paid yet */
function pl_event_due_days(array $r): int {
    return $r['paid_days'] === null && ($r['payment_status'] ?? '') !== 'pending' ? 0 : max(0, pl_event_days($r['event_date'], $r['end_date']) - (int)$r['paid_days']);
}

/* what one payment for this ad / event costs right now; checked on the server for every order */
function pl_ads_charge(array $pk, string $kind, array $r): array {
    if ($kind === 'event') {
        $days = pl_event_due_days($r);
        if (!$days) return ['error' => 'The fee for this event is already paid.', 'code' => 'ALREADY_PAID', '_code' => 409];
        return ['qty' => $days, 'amount' => round((float)$pk['price'] * $days, 2), 'name' => $pk['name'] . ' (' . $days . ' day' . ($days === 1 ? '' : 's') . ')'];
    }
    // a draft waiting for its first payment, or a live / expired ad being renewed
    if ($r['payment_status'] !== 'pending' && !pl_ads_can_renew($r)) return ['error' => 'This advertisement is already paid.', 'code' => 'ALREADY_PAID', '_code' => 409];
    return ['qty' => 1, 'amount' => (float)$pk['price'], 'name' => 'Advertisement: ' . $pk['name']];
}
function pl_ads_can_renew(array $r): bool { return in_array($r['status'], ['approved', 'expired'], true) && (int)$r['is_active'] === 1 && !empty($r['end_date']); }

/* everything the app or the pay page needs to start the payment */
function pl_ads_pay_info(string $kind, array $r): array {
    $pk = $kind === 'event' ? pl_event_fee() : (rows('SELECT * FROM packages WHERE id=?', [(int)$r['package_id']])[0] ?? null);
    $days = $kind === 'event' ? pl_event_due_days($r) : null;
    return ['package_id' => (int)($pk['id'] ?? 0), 'package' => $pk['name'] ?? null, 'amount' => (float)($pk['price'] ?? 0) * ($days ?? 1), 'days' => $days,
        'ref_entity' => $kind, 'ref_id' => (int)$r['id'], 'pay_url' => '/peoplelink/first/events-ads/pay-post.php?kind=' . $kind . '&id=' . (int)$r['id']];
}

/* called from pl_activate_package once a payment is verified (app, website or webhook) */
function pl_ads_paid(array $t): void {
    $kind = (string)$t['ref_entity']; $E = pl_entity($kind);
    $r = pl_entity_row($E, (int)$t['ref_id']);
    if (!$r) return;
    $id = (int)$r['id']; $uid = (int)$r['user_id']; $cid = $r['community_id'] ? (int)$r['community_id'] : null;
    if ($kind === 'ad' && pl_ads_can_renew($r)) { pl_ads_extend($r, (int)$t['package_id'], (int)$t['id']); return; }
    $set = ['payment_status' => 'paid', 'paid_txn_id' => (int)$t['id']];
    if ($kind === 'ad') {
        $set['package_id'] = (int)$t['package_id'];
        $set['end_date'] = pl_ads_end($r['start_date'] ?: date('Y-m-d'), pl_ads_days((int)$t['package_id']));
    } else {
        $set['paid_days'] = (int)$r['paid_days'] + max(1, (int)$t['qty']);
        // days added to the event after the order was made are still to be paid
        if (pl_event_due_days($set + $r)) $set['payment_status'] = 'pending';
    }
    if ($r['status'] === 'draft' && $set['payment_status'] === 'paid') $set['status'] = 'pending';
    db()->prepare("UPDATE {$E['table']} SET " . implode(',', array_map(fn($k) => "$k=?", array_keys($set))) . ' WHERE id=?')->execute([...array_values($set), $id]);
    if (($set['status'] ?? '') !== 'pending') return;
    $what = $kind === 'ad' ? 'advertisement' : 'event';
    admin_notify($kind === 'ad' ? 'business' : 'event', 'New ' . $what . ' waiting for approval', pl_an_user_name($uid) . ' paid for “' . $r['title'] . '”.', 'admin/manage.php?e=' . $kind . '&view=' . $id, $cid, $kind, $id);
    pl_notify_user($uid, $cid, ucfirst($what) . ' sent for approval', 'Payment received for “' . $r['title'] . '”. It goes live once the admin approves it.', 'approval', $E['table'], $id);
}

/* ---------- ad dates ---------- */

function pl_ads_days(int $packageId): int { return max(1, (int)(rows('SELECT validity_days FROM packages WHERE id=?', [$packageId])[0]['validity_days'] ?? 30)); }
function pl_ads_end(string $start, int $days): string { return date('Y-m-d', strtotime($start . ' +' . ($days - 1) . ' days')); }

/* first approval after the chosen start date: the full period starts today, so no paid day is lost */
function pl_ads_window(array $r): array {
    if (!empty($r['approved_by']) || empty($r['package_id']) || empty($r['user_id'])) return [];
    $start = max((string)$r['start_date'], date('Y-m-d'));
    return ['start_date' => $start, 'end_date' => pl_ads_end($start, pl_ads_days((int)$r['package_id']))];
}

/* renewal: a running ad continues after its last day, an expired one starts again today */
function pl_ads_extend(array $r, int $packageId, ?int $txnId): string {
    $today = date('Y-m-d'); $running = $r['status'] === 'approved' && $r['end_date'] >= $today;
    $end = pl_ads_end($running ? date('Y-m-d', strtotime($r['end_date'] . ' +1 day')) : $today, pl_ads_days($packageId));
    db()->prepare("UPDATE advertisements SET status='approved', start_date=?, end_date=?, package_id=?, renewed_at=NOW(), expiry_notice=NULL, payment_status=?, paid_txn_id=COALESCE(?, paid_txn_id) WHERE id=?")
        ->execute([$running ? $r['start_date'] : $today, $end, $packageId, $txnId ? 'paid' : $r['payment_status'], $txnId, (int)$r['id']]);
    pl_audit('ad:renewed', 'ad', (int)$r['id'], (string)$r['title'], $r['community_id'] ? (int)$r['community_id'] : null, (string)$r['end_date'], $end);
    pl_notify_user((int)$r['user_id'], $r['community_id'] ? (int)$r['community_id'] : null, 'Advertisement renewed', '“' . $r['title'] . '” is live until ' . date('d M Y', strtotime($end)) . '.', 'ad_expiry', 'advertisements', (int)$r['id']);
    return $end;
}

/* expiry reminders and switching off finished ads; the first visit of the day runs it, or cron */
function pl_ads_daily(bool $force = false): void {
    try {
        $today = date('Y-m-d');
        if (!$force && (string)pl_setting('ads_daily_run') === $today) return;
        pl_setting_set('ads_daily_run', $today);
        foreach (rows("SELECT id, user_id, community_id, title, end_date FROM advertisements WHERE status='approved' AND is_active=1 AND user_id IS NOT NULL AND end_date BETWEEN ? AND ? + INTERVAL ? DAY", [$today, $today, max(PL_ADS_REMIND)]) as $r) {
            $left = (int)round((strtotime($r['end_date']) - strtotime($today)) / 86400);
            $step = min(array_filter(PL_ADS_REMIND, fn($d) => $left <= $d));
            $q = db()->prepare('UPDATE advertisements SET expiry_notice=?, updated_at=updated_at WHERE id=? AND (expiry_notice IS NULL OR expiry_notice>?)');
            $q->execute([$step, (int)$r['id'], $step]);
            if ($q->rowCount()) pl_notify_user((int)$r['user_id'], $r['community_id'] ? (int)$r['community_id'] : null, 'Advertisement ending soon',
                '“' . $r['title'] . '” ends ' . ($left === 0 ? 'today' : ($left === 1 ? 'tomorrow' : 'on ' . date('d M Y', strtotime($r['end_date'])))) . '. Renew it to keep it on the homepage.', 'ad_expiry', 'advertisements', (int)$r['id']);
        }
        foreach (rows("SELECT id, user_id, community_id, title, end_date FROM advertisements WHERE status='approved' AND end_date < ?", [$today]) as $r) {
            $q = db()->prepare("UPDATE advertisements SET status='expired' WHERE id=? AND status='approved'");
            $q->execute([(int)$r['id']]);
            if ($q->rowCount() && $r['user_id']) pl_notify_user((int)$r['user_id'], $r['community_id'] ? (int)$r['community_id'] : null, 'Advertisement expired', '“' . $r['title'] . '” has ended and is no longer shown. Renew it before ' . date('d M Y', strtotime(pl_post_delete_on($r['end_date']))) . ', when it is deleted.', 'ad_expiry', 'advertisements', (int)$r['id']);
        }
        foreach (rows("SELECT id, user_id, community_id, title, COALESCE(end_date, event_date) ends FROM events WHERE status='approved' AND COALESCE(end_date, event_date) < ?", [$today]) as $r) {
            $q = db()->prepare("UPDATE events SET status='expired' WHERE id=? AND status='approved'");
            $q->execute([(int)$r['id']]);
            if ($q->rowCount() && $r['user_id']) pl_notify_user((int)$r['user_id'], $r['community_id'] ? (int)$r['community_id'] : null, 'Event finished', '“' . $r['title'] . '” is over and is no longer shown. It is deleted on ' . date('d M Y', strtotime(pl_post_delete_on($r['ends']))) . '. Download the attendee list before then if you need it.', 'ad_expiry', 'events', (int)$r['id']);
        }
        pl_posts_cleanup();
        pl_publish_due(); // ads that start today are announced today
    } catch (Throwable $e) { error_log('PL ads daily: ' . $e->getMessage()); }
}

/* ---------- deleting finished posts ---------- */

/* the day clean-up was switched on: posts that were already over by then still get the full waiting time */
function pl_posts_cleanup_since(): string {
    static $d = null;
    if ($d === null && ($d = (string)pl_setting('posts_cleanup_since')) === '') pl_setting_set('posts_cleanup_since', $d = date('Y-m-d'));
    return $d;
}

/* the day a post with this last day is deleted */
function pl_post_delete_on(string $end): string {
    $n = max(0, (int)pl_setting('posts_delete_days'));
    return max(date('Y-m-d', strtotime($end . ' +' . ($n + 1) . ' days')), date('Y-m-d', strtotime(pl_posts_cleanup_since() . " +$n days")));
}

/* Finished events and ads, with their files and data. Never a live post, an ad waiting for the admin (its days start when it
   is approved), a paid post that was not published, or one with an open complaint. */
function pl_posts_cleanup(): void {
    $n = max(0, (int)pl_setting('posts_delete_days')); $today = date('Y-m-d');
    if ($today < date('Y-m-d', strtotime(pl_posts_cleanup_since() . " +$n days"))) return;
    foreach (['event' => ['COALESCE(t.end_date, t.event_date)', "'draft','rejected','pending'"], 'ad' => ['t.end_date', "'draft','rejected'"]] as $key => [$end, $unpaid]) {
        $E = pl_entity($key);
        foreach (rows("SELECT t.* FROM {$E['table']} t WHERE $end < ? - INTERVAL $n DAY AND (t.status='expired' OR (t.status IN ($unpaid) AND COALESCE(t.payment_status,'')<>'paid'))
            AND NOT EXISTS (SELECT 1 FROM content_reports c WHERE c.entity='{$E['table']}' AND c.entity_id=t.id AND c.status IN ('submitted','under_review')) ORDER BY t.id LIMIT 200", [$today]) as $r) {
            pl_entity_delete($E, (int)$r['id']);
            pl_audit('auto_delete', $key, (int)$r['id'], (string)$r['title'], $r['community_id'] ? (int)$r['community_id'] : null, $r['status']);
        }
    }
}

/* Called by pl_entity_delete: registrations, enquiries and notifications of an event or ad go with it.
   Payments and complaints stay. People registered for an event that has not taken place are told. */
function pl_post_forget(array $E, array $r): void {
    $k = [$E['table'], (int)$r['id']]; $going = [];
    if ($E['key'] === 'event' && $r['status'] === 'approved' && (int)$r['is_active'] && max((string)$r['event_date'], (string)$r['end_date']) >= date('Y-m-d'))
        $going = rows("SELECT DISTINCT user_id, community_id FROM enquiries WHERE entity=? AND entity_id=? AND kind='register' AND user_id IS NOT NULL", $k);
    db()->prepare("DELETE a FROM admin_notifications a JOIN enquiries q ON a.entity='enquiries' AND a.entity_id=q.id WHERE q.entity=? AND q.entity_id=?")->execute($k);
    db()->prepare('DELETE FROM admin_notifications WHERE entity IN (?,?) AND entity_id=?')->execute([$E['key'], ...$k]);
    db()->prepare('DELETE FROM enquiries WHERE entity=? AND entity_id=?')->execute($k);
    db()->prepare('DELETE v FROM notification_reads v JOIN user_notifications n ON n.id=v.notification_id WHERE n.entity=? AND n.entity_id=?')->execute($k);
    db()->prepare('DELETE FROM user_notifications WHERE entity=? AND entity_id=?')->execute($k);
    foreach ($going as $g) pl_notify_user((int)$g['user_id'], $g['community_id'] ? (int)$g['community_id'] : null, 'Event cancelled',
        '“' . $r['title'] . '” on ' . date('d M Y', strtotime($r['event_date'])) . ' was removed, so your registration is cancelled.', 'event');
}

/* ---------- banner and video ---------- */

/* live ads for the scrolling banner: featured first, the rest in a new order on every visit so each one gets its turn */
function pl_ads_banner(int $cid, ?int $uid, int $n = 12): array {
    pl_ads_daily();
    $E = pl_entity('ad'); $a = []; $w = pl_ent_where($E, $cid, $a);
    $list = rows("SELECT t.* FROM advertisements t WHERE $w ORDER BY t.is_featured DESC, RAND() LIMIT " . max(1, min(20, $n)), $a);
    $covers = pl_ent_covers($E, array_column($list, 'id'));
    return array_map(function ($r) use ($E, $uid, $covers) { $r['_cover'] = $covers[$r['id']] ?? null; return pl_ent_out($E, $r, $uid); }, $list);
}

/* Addresses that share an event or ad page. Instagram and YouTube have none: there the link is copied and pasted. */
function pl_share_links(bool $ad, int $id, string $title): array {
    $url = FRONTEND_URL . 'events-ads/event-ad-details.php?type=' . ($ad ? 'ad' : 'event') . '&id=' . $id; $u = rawurlencode($url);
    return ['url' => $url, 'facebook' => "https://www.facebook.com/sharer/sharer.php?u=$u", 'linkedin' => "https://www.linkedin.com/sharing/share-offsite/?url=$u",
        'x' => "https://x.com/intent/tweet?url=$u&text=" . rawurlencode($title)];
}

/* YouTube link => address for the player; other links open in a new tab */
function pl_video_embed(?string $url): ?string {
    if ($url && preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|live/|embed/)|youtu\.be/)([\w-]{11})~', $url, $m)) return 'https://www.youtube-nocookie.com/embed/' . $m[1];
    return null;
}

function pl_store_video(array $f, string $sub): array {
    $mb = max(1, (int)pl_setting('ads_video_mb')); $types = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mp4'];
    $msg = "Video must be MP4 or WebM up to $mb MB.";
    if (($f['error'] ?? 4) !== UPLOAD_ERR_OK || $f['size'] > $mb * 1048576 || !is_uploaded_file($f['tmp_name'])) return ['error' => $msg];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($types[$mime])) return ['error' => $msg];
    $dir = PL_FILES_DIR . $sub . '/';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return ['error' => 'Upload folder is not writable.'];
    $name = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $types[$mime];
    return move_uploaded_file($f['tmp_name'], $dir . $name) ? ['url' => PL_FILES_URL . $sub . '/' . $name] : ['error' => 'Could not save the video.'];
}
