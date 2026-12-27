<?php
// Marketplace API. Loaded after modules_api.php (alphabetical), so it can extend the
// generic registry actions marketplace_* and adds the spec's own action names. Rules live in includes/marketplace.php.

/* replace an action's function, keeping its public / write flags; $next is the previous function */
function pl_mp_wrap(string $name, callable $fn): void {
    $old = $GLOBALS['PL_ACTIONS'][$name] ?? null;
    if (!$old) return;
    $prev = $old['fn'];
    $GLOBALS['PL_ACTIONS'][$name]['fn'] = fn($x) => $fn($x, $prev);
}
function pl_mp_alias(string $alias, string $name): void { if (isset($GLOBALS['PL_ACTIONS'][$name])) $GLOBALS['PL_ACTIONS'][$alias] = $GLOBALS['PL_ACTIONS'][$name]; }
function pl_mp_nf(): array { return ['error' => 'Listing not found.', 'code' => 'LISTING_NOT_FOUND', '_code' => 404]; }
function pl_mp_own(array $x): ?array { return pl_api_own(pl_mp_entity(), (int)($_POST['id'] ?? $_REQUEST['id'] ?? 0), (int)$x['uid']); }
function pl_mp_row(int $id): ?array { return $id ? (rows('SELECT * FROM mp_listings WHERE id=? AND deleted_at IS NULL', [$id])[0] ?? null) : null; }

/* list items: status name, condition and negotiable flag as the spec names them */
function pl_mp_items(array $res): array {
    if (isset($res['items'])) $res['items'] = array_map(fn($o) => array_merge($o, empty($o['is_own']) ? ['phone' => null, 'whatsapp' => null, 'email' => null] : []) + ['listing_status' => pl_mp_status_api($o['status'] ?? 'approved'), 'condition' => $o['item_condition'] ?? null,
        'negotiable' => (bool)($o['price_negotiable'] ?? false), 'posted_at' => $o['created_at'] ?? null], $res['items']);
    return $res;
}

/* public search: blocked sellers hidden, "date posted" filter, keyword relevance */
function pl_mp_search(array $x, array $f, ?string $extra = null, array $extraArgs = []): array {
    pl_mp_expire();
    $E = pl_mp_entity();
    [$bw, $ba] = pl_mp_list_where($x['uid']);
    $w = [$bw]; $a = $ba;
    if ($extra) { $w[] = $extra; array_push($a, ...$extraArgs); }
    $days = ['today' => 1, '24h' => 1, '7d' => 7, 'week' => 7, '30d' => 30, 'month' => 30][$f['posted'] ?? $f['date_posted'] ?? ''] ?? (int)($f['posted_days'] ?? 0);
    if ($days > 0) { $w[] = 't.created_at >= (NOW() - INTERVAL ? DAY)'; $a[] = min(365, $days); }
    if (!empty($f['subcategory'])) $f['subcategory_id'] = $f['subcategory'];
    if (!empty($f['category']) && empty($f['category_id'])) $f['category_id'] = $f['category'];
    if (!empty($f['min_price'])) $f['price_min'] = $f['min_price'];
    if (!empty($f['max_price'])) $f['price_max'] = $f['max_price'];
    if (!empty($f['condition'])) $f['item_condition'] = $f['condition'];
    if (in_array($f['visibility'] ?? '', ['community', 'global'], true)) { $w[] = 't.visibility_type=?'; $a[] = $f['visibility']; }
    if (!isset($f['sort']) && trim((string)($f['q'] ?? $f['keyword'] ?? '')) !== '') $f['sort'] = 'relevant';
    $f['sort'] = ['latest' => 'recent', 'price_low' => 'price_asc', 'price_high' => 'price_desc', 'most_relevant' => 'relevant'][$f['sort'] ?? ''] ?? ($f['sort'] ?? null);
    return pl_mp_items(pl_ent_list($E, $x['cid'], $f, $x['uid'], ...array_merge(pl_api_page(), [implode(' AND ', $w), $a])));
}
foreach (['marketplace_list', 'marketplace_search'] as $__a) pl_mp_wrap($__a, fn($x, $next) => pl_mp_search($x, $_GET + $_POST));

