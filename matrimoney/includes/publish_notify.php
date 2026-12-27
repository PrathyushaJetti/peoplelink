<?php
/* "Something new is published" notifications, the same for every module.
   - Community item: every member of that community. Global item: every member of all communities.
   - Sent once per item, when it really becomes visible (approved, active, started, not expired).
   - One shared row in user_notifications (user_id NULL), so members who read it are kept in notification_reads.
   - The admin can switch off any type in Notifications > Templates. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

// module record => [notification type, module key in Module Access, column that remembers the notification was sent]
const PL_PUBLISH = [
    'event' => ['new_event', 'events', 'published_notified_at'], 'ad' => ['new_ad', 'ads', 'published_notified_at'],
    'job' => ['new_job', 'jobs', 'published_notified_at'], 'mp_listing' => ['new_listing', 'marketplace', 'published_notified_at'],
    'directory' => ['new_directory', 'directory', 'published_notified_at'], 'support' => ['new_support', 'support', 'community_notified_at'],
    'community_leader' => ['new_leader', 'leadership', 'published_notified_at'], 'global_leader' => ['new_leader', 'leadership', 'published_notified_at'],
];
foreach (['events', 'advertisements', 'jobs', 'mp_listings', 'directory_profiles', 'leaders'] as $__t) pl_need_column($__t, 'published_notified_at', 'DATETIME NULL');
unset($__t);

/* the record as members see it now, or null when it is not visible yet */
function pl_publish_live(array $E, int $id): ?array {
    $w = ['t.id=?', "t.{$E['active_col']}=1"]; $a = [$id];
    foreach ($E['fixed'] as $k => $v) { $w[] = "t.$k=?"; $a[] = $v; }
    if ($E['statuses']) $w[] = "t.{$E['status_col']} IN ('" . implode("','", $E['public_statuses']) . "')";
    if ($E['expires']) $w[] = "(t.{$E['expires']} IS NULL OR t.{$E['expires']} >= " . ($E['fields'][$E['expires']]['type'] === 'date' ? 'CURDATE()' : 'NOW()') . ')';
    foreach (['live_where', 'base_where'] as $x) if (!empty($E[$x])) $w[] = $E[$x];
    if ($E['key'] === 'event') $w[] = 'COALESCE(t.end_date, t.event_date) >= CURDATE()';
    return rows("SELECT t.* FROM {$E['table']} t WHERE " . implode(' AND ', $w), $a)[0] ?? null;
}

/* title and one line of details */
function pl_publish_text(array $E, array $r): array {
    $t = pl_entity_title($E, $r); $cat = (string)(pl_cat_names()[(int)($r['category_id'] ?? 0)] ?? '');
    $short = fn($v, int $n = 110) => mb_strimwidth(trim(preg_replace('/\s+/', ' ', strip_tags((string)$v))), 0, $n, '…');
    $join = fn(array $p) => implode(', ', array_unique(array_filter(array_map(fn($v) => trim((string)$v), $p), fn($v) => $v !== '')));
    $day = fn($d) => date('d M Y', strtotime((string)$d));
    switch ($E['key']) {
        case 'event':
            $when = $day($r['event_date']) . (!empty($r['end_date']) && $r['end_date'] > $r['event_date'] ? ' to ' . $day($r['end_date']) : '');
            $what = ['New event: ' . $t, [$cat, $when, $join([$r['venue'] ?? '', $r['city'] ?? ''])]]; break;
        case 'ad': $what = ['New advertisement: ' . $t, [$join([$r['advertiser'] ?? '', $r['advertiser_city'] ?? '']), $short($r['description'] ?? '')]]; break;
        case 'job': $what = ['New job: ' . $t, [$r['company_name'] ?? '', $join([$r['location'] ?? '', $r['city'] ?? '']), !empty($r['experience']) ? 'Experience: ' . $r['experience'] : '']]; break;
        case 'mp_listing': $what = ['New in Marketplace: ' . $t, [$cat, (float)($r['price'] ?? 0) > 0 ? '₹' . number_format((float)$r['price']) : '', $join([$r['location'] ?? '', $r['city'] ?? ''])]]; break;
        case 'directory': $what = ['New in the directory: ' . ($r['business_name'] ?: $t), [$cat, $join([$r['area'] ?? '', $r['city'] ?? ''])]]; break;
        case 'support': $what = [($cat !== '' ? $cat : 'Help needed') . ': ' . $t, [$short($r['description'] ?? '', 140), (float)($r['amount_required'] ?? 0) > 0 ? 'Amount needed: ₹' . number_format((float)$r['amount_required']) : '']]; break;
        default: $what = [($E['key'] === 'global_leader' ? 'New global leader: ' : 'New community leader: ') . $t, [$r['designation'] ?: $r['leadership_role'], $join([$r['region'] ?? '', $r['city'] ?? ''])]];
    }
    return [mb_strimwidth($what[0], 0, 160, '…'), implode('. ', array_map(fn($v) => rtrim($v, '. '), array_filter($what[1], fn($v) => trim((string)$v) !== ''))) . '.'];
}

/* null = every community */
function pl_publish_community(array $E, array $r): ?int {
    if ($E['scope'] === 'global' || !empty($E['open_all']) || ($E['scope'] === 'mixed' && ($r['visibility_type'] ?? '') === 'global')) return null;
    return $r['community_id'] ? (int)$r['community_id'] : null;
}

