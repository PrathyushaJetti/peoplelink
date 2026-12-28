<?php
// Directory Search Results (live: directory backend). Advanced filters on the server - listing type, category,
// sub-category, State > District > Mandal > Village, city, qualification, specialization, designation, experience, date ...
require_once dirname(__DIR__) . '/_web.php';
require_once dirname(__DIR__) . '/_filters.php';
$g = fn($k) => trim((string)($_GET[$k] ?? ''));
// older links (search page, home page) still work: type / listing_type, location, experience
if (!isset($_GET['profile_type']) && ($t = ucfirst(strtolower($g('type') ?: $g('listing_type')))) && in_array($t, ['Professional', 'Business'], true)) $_GET['profile_type'] = $t;
if ($g('experience') !== '' && !isset($_GET['experience_min'])) $_GET['experience_min'] = (int)$g('experience');
unset($_GET['type'], $_GET['listing_type'], $_GET['experience']);
$drAction = '/peoplelink/first/bussiness/professional-and-business-directory-search-results.php';
$drCats = pl_categories('directory');
$drTop = []; $drSubs = [];
foreach ($drCats as $c) { if (empty($c['parent_id'])) $drTop[(int)$c['id']] = $c['name']; }
$drCat = $g('category');
if ($drCat !== '' && !ctype_digit($drCat)) { foreach ($drTop as $id => $n) if (strcasecmp($n, $drCat) === 0 || pl_slugify($n) === pl_slugify($drCat)) { $drCat = (string)$id; break; } }
if ($drCat !== '') $_GET['category'] = $drCat;
foreach ($drCats as $c) if ($drCat === '' || (int)$c['id'] === (int)$drCat) foreach ($c['subcategories'] as $s) $drSubs[(int)$s['id']] = ($drCat === '' ? $c['name'] . ' › ' : '') . $s['name'];
if ($g('subcategory') !== '' && !isset($drSubs[(int)$g('subcategory')])) unset($_GET['subcategory']); // a sub-category of another category
$drGroups = [
    ['title' => 'Listing', 'icon' => 'fa-layer-group', 'fields' => [
        'profile_type' => ['Profile type', 'select', ['Professional' => 'Professionals', 'Business' => 'Businesses']],
        'category' => ['Business category', 'select', $drTop, '', 'reload'],
        'subcategory' => ['Sub-category', 'select', $drSubs],
        'services', 'industry',
        'business_type' => ['Business type', 'text', 'off', 'e.g. Retail, Manufacturer'],
        'verified' => ['Verification', 'select', ['1' => 'Verified only']],
    ]],
    ['title' => 'Location', 'icon' => 'fa-location-dot', 'fields' => ['state', 'district', 'mandal', 'village', 'city', 'area', 'pincode']],
    ['title' => 'Education & Experience', 'icon' => 'fa-graduation-cap', 'fields' => ['education_level', 'qualification', 'specialization', 'occupation', 'designation', 'company' => ['Company / Business name', 'text', 'company', 'Any company'], 'experience']],
    ['title' => 'More', 'icon' => 'fa-ellipsis', 'fields' => ['registered', 'with_photo']],
];
$drSort = ['recent' => 'recent', 'name' => 'name'][$g('sort')] ?? '';
$drPage = max(1, (int)$g('page'));
$drQ = trim($g('keyword') . ' ' . $g('name'));
$drFilters = array_filter(['q' => $drQ, 'category' => $g('category'), 'subcategory' => $g('subcategory'), 'profile_type' => $g('profile_type'), 'sort' => $drSort], fn($v) => $v !== '');
$drArgs = [];
$drExtra = preg_replace('/^ AND /', '', pl_flt_sql(pl_flt_directory(), $_GET, $drArgs)) ?: null;
$drLoc = $g('location');
if ($drLoc !== '') { $drExtra = ($drExtra ? "$drExtra AND " : '') . '(t.city LIKE ? OR t.area LIKE ? OR t.state LIKE ? OR t.pincode LIKE ?)'; array_push($drArgs, ...array_fill(0, 4, '%' . addcslashes($drLoc, '%_\\') . '%')); }
$drRes = pl_ent_list(pl_entity('directory'), $webCid, $drFilters, $webUid, $drPage, 20, $drExtra, $drArgs);
plf_count_reply((int)$drRes['total']);
$drItems = array_map('web_dir_card', $drRes['items']);
$drTotal = (int)$drRes['total'];
$drKeep = ['keyword', 'name', 'location', 'sort'];
include 'header.php'; ?>
<style>
@media (min-width: 961px) { .pl-results-layout { grid-template-columns: 320px minmax(0, 1fr) !important; } }
@media (max-width: 960px) { .pl-results-layout { grid-template-columns: 1fr !important; } .pl-results-sidebar { grid-template-columns: 1fr !important; order: 2; } }
.pl-results-type-tabs a { display: inline-flex; align-items: center; gap: 8px; padding: 9px 13px; color: #637a90; border-radius: 7px; font-size: 12px; font-weight: 800; flex: 0 0 auto; }
.pl-results-type-tabs a span { display: inline-grid; place-items: center; min-width: 20px; height: 20px; padding: 0 5px; color: #fff; background: var(--pl-blue, #1261a8); border-radius: 20px; font-size: 10px; }
.pl-results-type-tabs a.is-active, .pl-results-type-tabs a:hover { color: var(--pl-blue, #1261a8); background: #fff; box-shadow: 0 2px 8px rgba(22,57,90,.07); }
.pl-results-type-tabs a { text-decoration: none; }
.dr-tools { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
.pl-results-empty[hidden] { display: none; }
</style>

<main class="pl-directory-results-page">
    <!-- Hero / Search -->
    <section class="pl-results-hero">
        <div class="pl-results-container">
            <div class="pl-results-hero-copy">
                <span class="pl-results-eyebrow">
                    <i class="bi bi-people-fill" aria-hidden="true"></i>
                    PEOPLELINK DIRECTORY
                </span>
                <h1>Professional &amp; Business Directory</h1>
                <p>Search by name, profession and place, in any city. For what is close to you right now, use <a href="../near-me/near-me.php" style="color:inherit;font-weight:700;text-decoration:underline">Near Me</a>.</p>
            </div>

            <form class="pl-results-search" action="professional-and-business-directory-search-results.php" method="get">
                <label class="pl-results-search-field">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <span class="visually-hidden">Search keyword</span>
                    <input type="search" name="keyword" value="<?= h($g('keyword')) ?>" placeholder="Name, service or keyword">
                </label>

                <label class="pl-results-search-field">
                    <i class="bi bi-grid" aria-hidden="true"></i>
                    <span class="visually-hidden">Category</span>
                    <input type="text" name="category" value="<?= h($drTop[(int)$g('category')] ?? '') ?>" placeholder="Category">
                </label>

                <label class="pl-results-search-field">
                    <i class="bi bi-geo-alt" aria-hidden="true"></i>
                    <span class="visually-hidden">Location</span>
                    <input type="text" name="location" value="<?= h($drLoc) ?>" placeholder="City or location" data-master="city">
                </label>

                <button class="pl-results-search-button" type="submit">
                    <i class="bi bi-search" aria-hidden="true"></i> Search
                </button>
            </form>
        </div>
    </section>

    <!-- Results -->
    <section class="pl-results-content">
        <div class="pl-results-container">
            <div class="pl-results-heading-row">
                <div>
                    <div class="pl-results-breadcrumb">
                        <a href="../community-home.php">Home</a>
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        <span>Directory Listings</span>
                    </div>
                    <h2>Directory Listings</h2>
                    <p class="pl-results-subtitle">Professionals and businesses of your community, in every city.</p>
                </div>

                <a class="pl-results-edit-button" href="#plfPanel" data-plf-open="plfPanel">
                    <i class="bi bi-sliders" aria-hidden="true"></i> Edit Filters
                </a>
            </div>

            <div class="pl-results-summary">
                <div class="pl-results-count">
                    <span class="pl-results-count-icon"><i class="bi bi-card-list" aria-hidden="true"></i></span>
                    <div>
                        <strong><span id="plResultsCount"><?= number_format($drTotal) ?></span> Listing<?= $drTotal === 1 ? '' : 's' ?> Found</strong>
                        <span>Browse listings matching your interests and location.</span>
                    </div>
                </div>

                <div class="dr-tools">
                    <?= plf_toggle($drGroups) ?>
                    <label class="pl-results-sort">
                    <span>Sort by</span>
                    <select id="plResultsSortLinks" aria-label="Sort listings" onchange="location.href=this.value">
                        <option value="<?= h(plf_url($drAction, $_GET, ['sort' => null])) ?>">Most Relevant</option>
                        <option value="<?= h(plf_url($drAction, $_GET, ['sort' => 'recent'])) ?>"<?= $drSort === 'recent' ? ' selected' : '' ?>>Recently Added</option>
                        <option value="<?= h(plf_url($drAction, $_GET, ['sort' => 'name'])) ?>"<?= $drSort === 'name' ? ' selected' : '' ?>>Name A–Z</option>
                    </select>
                </label>
                </div>
            </div>

            <div class="pl-results-layout">
                <!-- Sidebar Filters -->
                <aside class="pl-results-sidebar" aria-label="Directory filters">
                    <?= plf_panel($drGroups, ['action' => $drAction, 'total' => $drTotal, 'noun' => 'listings', 'keep' => $drKeep, 'community_id' => $webCid, 'title' => 'Refine Results']) ?>

                    <div class="pl-results-help-card">
                        <span class="pl-results-help-icon"><i class="bi bi-person-plus" aria-hidden="true"></i></span>
                        <h3>Grow your network</h3>
                        <p>Help your community discover your professional skills or business.</p>
                        <a href="submit-professional-business-listing.php">Create a Listing <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                    </div>
                </aside>

                <!-- Listing Results -->
                <div class="pl-results-main">
                    <div class="pl-results-type-tabs" role="group" aria-label="Listing type">
                        <?php foreach (['' => 'All Listings', 'Professional' => 'Professionals', 'Business' => 'Businesses'] as $tv => $tl): $on = $g('profile_type') === $tv; ?>
                        <a class="<?= $on ? 'is-active' : '' ?>" href="<?= h(plf_url($drAction, $_GET, ['profile_type' => $tv ?: null])) ?>"><?= $tl ?><?= $on ? ' <span>' . number_format($drTotal) . '</span>' : '' ?></a>
                        <?php endforeach; ?>
                    </div>
                    <?= plf_chips($drGroups, $drAction, $_GET, $drKeep) ?>

                    <div class="pl-results-list" id="plResultsList">
            <?php foreach ($drItems as $d): ?>
            <article class="pl-directory-card" data-type="<?= $d['is_business'] ? 'business' : 'professional' ?>" data-category="<?= h($d['category_name']) ?>" data-location="<?= h($d['location_text']) ?>" data-community="<?= h($d['community_name'] ?? '') ?>" data-name="<?= h($d['title']) ?>" data-date="<?= h(substr($d['created_at'], 0, 10)) ?>" data-distance="">
                <div class="pl-directory-card-avatar<?= $d['is_business'] ? ' is-business' : '' ?>"><span><?php if ($d['image']): ?><img src="<?= h($d['image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:inherit"><?php elseif ($d['is_business']): ?><i class="bi bi-building" aria-hidden="true"></i><?php else: ?><?= h($d['initials']) ?><?php endif; ?></span><span class="pl-directory-type-mark"><i class="bi <?= $d['is_business'] ? 'bi-building' : 'bi-person-badge' ?>" aria-hidden="true"></i></span></div>
                <div class="pl-directory-card-body">
                    <div class="pl-directory-card-topline"><span class="pl-directory-category"><?= h($d['category_text']) ?></span><button class="pl-directory-save" type="button" data-live="1" data-save-id="<?= (int)$d['id'] ?>" data-saved="<?= !empty($d['saved']) ? '1' : '0' ?>" aria-pressed="<?= !empty($d['saved']) ? 'true' : 'false' ?>"><i class="bi <?= !empty($d['saved']) ? 'bi-bookmark-check-fill' : 'bi-bookmark' ?>" aria-hidden="true"></i><span><?= !empty($d['saved']) ? 'Saved' : 'Save' ?></span></button></div>
                    <h3><?= h($d['title']) ?><?php if (!empty($d['is_verified'])): ?> <span class="pl-badge-verified" title="Verified by the PeopleLink admin"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> Verified</span><?php endif; ?></h3>
                    <p class="pl-directory-specialization"><?= h(implode(', ', array_slice($d['services_list'], 0, 3)) ?: ($d['qualification'] ?? '')) ?></p>
                    <div class="pl-directory-meta"><span><i class="bi bi-geo-alt" aria-hidden="true"></i><?= h($d['location_text']) ?></span><?php if (!empty($d['experience_years'])): ?><span><i class="bi bi-award" aria-hidden="true"></i><?= (int)$d['experience_years'] ?> years <?= $d['is_business'] ? 'in business' : 'of experience' ?></span><?php endif; ?></div>
                    <p class="pl-directory-description"><?= h(mb_strimwidth((string)$d['description'], 0, 150, '…')) ?></p>
                    <?php if (!empty($d['community_name'])): ?><div class="pl-directory-community"><i class="bi bi-people" aria-hidden="true"></i> <?= h($d['community_name']) ?> Community</div><?php endif; ?>
                    <div class="pl-directory-card-actions"><a class="pl-directory-view" href="professional-business-profile-details.php?id=<?= (int)$d['id'] ?>">View Profile <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a><a class="pl-directory-contact" href="enquiry-contact.php?id=<?= (int)$d['id'] ?>"><i class="bi bi-chat-dots" aria-hidden="true"></i> Contact / Enquire</a><?php
                        $cTel = preg_replace('/[^\d+]/', '', (string)($d['phone'] ?? '')); $cWa = preg_replace('/\D/', '', (string)($d['whatsapp'] ?? '')); if (strlen($cWa) === 10) $cWa = '91' . $cWa;
                        if ($cTel && empty($d['is_own'])): ?><a class="pl-directory-contact" href="tel:<?= h($cTel) ?>"><i class="bi bi-telephone" aria-hidden="true"></i> Call</a><?php endif;
                        if ($cWa && empty($d['is_own'])): ?><a class="pl-directory-contact" href="https://wa.me/<?= h($cWa) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i> WhatsApp</a><?php endif; ?></div>
                </div>
            </article>
            <?php endforeach; ?>
                    </div>

                    <div class="pl-results-empty" id="plResultsEmpty"<?= $drItems ? ' hidden' : '' ?>>
                        <span class="pl-results-empty-icon"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <h3>No matching professionals or businesses found.</h3>
                        <p>Try changing your keyword, category or location, or clear your filters to explore all listings.</p>
                        <div class="pl-results-empty-actions">
                            <button class="pl-directory-view" type="button" data-plf-open="plfPanel"><i class="bi bi-sliders" aria-hidden="true"></i> Modify Filters</button>
                            <a class="pl-directory-contact" href="<?= h($drAction) ?>">View All Listings</a>
                        </div>
                    </div>

                    <?= plf_pager($drAction, $drPage, (int)$drRes['total_pages']) ?>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
