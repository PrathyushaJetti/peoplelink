<?php
// Near Me: what is close to the member, nearest first. Directory listings come from nearme_list; other shops, hospitals,
// restaurants and services from nearme_places (OpenStreetMap). The place is the device's location or a typed city / area / PIN code.
require_once dirname(__DIR__) . '/_web.php';
// Categories, radius choices and on/off come from Admin > Near Me
$nmOn = (bool)pl_setting('near_me_enabled');
$nmDef = max(1, (int)pl_setting('near_me_default_radius')); $nmMax = max($nmDef, (int)pl_setting('near_me_max_radius'));
$nmPick = array_filter(explode(',', (string)pl_setting('near_me_categories')));
$nmCats = array_values(array_filter(pl_categories('directory'), fn($c) => !$c['parent_id'] && (!$nmPick || in_array((string)$c['id'], $nmPick, true))));
$nmRadii = array_values(array_unique(array_filter(array_merge([1, 2, 5, 10, 25, 50, 100], [$nmDef, $nmMax]), fn($k) => $k <= $nmMax))); sort($nmRadii);
// More filters (first/_filters.php). Category, who, distance and the place to search around are in the search box above it.
require_once dirname(__DIR__) . '/_filters.php';
$nmGroups = [
    ['title' => 'Listing', 'icon' => 'fa-layer-group', 'fields' => ['services', 'industry',
        'business_type' => ['Business type', 'text', 'off', 'e.g. Retail, Manufacturer'],
        'verified' => ['Only verified listings', 'flag'], 'with_photo' => plf_def('with_photo')]],
    ['title' => 'Location', 'icon' => 'fa-location-dot', 'fields' => ['state', 'district', 'mandal', 'village', 'city']],
    ['title' => 'Education & Experience', 'icon' => 'fa-graduation-cap', 'fields' => ['education_level', 'qualification', 'specialization', 'occupation', 'designation', 'company' => ['Company / Business name', 'text', 'company', 'Any company'], 'experience']],
    ['title' => 'Added', 'icon' => 'fa-calendar-days', 'fields' => ['registered' => ['Added between', 'date']]],
];
include 'header.php';
?>
<?php if (!$nmOn): ?><div class="container" style="margin-top:16px"><div class="nm-off"><i class="bi bi-info-circle"></i> Near Me is switched off by the admin right now. You can still browse the <a href="../bussiness/professional-and-business-directory-search-results.php">directory</a>.</div></div><?php endif; ?>

