<?php
// App API for the registry modules (Marketplace, Directory, Near Me, Events, Ads, Support, Leadership, Community Home/About).
// Every module with an 'api' prefix gets: {p}_list {p}_search {p}_filters {p}_details {p}_categories {p}_create {p}_update {p}_delete {p}_my
// {p}_upload {p}_photo_delete {p}_save {p}_saved {p}_enquiry {p}_enquiries {p}_report {p}_close  (only those the module supports).

function pl_api_page(): array { return [max(1, (int)($_REQUEST['page'] ?? 1)), max(1, min(50, (int)($_REQUEST['per'] ?? (pl_setting('default_per_page') ?: 20))))]; }

function pl_api_visible(array $E, int $id, int $cid, ?int $uid): ?array {
    $a = []; $w = pl_ent_where($E, $cid, $a);
    $r = rows("SELECT t.* FROM {$E['table']} t WHERE t.id=? AND $w", array_merge([$id], $a))[0] ?? null;
    if ($r) return $r;
    $own = $uid ? pl_entity_row($E, $id) : null;
    return $own && (int)$own['user_id'] === $uid ? $own : null;
}

function pl_api_own(array $E, int $id, int $uid): ?array {
    $r = $id ? pl_entity_row($E, $id) : null;
    return $r && (int)$r['user_id'] === $uid ? $r : null;
}

function pl_api_files(array $E): array {
    $out = [];
    foreach ($_FILES as $k => $f) if (!isset($E['fields'][$k])) $out[$k] = $f;
    return $out;
}

function pl_api_details(array $E, array $r, ?int $uid): array {
    $own = $uid && (int)$r['user_id'] === $uid;
    if (!$own) db()->prepare("UPDATE {$E['table']} SET views=views+1, updated_at=updated_at WHERE id=?")->execute([$r['id']]);
    $o = pl_ent_out($E, $r, $uid, true);
    if ($E['save']) $o['saved'] = $uid ? (bool)scalar('SELECT COUNT(*) FROM favourites WHERE user_id=? AND entity=? AND entity_id=?', [$uid, $E['table'], $r['id']]) : false;
    if ($own && $E['enquiry']) $o['enquiry_count'] = scalar('SELECT COUNT(*) FROM enquiries WHERE entity=? AND entity_id=?', [$E['table'], $r['id']]);
    if ($own) $o['views'] = (int)$r['views'];
    if (in_array($E['key'], ['event', 'ad'], true) && $r['status'] === 'approved') $o['share'] = pl_share_links($E['key'] === 'ad', (int)$r['id'], (string)$r['title']);
    return $o;
}

function pl_api_create(array $E, array $x): array {
    [$cols, $err] = pl_entity_input($E, $_POST, $_FILES, false, null, true);
    if ($err) return ['error' => $err, 'code' => 'VALIDATION_ERROR'];
    if ($E['key'] === 'support' && pl_emg_is($cols) && ($err = pl_emg_check(pl_emg_clean($cols), count(pl_files_list(pl_api_files($E)))))) return ['error' => $err, 'code' => 'VALIDATION_ERROR'];
    if ($E['key'] === 'directory' && ($err = pl_dir_duplicate($cols, (int)$x['cid'], (int)$x['uid']))) return ['error' => $err, 'code' => 'DUPLICATE', '_code' => 409];
    $meta = ['community_id' => $E['scope'] === 'global' ? null : $x['cid'], 'user_id' => $x['uid'], 'created_by' => $x['uid'],
        'visibility_type' => $E['scope'] === 'mixed' && ($_POST['visibility_type'] ?? '') === 'global' ? 'global' : ($E['scope'] === 'global' ? 'global' : 'community'), $E['active_col'] => 1];
    if ($E['statuses']) $meta[$E['status_col']] = $E['statuses'][0];
    if ($E['key'] === 'support' && empty($cols['contact_name'])) $cols['contact_name'] = $x['user']['name'];
    $id = pl_entity_insert($E, $cols, $meta);
    $warn = null;
    if (($E['gallery'] || $E['files']) && pl_files_list(pl_api_files($E))) { $r = pl_media_add($E, $id, pl_api_files($E), $x['uid']); $warn = $r['error'] ?? null; }
    pl_geo_fill($E, $id);
    pl_audit('app_create', $E['key'], $id, pl_entity_title($E, $cols), $x['cid'] ?: null);
    $row = pl_entity_row($E, $id);
    if ($E['key'] === 'support') pl_notify_user($x['uid'], $x['cid'] ?: null, 'Request received', 'Your request "' . $row['title'] . '" (' . $row['request_code'] . ') was received. The admin will check it and you will be told once it is reviewed.', 'support', 'support_requests', $id);
    return ['message' => $E['label'] . ($E['statuses'] ? ' submitted for approval.' : ' saved.'), 'id' => $id, 'item' => pl_ent_out($E, $row, $x['uid'], true)] + ($warn ? ['upload_error' => $warn] : []);
}

