<?php
/* One icon per community, shown the same way everywhere (community list, community pages, menus, header button, matrimony).
   Order of preference: the image the admin uploaded (communities.icon_image) -> the icon the admin chose (communities.icon)
   -> the default below. Defaults are Font Awesome icons that reflect each community's heritage; the admin can change any of them. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
if (defined('PL_COMMUNITY_ICONS')) return;

const PL_COMMUNITY_ICONS = [ // slug => [icon, colour]
    'agnikula-kshatriya' => ['fa-fire-flame-curved', '#e8590c'], 'aryavysya' => ['fa-scale-balanced', '#1261a8'], 'balija' => ['fa-store', '#0b7285'],
    'banjara' => ['fa-palette', '#d6336c'], 'bestha' => ['fa-fish', '#1c7ed6'], 'boya' => ['fa-feather-pointed', '#7048e8'], 'brahmin' => ['fa-book-open', '#f08c00'],
    'chakali' => ['fa-hand-holding-droplet', '#1098ad'], 'christian' => ['fa-cross', '#5f3dc4'], 'devanga' => ['fa-shirt', '#c2255c'], 'ediga' => ['fa-tree', '#2b8a3e'],
    'gavara' => ['fa-handshake', '#1971c2'], 'goud' => ['fa-leaf', '#37b24d'], 'jangam' => ['fa-hands-praying', '#e67700'], 'kamma' => ['fa-wheat-awn', '#d9480f'],
    'kammari' => ['fa-hammer', '#495057'], 'kamsali' => ['fa-ring', '#f59f00'], 'kanchari' => ['fa-bell', '#b08800'], 'kapu' => ['fa-tractor', '#2f9e44'],
    'koya' => ['fa-mountain-sun', '#5c940d'], 'kummari' => ['fa-jar', '#a0522d'], 'kuruma' => ['fa-paw', '#8d6e63'], 'madiga' => ['fa-drum', '#c92a2a'],
    'mala' => ['fa-landmark', '#364fc7'], 'medara' => ['fa-basket-shopping', '#66a80f'], 'mudiraj' => ['fa-flag', '#e03131'], 'munnuru-kapu' => ['fa-seedling', '#40c057'],
    'muslim' => ['fa-star-and-crescent', '#087f5b'], 'nai-brahmin' => ['fa-music', '#ae3ec9'], 'ontari' => ['fa-compass', '#0c8599'], 'padmashali' => ['fa-spa', '#e64980'],
    'pattusali' => ['fa-ribbon', '#be4bdb'], 'perika' => ['fa-box-open', '#a97b2f'], 'raju' => ['fa-horse', '#5c7cfa'], 'reddy' => ['fa-chess-rook', '#0b5394'],
    'settibalija' => ['fa-coins', '#f08c00'], 'telaga' => ['fa-shield-halved', '#1864ab'], 'turpu-kapu' => ['fa-sun', '#f59f00'], 'uppara' => ['fa-trowel', '#868e96'],
    'vaddera' => ['fa-mountain', '#6c757d'], 'vadrangi' => ['fa-ruler-combined', '#9c6644'], 'velama' => ['fa-crown', '#d4a017'], 'viswakarma' => ['fa-gears', '#3b5bdb'],
    'yadava' => ['fa-cow', '#74b816'], 'yerukala' => ['fa-feather', '#7950f2'],
];
/* icons the admin can pick from (the defaults plus a few general ones) */
function pl_comm_icon_choices(): array {
    $all = array_unique(array_merge(array_column(PL_COMMUNITY_ICONS, 0), ['fa-users', 'fa-people-group', 'fa-om', 'fa-dharmachakra', 'fa-place-of-worship', 'fa-house-chimney',
        'fa-globe', 'fa-heart', 'fa-star', 'fa-hand-holding-heart', 'fa-graduation-cap', 'fa-briefcase', 'fa-anchor', 'fa-gem', 'fa-crow', 'fa-dove', 'fa-sitemap']));
    sort($all);
    return $all;
}
/* [icon, colour, image] for a community row (only id/slug needed; icon columns are read when present) */
function pl_comm_icon_data(array $c): array {
    $slug = (string)($c['slug'] ?? '');
    $def = PL_COMMUNITY_ICONS[$slug] ?? ['fa-users', '#1261a8'];
    if (!array_key_exists('icon', $c) && (!empty($c['id']) || $slug !== '') && function_exists('db')) { // icon chosen / uploaded by the admin
        try { $st = db()->prepare(!empty($c['id']) ? 'SELECT icon, icon_image FROM communities WHERE id=?' : 'SELECT icon, icon_image FROM communities WHERE slug=?'); $st->execute([!empty($c['id']) ? (int)$c['id'] : $slug]); $c += ($st->fetch(PDO::FETCH_ASSOC) ?: []); } catch (Throwable $e) {}
    }
    $icon = preg_match('/^fa-[a-z0-9-]{2,40}$/', (string)($c['icon'] ?? '')) ? $c['icon'] : $def[0];
    $img = trim((string)($c['icon_image'] ?? ''));
    return [$icon, $def[1], $img !== '' && function_exists('pl_thumb') ? pl_thumb($img) : $img]; // icons are small, so the small copy is enough
}
/* HTML: $style 'badge' = coloured tile, 'inline' = small icon in the community colour (header button, labels) */
function pl_comm_icon(array $c, string $style = 'badge', string $extraClass = ''): string {
    [$icon, $color, $img] = pl_comm_icon_data($c);
    $name = htmlspecialchars((string)($c['name'] ?? 'Community'), ENT_QUOTES, 'UTF-8');
    if ($style === 'inline') return $img !== ''
        ? '<img class="pl-ci-img-inline ' . $extraClass . '" src="' . htmlspecialchars($img, ENT_QUOTES, 'UTF-8') . '" alt="" style="width:1.25em;height:1.25em;border-radius:50%;object-fit:cover;vertical-align:-.25em">'
        : '<i class="fa-solid ' . $icon . ' ' . $extraClass . '" style="color:' . $color . ';font-family:&quot;Font Awesome 6 Free&quot; !important;font-weight:900 !important;font-style:normal !important" aria-hidden="true"></i>';
    return '<span class="pl-ci ' . $extraClass . '" style="--ci:' . $color . '" title="' . $name . '" aria-hidden="true">'
        . ($img !== '' ? '<img src="' . htmlspecialchars($img, ENT_QUOTES, 'UTF-8') . '" alt="">' : '<i class="fa-solid ' . $icon . '"></i>') . '</span>';
}
/* shared style for the 'badge' look (printed once per page) */
function pl_comm_icon_css(): string {
    static $done = false; if ($done) return ''; $done = true;
    return '<style>.pl-ci{display:inline-flex;align-items:center;justify-content:center;width:56px;height:56px;border-radius:16px;background:var(--ci,#1261a8);color:#fff;font-size:24px;flex:none;box-shadow:0 8px 20px color-mix(in srgb,var(--ci,#1261a8) 30%,transparent);overflow:hidden}'
        . '.pl-ci i{font-family:"Font Awesome 6 Free"!important;font-weight:900!important;font-style:normal!important;line-height:1}.pl-ci img{width:100%;height:100%;object-fit:cover;background:#fff}.pl-ci.sm{width:36px;height:36px;border-radius:11px;font-size:16px}.pl-ci.xs{width:28px;height:28px;border-radius:9px;font-size:13px;box-shadow:none}</style>';
}

