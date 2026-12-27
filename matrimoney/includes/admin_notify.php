<?php
/* Admin notifications - every important member activity on the website creates one row here.
   Shown by the bell at the top right of every admin page (admin/notify-feed.php gives the live count and list),
   and in the full history (admin/activity.php). Read / unread is kept per admin. Loaded from bridge.php. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

pl_need_table('admin_notifications', "CREATE TABLE IF NOT EXISTS admin_notifications (id INT AUTO_INCREMENT PRIMARY KEY, community_id INT NULL, type VARCHAR(30) NOT NULL,
    title VARCHAR(200) NOT NULL, message VARCHAR(500) NULL, url VARCHAR(300) NULL, entity VARCHAR(40) NULL, entity_id INT NULL, actor_user_id INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP, KEY idx_created (created_at), KEY idx_type (type), KEY idx_entity (entity, entity_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
pl_need_table('admin_notification_reads', "CREATE TABLE IF NOT EXISTS admin_notification_reads (notification_id INT NOT NULL, admin_id INT NOT NULL,
    read_at DATETIME DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (notification_id, admin_id), KEY idx_admin (admin_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

/* type => [label, icon, colour] */
const PL_AN_TYPES = [
    'user' => ['New registration', 'fa-user-plus', '#1261a8'],
    'matrimony' => ['Matrimony', 'fa-heart', '#d6336c'],
    'payment' => ['Payment', 'fa-indian-rupee-sign', '#1a9b57'],
    'job' => ['Jobs', 'fa-briefcase', '#7048e8'],
    'business' => ['Business & ads', 'fa-store', '#e67700'],
    'marketplace' => ['Marketplace', 'fa-cart-shopping', '#0c8599'],
    'event' => ['Events', 'fa-calendar-days', '#5c7cfa'],
    'member' => ['Members & family', 'fa-people-roof', '#2b8a3e'],
    'update' => ['Updates & approvals', 'fa-pen-to-square', '#f08c00'],
    'enquiry' => ['Enquiries', 'fa-envelope-open-text', '#1971c2'],
    'complaint' => ['Complaints & reports', 'fa-flag', '#c92a2a'],
    'support' => ['Support requests', 'fa-hand-holding-heart', '#9c36b5'],
    'other' => ['Other', 'fa-bell', '#495057'],
];

/* registry entity => [type, what was added] (the entity's own admin page opens it) */
const PL_AN_ENTITIES = [
    'mp_listing' => ['marketplace', 'marketplace listing'], 'marketplace' => ['marketplace', 'marketplace listing'],
    'directory' => ['business', 'business / professional listing'], 'ad' => ['business', 'advertisement'],
    'event' => ['event', 'event'], 'job' => ['job', 'job post'], 'job_application' => ['job', 'job application'],
    'member' => ['member', 'member registration'], 'family' => ['member', 'family registration'], 'tree_relation' => ['member', 'family tree relation request'],
    'family_tree' => ['member', 'family tree'], 'support' => ['support', 'community support request'], 'support_offer' => ['support', 'offer of help'],
    'community_leader' => ['member', 'leadership profile'],
];

/* the activity was done by an admin (not news for the admins) */
function pl_an_by_admin(): bool {
    $uid = (int)($_SESSION['uid'] ?? 0);
    if (!$uid) return false;
    static $role = [];
    if (!isset($role[$uid])) $role[$uid] = (string)(rows('SELECT role FROM users WHERE id=?', [$uid])[0]['role'] ?? 'member');
    return $role[$uid] !== 'member' && $role[$uid] !== '';
}