/* details: specs, seller identity, enquiry / report availability; remembers "recently viewed" */
pl_mp_wrap('marketplace_details', function ($x, $next) {
    $id = (int)($_REQUEST['id'] ?? 0);
    $raw = pl_mp_row($id);
    if (!$raw) return pl_mp_nf();
    if (pl_mp_is_blocked($x['uid'], (int)$raw['user_id']) && (int)$raw['user_id'] !== (int)$x['uid']) return ['error' => 'You have blocked this seller. Unblock them to see their listings.', 'code' => 'PERMISSION_DENIED', '_code' => 403];
    $res = $next($x);
    if (!empty($res['error'])) return ['code' => 'LISTING_NOT_FOUND'] + $res;
    if ($x['uid'] && (int)$raw['user_id'] !== (int)$x['uid']) pl_mp_viewed((int)$x['uid'], $id);
    $res['item'] = pl_mp_decorate($res['item'], $raw, $x['uid'], true);
    // visitors see the listing but not who is selling: name only, details after login
    if (!$x['uid']) {
        $res['item']['seller'] = ['name' => $res['item']['seller']['name'] ?? 'Seller', 'login_required' => true];
        $res['item']['phone'] = $res['item']['whatsapp'] = $res['item']['email'] = null;
    }
    if ((int)$raw['user_id'] === (int)$x['uid']) {
        $res['item']['payment_status'] = $raw['payment_status'];
        if ($raw['payment_status'] === 'pending' && pl_mp_fee_on()) $res['item']['payment'] = pl_mp_fee_info($id);
    }
    return $res;
});

/* create: dynamic category fields checked first; "save as draft" keeps it out of the admin queue.
   With the listing fee on, a new listing waits as a draft until the fee is paid (pl_mp_fee_paid sends it on). */
pl_mp_wrap('marketplace_create', function ($x, $next) {
    $draft = !empty($_POST['save_as_draft']) && $_POST['save_as_draft'] !== 'false';
    unset($_POST['save_as_draft']); // a flag, not a listing detail
    $cat = (int)($_POST['category_id'] ?? 0);
    if (!$cat || !scalar("SELECT COUNT(*) FROM categories WHERE id=? AND module='marketplace' AND parent_id IS NULL AND is_active=1", [$cat])) return ['error' => 'Choose a valid category.', 'code' => 'INVALID_CATEGORY'];
    if (isset($_POST['price']) && $_POST['price'] !== '' && (!is_numeric(str_replace(',', '', (string)$_POST['price'])) || (float)str_replace(',', '', (string)$_POST['price']) < 0)) return ['error' => 'Enter a valid price.', 'code' => 'INVALID_PRICE'];
    [$vals, $err] = pl_mp_fields_check($cat, (int)($_POST['subcategory_id'] ?? 0), $_POST, [], $draft);
    if ($err) return ['error' => $err, 'code' => 'VALIDATION_ERROR'];
    foreach ($vals as $k => $v) if (array_key_exists($k, $_POST)) $_POST[$k] = $v; // official spelling of dropdown values
    $fee = pl_mp_fee_on();
    $GLOBALS['PL_AN_QUIET'] = $fee || $draft; // the admin hears about it once it is paid / submitted
    $res = $next($x);
    $GLOBALS['PL_AN_QUIET'] = false;
    if (empty($res['error']) && !empty($res['id']) && ($draft || $fee)) {
        db()->prepare("UPDATE mp_listings SET status='draft'" . ($fee ? ", payment_status='pending'" : '') . ' WHERE id=?')->execute([(int)$res['id']]);
        if (isset($res['item'])) $res['item']['status'] = 'draft';
        if ($draft) $res['message'] = 'Saved as draft. Submit it when you are ready.';
        else {
            $res['message'] = 'Listing saved. Pay the listing fee of ₹' . number_format(pl_mp_fee_amount()) . ' to publish it.';
            $res['payment_required'] = true;
            $res['payment'] = pl_mp_fee_info((int)$res['id']);
        }
    }
    if (isset($res['item'], $res['id'])) $res['item'] = pl_mp_decorate($res['item'], pl_mp_row((int)$res['id']) ?? [], $x['uid'], true);
    return $res;
});

