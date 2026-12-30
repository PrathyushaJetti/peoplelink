<?php
// App API: platform config for the app, and read-only admin endpoints (each checks the admin's role).

pl_action('app_config', fn($x) => ['app_name' => pl_setting('app_name') ?: 'PeopleLink', 'logo' => pl_logo_url(), 'play_store_url' => pl_app_links()['android'] ?: null, 'app_store_url' => pl_app_links()['ios'] ?: null, 'support_email' => pl_setting('support_email') ?: null, 'support_mobile' => pl_setting('support_mobile') ?: null,
    'maintenance' => (bool)pl_setting('maintenance_mode'), 'maintenance_message' => pl_setting('maintenance_mode') ? pl_setting('maintenance_message') : null,
    'device_limit' => pl_device_limit(), 'max_upload_mb' => pl_setting('max_upload_mb'), 'per_page' => pl_setting('default_per_page') ?: 20,
    'modules' => array_map(fn($k, $l) => ['module' => $k, 'label' => $l, 'enabled' => pl_module_enabled($k, $x['cid'] ?: null)], array_keys(PL_SITE_MODULES), PL_SITE_MODULES)], true, false);
pl_action_nocomm('app_config');

function pl_admin_api(string $area, callable $fn): callable {
    return function ($x) use ($area, $fn) {
        if (!pl_admin_role($x['user'])) return ['error' => 'Admin access is required.', 'code' => 'FORBIDDEN', '_code' => 403];
        if (!pl_admin_can($area, 'view', $x['user'])) return ['error' => 'Your admin role cannot view this.', 'code' => 'FORBIDDEN', '_code' => 403];
        $scope = pl_admin_communities($x['user']);
        $cf = ctype_digit((string)($_GET['community_id'] ?? '')) ? (int)$_GET['community_id'] : null;
        if ($scope && !in_array($cf, $scope, true)) $cf = $scope[0];
        return $fn($x, $cf);
    };
}
$__cw = fn(?int $cf, string $col = 'community_id') => $cf ? " AND $col=" . $cf : '';

pl_action('admin_dashboard', pl_admin_api('dashboard', fn($x, $cf) => ['counts' => pl_admin_dashboard($cf), 'community_id' => $cf]), false, false);

pl_action('admin_communities', pl_admin_api('communities', function ($x, $cf) {
    $q = trim((string)($_GET['q'] ?? ''));
    return ['communities' => array_map(fn($c) => ['id' => (int)$c['id'], 'name' => $c['name'], 'slug' => $c['slug'], 'status' => $c['is_active'] ? 'active' : 'inactive',
        'display_order' => (int)$c['sort_order'], 'members' => (int)$c['n'], 'modules_disabled' => array_values(array_filter(explode(',', (string)$c['modules_disabled'])))],
        rows('SELECT c.*, (SELECT COUNT(*) FROM users u WHERE u.community_id=c.id) n FROM communities c WHERE 1=1' . ($q !== '' ? ' AND c.name LIKE ?' : '') . ($cf ? ' AND c.id=' . $cf : '') . ' ORDER BY c.sort_order, c.name', $q !== '' ? ["%$q%"] : []))];
}), false, false);

pl_action('admin_users', pl_admin_api('users', function ($x, $cf) use ($__cw) {
    $w = "role='member'" . $__cw($cf); $a = [];
    if (($q = trim((string)($_GET['q'] ?? ''))) !== '') { $w .= ' AND (name LIKE ? OR email LIKE ? OR phone LIKE ?)'; array_push($a, "%$q%", "%$q%", "%$q%"); }
    if (in_array($_GET['status'] ?? '', ['active', 'inactive', 'suspended', 'blocked', 'deactivated', 'deletion_requested', 'deleted'], true)) { $w .= " AND COALESCE(status,'active')=?"; $a[] = $_GET['status']; }
    [$page, $per] = pl_api_page();
    return ['users' => rows("SELECT id, name, email, phone, community_id, COALESCE(status,'active') status, city, created_at, last_login_at, delete_requested_at,
        (SELECT COUNT(*) FROM user_sessions s WHERE s.user_id=users.id AND s.revoked_at IS NULL AND s.last_seen_at > (NOW() - INTERVAL ' . pl_session_window() . ' SECOND)) active_devices FROM users WHERE $w ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $a),
        'total' => (int)scalar("SELECT COUNT(*) FROM users WHERE $w", $a), 'page' => $page];
}), false, false);

pl_action('admin_roles', pl_admin_api('admins', fn($x, $cf) => ['roles' => PL_ADMIN_ROLES,
    'admins' => array_map(fn($u) => ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => pl_admin_role($u + ['role' => 'admin']),
        'communities' => array_values(array_filter(array_map('intval', explode(',', (string)$u['admin_communities']))))], rows("SELECT id, name, email, admin_role, admin_communities FROM users WHERE role='admin' ORDER BY name"))]), false, false);
pl_action('admin_permissions', pl_admin_api('dashboard', fn($x, $cf) => ['areas' => PL_ADMIN_AREAS, 'permissions' => PL_ADMIN_PERMS, 'role_permissions' => pl_admin_perms(),
    'my_role' => pl_admin_role($x['user']), 'my_communities' => pl_admin_communities($x['user'])]), false, false);

