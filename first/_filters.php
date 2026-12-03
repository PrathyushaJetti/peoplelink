<?php
/* Issue 16: one advanced filter panel for every search page (Community Members, Directory, Marketplace, Jobs ...).
   A page lists its filter groups by key; the labels, input types and fixed choices come from plf_def() below,
   the suggestions come from the central master data (first/js/pl-master.js, values the admin manages in Master Data),
   and the SQL comes from matrimoney/includes/filters.php. Apply Filters / Clear Filters / Reset, the number of
   matching results, chips for the active filters and a slide-in drawer on phones are part of the panel. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

function plf_e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/* Every known filter: key => [label, type, choices / master field, placeholder]
   types: text (suggestions from master data), select (one choice), checks (several choices), range (_min/_max),
          date (_from/_to), flag (a single tick box) */
function plf_def(string $k): array {
    static $D = null;
    $D ??= [
        // location (State -> District -> Mandal -> Village)
        'country' => ['Country', 'text', 'country', 'Any country'],
        'state' => ['State', 'text', 'state', 'Any state'],
        'district' => ['District', 'text', 'district', 'Any district'],
        'mandal' => ['Mandal', 'text', 'mandal', 'Any mandal'],
        'village' => ['Village', 'text', 'village', 'Any village'],
        'city' => ['City / Town', 'text', 'city', 'Any city'],
        'area' => ['Area / Locality', 'text', 'off', 'Any area'],
        'pincode' => ['Pincode', 'text', 'off', 'e.g. 500001'],
        'native_place' => ['Native place', 'text', 'native_place', 'Any native place'],
        'work_location' => ['Work location', 'text', 'city', 'Any city'],
        // personal
        'first_name' => ['First name', 'text', 'off', 'Starts with…'],
        'surname' => ['Surname / Family name', 'text', 'off', 'Any surname'],
        'gender' => ['Gender', 'checks', PL_GENDERS],
        'age' => ['Age (years)', 'range', [18, 100]],
        'marital_status' => ['Marital status', 'checks', PL_MARITAL],
        'sub_community' => ['Sub-community / Sub-caste', 'text', 'sub_community', 'Any sub-caste'],
        'gothram' => ['Gothram', 'text', 'gothram', 'Any gothram'],
        'blood_group' => ['Blood group', 'checks', PL_BLOOD_GROUPS],
        'with_photo' => ['Only with a photo', 'flag'],
        // education
        'qualification' => ['Qualification / Degree / Course', 'text', 'qualification', 'e.g. B.Tech, MBBS, MBA'],
        'specialization' => ['Specialization', 'text', 'specialization', 'e.g. Computer Science'],
        // professional
        'occupation' => ['Occupation', 'text', 'occupation', 'Any occupation'],
        'designation' => ['Designation', 'text', 'designation', 'e.g. Manager'],
        'company' => ['Company', 'text', 'company', 'Any company'],
        'industry' => ['Industry', 'text', 'industry', 'Any industry'],
        'employment_type' => ['Government / Private / Self-employed', 'checks', PL_EMPLOYMENT_TYPES],
        'experience' => ['Experience (years)', 'range', [0, 60]],
        // additional
        'registered' => ['Registered / posted between', 'date'],
        'near_me' => ['Only listings shown on the map (Near Me)', 'flag'],
        'negotiable' => ['Only negotiable prices', 'flag'],
        'price' => ['Price (₹)', 'range', [0, null]],
    ];
    return $D[$k] ?? [ucfirst(str_replace('_', ' ', $k)), 'text', 'off', ''];
}

/* the request values (GET) of one field, as a list */
function plf_vals(array $f, string $k): array { return function_exists('pl_flt_vals') ? pl_flt_vals($f[$k] ?? null) : array_filter((array)($f[$k] ?? [])); }

/* is this field filled in? */
function plf_is_on(array $d, string $k, array $f): bool {
    switch ($d[1]) {
        case 'range': return (is_numeric($f[$k . '_min'] ?? null) && $f[$k . '_min'] > 0) || (is_numeric($f[$k . '_max'] ?? null) && $f[$k . '_max'] > 0);
        case 'date': return trim((string)($f[$k . '_from'] ?? '')) !== '' || trim((string)($f[$k . '_to'] ?? '')) !== '';
        case 'flag': return !empty($f[$k]) && $f[$k] !== '0';
        default: return (bool)plf_vals($f, $k);
    }
}

