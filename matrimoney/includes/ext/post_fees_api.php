<?php
// Events & Advertisements API on top of the shared module actions: package and date rules, posting fee, renewal, homepage banner.
// ads_packages, ads_banner, ads_renew; ads_create / ads_update / ads_my and events_create / events_update / events_my are extended here.

/* photos and video are checked before anything is saved */
function pl_ads_files_error(array $E): ?string {
    foreach (pl_files_list(array_diff_key(pl_api_files($E), ['video_file' => 1])) as $f) if ($e = pl_upload_error($f, false, (int)pl_setting('ads_photo_mb'))) return $e;
    return null;
}
function pl_ads_date(string $k): ?string {
    $v = trim((string)($_POST[$k] ?? ''));
    return $v !== '' && ($t = strtotime($v)) ? date('Y-m-d', $t) : null;
}
/* fee on: the post waits as a draft until it is paid */
function pl_ads_hold(string $kind, array $res): array {
    $E = pl_entity($kind); $id = (int)$res['id'];
    db()->prepare("UPDATE {$E['table']} SET status='draft', payment_status='pending' WHERE id=?")->execute([$id]);
    if (isset($res['item'])) $res['item'] = ['status' => 'draft', 'payment_status' => 'pending'] + $res['item'];
    $pay = pl_ads_pay_info($kind, pl_entity_row($E, $id));
    return ['message' => $E['label'] . ' saved. Pay ₹' . number_format($pay['amount']) . ' to publish it.', 'payment_required' => true, 'payment' => $pay] + $res;
}

pl_mp_wrap('ads_create', function ($x, $next) {
    $E = pl_entity('ad'); $fee = pl_ads_fee_on('ad');
    $pk = pl_ads_pick_package((int)($_POST['package_id'] ?? 0));
    if (!$pk) return ['error' => 'Choose an advertisement package.', 'code' => 'VALIDATION_ERROR'];
    $start = pl_ads_date('start_date') ?? date('Y-m-d');
    if ($start < date('Y-m-d')) return ['error' => 'The start date cannot be in the past.', 'code' => 'VALIDATION_ERROR'];
    if (empty($_FILES['banner']['name']) && !pl_files_list(pl_api_files($E))) return ['error' => 'Add at least one photo.', 'code' => 'VALIDATION_ERROR'];
    if ($err = pl_ads_files_error($E)) return ['error' => $err, 'code' => 'VALIDATION_ERROR'];
    $_POST = ['package_id' => $pk['id'], 'start_date' => $start, 'end_date' => pl_ads_end($start, (int)$pk['validity_days']), 'visibility_type' => 'global'] + $_POST;
    $GLOBALS['PL_AN_QUIET'] = $fee;
    $res = $next($x);
    $GLOBALS['PL_AN_QUIET'] = false;
    return $fee && empty($res['error']) ? pl_ads_hold('ad', $res) : $res;
});

