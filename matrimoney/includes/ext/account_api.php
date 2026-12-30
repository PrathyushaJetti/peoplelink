<?php
// App API: User Profile / Account - profile, settings, privacy, password, devices (max active devices), deactivate, delete request, notifications.

/* on/off preferences kept in users.prefs besides push / sms / email (website settings page), default on */
const PL_ACCOUNT_FLAGS = ['community_updates', 'payment_updates', 'show_city', 'show_professional', 'show_matrimony', 'show_marketplace_contact', 'allow_contact_requests'];

function pl_account_out(array $u): array {
    $p = json_decode($u['prefs'] ?? '', true) ?: [];
    return ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'phone' => $u['phone'], 'role' => $u['role'],
        'gender' => $u['gender'] ?? null, 'dob' => $u['dob'] ?? null, 'city' => $u['city'] ?? null, 'state' => $u['state'] ?? null, 'country' => $u['country'] ?? null,
        'about' => $u['about'] ?? null, 'photo' => $u['photo'] ?? null, 'photo_thumbnail' => pl_thumb($u['photo'] ?? null),
        'community_id' => $u['community_id'] ? (int)$u['community_id'] : null, 'community_name' => pl_community_names()[$u['community_id']] ?? null,
        'account_status' => $u['status'] ?? 'active', 'phone_verified' => (bool)($u['phone_verified'] ?? 0), 'email_verified' => (bool)($u['email_verified'] ?? 0),
        'registered_at' => $u['created_at'], 'delete_requested' => !empty($u['delete_requested_at']),
        'settings' => ['push_enabled' => $p['push_enabled'] ?? true, 'sms_enabled' => $p['sms_enabled'] ?? true, 'email_enabled' => $p['email_enabled'] ?? true, 'language' => $p['language'] ?? 'en']
            + array_combine(PL_ACCOUNT_FLAGS, array_map(fn($k) => $p[$k] ?? true, PL_ACCOUNT_FLAGS))];
}

pl_action('account_profile', fn($x) => ['account' => pl_account_out($x['user']), 'member_profile_status' => pl_my_member($x['uid'], $x['cid'])['status'] ?? null], false, false);
pl_action_nocomm('account_profile');

pl_action('account_update', function ($x) {
    $u = $x['user']; $set = [];
    if (isset($_POST['name'])) { $n = mb_substr(trim((string)$_POST['name']), 0, 120); if ($n === '') return ['error' => 'Name is required.', 'code' => 'VALIDATION_ERROR']; $set['name'] = $n; }
    if (isset($_POST['phone'])) {
        $ph = preg_replace('/[^\d+]/', '', (string)$_POST['phone']);
        if ($ph !== '' && !preg_match('/^\+?\d{6,15}$/', $ph)) return ['error' => 'Enter a valid mobile number.', 'code' => 'VALIDATION_ERROR'];
        if ($ph !== (string)$u['phone']) { $set['phone'] = $ph; $set['phone_verified'] = 0; }
    }
    if (isset($_POST['gender'])) $set['gender'] = in_array($_POST['gender'], PL_GENDERS, true) ? $_POST['gender'] : null;
    if (isset($_POST['dob'])) $set['dob'] = ($ts = strtotime((string)$_POST['dob'])) ? date('Y-m-d', $ts) : null;
    foreach (['city' => 80, 'state' => 80, 'country' => 80, 'about' => 2000] as $k => $len) if (isset($_POST[$k])) $set[$k] = mb_substr(trim((string)$_POST[$k]), 0, $len);
    if (!empty($_FILES['photo']) && ($_FILES['photo']['error'] ?? 4) !== UPLOAD_ERR_NO_FILE) {
        $r = pl_profile_photo($u, $_FILES['photo']);
        if (!empty($r['error'])) return ['error' => $r['error'], 'code' => 'VALIDATION_ERROR'];
        $set['photo'] = $r['photo'];
    }
    if (!$set) return ['error' => 'Nothing to update.', 'code' => 'VALIDATION_ERROR'];
    db()->prepare('UPDATE users SET ' . implode(',', array_map(fn($k) => "$k=?", array_keys($set))) . ' WHERE id=?')->execute(array_merge(array_values($set), [$x['uid']]));
    // the member profile carries the same name; other members see a new name after approval
    $m = isset($set['name']) && $x['cid'] ? pl_my_member($x['uid'], $x['cid']) : null;
    if ($m && $m['full_name'] !== $set['name']) pl_entity_update(pl_entity('member'), (int)$m['id'], ['full_name' => $set['name'], 'status' => 'pending']);
    return ['message' => 'Profile updated.', 'account' => pl_account_out(rows('SELECT * FROM users WHERE id=?', [$x['uid']])[0])];
});
pl_action_nocomm('account_update');

