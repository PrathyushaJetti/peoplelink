<?php
/* Advanced filters, shared by every search (community members, matrimony, directory, jobs, marketplace).
   A module describes its filters once as  key => [mode, SQL expression(s)]  and pl_flt_sql() turns the submitted
   values into a safe WHERE part (always bound parameters, never pasted values).
   Modes:
     text   any of the values, partial match ("Hyder" finds "Hyderabad")      e.g. city, company, gothram
     exact  any of the values, exact match (fixed lists)                        e.g. gender, marital status
     start  starts with (names)                                                 e.g. first name
     age    {key}_min / {key}_max on an age (or a date of birth with 'dob')
     min    {key}_min / {key}_max on a number                                   e.g. experience in years
     date   {key}_from / {key}_to on a date / datetime column                   e.g. registration date
     flag   value 1 = the SQL condition must be true                            e.g. "with photo only"
     place  country / state / district / mandal / village / city (places.php): also finds places typed in one Location box
     cases  each choice is its own SQL condition                                e.g. event time "Morning"
     edu    level of education read from the degree                             e.g. "Post Graduate" finds M.Tech and MBA
     period {key}_from / {key}_to touches the time between two date columns     e.g. an event of three days
   Several expressions for one key are OR-ed (the value may be in a column or in the details JSON).
   Several values for one key come as a list (key[]=a&key[]=b) or separated by "|". */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

/* "Government / Private / Self-employed": the same list on the forms and in every filter */
const PL_EMPLOYMENT_TYPES = ['Government', 'Private', 'Self-Employed', 'Business', 'Professional Practice', 'Not Working', 'Student', 'Retired'];
const PL_BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
/* level of education => how it is written in the degree / qualification box */
const PL_EDU_LEVELS = [
    'Up to 10th' => 'below 10|(?<!below )\\b(10th|tenth|ssc|sslc|matric)',
    'Intermediate / 12th' => '\\b(inter|intermediate|12th|hsc|puc)\\b',
    'ITI / Diploma' => '\\b(iti|polytechnic|d\\.?ed|d\\.?pharm|d\\.?el\\.?ed|gnm)\\b|(?<!pg )diploma',
    'Graduate' => '(?<!m\\.)\\bb\\.? ?(tech|e|sc|com|a|ed|arch|des|pharm|v\\.?sc|p\\.?ed)\\b|\\b(bba|bbm|bca|bfa|bpt|bhm|bsw|llb|mbbs|bds|bams|bhms|bums|pharm\\.?d|degree|bachelors?)\\b|(?<!post )(?<!post-)(?<!under )graduat',
    'Post Graduate' => '\\bm\\.? ?(tech|e|sc|com|a|s|d|ed|pharm|arch|phil|ch|b\\.?a|c\\.?a)\\b|\\b(mds|dm|pgdm|msw|mpt|llm|masters?|pg)\\b|post.?graduat',
    'Doctorate' => '\\bph\\.? ?d\\b|doctorate|\\bd\\.?(sc|litt)\\b',
    'CA / CMA / CS' => '\\b(ca|cma|icwa|cfa|acca)\\b|^cs$|chartered accountant|company secretary',
];

/* the submitted values of one filter, without empty / "Any" / "All" */
function pl_flt_vals($v): array {
    if ($v === null) return [];
    $list = is_array($v) ? $v : explode('|', (string)$v);
    $out = [];
    foreach ($list as $x) {
        if (!is_scalar($x)) continue;
        $x = trim(preg_replace('/\s+/', ' ', (string)$x));
        if ($x === '' || in_array(strtolower($x), ['any', 'all', 'select'], true) || mb_strlen($x) > 150) continue;
        $out[strtolower($x)] = $x;
    }
    return array_slice(array_values($out), 0, 20);
}

/* SQL text of a value saved in the details JSON (first non-empty of several key spellings); capital or small letters do not matter */
function pl_flt_json(string $t, string ...$keys): string {
    $parts = array_map(fn($k) => "NULLIF(TRIM(JSON_UNQUOTE(JSON_EXTRACT($t.details, '$.\"$k\"'))), '')", $keys);
    return "(CASE WHEN JSON_VALID($t.details) THEN " . (count($parts) > 1 ? 'COALESCE(' . implode(', ', $parts) . ')' : $parts[0]) . ' END COLLATE utf8mb4_unicode_ci)';
}