/* ---------- Every community's own look ---------- */

/* the community's uploaded gallery photos (Admin -> Communities), newest first */
function pl_comm_gallery(array $c): array {
    $g = json_decode((string)($c['gallery'] ?? ''), true);
    return array_values(array_filter(is_array($g) ? $g : [], fn($u) => is_string($u) && $u !== ''));
}

/* one picture for a community page: the community's own uploaded image, otherwise its identity panel
   (its own colour, icon and name - never a shared stock photo, so no two communities look the same) */
function pl_comm_visual(array $c, ?string $img, string $label = '', string $class = '', string $alt = ''): string {
    $name = htmlspecialchars((string)($c['name'] ?? 'Community'), ENT_QUOTES, 'UTF-8');
    if ($img) return '<img class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '" src="' . htmlspecialchars($img, ENT_QUOTES, 'UTF-8') . '" alt="' . ($alt !== '' ? htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') : $name . ' community') . '" loading="lazy">';
    [$icon, $color, $iconImg] = pl_comm_icon_data($c);
    $mark = $iconImg !== '' ? '<img src="' . htmlspecialchars($iconImg, ENT_QUOTES, 'UTF-8') . '" alt="">' : '<i class="fa-solid ' . $icon . '"></i>';
    return pl_comm_visual_css() . '<div class="pl-cv ' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '" style="--ci:' . $color . '" role="img" aria-label="' . $name . ' community">'
        . '<span class="pl-cv-bg" aria-hidden="true">' . str_repeat('<i class="fa-solid ' . $icon . '"></i>', 12) . '</span>'
        . '<span class="pl-cv-mark">' . $mark . '</span><b class="pl-cv-name">' . $name . '</b>'
        . ($label !== '' ? '<small class="pl-cv-label">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</small>' : '') . '</div>';
}
function pl_comm_visual_css(): string {
    static $done = false; if ($done) return ''; $done = true;
    return '<style>.pl-cv{position:relative;overflow:hidden;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;text-align:center;width:100%;height:100%;min-height:220px;border-radius:inherit;color:#fff;'
        . 'background:radial-gradient(circle at 20% 15%,color-mix(in srgb,var(--ci) 55%,#fff) 0,transparent 45%),linear-gradient(140deg,color-mix(in srgb,var(--ci) 88%,#fff),var(--ci) 45%,color-mix(in srgb,var(--ci) 70%,#001a33))}'
        . '.pl-cv-bg{position:absolute;inset:-20px;display:grid;grid-template-columns:repeat(4,1fr);gap:28px;padding:20px;opacity:.12;transform:rotate(-12deg);pointer-events:none;font-size:46px;place-items:center}'
        . '.pl-cv i{font-family:"Font Awesome 6 Free"!important;font-weight:900!important;font-style:normal!important}'
        . '.pl-cv-mark{position:relative;width:86px;height:86px;border-radius:26px;background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.35);display:grid;place-items:center;font-size:40px;box-shadow:0 14px 34px rgba(0,0,0,.18);backdrop-filter:blur(2px);overflow:hidden}'
        . '.pl-cv-mark img{width:100%;height:100%;object-fit:cover;background:#fff}'
        . '.pl-cv-name{position:relative;font:800 clamp(20px,2.4vw,28px)/1.15 Manrope,Inter,sans-serif;letter-spacing:-.01em;padding:0 16px}'
        . '.pl-cv-label{position:relative;font:700 11px Inter,sans-serif;letter-spacing:.16em;text-transform:uppercase;opacity:.85}'
        . '.pl-cv.sm .pl-cv-mark{width:58px;height:58px;font-size:26px;border-radius:18px}.pl-cv.sm .pl-cv-name{font-size:17px}.pl-cv.sm{min-height:140px}</style>';
}

