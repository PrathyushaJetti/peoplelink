<?php
/* Central master data for common fields: "Enter once - save once - reuse everywhere".
   - One table (master_values) holds the values of every common field (state, district, mandal, village, city, sub-community,
     qualification, occupation, designation, company, gothram, native place).
   - Location values are linked: district -> state, mandal -> district, village -> mandal. A sub-community belongs to a community.
   - When any form on the website / app is saved, new values are learned once (no duplicates: "hyderabad", "Hyderabad " and
     "HYDERABAD" are the same value) and are offered as suggestions in every form after that.
   - Admin -> Master Data: add, edit, approve, hide and merge values. With the setting "new values need approval" on,
     values typed by members are suggested only after an admin approves them. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

pl_need_table('master_values', "CREATE TABLE IF NOT EXISTS master_values (id INT AUTO_INCREMENT PRIMARY KEY, field_key VARCHAR(40) NOT NULL, value VARCHAR(150) NOT NULL,
    norm VARCHAR(150) NOT NULL, parent_id INT NOT NULL DEFAULT 0, status VARCHAR(12) NOT NULL DEFAULT 'new', uses INT NOT NULL DEFAULT 0, created_by INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_master (field_key, parent_id, norm), KEY idx_field (field_key, status, parent_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$GLOBALS['PL_SETTINGS']['master_values_need_approval'] = ['Master data: values typed by members are suggested only after an admin approves them', 0, 'bool'];

/* field => [label, parent field ('community' = the member's community)] */
const PL_MASTER_FIELDS = [
    'state' => ['State', null], 'district' => ['District', 'state'], 'mandal' => ['Mandal', 'district'], 'village' => ['Village', 'mandal'],
    'city' => ['City / Town', null], 'sub_community' => ['Sub-community / Sub-caste', 'community'], 'surname' => ['Surname', 'community'], 'gothram' => ['Gothram', null], 'native_place' => ['Native place', null],
    'qualification' => ['Qualification / Degree / Course', null], 'occupation' => ['Occupation / Profession', null], 'designation' => ['Designation', null], 'company' => ['Company / Business', null],
    // More central lists
    'country' => ['Country', null], 'specialization' => ['Specialization', null], 'industry' => ['Industry', null],
    'report_reason' => ['Report reason', null], 'complaint_type' => ['Complaint type', null],
];
/* form field names (any module) -> master field */
const PL_MASTER_ALIASES = [
    'state' => 'state', 'address_state' => 'state', 'district' => 'district', 'address_district' => 'district', 'mandal' => 'mandal', 'address_mandal' => 'mandal',
    'village' => 'village', 'address_village' => 'village', 'city' => 'city', 'address_city' => 'city', 'current_city' => 'city', 'event_city' => 'city', 'ad_city' => 'city', 'work_location' => 'city',
    'sub_community' => 'sub_community', 'subcommunity' => 'sub_community', 'surname' => 'surname', 'gothram' => 'gothram', 'gotram' => 'gothram', 'community_gotram' => 'gothram',
    'native_place' => 'native_place', 'family_location' => 'native_place', 'birth_place' => 'native_place',
    'qualification' => 'qualification', 'education' => 'qualification', 'education_detail' => 'qualification', 'primary_education' => 'qualification',
    'occupation' => 'occupation', 'profession' => 'occupation', 'primary_occupation' => 'occupation', 'designation' => 'designation', 'company' => 'company', 'company_name' => 'company',
    'country' => 'country', 'address_country' => 'country', 'specialization' => 'specialization', 'specialisation' => 'specialization', 'industry' => 'industry',
];
const PL_MASTER_SKIP = ['other', 'others', 'any', 'none', 'na', 'n a', 'nil', 'select', 'not applicable', 'dont know', 'don t know', 'prefer not to say', 'not working'];

// comparison key: letters and digits only, so "Ranga Reddy", "Rangareddy" and "RANGAREDDY." are one value
function pl_master_norm(string $v): string { return preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($v)); }
/* tidy spelling for a brand-new value: single spaces, first letters capital when typed all small / all capital */
function pl_master_tidy(string $v): string {
    $v = trim(preg_replace('/\s+/', ' ', $v));
    return ($v === mb_strtolower($v) || $v === mb_strtoupper($v)) && mb_strlen($v) > 3 ? mb_convert_case($v, MB_CASE_TITLE) : $v;
}
function pl_master_ok_value(string $v): bool {
    $n = pl_master_norm($v);
    return mb_strlen($n) >= 2 && mb_strlen($v) <= 150 && !ctype_digit($n) && !in_array($n, array_map('pl_master_norm', PL_MASTER_SKIP), true) && !preg_match('/@|https?:|\d{6,}/', $v);
}

/* the id of a value (looked up case-insensitively), or 0 */
function pl_master_id(string $field, string $value, int $parentId = 0): int {
    if ($value === '') return 0;
    return (int)(scalar('SELECT id FROM master_values WHERE field_key=? AND parent_id=? AND norm=?', [$field, $parentId, pl_master_norm($value)]) ?: 0);
}