function pl_api_update(array $E, array $x, ?array $r): array {
    if (!$r) return ['error' => $E['label'] . ' not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    if ($E['closable'] && $r[$E['status_col']] === 'closed') return ['error' => 'This ' . strtolower($E['label']) . ' is closed.', 'code' => 'VALIDATION_ERROR'];
    [$cols, $err] = pl_entity_input($E, $_POST, $_FILES, false, $r, false);
    if ($err) return ['error' => $err, 'code' => 'VALIDATION_ERROR'];
    if ($E['key'] === 'support' && pl_emg_is($cols + $r) && ($err = pl_emg_check(pl_emg_clean($cols + $r), count(pl_media($E, (int)$r['id'])) + count(pl_files_list(pl_api_files($E)))))) return ['error' => $err, 'code' => 'VALIDATION_ERROR'];
    $who = array_intersect_key($cols, array_flip(['profile_type', 'name', 'business_name', 'phone', 'city', 'area', 'category_id']));
    if ($E['key'] === 'directory' && $who != array_intersect_key($r, $who) && ($err = pl_dir_duplicate($cols + $r, (int)$r['community_id'], (int)$x['uid'], (int)$r['id']))) return ['error' => $err, 'code' => 'DUPLICATE', '_code' => 409];
    if ($E['scope'] === 'mixed' && in_array($_POST['visibility_type'] ?? '', ['community', 'global'], true)) $cols['visibility_type'] = $_POST['visibility_type'];
    $re = $E['statuses'] && in_array($r[$E['status_col']], ['approved', 'rejected', 'more_info'], true) && in_array('pending', $E['statuses'], true);
    // modules with 'reapprove_fields': an approved item goes back to review only when one of those fields really changed
    if ($re && !empty($E['reapprove_fields']) && $r[$E['status_col']] === 'approved') {
        $re = false;
        foreach ($E['reapprove_fields'] as $c) if (array_key_exists($c, $cols)) {
            $a = $cols[$c]; $b = $r[$c] ?? null;
            if (is_numeric($a) && is_numeric($b) ? (float)$a != (float)$b : trim((string)$a) !== trim((string)$b)) { $re = true; break; }
        }
    }
    if ($re) $cols[$E['status_col']] = 'pending';
    foreach ($E['fields'] as $c => $f) if (in_array($f['type'], ['image', 'video'], true) && array_key_exists($c, $cols) && $cols[$c] !== $r[$c]) pl_delete_file($r[$c]);
    // a changed address without new coordinates: look the location up again
    $addr = array_intersect_key($cols, array_flip(['address', 'area', 'city', 'state', 'pincode']));
    if (isset($E['fields']['latitude']) && !isset($cols['latitude']) && $addr && $addr != array_intersect_key($r, $addr)) { $cols['latitude'] = null; $cols['longitude'] = null; }
    pl_entity_update($E, (int)$r['id'], $cols);
    pl_geo_fill($E, (int)$r['id']);
    if (($E['gallery'] || $E['files']) && pl_files_list(pl_api_files($E))) pl_media_add($E, (int)$r['id'], pl_api_files($E), $x['uid']);
    pl_audit('app_update', $E['key'], (int)$r['id'], array_keys($cols), $r['community_id'] ? (int)$r['community_id'] : null);
    return ['message' => $re ? 'Updated and sent for re-approval.' : 'Updated.', 'item' => pl_ent_out($E, pl_entity_row($E, (int)$r['id']), $x['uid'], true)];
}

/** Seats already booked for an event (each registration can book 1–10 seats). */
function pl_event_seats_taken(int $id): int {
    return (int)scalar("SELECT COALESCE(SUM(GREATEST(COALESCE(seats,1),1)),0) FROM enquiries WHERE entity='events' AND entity_id=? AND kind='register'", [$id]);
}

function pl_api_enquiry(array $E, array $x, array $r, string $kind = 'enquiry'): array {
    if ((int)$r['user_id'] === $x['uid']) return ['error' => 'You cannot send an enquiry to yourself.', 'code' => 'VALIDATION_ERROR'];
    $msg = mb_substr(trim((string)($_POST['message'] ?? '')), 0, 3000);
    $seats = 1;
    if ($kind === 'register') {
        if (isset($r['registration_open']) && !(int)$r['registration_open']) return ['error' => 'Registration on PeopleLink is not open for this event.', 'code' => 'VALIDATION_ERROR'];
        if (!empty($r['registration_deadline']) && $r['registration_deadline'] < date('Y-m-d')) return ['error' => 'Registration for this event has closed.', 'code' => 'VALIDATION_ERROR'];
        if (scalar("SELECT COUNT(*) FROM enquiries WHERE entity=? AND entity_id=? AND user_id=? AND kind='register'", [$E['table'], $r['id'], $x['uid']])) return ['error' => 'You are already registered for this event.', 'code' => 'VALIDATION_ERROR'];
        $seats = max(1, min(10, (int)($_POST['seats'] ?? $_POST['participants'] ?? 1)));
        $max = (int)($r['max_registrations'] ?? 0);
        if ($max) {
            $left = $max - pl_event_seats_taken((int)$r['id']);
            if ($left <= 0) return ['error' => 'Registrations are full for this event.', 'code' => 'VALIDATION_ERROR'];
            if ($seats > $left) return ['error' => 'Only ' . $left . ' seat' . ($left === 1 ? '' : 's') . ' left for this event.', 'code' => 'VALIDATION_ERROR'];
        }
    } elseif ($msg === '') return ['error' => 'Please write a message.', 'code' => 'VALIDATION_ERROR'];
    $phone = preg_replace('/[^\d+]/', '', (string)($_POST['phone'] ?? $x['user']['phone'] ?? ''));
    $email = trim((string)($_POST['email'] ?? $x['user']['email']));
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) return ['error' => 'Enter a valid email.', 'code' => 'VALIDATION_ERROR'];
    db()->prepare('INSERT INTO enquiries (entity, entity_id, community_id, user_id, owner_user_id, kind, name, phone, email, message, seats) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$E['table'], $r['id'], $r['community_id'], $x['uid'], $r['user_id'], $kind, mb_substr(trim((string)($_POST['name'] ?? $x['user']['name'])), 0, 120), mb_substr($phone, 0, 30), mb_substr($email, 0, 160), $msg, $seats]);
    $enqId = (int)db()->lastInsertId();
    $t = pl_entity_title($E, $r);
    admin_notify($kind === 'register' ? 'event' : 'enquiry', $kind === 'register' ? 'New event registration' : 'New enquiry: ' . $E['label'], $x['user']['name'] . ($kind === 'register' ? ' registered for ' : ' sent an enquiry about ') . "“{$t}”.", 'admin/enquiries.php', $r['community_id'] ? (int)$r['community_id'] : null, 'enquiries', $enqId);
    if ($r['user_id']) pl_notify_user((int)$r['user_id'], $r['community_id'] ? (int)$r['community_id'] : null, $kind === 'register' ? 'New event registration' : 'New enquiry',
        $x['user']['name'] . ($kind === 'register' ? ' registered for ' : ' sent an enquiry about ') . "\"$t\".", 'enquiry', $E['table'], (int)$r['id']);
    return ['message' => $kind === 'register' ? 'You are registered.' : 'Your enquiry has been sent.', 'enquiry_id' => $enqId];
}

/* The advanced filters of a module for the app: the same list as the website panel.
   params: the request names; suggestions: the field for the master data suggestions; multiple: send param[] several times (or values joined with "|") */
function pl_api_advanced(array $spec, array $fields = []): array {
    require_once dirname(__DIR__, 3) . '/first/_filters.php'; // labels and fixed choices
    $out = [];
    foreach ($spec as $k => $s) {
        $d = plf_def($k); $o = ['param' => $k, 'label' => $d[0]];
        if (!empty($fields[$k]['label'])) $o['label'] = $fields[$k]['label'];
        $own = array_values(pl_opts($fields[$k] ?? [])); // the choices of the module's own form come first
        $list = $own ?: ($s[0] === 'cases' ? array_keys($s[1]) : ($s[0] === 'edu' ? array_keys(PL_EDU_LEVELS) : ($d[1] === 'checks' ? array_values($d[2]) : (pl_mat_choices()[$k] ?? []))));
        if (in_array($s[0], ['age', 'min'], true)) $o += ['type' => 'range', 'params' => [$k . '_min', $k . '_max']];
        elseif (in_array($s[0], ['date', 'period'], true)) $o += ['type' => 'date_range', 'params' => [$k . '_from', $k . '_to']];
        elseif ($s[0] === 'flag') $o += ['type' => 'flag', 'value' => '1'];
        elseif ($list) $o += ['type' => 'choice', 'multiple' => true, 'options' => $list];
        else $o += ['type' => 'text', 'multiple' => true, 'suggestions' => $d[1] === 'text' && ($d[2] ?? 'off') !== 'off' ? $d[2] : null];
        $out[] = $o;
    }
    return $out;
}

function pl_api_filters(array $E): array {
    $out = [];
    foreach ($E['fields'] as $c => $f) {
        if (empty($f['filter'])) continue;
        $o = ['field' => $c, 'label' => $f['label'], 'type' => $f['type']];
        if ($f['type'] === 'select') $o['options'] = array_map(fn($k, $v) => ['value' => $k, 'label' => $v], array_keys(pl_opts($f)), pl_opts($f));
        if ($f['type'] === 'money') { $o['params'] = [$c . '_min', $c . '_max']; $mm = rows("SELECT MIN($c) mn, MAX($c) mx FROM {$E['table']}")[0]; $o['min'] = (float)$mm['mn']; $o['max'] = (float)$mm['mx']; }
        if ($f['type'] === 'date') $o['params'] = [$c, $c . '_from', $c . '_to'];
        $out[] = $o;
    }
    $sorts = ['recent', 'oldest'];
    if (isset($E['fields']['price'])) array_push($sorts, 'price_asc', 'price_desc');
    if (isset($E['fields']['event_date'])) array_push($sorts, 'date', 'date_desc');
    $more = pl_flt_for($E['key']);
    if ($E['key'] === 'mp_listing' && !empty($_REQUEST['category']) && is_numeric($_REQUEST['category'])) $own = pl_flt_mp_category((int)$_REQUEST['category'], (int)($_REQUEST['subcategory'] ?? 0));
    $adv = pl_api_advanced($more + ($own ?? []), $E['fields']);
    if (!empty($own)) foreach (pl_mp_fields((int)$_REQUEST['category'], (int)($_REQUEST['subcategory'] ?? 0)) as $x) foreach ($adv as &$o) if ($o['param'] === 'x_' . $x['key']) { // the category's own fields
        $o['label'] = $x['label']; if ($x['options'] && $x['type'] !== 'number') { $o['type'] = 'choice'; $o['options'] = array_values($x['options']); unset($o['suggestions']); }
    }
    unset($o);
    return ['filters' => $out, 'advanced' => $adv, 'sort' => $sorts, 'categories' => $E['cat'] ? pl_categories($E['cat']) : []];
}

function pl_api_register(string $key): void {
    $E = pl_entity($key); $p = $E['api'];
    $cid = fn($x) => !empty($E['public']) && !$x['cid'] ? pl_view_cid($x['user'], 0) : $x['cid'];
    $list = fn($x) => pl_ent_list($E, $cid($x), $_GET + $_POST, $x['uid'], ...pl_api_page());
    pl_action("{$p}_list", $list, true, false);
    pl_action("{$p}_search", $list, true, false);
    pl_action("{$p}_filters", fn($x) => pl_api_filters($E), true, false);
    pl_action("{$p}_details", function ($x) use ($E) {
        $r = pl_api_visible($E, (int)($_REQUEST['id'] ?? 0), $x['cid'], $x['uid']);
        // a shared event link opens for everyone; other lists stay with the member's own community
        if (!$r && !empty($E['public']) && (!$x['uid'] || $E['key'] === 'event')) $r = pl_api_visible($E, (int)($_REQUEST['id'] ?? 0), PL_ANY_COMMUNITY, null);
        return $r ? ['item' => pl_api_details($E, $r, $x['uid'])] : ['error' => $E['label'] . ' not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    }, true, false);
    if ($E['cat']) pl_action("{$p}_categories", fn($x) => ['categories' => pl_categories($E['cat'])], true, false);
    if (!empty($E['public'])) foreach (['list', 'search', 'details', 'filters', 'categories'] as $s) pl_action_nocomm("{$p}_$s");
    if ($E['user_post']) {
        pl_action("{$p}_create", fn($x) => pl_api_create($E, $x));
        pl_action("{$p}_update", fn($x) => pl_api_update($E, $x, pl_api_own($E, (int)($_POST['id'] ?? 0), $x['uid'])));
        pl_action("{$p}_delete", function ($x) use ($E) {
            $r = pl_api_own($E, (int)($_POST['id'] ?? 0), $x['uid']);
            if (!$r) return ['error' => $E['label'] . ' not found.', 'code' => 'NOT_FOUND', '_code' => 404];
            pl_entity_delete($E, (int)$r['id']); pl_audit('app_delete', $E['key'], (int)$r['id'], pl_entity_title($E, $r), $r['community_id'] ? (int)$r['community_id'] : null);
            return ['message' => $E['label'] . ' deleted.'];
        });
        pl_action("{$p}_my", function ($x) use ($E) {
            [$page, $per] = pl_api_page();
            $a = [$x['uid']]; $w = 't.user_id=?';
            foreach ($E['fixed'] as $k => $v) { $w .= " AND t.$k=?"; $a[] = $v; }
            if (!empty($_GET['status']) && in_array($_GET['status'], $E['statuses'], true)) { $w .= " AND t.{$E['status_col']}=?"; $a[] = $_GET['status']; }
            $total = scalar("SELECT COUNT(*) FROM {$E['table']} t WHERE $w", $a);
            $list = rows("SELECT t.* FROM {$E['table']} t WHERE $w ORDER BY t.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $a);
            $cov = pl_ent_covers($E, array_column($list, 'id'));
            return ['total' => $total, 'page' => $page, 'per' => $per, 'total_pages' => (int)ceil($total / $per),
                'items' => array_map(function ($r) use ($E, $x, $cov) { $r['_cover'] = $cov[$r['id']] ?? null; return pl_ent_out($E, $r, $x['uid']); }, $list)];
        }, false, false);
        if ($E['gallery'] || $E['files']) {
            pl_action("{$p}_upload", function ($x) use ($E) {
                $r = pl_api_own($E, (int)($_POST['id'] ?? 0), $x['uid']);
                return $r ? pl_media_add($E, (int)$r['id'], pl_api_files($E), $x['uid']) : ['error' => $E['label'] . ' not found.', 'code' => 'NOT_FOUND', '_code' => 404];
            });
            pl_action("{$p}_photo_delete", function ($x) use ($E) {
                $r = pl_api_own($E, (int)($_POST['id'] ?? 0), $x['uid']);
                if (!$r || !pl_media_delete($E, (int)$r['id'], (int)($_POST['photo_id'] ?? $_POST['media_id'] ?? 0))) return ['error' => 'Photo not found.', 'code' => 'NOT_FOUND', '_code' => 404];
                return ['message' => 'Removed.', 'media' => pl_media($E, (int)$r['id'])];
            });
            pl_action("{$p}_photo_primary", function ($x) use ($E) {
                $r = pl_api_own($E, (int)($_POST['id'] ?? 0), $x['uid']);
                if (!$r || !pl_media_primary($E, (int)$r['id'], (int)($_POST['photo_id'] ?? $_POST['media_id'] ?? 0))) return ['error' => 'Photo not found.', 'code' => 'NOT_FOUND', '_code' => 404];
                return ['message' => 'Main photo updated.', 'media' => pl_media($E, (int)$r['id'])];
            });
        }
    }
    if ($E['closable']) pl_action("{$p}_close", function ($x) use ($E) {
        $r = pl_api_own($E, (int)($_POST['id'] ?? 0), $x['uid']);
        if (!$r) return ['error' => $E['label'] . ' not found.', 'code' => 'NOT_FOUND', '_code' => 404];
        pl_entity_update($E, (int)$r['id'], [$E['status_col'] => 'closed', 'closed_at' => date('Y-m-d H:i:s')]);
        pl_audit('app_close', $E['key'], (int)$r['id'], null, $r['community_id'] ? (int)$r['community_id'] : null);
        return ['message' => $E['label'] . ' closed.'];
    });
    if ($E['save']) {
        pl_action("{$p}_save", function ($x) use ($E) {
            $id = (int)($_POST['id'] ?? 0);
            if (!pl_api_visible($E, $id, $x['cid'], $x['uid'])) return ['error' => $E['label'] . ' not found.', 'code' => 'NOT_FOUND', '_code' => 404];
            if (scalar('SELECT COUNT(*) FROM favourites WHERE user_id=? AND entity=? AND entity_id=?', [$x['uid'], $E['table'], $id])) {
                db()->prepare('DELETE FROM favourites WHERE user_id=? AND entity=? AND entity_id=?')->execute([$x['uid'], $E['table'], $id]);
                return ['saved' => false, 'message' => 'Removed from saved.'];
            }
            db()->prepare('INSERT INTO favourites (user_id, entity, entity_id) VALUES (?,?,?)')->execute([$x['uid'], $E['table'], $id]);
            return ['saved' => true, 'message' => 'Saved.'];
        });
        pl_action("{$p}_saved", fn($x) => pl_ent_list($E, $x['cid'], [], $x['uid'], ...array_merge(pl_api_page(), ['t.id IN (SELECT entity_id FROM favourites WHERE user_id=? AND entity=?)', [$x['uid'], $E['table']]])), false, false);
    }
    if ($E['enquiry']) {
        pl_action("{$p}_enquiry", function ($x) use ($E) {
            $r = pl_api_visible($E, (int)($_POST['id'] ?? 0), $x['cid'], $x['uid']);
            return $r ? pl_api_enquiry($E, $x, $r, in_array($_POST['kind'] ?? '', ['register', 'contact'], true) ? $_POST['kind'] : 'enquiry') : ['error' => $E['label'] . ' not found.', 'code' => 'NOT_FOUND', '_code' => 404];
        });
        pl_action("{$p}_enquiries", function ($x) use ($E) {
            $w = 'q.entity=? AND q.owner_user_id=?'; $a = [$E['table'], $x['uid']];
            if (!empty($_GET['id'])) { $w .= ' AND q.entity_id=?'; $a[] = (int)$_GET['id']; }
            return ['enquiries' => array_map(fn($q) => ['id' => (int)$q['id'], 'item_id' => (int)$q['entity_id'], 'item_title' => $q['item_title'], 'kind' => $q['kind'], 'name' => $q['name'],
                'phone' => $q['phone'], 'email' => $q['email'], 'message' => $q['message'], 'status' => $q['status'], 'created_at' => $q['created_at']],
                rows("SELECT q.*, t.{$E['title']} item_title FROM enquiries q LEFT JOIN {$E['table']} t ON t.id=q.entity_id WHERE $w ORDER BY q.id DESC LIMIT 200", $a))];
        }, false, false);
    }
    if ($E['report']) pl_action("{$p}_report", function ($x) use ($E) {
        $r = pl_api_visible($E, (int)($_POST['id'] ?? 0), $x['cid'], $x['uid']);
        if (!$r) return ['error' => $E['label'] . ' not found.', 'code' => 'NOT_FOUND', '_code' => 404];
        $res = pl_report_submit($x['user'], $x['cid'], 'report', pl_report_module_of($E['table']), (int)$r['id'], (string)($_POST['reason'] ?? ''), (string)($_POST['details'] ?? ''),
            $_FILES['attachment'] ?? null, (string)($_POST['type'] ?? ''));
        unset($res['already']);
        return $res;
    });
}

foreach (pl_entity_keys() as $__k) if (pl_entity($__k)['api']) pl_api_register($__k);
// names used in the scope document: marketplace_post / marketplace_edit, events_post, ads_edit ...
foreach (pl_entity_keys() as $__k) { $__E = pl_entity($__k); if ($__E['api'] && $__E['user_post']) {
    $GLOBALS['PL_ACTIONS'][$__E['api'] . '_post'] = $GLOBALS['PL_ACTIONS'][$__E['api'] . '_create'];
    $GLOBALS['PL_ACTIONS'][$__E['api'] . '_edit'] = $GLOBALS['PL_ACTIONS'][$__E['api'] . '_update'];
} }
$GLOBALS['PL_ACTIONS']['directory_professional_details'] = $GLOBALS['PL_ACTIONS']['directory_business_details'] = $GLOBALS['PL_ACTIONS']['directory_details'];
unset($__k, $__E);

/* The owner pauses (hides) or re-activates their own directory profile; the admin's Deactivate is separate (is_active) */
pl_action('directory_set_active', function ($x) {
    $E = pl_entity('directory');
    $r = pl_api_own($E, (int)($_POST['id'] ?? 0), (int)$x['uid']);
    if (!$r) return ['error' => 'Profile not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    $on = in_array(strtolower((string)($_POST['active'] ?? '1')), ['1', 'true', 'yes', 'on'], true);
    pl_entity_update($E, (int)$r['id'], ['is_paused' => $on ? 0 : 1]);
    pl_audit($on ? 'owner_activate' : 'owner_pause', $E['key'], (int)$r['id'], pl_entity_title($E, $r), $r['community_id'] ? (int)$r['community_id'] : null);
    return ['message' => $on ? 'Your profile is active again and visible in the directory.' : 'Your profile is paused. It is hidden from the directory until you activate it.', 'is_paused' => !$on];
});

/* ---------- Near Me: location layer over the Directory ---------- */

/* A typed place (city / area / PIN code) -> coordinates, cached so each place is looked up only once */
pl_need_table('geo_cache', "CREATE TABLE IF NOT EXISTS geo_cache (q VARCHAR(190) PRIMARY KEY, latitude DECIMAL(10,7) NULL, longitude DECIMAL(10,7) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
function pl_geocode_place(array $parts): ?array {
    $parts = array_values(array_filter(array_map(fn($v) => trim((string)$v), $parts), 'strlen'));
    if (!$parts) return null;
    $key = mb_substr(mb_strtolower(implode(', ', $parts)), 0, 190);
    $c = rows('SELECT latitude, longitude, created_at FROM geo_cache WHERE q=?', [$key])[0] ?? null;
    if ($c && ($c['latitude'] !== null || strtotime($c['created_at']) > time() - 86400)) return $c['latitude'] === null ? null : [(float)$c['latitude'], (float)$c['longitude']];
    // first: a directory profile in that place that already has coordinates (no outside call)
    $ll = null;
    if (count($parts) === 1) {
        $r = rows("SELECT AVG(latitude) la, AVG(longitude) lo FROM directory_profiles WHERE latitude IS NOT NULL AND (pincode=? OR LOWER(city)=LOWER(?) OR LOWER(area)=LOWER(?))", [$parts[0], $parts[0], $parts[0]])[0] ?? null;
        if ($r && $r['la'] !== null) $ll = [round((float)$r['la'], 7), round((float)$r['lo'], 7)];
    }
    $ll = $ll ?? pl_geocode(count($parts) === 1 ? [$parts[0], $parts[0]] : $parts);
    db()->prepare('REPLACE INTO geo_cache (q, latitude, longitude) VALUES (?,?,?)')->execute([$key, $ll[0] ?? null, $ll[1] ?? null]);
    return $ll;
}

function pl_near_me(array $x, array $f): array {
    if (!pl_setting('near_me_enabled')) return ['error' => 'Near Me is not available right now.', 'code' => 'DISABLED', '_code' => 403];
    $E = pl_entity('directory');
    $lat = is_numeric($f['lat'] ?? $f['latitude'] ?? null) ? (float)($f['lat'] ?? $f['latitude']) : null;
    $lng = is_numeric($f['lng'] ?? $f['longitude'] ?? null) ? (float)($f['lng'] ?? $f['longitude']) : null;
    $radius = min(max(1, (float)($f['radius'] ?? $f['distance'] ?? pl_setting('near_me_default_radius'))), max(1, pl_setting('near_me_max_radius')));
    $one = fn(string $k) => is_scalar($f[$k] ?? null) ? trim((string)$f[$k]) : '';
    $place = $one('place') ?: $one('location');
    $pin = preg_match('/^\d{6}$/', $one('pincode')) ? $one('pincode') : (preg_match('/^\d{6}$/', $place) ? $place : '');
    $city = $one('city'); $area = $one('area');
    // State / District / Mandal / Village / several cities chosen as filters: everything in those places, no distance
    $byPlace = false;
    foreach (['state', 'district', 'mandal', 'village', 'city'] as $k) if (($k !== 'city' || is_array($f['city'] ?? null)) && pl_flt_vals($f[$k] ?? null)) $byPlace = true;
    $nowhere = $lat === null && $place === '' && $pin === '' && $city === '' && $area === '';
    if ($nowhere && !$byPlace) return ['error' => 'Send your location (lat, lng), or a city, area or PIN code.', 'code' => 'VALIDATION_ERROR'];
    // manual location: look up its coordinates so results are still sorted by distance; otherwise match the text
    $center = null; $textWhere = ''; $ta = [];
    if ($lat === null && !$nowhere) {
        $ll = pl_geocode_place($pin !== '' ? [$pin] : ($place !== '' ? [$place] : [$area, $city]));
        if ($ll) { [$lat, $lng] = $ll; $center = ['lat' => $lat, 'lng' => $lng, 'label' => $pin ?: ($place ?: trim("$area, $city", ', ')), 'source' => 'place']; unset($f['city'], $f['area']); }
        else {
            foreach (array_filter([$pin, $place]) as $v) { $textWhere .= ' AND (t.pincode=? OR t.city LIKE ? OR t.area LIKE ? OR t.state LIKE ?)'; array_push($ta, $v, "%$v%", "%$v%", "%$v%"); }
        }
    } elseif ($lat !== null) $center = ['lat' => $lat, 'lng' => $lng, 'label' => 'Your location', 'source' => 'gps'];
    $extra = 't.near_me_visible=1' . $textWhere; $ea = $ta;
    $cats = array_filter(array_map('intval', explode(',', (string)pl_setting('near_me_categories'))));
    if ($cats) $extra .= ' AND t.category_id IN (' . implode(',', $cats) . ')';
    $extra .= pl_near_kind_sql($one('kind'));
    $dist = null;
    if ($lat !== null && $lng !== null) {
        // inside the search radius, or the provider says they travel this far (service radius)
        $dist = '(6371 * ACOS(LEAST(1, COS(RADIANS(?)) * COS(RADIANS(t.latitude)) * COS(RADIANS(t.longitude) - RADIANS(?)) + SIN(RADIANS(?)) * SIN(RADIANS(t.latitude)))))';
        $extra .= " AND t.latitude IS NOT NULL AND t.longitude IS NOT NULL AND ($dist <= ? OR $dist <= COALESCE(t.service_radius_km, 0))";
        array_push($ea, $lat, $lng, $lat, $radius, $lat, $lng, $lat);
    }
    [$page, $per] = pl_api_page();
    $a = []; $w = pl_ent_where($E, $x['cid'], $a) . pl_ent_filters($E, $f, $a) . " AND $extra"; $a = array_merge($a, $ea);
    $total = scalar("SELECT COUNT(*) FROM directory_profiles t WHERE $w", $a);
    $sel = $dist ? ", $dist distance_km" : ', NULL distance_km';
    $sa = $dist ? array_merge([$lat, $lng, $lat], $a) : $a;
    $order = $dist ? 'distance_km ASC' : 't.is_featured DESC, t.id DESC';
    if (($f['sort'] ?? '') === 'name') $order = 'COALESCE(NULLIF(t.business_name,\'\'), t.name) ASC';
    elseif (($f['sort'] ?? '') === 'recent') $order = 't.id DESC';
    elseif (($f['sort'] ?? '') === 'verified') $order = 't.is_verified DESC, ' . $order;
    $list = rows("SELECT t.* $sel FROM directory_profiles t WHERE $w ORDER BY $order LIMIT $per OFFSET " . (($page - 1) * $per), $sa);
    $cov = pl_ent_covers($E, array_column($list, 'id'));
    $saved = $x['uid'] ? array_column(rows('SELECT entity_id FROM favourites WHERE user_id=? AND entity=?', [$x['uid'], 'directory_profiles']), 'entity_id') : [];
    return ['total' => $total, 'page' => $page, 'per' => $per, 'total_pages' => (int)ceil($total / $per), 'radius_km' => $radius, 'center' => $center,
        'items' => array_map(function ($r) use ($E, $x, $cov, $saved) {
            $r['_cover'] = $cov[$r['id']] ?? null; $o = pl_ent_out($E, $r, $x['uid']);
            $o['distance_km'] = $r['distance_km'] === null ? null : round((float)$r['distance_km'], 2); $o['saved'] = in_array($r['id'], $saved);
            $o['serves_your_area'] = $o['distance_km'] !== null && !empty($r['service_radius_km']) && $o['distance_km'] <= (float)$r['service_radius_km'];
            return $o;
        }, $list)];
}
foreach (['nearme_list', 'nearme_search', 'nearme_filter'] as $__a) pl_action($__a, fn($x) => pl_near_me($x, $_GET + $_POST), true, false);
pl_action('nearme_details', function ($x) {
    $E = pl_entity('directory');
    $r = pl_api_visible($E, (int)($_REQUEST['id'] ?? 0), $x['cid'], $x['uid']);
    if (!$r) return ['error' => 'Professional not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    $o = pl_api_details($E, $r, $x['uid']);
    $lat = $_REQUEST['lat'] ?? null; $lng = $_REQUEST['lng'] ?? null;
    if (is_numeric($lat) && is_numeric($lng) && $r['latitude'] !== null) {
        $d = 6371 * acos(min(1, cos(deg2rad((float)$lat)) * cos(deg2rad((float)$r['latitude'])) * cos(deg2rad((float)$r['longitude']) - deg2rad((float)$lng)) + sin(deg2rad((float)$lat)) * sin(deg2rad((float)$r['latitude']))));
        $o['distance_km'] = round($d, 2);
    }
    return ['item' => $o];
}, true, false);
/* other places around the member that are not on PeopleLink (shops, hospitals, restaurants, banks ...), from OpenStreetMap */
pl_action('nearme_places', function ($x) {
    if (!pl_setting('near_me_enabled') || !pl_setting('near_me_places')) return ['items' => [], 'enabled' => false];
    $lat = $_REQUEST['lat'] ?? null; $lng = $_REQUEST['lng'] ?? null; $kind = (string)($_REQUEST['kind'] ?? '');
    if (!is_numeric($lat) || !is_numeric($lng) || abs((float)$lat) > 90 || abs((float)$lng) > 180) return ['error' => 'Send your location (lat, lng).', 'code' => 'VALIDATION_ERROR'];
    if ($kind !== '' && !isset(PL_NEAR_KINDS[$kind])) return ['error' => 'Unknown kind of place.', 'code' => 'VALIDATION_ERROR'];
    $radius = min(max(1, (float)($_REQUEST['radius'] ?? pl_setting('near_me_default_radius'))), max(1, pl_setting('near_me_max_radius')));
    $items = pl_near_places((float)$lat, (float)$lng, $kind, $radius, mb_substr(trim((string)($_REQUEST['q'] ?? '')), 0, 60), (int)$x['cid'], $busy);
    return ['items' => $items, 'enabled' => true, 'busy' => $busy, 'credit' => '© OpenStreetMap contributors', 'credit_url' => 'https://www.openstreetmap.org/copyright'];
}, false, false);
pl_action('nearme_config', fn($x) => ['enabled' => (bool)pl_setting('near_me_enabled'), 'places_enabled' => (bool)pl_setting('near_me_places'),
    'kinds' => array_map(fn($k, $v) => ['key' => $k, 'name' => $v[0], 'about' => $v[2]], array_keys(PL_NEAR_KINDS), PL_NEAR_KINDS), 'default_radius_km' => pl_setting('near_me_default_radius'), 'max_radius_km' => pl_setting('near_me_max_radius'),
    'categories' => array_values(array_filter(pl_categories('directory'), fn($c) => !($ids = array_filter(explode(',', (string)pl_setting('near_me_categories')))) || in_array((string)$c['id'], $ids, true)))], true, false);

/* ---------- Events & Ads extras ---------- */

pl_action('events_upcoming', fn($x) => pl_ent_list(pl_entity('event'), $x['cid'] ?: pl_view_cid($x['user'], 0), ($_GET + $_POST) + ['sort' => 'date'], $x['uid'], ...array_merge(pl_api_page(), ['t.event_date >= CURDATE()', []])), true, false);
pl_action_nocomm('events_upcoming');
pl_action('events_register', function ($x) {
    $E = pl_entity('event');
    $r = pl_api_visible($E, (int)($_POST['id'] ?? 0), $x['cid'], $x['uid']);
    if (!$r) return ['error' => 'Event not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    if (($r['end_date'] ?: $r['event_date']) < date('Y-m-d')) return ['error' => 'This event is over.', 'code' => 'VALIDATION_ERROR'];
    return pl_api_enquiry($E, $x, $r, ($_POST['kind'] ?? 'register') === 'enquiry' ? 'enquiry' : 'register');
});
pl_action('events_cancel_registration', function ($x) {
    $E = pl_entity('event');
    $id = (int)($_POST['id'] ?? 0);
    $reg = rows("SELECT * FROM enquiries WHERE entity='events' AND entity_id=? AND user_id=? AND kind='register' LIMIT 1", [$id, $x['uid']])[0] ?? null;
    if (!$reg) return ['error' => 'You are not registered for this event.', 'code' => 'NOT_FOUND', '_code' => 404];
    $r = rows('SELECT * FROM events WHERE id=?', [$id])[0] ?? null;
    if ($r && ($r['end_date'] ?: $r['event_date']) < date('Y-m-d')) return ['error' => 'This event is over.', 'code' => 'VALIDATION_ERROR'];
    db()->prepare('DELETE FROM enquiries WHERE id=?')->execute([$reg['id']]);
    if ($r && $r['user_id'] && (int)$r['user_id'] !== $x['uid']) pl_notify_user((int)$r['user_id'], $r['community_id'] ? (int)$r['community_id'] : null, 'Registration cancelled',
        $x['user']['name'] . ' cancelled their registration for "' . pl_entity_title($E, $r) . '".', 'enquiry', 'events', $id);
    return ['message' => 'Your registration is cancelled.'];
});
// Attendees list: the event's organiser (poster) or an admin.
pl_action('events_attendees', function ($x) {
    $id = (int)($_REQUEST['id'] ?? 0);
    $r = rows('SELECT * FROM events WHERE id=?', [$id])[0] ?? null;
    $admin = ($x['user']['role'] ?? '') === 'admin';
    if (!$r || ((int)$r['user_id'] !== $x['uid'] && !$admin)) return ['error' => 'Event not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    $list = rows("SELECT id, name, phone, email, GREATEST(COALESCE(seats,1),1) seats, message, created_at FROM enquiries WHERE entity='events' AND entity_id=? AND kind='register' ORDER BY created_at", [$id]);
    $max = (int)($r['max_registrations'] ?? 0); $taken = pl_event_seats_taken($id);
    return ['event' => ['id' => $id, 'title' => $r['title'], 'event_date' => $r['event_date']], 'attendees' => $list, 'registrations' => count($list), 'seats_taken' => $taken, 'capacity' => $max ?: null, 'seats_left' => $max ? max(0, $max - $taken) : null];
});
pl_action('ads_global', fn($x) => pl_ent_list(pl_entity('ad'), $x['cid'], $_GET + $_POST, $x['uid'], ...array_merge(pl_api_page(), ["t.visibility_type='global'", []])), true, false);
pl_action_nocomm('ads_global');

/* ---------- Community Support extras ---------- */

pl_action('support_offer_help', function ($x) {
    $E = pl_entity('support'); $OE = pl_entity('support_offer');
    $r = pl_api_visible($E, (int)($_POST['request_id'] ?? $_POST['id'] ?? 0), $x['cid'], $x['uid']);
    if (!$r || !in_array($r['status'], ['approved', 'in_progress'], true)) return ['error' => 'This request is not open for help.', 'code' => 'NOT_FOUND', '_code' => 404];
    if ((int)$r['user_id'] === $x['uid']) return ['error' => 'You cannot offer help on your own request.', 'code' => 'VALIDATION_ERROR'];
    if (scalar("SELECT COUNT(*) FROM support_offers WHERE request_id=? AND user_id=? AND status<>'closed'", [$r['id'], $x['uid']])) return ['error' => 'You have already offered help for this request.', 'code' => 'VALIDATION_ERROR'];
    $in = $_POST + ['name' => $x['user']['name'], 'phone' => $x['user']['phone'] ?? '', 'email' => $x['user']['email']];
    $in['request_id'] = $r['id'];
    [$cols, $err] = pl_entity_input($OE, $in, [], false, null, true);
    if ($err) return ['error' => $err, 'code' => 'VALIDATION_ERROR'];
    $id = pl_entity_insert($OE, $cols, ['community_id' => $r['community_id'], 'user_id' => $x['uid'], 'created_by' => $x['uid'], 'status' => 'offered']);
    pl_audit('app_offer_help', 'support', (int)$r['id'], 'Offer #' . $id, (int)$r['community_id']);
    pl_notify_user((int)$r['user_id'], (int)$r['community_id'], 'Someone offered help', 'A community member offered help for "' . $r['title'] . '". Open your request to accept or decline the offer.', 'support', 'support_requests', (int)$r['id']);
    return ['message' => 'Thank you! Your offer has been sent. You will be notified when the requester responds.', 'offer_id' => $id];
});
pl_action('support_status', function ($x) {
    $r = pl_api_own(pl_entity('support'), (int)($_REQUEST['id'] ?? 0), $x['uid']);
    if (!$r) return ['error' => 'Request not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    return ['request_code' => $r['request_code'], 'status' => $r['status'], 'assigned' => (bool)$r['assigned_to'], 'updated_at' => $r['updated_at'],
        'offers' => scalar("SELECT COUNT(*) FROM support_offers WHERE request_id=? AND status<>'closed'", [$r['id']]),
        'history' => array_map(fn($l) => ['status' => str_replace('status:', '', $l['action']), 'at' => $l['created_at']],
            rows("SELECT action, created_at FROM audit_log WHERE entity='support' AND entity_id=? AND action LIKE 'status:%' ORDER BY id", [$r['id']]))];
}, false, false);
pl_action('support_close', function ($x) {
    $r = pl_api_own(pl_entity('support'), (int)($_POST['id'] ?? $_POST['request_id'] ?? 0), $x['uid']);
    if (!$r) return ['error' => 'Request not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    if (in_array($r['status'], ['closed', 'resolved'], true)) return ['message' => 'This request is already closed.'];
    // Resolved=1 -> "Support received" (completed); otherwise closed without help
    $res = !empty($_POST['resolved']) && in_array($r['status'], ['approved', 'in_progress'], true);
    pl_entity_update(pl_entity('support'), (int)$r['id'], ['status' => $res ? 'resolved' : 'closed']);
    pl_audit($res ? 'status:resolved' : 'status:closed', 'support', (int)$r['id'], $res ? 'Support received (marked by the requester)' : 'Closed by the requester', (int)$r['community_id']);
    db()->prepare("UPDATE support_offers SET status='closed' WHERE request_id=? AND status='offered'")->execute([$r['id']]);
    if ($res) foreach (rows("SELECT DISTINCT user_id FROM support_offers WHERE request_id=? AND status='connected' AND user_id IS NOT NULL", [$r['id']]) as $o)
        pl_notify_user((int)$o['user_id'], (int)$r['community_id'], 'Thank you for helping', 'The request "' . $r['title'] . '" is marked as support received. Thank you!', 'support', 'support_requests', (int)$r['id']);
    return ['message' => $res ? 'Marked as support received. Thank you for updating!' : 'Your request has been closed.'];
});
// The requester accepts (connects) or declines an offer of help
pl_action('support_offer_respond', function ($x) {
    $o = rows('SELECT o.*, r.user_id req_user, r.title, r.status req_status, r.community_id rc, r.contact_name, r.phone rphone, r.email remail FROM support_offers o JOIN support_requests r ON r.id=o.request_id WHERE o.id=?', [(int)($_POST['offer_id'] ?? 0)])[0] ?? null;
    if (!$o || (int)$o['req_user'] !== $x['uid']) return ['error' => 'Offer not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    $accept = ($_POST['do'] ?? '') === 'accept';
    if ($o['status'] !== 'offered') return ['error' => 'You have already responded to this offer.', 'code' => 'VALIDATION_ERROR'];
    if ($accept && !in_array($o['req_status'], ['approved', 'in_progress'], true)) return ['error' => 'This request is no longer open.', 'code' => 'VALIDATION_ERROR'];
    db()->prepare('UPDATE support_offers SET status=? WHERE id=?')->execute([$accept ? 'connected' : 'closed', $o['id']]);
    if ($accept && $o['req_status'] === 'approved') {
        pl_entity_update(pl_entity('support'), (int)$o['request_id'], ['status' => 'in_progress']);
        pl_audit('status:in_progress', 'support', (int)$o['request_id'], 'Help accepted from ' . $o['name'], (int)$o['rc']);
    }
    if ($o['user_id']) pl_notify_user((int)$o['user_id'], (int)$o['rc'], $accept ? 'Your offer of help was accepted' : 'Update on your offer of help',
        $accept ? 'The requester of "' . $o['title'] . '" accepted your offer. See their contact details in My Help.' : 'The requester of "' . $o['title'] . '" has other help arranged. Thank you for offering!', 'support', 'support_requests', (int)$o['request_id']);
    return ['message' => $accept ? 'Offer accepted. The helper can now see your contact details.' : 'Offer declined.'];
});
// A helper withdraws an offer that was not accepted yet
pl_action('support_offer_withdraw', function ($x) {
    $o = rows('SELECT * FROM support_offers WHERE id=? AND user_id=?', [(int)($_POST['offer_id'] ?? 0), $x['uid']])[0] ?? null;
    if (!$o) return ['error' => 'Offer not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    if ($o['status'] !== 'offered') return ['error' => 'This offer can no longer be withdrawn.', 'code' => 'VALIDATION_ERROR'];
    db()->prepare("UPDATE support_offers SET status='closed' WHERE id=?")->execute([$o['id']]);
    return ['message' => 'Your offer was withdrawn.'];
});
pl_action('support_my_offers',fn($x) => ['offers' => array_map(fn($o) => ['id' => (int)$o['id'], 'request_id' => (int)$o['request_id'], 'request_title' => $o['title'], 'offer_type' => $o['offer_type'],
    'message' => $o['message'], 'status' => $o['status'], 'created_at' => $o['created_at'], 'request_status' => $o['req_status'],
    // the requester's contact is shared with a helper only after the requester accepted the offer
    'contact' => $o['status'] === 'connected' ? ['name' => $o['contact_name'] ?: $o['req_name'], 'phone' => $o['rphone'], 'email' => $o['remail']] : null],
    rows('SELECT o.*, r.title, r.status req_status, r.contact_name, r.phone rphone, r.email remail, u.name req_name FROM support_offers o LEFT JOIN support_requests r ON r.id=o.request_id LEFT JOIN users u ON u.id=r.user_id WHERE o.user_id=? ORDER BY o.id DESC', [$x['uid']]))], false, false);
pl_action_nocomm('global_leaders_list'); pl_action_nocomm('global_leaders_search'); pl_action_nocomm('global_leaders_details');

/* ---------- Communities: details, selection, Home, About ---------- */

function pl_comm_out(array $c): array {
    return ['id' => (int)$c['id'], 'name' => $c['name'], 'slug' => $c['slug'], 'banner' => $c['banner'] ?? null, 'is_active' => (bool)$c['is_active']];
}
pl_action('community_details', function ($x) {
    $v = $_GET['id'] ?? $_GET['slug'] ?? null;
    $c = $v !== null ? (rows('SELECT * FROM communities WHERE is_active=1 AND (id=? OR slug=?)', [(int)$v, (string)$v])[0] ?? null) : $x['comm'];
    return $c ? ['community' => pl_comm_out($c) + ['welcome_text' => $c['welcome_text'] ?? null, 'photo_credits' => pl_comm_photo_credits($c, ['banner'])]] : ['error' => 'Community not found.', 'code' => 'NOT_FOUND', '_code' => 404];
}, true, false);
pl_action_nocomm('community_details');
pl_action('community_selected', fn($x) => ['community' => $x['comm'] ? pl_comm_out($x['comm']) : null, 'can_change' => !$x['user'] || $x['user']['role'] === 'admin' || empty($x['user']['community_id'])], true, false);
pl_action_nocomm('community_selected');
pl_action('community_select', function ($x) {
    $c = pl_community_by((string)($_POST['community'] ?? $_POST['slug'] ?? $_POST['community_id'] ?? ''));
    if (!$c && ctype_digit((string)($_POST['community_id'] ?? ''))) $c = rows('SELECT * FROM communities WHERE id=? AND is_active=1', [(int)$_POST['community_id']])[0] ?? null;
    if (!$c) return ['error' => 'Community not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    $u = $x['user'];
    if ($u && $u['role'] !== 'admin' && !empty($u['community_id']) && (int)$u['community_id'] !== (int)$c['id'])
        return ['error' => 'Your account belongs to another community. Please contact support to change it.', 'code' => 'COMMUNITY_LOCKED', '_code' => 403];
    if ($u && empty($u['community_id']) && $u['role'] !== 'admin') db()->prepare('UPDATE users SET community_id=? WHERE id=?')->execute([(int)$c['id'], (int)$u['id']]);
    $_SESSION['community_slug'] = $c['slug'];
    return ['message' => 'Community selected.', 'community' => pl_comm_out($c)];
}, true, true);
pl_action_nocomm('community_select');
// active communities in display order, with search
pl_action('communities_list', function ($x) {
    $q = trim((string)($_GET['q'] ?? ''));
    $list = rows('SELECT id, name, slug, is_active, sort_order FROM communities WHERE is_active=1' . ($q !== '' ? ' AND name LIKE ?' : '') . ' ORDER BY sort_order, name', $q !== '' ? ['%' . $q . '%'] : []);
    $mine = $x['user']['community_id'] ?? null;
    return ['communities' => array_map(fn($c) => ['id' => (int)$c['id'], 'name' => $c['name'], 'slug' => $c['slug'], 'display_order' => (int)$c['sort_order'],
        'status' => $c['is_active'] ? 'active' : 'inactive', 'selected' => $x['cid'] === (int)$c['id']], $list),
        'selected_id' => $x['cid'] ?: null, 'can_change' => !$x['user'] || $x['user']['role'] === 'admin' || empty($mine)];
}, true, false);
pl_action_nocomm('communities_list');
foreach (['select_community' => 'community_select', 'change_community' => 'community_select', 'selected_community' => 'community_selected'] as $__new => $__old)
    $GLOBALS['PL_ACTIONS'][$__new] = $GLOBALS['PL_ACTIONS'][$__old];

pl_action('community_home', function ($x) {
    $c = $x['comm']; $cid = $x['cid']; $uid = $x['uid'];
    $mods = array_values(array_filter(array_filter(explode(',', (string)($c['home_modules'] ?? ''))) ?: array_keys(PL_HOME_MODULES), fn($m) => pl_module_enabled($m, $cid)));
    $take = fn(string $k, int $n, array $f = [], ?string $w = null) => pl_ent_list(pl_entity($k), $cid, $f, $uid, 1, $n, $w, [])['items'];
    $sections = [];
    foreach ($mods as $m) switch ($m) {
        case 'matrimony': $s = pl_search($cid, [], 1, 6, $uid); $sections[] = ['module' => 'matrimony', 'title' => 'Matrimony', 'total' => $s['total'], 'items' => $s['profiles']]; break;
        case 'jobs': $sections[] = ['module' => 'jobs', 'title' => 'Latest Jobs', 'items' => $take('job', 6)]; break;
        case 'directory': $sections[] = ['module' => 'directory', 'title' => 'Professionals & Businesses', 'items' => $take('directory', 6, ['sort' => ''])]; break;
        case 'marketplace': $sections[] = ['module' => 'marketplace', 'title' => 'Marketplace', 'items' => $take('mp_listing', 6)]; break;
        case 'events': $sections[] = ['module' => 'events', 'title' => 'Upcoming Events', 'items' => $take('event', 6, ['sort' => 'date'], 'COALESCE(t.end_date, t.event_date) >= CURDATE()')]; break;
        case 'ads': $sections[] = ['module' => 'ads', 'title' => 'Advertisements', 'items' => $take('ad', 8)]; break;
        case 'support': $sections[] = ['module' => 'support', 'title' => 'Community Support', 'items' => $take('support', 4)]; break;
        case 'leadership': $sections[] = ['module' => 'leadership', 'title' => 'Community Leadership', 'items' => $take('community_leader', 8)]; break;
    }
    return ['community' => pl_comm_out($c) + ['welcome_text' => $c['welcome_text'] ?? null], 'sections' => $sections];
}, true, false);

// which Home sections are switched on for this community, in the order the admin set
pl_action('community_home_sections', function ($x) {
    $on = array_values(array_filter(array_filter(explode(',', (string)($x['comm']['home_modules'] ?? ''))) ?: array_keys(PL_HOME_MODULES), fn($m) => pl_module_enabled($m, $x['cid'])));
    $out = [];
    foreach ($on as $i => $k) if (isset(PL_HOME_MODULES[$k])) $out[] = ['module' => $k, 'title' => PL_HOME_MODULES[$k], 'enabled' => true, 'order' => $i + 1];
    foreach (PL_HOME_MODULES as $k => $t) if (!in_array($k, $on, true)) $out[] = ['module' => $k, 'title' => $t, 'enabled' => false, 'order' => null];
    return ['community' => pl_comm_out($x['comm']) + ['welcome_text' => $x['comm']['welcome_text'] ?? null, 'intro' => pl_paras($x['comm']['intro'] ?? '')], 'sections' => $out];
}, true, false);

// items the admin marked as featured, from every module that has a featured flag
pl_action('community_home_featured', function ($x) {
    $n = max(1, min(12, (int)($_GET['limit'] ?? 4)));
    $out = [];
    foreach (['job' => 'jobs', 'mp_listing' => 'marketplace', 'directory' => 'directory', 'event' => 'events', 'ad' => 'ads'] as $k => $mod) {
        $items = pl_ent_list(pl_entity($k), $x['cid'], [], $x['uid'], 1, $n, 't.is_featured=1', [])['items'];
        if ($items) $out[] = ['module' => $mod, 'title' => PL_HOME_MODULES[$mod] ?? ucfirst($mod), 'items' => $items];
    }
    return ['featured' => $out];
}, true, false);

// announcements from the admin, upcoming events and new jobs, newest first
pl_action('community_updates', function ($x) {
    $cid = $x['cid']; $n = max(1, min(30, (int)($_GET['limit'] ?? 10)));
    $up = [];
    foreach (rows('SELECT id, title, message, type, entity, entity_id, created_at FROM user_notifications WHERE user_id IS NULL AND (community_id=? OR community_id IS NULL) AND (entity IS NULL OR entity=\'support_requests\') ORDER BY id DESC LIMIT ' . $n, [$cid]) as $r)
        $up[] = ['type' => 'announcement', 'id' => (int)$r['id'], 'title' => $r['title'], 'text' => $r['message'], 'date' => $r['created_at'], 'module' => $r['type'] ?: null, 'entity' => $r['entity'] ?: null, 'entity_id' => $r['entity_id'] ? (int)$r['entity_id'] : null];
    foreach (rows("SELECT id, title, description, event_date, created_at FROM events WHERE status='approved' AND is_active=1 AND community_id=? AND COALESCE(end_date, event_date) >= CURDATE() ORDER BY event_date LIMIT " . $n, [$cid]) as $r)
        $up[] = ['type' => 'event', 'id' => (int)$r['id'], 'title' => $r['title'], 'text' => mb_substr((string)$r['description'], 0, 200), 'date' => $r['created_at'], 'event_date' => $r['event_date']];
    foreach (rows("SELECT id, job_title, company_name, created_at FROM jobs WHERE status='approved' AND is_active=1 AND community_id=? AND (closing_date IS NULL OR closing_date >= CURDATE()) ORDER BY id DESC LIMIT " . $n, [$cid]) as $r)
        $up[] = ['type' => 'job', 'id' => (int)$r['id'], 'title' => $r['job_title'] . ($r['company_name'] ? ' at ' . $r['company_name'] : ''), 'text' => null, 'date' => $r['created_at']];
    usort($up, fn($a, $b) => strcmp((string)$b['date'], (string)$a['date']));
    return ['updates' => array_slice($up, 0, $n)];
}, true, false);

$__about = function ($x, array $keys) {
    $c = $x['comm']; $on = (int)($c['about_active'] ?? 1) === 1;
    return ['community' => pl_comm_out($c) + ['about_banner' => $c['about_banner'] ?? null, 'content_active' => $on, 'photo_credits' => pl_comm_photo_credits($c, ['banner', 'about'])]]
        + array_intersect_key(['about' => $on ? pl_paras($c['about'] ?? '') : [], 'introduction' => $on ? pl_paras($c['intro'] ?? '') : [], 'history' => $on ? pl_paras($c['history'] ?? '') : []], array_flip($keys));
};
pl_action('community_about', fn($x) => $__about($x, ['about', 'introduction', 'history']), true, false);
pl_action('community_introduction', fn($x) => $__about($x, ['introduction']), true, false);
pl_action('community_history', fn($x) => $__about($x, ['history']), true, false);

// admin: edit a community's About content (fields not sent stay as they are)
function pl_api_update_about(array $x, array $fields): array {
    if (($x['user']['role'] ?? '') !== 'admin') return ['error' => 'Only an admin can change community content.', 'code' => 'FORBIDDEN', '_code' => 403];
    $id = (int)($_POST['community_id'] ?? $x['cid']);
    if (!rows('SELECT id FROM communities WHERE id=?', [$id])) return ['error' => 'Community not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    $set = [];
    foreach ($fields as $post => $col) if (isset($_POST[$post])) $set[$col] = trim((string)$_POST[$post]);
    if (isset($_POST['content_active'])) $set['about_active'] = !empty($_POST['content_active']) ? 1 : 0;
    $f = $_FILES['about_banner'] ?? null;
    if ($f && ($f['error'] ?? 4) !== UPLOAD_ERR_NO_FILE) {
        $up = pl_store_upload($f, 'communities');
        if (!empty($up['error'])) return ['error' => $up['error'], 'code' => 'VALIDATION_ERROR'];
        pl_delete_file(rows('SELECT about_banner FROM communities WHERE id=?', [$id])[0]['about_banner'] ?? null);
        $set['about_banner'] = $up['url'];
    }
    if (!$set) return ['error' => 'Nothing to update.', 'code' => 'VALIDATION_ERROR'];
    db()->prepare('UPDATE communities SET ' . implode(', ', array_map(fn($c) => "$c=?", array_keys($set))) . ' WHERE id=?')->execute([...array_values($set), $id]);
    pl_audit('community_about_update', null, $id, implode(', ', array_keys($set)), $id);
    return ['message' => 'Community content saved.', 'community_id' => $id];
}
pl_action('update_community_about', fn($x) => pl_api_update_about($x, ['about' => 'about', 'introduction' => 'intro']));
pl_action('update_community_history', fn($x) => pl_api_update_about($x, ['history' => 'history']));