/* called whenever a record is added, approved or switched on; does nothing unless it has just become visible */
function pl_publish_notify(array $E, int $id): void {
    if (!isset(PL_PUBLISH[$E['key']])) return;
    [$type, $module, $col] = PL_PUBLISH[$E['key']];
    try {
        $r = pl_publish_live($E, $id);
        if (!$r || !array_key_exists($col, $r) || $r[$col] !== null) return;
        if ($E['key'] === 'support' && pl_emg_is($r)) { pl_emg_broadcast($r); return; } // emergency requests have their own wording
        $q = db()->prepare("UPDATE {$E['table']} SET $col=NOW()" . (isset($r['updated_at']) ? ', updated_at=updated_at' : '') . " WHERE id=? AND $col IS NULL");
        $q->execute([$id]);
        if (!$q->rowCount()) return; // another request has just sent it
        $cid = pl_publish_community($E, $r);
        if (!pl_module_enabled($module, $cid)) return;
        [$title, $msg] = pl_publish_text($E, $r);
        pl_broadcast($cid, $title, $msg, $type, $E['table'], $id, (int)($r['user_id'] ?? 0) ?: null);
    } catch (Throwable $e) { error_log('PL publish notify: ' . $e->getMessage()); }
}

/* once a day: items that became visible by date, such as an advertisement approved before its start date */
function pl_publish_due(): void {
    if (!in_array('2026_12_publish_notices', explode(',', (string)(rows("SELECT v FROM settings WHERE k='migrations_done'")[0]['v'] ?? '')), true)) return;
    foreach (PL_PUBLISH as $key => [, , $col]) {
        $E = pl_entity($key); $a = array_values($E['fixed']);
        $w = "t.$col IS NULL" . implode('', array_map(fn($k) => " AND t.$k=?", array_keys($E['fixed']))) . ($E['statuses'] ? " AND t.{$E['status_col']} IN ('" . implode("','", $E['public_statuses']) . "')" : '');
        foreach (rows("SELECT t.id FROM {$E['table']} t WHERE $w ORDER BY t.id LIMIT 30", $a) as $r) pl_publish_notify($E, (int)$r['id']);
    }
}

/* one notification for a whole community ($cid) or for everyone (null): website bell, app list and phone push.
   The person who posted it ($by) gets it as already read. Phones are reached after the page has answered. */
function pl_broadcast(?int $cid, string $title, string $msg, string $type, ?string $entity = null, ?int $entityId = null, ?int $by = null, bool $always = false): int {
    require_once __DIR__ . '/notifications.php'; pl_notif_tables();
    $tpl = pl_notif_templates()[$type] ?? null;
    if ($tpl && !(int)$tpl['is_active'] && !$always) return 0;
    $module = pl_notif_module($type, $entity);
    $route = pl_notif_link(['type' => $type, 'entity' => $entity, 'entity_id' => $entityId, 'title' => $title, 'user_id' => null]);
    db()->prepare("INSERT INTO user_notifications (user_id, community_id, title, message, type, module, entity, entity_id, route, delivery_status, created_by) VALUES (NULL,?,?,?,?,?,?,?,?,'queued',?)")
        ->execute([$cid, mb_substr($title, 0, 160), $msg, $type, $module, $entity, $entityId, $route, $_SESSION['uid'] ?? null]);
    $nid = (int)db()->lastInsertId();
    if ($by) db()->prepare('INSERT IGNORE INTO notification_reads (notification_id, user_id) VALUES (?,?)')->execute([$nid, $by]);
    $done = fn(string $st, int $n) => db()->prepare('UPDATE user_notifications SET delivery_status=?, pushed=? WHERE id=?')->execute([$st, $n, $nid]);
    if (FCM_SERVICE_ACCOUNT_FILE === '') { $done('sent', 0); return $nid; }
    register_shutdown_function(function () use ($cid, $title, $msg, $type, $module, $entity, $entityId, $route, $nid, $by, $always, $done) {
        try {
            if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
            ignore_user_abort(true); @set_time_limit(900);
            if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
            elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
            // a member who turned this module's phone alerts off still finds it in the list
            $off = fn($p) => !$always && ((json_decode((string)$p, true) ?: [])['notify_modules'][$module] ?? true) === false;
            $tokens = [];
            foreach (rows("SELECT d.token, d.user_id, u.prefs, u.community_id FROM device_tokens d JOIN users u ON u.id=d.user_id WHERE d.is_active=1 AND COALESCE(u.status,'active')='active'" . ($cid ? ' AND u.community_id=?' : ''), $cid ? [$cid] : []) as $d)
                if ((int)$d['user_id'] !== $by && !$off($d['prefs']) && pl_broadcast_allowed($entity, $d['community_id'] ? (int)$d['community_id'] : null)) $tokens[] = $d['token'];
            $n = $tokens ? pl_push_tokens($tokens, $title, $msg, ['type' => $type, 'module' => $module, 'entity' => (string)$entity, 'id' => (string)$entityId, 'notification_id' => (string)$nid, 'route' => (string)$route]) : 0;
            $done($tokens && !$n ? 'failed' : 'sent', $n);
        } catch (Throwable $e) { error_log('PL broadcast push: ' . $e->getMessage()); $done('failed', 0); }
    });
    return $nid;
}

/* the item is gone: take its community / global notification away */
function pl_broadcast_remove(string $table, int $id): void {
    db()->prepare('DELETE FROM user_notifications WHERE user_id IS NULL AND entity=? AND entity_id=?')->execute([$table, $id]);
}

/* tables of the modules that are switched off for a community (Module Access) */
function pl_broadcast_hidden(?int $cid): array {
    $off = pl_modules_off($cid); $t = [];
    foreach (PL_PUBLISH as $key => [, $m]) if (in_array($m, $off, true)) $t[] = pl_entity($key)['table'];
    return array_values(array_unique($t));
}
function pl_broadcast_allowed(?string $entity, ?int $cid): bool { return !$entity || !in_array($entity, pl_broadcast_hidden($cid), true); }