/* WHERE part (" AND ...") for the filters in $spec that have a value in $f; parameters are added to $a */
function pl_flt_sql(array $spec, array $f, array &$a): string {
    $w = [];
    foreach ($spec as $key => $def) {
        $mode = $def[0]; $exprs = (array)$def[1]; $opt = $def[2] ?? [];
        if ($mode === 'age' || $mode === 'min') {
            $min = $f[$key . '_min'] ?? $f['min_' . $key] ?? null; $max = $f[$key . '_max'] ?? $f['max_' . $key] ?? null;
            $e = $exprs[0];
            if ($mode === 'age' && !empty($opt['dob'])) $e = "TIMESTAMPDIFF(YEAR, $e, CURDATE())";
            if (is_numeric($min) && (float)$min > 0) { $w[] = "$e>=?"; $a[] = (float)$min; }
            if (is_numeric($max) && (float)$max > 0) { $w[] = "$e<=?"; $a[] = (float)$max; }
            continue;
        }
        if ($mode === 'date') {
            foreach (['_from' => '>=', '_to' => '<='] as $sfx => $op) {
                $d = trim((string)($f[$key . $sfx] ?? ''));
                if ($d === '' || !($ts = strtotime($d))) continue;
                $w[] = "DATE({$exprs[0]})$op?"; $a[] = date('Y-m-d', $ts);
            }
            continue;
        }
        if ($mode === 'period') {
            foreach (['_from' => [$exprs[1], '>='], '_to' => [$exprs[0], '<=']] as $sfx => [$e, $op])
                if (($ts = strtotime(trim((string)($f[$key . $sfx] ?? ''))))) { $w[] = "DATE($e)$op?"; $a[] = date('Y-m-d', $ts); }
            continue;
        }
        if ($mode === 'flag') { if (!empty($f[$key]) && $f[$key] !== '0') $w[] = '(' . $exprs[0] . ')'; continue; }
        $vals = pl_flt_vals($f[$key] ?? null);
        if (!$vals) continue;
        if ($mode === 'place') { $w[] = pl_place_sql($opt['table'], $opt['t'] ?? 't', $key, $exprs, $vals, $a); continue; }
        $or = [];
        if ($mode === 'cases' || $mode === 'edu') {
            foreach ($vals as $v) foreach ($mode === 'edu' ? PL_EDU_LEVELS : $def[1] as $name => $c) if (!strcasecmp((string)$name, $v)) $or[] = $mode === 'edu' ? $c : "($c)";
            if ($mode === 'edu' && $or) { // the degrees members wrote that belong to these levels
                $e = "CONCAT_WS(' ', " . implode(', ', $exprs) . ')'; $t = $opt['t'] ?? 't';
                $hit = array_values(preg_grep('/' . implode('|', $or) . '/i', array_column(rows("SELECT DISTINCT $e v FROM {$opt['table']} $t"), 'v')));
                $or = $hit ? ["$e IN (" . implode(',', array_fill(0, count($hit), '?')) . ')'] : [];
                array_push($a, ...$hit);
            }
            $w[] = $or ? '(' . implode(' OR ', $or) . ')' : '1=0';
            continue;
        }
        foreach ($vals as $v) {
            foreach ($exprs as $e) {
                if ($mode === 'exact') { $or[] = "LOWER(TRIM($e))=LOWER(?)"; $a[] = $v; }
                elseif ($mode === 'start') { $or[] = "$e LIKE ?"; $a[] = addcslashes($v, '%_\\') . '%'; }
                else { $or[] = "$e LIKE ?"; $a[] = '%' . addcslashes($v, '%_\\') . '%'; }
            }
        }
        $w[] = '(' . implode(' OR ', $or) . ')';
    }
    return $w ? ' AND ' . implode(' AND ', $w) : '';
}

/* number of filters in $spec that have a value (for "Filters (3)") */
function pl_flt_active(array $spec, array $f): int {
    $n = 0;
    foreach ($spec as $key => $def) {
        if (in_array($def[0], ['age', 'min'], true)) $n += (int)(is_numeric($f[$key . '_min'] ?? null) && $f[$key . '_min'] > 0 || is_numeric($f[$key . '_max'] ?? null) && $f[$key . '_max'] > 0);
        elseif (in_array($def[0], ['date', 'period'], true)) $n += (int)(trim((string)($f[$key . '_from'] ?? '')) !== '' || trim((string)($f[$key . '_to'] ?? '')) !== '');
        elseif ($def[0] === 'flag') $n += (int)(!empty($f[$key]) && $f[$key] !== '0');
        else $n += (int)(bool)pl_flt_vals($f[$key] ?? null);
    }
    return $n;
}