/* find a value or add it once; returns [id, canonical spelling] */
function pl_master_remember(string $field, string $value, int $parentId = 0, ?int $uid = null, bool $byAdmin = false): array {
    if (!isset(PL_MASTER_FIELDS[$field]) || !pl_master_ok_value($value)) return [0, $value];
    $norm = pl_master_norm($value);
    $row = rows('SELECT id, value, status FROM master_values WHERE field_key=? AND parent_id=? AND norm=?', [$field, $parentId, $norm])[0] ?? null;
    if ($row) {
        db()->prepare('UPDATE master_values SET uses=uses+1' . ($byAdmin && $row['status'] !== 'approved' ? ", status='approved'" : '') . ' WHERE id=?')->execute([$row['id']]);
        return [(int)$row['id'], $row['value']];
    }
    $status = $byAdmin ? 'approved' : (pl_setting('master_values_need_approval') ? 'pending' : 'new');
    db()->prepare('INSERT IGNORE INTO master_values (field_key, value, norm, parent_id, status, uses, created_by) VALUES (?,?,?,?,?,1,?)')
        ->execute([$field, pl_master_tidy($value), $norm, $parentId, $status, $uid]);
    return [(int)(db()->lastInsertId() ?: pl_master_id($field, $value, $parentId)), pl_master_tidy($value)];
}

/* flatten a submitted form (address[state] -> state) into master field => value */
function pl_master_pick(array $in): array {
    $out = [];
    $walk = function ($arr) use (&$walk, &$out) {
        foreach ($arr as $k => $v) {
            if (is_array($v)) { $walk($v); continue; }
            $f = PL_MASTER_ALIASES[strtolower((string)$k)] ?? null;
            if ($f && is_scalar($v) && trim((string)$v) !== '' && !isset($out[$f])) $out[$f] = trim((string)$v);
        }
    };
    $walk($in);
    return $out;
}

/* learn the common values of one saved form; never stops the save */
function pl_master_learn(array $in, int $cid = 0, ?int $uid = null): void {
    try {
        pl_ensure_schema();
        $v = pl_master_pick($in);
        if (!$v) return;
        $sid = isset($v['state']) ? pl_master_remember('state', $v['state'], 0, $uid)[0] : 0;
        $did = isset($v['district']) ? pl_master_remember('district', $v['district'], $sid, $uid)[0] : 0;
        $mid = isset($v['mandal']) ? pl_master_remember('mandal', $v['mandal'], $did, $uid)[0] : 0;
        if (isset($v['village'])) pl_master_remember('village', $v['village'], $mid, $uid);
        if (isset($v['sub_community']) && $cid) pl_master_remember('sub_community', $v['sub_community'], $cid, $uid);
        if (isset($v['surname']) && $cid) pl_master_remember('surname', $v['surname'], $cid, $uid);
        foreach (['city', 'gothram', 'native_place', 'qualification', 'occupation', 'designation', 'company', 'country', 'specialization', 'industry'] as $f) if (isset($v[$f])) pl_master_remember($f, $v[$f], 0, $uid);
    } catch (Throwable $e) { error_log('PL master learn: ' . $e->getMessage()); }
}

/* suggestions for one field (parent given as a value, e.g. district list for "Telangana") */
function pl_master_values(string $field, string $parent = '', int $cid = 0, string $q = '', int $limit = 50): array {
    if (!isset(PL_MASTER_FIELDS[$field])) return [];
    pl_master_seed_if_empty();
    $pf = PL_MASTER_FIELDS[$field][1];
    $parentId = 0;
    if ($pf === 'community') $parentId = $cid;
    elseif ($pf && $parent !== '') {
        // walk up: the parent's own parent is not known here, so match the parent value in any branch
        $parentId = (int)(scalar("SELECT id FROM master_values WHERE field_key=? AND norm=? AND status<>'hidden' ORDER BY status='approved' DESC, uses DESC LIMIT 1", [$pf, pl_master_norm($parent)]) ?: -1);
    }
    $show = pl_setting('master_values_need_approval') ? "('approved')" : "('approved','new')";
    $w = "field_key=? AND status IN $show"; $a = [$field];
    if ($pf) { $w .= ' AND parent_id=?'; $a[] = $parentId; }
    if ($q !== '') { $w .= ' AND norm LIKE ?'; $a[] = '%' . pl_master_norm($q) . '%'; }
    $limit = max(1, min(200, $limit));
    return array_column(rows("SELECT value FROM master_values WHERE $w ORDER BY " . ($q !== '' ? 'norm LIKE ' . db()->quote(pl_master_norm($q) . '%') . ' DESC, ' : '') . "status='approved' DESC, uses DESC, value LIMIT $limit", $a), 'value');
}