pl_action('admin_pending_approvals', pl_admin_api('content', function ($x, $cf) use ($__cw) {
    $out = [['module' => 'matrimony_profiles', 'label' => 'Matrimony profiles', 'pending' => (int)scalar("SELECT COUNT(*) FROM matrimony_profiles WHERE status='pending'" . $__cw($cf)), 'admin_url' => 'matrimony/profiles.php?status=pending'],
        ['module' => 'matrimony_photos', 'label' => 'Matrimony photos', 'pending' => (int)scalar("SELECT COUNT(*) FROM matrimony_photos ph JOIN matrimony_profiles p ON p.id=ph.profile_id WHERE ph.status='pending'" . $__cw($cf, 'p.community_id')), 'admin_url' => 'matrimony/photo-approval.php']];
    foreach (['mp_listing', 'directory', 'job', 'event', 'ad', 'support', 'member', 'family'] as $k) {
        $E = pl_entity($k);
        $items = rows("SELECT id, {$E['title']} title, community_id, created_at FROM {$E['table']} WHERE {$E['status_col']}='pending'" . $__cw($cf) . ' ORDER BY id LIMIT 20');
        $out[] = ['module' => $k, 'label' => $E['plural'], 'pending' => (int)scalar("SELECT COUNT(*) FROM {$E['table']} WHERE {$E['status_col']}='pending'" . $__cw($cf)),
            'admin_url' => 'admin/manage.php?e=' . $k . '&status=pending', 'items' => array_map(fn($r) => $r + ['admin_url' => 'admin/manage.php?e=' . $k . '&view=' . $r['id']], $items)];
    }
    return ['approvals' => $out];
}), false, false);

pl_action('admin_master_data', pl_admin_api('master_data', function ($x, $cf) {
    $field = (string)($_GET['field'] ?? '');
    if ($field === '') return ['fields' => array_map(fn($k, $d) => ['field' => $k, 'label' => $d[0]], array_keys(PL_MASTER_FIELDS), PL_MASTER_FIELDS),
        'category_modules' => ['jobs', 'marketplace', 'directory', 'support', 'events', 'ads']];
    if (!isset(PL_MASTER_FIELDS[$field])) return ['error' => 'Unknown list.', 'code' => 'NOT_FOUND', '_code' => 404];
    return ['field' => $field, 'values' => rows("SELECT id, value, parent_id, status FROM master_values WHERE field_key=? ORDER BY value LIMIT 2000", [$field])];
}), false, false);

pl_action('admin_module_settings', pl_admin_api('settings', fn($x, $cf) => ['modules' => PL_SITE_MODULES,
    'disabled_everywhere' => array_values(array_filter(explode(',', (string)pl_setting('modules_disabled')))),
    'by_community' => array_map(fn($c) => ['community_id' => (int)$c['id'], 'name' => $c['name'], 'disabled' => array_values(array_filter(explode(',', (string)$c['modules_disabled'])))],
        rows('SELECT id, name, modules_disabled FROM communities WHERE is_active=1' . ($cf ? ' AND id=' . $cf : '') . ' ORDER BY sort_order, name'))]), false, false);

pl_action('admin_platform_settings', pl_admin_api('settings', function ($x, $cf) {
    $out = [];
    foreach ($GLOBALS['PL_SETTINGS'] as $k => [$label, $def, $type]) $out[] = ['key' => $k, 'label' => $label, 'type' => $type, 'value' => pl_setting($k)];
    return ['settings' => $out];
}), false, false);

pl_action('admin_reports', pl_admin_api('analytics', fn($x, $cf) => ['counts' => pl_admin_dashboard($cf),
    'users_by_community' => rows("SELECT c.id, c.name, COUNT(u.id) users FROM communities c LEFT JOIN users u ON u.community_id=c.id AND u.role='member' WHERE c.is_active=1" . ($cf ? ' AND c.id=' . $cf : '') . ' GROUP BY c.id ORDER BY users DESC'),
    'registrations_by_month' => rows("SELECT DATE_FORMAT(created_at,'%Y-%m') month, COUNT(*) registrations FROM users WHERE role='member' AND created_at >= NOW() - INTERVAL 12 MONTH" . ($cf ? ' AND community_id=' . $cf : '') . ' GROUP BY month ORDER BY month'),
    'payments' => rows('SELECT module_key module, status, COUNT(*) payments, COALESCE(SUM(amount),0) amount FROM transactions WHERE 1=1' . ($cf ? ' AND community_id=' . $cf : '') . ' GROUP BY module_key, status'),
    'reported_content' => rows('SELECT module, status, COUNT(*) reports FROM content_reports WHERE 1=1' . ($cf ? ' AND community_id=' . $cf : '') . ' GROUP BY module, status')]), false, false);

pl_action('admin_audit_logs', pl_admin_api('audit', function ($x, $cf) use ($__cw) {
    $w = '1=1' . $__cw($cf); $a = [];
    if (($_GET['module'] ?? '') !== '') { $w .= ' AND module=?'; $a[] = (string)$_GET['module']; }
    if (ctype_digit((string)($_GET['admin_id'] ?? ''))) { $w .= ' AND user_id=?'; $a[] = (int)$_GET['admin_id']; }
    [$page, $per] = pl_api_page();
    return ['logs' => array_map(fn($l) => ['id' => (int)$l['id'], 'admin_id' => $l['user_id'] ? (int)$l['user_id'] : null, 'action' => $l['action'], 'module' => $l['module'], 'record' => $l['entity'],
        'record_id' => $l['entity_id'] ? (int)$l['entity_id'] : null, 'previous_status' => $l['prev_status'], 'new_status' => $l['new_status'], 'details' => $l['details'], 'created_at' => $l['created_at']],
        rows("SELECT * FROM audit_log WHERE $w ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $a)), 'page' => $page];
}), false, false);

foreach (['admin_dashboard', 'admin_communities', 'admin_users', 'admin_roles', 'admin_permissions', 'admin_pending_approvals', 'admin_master_data', 'admin_module_settings',
    'admin_platform_settings', 'admin_reports', 'admin_audit_logs'] as $__a) pl_action_nocomm($__a);
unset($__cw);