/* one notification; the same thing twice within $quiet seconds is stored once */
function admin_notify(string $type, string $title, string $message = '', ?string $url = null, ?int $cid = null, ?string $entity = null, ?int $entityId = null, int $quiet = 120): void {
    try {
        if (!isset(PL_AN_TYPES[$type])) $type = 'other';
        if ($entity && $entityId && scalar('SELECT COUNT(*) FROM admin_notifications WHERE type=? AND entity=? AND entity_id=? AND title=? AND created_at > NOW() - INTERVAL ' . max(1, $quiet) . ' SECOND',
            [$type, $entity, $entityId, mb_substr($title, 0, 200)])) return;
        db()->prepare('INSERT INTO admin_notifications (community_id, type, title, message, url, entity, entity_id, actor_user_id) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([$cid ?: null, $type, mb_substr($title, 0, 200), mb_substr($message, 0, 500), $url ? mb_substr($url, 0, 300) : null, $entity, $entityId, ($_SESSION['uid'] ?? null) ?: null]);
    } catch (Throwable $e) { error_log('PL admin notify: ' . $e->getMessage()); }
}

function pl_an_user_name(?int $uid = null): string {
    $uid = $uid ?: (int)($_SESSION['uid'] ?? 0);
    return $uid ? (string)(rows('SELECT name FROM users WHERE id=?', [$uid])[0]['name'] ?? 'A member') : 'A visitor';
}

/* registry items added / changed by members (called from pl_entity_insert / pl_entity_update) */
function pl_an_entity_insert(array $E, int $id, array $cols): void {
    if (pl_an_by_admin() || !isset(PL_AN_ENTITIES[$E['key']]) || PHP_SAPI === 'cli' || !empty($GLOBALS['PL_AN_QUIET'])) return;
    [$type, $what] = PL_AN_ENTITIES[$E['key']];
    $row = function_exists('pl_entity_row') ? pl_entity_row($E, $id) : null;
    $name = $row && function_exists('pl_entity_title') ? trim((string)pl_entity_title($E, $row)) : '';
    $pending = $row && $E['statuses'] && ($row[$E['status_col']] ?? '') === 'pending';
    admin_notify($type, 'New ' . $what . ($pending ? ' waiting for approval' : ''), pl_an_user_name() . ($name !== '' ? ' added “' . $name . '”' : ' submitted a new ' . $what) . '.',
        'admin/manage.php?e=' . $E['key'] . '&view=' . $id, isset($cols['community_id']) ? (int)$cols['community_id'] : ($row['community_id'] ?? null), $E['key'], $id);
}
function pl_an_entity_update(array $E, int $id, array $cols): void {
    if (pl_an_by_admin() || !isset(PL_AN_ENTITIES[$E['key']]) || PHP_SAPI === 'cli' || !empty($GLOBALS['PL_AN_QUIET']) || empty($_SESSION['uid'])) return;
    $toPending = $E['statuses'] && ($cols[$E['status_col']] ?? null) === 'pending';
    $profile = in_array($E['key'], ['member', 'family', 'directory'], true); // profile-type records: every change by the member is worth a look
    if (!$toPending && !$profile) return;
    [, $what] = PL_AN_ENTITIES[$E['key']];
    $row = pl_entity_row($E, $id);
    $name = $row ? trim((string)pl_entity_title($E, $row)) : '';
    admin_notify('update', $toPending ? ucfirst($what) . ' sent for approval' : ucfirst($what) . ' updated', pl_an_user_name() . ' ' . ($toPending ? 'submitted' : 'updated') . ($name !== '' ? ' “' . $name . '”' : ' the ' . $what) . '.',
        'admin/manage.php?e=' . $E['key'] . '&view=' . $id, $row['community_id'] ?? null, $E['key'], $id, 1800);
}

/* ---------- reading (admin side) ---------- */

function pl_an_unread(int $adminId): int {
    return (int)scalar('SELECT COUNT(*) FROM admin_notifications n LEFT JOIN admin_notification_reads r ON r.notification_id=n.id AND r.admin_id=? WHERE r.notification_id IS NULL', [$adminId]);
}
function pl_an_list(int $adminId, array $f = [], int $limit = 15, int $offset = 0): array {
    $w = '1=1'; $a = [$adminId];
    if (!empty($f['type']) && isset(PL_AN_TYPES[$f['type']])) { $w .= ' AND n.type=?'; $a[] = $f['type']; }
    if (($f['state'] ?? '') === 'unread') $w .= ' AND r.notification_id IS NULL';
    if (($f['state'] ?? '') === 'read') $w .= ' AND r.notification_id IS NOT NULL';
    if (!empty($f['after'])) { $w .= ' AND n.id>?'; $a[] = (int)$f['after']; }
    if (!empty($f['q'])) { $w .= ' AND (n.title LIKE ? OR n.message LIKE ?)'; array_push($a, '%' . $f['q'] . '%', '%' . $f['q'] . '%'); }
    if (!empty($f['day'])) { $w .= ' AND DATE(n.created_at)=?'; $a[] = $f['day']; }
    return rows("SELECT n.*, r.read_at, c.name community_name FROM admin_notifications n LEFT JOIN admin_notification_reads r ON r.notification_id=n.id AND r.admin_id=?
        LEFT JOIN communities c ON c.id=n.community_id WHERE $w ORDER BY n.id DESC LIMIT " . max(1, min(200, $limit)) . ' OFFSET ' . max(0, $offset), $a);
}
function pl_an_mark(int $adminId, int $id, bool $read): void {
    if ($read) db()->prepare('INSERT IGNORE INTO admin_notification_reads (notification_id, admin_id) VALUES (?,?)')->execute([$id, $adminId]);
    else db()->prepare('DELETE FROM admin_notification_reads WHERE notification_id=? AND admin_id=?')->execute([$id, $adminId]);
}
function pl_an_mark_all(int $adminId): void {
    db()->prepare('INSERT IGNORE INTO admin_notification_reads (notification_id, admin_id) SELECT n.id, ? FROM admin_notifications n')->execute([$adminId]);
}
function pl_an_out(array $n): array {
    [$label, $icon, $color] = PL_AN_TYPES[$n['type']] ?? PL_AN_TYPES['other'];
    return ['id' => (int)$n['id'], 'type' => $n['type'], 'type_label' => $label, 'icon' => $icon, 'color' => $color, 'title' => $n['title'], 'message' => (string)$n['message'],
        'community' => $n['community_name'] ?? null, 'read' => $n['read_at'] !== null, 'created_at' => $n['created_at'],
        'when' => date('d M Y, h:i A', strtotime($n['created_at'])), 'has_link' => (string)$n['url'] !== ''];
}