pl_mp_wrap('ads_update', function ($x, $next) {
    $E = pl_entity('ad'); $r = pl_api_own($E, (int)($_POST['id'] ?? 0), (int)$x['uid']);
    if (!$r) return ['error' => 'Advertisement not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    if ($r['status'] === 'expired') return ['error' => 'This advertisement has expired. Renew it first, then edit it.', 'code' => 'VALIDATION_ERROR'];
    if ($err = pl_ads_files_error($E)) return ['error' => $err, 'code' => 'VALIDATION_ERROR'];
    $fee = pl_ads_fee_on('ad'); $paid = $r['payment_status'] === 'paid';
    unset($_POST['end_date'], $_POST['visibility_type']);
    // dates and package are fixed once the ad was live; the package also once it is paid
    $pkId = (int)$r['package_id'];
    if (!empty($r['approved_by'])) unset($_POST['start_date'], $_POST['package_id']);
    else {
        if ($paid) unset($_POST['package_id']);
        elseif (isset($_POST['package_id'])) {
            if (!($pk = pl_ads_pick_package((int)$_POST['package_id']))) return ['error' => 'Choose an advertisement package.', 'code' => 'VALIDATION_ERROR'];
            $_POST['package_id'] = $pkId = (int)$pk['id'];
        }
        $start = pl_ads_date('start_date') ?? (string)$r['start_date'];
        if ($start !== (string)$r['start_date'] && $start < date('Y-m-d')) return ['error' => 'The start date cannot be in the past.', 'code' => 'VALIDATION_ERROR'];
        if ($pkId && $start) { $_POST['start_date'] = $start; $_POST['end_date'] = pl_ads_end($start, pl_ads_days($pkId)); }
    }
    $GLOBALS['PL_AN_QUIET'] = $fee && !$paid && $r['status'] === 'draft';
    $res = $next($x);
    $GLOBALS['PL_AN_QUIET'] = false;
    if (!empty($res['error']) || $r['status'] !== 'draft') return $res;
    if ($fee && !$paid) return pl_ads_hold('ad', $res + ['id' => (int)$r['id']]);
    pl_entity_update($E, (int)$r['id'], ['status' => 'pending'] + ($paid ? [] : ['payment_status' => 'not_required']));
    return ['message' => 'Sent for approval.'] + $res;
});

function pl_event_input_error(?array $r): ?string {
    $from = pl_ads_date('event_date') ?? ($r['event_date'] ?? null);
    $to = array_key_exists('end_date', $_POST) ? pl_ads_date('end_date') : ($r['end_date'] ?? null);
    if ($from && $from < date('Y-m-d') && $from !== ($r['event_date'] ?? null)) return 'The event date cannot be in the past.';
    if ($from && $to && $to < $from) return 'The end date must be on or after the event date.';
    if (pl_event_days($from, $to) > PL_EVENT_MAX_DAYS) return 'An event can run for up to ' . PL_EVENT_MAX_DAYS . ' days.';
    $cat = isset($_POST['category_id']) ? pl_cat_id('events', $_POST['category_id']) : (int)($r['category_id'] ?? 0);
    if ($cat && (pl_cat_names()[$cat] ?? '') === 'Live Streaming Events' && trim((string)($_POST['live_link'] ?? $r['live_link'] ?? '')) === '') return 'Add the live stream link.';
    return pl_ads_files_error(pl_entity('event'));
}

pl_mp_wrap('events_create', function ($x, $next) {
    if ($err = pl_event_input_error(null)) return ['error' => $err, 'code' => 'VALIDATION_ERROR'];
    $fee = pl_ads_fee_on('event');
    $GLOBALS['PL_AN_QUIET'] = $fee;
    $res = $next($x);
    $GLOBALS['PL_AN_QUIET'] = false;
    if (!empty($res['error'])) return $res;
    db()->prepare('UPDATE events SET contact_public=1 WHERE id=?')->execute([(int)$res['id']]);
    if ($fee) return pl_ads_hold('event', $res);
    // posted without a fee: these days count as settled, days added later do not
    $r = pl_entity_row(pl_entity('event'), (int)$res['id']);
    db()->prepare('UPDATE events SET paid_days=? WHERE id=?')->execute([pl_event_days($r['event_date'], $r['end_date']), (int)$r['id']]);
    return $res;
});

pl_mp_wrap('events_update', function ($x, $next) {
    $E = pl_entity('event'); $r = pl_api_own($E, (int)($_POST['id'] ?? 0), (int)$x['uid']);
    if (!$r) return ['error' => 'Event not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    if ($r['status'] !== 'draft' && ($r['end_date'] ?: $r['event_date']) < date('Y-m-d')) return ['error' => 'This event is over. Please post a new event.', 'code' => 'VALIDATION_ERROR'];
    if ($err = pl_event_input_error($r)) return ['error' => $err, 'code' => 'VALIDATION_ERROR'];
    if ($r['paid_days'] === null && $r['payment_status'] !== 'pending') // posted before the fee existed
        db()->prepare('UPDATE events SET paid_days=? WHERE id=?')->execute([$r['paid_days'] = pl_event_days($r['event_date'], $r['end_date']), (int)$r['id']]);
    // days still to be paid: the admin hears about it after the payment
    $to = array_key_exists('end_date', $_POST) ? pl_ads_date('end_date') : $r['end_date'];
    $GLOBALS['PL_AN_QUIET'] = pl_ads_fee_on('event') && pl_event_days(pl_ads_date('event_date') ?? $r['event_date'], $to) > (int)$r['paid_days'];
    $res = $next($x);
    $GLOBALS['PL_AN_QUIET'] = false;
    if (!empty($res['error'])) return $res;
    db()->prepare('UPDATE events SET contact_public=1, updated_at=updated_at WHERE id=?')->execute([(int)$r['id']]);
    $now = pl_entity_row($E, (int)$r['id']); $due = pl_event_due_days($now);
    if ($due && pl_ads_fee_on('event')) return pl_ads_hold('event', $res + ['id' => (int)$r['id']]);
    if ($r['status'] !== 'draft') return $res;
    pl_entity_update($E, (int)$r['id'], ['status' => 'pending', 'payment_status' => (int)$now['paid_txn_id'] ? 'paid' : 'not_required', 'paid_days' => pl_event_days($now['event_date'], $now['end_date'])]);
    return ['message' => 'Sent for approval.'] + $res;
});

/* My posts: what is still to be paid, days left and whether it can be renewed */
foreach (['ads_my' => 'ad', 'events_my' => 'event'] as $__a => $__k) pl_mp_wrap($__a, function ($x, $next) use ($__k) {
    pl_ads_daily();
    $res = $next($x); $E = pl_entity($__k);
    foreach ($res['items'] ?? [] as $i => $o) {
        $r = pl_entity_row($E, (int)$o['id']); if (!$r) continue;
        $due = $r['status'] === 'draft' && $r['payment_status'] === 'pending' && pl_ads_fee_on($__k);
        $res['items'][$i] = array_merge($o, ['status' => $r['status'], 'payment_status' => $r['payment_status'], 'payment_due' => $due, 'rejection_reason' => $r['rejection_reason']],
            $due ? ['payment' => pl_ads_pay_info($__k, $r)] : [],
            $__k === 'ad' ? ['can_renew' => pl_ads_can_renew($r), 'days_left' => $r['status'] === 'approved' && $r['end_date'] ? max(0, (int)round((strtotime($r['end_date']) - strtotime('today')) / 86400)) : null] : []);
    }
    return $res;
});
unset($__a, $__k);
// the second names of these actions follow the same rules
foreach (['ads', 'events'] as $__p) { pl_mp_alias($__p . '_post', $__p . '_create'); pl_mp_alias($__p . '_edit', $__p . '_update'); }
unset($__p);

/* prices are shown only after login */
pl_action('ads_packages', function () {
    $ev = pl_event_fee();
    return ['fee_enabled' => pl_ads_fee_on('ad'), 'packages' => array_map('pl_ads_package_out', pl_ads_packages()),
        'event_fee_enabled' => pl_ads_fee_on('event'), 'event_fee_per_day' => $ev ? (float)$ev['price'] : 0, 'event_package_id' => $ev ? (int)$ev['id'] : null];
}, false, false);
pl_action_nocomm('ads_packages');

/* rotating homepage ads for the app: show each one for "interval" seconds, open ads_details on tap */
pl_action('ads_banner', fn($x) => ['interval' => max(2, (int)pl_setting('ads_banner_seconds')), 'ads' => pl_ads_banner((int)$x['cid'], $x['uid'], (int)($_GET['limit'] ?? 12))], true, false);
pl_action_nocomm('ads_banner');

/* with the fee on the app pays through payment_create_order (ref_entity=ad); without a fee the ad is extended here */
pl_action('ads_renew', function ($x) {
    $r = pl_api_own(pl_entity('ad'), (int)($_POST['id'] ?? 0), (int)$x['uid']);
    if (!$r) return ['error' => 'Advertisement not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    if (!pl_ads_can_renew($r)) return ['error' => 'Only a live or expired advertisement can be renewed.', 'code' => 'VALIDATION_ERROR'];
    $pk = pl_ads_pick_package((int)($_POST['package_id'] ?? 0) ?: (int)$r['package_id']);
    if (!$pk) return ['error' => 'Choose an advertisement package.', 'code' => 'VALIDATION_ERROR'];
    if (pl_ads_fee_on('ad'))
        return ['message' => 'Pay ₹' . number_format((float)$pk['price']) . ' to renew.', 'payment_required' => true, 'payment' => ['package_id' => (int)$pk['id'], 'package' => $pk['name'], 'amount' => (float)$pk['price']] + pl_ads_pay_info('ad', $r)];
    if ($r['status'] === 'approved' && $r['end_date'] > date('Y-m-d', strtotime('+' . max(PL_ADS_REMIND) . ' days'))) return ['error' => 'You can renew in the last ' . max(PL_ADS_REMIND) . ' days.', 'code' => 'VALIDATION_ERROR'];
    return ['message' => 'Renewed until ' . date('d M Y', strtotime(pl_ads_extend($r, (int)$pk['id'], null))) . '.'];
});