/* ---------- the filters of each module ---------- */

/* a community, by id or by name */
const PL_FLT_COMMUNITY = ['exact', ['t.community_id', '(SELECT c.name FROM communities c WHERE c.id=t.community_id)']];

/* the filters of one entity (used by every list, search and app API of that module) */
function pl_flt_for(string $key): array {
    static $S = [];
    $fn = ['member' => 'pl_flt_members', 'directory' => 'pl_flt_directory', 'job' => 'pl_flt_jobs', 'mp_listing' => 'pl_flt_marketplace', 'event' => 'pl_flt_events',
        'ad' => 'pl_flt_ads', 'support' => 'pl_flt_support', 'community_leader' => 'pl_flt_leaders', 'global_leader' => 'pl_flt_leaders'][$key] ?? null;
    return $S[$key] ??= $fn ? $fn() : [];
}

/* Country > State > District > Mandal > Village and City of a table; $cols: the columns searched for half-typed names */
function pl_flt_place(string $table, array $cols = [], string $t = 't'): array {
    $out = [];
    foreach (PL_PLACE_LEVELS as $lv => $_) $out[$lv] = ['place', (array)($cols[$lv] ?? []), ['table' => $table, 't' => $t]];
    return $out;
}

/* Community members (members table, t) */
function pl_flt_members(): array {
    $j = fn(string ...$k) => pl_flt_json('t', ...$k);
    return [
        'first_name' => ['start', ['t.full_name']],
        'surname' => ['text', [$j('surname', 'family_name'), 't.full_name']],
        'gender' => ['exact', ['t.gender']],
        'age' => ['age', ['t.dob'], ['dob' => 1]],
        'marital_status' => ['exact', ['t.marital_status']],
        'sub_community' => ['text', [$j('sub_community', 'sub_caste')]],
        'gothram' => ['text', [$j('gotram', 'gothram')]],
        'blood_group' => ['exact', [$j('blood_group')]],
        'native_place' => ['text', [$j('native_place')]],
        'pincode' => ['start', ['t.pincode']],
        'area' => ['text', ['t.area']],
        'education_level' => ['edu', ['t.education', $j('qualification')], ['table' => 'members']],
        'qualification' => ['text', ['t.education', $j('qualification')]],
        'specialization' => ['text', [$j('specialization')]],
        'occupation' => ['text', ['t.occupation']],
        'designation' => ['text', [$j('designation')]],
        'company' => ['text', [$j('company')]],
        'industry' => ['text', [$j('industry')]],
        'employment_type' => ['exact', [$j('employment_type')]],
        'experience' => ['min', ['CAST(' . $j('experience_years') . ' AS DECIMAL(5,1))']],
        'registered' => ['date', ['t.created_at']],
        'with_photo' => ['flag', ["t.photo IS NOT NULL AND t.photo<>''"]],
        'member_type' => ['cases', [
            'Has a business listing' => "t.user_id IN (SELECT user_id FROM directory_profiles WHERE status='approved' AND is_active=1 AND user_id IS NOT NULL)",
            'Community leader' => "t.user_id IN (SELECT user_id FROM leaders WHERE status='approved' AND is_active=1 AND user_id IS NOT NULL)",
            'Has posted a job' => "t.user_id IN (SELECT user_id FROM jobs WHERE status='approved' AND is_active=1 AND user_id IS NOT NULL)"]],
    ] + pl_flt_place('members', ['country' => 't.country', 'state' => 't.state', 'district' => $j('district'), 'mandal' => $j('mandal'), 'village' => $j('village'), 'city' => ['t.city', 't.area']]);
}