<main class="near-page">
    <div class="container">

        <!-- Breadcrumb -->
        <nav class="near-breadcrumb">
            <a href="../community/community-home.php">
                <i class="bi bi-house-door"></i> Community
            </a>
            <i class="bi bi-chevron-right"></i>
            <span>Near Me</span>
        </nav>

        <section class="near-hero">
            <h1>Shops, hospitals and services near you</h1>
            <p>Near Me shows what is around you right now, nearest first. To find a professional or a business in another city, use the <a href="../professional-and-business-directory.php">Directory</a>.</p>
            <div class="near-location-actions">
                <button type="button" class="near-btn near-btn-primary" id="useLocation"><i class="bi bi-crosshair" aria-hidden="true"></i> Use my current location</button>
                <button type="button" class="near-btn near-btn-light" id="chooseLocation"><i class="bi bi-geo" aria-hidden="true"></i> Type a place</button>
            </div>
            <div class="near-current-location" id="locationStatus" aria-live="polite"><i class="bi bi-geo-alt" aria-hidden="true"></i> <span>Choose a location to see what is nearby.</span></div>
        </section>

        <!-- What are you looking for? -->
        <h2 class="nm-ask">What are you looking for?</h2>
        <div class="nm-kinds" id="nmKinds" role="group" aria-label="What are you looking for?">
            <button type="button" class="on" data-kind="" aria-pressed="true"><i class="fa-solid fa-border-all" aria-hidden="true"></i><span><strong>Everything</strong><small>All places near you</small></span></button>
            <?php foreach (PL_NEAR_KINDS as $k => [$name, $icon, $eg]): ?>
            <button type="button" data-kind="<?= $k ?>" aria-pressed="false"><i class="fa-solid <?= $icon ?>" aria-hidden="true"></i><span><strong><?= h($name) ?></strong><small><?= h($eg) ?></small></span></button>
            <?php endforeach; ?>
        </div>
        <!-- Search Section -->
        <section class="near-search-section" id="nearSearch">
            <form id="nearSearchForm" class="near-search-form">
                <div class="near-search-field">
                    <i class="bi bi-search"></i>
                    <input type="search" id="keyword" placeholder="e.g. pharmacy" aria-label="Search by name or service">
                </div>

                <div class="near-search-field">
                    <i class="bi bi-grid"></i>
                    <select id="searchCategory" aria-label="Select category"><option value="">All Categories</option><?php foreach ($nmCats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= h($c['name']) ?></option><?php endforeach; ?></select>
                </div>

                <div class="near-search-field">
                    <i class="bi bi-pin-map"></i>
                    <input type="text" id="areaSearch" placeholder="City or PIN code" aria-label="City, area or PIN code">
                </div>

                <div class="near-search-field"><i class="bi bi-people"></i><select id="nmType" aria-label="Who"><option value="">Anyone</option><option value="Professional">Professionals</option><option value="Business">Businesses</option></select></div>
                <div class="near-search-field"><i class="bi bi-bullseye"></i><select id="nmRadius" aria-label="Distance"><?php foreach ($nmRadii as $km): ?><option value="<?= $km ?>"<?= $km === $nmDef ? ' selected' : '' ?>>Within <?= $km ?> km</option><?php endforeach; ?></select></div>
<button type="submit" class="near-btn near-btn-primary near-search-submit">
                    <i class="bi bi-search"></i> Search
                </button>
            </form>
        </section>

        <!-- Listings -->
        <section class="near-listings-section" id="nearbyListings">

            <div class="near-listings-heading">
                <div>
                    <h2>On PeopleLink, near you</h2>
                    <p id="resultsSummary">Choose a location to see members' listings near you.</p>
                </div>

                <div class="near-listing-controls">
                    <label class="near-sort">
                        <span>Sort by</span>
                        <select id="sortListings">
                            <option value="verified">Verified first</option>
                            <option value="nearest">Nearest</option>
                            <option value="recent">Recently Added</option>
                            <option value="name">Name A–Z</option>
                        </select>
                    </label>

                    <div class="near-view-switch">
                        <button type="button" class="active" id="listViewBtn">
                            <i class="bi bi-list-ul"></i> List
                        </button>
                        <button type="button" id="mapViewBtn">
                            <i class="bi bi-map"></i> Map
                        </button>
                    </div>
                </div>
            </div>

            <div class="plf-only-small"><?= plf_toggle($nmGroups) ?></div>
            <div class="plf-layout">
            <div><?= plf_panel($nmGroups, ['action' => 'near-me.php', 'noun' => 'listings', 'title' => 'Filter Listings', 'js' => true, 'community_id' => $webCid]) ?></div>
            <div class="plf-results">
            <div id="nmFilters" hidden></div>
            <!-- Live listings: filled by near-me-live.js from the nearme_list API -->
            <div class="near-listing-grid" id="listingGrid"></div>

            <!-- Map view -->
            <div class="near-map-panel" id="mapPanel" hidden>
                <div id="nmMap" class="nm-map" role="region" aria-label="Map of nearby listings"></div>
                <p class="nm-map-note">Tap a pin to see the listing. Map data © OpenStreetMap contributors.</p>
                <div id="mapListingLinks" class="map-listing-links"></div>
            </div>

            <!-- Before a place is chosen -->
            <div class="near-empty-state nm-start" id="nmStart" hidden>
                <div class="empty-state-icon"><i class="bi bi-geo-alt"></i></div>
                <h3>Where should we look?</h3>
                <p>Share your location or type a city, area or PIN code. We then list what is nearest to you.</p>
                <div class="nm-start-btns">
                    <button type="button" class="near-btn near-btn-primary" data-nm="useLocation"><i class="bi bi-crosshair" aria-hidden="true"></i> Use my current location</button>
                    <button type="button" class="near-btn nm-btn-line" data-nm="chooseLocation"><i class="bi bi-geo" aria-hidden="true"></i> Type a place</button>
                </div>
            </div>

            <!-- No Results -->
            <div class="near-empty-state" id="noResults" hidden>
                <div class="empty-state-icon"><i class="bi bi-search"></i></div>
                <h3>No PeopleLink listings here yet</h3>
                <p>Try a longer distance or another place, or look at the other places nearby below.</p>
                <button type="button" class="near-btn near-btn-primary" id="resetSearch">
                    <i class="bi bi-arrow-counterclockwise"></i> Clear Filters
                </button>
            </div>

        <!-- Other places around the member (OpenStreetMap), filled by near-me-live.js -->
        <?php if ($nmOn && pl_setting('near_me_places')): ?>
        <section class="nm-places" id="nmPlaces" hidden>
            <h2>Other places nearby</h2>
            <p class="nm-places-note">These are not PeopleLink members. The details come from the public map, so call before you visit.</p>
            <div id="nmPlacesList" class="nm-place-grid" aria-live="polite"></div>
            <button type="button" class="nm-place-more" id="nmPlacesMore" hidden>Show more places</button>
            <p class="nm-credit">© <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap contributors</a></p>
        </section>
        <?php endif; ?>
        <?php $plHere = 'near'; include dirname(__DIR__) . '/_near_or_directory.php'; ?>
            </div>
            </div>

        </section>

        <!-- Location Modal -->
        <div class="near-modal" id="locationModal" hidden>
            <div class="near-modal-backdrop" data-close-modal></div>

            <div class="near-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="locationModalTitle">
                <button type="button" class="near-modal-close" data-close-modal aria-label="Close">
                    <i class="bi bi-x-lg"></i>
                </button>

                <div class="near-modal-icon"><i class="bi bi-geo-alt"></i></div>
                <h2 id="locationModalTitle">Choose Your Location</h2>
                <p>Enter a city, area, locality or 6-digit PIN code.</p>

                <form id="locationForm">
                    <label for="manualLocation">Your preferred location</label>
                    <input type="text" id="manualLocation" placeholder="e.g. Rajpur Road, Dehradun" required>
                    <button type="submit" class="near-btn near-btn-primary">
                        <i class="bi bi-check2-circle"></i> Apply Location
                    </button>
                </form>
            </div>
        </div>

    </div>
</main>

<style>
/* Near Me in the site's own colours */
.near-page { --near-primary: #07579D; --near-primary-dark: #092B4C; }
.near-page .near-hero { display: block; min-height: 0; margin-bottom: 26px; padding: 34px 38px; background: linear-gradient(120deg, #092B4C, #07579D 60%, #1689CF); border-radius: 18px; }
.near-page .near-hero h1 { margin: 0 0 8px; font-family: Manrope, sans-serif; font-size: clamp(26px, 3.2vw, 38px); letter-spacing: 0; }
.near-page .near-hero > p a { color: #fff; font-weight: 700; text-underline-offset: 3px; }
.near-page .listing-description:empty { display: none; }
.near-page .near-hero > p { max-width: 720px; margin: 0 0 20px; font-size: 16px; color: #e3f0fa; }
.near-page .near-hero .near-location-actions { position: relative; z-index: 1; }
.near-page .near-btn { font-size: 15px; min-height: 48px; }
.near-page .near-hero .near-btn-primary { background: #fff; border-color: #fff; color: #07579D; }
.near-page .near-hero .near-btn-primary:hover { background: #e8f3fb; color: #07579D; }
.near-page .near-current-location { font-size: 14.5px; color: #fff; }
.near-page .near-current-location i { color: #fff; }
.near-page h2 { font-family: Manrope, sans-serif; }
.nm-ask { margin: 0 0 12px; font-size: 22px; font-weight: 800; color: #092B4C; }
.nm-kinds { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; margin-bottom: 18px; }
.nm-kinds button { display: flex; flex-direction: column; align-items: flex-start; gap: 10px; min-width: 0; padding: 15px; background: #fff; border: 1px solid #dfe9f2; border-radius: 14px; font-family: Inter, sans-serif; color: #092B4C; text-align: left; cursor: pointer; }
.nm-kinds button:hover { border-color: #1689CF; }
.nm-kinds button.on { background: #07579D; border-color: #07579D; color: #fff; }
.nm-kinds i { width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; flex: none; border-radius: 11px; background: #e8f3fb; color: #07579D; font-size: 18px; }
.nm-kinds strong { display: block; font: 800 15.5px/1.3 Manrope, sans-serif; }
.nm-kinds small { display: block; margin-top: 3px; font-size: 13px; line-height: 1.4; color: #55697d; }
.nm-kinds .on small { color: #d8e9f6; }
.near-page button:focus-visible, .near-page a:focus-visible { outline: 3px solid #1689CF; outline-offset: 2px; }
.near-page .near-search-section { padding: 16px; box-shadow: none; }
.near-page .near-search-field input, .near-page .near-search-field select { font-size: 14.5px; }
.near-page .near-listings-heading p { font-size: 14.5px; }
.near-page .near-empty-state { padding: 26px 20px; }
.near-page .nm-start:not([hidden]) { display: flex; flex-direction: column; align-items: center; justify-content: center; }
.near-page .nm-start h3 { margin: 0; }
.near-page .nm-start p { max-width: 440px; font-size: 14.5px; color: #48607a; }
.nm-start-btns { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-top: 6px; }
.nm-btn-line { background: #fff; border: 1px solid #b9d3e6; color: #07579D; }
.nm-btn-line:hover { background: #edf7fc; }
@media (min-width: 992px) { .near-page .nm-start:not([hidden]) { min-height: 440px; } }
.nm-places { margin: 26px 0 0; }
.near-page .plf-results > .pl-two { margin: 20px 0 0; }
.nm-places h2 { margin: 0 0 4px; font-size: 23px; font-weight: 800; color: #092B4C; }
.nm-places-note { margin: 0 0 14px; font-size: 14.5px; color: #48607a; }
.nm-place-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
.nm-place { display: flex; flex-direction: column; gap: 4px; min-width: 0; padding: 15px 16px; background: #fff; border: 1px solid #dfe9f2; border-radius: 13px; }
.nm-place strong { font: 800 15.5px/1.35 Manrope, sans-serif; color: #092B4C; overflow-wrap: anywhere; }
.nm-place span { font-size: 14px; line-height: 1.45; color: #48607a; }
.nm-place b { color: #07579D; }
.nm-place div { display: flex; flex-wrap: wrap; gap: 4px 16px; margin-top: auto; padding-top: 6px; }
.nm-place a { padding: 4px 0; font-size: 14.5px; font-weight: 700; color: #07579D; text-underline-offset: 3px; }
.nm-place-more { margin-top: 14px; padding: 12px 22px; border: 1px solid #07579D; border-radius: 10px; background: #fff; font: 700 15px Inter, sans-serif; color: #07579D; cursor: pointer; }
.nm-again { padding: 6px 12px; border: 1px solid #07579D; border-radius: 8px; background: #fff; font: 700 14px Inter, sans-serif; color: #07579D; cursor: pointer; }
.nm-credit { margin: 12px 0 0; font-size: 13px; color: #55697d; }
.nm-credit a { color: inherit; }
@media (max-width: 1100px) { .nm-kinds { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 640px) {
    .near-page .near-hero { padding: 22px 18px; } .nm-kinds { grid-template-columns: 1fr 1fr; gap: 9px; } .nm-kinds button { flex-direction: row; align-items: center; gap: 10px; padding: 11px; } .nm-kinds i { width: 36px; height: 36px; font-size: 15px; } .nm-kinds small { display: none; } .nm-kinds strong { font-size: 14.5px; }
    .nm-place-grid { grid-template-columns: 1fr; } .near-page .near-location-actions .near-btn { width: 100%; }
}
</style>
<script>window.NM=<?= json_encode(['enabled' => $nmOn, 'city' => (string)($webUser['city'] ?? ''), 'radius' => $nmDef, 'max' => $nmMax, 'places' => $nmOn && pl_setting('near_me_places')], JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin="" defer></script>
<script src="near-me-live.js?v=8"></script>
<?php
 include 'footer.php';
?>

 
</body>
</html>