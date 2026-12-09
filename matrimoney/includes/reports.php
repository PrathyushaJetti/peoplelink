<?php
// Reports and complaints for every module: one table (content_reports), the target is module + related record id.

const PL_REPORT_STATUSES = ['submitted' => 'Submitted', 'under_review' => 'Under review', 'action_taken' => 'Action taken', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed', 'closed' => 'Closed'];
const PL_REPORT_OPEN = ['submitted', 'under_review'];
const PL_REPORT_REASONS = ['Fake Information', 'Fraud / Scam', 'Harassment', 'Inappropriate Content', 'Duplicate Content', 'Misleading Information',
    'Suspicious Activity', 'Spam', 'Offensive Image / Content', 'Other'];
const PL_COMPLAINT_TYPES = ['Account / Login', 'Payment', 'Member Behaviour', 'Content', 'Technical Problem', 'Other'];
// module => registry entity (null = handled here)
const PL_REPORT_MODULES = ['user' => null, 'matrimony' => null, 'jobs' => 'job', 'marketplace' => 'mp_listing', 'directory' => 'directory',
    'events' => 'event', 'ads' => 'ad', 'support' => 'support'];
const PL_REPORT_ACTIONS = ['warn_user' => 'User warned', 'suspend_user' => 'User suspended', 'suspend_content' => 'Content suspended', 'remove_content' => 'Content removed'];

pl_need_column('content_reports', 'kind', "VARCHAR(12) DEFAULT 'report'");
pl_need_column('content_reports', 'module', 'VARCHAR(30) NULL');
pl_need_column('content_reports', 'reported_user_id', 'INT NULL');
pl_need_column('content_reports', 'attachment', 'VARCHAR(500) NULL');
pl_need_column('content_reports', 'action_taken', 'VARCHAR(60) NULL');
pl_need_column('content_reports', 'resolved_at', 'DATETIME NULL');
pl_need_column('content_reports', 'updated_at', 'DATETIME NULL');

function pl_report_reasons(string $kind = 'report'): array {
    $key = $kind === 'complaint' ? 'complaint_type' : 'report_reason';
    try { $db = array_column(rows("SELECT value FROM master_values WHERE field_key=? AND status='approved' ORDER BY id", [$key]), 'value'); } catch (Throwable $e) { $db = []; }
    if ($db && !in_array('Other', $db, true)) $db[] = 'Other';
    return $db ?: ($kind === 'complaint' ? PL_COMPLAINT_TYPES : PL_REPORT_REASONS);
}

function pl_report_module_label(string $m): string {
    return ['user' => 'User', 'matrimony' => 'Matrimony profile', 'jobs' => 'Job', 'marketplace' => 'Marketplace listing', 'directory' => 'Professional / business listing',
        'events' => 'Event', 'ads' => 'Advertisement', 'support' => 'Support request', 'general' => 'General'][$m] ?? ucfirst($m);
}

// the reported record: table, title, owner, active flag
function pl_report_target(string $module, int $id): ?array {
    if (!array_key_exists($module, PL_REPORT_MODULES) || $id <= 0) return null;
    if ($module === 'user') {
        $r = rows('SELECT id, name, community_id, status FROM users WHERE id=?', [$id])[0] ?? null;
        return $r ? ['module' => 'user', 'table' => 'users', 'id' => (int)$r['id'], 'title' => $r['name'], 'owner' => (int)$r['id'], 'community_id' => $r['community_id'], 'active' => ($r['status'] ?? 'active') === 'active'] : null;
    }
    if ($module === 'matrimony') {
        $r = rows('SELECT id, full_name, profile_code, user_id, community_id, is_active FROM matrimony_profiles WHERE id=?', [$id])[0] ?? null;
        return $r ? ['module' => 'matrimony', 'table' => 'matrimony_profiles', 'id' => (int)$r['id'], 'title' => $r['full_name'] . ' (' . $r['profile_code'] . ')',
            'owner' => $r['user_id'] ? (int)$r['user_id'] : null, 'community_id' => $r['community_id'], 'active' => (bool)$r['is_active']] : null;
    }
    $E = pl_entity(PL_REPORT_MODULES[$module]);
    $r = pl_entity_row($E, $id);
    return $r ? ['module' => $module, 'table' => $E['table'], 'id' => (int)$r['id'], 'title' => pl_entity_title($E, $r), 'owner' => $r['user_id'] ? (int)$r['user_id'] : null,
        'community_id' => $r['community_id'], 'active' => (bool)$r[$E['active_col']], 'entity_key' => $E['key']] : null;
}

function pl_report_module_of(string $table): string {
    if ($table === 'users') return 'user';
    if ($table === 'matrimony_profiles') return 'matrimony';
    foreach (PL_REPORT_MODULES as $m => $k) if ($k && pl_entity($k)['table'] === $table) return $m;
    return 'general';
}

/* $kind: report (needs a target) or complaint (target optional) */
function pl_report_submit(array $user, ?int $cid, string $kind, string $module, int $recordId, string $reason, string $details = '', ?array $file = null, string $actionType = 'report'): array {
    $kind = $kind === 'complaint' ? 'complaint' : 'report';
    $reason = mb_substr(trim($reason), 0, 255); $details = mb_substr(trim($details), 0, 2000);
    if ($reason === '') return ['error' => $kind === 'complaint' ? 'Please choose a complaint type.' : 'Please choose a reason.', 'code' => 'VALIDATION_ERROR'];
    $t = $recordId ? pl_report_target($module, $recordId) : null;
    if ($kind === 'report' && !$t) return ['error' => 'The item you are reporting was not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    if ($kind === 'complaint' && $recordId && !$t) return ['error' => 'The related item was not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    if ($kind === 'complaint' && $details === '') return ['error' => 'Please describe your complaint.', 'code' => 'VALIDATION_ERROR'];
    if ($t && $t['owner'] === (int)$user['id'] && $kind === 'report') return ['error' => 'You cannot report your own content.', 'code' => 'CANNOT_REPORT_OWN_CONTENT'];
    if ($t && scalar("SELECT COUNT(*) FROM content_reports WHERE entity=? AND entity_id=? AND user_id=? AND kind=? AND status IN ('submitted','under_review')", [$t['table'], $t['id'], $user['id'], $kind]))
        return ['message' => 'You have already reported this. Our team is reviewing it.', 'already' => true];
    $att = null;
    if ($file && ($file['error'] ?? 4) !== UPLOAD_ERR_NO_FILE) {
        $up = pl_store_upload($file, 'reports', true);
        if (!empty($up['error'])) return ['error' => $up['error'], 'code' => 'VALIDATION_ERROR'];
        $att = $up['url'];
    }
    $comm = ($t['community_id'] ?? null) ?: $cid;
    db()->prepare("INSERT INTO content_reports (kind, module, entity, entity_id, reported_user_id, community_id, user_id, reason, details, attachment, action_type, status, updated_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,'submitted',NOW())")
        ->execute([$kind, $t ? $t['module'] : ($module !== '' && array_key_exists($module, PL_REPORT_MODULES) ? $module : 'general'), $t['table'] ?? 'general', $t['id'] ?? 0,
            $t ? $t['owner'] : null, $comm ?: null, (int)$user['id'], $reason, $details, $att, $actionType === 'block' ? 'block' : 'report']);
    $id = (int)db()->lastInsertId();
    admin_notify('complaint', $kind === 'complaint' ? 'New complaint' : 'Reported: ' . pl_report_module_label($t['module']),
        $user['name'] . ($t ? ' reported “' . $t['title'] . '”: ' : ' sent a complaint: ') . $reason, 'admin/abuse-reports.php?view=' . $id, $comm ? (int)$comm : null, 'content_reports', $id);
    return ['message' => $kind === 'complaint' ? 'Your complaint was submitted. We will update you here.' : 'Report submitted. Our team will review it.', 'report_id' => $id];
}

function pl_report_get(int $id): ?array { return rows('SELECT * FROM content_reports WHERE id=?', [$id])[0] ?? null; }

function pl_report_out(array $r, bool $admin = false): array {
    $o = ['id' => (int)$r['id'], 'kind' => $r['kind'] ?? 'report', 'module' => $r['module'] ?: pl_report_module_of((string)$r['entity']), 'related_record_id' => (int)$r['entity_id'] ?: null,
        'report_type' => $r['action_type'], 'reason' => $r['reason'], 'description' => $r['details'], 'attachment' => $r['attachment'] ?? null,
        'status' => $r['status'], 'status_label' => PL_REPORT_STATUSES[$r['status']] ?? ucfirst((string)$r['status']), 'action_taken' => $r['action_taken'] ?? null,
        'created_at' => $r['created_at'], 'updated_at' => $r['updated_at'] ?? null, 'resolved_at' => $r['resolved_at'] ?? null];
    $o['module_label'] = pl_report_module_label($o['module']);
    if ($admin) $o += ['reporter_user_id' => $r['user_id'] ? (int)$r['user_id'] : null, 'reported_user_id' => $r['reported_user_id'] ? (int)$r['reported_user_id'] : null,
        'community_id' => $r['community_id'] ? (int)$r['community_id'] : null, 'admin_notes' => $r['admin_notes']];
    // the member sees the outcome, not the internal notes
    elseif (in_array($r['status'], ['resolved', 'dismissed', 'closed', 'action_taken'], true)) $o['resolution'] = PL_REPORT_STATUSES[$r['status']];
    return $o;
}

/* status change by an admin: audit with previous -> new, and the reporter is told */
function pl_report_set_status(array $r, string $status, int $adminId, ?string $notes = null, ?string $action = null): void {
    if (!isset(PL_REPORT_STATUSES[$status])) return;
    $done = in_array($status, ['action_taken', 'resolved', 'dismissed', 'closed'], true);
    db()->prepare('UPDATE content_reports SET status=?, admin_notes=COALESCE(?, admin_notes), action_taken=COALESCE(?, action_taken), reviewed_by=?, updated_at=NOW(),
        resolved_at=' . ($done ? 'COALESCE(resolved_at, NOW())' : 'NULL') . ' WHERE id=?')
        ->execute([$status, $notes !== null && trim($notes) !== '' ? mb_substr(trim($notes), 0, 2000) : null, $action, $adminId, $r['id']]);
    pl_audit('report:status', 'content_reports', (int)$r['id'], $action ? PL_REPORT_ACTIONS[$action] ?? $action : null, $r['community_id'] ? (int)$r['community_id'] : null, $r['status'], $status);
    if ($r['user_id'] && $status !== $r['status'])
        pl_notify_user((int)$r['user_id'], $r['community_id'] ? (int)$r['community_id'] : null, ($r['kind'] === 'complaint' ? 'Complaint' : 'Report') . ' #' . $r['id'] . ': ' . PL_REPORT_STATUSES[$status],
            'Your ' . ($r['kind'] === 'complaint' ? 'complaint' : 'report') . ' about "' . mb_strimwidth((string)$r['reason'], 0, 60, '…') . '" is now ' . strtolower(PL_REPORT_STATUSES[$status]) . '.', 'report', 'content_reports', (int)$r['id']);
}

/* moderation action on the reported user or content; the report becomes "action taken" */
function pl_report_take_action(array $r, string $action, int $adminId, ?string $notes = null): array {
    if (!isset(PL_REPORT_ACTIONS[$action])) return ['error' => 'Unknown action.'];
    $module = $r['module'] ?: pl_report_module_of((string)$r['entity']);
    $t = $r['entity_id'] ? pl_report_target($module, (int)$r['entity_id']) : null;
    $uid = $r['reported_user_id'] ? (int)$r['reported_user_id'] : ($t['owner'] ?? null);
    $cidR = $r['community_id'] ? (int)$r['community_id'] : null;
    if (in_array($action, ['warn_user', 'suspend_user'], true) && !$uid) return ['error' => 'There is no member linked to this report.'];
    if (in_array($action, ['suspend_content', 'remove_content'], true) && (!$t || $module === 'user')) return ['error' => 'There is no content to act on. Use the user actions.'];
    switch ($action) {
        case 'warn_user':
            pl_notify_user($uid, $cidR, 'Warning from PeopleLink', 'Content linked to your account was reported (' . $r['reason'] . '). Please follow the community guidelines, or your account may be suspended.', 'report', 'content_reports', (int)$r['id']);
            break;
        case 'suspend_user':
            db()->prepare("UPDATE users SET status='suspended', status_reason=? WHERE id=? AND role<>'admin'")->execute(['Report #' . $r['id'] . ': ' . mb_substr((string)$r['reason'], 0, 200), $uid]);
            pl_revoke_all_sessions($uid);
            break;
        default:
            $off = $action === 'remove_content' ? 'rejected' : 'suspended';
            if ($module === 'matrimony') db()->prepare('UPDATE matrimony_profiles SET is_active=0' . ($action === 'remove_content' ? ", status='rejected'" : '') . ' WHERE id=?')->execute([$t['id']]);
            else {
                $E = pl_entity($t['entity_key']); $set = [$E['active_col'] => 0];
                if ($E['statuses'] && in_array($off, $E['statuses'], true)) $set[$E['status_col']] = $off;
                pl_entity_update($E, $t['id'], $set);
            }
            if ($t['owner']) pl_notify_user($t['owner'], $cidR, pl_report_module_label($module) . ($action === 'remove_content' ? ' removed' : ' suspended'),
                '“' . $t['title'] . '” was ' . ($action === 'remove_content' ? 'removed' : 'suspended') . ' after a report (' . $r['reason'] . ').', 'report', $t['table'], $t['id']);
    }
    pl_report_set_status($r, 'action_taken', $adminId, $notes, $action);
    return ['message' => PL_REPORT_ACTIONS[$action] . '.'];
}