/* The choices of the matrimony profile form that are also search filters */
function pl_mat_choices(): array {
    return [
        'marital_status' => ['Never Married', 'Divorced', 'Widowed', 'Awaiting Divorce'],
        'mother_tongue' => ['Telugu', 'Hindi', 'Tamil', 'Kannada', 'Malayalam', 'Marathi', 'Urdu', 'English', 'Other'],
        'religion' => ['Hindu', 'Muslim', 'Christian', 'Sikh', 'Jain', 'Buddhist', 'Other'],
        'star' => ['Ashwini', 'Bharani', 'Krittika', 'Rohini', 'Mrigashira', 'Ardra', 'Punarvasu', 'Pushya', 'Ashlesha', 'Magha', 'Purva Phalguni (Pubba)', 'Uttara Phalguni (Uttara)', 'Hasta', 'Chitra', 'Swati',
            'Vishakha', 'Anuradha', 'Jyeshtha', 'Mula', 'Purva Ashadha', 'Uttara Ashadha', 'Shravana', 'Dhanishta', 'Shatabhisha', 'Purva Bhadrapada', 'Uttara Bhadrapada', 'Revati'],
        'raasi' => ['Mesha (Aries)', 'Vrishabha (Taurus)', 'Mithuna (Gemini)', 'Karkataka (Cancer)', 'Simha (Leo)', 'Kanya (Virgo)', 'Tula (Libra)', 'Vrischika (Scorpio)', 'Dhanus (Sagittarius)', 'Makara (Capricorn)', 'Kumbha (Aquarius)', 'Meena (Pisces)'],
        'kuja_dosham' => ['No', 'Yes', "Don't know"],
        'employed_in' => ['Private sector', 'Government / PSU', 'Business / Self-employed', 'Defence', 'Not working', 'Other'],
        'annual_income' => ['Below ₹3 Lakh', '₹3 – 5 Lakh', '₹5 – 10 Lakh', '₹10 – 20 Lakh', '₹20 – 50 Lakh', 'Above ₹50 Lakh'],
        'family_type' => ['Joint family', 'Nuclear family'],
        'family_values' => ['Traditional', 'Moderate', 'Liberal'],
        'family_status' => ['Middle class', 'Upper middle class', 'Rich / Affluent', 'Lower middle class'],
        'eating_habits' => ['Vegetarian', 'Non-vegetarian', 'Eggetarian', 'Vegan'],
        'smoking' => ['Never smokes', 'Occasionally', 'Regularly'],
        'drinking' => ['Never drinks', 'Occasionally', 'Regularly'],
        'body_type' => ['Slim', 'Average', 'Athletic', 'Heavy'],
        'profile_for' => ['Self', 'Parent', 'Sibling', 'Relative', 'Friend'],
    ];
}

/* Matrimony profiles (matrimony_profiles, p): filters that pl_search() does not already handle */
function pl_flt_matrimony(): array {
    $j = fn(string ...$k) => pl_flt_json('p', ...$k);
    return [
        'first_name' => ['start', ['p.full_name']],
        'surname' => ['text', [$j('surname'), 'p.full_name']],
        'sub_community' => ['text', [$j('sub_community', 'sub_caste')]],
        'gothram' => ['text', [$j('gothram', 'gotram')]],
        'native_place' => ['text', [$j('family_location', 'native_place')]],
        'education_level' => ['edu', ['p.education', $j('education_detail', 'qualification')], ['table' => 'matrimony_profiles', 't' => 'p']],
        'qualification' => ['text', ['p.education', $j('education_detail', 'qualification')]],
        'specialization' => ['text', [$j('specialization')]],
        'occupation' => ['text', ['p.profession', $j('occupation')]],
        'designation' => ['text', [$j('designation')]],
        'company' => ['text', [$j('company')]],
        'industry' => ['text', [$j('industry'), 'p.profession']],
        'employment_type' => ['exact', [$j('employment_type')]],
        'employed_in' => ['exact', [$j('employed_in')]],
        'work_location' => ['text', [$j('work_location')]],
        'family_values' => ['exact', [$j('family_values')]],
        'family_status' => ['exact', [$j('family_status')]],
        'body_type' => ['exact', [$j('body_type')]],
        'family_type' => ['exact', ['p.family_type', $j('family_type')]],
        'profile_for' => ['exact', [$j('profile_for', 'profile_created_by')]],
        'registered' => ['date', ['p.created_at']],
    ] + pl_flt_place('matrimony_profiles', ['country' => 'p.country', 'state' => 'p.state', 'district' => 'p.district', 'mandal' => $j('mandal'), 'village' => $j('village'), 'city' => 'p.city'], 'p');
}

