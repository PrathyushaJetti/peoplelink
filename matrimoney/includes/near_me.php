<?php
// Near Me: what a member can look for around them, other places nearby (OpenStreetMap) and the duplicate check for listings.
// Near Me = what is close to you now. Directory = every professional and business of the community, in any place.
// A listing is added once and shows in both.

pl_need_column('categories', 'near_kind', 'VARCHAR(20) NULL'); // directory category > Shops, Hospitals, Food (empty = Services)
pl_need_table('near_places', "CREATE TABLE IF NOT EXISTS near_places (
    cell VARCHAR(30) NOT NULL, kind VARCHAR(20) NOT NULL, radius_km INT NOT NULL,
    items MEDIUMTEXT NOT NULL, fetched_at DATETIME NOT NULL,
    PRIMARY KEY (cell, kind)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$GLOBALS['PL_SETTINGS']['near_me_places'] = ['Near Me: also show other places nearby (from OpenStreetMap)', 1, 'bool', 'near-me'];

// key => [name, icon, what it covers]
const PL_NEAR_KINDS = [
    'shops' => ['Shops', 'fa-bag-shopping', 'Grocery, clothing, electronics, medical shops'],
    'hospitals' => ['Hospitals & clinics', 'fa-hospital', 'Hospitals, doctors, pharmacies, labs'],
    'food' => ['Restaurants & food', 'fa-utensils', 'Restaurants, cafés, bakeries, sweets'],
    'professionals' => ['Professionals', 'fa-user-tie', 'Doctors, lawyers, accountants, engineers'],
    'services' => ['Services', 'fa-screwdriver-wrench', 'Banks, ATMs, petrol, repairs, salons'],
];

const PL_NEAR_SERVICE_SHOPS = 'hairdresser|beauty|massage|laundry|dry_cleaning|tailor|car_repair|motorcycle_repair|bicycle_repair|travel_agency|copyshop|funeral_directors|car_parts|tyres';
const PL_NEAR_FOOD_SHOPS = 'bakery|confectionery|pastry|sweets';

/* Overpass filters of one kind */
function pl_near_osm(string $kind): array {
    $svc = PL_NEAR_SERVICE_SHOPS; $food = PL_NEAR_FOOD_SHOPS;
    $all = [
        'shops' => ['["shop"]["shop"!~"^(' . "$svc|$food" . '|vacant|yes)$"]', '["amenity"="marketplace"]'],
        'hospitals' => ['["amenity"~"^(hospital|clinic|doctors|dentist|pharmacy)$"]', '["healthcare"~"^(laboratory|physiotherapist|diagnostic|blood_donation|centre)$"]'],
        'food' => ['["amenity"~"^(restaurant|fast_food|cafe|food_court|ice_cream)$"]', '["shop"~"^(' . $food . ')$"]'],
        'professionals' => ['["office"~"^(lawyer|accountant|tax_advisor|financial_advisor|architect|engineer|consulting|notary|estate_agent|insurance|surveyor|it)$"]', '["amenity"~"^(doctors|dentist)$"]'],
        'services' => ['["amenity"~"^(bank|atm|fuel|post_office|police|fire_station|bus_station|veterinary|driving_school|car_wash|car_rental|library|community_centre)$"]', '["shop"~"^(' . $svc . ')$"]', '["tourism"~"^(hotel|guest_house)$"]', '["craft"]'],
    ];
    return $kind === '' ? array_merge($all['hospitals'], $all['food'], $all['shops'], $all['services']) : ($all[$kind] ?? []);
}

/* "fast_food" > "Fast food" */
function pl_near_type(array $t): string {
    $names = ['doctors' => 'Doctor', 'fuel' => 'Petrol pump', 'atm' => 'ATM', 'convenience' => 'Grocery shop', 'clothes' => 'Clothing shop', 'greengrocer' => 'Vegetable shop', 'mobile_phone' => 'Mobile shop',
        'hairdresser' => 'Salon', 'estate_agent' => 'Real estate', 'it' => 'IT company', 'centre' => 'Health centre', 'jewelry' => 'Jewellery', 'copyshop' => 'Xerox shop', 'fast_food' => 'Fast food', 'accountant' => 'Accountant',
        'department_store' => 'Department store', 'doityourself' => 'Hardware shop', 'chemist' => 'Medical shop', 'general' => 'General store'];
    foreach (['amenity', 'healthcare', 'shop', 'office', 'tourism', 'craft'] as $k) if (!empty($t[$k]) && $t[$k] !== 'yes') {
        $v = explode(';', $t[$k])[0];
        if (isset($names[$v])) return $names[$v];
        $v = ucfirst(str_replace('_', ' ', $v));
        return $k === 'shop' && !preg_match('/shop|store|market|mall/i', $v) ? $v . ' shop' : $v;
    }
    return 'Place';
}

function pl_near_km(float $la, float $lo, float $la2, float $lo2): float {
    $a = sin(deg2rad($la2 - $la) / 2) ** 2 + cos(deg2rad($la)) * cos(deg2rad($la2)) * sin(deg2rad($lo2 - $lo) / 2) ** 2;
    return 12742 * asin(min(1, sqrt($a)));
}

/* a name without case, spaces and signs, to compare two listings */
function pl_near_key(?string $name): string { return preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower((string)$name)); }

