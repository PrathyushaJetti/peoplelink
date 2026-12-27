<?php
/* Places behind the location filters.
   Many forms have one Location box ("Kukatpally, Hyderabad"), so a filter on State or District would miss them.
   Each row therefore keeps the state, district, mandal, village and town its location means (place_tags), looked up in
   the central lists. A row is looked up again only when its location, or the lists, changed. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

const PL_PLACE_LEVELS = ['country' => 'y', 'state' => 's', 'district' => 'd', 'mandal' => 'm', 'village' => 'v', 'city' => 'c'];

/* where each table keeps its location: level => column, 'text' => boxes the member types freely */
function pl_place_def(string $table): ?array {
    $j = fn(string $k) => pl_flt_json('t', $k);
    return [
        'members' => ['country' => 't.country', 'state' => 't.state', 'district' => $j('district'), 'mandal' => $j('mandal'), 'village' => $j('village'), 'city' => 't.city', 'text' => ['t.area']],
        'matrimony_profiles' => ['country' => 't.country', 'state' => 't.state', 'district' => 't.district', 'mandal' => $j('mandal'), 'village' => $j('village'), 'city' => 't.city'],
        'directory_profiles' => ['state' => 't.state', 'district' => $j('district'), 'mandal' => $j('mandal'), 'village' => $j('village'), 'city' => 't.city', 'text' => ['t.area', 't.address']],
        'jobs' => ['country' => 't.country', 'state' => 't.state', 'district' => $j('district'), 'city' => 't.city', 'text' => ['t.location']],
        'mp_listings' => ['state' => 't.state', 'city' => 't.city', 'text' => ['t.location']],
        'events' => ['state' => 't.state', 'city' => 't.city', 'text' => ['t.venue', 't.address']],
        'advertisements' => ['city' => 't.advertiser_city', 'text' => ['t.address']],
        'support_requests' => ['city' => 't.city', 'text' => ['t.location']],
        'leaders' => ['country' => 't.country', 'city' => 't.city', 'text' => ['t.region']],
    ][$table] ?? null;
}
foreach (['members', 'matrimony_profiles', 'directory_profiles', 'jobs', 'mp_listings', 'events', 'advertisements', 'support_requests', 'leaders'] as $__t) {
    pl_need_column($__t, 'place_tags', 'TEXT NULL');
    pl_need_column($__t, 'place_sig', 'CHAR(32) NULL');
}

/* look up the rows whose location is new or changed (called before a location filter is used) */
function pl_place_refresh(string $table): void {
    static $done = [];
    if (isset($done[$table]) || !($D = pl_place_def($table))) return;
    $done[$table] = true;
    $cols = $D['text'] ?? []; unset($D['text']);
    $cols = $D + $cols; // levels by name, text boxes by number
    $sig = "MD5(CONCAT_WS('~', '" . (int)pl_setting('place_rev') . "', " . implode(', ', array_map(fn($c) => "COALESCE($c, '')", $cols)) . '))';
    $sel = implode(', ', array_map(fn($k, $c) => "$c AS p_$k", array_keys($cols), $cols));
    $keep = $table === 'matrimony_profiles' ? '' : ', updated_at=updated_at';
    $up = db()->prepare("UPDATE $table SET place_tags=?, place_sig=?$keep WHERE id=?");
    $until = microtime(true) + 6;
    foreach (rows("SELECT t.id, $sel, $sig AS p_sig FROM $table t WHERE t.place_sig IS NULL OR t.place_sig<>$sig ORDER BY t.id DESC LIMIT 5000") as $r) {
        $known = $texts = [];
        foreach (array_keys($cols) as $k) { if (is_int($k)) $texts[] = (string)$r["p_$k"]; else $known[$k] = trim((string)$r["p_$k"]); }
        $up->execute([pl_place_tags($known, $texts), $r['p_sig'], $r['id']]);
        if (microtime(true) > $until) break; // the rest next time
    }
}

/* the parts of a typed address as comparison keys: "Kodad (M), Suryapet Dist - 508206" -> kodad, suryapet */
function pl_place_words(string $text): array {
    $out = [];
    foreach (preg_split('/[,;\/|()\r\n]+|\s[-–]\s/u', $text) ?: [] as $w) {
        $w = preg_replace('/\b\d{3}\s?\d{3}\b/', ' ', $w);
        foreach ([$w, preg_replace('/\b(dist|district|mandal|mdl|village|vill|town|city|state)\b\.?/i', ' ', $w)] as $x) {
            $x = pl_master_norm($x);
            if (mb_strlen($x) >= 3 && mb_strlen($x) <= 60) $out[$x] = $x;
        }
    }
    return array_slice(array_values($out), 0, 30);
}