/* Professional & business directory (directory_profiles, t) */
function pl_flt_directory(): array {
    $j = fn(string ...$k) => pl_flt_json('t', ...$k);
    return [
        'area' => ['text', ['t.area']],
        'pincode' => ['start', ['t.pincode']],
        'education_level' => ['edu', ['t.qualification'], ['table' => 'directory_profiles']],
        'qualification' => ['text', ['t.qualification']],
        'specialization' => ['text', [$j('specialization'), 't.services']],
        'occupation' => ['text', [$j('occupation'), 't.services', 't.description', '(SELECT c.name FROM categories c WHERE c.id=t.category_id)', '(SELECT c.name FROM categories c WHERE c.id=t.subcategory_id)']],
        'designation' => ['text', [$j('designation')]],
        'company' => ['text', ['t.business_name', $j('company')]],
        'industry' => ['text', [$j('industry'), $j('business_type'), '(SELECT c.name FROM categories c WHERE c.id=t.category_id)']],
        'services' => ['text', ['t.services', 't.description']],
        'verified' => ['flag', ['t.is_verified=1']],
        'business_type' => ['text', [$j('business_type')]],
        'experience' => ['min', ['t.experience_years']],
        'registered' => ['date', ['t.created_at']],
        'with_photo' => ['flag', ["t.logo IS NOT NULL AND t.logo<>''"]],
        'near_me' => ['flag', ['t.latitude IS NOT NULL']],
    ] + pl_flt_place('directory_profiles', ['state' => 't.state', 'district' => $j('district'), 'mandal' => $j('mandal'), 'village' => $j('village'), 'city' => ['t.city', 't.area']]);
}

/* Jobs (jobs, t): filters that pl_jobs_list() does not already handle (keyword, category, scope, salary, posted within) */
function pl_flt_jobs(): array {
    $j = fn(string ...$k) => pl_flt_json('t', ...$k);
    return [
        'company' => ['text', ['t.company_name']],
        'designation' => ['text', ['t.job_title']],
        'industry' => ['text', [$j('industry')]],
        'community' => PL_FLT_COMMUNITY,
        'education_level' => ['edu', ['t.qualification'], ['table' => 'jobs']],
        'joining' => ['exact', ['t.joining']],
        'qualification' => ['text', ['t.qualification', 't.description']],
        'specialization' => ['text', ['t.required_skills', 't.qualification', $j('specialization')]],
        'employment_type' => ['exact', ['t.employment_type']],
        'work_mode' => ['exact', ['t.work_mode']],
        'experience' => ['exact', ['t.experience']],
        'area' => ['text', ['t.location']],
        'registered' => ['date', ['t.created_at']],
        'closing' => ['date', ['t.closing_date']],
    ] + pl_flt_place('jobs', ['country' => 't.country', 'state' => ['t.state', 't.location'], 'district' => 't.location', 'mandal' => 't.location', 'village' => 't.location', 'city' => ['t.city', 't.location']]);
}

/* Marketplace listings (mp_listings, t) */
function pl_flt_marketplace(): array {
    return [
        'community' => PL_FLT_COMMUNITY,
        'area' => ['text', ['t.location']],
        'pincode' => ['start', ['t.pincode']],
        'listing_type' => ['exact', ['t.listing_type']],
        'item_condition' => ['exact', ['t.item_condition']],
        'price' => ['min', ['t.price']],
        'registered' => ['date', ['t.created_at']],
        'negotiable' => ['flag', ['t.price_negotiable=1']],
        'with_photo' => ['flag', ["EXISTS (SELECT 1 FROM media m WHERE m.entity='mp_listings' AND m.entity_id=t.id AND m.kind='image')"]],
    ] + pl_flt_place('mp_listings', ['state' => ['t.state', 't.location'], 'district' => 't.location', 'mandal' => 't.location', 'village' => 't.location', 'city' => ['t.city', 't.location']]);
}

/* the fields of one marketplace category that the admin shows in the filters (Cars: brand, fuel ...), sent as x_{key}.
   A field the form no longer asks for is left out until some listing has a value for it. */
function pl_flt_mp_category(int $catId, int $subId = 0): array {
    $out = [];
    foreach (pl_mp_fields($catId, $subId) as $x) {
        if (!$x['filter'] || !in_array($x['type'], ['number', 'select', 'yesno', 'text'], true)) continue;
        $e = pl_flt_json('t', $x['key']);
        if (!$x['required'] && !rows("SELECT t.id FROM mp_listings t WHERE t.category_id=? AND $e IS NOT NULL LIMIT 1", [$catId])) continue;
        $out['x_' . $x['key']] = $x['type'] === 'number' ? ['min', ["CAST($e AS DECIMAL(14,2))"]] : [$x['options'] ? 'exact' : 'text', [$e]];
    }
    return $out;
}

