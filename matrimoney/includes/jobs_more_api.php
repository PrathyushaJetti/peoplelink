<?php
// Jobs: the rest of the client's Jobs functional specification (Phase 1), on the same Jobs engine.
// Loaded at the end of jobs_api.php. The website (first/job/*) and the Flutter app call these same actions.
//   soft delete, close (tells applicants), submit draft, recently viewed, recommended, jobs home,
//   candidate profile, block / unblock employer, report reasons, subcategories, payment history,
//   and the action names used in the specification (create_job, apply_job, ...) as aliases.

/* ---------- delete (soft) / close / submit draft ---------- */

pl_action('jobs_delete', function ($x) {
    $r = pl_api_own(pl_entity('job'), (int)($_POST['id'] ?? $_POST['job_id'] ?? 0), $x['uid']);
    if (!$r || !empty($r['deleted_at'])) return pl_jobs_404();
    db()->prepare('UPDATE jobs SET deleted_at=NOW(), is_active=0 WHERE id=?')->execute([(int)$r['id']]);
    pl_broadcast_remove('jobs', (int)$r['id']);
    db()->prepare("DELETE FROM favourites WHERE entity='jobs' AND entity_id=?")->execute([(int)$r['id']]);
    pl_audit('app_delete', 'job', (int)$r['id'], $r['job_title'], $r['community_id'] ? (int)$r['community_id'] : null);
    return ['message' => 'Job deleted.'];
});

pl_action('jobs_close', function ($x) {
    $E = pl_entity('job');
    $r = pl_api_own($E, (int)($_POST['id'] ?? $_POST['job_id'] ?? 0), $x['uid']);
    if (!$r || !empty($r['deleted_at'])) return pl_jobs_404();
    if ($r['status'] === 'closed') return ['message' => 'This job is already closed.'];
    pl_entity_update($E, (int)$r['id'], ['status' => 'closed', 'closed_at' => date('Y-m-d H:i:s')]);
    pl_audit('app_close', 'job', (int)$r['id'], null, $r['community_id'] ? (int)$r['community_id'] : null);
    // tell the people still waiting on this job
    foreach (rows("SELECT id, user_id FROM jobs_applications WHERE job_id=? AND user_id IS NOT NULL AND status IN ('applied','viewed','shortlisted')", [$r['id']]) as $a)
        pl_notify_user((int)$a['user_id'], $r['community_id'] ? (int)$r['community_id'] : null, 'Job closed',
            'The job "' . $r['job_title'] . '" at ' . $r['company_name'] . ' is now closed and no longer takes applications.', 'job_application', 'jobs_applications', (int)$a['id']);
    return ['message' => 'Job closed. It no longer takes applications.', 'item' => pl_job_out(pl_entity_row($E, (int)$r['id']), $x['uid'], true)];
});

pl_action('jobs_submit', function ($x) {
    $E = pl_entity('job');
    $r = pl_api_own($E, (int)($_POST['id'] ?? $_POST['job_id'] ?? 0), $x['uid']);
    if (!$r || !empty($r['deleted_at'])) return pl_jobs_404();
    if ($r['status'] !== 'draft') return pl_jobs_err('Only draft jobs can be submitted for approval.');
    if (!$r['application_email'] && !$r['application_url'] && !$r['whatsapp']) return pl_jobs_err('Add at least one way to apply: email, application URL or WhatsApp number.');
    pl_entity_update($E, (int)$r['id'], ['status' => 'pending']);
    pl_audit('app_submit', 'job', (int)$r['id'], $r['job_title'], $r['community_id'] ? (int)$r['community_id'] : null);
    return ['message' => 'Job submitted for approval.', 'item' => pl_job_out(pl_entity_row($E, (int)$r['id']), $x['uid'], true)];
});

/* ---------- recently viewed (recorded when a member opens a job) ---------- */

