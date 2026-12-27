<?php
// Marketplace: one classifieds engine. The registry entity 'mp_listing' (modules.php) holds the listings;
// this file adds what the spec needs on top: admin-managed dynamic fields per category, the full status lifecycle
// (draft, pending_approval, active, rejected, sold, closed, expired, suspended), sold / renew / soft delete,
// enquiry statuses (sent, viewed, responded, closed), recently viewed, rule-based recommendations, blocked sellers,
// buyer & seller notifications and listing expiry. API actions: includes/ext/mp_api.php. Loaded from bridge.php.

/* database status => status name used by the API / apps (spec section 5) */
const PL_MP_STATUS_API = ['draft' => 'draft', 'pending' => 'pending_approval', 'approved' => 'active', 'rejected' => 'rejected',
    'sold' => 'sold', 'closed' => 'closed', 'expired' => 'expired', 'suspended' => 'suspended'];
const PL_MP_STATUS_LABEL = ['draft' => 'Draft', 'pending' => 'Pending approval', 'approved' => 'Active', 'rejected' => 'Rejected',
    'sold' => 'Sold', 'closed' => 'Closed', 'expired' => 'Expired', 'suspended' => 'Suspended'];
const PL_MP_CONDITIONS = ['New', 'Like New', 'Good', 'Used', 'Refurbished', 'Not applicable'];
const PL_MP_FIELD_TYPES = ['text' => 'Text', 'number' => 'Number', 'select' => 'Dropdown (choose one)', 'yesno' => 'Yes / No', 'date' => 'Date', 'textarea' => 'Long text'];
const PL_MP_ENQ_STATUSES = ['sent', 'viewed', 'responded', 'closed'];
const PL_MP_REPORT_REASONS = ['Fake Listing', 'Fraud / Scam', 'Incorrect Information', 'Duplicate Listing', 'Inappropriate Content', 'Prohibited Item', 'Already Sold', 'Misleading Price', 'Other'];
const PL_MP_SELLER_REASONS = ['Fraudulent Seller', 'Harassment', 'Fake Information', 'Spam', 'Other'];
/* changing one of these on an approved listing sends it back for admin review (spec section 21) */
const PL_MP_MAJOR_FIELDS = ['category_id', 'subcategory_id', 'title', 'price', 'description', 'location', 'city'];