/* number of filled-in filters in the groups (for "Filters (3)") */
function plf_count(array $groups, array $f): int {
    $n = 0;
    foreach ($groups as $g) foreach ($g['fields'] as $k => $d) $n += (int)plf_is_on(is_array($d) ? $d : plf_def($d), is_array($d) ? $k : $d, $f);
    return $n;
}

/* groups: [['title' => 'Location', 'icon' => 'fa-location-dot', 'fields' => ['state', 'district', 'category' => [label, 'select', [id => name]]]], ...] */
function plf_fields(array $g): array {
    $out = [];
    foreach ($g['fields'] as $k => $d) { if (is_array($d)) $out[$k] = $d; else $out[$d] = plf_def($d); }
    return $out;
}

/* the URL of this page with some request values changed (null = removed); page number always reset */
function plf_url(string $action, array $f, array $change): string {
    foreach ($change as $k => $v) { if ($v === null) unset($f[$k]); else $f[$k] = $v; }
    unset($f['page']);
    $f = array_filter($f, fn($v) => is_array($v) ? (bool)array_filter($v, fn($x) => trim((string)$x) !== '') : trim((string)$v) !== '');
    return $action . ($f ? '?' . http_build_query($f) : '');
}

function plf_assets(): string {
    if (!empty($GLOBALS['plfAssets'])) return '';
    $GLOBALS['plfAssets'] = true;
    $v = @filemtime(__DIR__ . '/css/pl-filters.css') . '-' . @filemtime(__DIR__ . '/js/pl-filters.js');
    return '<link rel="stylesheet" href="/peoplelink/first/css/pl-filters.css?v=' . $v . '">'
        . '<script src="/peoplelink/first/js/pl-filters.js?v=' . $v . '" defer></script>'
        . '<script src="/peoplelink/first/js/pl-master.js?v=3" defer></script>';
}

/* The panel.  $o: action (page URL), total (matching results), noun ('members'), keep (request keys kept as hidden
   fields, e.g. the keyword of the search box), title, id */
function plf_panel(array $groups, array $o): string {
    $f = $o['values'] ?? $_GET; $action = $o['action'];
    $keep = array_intersect_key($f, array_flip($o['keep'] ?? []));
    $n = plf_count($groups, $f); $total = (int)($o['total'] ?? 0); $noun = $o['noun'] ?? 'results';
    $id = $o['id'] ?? 'plfPanel';
    $h = plf_assets();
    $h .= '<div class="plf-backdrop" data-plf-close></div>';
    $h .= '<aside class="plf" id="' . plf_e($id) . '" aria-label="Filters">';
    $h .= '<form class="plf-form" method="get" action="' . plf_e($action) . '" data-plm-filter>';
    foreach ($keep as $k => $v) foreach ((array)$v as $x) $h .= '<input type="hidden" name="' . plf_e($k) . (is_array($v) ? '[]' : '') . '" value="' . plf_e($x) . '">';
    // the community of the page: Sub-community suggestions follow it (not sent with the form)
    if (!empty($o['community_id'])) $h .= '<input type="hidden" name="community_id" value="' . (int)$o['community_id'] . '" disabled data-plf-keep-off>';
    $h .= '<div class="plf-head"><span class="plf-head-icon"><i class="fa-solid fa-sliders"></i></span><div><h3>' . plf_e($o['title'] ?? 'Advanced Filters') . '</h3>'
        . '<p><b>' . number_format($total) . '</b> matching ' . plf_e($total === 1 ? preg_replace('/s$/', '', $noun) : $noun) . ($n ? ' · ' . $n . ' filter' . ($n > 1 ? 's' : '') . ' on' : '') . '</p></div>'
        . '<button type="button" class="plf-x" data-plf-close aria-label="Close filters"><i class="fa-solid fa-xmark"></i></button></div>';
    $h .= '<div class="plf-body">';
    foreach ($groups as $gi => $g) {
        $fields = plf_fields($g); $on = 0;
        foreach ($fields as $k => $d) $on += (int)plf_is_on($d, $k, $f);
        $h .= '<details class="plf-group"' . ($on || $gi === 0 || !empty($g['open']) ? ' open' : '') . '><summary><i class="fa-solid ' . plf_e($g['icon'] ?? 'fa-filter') . '"></i> '
            . plf_e($g['title']) . ($on ? ' <span class="plf-badge">' . $on . '</span>' : '') . '<i class="fa-solid fa-chevron-down plf-chev"></i></summary><div class="plf-fields">';
        foreach ($fields as $k => $d) $h .= plf_field($k, $d, $f);
        $h .= '</div></details>';
    }
    $h .= '</div>';
    $clear = plf_url($action, $keep, []);
    $h .= '<div class="plf-actions"><button type="submit" class="plf-apply"><i class="fa-solid fa-filter"></i> Apply Filters</button>'
        . '<div class="plf-actions-row"><a class="plf-clear" href="' . plf_e($clear) . '" title="Remove every filter, keep the search words"><i class="fa-solid fa-eraser"></i> Clear Filters</a>'
        . '<a class="plf-reset" href="' . plf_e($action) . '" title="Start again: no search words, no filters"><i class="fa-solid fa-rotate-left"></i> Reset</a></div></div>';
    $h .= '</form></aside>';
    return $h;
}

