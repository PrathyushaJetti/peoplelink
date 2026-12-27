<?php
/* One advanced filter panel for every search page (Community Members, Directory, Marketplace, Jobs ...).
   A page lists its filter groups by key; the labels, input types and fixed choices come from plf_def() below,
   the suggestions come from the central master data (first/js/pl-master.js, values the admin manages in Master Data),
   and the SQL comes from matrimoney/includes/filters.php. Apply Filters / Clear Filters / Reset, the number of
   matching results, chips for the active filters and a slide-in drawer on phones are part of the panel.
   Boxes with a central list take several values. Pages that load their results by script use the option 'js'. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

function plf_e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/* Every known filter: key => [label, type, choices / master field, placeholder]
   types: text (suggestions from master data, several values), select (one choice), checks (several choices), range (_min/_max),
          pair (two dropdowns: [label, 'pair', choices, [from key, to key]]), date (_from/_to), flag (a single tick box)
   a select with 'reload' as fifth value fetches the panel again when it changes (a category with its own filters) */
function plf_def(string $k): array {
    static $D = null;
    $cases = fn(string $module, string $key) => array_keys(pl_flt_for($module)[$key][1]);
    $opts = fn(string $module, string $key) => array_values(pl_opts(pl_entity($module)['fields'][$key] ?? []));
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
        'community' => ['Community', 'text', 'community', 'Any community'],
        'first_name' => ['First name', 'text', 'off', 'Starts with…'],
        'surname' => ['Surname / Family name', 'text', 'surname', 'Any surname'],
        'gender' => ['Gender', 'checks', PL_GENDERS],
        'age' => ['Age (years)', 'range', [18, 100]],
        'marital_status' => ['Marital status', 'checks', PL_MARITAL],
        'sub_community' => ['Sub-community / Sub-caste', 'text', 'sub_community', 'Any sub-caste'],
        'gothram' => ['Gothram', 'text', 'gothram', 'Any gothram'],
        'blood_group' => ['Blood group', 'checks', PL_BLOOD_GROUPS],
        'with_photo' => ['Only with a photo', 'flag'],
        'member_type' => ['Profile type', 'checks', $cases('member', 'member_type')],
        // education
        'education_level' => ['Education level', 'checks', array_keys(PL_EDU_LEVELS)],
        'qualification' => ['Qualification / Degree / Course', 'text', 'qualification', 'e.g. B.Tech, MBBS, MBA'],
        'specialization' => ['Specialization', 'text', 'specialization', 'e.g. Computer Science'],
        // professional
        'occupation' => ['Occupation', 'text', 'occupation', 'Any occupation'],
        'designation' => ['Designation', 'text', 'designation', 'e.g. Manager'],
        'company' => ['Company', 'text', 'company', 'Any company'],
        'industry' => ['Industry', 'text', 'industry', 'Any industry'],
        'employment_type' => ['Government / Private / Self-employed', 'checks', PL_EMPLOYMENT_TYPES],
        'experience' => ['Experience (years)', 'range', [0, 60]],
        'services' => ['Service offered', 'text', 'off', 'e.g. Tax filing, Catering'],
        'joining' => ['Joining', 'checks', $opts('job', 'joining')],
        // events and advertisements
        'event_when' => ['When', 'checks', $cases('event', 'event_when')],
        'event_between' => ['Event date between', 'date'],
        'event_time' => ['Time of day', 'checks', $cases('event', 'event_time')],
        'event_mode' => ['How to attend', 'checks', $cases('event', 'event_mode')],
        'seats' => ['Entry', 'checks', $cases('event', 'seats')],
        'organizer' => ['Organizer', 'text', 'off', 'Any organizer'],
        'advertiser' => ['Business / Advertiser', 'text', 'company', 'Any business'],
        'ad_media' => ['Show ads', 'checks', $cases('ad', 'ad_media')],
        'ad_between' => ['Offer runs between', 'date'],
        // support requests
        'urgency' => ['Urgency', 'checks', ['Critical', 'High', 'Medium', 'Low']],
        'request_status' => ['Status', 'checks', $cases('support', 'request_status')],
        'amount' => ['Amount needed (₹)', 'range', [0, null]],
        'needed_by' => ['Help needed between', 'date'],
        'hospital' => ['Hospital', 'text', 'off', 'Any hospital'],
        // leaders
        'name' => ['Name', 'text', 'off', 'Any name'],
        'position_type' => ['Position', 'checks', $opts('global_leader', 'position_type')],
        'leader_level' => ['Leadership level', 'checks', $opts('community_leader', 'leader_level')],
        'leadership_role' => ['Leadership role', 'text', 'off', 'e.g. President, Secretary'],
        'region' => ['Region', 'text', 'off', 'Any region'],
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
        case 'pair': return !empty($f[$d[3][0]]) || !empty($f[$d[3][1]]);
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
        . '<script src="/peoplelink/first/js/pl-master.js?v=5" defer></script>';
}