pl_need_table('marketplace_category_fields', "CREATE TABLE IF NOT EXISTS marketplace_category_fields (id INT AUTO_INCREMENT PRIMARY KEY, category_id INT NOT NULL,
    field_key VARCHAR(60) NOT NULL, label VARCHAR(120) NOT NULL, field_type VARCHAR(20) NOT NULL DEFAULT 'text', options TEXT NULL, placeholder VARCHAR(160) NULL,
    is_required TINYINT DEFAULT 0, show_in_filters TINYINT DEFAULT 0, sort_order INT DEFAULT 0, is_active TINYINT DEFAULT 1, created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cat_key (category_id, field_key), KEY idx_cat (category_id, is_active, sort_order)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
pl_need_table('mp_recent_views', "CREATE TABLE IF NOT EXISTS mp_recent_views (user_id INT NOT NULL, listing_id INT NOT NULL, viewed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, listing_id), KEY idx_user_time (user_id, viewed_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
pl_need_table('user_blocks', "CREATE TABLE IF NOT EXISTS user_blocks (user_id INT NOT NULL, blocked_user_id INT NOT NULL, module VARCHAR(30) NOT NULL DEFAULT 'marketplace',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (user_id, blocked_user_id, module), KEY idx_blocked (blocked_user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
foreach (['deleted_at' => 'DATETIME NULL', 'sold_at' => 'DATETIME NULL', 'renewed_at' => 'DATETIME NULL', 'rejection_reason' => 'VARCHAR(500) NULL',
    'expiry_notice_at' => 'DATETIME NULL'] as $__c => $__t) pl_need_column('mp_listings', $__c, $__t);
pl_need_column('enquiries', 'responded_at', 'DATETIME NULL');
unset($__c, $__t);

$GLOBALS['PL_SETTINGS']['mp_max_images'] = ['Marketplace: most photos per listing', 10, 'int'];
$GLOBALS['PL_SETTINGS']['mp_whatsapp_contact'] = ['Marketplace: show WhatsApp / call buttons to logged-in members (the in-app enquiry is always on)', 1, 'bool'];

/* ---------- listing fee: Rs 100 per listing, paid through Razorpay before the listing goes to the admin ----------
   Collected only while Razorpay is set up and the setting is on; until then listings are posted free. */
pl_need_column('mp_listings', 'payment_status', "VARCHAR(20) NOT NULL DEFAULT 'not_required'");
pl_need_column('mp_listings', 'paid_txn_id', 'INT NULL');
$GLOBALS['PL_SETTINGS']['mp_fee_enabled'] = ['Marketplace: members pay the listing fee (Admin > Packages > Marketplace listing fee) before a listing is published', 1, 'bool'];
$GLOBALS['PL_SETTINGS']['mp_fee_auto_publish'] = ['Marketplace: paid listings go live straight away (off = the admin approves them after payment)', 0, 'bool'];
const PL_MP_FEE_NAME = 'Marketplace listing fee';
const PL_MP_FEE_DEFAULT = 100;

function pl_mp_fee_package(): ?array {
    try {
        $p = rows("SELECT * FROM packages WHERE module_key='marketplace' AND name=? ORDER BY is_active DESC, id LIMIT 1", [PL_MP_FEE_NAME])[0] ?? null;
        if (!$p) {
            db()->prepare("INSERT INTO packages (community_id, visibility_type, status, is_active, module_key, name, price, validity_days, description, features, sort_order)
                VALUES (NULL, 'global', 'approved', 1, 'marketplace', ?, ?, ?, 'Fee to publish one marketplace listing.', ?, 0)")
                ->execute([PL_MP_FEE_NAME, PL_MP_FEE_DEFAULT, max(1, (int)pl_setting('listing_expiry_days')), "One listing\nPhotos and full details\nShown to everyone"]);
            $p = rows("SELECT * FROM packages WHERE module_key='marketplace' AND name=? ORDER BY id LIMIT 1", [PL_MP_FEE_NAME])[0] ?? null;
        }
        return $p;
    } catch (Throwable $e) { return null; }
}
function pl_mp_fee_amount(): float { $p = pl_mp_fee_package(); return $p && (float)$p['price'] > 0 ? (float)$p['price'] : (float)PL_MP_FEE_DEFAULT; }
function pl_mp_fee_on(): bool {
    if (!pl_rzp_ready() || !pl_setting('mp_fee_enabled')) return false;
    $p = pl_mp_fee_package();
    return $p && (int)$p['is_active'] === 1 && (float)$p['price'] > 0;
}
/* what the app / page needs to start the payment for one listing */
function pl_mp_fee_info(int $listingId): array {
    $p = pl_mp_fee_package();
    return ['package_id' => (int)($p['id'] ?? 0), 'amount' => pl_mp_fee_amount(), 'ref_entity' => 'mp_listing', 'ref_id' => $listingId,
        'pay_url' => '/peoplelink/first/marketplace/pay-listing.php?id=' . $listingId];
}
/* called from pl_activate_package once the payment is verified (app, website or webhook) */
function pl_mp_fee_paid(array $t): void {
    $r = $t['ref_id'] ? (rows('SELECT * FROM mp_listings WHERE id=? AND deleted_at IS NULL', [(int)$t['ref_id']])[0] ?? null) : null;
    if (!$r || $r['payment_status'] === 'paid') return;
    $live = (bool)pl_setting('mp_fee_auto_publish');
    $set = "payment_status='paid', paid_txn_id=?";
    if ($r['status'] === 'draft') $set .= $live ? ", status='approved', approved_at=NOW(), expires_at=NOW() + INTERVAL " . max(1, (int)pl_setting('listing_expiry_days')) . ' DAY' : ", status='pending'";
    db()->prepare("UPDATE mp_listings SET $set WHERE id=?")->execute([(int)$t['id'], (int)$r['id']]);
    $cid = $r['community_id'] ? (int)$r['community_id'] : null;
    if ($live) pl_publish_notify(pl_mp_entity(), (int)$r['id']);
    if (!$live && $r['status'] === 'draft') admin_notify('marketplace', 'New listing waiting for approval', pl_an_user_name((int)$r['user_id']) . ' paid the listing fee for “' . $r['title'] . '”.', 'admin/manage.php?e=mp_listing&view=' . (int)$r['id'], $cid, 'mp_listing', (int)$r['id']);
    pl_notify_user((int)$r['user_id'], $cid, $live ? 'Your listing is live' : 'Listing sent for approval',
        $live ? '“' . $r['title'] . '” is now live on the PeopleLink Marketplace.' : 'Payment received for “' . $r['title'] . '”. It goes live once the admin approves it.', 'marketplace', 'mp_listing', (int)$r['id']);
}

function pl_mp_entity(): array { return pl_entity('mp_listing'); }
function pl_mp_status_api(?string $s): string { return PL_MP_STATUS_API[$s ?? ''] ?? (string)$s; }
function pl_mp_status_db(string $s): ?string { $f = array_flip(PL_MP_STATUS_API); return $f[$s] ?? (isset(PL_MP_STATUS_API[$s]) ? $s : null); }

/* ---------- dynamic category fields ---------- */

/* default field sets from the spec; added once per category (matched by name), admin edits them afterwards */
function pl_mp_seed_fields(): void {
    static $done = false;
    if ($done) return; $done = true;
    try { if ((int)scalar('SELECT COUNT(*) FROM marketplace_category_fields')) return; } catch (Throwable $e) { return; }
    $owners = 'First Owner|Second Owner|Third Owner|Fourth or More Owner';
    $sets = [
        'property' => [['property_type', 'Property type', 'select', 'Apartment / Flat|Independent House|Villa|Residential Plot|Commercial Property|Shop / Office|Land|Other', 1],
            ['sale_rent', 'For sale or rent', 'select', 'Sale|Rent|Lease', 1], ['usage_type', 'Residential / Commercial', 'select', 'Residential|Commercial', 0],
            ['area_size', 'Area', 'number', '', 1], ['area_unit', 'Area unit', 'select', 'sq ft|sq yards|sq m|acres|cents', 0],
            ['bedrooms', 'Bedrooms', 'number', '', 0], ['bathrooms', 'Bathrooms', 'number', '', 0], ['furnishing', 'Furnishing', 'select', 'Furnished|Semi-furnished|Unfurnished', 0],
            ['facing', 'Facing', 'select', 'East|West|North|South|North-East|North-West|South-East|South-West', 0], ['floor_no', 'Floor', 'number', '', 0],
            ['total_floors', 'Total floors', 'number', '', 0], ['parking', 'Parking', 'select', 'None|Bike|Car|Car & Bike', 0]],
        'cars' => [['vehicle_brand', 'Brand', 'text', '', 1], ['vehicle_model', 'Model', 'text', '', 1], ['variant', 'Variant', 'text', '', 0], ['vehicle_year', 'Year', 'number', '', 1],
            ['kilometres_driven', 'KM driven', 'number', '', 1], ['fuel_type', 'Fuel type', 'select', 'Petrol|Diesel|CNG|LPG|Electric|Hybrid', 1],
            ['transmission', 'Transmission', 'select', 'Manual|Automatic', 1], ['ownership', 'Ownership', 'select', $owners, 1], ['insurance_valid_till', 'Insurance valid till', 'date', '', 0]],
        'bikes' => [['vehicle_brand', 'Brand', 'text', '', 1], ['vehicle_model', 'Model', 'text', '', 1], ['vehicle_year', 'Year', 'number', '', 1],
            ['kilometres_driven', 'KM driven', 'number', '', 0], ['fuel_type', 'Fuel type', 'select', 'Petrol|Electric|Other', 0], ['ownership', 'Ownership', 'select', $owners, 0]],
        'electronics' => [['electronic_brand', 'Brand', 'text', '', 1], ['electronic_model', 'Model', 'text', '', 0], ['purchase_year', 'Purchase year', 'number', '', 0],
            ['warranty', 'Warranty available', 'yesno', '', 0], ['accessories', 'Accessories included', 'text', '', 0]],
        'furniture' => [['furniture_type', 'Item type', 'text', '', 1], ['material', 'Material', 'text', '', 0], ['dimensions', 'Dimensions', 'text', '', 0]],
        'services' => [['service_type', 'Service category', 'text', '', 1], ['experience', 'Experience', 'text', '', 0], ['service_area', 'Service area', 'text', '', 1],
            ['service_pricing', 'Price type', 'select', 'Fixed|Per hour|Per day|Per visit|Negotiable', 0]],
        'other' => [['other_type', 'Item type', 'text', '', 0]],
    ];
    $map = ['property' => 'property', 'cars' => 'cars', 'bikes' => 'bikes', 'electronics' => 'electronics', 'mobiles' => 'electronics', 'laptops' => 'electronics',
        'cameras' => 'electronics', 'furniture' => 'furniture', 'furniture/home' => 'furniture', 'home items' => 'furniture', 'services' => 'services', 'other' => 'other'];
    $ins = db()->prepare('INSERT IGNORE INTO marketplace_category_fields (category_id, field_key, label, field_type, options, is_required, show_in_filters, sort_order) VALUES (?,?,?,?,?,?,?,?)');
    foreach (rows("SELECT id, name FROM categories WHERE module='marketplace' AND parent_id IS NULL") as $c) {
        $set = $sets[$map[strtolower(trim($c['name']))] ?? ''] ?? null;
        if (!$set) continue;
        foreach ($set as $i => [$k, $l, $t, $o, $req]) $ins->execute([(int)$c['id'], $k, $l, $t, $o !== '' ? $o : null, $req, in_array($t, ['select', 'yesno'], true) ? 1 : 0, $i + 1]);
    }
}

/* field schema for a category (its own fields, then the subcategory's own fields if any) */
function pl_mp_fields(int $catId, int $subId = 0, bool $activeOnly = true): array {
    if (!$catId) return [];
    pl_mp_seed_fields();
    $ids = array_values(array_filter([$catId, $subId]));
    $list = rows('SELECT * FROM marketplace_category_fields WHERE category_id IN (' . implode(',', array_map('intval', $ids)) . ')' . ($activeOnly ? ' AND is_active=1' : '')
        . ' ORDER BY category_id=' . (int)$catId . ' DESC, sort_order, id');
    $out = [];
    foreach ($list as $f) $out[$f['field_key']] = $out[$f['field_key']] ?? pl_mp_field_out($f);
    return array_values($out);
}
function pl_mp_field_out(array $f): array {
    $opts = $f['field_type'] === 'yesno' ? ['Yes', 'No'] : array_values(array_filter(array_map('trim', preg_split('/[|\n]+/', (string)$f['options']))));
    return ['id' => (int)$f['id'], 'category_id' => (int)$f['category_id'], 'key' => $f['field_key'], 'label' => $f['label'], 'type' => $f['field_type'],
        'options' => $f['field_type'] === 'select' || $f['field_type'] === 'yesno' ? $opts : [], 'placeholder' => $f['placeholder'],
        'required' => (bool)$f['is_required'], 'filter' => (bool)$f['show_in_filters'], 'sort_order' => (int)$f['sort_order'], 'is_active' => (bool)$f['is_active']];
}

/* checks the posted dynamic fields; returns [values, error]. Unknown keys are not accepted. */
function pl_mp_fields_check(int $catId, int $subId, array $in, array $old = [], bool $draft = false): array {
    $vals = [];
    foreach (pl_mp_fields($catId, $subId) as $f) {
        $has = array_key_exists($f['key'], $in);
        $v = $has ? $in[$f['key']] : ($old[$f['key']] ?? '');
        $v = is_array($v) ? implode(', ', array_map('trim', $v)) : trim((string)$v);
        if ($v === '') { if ($f['required'] && !$draft) return [null, $f['label'] . ' is required.']; $vals[$f['key']] = ''; continue; }
        if ($f['type'] === 'number') { $n = str_replace(',', '', $v); if (!is_numeric($n) || $n < 0) return [null, $f['label'] . ' must be a number.']; $v = (string)(0 + $n); }
        elseif ($f['type'] === 'date') { $d = date_create($v); if (!$d) return [null, $f['label'] . ' must be a valid date.']; $v = $d->format('Y-m-d'); }
        elseif (in_array($f['type'], ['select', 'yesno'], true)) {
            $hit = null; foreach ($f['options'] as $o) if (strcasecmp($o, $v) === 0) $hit = $o;
            if ($hit === null) return [null, 'Choose a valid ' . $f['label'] . '.'];
            $v = $hit;
        } else $v = mb_substr($v, 0, $f['type'] === 'textarea' ? 2000 : 200);
        $vals[$f['key']] = $v;
    }
    return [$vals, null];
}

/* the listing's category-specific values, labelled (for details pages and the app) */
function pl_mp_specs(array $r): array {
    $d = json_decode((string)($r['details'] ?? ''), true) ?: [];
    $out = [];
    foreach (pl_mp_fields((int)$r['category_id'], (int)($r['subcategory_id'] ?? 0), false) as $f) {
        $v = trim((string)($d[$f['key']] ?? ''));
        if ($v === '') continue;
        if ($f['key'] === 'area_size' && !empty($d['area_unit'])) $v .= ' ' . $d['area_unit'];
        if ($f['key'] === 'area_unit') continue;
        $out[] = ['key' => $f['key'], 'label' => $f['label'], 'value' => $v];
    }
    return $out;
}

/* ---------- listing output for the apps ---------- */

function pl_mp_decorate(array $o, array $r, ?int $uid, bool $full = false): array {
    $o['listing_status'] = pl_mp_status_api($r['status'] ?? null);
    $o['condition'] = $r['item_condition'] ?? null;
    $o['negotiable'] = (bool)($r['price_negotiable'] ?? 0);
    $o['posted_at'] = $r['created_at'] ?? null;
    if (!isset($o['saved'])) $o['saved'] = $uid ? (bool)scalar('SELECT COUNT(*) FROM favourites WHERE user_id=? AND entity=? AND entity_id=?', [$uid, 'mp_listings', (int)$r['id']]) : false;
    if ($full) {
        $o['specs'] = pl_mp_specs($r);
        if (isset($o['images'])) $o['images'] = array_map(fn($m) => $m + ['image_id' => (int)$m['id'], 'full_url' => $m['url'], 'thumbnail_url' => $m['thumbnail_url'] ?? $m['url']], $o['images']);
        $o['seller'] = pl_mp_seller((int)$r['user_id'], $r);
        $own = $uid && (int)$r['user_id'] === $uid;
        // contact: the in-app enquiry always; phone / WhatsApp only when the admin allows it; the seller email never (spec 14, 15)
        if (!$own) { $o['email'] = null; if (!pl_setting('mp_whatsapp_contact')) { $o['phone'] = null; $o['whatsapp'] = null; } }
        $o['can_enquire'] = !$own && ($r['status'] ?? '') === 'approved' && !pl_mp_blocked_between($uid, (int)$r['user_id']);
        $o['whatsapp_enabled'] = (bool)pl_setting('mp_whatsapp_contact') && !empty($o['whatsapp']);
        $o['report_reasons'] = PL_MP_REPORT_REASONS;
        $o['seller_report_reasons'] = PL_MP_SELLER_REASONS;
        if ($own) { $o['rejection_reason'] = $r['rejection_reason'] ?? null; $o['expires_at'] = $r['expires_at'] ?? null; $o['sold_at'] = $r['sold_at'] ?? null; }
        $o['seller_blocked'] = $uid ? pl_mp_is_blocked($uid, (int)$r['user_id']) : false;
    }
    return $o;
}

/* basic seller identity only - never the private phone / email / address (spec section 14) */
function pl_mp_seller(int $sellerId, array $r = []): array {
    $u = $sellerId ? (rows('SELECT id, name, created_at, community_id FROM users WHERE id=?', [$sellerId])[0] ?? null) : null;
    return ['id' => $sellerId ?: null, 'name' => trim((string)($r['contact_name'] ?? '')) ?: ($u['name'] ?? 'Seller'),
        'member_since' => $u ? date('M Y', strtotime($u['created_at'])) : null, 'city' => $r['city'] ?? null,
        'community' => $u && $u['community_id'] ? (pl_community_names()[$u['community_id']] ?? null) : null,
        'active_listings' => $sellerId ? (int)scalar("SELECT COUNT(*) FROM mp_listings WHERE user_id=? AND status='approved' AND is_active=1 AND deleted_at IS NULL", [$sellerId]) : 0];
}

/* ---------- blocked sellers ---------- */

function pl_mp_is_blocked(?int $uid, int $other): bool {
    return $uid && $other && (bool)scalar("SELECT COUNT(*) FROM user_blocks WHERE user_id=? AND blocked_user_id=? AND module='marketplace'", [$uid, $other]);
}
function pl_mp_blocked_between(?int $a, int $b): bool { return $a && $b && (pl_mp_is_blocked($a, $b) || pl_mp_is_blocked($b, $a)); }
function pl_mp_blocked_ids(?int $uid): array {
    return $uid ? array_map('intval', array_column(rows("SELECT blocked_user_id FROM user_blocks WHERE user_id=? AND module='marketplace'", [$uid]), 'blocked_user_id')) : [];
}
/* extra WHERE for public lists: hide listings of sellers this member blocked */
function pl_mp_list_where(?int $uid): array {
    $ids = pl_mp_blocked_ids($uid);
    return $ids ? ['t.user_id NOT IN (' . implode(',', $ids) . ')', []] : ['1=1', []];
}

/* ---------- recently viewed & recommendations ---------- */

function pl_mp_viewed(int $uid, int $listingId): void {
    db()->prepare('INSERT INTO mp_recent_views (user_id, listing_id, viewed_at) VALUES (?,?,NOW()) ON DUPLICATE KEY UPDATE viewed_at=NOW()')->execute([$uid, $listingId]);
    if (random_int(1, 20) === 1) db()->prepare('DELETE FROM mp_recent_views WHERE user_id=? AND viewed_at < (NOW() - INTERVAL 90 DAY)')->execute([$uid]);
}

/* rule-based (no AI): categories the member viewed or saved, their city, and a price band around what they looked at */
function pl_mp_recommend_where(int $uid): ?array {
    $cats = array_map('intval', array_column(rows("SELECT t.category_id, COUNT(*) n FROM (
        SELECT l.category_id FROM mp_recent_views v JOIN mp_listings l ON l.id=v.listing_id WHERE v.user_id=?
        UNION ALL SELECT l.category_id FROM favourites f JOIN mp_listings l ON l.id=f.entity_id WHERE f.user_id=? AND f.entity='mp_listings') t
        WHERE t.category_id IS NOT NULL GROUP BY t.category_id ORDER BY n DESC LIMIT 3", [$uid, $uid]), 'category_id'));
    if (!$cats) return null;
    $w = 't.category_id IN (' . implode(',', $cats) . ") AND t.user_id<>? AND t.id NOT IN (SELECT listing_id FROM mp_recent_views WHERE user_id=?)";
    $a = [$uid, $uid];
    $band = rows("SELECT AVG(l.price) p FROM mp_recent_views v JOIN mp_listings l ON l.id=v.listing_id WHERE v.user_id=? AND l.price > 0", [$uid])[0]['p'] ?? null;
    if ($band) { $w .= ' AND (t.price IS NULL OR t.price BETWEEN ? AND ?)'; array_push($a, (float)$band * 0.4, (float)$band * 2.5); }
    return [$w, $a];
}

/* ---------- lifecycle ---------- */

function pl_mp_notify_savers(array $r, string $what): void {
    $t = (string)$r['title'];
    foreach (rows("SELECT user_id FROM favourites WHERE entity='mp_listings' AND entity_id=? AND user_id<>?", [(int)$r['id'], (int)$r['user_id']]) as $s)
        pl_notify_user((int)$s['user_id'], $r['community_id'] ? (int)$r['community_id'] : null, $what === 'sold' ? 'Saved listing sold' : 'Saved listing closed',
            "\"$t\" from your saved listings has been " . ($what === 'sold' ? 'sold' : 'closed by the seller') . '.', 'marketplace', 'mp_listings', (int)$r['id']);
}

function pl_mp_set_state(array $r, string $state, int $uid): array {
    $E = pl_mp_entity();
    $cur = (string)$r['status'];
    if ($state === 'sold') {
        if (!in_array($cur, ['approved', 'expired'], true)) return ['error' => 'Only an active listing can be marked as sold.', 'code' => $cur === 'sold' ? 'LISTING_SOLD' : 'VALIDATION_ERROR'];
        pl_entity_update($E, (int)$r['id'], ['status' => 'sold', 'sold_at' => date('Y-m-d H:i:s')]);
        pl_mp_notify_savers($r, 'sold');
        db()->prepare("UPDATE enquiries SET status='closed' WHERE entity='mp_listings' AND entity_id=? AND status IN ('new','sent','viewed')")->execute([(int)$r['id']]);
        $msg = 'Marked as sold. It is no longer shown in search.';
    } elseif ($state === 'closed') {
        if (in_array($cur, ['closed', 'sold'], true)) return ['error' => 'This listing is already ' . $cur . '.', 'code' => $cur === 'sold' ? 'LISTING_SOLD' : 'LISTING_CLOSED'];
        pl_entity_update($E, (int)$r['id'], ['status' => 'closed', 'closed_at' => date('Y-m-d H:i:s')]);
        if ($cur === 'approved') pl_mp_notify_savers($r, 'closed');
        $msg = 'Listing closed.';
    } elseif ($state === 'renew') {
        if (!in_array($cur, ['expired', 'approved', 'closed'], true)) return ['error' => 'Only an expired, active or closed listing can be renewed.', 'code' => 'VALIDATION_ERROR'];
        $days = max(1, (int)pl_setting('listing_expiry_days'));
        // a closed listing goes back to the admin; an expired or active one keeps its approval
        $set = ['expires_at' => date('Y-m-d H:i:s', strtotime("+$days days")), 'renewed_at' => date('Y-m-d H:i:s'), 'expiry_notice_at' => null,
            'status' => $cur === 'closed' ? 'pending' : 'approved'];
        pl_entity_update($E, (int)$r['id'], $set);
        $msg = $cur === 'closed' ? 'Renewed and sent for approval.' : "Renewed for $days more days.";
    } elseif ($state === 'submit') {
        if ($cur !== 'draft') return ['error' => 'Only a draft can be submitted.', 'code' => 'VALIDATION_ERROR'];
        [, $err] = pl_mp_fields_check((int)$r['category_id'], (int)$r['subcategory_id'], [], json_decode((string)$r['details'], true) ?: []);
        if ($err) return ['error' => $err . ' Please edit the draft first.', 'code' => 'VALIDATION_ERROR'];
        pl_entity_update($E, (int)$r['id'], ['status' => 'pending']);
        $msg = 'Submitted for approval.';
    } else return ['error' => 'Unknown action.', 'code' => 'VALIDATION_ERROR'];
    pl_audit('mp_' . $state, 'mp_listing', (int)$r['id'], (string)$r['title'], $r['community_id'] ? (int)$r['community_id'] : null);
    return ['message' => $msg, 'item' => pl_mp_decorate(pl_ent_out($E, pl_entity_row($E, (int)$r['id']), $uid, true), pl_entity_row($E, (int)$r['id']), $uid, true)];
}

/* expiry (spec section 25): runs at most every 30 minutes from normal traffic, or from cron */
function pl_mp_expire(bool $force = false): int {
    try {
        $mark = __DIR__ . '/../uploads/.mp-expire-check';
        if (!$force && is_file($mark) && filemtime($mark) > time() - 1800) return 0;
        @touch($mark);
        // reminder 2 days before
        foreach (rows("SELECT id, user_id, title, community_id, expires_at FROM mp_listings WHERE status='approved' AND deleted_at IS NULL AND expires_at IS NOT NULL
            AND expires_at BETWEEN NOW() AND (NOW() + INTERVAL 2 DAY) AND expiry_notice_at IS NULL LIMIT 200") as $r) {
            pl_notify_user((int)$r['user_id'], $r['community_id'] ? (int)$r['community_id'] : null, 'Listing expiring soon',
                "\"{$r['title']}\" expires on " . date('d M Y', strtotime($r['expires_at'])) . '. Renew it from My Listings to keep it live.', 'marketplace', 'mp_listings', (int)$r['id']);
            db()->prepare('UPDATE mp_listings SET expiry_notice_at=NOW(), updated_at=updated_at WHERE id=?')->execute([(int)$r['id']]);
        }
        $n = 0;
        foreach (rows("SELECT id, user_id, title, community_id FROM mp_listings WHERE status='approved' AND deleted_at IS NULL AND expires_at IS NOT NULL AND expires_at < NOW() LIMIT 500") as $r) {
            db()->prepare("UPDATE mp_listings SET status='expired' WHERE id=? AND status='approved'")->execute([(int)$r['id']]);
            pl_notify_user((int)$r['user_id'], $r['community_id'] ? (int)$r['community_id'] : null, 'Listing expired',
                "\"{$r['title']}\" has expired and is hidden from search. You can renew it from My Listings.", 'marketplace', 'mp_listings', (int)$r['id']);
            $n++;
        }
        return $n;
    } catch (Throwable $e) { error_log('PL mp expire: ' . $e->getMessage()); return 0; }
}

/* enquiry status, as the API names it (older rows say 'new') */
function pl_mp_enq_status(string $s): string { return $s === 'new' ? 'sent' : $s; }