function plf_field(string $k, array $d, array $f): string {
    [$label, $type] = $d; $opt = $d[2] ?? null; $ph = $d[3] ?? '';
    $id = 'plf_' . $k;
    switch ($type) {
        case 'select':
            $cur = (string)($f[$k] ?? '');
            $s = '<option value="">Any</option>';
            foreach ((array)$opt as $val => $txt) { $val = is_int($val) && array_is_list((array)$opt) ? $txt : $val; $s .= '<option value="' . plf_e($val) . '"' . ((string)$val === $cur ? ' selected' : '') . '>' . plf_e($txt) . '</option>'; }
            return '<label class="plf-field" for="' . $id . '"><span>' . plf_e($label) . '</span><select id="' . $id . '" name="' . plf_e($k) . '">' . $s . '</select></label>';
        case 'checks':
            $cur = array_map('strtolower', plf_vals($f, $k));
            $s = '';
            foreach ((array)$opt as $val => $txt) { $val = is_int($val) && array_is_list((array)$opt) ? $txt : $val; $s .= '<label class="plf-chip-opt"><input type="checkbox" name="' . plf_e($k) . '[]" value="' . plf_e($val) . '"' . (in_array(strtolower((string)$val), $cur, true) ? ' checked' : '') . '><span>' . plf_e($txt) . '</span></label>'; }
            return '<div class="plf-field plf-field-wide" role="group" aria-label="' . plf_e($label) . '"><span>' . plf_e($label) . ' <small>(choose one or more)</small></span><div class="plf-opts">' . $s . '</div></div>';
        case 'range':
            [$lo, $hi] = (array)$opt + [0, null];
            $a = ' type="number" inputmode="numeric" min="' . (int)$lo . '"' . ($hi ? ' max="' . (int)$hi . '"' : '');
            return '<div class="plf-field plf-field-wide"><span>' . plf_e($label) . '</span><div class="plf-pair">'
                . '<input' . $a . ' name="' . $k . '_min" placeholder="From" aria-label="' . plf_e($label) . ' from" value="' . plf_e($f[$k . '_min'] ?? '') . '"><em>to</em>'
                . '<input' . $a . ' name="' . $k . '_max" placeholder="To" aria-label="' . plf_e($label) . ' to" value="' . plf_e($f[$k . '_max'] ?? '') . '"></div></div>';
        case 'date':
            return '<div class="plf-field plf-field-wide"><span>' . plf_e($label) . '</span><div class="plf-pair">'
                . '<input type="date" name="' . $k . '_from" aria-label="' . plf_e($label) . ' from" value="' . plf_e($f[$k . '_from'] ?? '') . '"><em>to</em>'
                . '<input type="date" name="' . $k . '_to" aria-label="' . plf_e($label) . ' to" value="' . plf_e($f[$k . '_to'] ?? '') . '"></div></div>';
        case 'flag':
            return '<label class="plf-flag plf-field-wide"><input type="checkbox" name="' . plf_e($k) . '" value="1"' . (!empty($f[$k]) && $f[$k] !== '0' ? ' checked' : '') . '><span>' . plf_e($label) . '</span></label>';
        default: // text with suggestions from the central list
            $v = implode(' | ', plf_vals($f, $k));
            return '<label class="plf-field" for="' . $id . '"><span>' . plf_e($label) . '</span><input type="text" id="' . $id . '" name="' . plf_e($k) . '" value="' . plf_e($v) . '"'
                . ' data-master="' . plf_e($opt ?: 'off') . '" placeholder="' . plf_e($ph) . '" autocomplete="off"></label>';
    }
}