$__jobDetails = $GLOBALS['PL_ACTIONS']['jobs_details']['fn'];
$GLOBALS['PL_ACTIONS']['jobs_details']['fn'] = function ($x) use ($__jobDetails) {
    $res = $__jobDetails($x);
    if (($res['item']['status_public'] ?? '') === 'deleted') return pl_jobs_404();
    if ($x['uid'] && !empty($res['item']['id']) && empty($res['item']['is_own'])) {
        db()->prepare('INSERT INTO job_recent_views (user_id, job_id, viewed_at) VALUES (?,?,NOW()) ON DUPLICATE KEY UPDATE viewed_at=NOW()')->execute([$x['uid'], (int)$res['item']['id']]);
        // keep the last 50 per member
        $cut = rows('SELECT viewed_at FROM job_recent_views WHERE user_id=? ORDER BY viewed_at DESC LIMIT 1 OFFSET 50', [$x['uid']])[0]['viewed_at'] ?? null;
        if ($cut) db()->prepare('DELETE FROM job_recent_views WHERE user_id=? AND viewed_at <= ?')->execute([$x['uid'], $cut]);
    }
    return $res;
};
unset($__jobDetails);

/* jobs the member can see right now, with extra conditions: [items, total] */
function pl_jobs_pick(array $x, string $from, string $where, array $args, string $order, int $limit, int $offset = 0): array {
    $E = pl_entity('job'); $a = [];
    $w = pl_ent_where($E, $x['cid'], $a) . pl_job_blocked_sql($x['uid'], $a);
    $all = array_merge($args, $a);
    $total = (int)scalar("SELECT COUNT(*) FROM $from WHERE $where AND $w", $all);
    $list = rows("SELECT t.* FROM $from WHERE $where AND $w ORDER BY $order LIMIT $limit OFFSET $offset", $all);
    return [pl_jobs_items($list, $x['uid']), $total];
}

pl_action('jobs_recently_viewed', function ($x) {
    [$page, $per] = pl_api_page();
    [$items, $total] = pl_jobs_pick($x, 'job_recent_views v JOIN jobs t ON t.id=v.job_id', 'v.user_id=?', [$x['uid']], 'v.viewed_at DESC', $per, ($page - 1) * $per);
    return ['total' => $total, 'page' => $page, 'per' => $per, 'total_pages' => (int)ceil($total / $per), 'items' => $items];
}, false, false);

/* ---------- candidate job profile (name / mobile / email come from the PeopleLink account) ---------- */

const PL_JOB_CANDIDATE_FIELDS = ['qualification' => 160, 'profession' => 160, 'skills' => 2000, 'current_city' => 120, 'preferred_location' => 160, 'preferred_work_mode' => 30];

function pl_job_candidate(int $uid): array {
    $c = rows('SELECT * FROM job_candidates WHERE user_id=?', [$uid])[0] ?? [];
    $u = rows('SELECT name, email, phone, city FROM users WHERE id=?', [$uid])[0] ?? [];
    return ['full_name' => $u['name'] ?? '', 'mobile' => $u['phone'] ?? '', 'email' => $u['email'] ?? '',
        'qualification' => $c['qualification'] ?? '', 'profession' => $c['profession'] ?? '',
        'experience_years' => isset($c['experience_years']) ? (float)$c['experience_years'] : null, 'skills' => $c['skills'] ?? '',
        'current_city' => ($c['current_city'] ?? '') !== '' ? $c['current_city'] : ($u['city'] ?? ''), 'preferred_location' => $c['preferred_location'] ?? '',
        'preferred_category_id' => isset($c['preferred_category_id']) ? (int)$c['preferred_category_id'] : null, 'preferred_work_mode' => $c['preferred_work_mode'] ?? '',
        'is_complete' => !empty($c['skills']) && !empty($c['qualification']), 'updated_at' => $c['updated_at'] ?? null,
        'resume' => pl_job_saved_resume_out(pl_job_saved_resume($uid))];
}

pl_action('jobs_candidate_profile', fn($x) => ['profile' => pl_job_candidate($x['uid'])], false, false);