/* update: sold listings are locked; major changes go back for approval (registry 'reapprove_fields') */
pl_mp_wrap('marketplace_update', function ($x, $next) {
    $r = pl_mp_own($x);
    if (!$r || $r['deleted_at']) return pl_mp_nf();
    if ($r['status'] === 'sold') return ['error' => 'This listing is sold and cannot be edited.', 'code' => 'LISTING_SOLD'];
    if ($r['status'] === 'suspended') return ['error' => 'This listing was suspended by the admin.', 'code' => 'PERMISSION_DENIED', '_code' => 403];
    if (isset($_POST['price']) && $_POST['price'] !== '' && !is_numeric(str_replace(',', '', (string)$_POST['price']))) return ['error' => 'Enter a valid price.', 'code' => 'INVALID_PRICE'];
    $cat = (int)($_POST['category_id'] ?? $r['category_id']);
    [$vals, $err] = pl_mp_fields_check($cat, (int)($_POST['subcategory_id'] ?? $r['subcategory_id']), $_POST, json_decode((string)$r['details'], true) ?: [], $r['status'] === 'draft' && empty($_POST['submit_draft']));
    if ($err) return ['error' => $err, 'code' => 'VALIDATION_ERROR'];
    foreach ($vals as $k => $v) if (array_key_exists($k, $_POST)) $_POST[$k] = $v;
    $submit = !empty($_POST['submit_draft']); unset($_POST['submit_draft']);
    $res = $next($x);
    if (empty($res['error']) && $submit && $r['status'] === 'draft') {
        if (pl_mp_fee_on() && $r['payment_status'] !== 'paid') {
            db()->prepare("UPDATE mp_listings SET payment_status='pending' WHERE id=?")->execute([(int)$r['id']]);
            $res['message'] = 'Pay the listing fee of ₹' . number_format(pl_mp_fee_amount()) . ' to publish this listing.';
            $res['payment_required'] = true;
            $res['payment'] = pl_mp_fee_info((int)$r['id']);
        } else { db()->prepare("UPDATE mp_listings SET status='pending' WHERE id=?")->execute([(int)$r['id']]); $res['message'] = 'Submitted for approval.'; }
    }
    if (isset($res['item'])) $res['item'] = pl_mp_decorate($res['item'], pl_mp_row((int)$r['id']) ?? $r, $x['uid'], true);
    return $res;
});

/* soft delete (spec 24): hidden everywhere, kept in the database */
pl_mp_wrap('marketplace_delete', function ($x, $next) {
    $r = pl_mp_own($x);
    if (!$r || $r['deleted_at']) return pl_mp_nf();
    db()->prepare("UPDATE mp_listings SET deleted_at=NOW(), is_active=0 WHERE id=?")->execute([(int)$r['id']]);
    pl_broadcast_remove('mp_listings', (int)$r['id']);
    db()->prepare("DELETE FROM favourites WHERE entity='mp_listings' AND entity_id=?")->execute([(int)$r['id']]);
    pl_audit('mp_delete', 'mp_listing', (int)$r['id'], (string)$r['title'], $r['community_id'] ? (int)$r['community_id'] : null);
    return ['message' => 'Listing deleted.'];
});