/* "Filters (3)" button for phones and tablets (the panel slides in) */
function plf_toggle(array $groups, ?array $f = null, string $for = 'plfPanel'): string {
    $n = plf_count($groups, $f ?? $_GET);
    return '<button type="button" class="plf-toggle" data-plf-open="' . plf_e($for) . '"><i class="fa-solid fa-sliders"></i> Filters' . ($n ? ' <span class="plf-badge">' . $n . '</span>' : '') . '</button>';
}

/* the active filters as chips; each chip removes its filter, "Clear all" removes them all */
function plf_chips(array $groups, string $action, ?array $f = null, array $keep = []): string {
    $f ??= $_GET; $chips = [];
    foreach ($groups as $g) foreach (plf_fields($g) as $k => $d) {
        if (!plf_is_on($d, $k, $f)) continue;
        $lab = preg_replace('/\s*\(.*\)$/', '', $d[0]);
        switch ($d[1]) {
            case 'range':
                $a = $f[$k . '_min'] ?? ''; $b = $f[$k . '_max'] ?? '';
                $chips[] = [$lab . ': ' . ($a !== '' && $b !== '' ? "$a – $b" : ($a !== '' ? "$a+" : "up to $b")), plf_url($action, $f, [$k . '_min' => null, $k . '_max' => null])]; break;
            case 'date':
                $a = $f[$k . '_from'] ?? ''; $b = $f[$k . '_to'] ?? '';
                $fmt = fn($x) => $x !== '' && strtotime($x) ? date('d M Y', strtotime($x)) : '';
                $chips[] = [$lab . ': ' . ($a !== '' && $b !== '' ? $fmt($a) . ' – ' . $fmt($b) : ($a !== '' ? 'from ' . $fmt($a) : 'until ' . $fmt($b))), plf_url($action, $f, [$k . '_from' => null, $k . '_to' => null])]; break;
            case 'flag': $chips[] = [$lab, plf_url($action, $f, [$k => null])]; break;
            case 'checks':
                $vals = plf_vals($f, $k);
                foreach ($vals as $v) {
                    $txt = is_array($d[2]) && !array_is_list($d[2]) ? ($d[2][$v] ?? $v) : $v;
                    $chips[] = [$lab . ': ' . $txt, plf_url($action, $f, [$k => array_values(array_filter($vals, fn($x) => $x !== $v)) ?: null])];
                }
                break;
            case 'select':
                $v = (string)($f[$k] ?? '');
                $chips[] = [$lab . ': ' . (is_array($d[2]) && !array_is_list($d[2]) ? ($d[2][$v] ?? $v) : $v), plf_url($action, $f, [$k => null])]; break;
            default: $chips[] = [$lab . ': ' . implode(' / ', plf_vals($f, $k)), plf_url($action, $f, [$k => null])];
        }
    }
    if (!$chips) return '';
    $h = '<div class="plf-chips" aria-label="Active filters">';
    foreach ($chips as [$t, $u]) $h .= '<a class="plf-chip" href="' . plf_e($u) . '" title="Remove this filter">' . plf_e($t) . ' <i class="fa-solid fa-xmark"></i></a>';
    $h .= '<a class="plf-chip-clear" href="' . plf_e(plf_url($action, array_intersect_key($f, array_flip($keep)), [])) . '">Clear all</a></div>';
    return $h;
}

/* simple page numbers (keeps every filter) */
function plf_pager(string $action, int $page, int $pages, ?array $f = null): string {
    if ($pages < 2) return '';
    $f ??= $_GET; $h = '<nav class="plf-pager" aria-label="Pages">';
    $link = fn($p, $t, $cur = false) => '<a href="' . plf_e(plf_url($action, $f, []) . (str_contains(plf_url($action, $f, []), '?') ? '&' : '?') . 'page=' . $p) . '"' . ($cur ? ' aria-current="page" class="is-on"' : '') . '>' . $t . '</a>';
    if ($page > 1) $h .= $link($page - 1, '<i class="fa-solid fa-chevron-left"></i> Previous');
    for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++) $h .= $link($p, (string)$p, $p === $page);
    if ($page < $pages) $h .= $link($page + 1, 'Next <i class="fa-solid fa-chevron-right"></i>');
    return $h . '</nav>';
}