/* first use: states + districts from the India list, then the values already saved in the database */
function pl_master_seed_if_empty(): void {
    static $done = false;
    if ($done) return; $done = true;
    if (scalar('SELECT COUNT(*) FROM master_values')) return;
    pl_master_import();
}
function pl_master_import(): array {
    $n = 0;
    $js = @file_get_contents(dirname(__DIR__, 2) . '/module-4/Frontend/js/india-locations.js') ?: '';
    if (preg_match('/states:\s*\[(.*?)\]/s', $js, $m)) foreach (json_decode('[' . $m[1] . ']', true) ?: [] as $s) { pl_master_remember('state', $s, 0, null, true); $n++; }
    if (preg_match('/districts:\s*\{(.*?)\n\s*\},?\n/s', $js, $m) && preg_match_all('/"([^"]+)":\s*\[([^\]]*)\]/', $m[1], $mm, PREG_SET_ORDER))
        foreach ($mm as [$_, $state, $list]) { $sid = pl_master_id('state', $state); foreach (json_decode('[' . $list . ']', true) ?: [] as $d) { pl_master_remember('district', $d, $sid, null, true); $n++; } }
    if (preg_match('/cities:\s*\{(.*?)\n\s*\},?\n/s', $js, $m) && preg_match_all('/"([^"]+)":\s*\[([^\]]*)\]/', $m[1], $mm, PREG_SET_ORDER))
        foreach ($mm as [$_, $dist, $list]) foreach (json_decode('[' . $list . ']', true) ?: [] as $c) { pl_master_remember('city', $c, 0, null, true); $n++; }
    // values members have already typed
    $learn = function (string $sql, string $field, bool $byComm = false) use (&$n) {
        try { foreach (rows($sql) as $r) if (trim((string)$r['v']) !== '') { pl_master_remember($field, (string)$r['v'], $byComm ? (int)$r['c'] : 0, null, true); $n++; } } catch (Throwable $e) {}
    };
    $j = fn($k) => "TRIM(JSON_UNQUOTE(JSON_EXTRACT(details, '$.$k')))";
    $learn('SELECT DISTINCT TRIM(city) v FROM users', 'city');
    $learn('SELECT DISTINCT TRIM(city) v FROM matrimony_profiles', 'city');
    $learn('SELECT DISTINCT TRIM(city) v FROM members', 'city');
    $learn('SELECT DISTINCT TRIM(profession) v FROM matrimony_profiles', 'occupation');
    $learn('SELECT DISTINCT TRIM(occupation) v FROM members', 'occupation');
    $learn('SELECT DISTINCT TRIM(education) v FROM members', 'qualification');
    foreach (['designation' => 'designation', 'company' => 'company', 'education_detail' => 'qualification', 'gothram' => 'gothram', 'family_location' => 'native_place'] as $k => $f)
        $learn("SELECT DISTINCT {$j($k)} v FROM matrimony_profiles WHERE JSON_VALID(details)", $f);
    foreach (['designation' => 'designation', 'company' => 'company', 'gotram' => 'gothram', 'native_place' => 'native_place'] as $k => $f)
        $learn("SELECT DISTINCT {$j($k)} v FROM members WHERE JSON_VALID(details)", $f);
    $learn("SELECT DISTINCT community_id c, {$j('sub_community')} v FROM matrimony_profiles WHERE JSON_VALID(details) AND community_id IS NOT NULL", 'sub_community', true);
    $learn("SELECT DISTINCT community_id c, {$j('sub_community')} v FROM members WHERE JSON_VALID(details) AND community_id IS NOT NULL", 'sub_community', true);
    return ['imported' => $n, 'total' => (int)scalar('SELECT COUNT(*) FROM master_values')];
}

/* Starting values for Country and Industry (admins can add, rename, hide and merge them in Master Data) */
const PL_MASTER_START = [
    'report_reason' => PL_REPORT_REASONS, 'complaint_type' => PL_COMPLAINT_TYPES,
    'country' => ['India', 'United States', 'United Kingdom', 'Canada', 'Australia', 'United Arab Emirates', 'Saudi Arabia', 'Qatar', 'Kuwait', 'Oman', 'Bahrain', 'Singapore', 'Malaysia', 'Germany', 'New Zealand', 'Ireland', 'Netherlands', 'France', 'Japan', 'South Africa'],
    'industry' => ['Information Technology', 'Software & IT Services', 'Banking & Finance', 'Insurance', 'Healthcare & Hospitals', 'Pharmaceuticals', 'Education & Training', 'Government & Public Sector', 'Defence & Police', 'Agriculture & Farming', 'Manufacturing', 'Construction & Real Estate', 'Engineering', 'Automobile', 'Retail & Trading', 'Textiles & Garments', 'Transport & Logistics', 'Hospitality & Tourism', 'Media & Entertainment', 'Telecom', 'Legal Services', 'Consulting', 'Food & Beverages', 'Energy & Power', 'Non-profit & Social Work', 'Self Business', 'Other Services'],
];
function pl_master_start_values(): void {
    foreach (PL_MASTER_START as $field => $list) foreach ($list as $v) pl_master_remember($field, $v, 0, null, true);
    // countries already typed by members
    foreach (['users', 'members', 'matrimony_profiles'] as $t) { try { foreach (rows("SELECT DISTINCT TRIM(country) v FROM `$t` WHERE country IS NOT NULL AND TRIM(country)<>''") as $r) pl_master_remember('country', $r['v'], 0, null, true); } catch (Throwable $e) {} }
}