// profile photo: send "photo" to upload or change it, or remove=1
pl_action('profile_photo_save', function ($x) {
    $file = $_FILES['photo'] ?? null; $has = $file && ($file['error'] ?? 4) !== UPLOAD_ERR_NO_FILE;
    if (!$has && empty($_POST['remove'])) return ['error' => 'Choose a photo.', 'code' => 'VALIDATION_ERROR'];
    $r = pl_profile_photo($x['user'], $has ? $file : null);
    if (!empty($r['error'])) return ['error' => $r['error'], 'code' => 'VALIDATION_ERROR'];
    return ['message' => !$r['photo'] ? 'Photo removed.' : ($r['pending'] ? 'Photo saved. Other members see it after the admin approves it.' : 'Photo saved.'),
        'photo' => $r['photo'], 'photo_thumbnail' => pl_thumb($r['photo']), 'waiting_for_approval' => $r['pending']];
});
pl_action_nocomm('profile_photo_save');

pl_action('account_settings', fn($x) => ['settings' => pl_account_out($x['user'])['settings']], false, false);
pl_action('account_settings_save', function ($x) {
    $p = json_decode($x['user']['prefs'] ?? '', true) ?: [];
    foreach (array_merge(['push_enabled', 'sms_enabled', 'email_enabled'], PL_ACCOUNT_FLAGS) as $k) if (isset($_POST[$k])) $p[$k] = in_array(strtolower((string)$_POST[$k]), ['1', 'true', 'yes', 'on'], true);
    if (isset($_POST['language'])) $p['language'] = mb_substr(preg_replace('/[^a-z\-]/i', '', (string)$_POST['language']), 0, 10);
    db()->prepare('UPDATE users SET prefs=? WHERE id=?')->execute([json_encode($p), $x['uid']]);
    if (isset($_POST['push_enabled']) && !$p['push_enabled']) db()->prepare('UPDATE device_tokens SET is_active=0 WHERE user_id=?')->execute([$x['uid']]);
    return ['message' => 'Settings saved.'];
});
foreach (['account_settings', 'account_settings_save'] as $__a) pl_action_nocomm($__a);
// account_privacy / account_privacy_save are aliases of privacy_settings(_save), see members_api.php

pl_action('account_change_password', function ($x) {
    $cur = (string)($_POST['current_password'] ?? ''); $new = (string)($_POST['new_password'] ?? $_POST['password'] ?? '');
    if (!password_verify($cur, (string)$x['user']['password_hash'])) return ['error' => 'Current password is wrong.', 'code' => 'INVALID_CREDENTIALS', '_code' => 401];
    if (strlen($new) < 6) return ['error' => 'New password must be at least 6 characters.', 'code' => 'VALIDATION_ERROR'];
    if (isset($_POST['confirm']) && $new !== (string)$_POST['confirm']) return ['error' => 'Passwords do not match.', 'code' => 'VALIDATION_ERROR'];
    db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $x['uid']]);
    $n = pl_revoke_all_sessions($x['uid'], true);
    pl_audit('user:password_changed', null, $x['uid'], 'by user');
    return ['message' => 'Password changed.' . ($n ? " Logged out of $n other device(s)." : '')];
});
pl_action_nocomm('account_change_password');