/* The number on the Apply button ("Show 12 members") while choosing filters: the page is asked with plf_count=1
   and answers only its total. Call it as soon as the total is known. */
function plf_count_reply(int $total): void {
    if (empty($_GET['plf_count'])) return;
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    exit(json_encode(['total' => $total]));
}

/* The panel.  $o: action (page URL), total (matching results), noun ('members'), keep (request keys kept as hidden
   fields, e.g. the keyword of the search box), title, id, js (the page's own script loads the results: it listens to
   the form's plf:apply event and sets form.plfCountUrl) */
function plf_panel(array $groups, array $o): string {
    $f = $o['values'] ?? $_GET; $action = $o['action'];
    $keep = array_intersect_key($f, array_flip($o['keep'] ?? []));
    $n = plf_count($groups, $f); $total = (int)($o['total'] ?? 0); $noun = $o['noun'] ?? 'results';
    $id = $o['id'] ?? 'plfPanel'; $js = !empty($o['js']); $one = preg_replace('/s$/', '', $noun);
    $h = plf_assets();
    $h .= '<div class="plf-backdrop" data-plf-close></div>';
    $h .= '<aside class="plf" id="' . plf_e($id) . '" aria-label="Filters">';
    $h .= '<form class="plf-form" method="get" action="' . plf_e($action) . '" data-plm-filter data-noun="' . plf_e($noun) . '" data-noun-one="' . plf_e($one) . '"' . ($js ? ' data-plf-js' : '') . '>';
    foreach ($keep as $k => $v) foreach ((array)$v as $x) $h .= '<input type="hidden" name="' . plf_e($k) . (is_array($v) ? '[]' : '') . '" value="' . plf_e($x) . '">';
    // the community of the page: Sub-community suggestions follow it (not sent with the form)
    if (!empty($o['community_id'])) $h .= '<input type="hidden" name="community_id" value="' . (int)$o['community_id'] . '" disabled data-plf-keep-off>';
    $h .= '<div class="plf-head"><span class="plf-head-icon"><i class="fa-solid fa-sliders"></i></span><div><h3>' . plf_e($o['title'] ?? 'Advanced Filters') . '</h3>'
        . '<p data-plf-total>' . ($js ? 'Choose what matters to you' : '<b>' . number_format($total) . '</b> matching ' . plf_e($total === 1 ? $one : $noun) . ($n ? ' · ' . $n . ' filter' . ($n > 1 ? 's' : '') . ' on' : '')) . '</p></div>'
        . '<button type="button" class="plf-x" data-plf-close aria-label="Close filters"><i class="fa-solid fa-xmark"></i></button></div>';
    $h .= '<div class="plf-body">';
    foreach ($groups as $gi => $g) {
        $fields = plf_fields($g); $on = 0;
        foreach ($fields as $k => $d) $on += (int)plf_is_on($d, $k, $f);
        $h .= '<details class="plf-group"' . ($on || $gi === 0 || !empty($g['open']) ? ' open' : '') . '><summary><i class="fa-solid ' . plf_e($g['icon'] ?? 'fa-filter') . '"></i> '
            . plf_e($g['title']) . ($on ? ' <span class="plf-badge">' . $on . '</span>' : '') . '<i class="fa-solid fa-chevron-down plf-chev"></i></summary><div class="plf-fields">';
        foreach ($fields as $k => $d) $h .= plf_field($k, $d, $f);
        if (isset($fields['district'])) $h .= '<p class="plf-source">Place names: Local Government Directory, Government of India (<a href="https://www.data.gov.in/Godl" target="_blank" rel="noopener">GODL-India</a>)</p>';
        $h .= '</div></details>';
    }
    $h .= '</div>';
    $clear = plf_url($action, $keep, []);
    $h .= '<div class="plf-actions"><button type="submit" class="plf-apply"><i class="fa-solid fa-filter"></i> <span aria-live="polite">Apply Filters</span></button>'
        . '<div class="plf-actions-row"><a class="plf-clear" href="' . plf_e($clear) . '"' . ($js ? ' data-plf-clear' : '') . ' title="Remove every filter, keep the search words"><i class="fa-solid fa-eraser"></i> Clear Filters</a>'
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
            return '<label class="plf-field" for="' . $id . '"><span>' . plf_e($label) . '</span><select id="' . $id . '" name="' . plf_e($k) . '"' . (($d[4] ?? '') === 'reload' ? ' data-plf-reload' : '') . '>' . $s . '</select></label>';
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
        case 'pair':
            $sel = function (string $name, string $first) use ($opt, $f, $label) {
                $s = '<option value="">' . $first . '</option>';
                foreach ($opt as $val => $txt) $s .= '<option value="' . plf_e($val) . '"' . ((string)$val === (string)($f[$name] ?? '') ? ' selected' : '') . '>' . plf_e($txt) . '</option>';
                return '<select name="' . plf_e($name) . '" aria-label="' . plf_e($label . ' ' . strtolower($first)) . '">' . $s . '</select>';
            };
            return '<div class="plf-field plf-field-wide"><span>' . plf_e($label) . '</span><div class="plf-pair">' . $sel($d[3][0], 'From') . '<em>to</em>' . $sel($d[3][1], 'To') . '</div></div>';
        case 'date':
            return '<div class="plf-field plf-field-wide"><span>' . plf_e($label) . '</span><div class="plf-pair">'
                . '<input type="date" name="' . $k . '_from" aria-label="' . plf_e($label) . ' from" value="' . plf_e($f[$k . '_from'] ?? '') . '"><em>to</em>'
                . '<input type="date" name="' . $k . '_to" aria-label="' . plf_e($label) . ' to" value="' . plf_e($f[$k . '_to'] ?? '') . '"></div></div>';
        case 'flag':
            return '<label class="plf-flag plf-field-wide"><input type="checkbox" name="' . plf_e($k) . '" value="1"' . (!empty($f[$k]) && $f[$k] !== '0' ? ' checked' : '') . '><span>' . plf_e($label) . '</span></label>';
        default: // text with suggestions from the central list
            if ($opt && $opt !== 'off') { // several values: each one is a tag with its own x (pl-filters.js)
                $cur = plf_vals($f, $k); $s = '';
                foreach ($cur as $v) $s .= '<span class="plf-tag">' . plf_e($v) . '<input type="hidden" name="' . plf_e($k) . '[]" value="' . plf_e($v) . '" data-master="' . plf_e($opt) . '"><button type="button" aria-label="Remove ' . plf_e($v) . '">&times;</button></span>';
                return '<div class="plf-field"><label for="' . $id . '">' . plf_e($label) . '</label><div class="plf-tags" data-plf-tags="' . plf_e($opt) . '" data-name="' . plf_e($k) . '">' . $s
                    . '<input type="text" id="' . $id . '" name="' . plf_e($k) . '[]" value="" data-master="' . plf_e($opt) . '" placeholder="' . plf_e($cur ? 'Add another' : $ph) . '" data-ph="' . plf_e($ph) . '" autocomplete="off"></div></div>';
            }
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
            case 'pair':
                $a = $d[2][$f[$d[3][0]] ?? ''] ?? ''; $b = $d[2][$f[$d[3][1]] ?? ''] ?? '';
                $chips[] = [$lab . ': ' . ($a !== '' && $b !== '' ? "$a – $b" : ($a !== '' ? "from $a" : "up to $b")), plf_url($action, $f, [$d[3][0] => null, $d[3][1] => null])]; break;
            case 'text':
            case 'checks':
                $vals = plf_vals($f, $k);
                foreach ($vals as $v) {
                    $txt = is_array($d[2] ?? null) && !array_is_list($d[2]) ? ($d[2][$v] ?? $v) : $v;
                    $chips[] = [$lab . ': ' . $txt, plf_url($action, $f, [$k => array_values(array_filter($vals, fn($x) => $x !== $v)) ?: null])];
                }
                break;
            case 'select':
                $v = (string)($f[$k] ?? '');
                $chips[] = [$lab . ': ' . (is_array($d[2]) && !array_is_list($d[2]) ? ($d[2][$v] ?? $v) : $v), plf_url($action, $f, [$k => null])]; break;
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