/* One question to OpenStreetMap; null = no answer. Only a rounded position is sent, nothing about the member. */
function pl_near_fetch(string $kind, float $la, float $lo, int $radiusKm): ?array {
    $q = '[out:json][timeout:8];(';
    foreach (pl_near_osm($kind) as $f) $q .= "nwr(around:" . ($radiusKm * 1000) . ",$la,$lo)[\"name\"]$f;";
    $q .= ');out tags center 1500;';
    foreach (['https://overpass-api.de/api/interpreter', 'https://overpass.kumi.systems/api/interpreter', 'https://overpass.private.coffee/api/interpreter'] as $url) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query(['data' => $q]), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 9, CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_HTTPHEADER => ['User-Agent: PeopleLinkCommunities/1.0', 'Accept-Language: en']]);
        $res = json_decode((string)curl_exec($ch), true);
        if (!isset($res['elements']) || !empty($res['remark'])) continue; // busy or timed out: try the other server
        $out = [];
        foreach ($res['elements'] as $el) {
            $t = $el['tags'] ?? []; $pla = $el['lat'] ?? $el['center']['lat'] ?? null; $plo = $el['lon'] ?? $el['center']['lon'] ?? null;
            $name = trim((string)($t['name:en'] ?? $t['name'] ?? ''));
            if ($pla === null || $name === '') continue;
            $web = (string)($t['website'] ?? $t['contact:website'] ?? '');
            $out[] = ['name' => mb_substr($name, 0, 120), 'type' => pl_near_type($t), 'latitude' => round((float)$pla, 6), 'longitude' => round((float)$plo, 6),
                'address' => mb_substr(implode(', ', array_filter([$t['addr:street'] ?? '', $t['addr:suburb'] ?? '', $t['addr:city'] ?? ''])), 0, 160),
                'phone' => mb_substr(trim(explode(';', (string)($t['phone'] ?? $t['contact:phone'] ?? $t['contact:mobile'] ?? ''))[0]), 0, 25),
                'website' => preg_match('#^https?://#i', $web) ? mb_substr($web, 0, 200) : '', 'hours' => mb_substr((string)($t['opening_hours'] ?? ''), 0, 120)];
        }
        return $out;
    }
    return null;
}

/* Other places around a position, nearest first. Kept for 30 days per area of about 1 km, so OpenStreetMap is asked rarely.
   $busy = nothing is known about this area yet because the map service did not answer. */
