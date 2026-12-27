<?php
require __DIR__ . '/../components/init.php';
if (!$cid) { header('Location: ' . $F . 'community-page.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/peoplelink/module-4/Frontend/pages/index.php')); exit; }
require_once __DIR__ . '/../../../first/_filters.php';
$lockedGender = $me && $me['gender'];

// links from the matrimony home page and older shared links use other names for some filters
$f = $_GET;
$one = fn(string $k) => is_scalar($f[$k] ?? null) ? trim((string)$f[$k]) : '';
if (preg_match('/^(\d+)\s*(?:-\s*(\d+)|\+)$/', $one('age'), $m)) { $f['age_min'] ??= $m[1]; if (!empty($m[2])) $f['age_max'] ??= $m[2]; }
if ($one('min_age') !== '') $f['age_min'] ??= $one('min_age');
if ($one('max_age') !== '') $f['age_max'] ??= $one('max_age');
if (!empty($f['profession'])) $f['occupation'] ??= $f['profession'];
if (!empty($f['education'])) $f['qualification'] ??= $f['education'];
$f['joined'] = ['today' => '1', 'in the last week' => '7', 'in the last month' => '30'][strtolower($one('joined'))] ?? $one('joined');
if ($lockedGender) unset($f['gender']);

$c = pl_mat_choices();
$heights = []; for ($i = 54; $i <= 84; $i++) $heights[$i] = intdiv($i, 12) . "' " . ($i % 12) . '"';
$basic = ['q' => ['Name or profile ID', 'text', 'off', 'e.g. PL-MAT-1007']];
if (!$lockedGender) $basic['gender'] = ['Looking for', 'select', ['Female' => 'Bride', 'Male' => 'Groom']];
$groups = [
    ['title' => 'Basic details', 'icon' => 'fa-user', 'fields' => $basic + [
        'age' => ['Age (years)', 'range', [18, 80]],
        'height' => ['Height', 'pair', $heights, ['min_height_in', 'max_height_in']],
        'marital_status' => ['Marital status', 'checks', $c['marital_status']],
        'surname' => plf_def('surname'), 'with_photo' => plf_def('with_photo')]],
    ['title' => 'Location', 'icon' => 'fa-location-dot', 'fields' => ['country', 'state', 'district', 'mandal', 'village', 'city', 'native_place', 'work_location']],
    ['title' => 'Education & work', 'icon' => 'fa-graduation-cap', 'fields' => ['education_level', 'qualification', 'specialization', 'occupation', 'designation', 'company',
        'employed_in' => ['Employed in', 'checks', $c['employed_in']],
        'annual_income' => ['Annual income', 'checks', $c['annual_income']]]],
    ['title' => 'Community & family', 'icon' => 'fa-people-roof', 'fields' => [
        'religion' => ['Religion', 'checks', $c['religion']], 'mother_tongue' => ['Mother tongue', 'checks', $c['mother_tongue']],
        'sub_community' => plf_def('sub_community'), 'gothram' => plf_def('gothram'),
        'family_type' => ['Family type', 'checks', $c['family_type']], 'family_values' => ['Family values', 'checks', $c['family_values']], 'family_status' => ['Family status', 'checks', $c['family_status']]]],
    ['title' => 'Horoscope', 'icon' => 'fa-star', 'fields' => ['star' => ['Star / Nakshatram', 'select', $c['star']], 'raasi' => ['Raasi / Moon sign', 'select', $c['raasi']], 'kuja_dosham' => ['Kuja dosham', 'checks', $c['kuja_dosham']]]],
    ['title' => 'Lifestyle', 'icon' => 'fa-leaf', 'fields' => ['eating_habits' => ['Eating habits', 'checks', $c['eating_habits']], 'smoking' => ['Smoking', 'checks', $c['smoking']], 'drinking' => ['Drinking', 'checks', $c['drinking']], 'body_type' => ['Body type', 'checks', $c['body_type']]]],
    ['title' => 'Profile', 'icon' => 'fa-id-card', 'fields' => [
        'joined' => ['Joined', 'select', ['1' => 'Today', '7' => 'In the last week', '30' => 'In the last month']],
        'registered' => ['Registered between', 'date'], 'profile_for' => ['Profile created by', 'checks', $c['profile_for']]]],
];
$pageTitle = 'Search profiles'; $active = 'search'; $scripts = ['search.js'];
include __DIR__ . '/../components/header.php';
?>
<div class="mat-wrap mat-wide">
  <div class="mat-head">
    <div><span class="mat-eyebrow"><?= e($comm['name']) ?> community</span><h1>Search profiles</h1>
      <p><?= $lockedGender ? 'Showing ' . ($me['gender'] === 'Female' ? 'grooms' : 'brides') . ' from your community.' : 'Only approved profiles are shown.' ?></p></div>
    <?= plf_toggle($groups, $f) ?>
  </div>
  <div class="plf-layout mat-search">
    <?= '<div>' . plf_panel($groups, ['action' => 'search.php', 'values' => $f, 'noun' => 'profiles', 'title' => 'Filter Profiles', 'js' => true, 'community_id' => $cid]) . '</div>' ?>
    <section class="plf-results">
      <div class="mat-toolbar"><strong id="resultCount" aria-live="polite">Loading…</strong>
        <label>Sort <select id="sortBy" aria-label="Sort results"><?php foreach (['recent' => 'Newest first', 'age-asc' => 'Age: low to high', 'age-desc' => 'Age: high to low', 'location' => 'Location', 'education' => 'Education', 'profession' => 'Profession'] as $k => $t): ?><option value="<?= $k ?>"<?= $one('sort') === $k ? ' selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></label></div>
      <div id="activeFilters" hidden></div>
      <div class="mat-cards" id="results"></div>
      <div class="mat-pager" id="pager"></div>
    </section>
  </div>
</div>
<?php include __DIR__ . '/../components/footer.php'; ?>