/* Events (events, t) */
function pl_flt_events(): array {
    $end = 'COALESCE(t.end_date, t.event_date)';
    return [
        'community' => PL_FLT_COMMUNITY,
        'organizer' => ['text', ['t.organizer']],
        'area' => ['text', ['t.venue', 't.address']],
        'event_when' => ['cases', ['Today' => "CURDATE() BETWEEN t.event_date AND $end", 'This week' => "t.event_date<=CURDATE() + INTERVAL 7 DAY AND $end>=CURDATE()",
            'This month' => "t.event_date<=LAST_DAY(CURDATE()) AND $end>=CURDATE()", 'Going on now' => "t.event_date<=CURDATE() AND $end>=CURDATE()", 'Finished' => "$end<CURDATE()"]],
        'event_between' => ['period', ['t.event_date', $end]],
        'event_time' => ['cases', ['Morning' => "t.start_time<'12:00'", 'Afternoon' => "t.start_time>='12:00' AND t.start_time<'17:00'",
            'Evening' => "t.start_time>='17:00' AND t.start_time<'21:00'", 'Night' => "t.start_time>='21:00'"]],
        'event_mode' => ['cases', ['Live streaming' => "t.live_link IS NOT NULL AND t.live_link<>''", 'At a venue' => "t.venue IS NOT NULL AND t.venue<>''"]],
        'seats' => ['cases', ['Registration open' => "COALESCE(t.registration_open, 0)=1 AND (t.registration_deadline IS NULL OR t.registration_deadline>=CURDATE())", 'Limited seats' => 't.max_registrations>0', 'Open entry' => 'COALESCE(t.max_registrations, 0)=0']],
        'registered' => ['date', ['t.created_at']],
        'with_photo' => ['flag', ["(t.image IS NOT NULL AND t.image<>'') OR EXISTS (SELECT 1 FROM media m WHERE m.entity='events' AND m.entity_id=t.id AND m.kind='image')"]],
    ] + pl_flt_place('events', ['state' => 't.state', 'city' => ['t.city', 't.venue', 't.address'], 'district' => 't.address', 'mandal' => 't.address', 'village' => 't.address']);
}

/* Advertisements (advertisements, t) */
function pl_flt_ads(): array {
    return [
        'community' => PL_FLT_COMMUNITY,
        'advertiser' => ['text', ['t.advertiser']],
        'area' => ['text', ['t.address']],
        'ad_between' => ['period', ['COALESCE(t.start_date, t.created_at)', "COALESCE(t.end_date, '2099-12-31')"]],
        'ad_media' => ['cases', ['With video' => "(t.video_link IS NOT NULL AND t.video_link<>'') OR (t.video_file IS NOT NULL AND t.video_file<>'')", 'With website' => "t.link IS NOT NULL AND t.link<>''", 'Featured' => 't.is_featured=1']],
        'registered' => ['date', ['t.created_at']],
    ] + pl_flt_place('advertisements', ['city' => ['t.advertiser_city', 't.address'], 'state' => 't.address', 'district' => 't.address', 'mandal' => 't.address', 'village' => 't.address']);
}

/* Community Support, Emergency and Education Help (support_requests, t) */
function pl_flt_support(): array {
    return [
        'urgency' => ['exact', ['t.urgency']],
        'blood_group' => ['exact', ['t.blood_group']],
        'request_status' => ['cases', ['Open' => "t.status='approved'", 'Help in progress' => "t.status='in_progress'"]],
        'amount' => ['min', ['t.amount_required']],
        'needed_by' => ['date', ['t.required_by']],
        'hospital' => ['text', ['t.hospital']],
        'area' => ['text', ['t.location']],
        'registered' => ['date', ['t.created_at']],
    ] + pl_flt_place('support_requests', ['city' => ['t.city', 't.location'], 'state' => 't.location', 'district' => 't.location', 'mandal' => 't.location', 'village' => 't.location']);
}

/* Community and Global Leadership (leaders, t) */
function pl_flt_leaders(): array {
    return [
        'community' => PL_FLT_COMMUNITY,
        'name' => ['text', ['t.name']],
        'position_type' => ['exact', ['t.position_type']],
        'leader_level' => ['exact', ['t.leader_level']],
        'leadership_role' => ['text', ['t.leadership_role']],
        'designation' => ['text', ['t.designation', 't.leadership_role']],
        'company' => ['text', ['t.organisation']],
        'region' => ['text', ['t.region']],
        'with_photo' => ['flag', ["t.photo IS NOT NULL AND t.photo<>''"]],
        'registered' => ['date', ['t.created_at']],
    ] + pl_flt_place('leaders', ['country' => 't.country', 'state' => 't.region', 'district' => ['t.region', 't.city'], 'mandal' => ['t.region', 't.city'], 'village' => 't.city', 'city' => 't.city']);
}