function pl_near_places(float $lat, float $lng, string $kind, float $radius, string $q = '', int $cid = 0, ?bool &$busy = null): array {
    $la = round($lat, 2); $lo = round($lng, 2); $cell = "$la,$lo";
    $row = rows('SELECT radius_km, items, fetched_at FROM near_places WHERE cell=? AND kind=?', [$cell, $kind ?: 'all'])[0] ?? null;
    $items = $row ? (json_decode($row['items'], true) ?: []) : [];
    $have = $row ? (int)$row['radius_km'] : 0;
    if ($row && strtotime($row['fetched_at']) < time() - 30 * 86400) $have = 0;
    // start close by and look further only where there is little (villages)
    $max = (int)min(25, ceil($radius));
    if (!$have || ($have < $max && count($items) < 12)) {
        if ((int)pl_setting('near_places_pause') < time() && scalar('SELECT COUNT(*) FROM near_places WHERE fetched_at > NOW() - INTERVAL 1 HOUR') < 200) {
            if (session_status() === PHP_SESSION_ACTIVE) session_write_close(); // do not hold up the member's other pages
            foreach (array_unique([min(2, $max), min(8, $max), $max]) as $km) {
                if ($km <= $have) continue;
                $new = pl_near_fetch($kind, $la, $lo, $km);
                if ($new === null) { pl_setting_set('near_places_pause', time() + 60); break; } // no answer: leave it alone for a minute
                usort($new, fn($a, $b) => pl_near_km($la, $lo, $a['latitude'], $a['longitude']) <=> pl_near_km($la, $lo, $b['latitude'], $b['longitude']));
                $items = array_slice($new, 0, 300); $have = $km;
                db()->prepare('REPLACE INTO near_places (cell, kind, radius_km, items, fetched_at) VALUES (?,?,?,?,NOW())')->execute([$cell, $kind ?: 'all', $km, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
                if (count($items) >= 12) break;
            }
        }
    }
    $busy = !$have && !$items;
    // listings already on PeopleLink are shown above with their own details, so they are left out here
    $box = $radius / 100 + 0.02;
    $own = array_map(fn($r) => [array_filter([pl_near_key($r['business_name']), pl_near_key($r['name'])]), pl_phone10($r['phone']), (float)$r['latitude'], (float)$r['longitude']],
        rows("SELECT name, business_name, phone, latitude, longitude FROM directory_profiles WHERE community_id=? AND status='approved' AND is_active=1 AND latitude BETWEEN ? AND ? AND longitude BETWEEN ? AND ?", [$cid, $lat - $box, $lat + $box, $lng - $box, $lng + $box]));
    $out = []; $seen = [];
    foreach ($items as $p) {
        $p['distance_km'] = round(pl_near_km($lat, $lng, $p['latitude'], $p['longitude']), 2);
        if ($p['distance_km'] > $radius) continue;
        if ($q !== '' && mb_stripos($p['name'] . ' ' . $p['type'] . ' ' . $p['address'], $q) === false) continue;
        $key = pl_near_key($p['name']); $tel = pl_phone10($p['phone']);
        foreach ($own as [$names, $phone, $ola, $olo])
            if (($tel !== '' && $tel === $phone) || (in_array($key, $names, true) && pl_near_km($ola, $olo, $p['latitude'], $p['longitude']) < 0.5)) continue 2;
        foreach ($seen[$key] ?? [] as [$sla, $slo]) if (pl_near_km($sla, $slo, $p['latitude'], $p['longitude']) < 0.2) continue 2; // the same place drawn twice on the map
        $seen[$key][] = [$p['latitude'], $p['longitude']];
        $out[] = $p;
    }
    usort($out, fn($a, $b) => $a['distance_km'] <=> $b['distance_km']);
    return array_slice($out, 0, 60);
}

/* SQL for one kind of the Directory listings shown in Near Me */
function pl_near_kind_sql(string $kind): string {
    if (!isset(PL_NEAR_KINDS[$kind])) return '';
    if ($kind === 'professionals') return " AND t.profile_type='Professional'";
    $in = fn(string $w) => "(SELECT id FROM categories WHERE module='directory' AND $w)";
    if ($kind === 'services') return " AND t.profile_type='Business' AND t.category_id NOT IN " . $in("near_kind IN ('shops','hospitals','food')");
    return ' AND t.category_id IN ' . $in("near_kind='$kind'");
}

/* The listing is already in the Directory: the same business in the same area, or the same person with the same number.
   Returns what to tell the member, or null. */
function pl_dir_duplicate(array $c, int $cid, int $uid, int $except = 0): ?string {
    $biz = ($c['profile_type'] ?? '') === 'Business';
    $key = pl_near_key(($biz ? $c['business_name'] ?? '' : '') ?: ($c['name'] ?? ''));
    if ($key === '') return null;
    $tel = pl_phone10($c['phone'] ?? '');
    $place = fn($r) => pl_near_key($r['city'] ?? '') . '|' . pl_near_key($r['area'] ?? '');
    foreach (rows("SELECT id, user_id, profile_type, name, business_name, category_id, phone, city, area FROM directory_profiles WHERE community_id=? AND profile_type=? AND id<>? AND status IN ('pending','approved')", [$cid, $biz ? 'Business' : 'Professional', $except]) as $r) {
        if (pl_near_key(($biz ? $r['business_name'] : '') ?: $r['name']) !== $key) continue;
        $mine = $uid && (int)$r['user_id'] === $uid;
        $same = ($tel !== '' && pl_phone10($r['phone']) === $tel && ($place($r) === $place($c) || !$biz))
            || ($biz && $place($r) === $place($c))
            || ($mine && !$biz && (int)$r['category_id'] === (int)($c['category_id'] ?? 0));
        if (!$same) continue;
        $what = '"' . (($biz ? $r['business_name'] : '') ?: $r['name']) . '"' . ($r['city'] ? ' in ' . trim($r['area'] . ', ' . $r['city'], ', ') : '');
        return $mine ? "You have already listed $what. Open My Directory Listings to change it instead of adding it again."
            : "$what is already in the directory. If it is yours, please tell us from the Contact Us page and we will move it to your account.";
    }
    return null;
}

/* admin list: listings that look the same as another one */
const PL_DIR_DUPLICATE_SQL = "t.status IN ('pending','approved') AND EXISTS (SELECT 1 FROM directory_profiles d WHERE d.id<>t.id AND d.community_id=t.community_id AND d.profile_type=t.profile_type AND d.status IN ('pending','approved')
    AND LOWER(TRIM(COALESCE(NULLIF(d.business_name,''), d.name)))=LOWER(TRIM(COALESCE(NULLIF(t.business_name,''), t.name)))
    AND ((d.profile_type='Professional' AND COALESCE(d.phone,'')<>'' AND RIGHT(d.phone,10)=RIGHT(t.phone,10)) OR (LOWER(TRIM(COALESCE(d.city,'')))=LOWER(TRIM(COALESCE(t.city,''))) AND LOWER(TRIM(COALESCE(d.area,'')))=LOWER(TRIM(COALESCE(t.area,''))))))";
