<?php
// Admin roles and permissions. An admin without a role is a Super Admin (how every admin worked before roles).

pl_need_column('users', 'admin_role', 'VARCHAR(30) NULL');
pl_need_column('users', 'admin_communities', 'VARCHAR(255) NULL');

const PL_ADMIN_ROLES = ['super_admin' => 'Super Admin', 'community_admin' => 'Community Admin', 'content_admin' => 'Content Admin',
    'support_admin' => 'Support Admin', 'finance_admin' => 'Finance Admin', 'moderator' => 'Moderator'];
const PL_ADMIN_PERMS = ['view' => 'View', 'add' => 'Add', 'edit' => 'Edit', 'approve' => 'Approve', 'delete' => 'Delete', 'export' => 'Export'];
const PL_ADMIN_AREAS = ['dashboard' => 'Dashboard', 'communities' => 'Communities', 'users' => 'Users', 'content' => 'Modules & approvals', 'matrimony' => 'Matrimony',
    'payments' => 'Payments', 'moderation' => 'Reports & complaints', 'notifications' => 'Notifications', 'master_data' => 'Master data', 'analytics' => 'Analytics & exports',
    'settings' => 'Platform settings', 'audit' => 'Audit log', 'admins' => 'Admins & roles'];

// starting permissions per role; Super Admin can change them in Admins & Roles
function pl_admin_default_perms(): array {
    $all = array_keys(PL_ADMIN_PERMS); $v = ['view'];
    $grant = fn(array $areas, array $perms) => array_fill_keys($areas, $perms);
    return [
        'community_admin' => $grant(['dashboard', 'audit'], $v) + $grant(['communities', 'users', 'content', 'matrimony', 'moderation', 'notifications'], ['view', 'add', 'edit', 'approve', 'export'])
            + $grant(['payments', 'analytics', 'master_data'], ['view', 'export']),
        'content_admin' => $grant(['dashboard'], $v) + $grant(['content', 'matrimony', 'communities'], ['view', 'add', 'edit', 'approve']) + $grant(['master_data'], ['view', 'add', 'edit']),
        'support_admin' => $grant(['dashboard'], $v) + $grant(['users'], ['view', 'edit']) + $grant(['moderation'], ['view', 'edit', 'approve']) + $grant(['notifications'], ['view', 'add']) + $grant(['content'], $v),
        'finance_admin' => $grant(['dashboard'], $v) + $grant(['payments', 'analytics'], ['view', 'edit', 'export']) + $grant(['users'], $v),
        'moderator' => $grant(['dashboard'], $v) + $grant(['content', 'matrimony'], ['view', 'approve']) + $grant(['moderation'], ['view', 'edit', 'approve']),
    ] + ['super_admin' => $grant(array_keys(PL_ADMIN_AREAS), $all)];
}

function pl_admin_perms(): array {
    static $p = null;
    if ($p !== null) return $p;
    $p = pl_admin_default_perms();
    try { $saved = json_decode((string)(rows("SELECT v FROM settings WHERE k='admin_permissions'")[0]['v'] ?? ''), true); } catch (Throwable $e) { $saved = null; }
    if (is_array($saved)) foreach ($saved as $role => $areas) if ($role !== 'super_admin' && isset(PL_ADMIN_ROLES[$role]) && is_array($areas)) $p[$role] = $areas;
    return $p;
}

function pl_admin_role(?array $u): ?string {
    if (!$u || ($u['role'] ?? '') !== 'admin') return null;
    return isset(PL_ADMIN_ROLES[$u['admin_role'] ?? '']) ? $u['admin_role'] : 'super_admin';
}

function pl_admin_can(string $area, string $perm = 'view', ?array $u = null): bool {
    $role = pl_admin_role($u ?? current_user());
    if (!$role) return false;
    if ($role === 'super_admin') return true;
    return in_array($perm, (array)(pl_admin_perms()[$role][$area] ?? []), true);
}

// community ids a scoped admin may manage; [] = every community
function pl_admin_communities(?array $u): array {
    if (pl_admin_role($u) === 'super_admin') return [];
    return array_values(array_filter(array_map('intval', explode(',', (string)($u['admin_communities'] ?? '')))));
}

// which area an admin page belongs to (path relative to the dashboard root)
function pl_admin_area(string $path): string {
    static $map = ['admin/overview.php' => 'dashboard', 'admin/activity.php' => 'dashboard', 'admin/notify-feed.php' => 'dashboard', 'dashboard.php' => 'dashboard',
        'matrimony/communities.php' => 'communities', 'admin/users.php' => 'users', 'admin/admins.php' => 'admins',
        'admin/transactions.php' => 'payments', 'admin/payment-reports.php' => 'payments', 'admin/ads-reports.php' => 'payments', 'matrimony/payments.php' => 'payments', 'matrimony/packages.php' => 'payments',
        'admin/abuse-reports.php' => 'moderation', 'matrimony/reports-profiles.php' => 'moderation', 'matrimony/support.php' => 'moderation', 'admin/contact.php' => 'moderation',
        'admin/reports.php' => 'analytics', 'admin/jobs-reports.php' => 'analytics', 'admin/analytics.php' => 'analytics', 'admin/export.php' => 'analytics', 'matrimony/reports.php' => 'analytics',
        'admin/notifications.php' => 'notifications', 'matrimony/notifications.php' => 'notifications',
        'admin/master-data.php' => 'master_data', 'admin/categories.php' => 'master_data',
        'admin/settings.php' => 'settings', 'admin/integrations.php' => 'settings', 'admin/sms-logs.php' => 'settings', 'admin/modules-access.php' => 'settings', 'matrimony/email-logs.php' => 'settings',
        'admin/audit-log.php' => 'audit'];
    $path = ltrim(parse_url($path, PHP_URL_PATH) ?: $path, '/');
    if (isset($map[$path])) return $map[$path];
    if (str_starts_with($path, 'matrimony/')) return 'matrimony';
    if (str_starts_with($path, 'admin/')) return 'content';
    return 'dashboard';
}

