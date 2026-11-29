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
    return [$icon, $def[1], trim((string)($c['icon_image'] ?? ''))];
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