/* the community's photo for a list card: the small copy when there is one, '' when the community has no photo */
function pl_comm_card_photo(array $c): string {
    foreach (['banner', 'about_banner', 'history_image'] as $col) {
        $u = trim((string)($c[$col] ?? ''));
        if ($u === '') continue;
        $small = str_replace('/images/communities/', '/images/communities/thumbs/', $u);
        return $small !== $u && is_file(dirname(__DIR__, 3) . $small) ? $small : $u;
    }
    return '';
}

/* credits for the free-licence community photos (communities-content.json) that the page is still showing;
   $only limits it to some photos, e.g. ['banner'] */
function pl_comm_photo_credits(array $c, array $only = []): array {
    static $all = null;
    $all ??= json_decode((string)@file_get_contents(__DIR__ . '/communities-content.json'), true) ?: [];
    $where = ['banner' => ['banner', 'Top photo'], 'about' => ['about_banner', 'About photo'], 'history' => ['history_image', 'History photo'], 'culture' => ['culture_image', 'Culture photo']];
    $out = [];
    foreach ($all[$c['slug'] ?? '']['photos'] ?? [] as $k => $p) {
        [$col, $label] = $where[$k] ?? ['', ''];
        if ($col === '' || empty($p['file']) || ($only && !in_array($k, $only, true))) continue;
        if (($c[$col] ?? '') === '/peoplelink/first/images/communities/' . $p['file'])
            $out[] = ['photo' => $k, 'label' => $label, 'author' => $p['author'] ?: 'Unknown', 'license' => $p['license'], 'license_url' => $p['license_url'] ?? '', 'source' => $p['source']];
    }
    return $out;
}

/* the credit line under a page: photographer (links to the photo's page) and licence (links to the licence);
   $labels: true = "Top photo" etc., false = no labels, or the page's own label for each photo, e.g. ['banner' => 'Top photo'] */
function pl_comm_photo_credits_html(array $c, array $only = [], $labels = true): string {
    $list = pl_comm_photo_credits($c, $only);
    if (!$list) return '';
    $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $a = ' target="_blank" rel="noopener" style="color:#475569"';
    $parts = [];
    foreach ($list as $p) {
        $label = is_array($labels) ? ($labels[$p['photo']] ?? $p['label']) : ($labels ? $p['label'] : '');
        $lic = $p['license_url'] !== '' ? '<a href="' . $h($p['license_url']) . '"' . $a . '>' . $h($p['license']) . '</a>' : $h($p['license']);
        $parts[] = ($label !== '' ? $h($label) . ': ' : '') . '<a href="' . $h($p['source']) . '"' . $a . '>' . $h($p['author']) . '</a>, ' . $lic;
    }
    return '<div style="max-width:1240px;margin:0 auto;padding:14px 20px 18px;font:12px/1.6 Inter,Arial,sans-serif;color:#64748b">'
        . (count($list) > 1 ? 'Photos' : 'Photo') . ' from Wikimedia Commons, resized for this page. ' . implode(' · ', $parts) . '</div>';
}
