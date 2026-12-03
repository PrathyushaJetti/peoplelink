<?php
/* Issue 16: advanced filters, shared by every search (community members, matrimony, directory, jobs, marketplace).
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
   Several expressions for one key are OR-ed (the value may be in a column or in the details JSON).
   Several values for one key come as a list (key[]=a&key[]=b) or separated by "|". */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

/* "Government / Private / Self-employed": the same list on the forms and in every filter */
const PL_EMPLOYMENT_TYPES = ['Government', 'Private', 'Self-Employed', 'Business', 'Professional Practice', 'Not Working', 'Student', 'Retired'];
const PL_BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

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

/* SQL text of a value saved in the details JSON (first non-empty of several key spellings) */
function pl_flt_json(string $t, string ...$keys): string {
    $parts = array_map(fn($k) => "NULLIF(TRIM(JSON_UNQUOTE(JSON_EXTRACT($t.details, '$.\"$k\"'))), '')", $keys);
    return "(CASE WHEN JSON_VALID($t.details) THEN " . (count($parts) > 1 ? 'COALESCE(' . implode(', ', $parts) . ')' : $parts[0]) . ' END)';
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
        if ($mode === 'flag') { if (!empty($f[$key]) && $f[$key] !== '0') $w[] = '(' . $exprs[0] . ')'; continue; }
        $vals = pl_flt_vals($f[$key] ?? null);
        if (!$vals) continue;
        $or = [];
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
        elseif ($def[0] === 'date') $n += (int)(trim((string)($f[$key . '_from'] ?? '')) !== '' || trim((string)($f[$key . '_to'] ?? '')) !== '');
        elseif ($def[0] === 'flag') $n += (int)(!empty($f[$key]) && $f[$key] !== '0');
        else $n += (int)(bool)pl_flt_vals($f[$key] ?? null);
    }
    return $n;
}

/* ---------- the filters of each module ---------- */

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
        'country' => ['text', ['t.country']],
        'state' => ['text', ['t.state']],
        'district' => ['text', [$j('district')]],
        'mandal' => ['text', [$j('mandal')]],
        'village' => ['text', [$j('village')]],
        'city' => ['text', ['t.city', 't.area']],
        'native_place' => ['text', [$j('native_place')]],
        'pincode' => ['start', ['t.pincode']],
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
        'mandal' => ['text', [$j('mandal')]],
        'village' => ['text', [$j('village')]],
        'native_place' => ['text', [$j('family_location', 'native_place')]],
        'qualification' => ['text', ['p.education', $j('education_detail', 'qualification')]],
        'specialization' => ['text', [$j('specialization')]],
        'designation' => ['text', [$j('designation')]],
        'company' => ['text', [$j('company')]],
        'industry' => ['text', [$j('industry')]],
        'employment_type' => ['exact', [$j('employment_type')]],
        'work_location' => ['text', [$j('work_location')]],
        'registered' => ['date', ['p.created_at']],
    ];
}

/* Professional & business directory (directory_profiles, t) */
function pl_flt_directory(): array {
    $j = fn(string ...$k) => pl_flt_json('t', ...$k);
    return [
        'state' => ['text', ['t.state']],
        'district' => ['text', [$j('district')]],
        'mandal' => ['text', [$j('mandal')]],
        'village' => ['text', [$j('village')]],
        'city' => ['text', ['t.city']],
        'area' => ['text', ['t.area']],
        'pincode' => ['start', ['t.pincode']],
        'qualification' => ['text', ['t.qualification']],
        'specialization' => ['text', [$j('specialization'), 't.services']],
        'designation' => ['text', [$j('designation')]],
        'business_type' => ['text', [$j('business_type')]],
        'experience' => ['min', ['t.experience_years']],
        'registered' => ['date', ['t.created_at']],
        'with_photo' => ['flag', ["t.logo IS NOT NULL AND t.logo<>''"]],
        'near_me' => ['flag', ['t.latitude IS NOT NULL']],
    ];
}

/* Jobs (jobs, t): filters that pl_jobs_list() does not already handle (keyword, category, scope, salary, posted within) */
function pl_flt_jobs(): array {
    $j = fn(string ...$k) => pl_flt_json('t', ...$k);
    return [
        'company' => ['text', ['t.company_name']],
        'designation' => ['text', ['t.job_title']],
        'industry' => ['text', [$j('industry')]],
        'qualification' => ['text', ['t.qualification']],
        'specialization' => ['text', ['t.required_skills', 't.qualification', $j('specialization')]],
        'employment_type' => ['exact', ['t.employment_type']],
        'work_mode' => ['exact', ['t.work_mode']],
        'experience' => ['exact', ['t.experience']],
        'country' => ['text', ['t.country']],
        'state' => ['text', ['t.state']],
        'district' => ['text', [$j('district'), 't.location', 't.city']],
        'city' => ['text', ['t.city', 't.location']],
        'area' => ['text', ['t.location']],
        'registered' => ['date', ['t.created_at']],
        'closing' => ['date', ['t.closing_date']],
    ];
}

/* Marketplace listings (mp_listings, t) */
function pl_flt_marketplace(): array {
    return [
        'state' => ['text', ['t.state']],
        'city' => ['text', ['t.city', 't.location']],
        'area' => ['text', ['t.location']],
        'pincode' => ['start', ['t.pincode']],
        'listing_type' => ['exact', ['t.listing_type']],
        'item_condition' => ['exact', ['t.item_condition']],
        'price' => ['min', ['t.price']],
        'registered' => ['date', ['t.created_at']],
        'negotiable' => ['flag', ['t.price_negotiable=1']],
    ];
}