pl_action('jobs_candidate_profile_save', function ($x) {
    $v = [];
    foreach (PL_JOB_CANDIDATE_FIELDS as $k => $max) $v[$k] = mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
    if ($v['preferred_work_mode'] !== '' && !in_array($v['preferred_work_mode'], ['On-site', 'Remote', 'Hybrid'], true)) return pl_jobs_err('Choose On-site, Remote or Hybrid as the preferred work mode.');
    $exp = trim((string)($_POST['experience_years'] ?? ''));
    if ($exp !== '' && (!is_numeric($exp) || $exp < 0 || $exp > 60)) return pl_jobs_err('Experience must be a number of years between 0 and 60.');
    $cat = (int)($_POST['preferred_category_id'] ?? 0);
    if ($cat && !scalar("SELECT COUNT(*) FROM categories WHERE id=? AND module='jobs'", [$cat])) $cat = 0;
    db()->prepare('INSERT INTO job_candidates (user_id, qualification, profession, experience_years, skills, current_city, preferred_location, preferred_category_id, preferred_work_mode)
        VALUES (?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE qualification=VALUES(qualification), profession=VALUES(profession), experience_years=VALUES(experience_years), skills=VALUES(skills),
        current_city=VALUES(current_city), preferred_location=VALUES(preferred_location), preferred_category_id=VALUES(preferred_category_id), preferred_work_mode=VALUES(preferred_work_mode)')
        ->execute([$x['uid'], $v['qualification'] ?: null, $v['profession'] ?: null, $exp === '' ? null : round((float)$exp, 1), $v['skills'] ?: null,
            $v['current_city'] ?: null, $v['preferred_location'] ?: null, $cat ?: null, $v['preferred_work_mode'] ?: null]);
    return ['message' => 'Job profile saved.', 'profile' => pl_job_candidate($x['uid'])];
});

/* ---------- recommended jobs: simple rules on the job profile (no AI) ---------- */

function pl_jobs_recommend(array $x, int $limit, int $offset = 0): array {
    $uid = $x['uid']; $c = pl_job_candidate($uid);
    $parts = []; $args = [];
    $like = fn($s) => '%' . addcslashes($s, '%_\\') . '%';
    foreach (array_slice(array_filter(array_map('trim', preg_split('/[,;\n]+/', (string)$c['skills']))), 0, 8) as $sk)
        if (mb_strlen($sk) > 1) { $parts[] = '(t.required_skills LIKE ? OR t.job_title LIKE ?) * 3'; array_push($args, $like($sk), $like($sk)); }
    if ($c['profession'] !== '') { $parts[] = '(t.job_title LIKE ?) * 4'; $args[] = $like($c['profession']); }
    if ($c['qualification'] !== '') { $parts[] = '(t.qualification LIKE ?)'; $args[] = $like($c['qualification']); }
    if ($c['preferred_category_id']) { $parts[] = '(t.category_id = ?) * 3'; $args[] = $c['preferred_category_id']; }
    foreach (array_unique(array_filter([$c['preferred_location'], $c['current_city']])) as $loc) { $parts[] = '(t.city LIKE ? OR t.location LIKE ? OR t.state LIKE ?) * 2'; array_push($args, $like($loc), $like($loc), $like($loc)); }
    if ($c['preferred_work_mode'] !== '') { $parts[] = '(t.work_mode = ?)'; $args[] = $c['preferred_work_mode']; }
    $basedOn = 'profile';
    if (!$parts) { // no job profile yet: categories of jobs the member opened or applied to
        $cats = array_column(rows('SELECT DISTINCT j.category_id FROM jobs j WHERE j.category_id IS NOT NULL AND (j.id IN (SELECT job_id FROM job_recent_views WHERE user_id=?) OR j.id IN (SELECT job_id FROM jobs_applications WHERE user_id=?)) LIMIT 5', [$uid, $uid]), 'category_id');
        if ($cats) { $parts[] = '(t.category_id IN (' . implode(',', array_map('intval', $cats)) . ')) * 3'; $basedOn = 'activity'; }
    }
    $score = $parts ? '(' . implode(' + ', $parts) . ')' : '0';
    if (!$parts) $basedOn = 'latest';
    $where = '(t.user_id IS NULL OR t.user_id<>?) AND t.id NOT IN (SELECT job_id FROM jobs_applications WHERE user_id=?)' . ($parts ? " AND $score > 0" : '');
    // the score is used twice (filter + order), so its arguments go in twice
    $whereArgs = array_merge([$uid, $uid], $parts ? $args : []);
    $E = pl_entity('job'); $a = [];
    $w = pl_ent_where($E, $x['cid'], $a) . pl_job_blocked_sql($uid, $a);
    $total = (int)scalar("SELECT COUNT(*) FROM jobs t WHERE $where AND $w", array_merge($whereArgs, $a));
    $list = rows("SELECT t.* FROM jobs t WHERE $where AND $w ORDER BY " . ($parts ? "$score DESC, " : '') . "t.is_featured DESC, t.id DESC LIMIT $limit OFFSET $offset", array_merge($whereArgs, $a, $parts ? $args : []));
    return ['based_on' => $basedOn, 'profile_complete' => $c['is_complete'], 'total' => $total, 'items' => pl_jobs_items($list, $uid)];
}

pl_action('jobs_recommended', function ($x) {
    [$page, $per] = pl_api_page();
    $r = pl_jobs_recommend($x, $per, ($page - 1) * $per);
    return $r + ['page' => $page, 'per' => $per, 'total_pages' => (int)ceil($r['total'] / $per)];
}, false, false);

/* ---------- jobs home: everything the Jobs home screen needs in one call ---------- */

pl_action('jobs_home', function ($x) {
    pl_jobs_daily();
    $n = max(1, min(12, (int)($_REQUEST['per'] ?? 6)));
    [$community, $cTotal] = $x['cid'] ? pl_jobs_pick($x, 'jobs t', "t.visibility_type='community'", [], 't.is_featured DESC, t.priority DESC, t.id DESC', $n) : [[], 0];
    [$global, $gTotal] = pl_jobs_pick($x, 'jobs t', "t.visibility_type='global'", [], 't.is_featured DESC, t.priority DESC, t.id DESC', $n);
    [$closing] = pl_jobs_pick($x, 'jobs t', 't.closing_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY', [], 't.closing_date ASC', $n);
    $out = ['counts' => ['community' => $cTotal, 'global' => $gTotal], 'community_jobs' => $community, 'global_jobs' => $global, 'closing_soon' => $closing,
        'categories' => pl_categories('jobs')];
    if ($x['uid']) {
        $out['recommended'] = pl_jobs_recommend($x, $n)['items'];
        [$out['recently_viewed']] = pl_jobs_pick($x, 'job_recent_views v JOIN jobs t ON t.id=v.job_id', 'v.user_id=?', [$x['uid']], 'v.viewed_at DESC', $n);
        $out['my'] = ['saved' => (int)scalar("SELECT COUNT(*) FROM favourites WHERE user_id=? AND entity='jobs'", [$x['uid']]),
            'applications' => (int)scalar('SELECT COUNT(*) FROM jobs_applications WHERE user_id=?', [$x['uid']]),
            'posted' => (int)scalar('SELECT COUNT(*) FROM jobs WHERE user_id=? AND deleted_at IS NULL', [$x['uid']])];
    }
    return $out;
}, true, false);

/* ---------- block / unblock an employer (their jobs are hidden from this member) ---------- */

function pl_jobs_employer_id(): int {
    $emp = (int)($_POST['employer_id'] ?? $_POST['user_id'] ?? 0);
    if (!$emp && ($jid = (int)($_POST['job_id'] ?? $_POST['id'] ?? 0))) $emp = (int)scalar('SELECT user_id FROM jobs WHERE id=?', [$jid]);
    return $emp;
}

pl_action('jobs_block_employer', function ($x) {
    $emp = pl_jobs_employer_id();
    if (!$emp || !scalar('SELECT COUNT(*) FROM users WHERE id=?', [$emp])) return pl_jobs_err('Employer not found.', 'NOT_FOUND', 404);
    if ($emp === $x['uid']) return pl_jobs_err('You cannot block yourself.');
    db()->prepare('INSERT IGNORE INTO job_blocks (user_id, blocked_user_id) VALUES (?,?)')->execute([$x['uid'], $emp]);
    pl_audit('job_block', 'user', $emp, null, $x['cid'] ?: null);
    return ['message' => 'Employer blocked. You will no longer see their jobs.', 'blocked' => true];
});

pl_action('jobs_unblock_employer', function ($x) {
    $emp = pl_jobs_employer_id();
    db()->prepare('DELETE FROM job_blocks WHERE user_id=? AND blocked_user_id=?')->execute([$x['uid'], $emp]);
    return ['message' => 'Employer unblocked.', 'blocked' => false];
});

pl_action('jobs_blocked_employers', fn($x) => ['employers' => array_map(fn($r) => ['employer_id' => (int)$r['blocked_user_id'], 'name' => $r['name'],
    'company_name' => $r['company'], 'blocked_at' => $r['created_at']], rows('SELECT b.blocked_user_id, b.created_at, u.name,
    (SELECT j.company_name FROM jobs j WHERE j.user_id=b.blocked_user_id ORDER BY j.id DESC LIMIT 1) company FROM job_blocks b LEFT JOIN users u ON u.id=b.blocked_user_id
    WHERE b.user_id=? ORDER BY b.created_at DESC', [$x['uid']]))], false, false);

/* ---------- report reasons, subcategories, payment history ---------- */

pl_action('jobs_report_reasons', fn($x) => ['reasons' => PL_JOB_REPORT_REASONS], true, false);

pl_action('jobs_subcategories', function ($x) {
    $p = (int)($_REQUEST['category_id'] ?? $_REQUEST['parent_id'] ?? 0);
    return ['subcategories' => rows("SELECT id, parent_id, name, slug, icon FROM categories WHERE module='jobs' AND is_active=1 AND parent_id=? ORDER BY sort_order, name", [$p])];
}, true, false);

pl_action('jobs_payment_history', function ($x) {
    [$page, $per] = pl_api_page();
    $total = (int)scalar("SELECT COUNT(*) FROM transactions WHERE user_id=? AND module_key='jobs'", [$x['uid']]);
    $list = rows("SELECT * FROM transactions WHERE user_id=? AND module_key='jobs' ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per), [$x['uid']]);
    return ['total' => $total, 'page' => $page, 'per' => $per, 'total_pages' => (int)ceil($total / $per),
        'items' => array_map(fn($t) => ['id' => (int)$t['id'], 'transaction_id' => $t['txn_code'] ?: 'TXN' . $t['id'], 'package' => $t['package_name'], 'amount' => (float)$t['amount'],
            'status' => $t['status'], 'date' => $t['paid_at'] ?: $t['created_at'], 'razorpay_payment_id' => $t['razorpay_payment_id'],
            'receipt_url' => $t['status'] === 'paid' ? DASHBOARD_URL . 'api.php?action=payment_receipt&id=' . (int)$t['id'] : null], $list)];
}, false, false);

foreach (['jobs_home', 'jobs_recently_viewed', 'jobs_candidate_profile', 'jobs_candidate_profile_save', 'jobs_blocked_employers', 'jobs_block_employer', 'jobs_unblock_employer',
    'jobs_report_reasons', 'jobs_subcategories', 'jobs_payment_history', 'jobs_delete', 'jobs_close', 'jobs_submit'] as $__a) pl_action_nocomm($__a);

/* ---------- the action names used in the client's specification (section 56) -> the same actions ---------- */

foreach ([
    'jobs_list' => 'jobs_list', 'job_details' => 'jobs_details', 'search_jobs' => 'jobs_search', 'job_filters' => 'jobs_filters',
    'create_job' => 'jobs_create', 'update_job' => 'jobs_update', 'my_posted_jobs' => 'jobs_my', 'close_job' => 'jobs_close', 'delete_job' => 'jobs_delete',
    'renew_job' => 'jobs_renew', 'submit_job' => 'jobs_submit',
    'apply_job' => 'jobs_apply', 'my_applications' => 'jobs_my_applications', 'application_details' => 'jobs_application_details',
    'update_application_status' => 'jobs_application_update_status', 'job_applications' => 'jobs_applications',
    'upload_resume' => 'jobs_resume_upload', 'my_resume' => 'jobs_resume', 'replace_resume' => 'jobs_resume_replace', 'delete_resume' => 'jobs_resume_delete',
    'save_job' => 'jobs_save', 'unsave_job' => 'jobs_unsave', 'saved_jobs' => 'jobs_saved',
    'recently_viewed_jobs' => 'jobs_recently_viewed', 'recommended_jobs' => 'jobs_recommended',
    'job_categories' => 'jobs_categories', 'job_subcategories' => 'jobs_subcategories',
    'job_packages' => 'jobs_packages', 'job_package_details' => 'jobs_package_details', 'active_job_package' => 'jobs_active_package', 'job_package_history' => 'jobs_package_history',
    'create_job_payment_order' => 'jobs_package_purchase', 'verify_job_payment' => 'jobs_payment_verify', 'job_payment_history' => 'jobs_payment_history',
    'job_notifications' => 'jobs_notifications', 'mark_job_notification_read' => 'notification_read',
    'report_job' => 'jobs_report', 'block_employer' => 'jobs_block_employer', 'unblock_employer' => 'jobs_unblock_employer',
    'candidate_profile' => 'jobs_candidate_profile', 'save_candidate_profile' => 'jobs_candidate_profile_save',
] as $__alias => $__real) if ($__alias !== $__real && isset($GLOBALS['PL_ACTIONS'][$__real])) $GLOBALS['PL_ACTIONS'][$__alias] = $GLOBALS['PL_ACTIONS'][$__real];
unset($__a, $__alias, $__real);
