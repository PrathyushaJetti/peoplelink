<?php
// Platform controls: modules switched off (everywhere or for one community) and maintenance mode.

pl_need_column('communities', 'modules_disabled', 'TEXT NULL');
$GLOBALS['PL_SETTINGS'] += [
    'app_name' => ['App / platform name', 'PeopleLink', 'text'],
    'app_logo' => ['Logo (login pages, admin, receipts, emails and the app)', '', 'image'],
    'support_email' => ['Support email shown to members', '', 'text'],
    'support_mobile' => ['Support mobile number shown to members', '', 'text'],
    'play_store_url' => ['Google Play link of the app (empty = "Coming soon" on both websites)', '', 'store:play.google.com'],
    'app_store_url' => ['Apple App Store link of the app (empty = "Coming soon" on both websites)', '', 'store:apps.apple.com'],
    'default_per_page' => ['Default items per page in lists (app)', 20, 'int'],
    'maintenance_mode' => ['Maintenance mode: members see a maintenance message (admins can still log in)', 0, 'bool'],
    'maintenance_message' => ['Maintenance message', 'PeopleLink is being updated. Please check back in a little while.', 'text'],
];

const PL_SITE_MODULES = PL_HOME_MODULES;

function pl_logo_url(): string {
    $u = trim((string)pl_setting('app_logo'));
    return $u !== '' ? $u : LOGO_URL . '?v=plc1';
}

/* where the "Download the app" buttons lead; '' until the app is in that store */
function pl_app_links(): array {
    return ['android' => trim((string)pl_setting('play_store_url')), 'ios' => trim((string)pl_setting('app_store_url'))];
}

const PL_MATRIMONY_ACTIONS = ['send_interest', 'respond_interest', 'withdraw_interest', 'contact_request', 'contact_respond', 'contact_cancel', 'contact_requests', 'package_details',
    'order_package', 'create_profile', 'update_profile', 'profile', 'search', 'saved', 'interests', 'save_preferences', 'upload_photos', 'delete_photo', 'set_primary_photo',
    'blocked_profiles', 'block_profile', 'profile_set_active', 'toggle_save', 'report_profile', 'packages', 'my_packages'];

function pl_modules_off(?int $cid): array {
    $off = array_filter(explode(',', (string)pl_setting('modules_disabled')));
    if ($cid) {
        static $byComm = [];
        $byComm[$cid] ??= array_filter(explode(',', (string)(rows('SELECT modules_disabled FROM communities WHERE id=?', [$cid])[0]['modules_disabled'] ?? '')));
        $off = array_merge($off, $byComm[$cid]);
    }
    return array_values(array_unique($off));
}

function pl_module_enabled(string $m, ?int $cid = null): bool { return !in_array($m, pl_modules_off($cid), true); }

function pl_action_module(string $a): ?string {
    if (in_array($a, PL_MATRIMONY_ACTIONS, true) || preg_match('/^(matrimony|mat)_/', $a)) return 'matrimony';
    foreach (['jobs' => '/^(jobs?|global_jobs?)_/', 'marketplace' => '/^(marketplace|mp)_/', 'directory' => '/^directory_/', 'events' => '/^events?_/', 'ads' => '/^ads?_/',
        'support' => '/^support_(?!request$)/', 'leadership' => '/^(community_leaders?|global_leaders?|leaders?)_/'] as $m => $re) if (preg_match($re, $a)) return $m;
    return null;
}

function pl_page_module(string $path): ?string {
    $p = '/' . ltrim(str_replace('\\', '/', $path), '/');
    $map = ['matrimony' => '~/module-4/Frontend/|/first/(community-matrimony|create-matrimony-profile|edit-matrimony-profile|express-interest|contact-access)\.php~',
        'jobs' => '~/first/job/|/first/global-jobs\.php~', 'marketplace' => '~/first/marketplace/|/first/[a-z]+-listings?(-form)?\.php~',
        'directory' => '~/first/bussiness/|/first/(professional-and-business-directory|business-profile-details)\.php~',
        'events' => '~/first/events-ads/(?!global-advertisements)|/first/(events-ads|event-details)\.php~', 'ads' => '~/first/events-ads/global-advertisements\.php~',
        'support' => '~/first/community/|/first/(education-funding|emergency-help)\.php~', 'leadership' => '~/first/(community|global)-leadership\.php~'];
    foreach ($map as $m => $re) if (preg_match($re, $p)) return $m;
    return null;
}

function pl_site_message(string $title, string $text, int $code): void {
    http_response_code($code);
    $support = trim((string)pl_setting('support_email')) ?: trim((string)pl_setting('support_mobile'));
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . htmlspecialchars($title) . '</title>'
        . '<style>body{font-family:Inter,Segoe UI,Arial,sans-serif;background:#f4f7fb;color:#10233f;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0;padding:20px}'
        . '.b{background:#fff;border:1px solid #e4e8ee;border-radius:18px;padding:34px;max-width:480px;text-align:center}h1{font-size:24px;margin:0 0 10px}p{color:#5b6b80;line-height:1.6}a{color:#1261a8;font-weight:600}</style></head>'
        . '<body><div class="b"><h1>' . htmlspecialchars($title) . '</h1><p>' . htmlspecialchars($text) . '</p>'
        . ($support !== '' ? '<p>Need help? ' . htmlspecialchars($support) . '</p>' : '') . ($code === 404 ? '<p><a href="/peoplelink/first/community-home.php">Back to Community Home</a></p>' : '') . '</div></body></html>';
    exit;
}

// website pages: maintenance mode and modules a community does not use
function pl_site_gate(): void {
    if (PHP_SAPI === 'cli') return;
    $script = (string)($_SERVER['SCRIPT_NAME'] ?? '');
    if (!preg_match('~/(first|module-4/Frontend)/~', $script)) return;
    $u = current_user();
    if (($u['role'] ?? '') === 'admin') return;
    if (pl_setting('maintenance_mode')) pl_site_message('We will be back soon', (string)pl_setting('maintenance_message'), 503);
    $m = pl_page_module($script);
    if ($m && !pl_module_enabled($m)) pl_site_message('Not available', PL_SITE_MODULES[$m] . ' is not available right now.', 404);
    if ($m && ($c = pl_resolve_community($u ? (int)$u['id'] : null)) && !pl_module_enabled($m, (int)$c['id']))
        pl_site_message('Not available', PL_SITE_MODULES[$m] . ' is not used in the ' . $c['name'] . ' community.', 404);
}

// app API: same rules; returns an error to send back, or null
function pl_api_gate(string $action, ?array $user, int $cid): ?array {
    if (($user['role'] ?? '') === 'admin') return null;
    if (pl_setting('maintenance_mode') && !in_array($action, ['session', 'login', 'logout', 'app_config'], true))
        return ['error' => (string)pl_setting('maintenance_message'), 'code' => 'MAINTENANCE', '_code' => 503];
    $m = pl_action_module($action);
    if ($m && !pl_module_enabled($m, $cid ?: null)) return ['error' => PL_SITE_MODULES[$m] . ' is not available' . ($cid ? ' in your community.' : '.'), 'code' => 'MODULE_DISABLED', 'module' => $m, '_code' => 403];
    return null;
}