/* my listings (spec 20): every status, with enquiry counts; status accepts the spec names (active, pending_approval ...) */
pl_mp_wrap('marketplace_my', function ($x, $next) {
    $E = pl_mp_entity();
    [$page, $per] = pl_api_page();
    $w = 't.user_id=? AND t.deleted_at IS NULL'; $a = [$x['uid']];
    $st = pl_mp_status_db((string)($_GET['status'] ?? ''));
    if ($st) { $w .= ' AND t.status=?'; $a[] = $st; }
    $total = (int)scalar("SELECT COUNT(*) FROM mp_listings t WHERE $w", $a);
    $list = rows("SELECT t.*, (SELECT COUNT(*) FROM enquiries q WHERE q.entity='mp_listings' AND q.entity_id=t.id) enq FROM mp_listings t WHERE $w ORDER BY t.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $a);
    $cov = pl_ent_covers($E, array_column($list, 'id'));
    $counts = ['all' => 0] + array_fill_keys(array_values(PL_MP_STATUS_API), 0);
    foreach (rows('SELECT status, COUNT(*) n FROM mp_listings WHERE user_id=? AND deleted_at IS NULL GROUP BY status', [$x['uid']]) as $c) { $counts[pl_mp_status_api($c['status'])] = (int)$c['n']; $counts['all'] += (int)$c['n']; }
    return ['total' => $total, 'page' => $page, 'per' => $per, 'total_pages' => (int)ceil($total / $per), 'counts' => $counts,
        'items' => array_map(function ($r) use ($E, $x, $cov) {
            $r['_cover'] = $cov[$r['id']] ?? null;
            $o = pl_mp_decorate(pl_ent_out($E, $r, $x['uid']), $r, $x['uid']);
            $due = $r['status'] === 'draft' && $r['payment_status'] === 'pending' && pl_mp_fee_on();
            return $o + ['enquiry_count' => (int)$r['enq'], 'views' => (int)$r['views'], 'expires_at' => $r['expires_at'], 'rejection_reason' => $r['rejection_reason'],
                'payment_status' => $r['payment_status'], 'payment_due' => $due] + ($due ? ['payment' => pl_mp_fee_info((int)$r['id'])] : []);
        }, $list)];
});

/* close / sold / renew / submit draft */
pl_mp_wrap('marketplace_close', fn($x, $next) => ($r = pl_mp_own($x)) && !$r['deleted_at'] ? pl_mp_set_state($r, 'closed', (int)$x['uid']) : pl_mp_nf());
pl_action('marketplace_mark_sold', fn($x) => ($r = pl_mp_own($x)) && !$r['deleted_at'] ? pl_mp_set_state($r, 'sold', (int)$x['uid']) : pl_mp_nf());
pl_action('marketplace_renew', fn($x) => ($r = pl_mp_own($x)) && !$r['deleted_at'] ? pl_mp_set_state($r, 'renew', (int)$x['uid']) : pl_mp_nf());
pl_action('marketplace_submit', function ($x) {
    $r = pl_mp_own($x);
    if (!$r || $r['deleted_at']) return pl_mp_nf();
    // listing fee not paid yet: the member pays first, then it goes to the admin
    if ($r['status'] === 'draft' && $r['payment_status'] !== 'paid' && pl_mp_fee_on()) {
        db()->prepare("UPDATE mp_listings SET payment_status='pending' WHERE id=?")->execute([(int)$r['id']]);
        return ['error' => 'Pay the listing fee of ₹' . number_format(pl_mp_fee_amount()) . ' to publish this listing.', 'code' => 'PAYMENT_REQUIRED', '_code' => 402, 'payment' => pl_mp_fee_info((int)$r['id'])];
    }
    return pl_mp_set_state($r, 'submit', (int)$x['uid']);
});

/* images: reorder (order = media ids, first one becomes the main photo) */
pl_action('marketplace_photo_reorder', function ($x) {
    $r = pl_mp_own($x);
    if (!$r) return pl_mp_nf();
    $ids = array_values(array_filter(array_map('intval', is_array($_POST['order'] ?? null) ? $_POST['order'] : explode(',', (string)($_POST['order'] ?? '')))));
    $mine = array_map('intval', array_column(rows("SELECT id FROM media WHERE entity='mp_listings' AND entity_id=?", [(int)$r['id']]), 'id'));
    if (!$ids || array_diff($ids, $mine)) return ['error' => 'Send the photo ids of this listing in the new order.', 'code' => 'VALIDATION_ERROR'];
    $st = db()->prepare("UPDATE media SET sort_order=?, is_primary=? WHERE id=? AND entity='mp_listings' AND entity_id=?");
    foreach ($ids as $i => $m) $st->execute([$i, $i === 0 ? 1 : 0, $m, (int)$r['id']]);
    return ['message' => 'Photo order saved.', 'images' => pl_media(pl_mp_entity(), (int)$r['id'], 'image')];
});

/* enquiry: not to yourself, not to a sold / closed listing, not between blocked members */
pl_mp_wrap('marketplace_enquiry', function ($x, $next) {
    $r = pl_mp_row((int)($_POST['id'] ?? 0));
    if (!$r) return pl_mp_nf();
    if ($r['status'] === 'sold') return ['error' => 'This item is already sold.', 'code' => 'LISTING_SOLD'];
    if ($r['status'] !== 'approved') return ['error' => 'This listing is not accepting enquiries.', 'code' => 'LISTING_CLOSED'];
    if (pl_mp_blocked_between($x['uid'], (int)$r['user_id'])) return ['error' => 'You cannot contact this seller.', 'code' => 'PERMISSION_DENIED', '_code' => 403];
    $res = $next($x);
    if (empty($res['error']) && !empty($res['enquiry_id'])) {
        db()->prepare("UPDATE enquiries SET status='sent' WHERE id=?")->execute([(int)$res['enquiry_id']]);
        pl_notify_user((int)$x['uid'], $r['community_id'] ? (int)$r['community_id'] : null, 'Enquiry sent', "Your enquiry about \"{$r['title']}\" was sent to the seller.", 'marketplace', 'mp_listings', (int)$r['id'], false);
    }
    return $res;
});

/* seller: enquiries received (spec 18) */
pl_mp_wrap('marketplace_enquiries', function ($x, $next) {
    [$page, $per] = pl_api_page();
    $w = "q.entity='mp_listings' AND q.owner_user_id=?"; $a = [$x['uid']];
    if (!empty($_GET['id'])) { $w .= ' AND q.entity_id=?'; $a[] = (int)$_GET['id']; }
    if (in_array($_GET['status'] ?? '', PL_MP_ENQ_STATUSES, true)) { $w .= $_GET['status'] === 'sent' ? " AND q.status IN ('new','sent')" : ' AND q.status=?'; if ($_GET['status'] !== 'sent') $a[] = $_GET['status']; }
    $total = (int)scalar("SELECT COUNT(*) FROM enquiries q WHERE $w", $a);
    $list = rows("SELECT q.*, t.title item_title, u.name buyer_name, u.created_at buyer_since FROM enquiries q LEFT JOIN mp_listings t ON t.id=q.entity_id LEFT JOIN users u ON u.id=q.user_id
        WHERE $w ORDER BY q.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $a);
    return ['total' => $total, 'page' => $page, 'per' => $per, 'total_pages' => (int)ceil($total / $per),
        'enquiries' => array_map(fn($q) => ['id' => (int)$q['id'], 'listing_id' => (int)$q['entity_id'], 'item_id' => (int)$q['entity_id'], 'item_title' => $q['item_title'],
            'buyer' => ['id' => (int)$q['user_id'], 'name' => $q['name'] ?: $q['buyer_name'], 'member_since' => $q['buyer_since'] ? date('M Y', strtotime($q['buyer_since'])) : null],
            'name' => $q['name'], 'phone' => $q['phone'], 'email' => $q['email'], 'message' => $q['message'], 'status' => pl_mp_enq_status($q['status']),
            'responded_at' => $q['responded_at'], 'created_at' => $q['created_at']], $list)];
});

/* buyer: enquiries I sent (spec 17) */
pl_action('marketplace_my_enquiries', function ($x) {
    [$page, $per] = pl_api_page();
    $a = [$x['uid']];
    $total = (int)scalar("SELECT COUNT(*) FROM enquiries WHERE entity='mp_listings' AND user_id=?", $a);
    $list = rows("SELECT q.*, t.title item_title, t.status item_status, t.contact_name, u.name seller_name FROM enquiries q LEFT JOIN mp_listings t ON t.id=q.entity_id
        LEFT JOIN users u ON u.id=q.owner_user_id WHERE q.entity='mp_listings' AND q.user_id=? ORDER BY q.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $a);
    $cov = pl_ent_covers(pl_mp_entity(), array_map('intval', array_column($list, 'entity_id')));
    return ['total' => $total, 'page' => $page, 'per' => $per, 'total_pages' => (int)ceil($total / $per),
        'enquiries' => array_map(fn($q) => ['id' => (int)$q['id'], 'listing_id' => (int)$q['entity_id'], 'listing_title' => $q['item_title'], 'listing_cover' => $cov[$q['entity_id']] ?? null,
            'listing_status' => pl_mp_status_api($q['item_status']), 'seller' => $q['contact_name'] ?: $q['seller_name'], 'message' => $q['message'],
            'status' => pl_mp_enq_status($q['status']), 'responded_at' => $q['responded_at'], 'created_at' => $q['created_at']], $list)];
}, false, false);

/* enquiry status: seller marks viewed / responded / closed; the buyer can close their own */
pl_action('marketplace_enquiry_status', function ($x) {
    $q = rows("SELECT * FROM enquiries WHERE id=? AND entity='mp_listings'", [(int)($_POST['enquiry_id'] ?? $_POST['id'] ?? 0)])[0] ?? null;
    $st = (string)($_POST['status'] ?? '');
    if (!$q) return ['error' => 'Enquiry not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    $seller = (int)$q['owner_user_id'] === (int)$x['uid']; $buyer = (int)$q['user_id'] === (int)$x['uid'];
    if (!$seller && !$buyer) return ['error' => 'This is not your enquiry.', 'code' => 'PERMISSION_DENIED', '_code' => 403];
    if (!in_array($st, $seller ? ['viewed', 'responded', 'closed'] : ['closed'], true)) return ['error' => 'Choose a valid status.', 'code' => 'VALIDATION_ERROR'];
    db()->prepare('UPDATE enquiries SET status=?' . ($st === 'responded' ? ', responded_at=NOW()' : '') . ' WHERE id=?')->execute([$st, (int)$q['id']]);
    if ($st === 'responded' && $q['status'] !== 'responded') {
        $t = (string)(rows('SELECT title FROM mp_listings WHERE id=?', [(int)$q['entity_id']])[0]['title'] ?? 'your enquiry');
        $reply = mb_substr(trim((string)($_POST['reply'] ?? '')), 0, 1000);
        pl_notify_user((int)$q['user_id'], $q['community_id'] ? (int)$q['community_id'] : null, 'Seller responded', "The seller replied about \"$t\"." . ($reply !== '' ? " Message: $reply" : ' They will contact you soon.'), 'marketplace', 'mp_listings', (int)$q['entity_id']);
    }
    return ['message' => 'Enquiry marked as ' . $st . '.', 'status' => $st];
});

/* save / unsave without toggling (spec 19) */
pl_action('marketplace_save_listing', function ($x) {
    $id = (int)($_POST['id'] ?? 0);
    if (!pl_api_visible(pl_mp_entity(), $id, $x['cid'], $x['uid'])) return pl_mp_nf();
    if (scalar("SELECT COUNT(*) FROM favourites WHERE user_id=? AND entity='mp_listings' AND entity_id=?", [$x['uid'], $id])) return ['message' => 'Already saved.', 'code' => 'ALREADY_SAVED', 'saved' => true];
    db()->prepare("INSERT INTO favourites (user_id, entity, entity_id) VALUES (?,'mp_listings',?)")->execute([$x['uid'], $id]);
    return ['message' => 'Saved.', 'saved' => true];
});
pl_action('marketplace_unsave_listing', function ($x) {
    db()->prepare("DELETE FROM favourites WHERE user_id=? AND entity='mp_listings' AND entity_id=?")->execute([$x['uid'], (int)($_POST['id'] ?? 0)]);
    return ['message' => 'Removed from saved.', 'saved' => false];
});
pl_mp_wrap('marketplace_saved', fn($x, $next) => pl_mp_items($next($x)));

/* categories, subcategories and the dynamic field schema (spec 7 & 38) */
pl_action('marketplace_subcategories', fn($x) => ['subcategories' => array_values(array_map(fn($c) => ['id' => (int)$c['id'], 'name' => $c['name']],
    rows("SELECT id, name FROM categories WHERE module='marketplace' AND parent_id=? AND is_active=1 ORDER BY sort_order, name", [(int)($_GET['category_id'] ?? 0)])))], true, false);
pl_action('marketplace_category_fields', function ($x) {
    $cat = (int)($_GET['category_id'] ?? 0);
    if (!$cat || !scalar("SELECT COUNT(*) FROM categories WHERE id=? AND module='marketplace'", [$cat])) return ['error' => 'Choose a valid category.', 'code' => 'INVALID_CATEGORY'];
    return ['category_id' => $cat, 'fields' => pl_mp_fields($cat, (int)($_GET['subcategory_id'] ?? 0)), 'conditions' => PL_MP_CONDITIONS];
}, true, false);
foreach (['marketplace_subcategories', 'marketplace_category_fields'] as $__a) pl_action_nocomm($__a);

/* recently viewed & recommended (spec 28, 29) */
pl_action('marketplace_recent', fn($x) => pl_mp_search($x, ['sort' => 'recent'] + $_GET,
    't.id IN (SELECT listing_id FROM mp_recent_views WHERE user_id=?)', [$x['uid']]), false, false);
pl_action('marketplace_recommended', function ($x) {
    $rw = pl_mp_recommend_where((int)$x['uid']);
    if (!$rw) return pl_mp_search($x, ['sort' => 'recent'] + $_GET, 't.user_id<>?', [$x['uid']]) + ['basis' => 'latest'];
    return pl_mp_search($x, $_GET, ...$rw) + ['basis' => 'your activity'];
}, false, false);

/* home (spec 9): categories with counts, featured, latest, and for members recently viewed + recommended */
pl_action('marketplace_home', function ($x) {
    pl_mp_expire();
    $E = pl_mp_entity();
    $a = []; $w = pl_ent_where($E, $x['cid'], $a);
    $counts = array_column(rows("SELECT t.category_id, COUNT(*) n FROM mp_listings t WHERE $w GROUP BY t.category_id", $a), 'n', 'category_id');
    $cats = array_map(fn($c) => ['id' => (int)$c['id'], 'name' => $c['name'], 'icon' => $c['icon'], 'listing_count' => (int)($counts[$c['id']] ?? 0)],
        rows("SELECT id, name, icon FROM categories WHERE module='marketplace' AND parent_id IS NULL AND is_active=1 ORDER BY sort_order, name"));
    $_REQUEST['per'] = 8; $_REQUEST['page'] = 1;
    $out = ['categories' => $cats,
        'featured' => pl_mp_search($x, ['sort' => 'recent'], 't.is_featured=1')['items'],
        'latest' => pl_mp_search($x, ['sort' => 'recent'])['items']];
    if ($x['uid']) {
        $out['recently_viewed'] = pl_mp_search($x, ['sort' => 'recent'], 't.id IN (SELECT listing_id FROM mp_recent_views WHERE user_id=?)', [$x['uid']])['items'];
        $rw = pl_mp_recommend_where((int)$x['uid']);
        $out['recommended'] = $rw ? pl_mp_search($x, [], ...$rw)['items'] : [];
    }
    return $out;
}, true, false);

/* safety: report seller, block / unblock seller (spec 31, 32) */
pl_action('marketplace_report_seller', function ($x) {
    $sid = (int)($_POST['seller_id'] ?? 0);
    if (!$sid && ($r = pl_mp_row((int)($_POST['id'] ?? 0)))) $sid = (int)$r['user_id'];
    if (!$sid || !scalar('SELECT COUNT(*) FROM users WHERE id=?', [$sid])) return ['error' => 'Seller not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    if ($sid === (int)$x['uid']) return ['error' => 'You cannot report yourself.', 'code' => 'VALIDATION_ERROR'];
    $reason = trim((string)($_POST['reason'] ?? ''));
    if (!in_array($reason, PL_MP_SELLER_REASONS, true)) return ['error' => 'Please choose a reason.', 'code' => 'VALIDATION_ERROR'];
    $res = pl_report_submit($x['user'], $x['cid'] ?: null, 'report', 'user', $sid, 'Marketplace seller: ' . $reason, (string)($_POST['details'] ?? ''));
    if (!empty($res['already'])) $res['message'] = 'You have already reported this seller. Our team is reviewing it.';
    unset($res['already']);
    return $res;
});
pl_action('marketplace_block_seller', function ($x) {
    $sid = (int)($_POST['seller_id'] ?? 0);
    if (!$sid && ($r = pl_mp_row((int)($_POST['id'] ?? 0)))) $sid = (int)$r['user_id'];
    if (!$sid || $sid === (int)$x['uid']) return ['error' => 'Seller not found.', 'code' => 'NOT_FOUND', '_code' => 404];
    db()->prepare("INSERT IGNORE INTO user_blocks (user_id, blocked_user_id, module) VALUES (?,?,'marketplace')")->execute([$x['uid'], $sid]);
    return ['message' => 'Seller blocked. You will not see their listings and they cannot contact you.', 'blocked' => true];
});
pl_action('marketplace_unblock_seller', function ($x) {
    db()->prepare("DELETE FROM user_blocks WHERE user_id=? AND blocked_user_id=? AND module='marketplace'")->execute([$x['uid'], (int)($_POST['seller_id'] ?? 0)]);
    return ['message' => 'Seller unblocked.', 'blocked' => false];
});
pl_action('marketplace_blocked_sellers', fn($x) => ['sellers' => array_map(fn($b) => ['seller_id' => (int)$b['blocked_user_id'], 'name' => $b['name'], 'blocked_at' => $b['created_at']],
    rows("SELECT b.blocked_user_id, b.created_at, u.name FROM user_blocks b LEFT JOIN users u ON u.id=b.blocked_user_id WHERE b.user_id=? AND b.module='marketplace' ORDER BY b.created_at DESC", [$x['uid']]))], false, false);

/* marketplace notifications (spec 33) */
pl_action('marketplace_notifications', function ($x) {
    [$page, $per] = pl_api_page();
    $w = "user_id=? AND (entity='mp_listings' OR type='marketplace')";
    $total = (int)scalar("SELECT COUNT(*) FROM user_notifications WHERE $w", [$x['uid']]);
    return ['total' => $total, 'page' => $page, 'per' => $per, 'total_pages' => (int)ceil($total / $per),
        'unread' => (int)scalar("SELECT COUNT(*) FROM user_notifications WHERE $w AND is_read=0", [$x['uid']]),
        'notifications' => array_map(fn($n) => ['id' => (int)$n['id'], 'title' => $n['title'], 'message' => $n['message'], 'listing_id' => $n['entity'] === 'mp_listings' ? (int)$n['entity_id'] : null,
            'is_read' => (bool)$n['is_read'], 'created_at' => $n['created_at']], rows("SELECT * FROM user_notifications WHERE $w ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per), [$x['uid']]))];
}, false, false);
pl_action('marketplace_notification_read', function ($x) {
    $id = (int)($_POST['id'] ?? 0);
    db()->prepare("UPDATE user_notifications SET is_read=1 WHERE user_id=? AND (entity='mp_listings' OR type='marketplace')" . ($id ? ' AND id=?' : ''))->execute($id ? [$x['uid'], $id] : [$x['uid']]);
    return ['message' => 'Marked as read.'];
});
foreach (['marketplace_my_enquiries', 'marketplace_enquiry_status', 'marketplace_notifications', 'marketplace_notification_read', 'marketplace_blocked_sellers',
    'marketplace_block_seller', 'marketplace_unblock_seller', 'marketplace_report_seller'] as $__a) pl_action_nocomm($__a);

/* the spec's action names (section 51) */
foreach ([
    'marketplace_listings' => 'marketplace_list', 'marketplace_listing_details' => 'marketplace_details', 'search_marketplace' => 'marketplace_search',
    'create_marketplace_listing' => 'marketplace_create', 'update_marketplace_listing' => 'marketplace_update', 'my_marketplace_listings' => 'marketplace_my',
    'close_marketplace_listing' => 'marketplace_close', 'mark_marketplace_sold' => 'marketplace_mark_sold', 'renew_marketplace_listing' => 'marketplace_renew',
    'delete_marketplace_listing' => 'marketplace_delete', 'upload_marketplace_images' => 'marketplace_upload', 'delete_marketplace_image' => 'marketplace_photo_delete',
    'set_marketplace_primary_image' => 'marketplace_photo_primary', 'reorder_marketplace_images' => 'marketplace_photo_reorder',
    'save_marketplace_listing' => 'marketplace_save_listing', 'unsave_marketplace_listing' => 'marketplace_unsave_listing', 'saved_marketplace_listings' => 'marketplace_saved',
    'my_marketplace_enquiries' => 'marketplace_my_enquiries', 'listing_enquiries' => 'marketplace_enquiries', 'update_marketplace_enquiry_status' => 'marketplace_enquiry_status',
    'recently_viewed_marketplace' => 'marketplace_recent', 'recommended_marketplace_listings' => 'marketplace_recommended',
    'report_marketplace_listing' => 'marketplace_report', 'report_marketplace_seller' => 'marketplace_report_seller',
    'block_marketplace_seller' => 'marketplace_block_seller', 'unblock_marketplace_seller' => 'marketplace_unblock_seller',
    'mark_marketplace_notification_read' => 'marketplace_notification_read', 'marketplace_post' => 'marketplace_create', 'marketplace_edit' => 'marketplace_update',
] as $__alias => $__name) pl_mp_alias($__alias, $__name);
unset($__a, $__alias, $__name);
