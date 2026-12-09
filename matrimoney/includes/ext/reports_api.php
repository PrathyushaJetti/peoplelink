<?php
// App API: reports and complaints (common for every module). Admin actions need an admin account.

pl_action('report_reasons', fn($x) => ['reasons' => pl_report_reasons(), 'complaint_types' => pl_report_reasons('complaint'),
    'modules' => array_map(fn($m) => ['module' => $m, 'label' => pl_report_module_label($m)], array_keys(PL_REPORT_MODULES)), 'statuses' => PL_REPORT_STATUSES], true, false);

// POST module, record_id, reason, description, attachment (file, optional)
pl_action('submit_report', function ($x) {
    $res = pl_report_submit($x['user'], $x['cid'] ?: null, 'report', (string)($_POST['module'] ?? ''), (int)($_POST['record_id'] ?? $_POST['related_record_id'] ?? 0),
        (string)($_POST['reason'] ?? ''), (string)($_POST['description'] ?? $_POST['details'] ?? ''), $_FILES['attachment'] ?? null);
    unset($res['already']);
    return $res;
});
// POST type (reason), description, module and record_id optional
pl_action('submit_complaint', function ($x) {
    $res = pl_report_submit($x['user'], $x['cid'] ?: null, 'complaint', (string)($_POST['module'] ?? ''), (int)($_POST['record_id'] ?? 0),
        (string)($_POST['type'] ?? $_POST['reason'] ?? ''), (string)($_POST['description'] ?? $_POST['details'] ?? ''), $_FILES['attachment'] ?? null);
    unset($res['already']);
    return $res;
});

$__mine = fn(string $kind) => function ($x) use ($kind) {
    $w = 'user_id=? AND kind=?'; $a = [$x['uid'], $kind];
    if (isset(PL_REPORT_STATUSES[$_GET['status'] ?? ''])) { $w .= ' AND status=?'; $a[] = $_GET['status']; }
    return [$kind === 'complaint' ? 'complaints' : 'reports' => array_map('pl_report_out', rows("SELECT * FROM content_reports WHERE $w ORDER BY id DESC LIMIT 100", $a))];
};
$__one = fn(string $kind) => function ($x) use ($kind) {
    $r = rows('SELECT * FROM content_reports WHERE id=? AND user_id=? AND kind=?', [(int)($_GET['id'] ?? 0), $x['uid'], $kind])[0] ?? null;
    return $r ? [$kind => pl_report_out($r)] : ['error' => ucfirst($kind) . ' not found.', 'code' => 'NOT_FOUND', '_code' => 404];
};
pl_action('my_reports', $__mine('report'), false, false);
pl_action('my_complaints', $__mine('complaint'), false, false);
pl_action('report_details', $__one('report'), false, false);
pl_action('complaint_details', $__one('complaint'), false, false);
$GLOBALS['PL_ACTIONS']['report_status'] = $GLOBALS['PL_ACTIONS']['report_details'];
$GLOBALS['PL_ACTIONS']['complaint_status'] = $GLOBALS['PL_ACTIONS']['complaint_details'];

/* admin */
function pl_report_admin_guard(array $x): ?array {
    return ($x['user']['role'] ?? '') === 'admin' ? null : ['error' => 'Admin access is required.', 'code' => 'FORBIDDEN', '_code' => 403];
}
$__adminList = fn(string $kind) => function ($x) use ($kind) {
    if ($e = pl_report_admin_guard($x)) return $e;
    $w = 'kind=?'; $a = [$kind];
    if (isset(PL_REPORT_STATUSES[$_GET['status'] ?? ''])) { $w .= ' AND status=?'; $a[] = $_GET['status']; }
    if (($_GET['module'] ?? '') !== '') { $w .= ' AND module=?'; $a[] = (string)$_GET['module']; }
    if (ctype_digit((string)($_GET['community_id'] ?? ''))) { $w .= ' AND community_id=?'; $a[] = (int)$_GET['community_id']; }
    if (ctype_digit((string)($_GET['user_id'] ?? ''))) { $w .= ' AND (user_id=? OR reported_user_id=?)'; $a[] = (int)$_GET['user_id']; $a[] = (int)$_GET['user_id']; }
    [$page, $per] = pl_api_page();
    $total = (int)scalar("SELECT COUNT(*) FROM content_reports WHERE $w", $a);
    return [$kind === 'complaint' ? 'complaints' : 'reports' => array_map(fn($r) => pl_report_out($r, true), rows("SELECT * FROM content_reports WHERE $w ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $a)),
        'total' => $total, 'page' => $page];
};
pl_action('admin_reports_list', $__adminList('report'), false, false);
pl_action('admin_complaints_list', $__adminList('complaint'), false, false);
pl_action('admin_report_details', function ($x) {
    if ($e = pl_report_admin_guard($x)) return $e;
    $r = pl_report_get((int)($_GET['id'] ?? 0));
    if (!$r) return ['error' => 'Report not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    $o = pl_report_out($r, true);
    $t = $r['entity_id'] ? pl_report_target($o['module'], (int)$r['entity_id']) : null;
    $o['reported_content'] = $t ? ['title' => $t['title'], 'active' => $t['active'], 'owner_user_id' => $t['owner']] : null;
    return ['report' => $o];
}, false, false);
$__setStatus = function ($x) {
    if ($e = pl_report_admin_guard($x)) return $e;
    $r = pl_report_get((int)($_POST['id'] ?? 0));
    if (!$r) return ['error' => 'Report not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    $st = (string)($_POST['status'] ?? '');
    if (!isset(PL_REPORT_STATUSES[$st])) return ['error' => 'Unknown status.', 'code' => 'VALIDATION_ERROR'];
    pl_report_set_status($r, $st, $x['uid'], (string)($_POST['admin_notes'] ?? ''));
    return ['message' => 'Status updated.', 'report' => pl_report_out(pl_report_get((int)$r['id']), true)];
};
pl_action('admin_update_report_status', $__setStatus);
pl_action('admin_update_complaint_status', $__setStatus);
pl_action('admin_take_report_action', function ($x) {
    if ($e = pl_report_admin_guard($x)) return $e;
    $r = pl_report_get((int)($_POST['id'] ?? 0));
    if (!$r) return ['error' => 'Report not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    $res = pl_report_take_action($r, (string)($_POST['action_type'] ?? ''), $x['uid'], (string)($_POST['admin_notes'] ?? ''));
    return isset($res['error']) ? $res + ['code' => 'VALIDATION_ERROR'] : $res;
});
foreach (['report_reasons', 'submit_report', 'submit_complaint', 'my_reports', 'my_complaints', 'report_details', 'complaint_details', 'report_status', 'complaint_status',
    'admin_reports_list', 'admin_complaints_list', 'admin_report_details', 'admin_update_report_status', 'admin_update_complaint_status', 'admin_take_report_action'] as $__a) pl_action_nocomm($__a);
unset($__mine, $__one, $__adminList, $__setStatus);