/* "|s:telangana|d:hyderabad|c:hyderabad|" for one row. $k: the levels that have their own field, $texts: free text */
function pl_place_tags(array $k, array $texts): string {
    static $dist = null, $states = null;
    if ($dist === null) {
        $states = array_column(rows("SELECT id, norm FROM master_values WHERE field_key='state'"), 'norm', 'id');
        $dist = array_column(rows("SELECT id, norm, parent_id FROM master_values WHERE field_key='district'"), null, 'id');
    }
    $cityWords = pl_place_words((string)($k['city'] ?? ''));
    $k = array_map('pl_master_norm', $k) + ['country' => '', 'state' => '', 'district' => '', 'mandal' => '', 'village' => '', 'city' => ''];
    $textWords = $texts ? pl_place_words(implode(', ', $texts)) : [];
    $words = array_values(array_unique(array_filter(array_merge($cityWords, $textWords, [$k['state'], $k['district'], $k['mandal'], $k['village']]), 'strlen')));
    $hit = ['state' => [], 'district' => [], 'mandal' => [], 'village' => [], 'city' => []];
    if ($words) foreach (rows("SELECT id, field_key, norm, parent_id, link_id FROM master_values WHERE field_key IN ('state','district','mandal','village','city') AND status<>'hidden' AND norm IN (" . implode(',', array_fill(0, count($words), '?')) . ')', $words) as $r)
        $hit[$r['field_key']][] = $r;

    $S = $D = $tag = [];
    foreach ($hit['state'] as $r) if ($k['state'] === '' || $r['norm'] === $k['state']) $S[(int)$r['id']] = true;
    $stateOf = fn($d) => (int)($dist[$d]['parent_id'] ?? 0);
    // a place counts only when it lies in a state we already know (a "Gandhi Nagar" in Khammam is not in Gujarat)
    $fits = function (int $d) use (&$S, &$D, $stateOf) { $in = $S; foreach ($D as $x => $_) $in[$stateOf($x)] = true; return !$in || isset($in[$stateOf($d)]); };
    $add = function (array $ids) use (&$D, $fits) { foreach (array_filter($ids, $fits) as $d) $D[$d] = true; };
    $byWord = fn(string $f, string $col, array $w) => array_values(array_filter(array_map(fn($r) => in_array($r['norm'], $w, true) ? (int)$r[$col] : 0, $hit[$f])));
    if ($k['district'] !== '') $add($byWord('district', 'id', [$k['district']]));
    else foreach ([$cityWords, $textWords] as $w) { $add($byWord('district', 'id', $w)); $add($byWord('city', 'link_id', $w)); }

    // mandals: inside the known districts, else the only one of that name in the state
    $M = [];
    foreach (array_unique(array_column($hit['mandal'], 'norm')) as $w) {
        if ($k['mandal'] !== '' && $w !== $k['mandal']) continue;
        $all = array_values(array_filter($hit['mandal'], fn($r) => $r['norm'] === $w && $fits((int)$r['parent_id'])));
        $in = array_values(array_filter($all, fn($r) => isset($D[(int)$r['parent_id']])));
        foreach ($in ?: $all as $r) $M[(int)$r['id']] = true;
        if ($all) $tag["m:$w"] = true;
        if (!$in && count($all) === 1 && $k['district'] === '') $D[(int)$all[0]['parent_id']] = true;
    }
    if ($hit['village']) {
        $up = array_column(rows('SELECT id, norm, parent_id FROM master_values WHERE id IN (' . implode(',', array_unique(array_map('intval', array_column($hit['village'], 'parent_id')))) . ')'), null, 'id');
        foreach (array_unique(array_column($hit['village'], 'norm')) as $w) {
            if ($k['village'] !== '' && $w !== $k['village']) continue;
            $of = fn($r) => (int)($up[$r['parent_id']]['parent_id'] ?? 0); // the village's district
            $all = array_values(array_filter($hit['village'], fn($r) => $r['norm'] === $w && $fits($of($r))));
            $in = array_values(array_filter($all, fn($r) => $M ? isset($M[(int)$r['parent_id']]) : isset($D[$of($r)])));
            if ($in || count($all) === 1) $tag["v:$w"] = true;
            $one = count($in) === 1 ? $in[0] : (!$D && count($all) === 1 ? $all[0] : null);
            if ($one && !$M) { $tag['m:' . $up[$one['parent_id']]['norm']] = true; if ($k['district'] === '') $D[$of($one)] = true; }
        }
    }
    foreach ($hit['city'] as $r) if ($r['norm'] === $k['city'] || !$r['link_id'] || isset($D[(int)$r['link_id']])) $tag['c:' . $r['norm']] = true;
    foreach (array_keys($D) as $d) { $tag['d:' . $dist[$d]['norm']] = true; $S[$stateOf($d)] = true; }
    foreach (array_keys($S) as $s) if (isset($states[$s])) $tag['s:' . $states[$s]] = true;
    if ($S && $k['country'] === '') $tag['y:india'] = true;
    foreach (PL_PLACE_LEVELS as $lv => $c) if ($k[$lv] !== '') $tag["$c:{$k[$lv]}"] = true; // what the member chose always counts
    return $tag ? '|' . implode('|', array_keys($tag)) . '|' : '';
}

/* the lists changed: every row is looked up again on the next location filter */
function pl_place_changed(): void { pl_setting_set('place_rev', (int)scalar("SELECT v FROM settings WHERE k='place_rev'") + 1); }

/* SQL for one location filter. A name from the lists must match exactly ("Krishna" is not "Krishnagiri");
   half a name still finds what starts with it */
function pl_place_sql(string $table, string $t, string $level, array $exprs, array $vals, array &$a): string {
    pl_place_refresh($table);
    $c = PL_PLACE_LEVELS[$level]; $or = [];
    foreach ($vals as $v) {
        $n = pl_master_norm($v);
        if ($n !== '' && rows('SELECT id FROM master_values WHERE field_key=? AND norm=? LIMIT 1', [$level, $n])) { $or[] = "$t.place_tags LIKE ?"; $a[] = "%|$c:$n|%"; continue; }
        foreach ($exprs as $e) { $or[] = "$e LIKE ?"; $a[] = '%' . addcslashes($v, '%_\\') . '%'; }
        if ($n !== '') { $or[] = "$t.place_tags LIKE ?"; $a[] = "%|$c:$n%"; }
    }
    return '(' . implode(' OR ', $or) . ')';
}