// the permission a POST needs, from its action name
function pl_admin_post_perm(): string {
    $a = strtolower((string)($_POST['action'] ?? $_POST['op'] ?? $_POST['do'] ?? ''));
    if ($a === 'delete_reject') return 'approve';
    if (preg_match('/delete|remove|purge/', $a)) return 'delete';
    if (preg_match('/approve|reject|status|toggle|verify|bulk_status|reconcile|warn|suspend|block|activate/', $a)) return 'approve';
    if (preg_match('/^(add|create|seed|bulk|import)/', $a) || ($a === 'save' && empty($_POST['id']))) return 'add';
    return 'edit';
}

function pl_admin_denied(string $msg): void {
    http_response_code(403);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Not allowed</title><link rel="stylesheet" href="' . e($GLOBALS['ROOT'] ?? '') . 'assets/style.css"></head><body>'
        . '<div class="pick"><h1>Not allowed</h1><div class="sub">' . e($msg) . '</div><div class="alt"><a href="' . e($GLOBALS['ROOT'] ?? '') . 'admin/overview.php">Back to the dashboard</a></div></div></body></html>';
    exit;
}

// called by require_login() for every admin page
function pl_admin_guard(array $u, array $c): void {
    $role = pl_admin_role($u);
    if (!$role || $role === 'super_admin') return;
    $allowed = pl_admin_communities($u);
    if ($allowed && !in_array((int)$c['id'], $allowed, true)) pl_admin_denied('Your admin account does not manage the ' . $c['name'] . ' community. Use "Change community" to pick one of yours.');
    $root = $GLOBALS['ROOT'] ?? '';
    $path = ($root === '../' ? basename(dirname($_SERVER['SCRIPT_NAME'])) . '/' : '') . basename($_SERVER['SCRIPT_NAME']);
    $area = pl_admin_area($path);
    $perm = $_SERVER['REQUEST_METHOD'] === 'POST' ? pl_admin_post_perm() : (isset($_GET['csv']) || isset($_GET['export']) ? 'export' : 'view');
    if (!pl_admin_can($area, $perm, $u))
        pl_admin_denied('Your role (' . PL_ADMIN_ROLES[$role] . ') cannot ' . strtolower(PL_ADMIN_PERMS[$perm]) . ' in ' . PL_ADMIN_AREAS[$area] . '. Ask a Super Admin if you need this.');
}

// headline counts for the admin dashboard; $cid null = whole platform
function pl_admin_dashboard(?int $cid = null): array {
    $c = fn(string $table, string $w = '1=1') => (int)scalar("SELECT COUNT(*) FROM $table WHERE $w" . ($cid ? ' AND community_id=' . (int)$cid : ''));
    $pending = $c('matrimony_profiles', "status='pending'");
    try { $pending += (int)scalar("SELECT COUNT(*) FROM matrimony_photos ph JOIN matrimony_profiles p ON p.id=ph.profile_id WHERE ph.status='pending'" . ($cid ? ' AND p.community_id=' . (int)$cid : '')); } catch (Throwable $e) {}
    foreach (['member', 'family', 'mp_listing', 'directory', 'job', 'event', 'ad', 'support'] as $k) { $E = pl_entity($k); $pending += $c($E['table'], "{$E['status_col']}='pending'"); }
    return [
        'total_users' => $c('users', "role='member'"), 'active_users' => $c('users', "role='member' AND COALESCE(status,'active')='active'"),
        'communities' => $cid ? 1 : (int)scalar('SELECT COUNT(*) FROM communities WHERE is_active=1'),
        'matrimony_profiles' => $c('matrimony_profiles'), 'jobs' => $c('jobs'), 'marketplace_listings' => $c('mp_listings'), 'directory_listings' => $c('directory_profiles'),
        'events' => $c('events'), 'support_requests' => $c('support_requests'), 'payments' => $c('transactions', "status='paid'"),
        'revenue' => (float)(rows("SELECT COALESCE(SUM(amount),0) s FROM transactions WHERE status='paid'" . ($cid ? ' AND community_id=' . (int)$cid : ''))[0]['s'] ?? 0),
        'pending_approvals' => $pending, 'reported_content' => $c('content_reports', "status IN ('submitted','under_review')"),
    ];
}
