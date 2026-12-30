<?php
// Marketplace Search Results (live: marketplace backend). Advanced filters on the server - category, sub-category,
// listing type, condition, price range, negotiable, State / City / Area / Pincode, posted date; Apply / Clear / Reset, chips, count.
require_once dirname(__DIR__) . '/_web.php';
require_once dirname(__DIR__) . '/_filters.php';
$g = fn($k) => trim((string)($_GET[$k] ?? ''));
// older links (search page, home page): condition, min_price / max_price, listing_name
if ($g('condition') !== '' && !isset($_GET['item_condition'])) $_GET['item_condition'] = [$g('condition')];
if ($g('min_price') !== '' && !isset($_GET['price_min'])) $_GET['price_min'] = $g('min_price');
if ($g('max_price') !== '' && !isset($_GET['price_max'])) $_GET['price_max'] = $g('max_price');
if ($g('listing_name') !== '' && $g('keyword') === '') $_GET['keyword'] = $g('listing_name');
unset($_GET['condition'], $_GET['min_price'], $_GET['max_price'], $_GET['listing_name']);
$mrAction = '/peoplelink/first/marketplace/marketplace-search-results.php';
$mrCats = pl_categories('marketplace'); $mrTop = []; $mrSubs = [];
foreach ($mrCats as $c) if (empty($c['parent_id'])) $mrTop[(int)$c['id']] = $c['name'];
$mrCat = $g('category');
if ($mrCat !== '' && !ctype_digit($mrCat)) { // a category name from the home page ("Cars", "Furniture")
    foreach ($mrTop as $id => $n) if (strcasecmp($n, $mrCat) === 0 || pl_slugify($n) === pl_slugify($mrCat) || stripos($n, $mrCat) === 0) { $mrCat = (string)$id; break; }
}
if ($mrCat !== '' && isset($mrTop[(int)$mrCat])) $_GET['category'] = $mrCat; else { unset($_GET['category']); $mrCat = ''; }
foreach ($mrCats as $c) if ($mrCat === '' || (int)$c['id'] === (int)$mrCat) foreach ($c['subcategories'] as $s) $mrSubs[(int)$s['id']] = ($mrCat === '' ? $c['name'] . ' › ' : '') . $s['name'];
if ($g('subcategory') !== '' && !isset($mrSubs[(int)$g('subcategory')])) unset($_GET['subcategory']);
// the fields of the chosen category (Cars: brand, fuel ...), set in Admin > Marketplace > Category Fields
$mrMore = pl_flt_mp_category((int)$mrCat, (int)$g('subcategory')); $mrOwn = [];
foreach (pl_mp_fields((int)$mrCat, (int)$g('subcategory')) as $x) if (isset($mrMore['x_' . $x['key']])) $mrOwn['x_' . $x['key']] = $x['type'] === 'number' ? [$x['label'], 'range', [0, null]] : ($x['options'] ? [$x['label'], 'checks', $x['options']] : [$x['label'], 'text', 'off', 'Any']);
$mrGroups = [
    ['title' => 'Listing', 'icon' => 'fa-layer-group', 'fields' => [
        'category' => ['Category', 'select', $mrTop, '', 'reload'],
        'subcategory' => ['Sub-category', 'select', $mrSubs],
        'listing_type' => ['Listing type', 'checks', array_values(pl_opts(pl_entity('mp_listing')['fields']['listing_type']))],
        'item_condition' => ['Condition', 'checks', array_values(pl_opts(pl_entity('mp_listing')['fields']['item_condition']))],
        'community' => ['Seller\'s community', 'text', 'community', 'Any community'],
        'with_photo',
    ]],
    ['title' => ($mrTop[(int)$mrCat] ?? '') . ' details', 'icon' => 'fa-list-check', 'fields' => $mrOwn, 'open' => 1],
    ['title' => 'Price', 'icon' => 'fa-indian-rupee-sign', 'fields' => ['price', 'negotiable']],
    ['title' => 'Location', 'icon' => 'fa-location-dot', 'fields' => ['state', 'district', 'mandal', 'village', 'city', 'area', 'pincode']],
    ['title' => 'Posted', 'icon' => 'fa-calendar-days', 'fields' => [
        'posted_within' => ['Posted within', 'select', ['today' => 'Today', '3days' => 'Last 3 days', '7days' => 'Last 7 days', '30days' => 'Last 30 days']],
        'registered' => ['Posted between', 'date'],
    ]],
];
if (!$mrOwn) unset($mrGroups[1]);
$mrGroups = array_values($mrGroups);
$mrQ = $g('keyword');
$mrPosted = ['today' => 1, '3days' => 3, '7days' => 7, '30days' => 30][$g('posted_within')] ?? 0;
$mrSort = ['recent' => 'recent', 'price_low' => 'price_asc', 'price_high' => 'price_desc'][$g('sort')] ?? '';
$mrPage = max(1, (int)$g('page'));
$mrFilters = array_filter(['q' => $mrQ, 'category' => $g('category'), 'subcategory' => $g('subcategory'), 'sort' => $mrSort], fn($v) => $v !== '');
$mrArgs = [];
$mrExtra = preg_replace('/^ AND /', '', pl_flt_sql(pl_flt_marketplace() + $mrMore, $_GET, $mrArgs));
if ($mrPosted) { $mrExtra = ($mrExtra ? "$mrExtra AND " : '') . 't.created_at >= NOW() - INTERVAL ? DAY'; $mrArgs[] = $mrPosted; }
$E = pl_entity('mp_listing');
$mrRes = pl_ent_list($E, $webCid, $mrFilters, $webUid, $mrPage, 24, $mrExtra ?: null, $mrArgs);
plf_count_reply((int)$mrRes['total']);
$mrItems = array_map('web_mp_card', $mrRes['items']);
$mrTotal = (int)$mrRes['total'];
$mrKeep = ['keyword', 'sort'];
// seller names for the card footers
$mrSellers = [];
if ($mrItems) foreach (rows('SELECT id, name FROM users WHERE id IN (' . (implode(',', array_filter(array_map('intval', array_unique(array_column(rows('SELECT user_id FROM mp_listings WHERE id IN (' . implode(',', array_map('intval', array_column($mrItems, 'id'))) . ')'), 'user_id'))))) ?: '0') . ')') as $u) $mrSellers[(int)$u['id']] = $u['name'];
$mrOwner = $mrItems ? array_column(rows('SELECT id, user_id FROM mp_listings WHERE id IN (' . implode(',', array_map('intval', array_column($mrItems, 'id'))) . ')'), 'user_id', 'id') : [];
$mrLogin = fn(string $page) => DASHBOARD_URL . 'login.php?next=' . urlencode('/peoplelink/first/marketplace/' . $page);
$ini = fn($n) => strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim((string)$n)), 0, 2)))) ?: 'PL';
$mrIcon = fn($n) => ['property' => 'fa-house', 'cars' => 'fa-car', 'bikes' => 'fa-motorcycle', 'electronics' => 'fa-laptop', 'furniture-home' => 'fa-couch', 'fashion' => 'fa-shirt',
    'books' => 'fa-book', 'sports-hobbies' => 'fa-futbol', 'services' => 'fa-screwdriver-wrench'][pl_slugify($n)] ?? 'fa-shapes';
