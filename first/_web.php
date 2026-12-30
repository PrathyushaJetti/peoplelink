<?php
// Shared loader for the website module pages (Jobs, Marketplace, Directory, Events/Ads, Support, Leadership, Near Me).
// Pages call the SAME backend actions as the mobile app API (matrimoney/api.php), in-process, so rules live in one place.
$GLOBALS['ROOT'] = $GLOBALS['ROOT'] ?? '';
require_once dirname(__DIR__) . '/matrimoney/includes/bridge.php';
require_once dirname(__DIR__) . '/matrimoney/includes/actions.php';
pl_ensure_schema();
pl_ads_daily(); // once a day: finished events and ads are switched off and cleaned up

$webUser = current_user();
$webUid  = $webUser ? (int)$webUser['id'] : null;
pl_registration_gate($webUser ?? null); // one-time registration fee
$webComm = pl_resolve_community($webUid);
$webCid  = $webComm ? (int)$webComm['id'] : 0;

if (!function_exists('h')) { function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); } }

/* Run a backend action with the given parameters and return its result array (never exits). */
function web_call(string $action, array $params = [], bool $post = false): array {
    $def = $GLOBALS['PL_ACTIONS'][$action] ?? null;
    if (!$def) return ['error' => 'Unknown action.'];
    global $webUser, $webUid, $webCid, $webComm;
    if (!$def['public'] && !$webUser) return ['error' => 'Please login to continue.', 'login' => true];
    $save = [$_GET, $_POST, $_REQUEST];
    if ($post) { $_POST = $params + $_POST; } else { $_GET = $params; }
    $_REQUEST = $params + ($post ? $_POST : $_GET);
    try {
        $r = ($def['fn'])(['user' => $webUser, 'uid' => $webUid, 'cid' => $webCid, 'comm' => $webComm]);
        if ($post && $def['write'] && $webUid && empty($r['error'])) pl_master_learn($_POST + $params, (int)$webCid, (int)$webUid); // enter once, reuse everywhere
    } catch (Throwable $e) {
        error_log('PL WEB ' . $action . ': ' . $e->getMessage());
        $r = ['error' => 'Something went wrong. Please try again.'];
    }
    [$_GET, $_POST, $_REQUEST] = $save;
    unset($r['_code']);
    return $r;
}

/* Send visitors to login (and back here afterwards). */
function web_require_login(): void {
    global $webUser;
    if ($webUser) return;
    // the login page links to sign-up for new visitors; both return here afterwards
    header('Location: ' . DASHBOARD_URL . 'login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/peoplelink/first/'));
    exit;
}

/* Every service needs a login. Marketplace browsing stays open (seller details after login), and so does a single advertisement opened from the homepage banner. */
function web_guard_services(): void {
    $p = (string)parse_url($_SERVER['SCRIPT_NAME'] ?? '', PHP_URL_PATH);
    if (str_ends_with($p, '/events-ads/event-ad-details.php') && in_array($_GET['type'] ?? '', ['ad', 'advertisement'], true)) return; // homepage banner
    if (preg_match('#/first/(job|events-ads|community|near-me|bussiness|family-tree|m-f-registration)/#', $p)
        || preg_match('#/first/(professional-and-business-directory|community-leadership|global-leadership)\.php$#', $p)) web_require_login();
}
web_guard_services();

/* Members must have picked a community for community-scoped pages. */
function web_require_community(): void {
    global $webCid;
    if ($webCid) return;
    header('Location: /peoplelink/first/community-page.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    exit;
}

/* Handle a POSTed form: check CSRF, run the action, flash the result, redirect (Post/Redirect/Get). */
function web_post(string $action, string $back, ?string $okTo = null): void {
    if (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) { flash('Your session expired. Please try again.', 'error'); header('Location: ' . $back); exit; }
    $r = web_call($action, [], true);
    if (!empty($r['login'])) web_require_login();
    flash(empty($r['error']) ? ($r['message'] ?? 'Saved.') : $r['error'], empty($r['error']) ? 'success' : 'error');
    header('Location: ' . (empty($r['error']) && $okTo ? str_replace('{id}', (string)($r['id'] ?? $r['item']['id'] ?? ''), $okTo) : $back));
    exit;
}

/* Flash message box (success / error) for the top of a page. */
function web_flash_html(): string {
    $f = flash();
    if (!$f) return '';
    [$msg, $type] = $f;
    $err = $type === 'error';
    return '<link rel="stylesheet" href="/peoplelink/first/css/pl-live.css?v=1"><div role="status" class="plv-flash ' . ($err ? 'is-error' : 'is-success') . '"><i class="fa-solid ' . ($err ? 'fa-circle-exclamation' : 'fa-circle-check') . '"></i><span>' . h($msg) . '</span></div>';
}

/* <script> tags that give page JavaScript the API address, CSRF token and login state (used by first/js/pl-api.js). */
function web_js_boot(): string {
    global $webUser;
    $cfg = ['api' => DASHBOARD_URL . 'api.php', 'csrf' => csrf_token(), 'loggedIn' => (bool)$webUser,
        'loginUrl' => DASHBOARD_URL . 'login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/peoplelink/first/')];
    return '<script>window.PL_WEB=' . json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) . ';</script>'
        . '<script src="/peoplelink/first/js/pl-api.js?v=1"></script>'
        . '<link rel="stylesheet" href="/peoplelink/first/css/pl-live.css?v=1">';
}