pl_action('account_devices', function ($x) {
    $me = pl_session_hash();
    return ['limit' => pl_device_limit(), 'devices' => array_map(fn($s) => ['id' => (int)$s['id'], 'device_name' => $s['device_name'], 'platform' => $s['platform'], 'ip' => $s['ip'],
        'logged_in_at' => $s['created_at'], 'last_seen_at' => $s['last_seen_at'], 'is_current' => $s['session_hash'] === $me], pl_active_sessions($x['uid']))];
}, false, false);
pl_action('account_logout_device', function ($x) {
    $id = (int)($_POST['id'] ?? $_POST['session_id'] ?? 0);
    $s = rows('SELECT session_hash FROM user_sessions WHERE id=? AND user_id=?', [$id, $x['uid']])[0] ?? null;
    if (!$s) return ['error' => 'Device not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    pl_revoke_session($id, $x['uid']);
    if ($s['session_hash'] === pl_session_hash()) pl_session_logout();
    return ['message' => 'Device logged out.'];
});
pl_action('account_logout_all', function ($x) {
    $all = in_array(strtolower((string)($_POST['include_current'] ?? '')), ['1', 'true', 'yes'], true);
    $n = pl_revoke_all_sessions($x['uid'], !$all);
    if ($all) pl_session_logout();
    return ['message' => $all ? 'Logged out of all devices.' : "Logged out of $n other device(s)."];
});
pl_action('account_deactivate', function ($x) {
    if (!password_verify((string)($_POST['password'] ?? ''), (string)$x['user']['password_hash'])) return ['error' => 'Password is wrong.', 'code' => 'INVALID_CREDENTIALS', '_code' => 401];
    db()->prepare("UPDATE users SET status='deactivated' WHERE id=?")->execute([$x['uid']]);
    pl_audit('user:deactivated', null, $x['uid'], 'by user');
    pl_revoke_all_sessions($x['uid']); pl_session_logout();
    return ['message' => 'Your account is deactivated. Log in again any time to reactivate it.'];
});
pl_action('account_delete_request', function ($x) {
    if (!password_verify((string)($_POST['password'] ?? ''), (string)$x['user']['password_hash'])) return ['error' => 'Password is wrong.', 'code' => 'INVALID_CREDENTIALS', '_code' => 401];
    pl_request_account_delete($x['uid'], (string)($_POST['reason'] ?? ''), $x['cid'] ?: null);
    return ['message' => 'Your account deletion request has been received. Our team will process it.'];
});
pl_action('account_delete_cancel', function ($x) {
    if (($x['user']['status'] ?? '') !== 'deletion_requested') return ['error' => 'There is no deletion request to cancel.', 'code' => 'VALIDATION_ERROR'];
    db()->prepare("UPDATE users SET status='active', delete_requested_at=NULL, delete_reason=NULL WHERE id=?")->execute([$x['uid']]);
    pl_audit('user:delete_cancelled', null, $x['uid'], 'by user');
    return ['message' => 'Your deletion request is cancelled.'];
});
pl_action_nocomm('account_delete_cancel');


/* Everything the member saved, newest first: matrimony profiles, jobs, marketplace, professionals, events, ads */
pl_action('saved_items_summary', function ($x) {
    $all = pl_saved_items($x['uid'], (int)$x['cid'], max(0, min(20, (int)($_GET['limit'] ?? 6))));
    return ['total' => array_sum(array_column($all, 'count')), 'sections' => $all];
}, false, false);

// names used in the app spec
foreach (['my_profile' => 'account_profile', 'account_details' => 'account_profile', 'change_password' => 'account_change_password', 'active_devices' => 'account_devices',
    'logout_device' => 'account_logout_device', 'logout_all_devices' => 'account_logout_all', 'notification_preferences' => 'account_settings',
    'update_notification_preferences' => 'account_settings_save', 'deactivate_account' => 'account_deactivate', 'delete_account_request' => 'account_delete_request'] as $__new => $__old)
    $GLOBALS['PL_ACTIONS'][$__new] = $GLOBALS['PL_ACTIONS'][$__old];
foreach (['account_devices', 'account_logout_device', 'account_logout_all', 'account_deactivate', 'account_delete_request'] as $__a) pl_action_nocomm($__a);

/* in-app notifications (personal + community broadcasts) */
pl_action('notifications', function ($x) {
    require_once dirname(__DIR__) . '/notifications.php';
    [$page, $per] = pl_api_page();
    $cat = (string)($_GET['category'] ?? $_POST['category'] ?? '');
    $d = pl_notif_list((int)$x['uid'], isset(pl_notif_categories()[$cat]) ? $cat : '', $page, $per, !empty($_GET['unread']) || !empty($_POST['unread']));
    return ['unread' => pl_notif_unread((int)$x['uid']), 'page' => $page, 'total' => $d['total'],
        'categories' => array_map(fn($k, $c) => ['key' => $k, 'label' => $c['label']], array_keys(pl_notif_categories()), pl_notif_categories()),
        'notifications' => array_map(fn($n) => ['id' => (int)$n['id'], 'title' => $n['title'], 'message' => $n['message'], 'type' => $n['type'], 'entity' => $n['entity'],
            'entity_id' => $n['entity_id'] ? (int)$n['entity_id'] : null, 'is_announcement' => $n['user_id'] === null, 'audience' => $n['user_id'] !== null ? 'personal' : ($n['community_id'] ? 'community' : 'global'), 'is_read' => $n['is_read_now'],
            'status' => $n['is_read_now'] ? 'read' : 'unread', 'module' => $n['module'] ?: pl_notif_module((string)$n['type'], $n['entity']),
            'delivery_status' => $n['delivery_status'] ?? 'sent', 'deep_link' => ['module' => $n['module'] ?: pl_notif_module((string)$n['type'], $n['entity']), 'entity' => $n['entity'],
                'id' => $n['entity_id'] ? (int)$n['entity_id'] : null, 'route' => $n['route'] ?: $n['link']],
            'created_at' => $n['created_at'], 'web_link' => $n['link']], $d['items'])];
}, false, false);
pl_action('notification_read', function ($x) {
    require_once dirname(__DIR__) . '/notifications.php';
    if (!empty($_POST['all'])) pl_notif_mark_read((int)$x['uid']);
    else pl_notif_mark_read((int)$x['uid'], (int)($_POST['id'] ?? 0));
    return ['message' => 'Marked as read.', 'unread' => pl_notif_unread((int)$x['uid'])];
});
pl_action('unread_notification_count', function ($x) {
    require_once dirname(__DIR__) . '/notifications.php';
    return ['unread' => pl_notif_unread((int)$x['uid'])];
}, false, false);
pl_action('mark_notification_read', function ($x) {
    require_once dirname(__DIR__) . '/notifications.php';
    if (!(int)($_POST['id'] ?? 0)) return ['error' => 'Notification id is required.', 'code' => 'VALIDATION_ERROR'];
    pl_notif_mark_read((int)$x['uid'], (int)$_POST['id']);
    return ['message' => 'Marked as read.', 'unread' => pl_notif_unread((int)$x['uid'])];
});
pl_action('mark_all_notifications_read', function ($x) {
    require_once dirname(__DIR__) . '/notifications.php';
    pl_notif_mark_read((int)$x['uid']);
    return ['message' => 'All notifications marked as read.', 'unread' => 0];
});
// push on/off per module, on top of the general push switch
pl_action('notification_module_preferences', function ($x) {
    $p = json_decode($x['user']['prefs'] ?? '', true) ?: [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        foreach (array_keys(PL_NOTIF_MODULES) as $m) if (isset($_POST[$m])) $p['notify_modules'][$m] = in_array(strtolower((string)$_POST[$m]), ['1', 'true', 'yes', 'on'], true);
        db()->prepare('UPDATE users SET prefs=? WHERE id=?')->execute([json_encode($p), $x['uid']]);
    }
    return ['modules' => array_map(fn($m, $l) => ['module' => $m, 'label' => $l, 'push' => ($p['notify_modules'][$m] ?? true) !== false], array_keys(PL_NOTIF_MODULES), PL_NOTIF_MODULES)];
}, false, false);
$GLOBALS['PL_ACTIONS']['notifications_list'] = $GLOBALS['PL_ACTIONS']['notifications'];
foreach (['notifications', 'notifications_list', 'notification_read', 'unread_notification_count', 'mark_notification_read', 'mark_all_notifications_read', 'notification_module_preferences'] as $__a) pl_action_nocomm($__a);