include 'header.php'; ?>
<style>
.pl-mr-layout { display: grid; grid-template-columns: 310px minmax(0, 1fr); gap: 24px; align-items: start; }
.pl-mr-layout .pl-mr-listings-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.pl-mr-main { min-width: 0; }
.pl-mr-hero .pl-mr-breadcrumb a { color: #fff; }
.pl-mr-seller .pl-mr-avatar { display: grid; }
.pl-mr-category-list a.pl-mr-category { text-decoration: none; }
.pl-mr-no-results[hidden] { display: none !important; }
@media (max-width: 1200px) { .pl-mr-layout .pl-mr-listings-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 960px) { .pl-mr-layout { grid-template-columns: 1fr; } }
@media (max-width: 600px) { .pl-mr-layout .pl-mr-listings-grid { grid-template-columns: 1fr; } .pl-mr-toolbar-actions { flex-wrap: wrap; } .pl-mr-toolbar-actions .pl-mr-sort-select { flex: 1 1 100%; } }
</style>

 

<main class="pl-mr-page">

    <!-- Page Heading -->
    <section class="pl-mr-hero">
        <div class="pl-mr-container">
            <div class="pl-mr-breadcrumb">
                <a href="marketplace-home.php">Marketplace</a>
                <span>/</span>
                <span>Search Results</span>
            </div>

            <div class="pl-mr-hero-content">
                <div>
                    <span class="pl-mr-eyebrow">PEOPLELINK MARKETPLACE</span>
                    <h1>Marketplace Listings</h1>
                    <p>Discover property, vehicles, products, services and great finds on PeopleLink.</p>
                </div>

                <a href="#plfPanel" data-plf-open="plfPanel" class="pl-mr-edit-btn">
                    <i class="fas fa-sliders-h"></i>
                    Edit Filters
                </a>
            </div>

            <!-- Search Summary -->
            <div class="pl-mr-search-summary">
                <div class="pl-mr-summary-item">
                    <i class="fas fa-search"></i>
                    <div>
                        <span>Search Keyword</span>
                        <strong id="plMrKeyword"><?= $mrQ !== '' ? h($mrQ) : 'All listings' ?></strong>
                    </div>
                </div>

                <div class="pl-mr-summary-item">
                    <i class="fas fa-th-large"></i>
                    <div>
                        <span>Category</span>
                        <strong id="plMrCategory"><?= h($mrTop[(int)$g('category')] ?? 'All Categories') ?></strong>
                    </div>
                </div>

                <div class="pl-mr-summary-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <div>
                        <span>Location</span>
                        <strong id="plMrLocation"><?= h(trim(implode(', ', array_filter([$g('area'), $g('city'), $g('state')]))) ?: 'All Locations') ?></strong>
                    </div>
                </div>

                <div class="pl-mr-summary-count">
                    <strong id="plMrCount"><?= number_format($mrTotal) ?></strong>
                    <span>Listings Found</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Results Section -->
    <section class="pl-mr-results-section">
        <div class="pl-mr-container">

            <!-- Category Quick Filter -->
            <div class="pl-mr-category-panel">
                <div class="pl-mr-category-heading">
                    <div>
                        <h2>Explore Categories</h2>
                        <p>Quickly switch to another category.</p>
                    </div>
                </div>

                <div class="pl-mr-category-list" id="plMrCategories">
                    <a href="<?= h(plf_url($mrAction, $_GET, ['category' => null, 'subcategory' => null])) ?>" class="pl-mr-category<?= $g('category') === '' ? ' active' : '' ?>"><i class="fa-solid fa-table-cells-large"></i><span>All</span></a>
                    <?php foreach ($mrTop as $cid => $cn): ?>
                    <a href="<?= h(plf_url($mrAction, $_GET, ['category' => $cid, 'subcategory' => null])) ?>" class="pl-mr-category<?= (int)$g('category') === $cid ? ' active' : '' ?>"><i class="fa-solid <?= $mrIcon($cn) ?>"></i><span><?= h($cn) ?></span></a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="pl-mr-layout">
            <?= plf_panel($mrGroups, ['action' => $mrAction, 'total' => $mrTotal, 'noun' => 'listings', 'keep' => $mrKeep, 'title' => 'Filter Listings']) ?>
            <div class="pl-mr-main">

            <!-- Toolbar -->
            <div class="pl-mr-toolbar">
                <div class="pl-mr-results-label">
                    <h2>Available Listings</h2>
                    <p>Browse items shared by sellers across PeopleLink.</p>
                </div>

                <div class="pl-mr-toolbar-actions">
                    <label class="pl-mr-sort-label" for="plMrSort">
                        <i class="fas fa-sort-amount-down"></i>
                        Sort by
                    </label>

                    <select id="plMrSort" class="pl-mr-sort-select" onchange="location.href=this.value">
                        <option value="<?= h(plf_url($mrAction, $_GET, ['sort' => null])) ?>">Most Relevant</option>
                        <option value="<?= h(plf_url($mrAction, $_GET, ['sort' => 'recent'])) ?>"<?= $g('sort') === 'recent' ? ' selected' : '' ?>>Recently Added</option>
                        <option value="<?= h(plf_url($mrAction, $_GET, ['sort' => 'price_low'])) ?>"<?= $g('sort') === 'price_low' ? ' selected' : '' ?>>Price: Low to High</option>
                        <option value="<?= h(plf_url($mrAction, $_GET, ['sort' => 'price_high'])) ?>"<?= $g('sort') === 'price_high' ? ' selected' : '' ?>>Price: High to Low</option>
                    </select>
                    <?= plf_toggle($mrGroups) ?>

                    <button type="button" class="pl-mr-view-toggle active"
                            data-view="grid" aria-label="Grid view">
                        <i class="fas fa-th-large"></i>
                    </button>

                    <button type="button" class="pl-mr-view-toggle"
                            data-view="list" aria-label="List view">
                        <i class="fas fa-list"></i>
                    </button>
                </div>
            </div>

            <?= plf_chips($mrGroups, $mrAction, $_GET, $mrKeep) ?>
            <!-- Listings Grid -->
            <div class="pl-mr-listings-grid" id="plMrListings">

                <!-- Listing 1 -->
                <?php foreach ($mrItems as $m): $seller = $m['contact_name'] ?: ($mrSellers[(int)($mrOwner[$m['id']] ?? 0)] ?? 'Community Member'); ?>
                <article class="pl-mr-card" data-category="<?= h($m['category_name']) ?>" data-price="<?= (int)$m['price'] ?>" data-date="<?= h($m['posted']) ?>" data-title="<?= h($m['title']) ?>" data-location="<?= h($m['city'] ?: $m['location_text']) ?>" data-condition="<?= h($m['item_condition']) ?>" data-status="available">
                    <div class="pl-mr-card-image">
                        <img src="<?= h(pl_thumb($m['image']) ?: 'images/no-photo.svg') ?>" alt="<?= h($m['title']) ?>" loading="lazy">
                        <span class="pl-mr-status available"><?= h($m['listing_type'] ?: 'Available') ?></span>
                        <button type="button" class="pl-mr-save" data-live="1" data-save-id="<?= (int)$m['id'] ?>" data-saved="<?= !empty($m['saved']) ? '1' : '0' ?>" aria-label="Save <?= h($m['title']) ?>" aria-pressed="<?= !empty($m['saved']) ? 'true' : 'false' ?>"><i class="<?= !empty($m['saved']) ? 'fas' : 'far' ?> fa-heart"></i></button>
                    </div>
                    <div class="pl-mr-card-body">
                        <div class="pl-mr-card-meta"><span class="pl-mr-card-category"><?= h($m['category_text']) ?></span><?php if ($m['item_condition']): ?><span class="pl-mr-condition"><?= h($m['item_condition']) ?></span><?php endif; ?></div>
                        <h3><a href="marketplace-listing-details.php?id=<?= (int)$m['id'] ?>"><?= h($m['title']) ?></a></h3>
                        <div class="pl-mr-price"><?= h($m['price_text']) ?></div>
                        <div class="pl-mr-location"><i class="fas fa-map-marker-alt"></i> <?= h($m['location_text']) ?></div>
                        <div class="pl-mr-card-footer">
                            <?php if ($webUser): ?><div class="pl-mr-seller"><span class="pl-mr-avatar"><?= h($ini($seller)) ?></span><div><strong><?= h($seller) ?></strong><span>PeopleLink Member</span></div></div><?php else: ?><a class="pl-mr-seller" href="<?= h($mrLogin('marketplace-listing-details.php?id=' . (int)$m['id'])) ?>" title="Log in to see the seller"><span class="pl-mr-avatar"><?= h($ini($seller)) ?></span><div><strong><?= h($seller) ?></strong><span>Log in to see seller</span></div></a><?php endif; ?>
                            <span class="pl-mr-date"><?= h(date('d M Y', strtotime($m['created_at']))) ?></span>
                        </div>
                        <div class="pl-mr-card-actions">
                            <a href="marketplace-listing-details.php?id=<?= (int)$m['id'] ?>" class="pl-mr-view-btn">View Details</a>
                            <a href="<?= $webUser ? 'contact-seller.php?id=' . (int)$m['id'] : h($mrLogin('contact-seller.php?id=' . (int)$m['id'])) ?>" class="pl-mr-contact-btn"><i class="fas fa-comment-alt"></i> Contact</a>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>

            </div>

            <!-- No Results -->
            <div class="pl-mr-no-results" id="plMrNoResults"<?= $mrItems ? ' hidden' : '' ?>>
                <div class="pl-mr-no-results-icon">
                    <i class="fas fa-search"></i>
                </div>
                <h2>No marketplace listings found</h2>
                <p>No listings match these filters. Remove a filter or try a nearby city.</p>

                <div class="pl-mr-no-results-actions">
                    <a href="#plfPanel" data-plf-open="plfPanel" class="pl-mr-primary-btn">
                        Modify Filters
                    </a>
                    <a href="<?= h($mrAction) ?>" id="plMrViewAll" class="pl-mr-secondary-btn">
                        View All Listings
                    </a>
                </div>
            </div>

            <?= plf_pager($mrAction, $mrPage, (int)$mrRes['total_pages']) ?>
            </div>
            </div>

        </div>
    </section>

    <!-- Contact Notice -->
    <div class="pl-mr-toast" id="plMrToast" role="status" aria-live="polite"></div>

</main>

 

<?php include 'footer.php'; ?>
 