/* Context array the backend actions expect. */
function web_ctx(): array { global $webUser, $webUid, $webCid, $webComm; return ['user' => $webUser, 'uid' => $webUid, 'cid' => $webCid, 'comm' => $webComm]; }

/* What the owner reads before an event or ad is deleted. */
function web_delete_note(bool $event, int $registered, bool $paid, bool $over = false): string {
    return ($event ? 'The event, its photos, videos, registrations and enquiries' : 'The advertisement, its photos, videos and enquiries') . ' will be permanently deleted. This cannot be undone.'
        . ($event && $registered && !$over ? ' ' . ($registered === 1 ? '1 registered member' : $registered . ' registered members') . ' will be told that it is cancelled.' : '')
        . ($paid ? ' Fees already paid follow the refund policy.' : '');
}

/* A job from the backend (pl_job_out) in the field names the job page designs use. */
function web_job_card(array $j): array {
    $loc = (string)($j['location'] ?? ''); // add city / state only when the location text does not already have them
    foreach ([$j['city'] ?? '', $j['state'] ?? ''] as $p) if ($p !== '' && stripos($loc, $p) === false) $loc .= ($loc !== '' ? ', ' : '') . $p;
    return array_merge($j, [
        'title' => $j['job_title'] ?? '', 'company' => $j['company_name'] ?? '',
        'location' => $loc !== '' ? $loc : ($j['work_mode'] === 'Remote' ? 'Remote' : 'Location not specified'),
        'job_type' => $j['employment_type'] ?? '', 'posted' => substr((string)($j['created_at'] ?? ''), 0, 10),
        'scope' => !empty($j['is_global']) ? 'global' : 'community', 'community' => $j['community_name'] ?? '',
    ]);
}

/* Rupees: 4500000 -> ₹45,00,000 (Indian grouping) */
function web_inr($n): string {
    if ($n === null || $n === '') return '';
    $n = (string)(int)round((float)$n); $last3 = substr($n, -3); $rest = substr($n, 0, -3);
    if ($rest !== '') $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) . ',';
    return '₹' . $rest . $last3;
}

/* A marketplace listing (pl_ent_out) with the extra fields the marketplace designs use. */
function web_mp_card(array $m): array {
    $loc = trim(implode(', ', array_filter([$m['location'] ?? '', $m['city'] ?? '', $m['state'] ?? ''])), ', ');
    $price = $m['price'] !== null && $m['price'] !== '' ? web_inr($m['price']) . (($m['listing_type'] ?? '') === 'Rent' ? ' / month' : '') : 'Price on request';
    return array_merge($m, [
        'price_text' => $price, 'location_text' => $loc !== '' ? $loc : 'Location not specified',
        'image' => $m['cover'] ?? null, 'posted' => substr((string)($m['created_at'] ?? ''), 0, 10),
        'category_text' => $m['subcategory_name'] ?? $m['category_name'] ?? '',
    ]);
}

/* A directory profile (professional / business) with the fields the directory designs use. */
function web_dir_card(array $d): array {
    $biz = ($d['profile_type'] ?? '') === 'Business';
    $loc = trim(implode(', ', array_filter([$d['area'] ?? '', $d['city'] ?? '', $d['state'] ?? ''])), ', ');
    $title = $biz ? ($d['business_name'] ?: $d['name']) : $d['name'];
    $ini = strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim(preg_replace('/^(dr|mr|mrs|ms)\.?\s+/i', '', (string)$title))), 0, 2))));
    return array_merge($d, [
        'is_business' => $biz, 'title' => $title, 'subtitle' => $biz ? $d['name'] : ($d['business_name'] ?? ''),
        'location_text' => $loc !== '' ? $loc : 'Location not specified', 'initials' => $ini ?: 'PL',
        'image' => $d['logo'] ?? $d['cover'] ?? null, 'category_text' => $d['subcategory_name'] ?? $d['category_name'] ?? '',
        'services_list' => array_values(array_filter(array_map('trim', preg_split('/[,\n]+/', (string)($d['services'] ?? ''))))),
        'url' => '/peoplelink/first/bussiness/professional-business-profile-details.php?id=' . (int)$d['id'],
    ]);
}

/* Icon for a directory category: the admin's Font Awesome icon, or one picked from the name. */
function web_dir_cat_icon(array $c): string {
    if (!empty($c['icon']) && preg_match('/^fa-[a-z0-9-]+$/', $c['icon'])) return 'fa-solid ' . $c['icon'];
    $n = strtolower($c['name']);
    foreach (['health|doctor|medic|clinic' => 'bi bi-heart-pulse', 'legal|law' => 'bi bi-bank', 'financ|\bca\b|account|tax' => 'bi bi-calculator', 'it |tech|software|digital' => 'bi bi-laptop',
        'educat|teach|school|tutor' => 'bi bi-mortarboard', 'interior|design' => 'bi bi-palette', 'real estate|property' => 'bi bi-house-door', 'manufactur|factory' => 'bi bi-gear',
        'consult' => 'bi bi-briefcase', 'market' => 'bi bi-megaphone', 'construct|engineer|architect' => 'bi bi-building', 'beauty|wellness|salon' => 'bi bi-flower1',
        'event|wedding' => 'bi bi-calendar-event', 'home|repair|plumb|electric' => 'bi bi-tools', 'retail|shop|store' => 'bi bi-shop', 'food|restaurant|hotel|catering' => 'bi bi-cup-hot',
        'travel|tour' => 'bi bi-airplane'] as $re => $ic) if (preg_match('/' . $re . '/', $n . ' ')) return $ic;
    return 'bi bi-grid';
}

/* Up-to-N latest listings of a registry module visible to the viewer (marketplace, directory, events ...). */
function web_ent_list(string $key, array $filters = [], int $per = 12, int $page = 1): array {
    global $webCid, $webUid;
    return pl_ent_list(pl_entity($key), $webCid, $filters, $webUid, $page, $per);
}

function web_csrf_field(): string { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }

/* Page links that keep the current filters. */
function web_qs(array $change): string { $q = array_merge($_GET, $change); return '?' . http_build_query(array_filter($q, fn($v) => $v !== '' && $v !== null)); }

function web_ago(?string $dt): string {
    if (!$dt) return '';
    $d = time() - strtotime($dt);
    if ($d < 3600) return max(1, (int)($d / 60)) . ' min ago';
    if ($d < 86400) return (int)($d / 3600) . ' hours ago';
    if ($d < 86400 * 30) return (int)($d / 86400) . ' days ago';
    return date('d M Y', strtotime($dt));
}

/* An event (pl_ent_out) with the fields the events designs use. */
function web_event_card(array $e): array {
    $loc = trim(implode(', ', array_filter([$e['venue'] ?? '', $e['city'] ?? ''])), ', ');
    $d = strtotime((string)($e['event_date'] ?? '')) ?: time();
    $t = $e['start_time'] ? date('g:i A', strtotime($e['start_time'])) . ($e['end_time'] ? ' – ' . date('g:i A', strtotime($e['end_time'])) : ' onwards') : 'Time to be announced';
    $last = max(date('Y-m-d', $d), (string)($e['end_date'] ?? '')); $past = $last < date('Y-m-d');
    $fallback = ['community-meetup', 'business-workshop', 'cultural-gathering', 'networking', 'career-workshop', 'community-meet'];
    return array_merge($e, [
        'type' => 'event', 'url' => '/peoplelink/first/events-ads/event-ad-details.php?type=event&id=' . (int)$e['id'],
        'image' => $e['image'] ?? $e['cover'] ?? null ?: '/peoplelink/first/events-ads/images/events/' . $fallback[$e['id'] % 6] . '.jpg',
        'category_text' => $e['category_name'] ?? 'Event', 'location_text' => $loc !== '' ? $loc : 'Venue to be announced',
        'day' => date('d', $d), 'mon' => strtoupper(date('M', $d)), 'date_text' => $last > date('Y-m-d', $d) ? date('d M', $d) . ' – ' . date('d M Y', strtotime($last)) : date('D, d M Y', $d), 'time_text' => $t,
        'status_text' => $past ? 'Completed' : (date('Y-m-d', $d) === date('Y-m-d') ? 'Today' : (date('Y-m-d', $d) < date('Y-m-d') ? 'Ongoing' : 'Upcoming')), 'past' => $past,
        'scope_text' => ($e['visibility_type'] ?? '') === 'global' ? 'Open to all communities' : ($e['community_name'] ?? 'Community event'),
    ]);
}

/* An advertisement (pl_ent_out) with the fields the ads designs use. */
function web_ad_card(array $a): array {
    $fallback = ['home-services', 'local-business', 'catering-offer', 'web-design'];
    return array_merge($a, [
        'type' => 'advertisement', 'url' => '/peoplelink/first/events-ads/event-ad-details.php?type=ad&id=' . (int)$a['id'],
        'image' => $a['banner'] ?: '/peoplelink/first/events-ads/images/advertisements/' . $fallback[$a['id'] % 4] . '.jpg',
        'category_text' => ($a['category_name'] ?? '') ?: ($a['placement'] ?: 'Advertisement'), 'posted' => $a['created_at'] ? date('d M Y', strtotime($a['created_at'])) : '',
        'scope_text' => ($a['visibility_type'] ?? '') === 'global' ? 'All communities' : ($a['community_name'] ?? 'Community'),
        'valid_text' => $a['end_date'] ? 'Valid till ' . date('d M Y', strtotime($a['end_date'])) : '',
    ]);
}
