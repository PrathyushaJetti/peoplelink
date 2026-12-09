<?php
// Directory Home (live: approved professionals and businesses of the member's community)
require_once __DIR__ . '/_web.php';
$dhAll = array_map('web_dir_card', web_ent_list('directory', ['sort' => 'recent'], 24)['items'] ?? []);
$dhPros = array_slice(array_values(array_filter($dhAll, fn($d) => !$d['is_business'])), 0, 3);
$dhBiz = array_slice(array_values(array_filter($dhAll, fn($d) => $d['is_business'])), 0, 4);
// Categories from the admin (Professionals / Businesses / both), live counts and locations of the member's community
$dhE = pl_entity('directory'); $dhA = []; $dhW = pl_ent_where($dhE, (int)$webCid, $dhA);
$dhCount = []; foreach (rows("SELECT t.category_id, t.profile_type, COUNT(*) n FROM directory_profiles t WHERE $dhW GROUP BY t.category_id, t.profile_type", $dhA) as $r) $dhCount[(int)$r['category_id']][$r['profile_type']] = (int)$r['n'];
$dhTotals = ['Professional' => 0, 'Business' => 0]; foreach ($dhCount as $c) foreach ($c as $t => $n) $dhTotals[$t] = ($dhTotals[$t] ?? 0) + $n;
$dhCities = (int)scalar("SELECT COUNT(DISTINCT NULLIF(TRIM(t.city),'')) FROM directory_profiles t WHERE $dhW", $dhA);
$dhVerified = (int)scalar("SELECT COUNT(*) FROM directory_profiles t WHERE $dhW AND t.is_verified=1", $dhA);
$dhLoc = []; foreach (['state', 'city', 'area'] as $col) $dhLoc[$col] = array_column(rows("SELECT DISTINCT TRIM(t.$col) v FROM directory_profiles t WHERE $dhW AND TRIM(COALESCE(t.$col,''))<>'' ORDER BY v LIMIT 200", $dhA), 'v');
$dhCats = array_values(array_filter(pl_categories('directory'), fn($c) => !$c['parent_id']));
$dhProCats = array_values(array_filter($dhCats, fn($c) => ($c['for_type'] ?? '') !== 'business'));
$dhBizCats = array_values(array_filter($dhCats, fn($c) => ($c['for_type'] ?? '') !== 'professional'));
$dhIcon = function (array $c): string { // admin icon (Font Awesome) or one picked from the name
    if (!empty($c['icon']) && preg_match('/^fa-[a-z0-9-]+$/', $c['icon'])) return 'fa-solid ' . $c['icon'];
    $n = strtolower($c['name']);
    foreach (['health|doctor|medic|clinic' => 'bi bi-heart-pulse', 'legal|law' => 'bi bi-bank', 'financ|ca|account|tax' => 'bi bi-calculator', 'it |tech|software|digital' => 'bi bi-laptop',
        'educat|teach|school|tutor' => 'bi bi-mortarboard', 'interior|design' => 'bi bi-palette', 'real estate|property' => 'bi bi-house-door', 'manufactur|factory' => 'bi bi-gear',
        'consult' => 'bi bi-briefcase', 'market' => 'bi bi-megaphone', 'construct|engineer|architect' => 'bi bi-building', 'beauty|wellness|salon' => 'bi bi-flower1',
        'event|wedding' => 'bi bi-calendar-event', 'home|repair|plumb|electric' => 'bi bi-tools', 'retail|shop|store' => 'bi bi-shop', 'food|restaurant|hotel|catering' => 'bi bi-cup-hot',
        'travel|tour' => 'bi bi-airplane'] as $re => $ic) if (preg_match('/' . $re . '/', $n . ' ')) return $ic;
    return 'bi bi-grid';
};
$dhUrl = fn(array $q) => 'bussiness/professional-and-business-directory-search-results.php?' . http_build_query($q);
include 'header.php'; ?>

<div class="pl-directory-page">

    <!-- =====================================================
         HERO
    ====================================================== -->

    <section class="pl-directory-hero">

        <div class="pl-directory-container">

            <div class="pl-directory-hero-content">

                <span class="pl-directory-badge">
                    <i class="bi bi-people-fill"></i>
                    PeopleLink Professional Network
                </span>

                <h1>
                    Discover Trusted
                    <span>Professionals & Businesses</span>
                </h1>

                <p>
                    Find professionals, entrepreneurs, businesses and service
                    providers registered within the PeopleLink ecosystem.
                </p>

                <div class="pl-directory-hero-note">
                    <i class="bi bi-check-circle-fill"></i>

                    <span>
                        Explore listings based on your selected community,
                        profession, business category and location.
                    </span>
                </div>

                <div class="pl-directory-hero-buttons">

                    <a href="#directory-search"
                       class="pl-directory-btn primary">
                        <i class="bi bi-search"></i>
                        Find Professionals
                    </a>

                    <a href="#businesses"
                       class="pl-directory-btn secondary">
                        <i class="bi bi-building"></i>
                        Explore Businesses
                    </a>

                </div>

            </div>


            <!-- HERO VISUAL -->

            <div class="pl-directory-hero-visual">

                <div class="pl-directory-main-circle">

                    <div class="pl-directory-center-icon">
                        <i class="bi bi-person-vcard-fill"></i>
                    </div>

                    <strong>
                        PeopleLink
                    </strong>

                    <span>
                        Professional Directory
                    </span>

                </div>


                <div class="pl-directory-floating-card card-doctor">

                    <div class="pl-floating-icon blue">
                        <i class="bi bi-heart-pulse"></i>
                    </div>

                    <div>
                        <strong>Doctors</strong>
                        <span>Professionals</span>
                    </div>

                </div>


                <div class="pl-directory-floating-card card-business">

                    <div class="pl-floating-icon green">
                        <i class="bi bi-shop"></i>
                    </div>

                    <div>
                        <strong>Businesses</strong>
                        <span>Local Services</span>
                    </div>

                </div>


                <div class="pl-directory-floating-card card-lawyer">

                    <div class="pl-floating-icon purple">
                        <i class="bi bi-bank"></i>
                    </div>

                    <div>
                        <strong>Lawyers</strong>
                        <span>Professionals</span>
                    </div>

                </div>


                <div class="pl-directory-floating-card card-engineer">

                    <div class="pl-floating-icon orange">
                        <i class="bi bi-cpu"></i>
                    </div>

                    <div>
                        <strong>Engineers</strong>
                        <span>Experts</span>
                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================================
         QUICK STATS
    ====================================================== -->

    <section class="pl-directory-stats">

        <div class="pl-directory-container">

            <div class="pl-stat-item">

                <div class="pl-stat-icon blue">
                    <i class="bi bi-person-badge"></i>
                </div>

                <div>
                    <strong><?= number_format($dhTotals['Professional']) ?> Professional<?= $dhTotals['Professional'] === 1 ? '' : 's' ?></strong>
                    <span>Across <?= count($dhProCats) ?> categories</span>
                </div>

            </div>


            <div class="pl-stat-item">

                <div class="pl-stat-icon green">
                    <i class="bi bi-building"></i>
                </div>

                <div>
                    <strong><?= number_format($dhTotals['Business']) ?> Business<?= $dhTotals['Business'] === 1 ? '' : 'es' ?></strong>
                    <span>Across <?= count($dhBizCats) ?> categories</span>
                </div>

            </div>


            <div class="pl-stat-item">

                <div class="pl-stat-icon orange">
                    <i class="bi bi-geo-alt"></i>
                </div>

                <div>
                    <strong><?= number_format($dhCities) ?> <?= $dhCities === 1 ? 'City' : 'Cities' ?></strong>
                    <span>City to district discovery</span>
                </div>

            </div>


            <div class="pl-stat-item">

                <div class="pl-stat-icon purple">
                    <i class="bi bi-people"></i>
                </div>

                <div>
                    <strong><?= number_format($dhVerified) ?> Verified</strong>
                    <span>Checked by the admin</span>
                </div>

            </div>

        </div>

    </section>


    <!-- =====================================================
         SEARCH DIRECTORY
    ====================================================== -->

    <section class="pl-directory-search-section"
             id="directory-search">

        <div class="pl-directory-container">

            <div class="pl-directory-section-heading">

                <span class="section-label">
                    DIRECTORY SEARCH
                </span>

                <h2>
                    Search the Directory
                </h2>

                <p>
                    Find the right professional or business using
                    multiple directory filters.
                </p>

            </div>


            <div class="pl-directory-search-box">

                <div class="pl-search-top">

                    <div class="pl-search-main">

                        <i class="bi bi-search"></i>

                        <input type="text"
                               id="directoryKeyword"
                               placeholder="Search by name, profession or business...">

                    </div>

                    <button type="button"
                            class="pl-directory-search-button"
                            id="directorySearchBtn">

                        <i class="bi bi-search"></i>
                        Search

                    </button>

                </div>


                <div class="pl-directory-filters">

                    <div class="pl-filter">

                        <label>
                            Profession
                        </label>

                        <select id="professionFilter"><option value="">All Professions</option><?php foreach ($dhProCats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= h($c['name']) ?></option><?php endforeach; ?></select>

                    </div>


                    <div class="pl-filter">

                        <label>
                            Business Category
                        </label>

                        <select id="businessFilter"><option value="">All Business Categories</option><?php foreach ($dhBizCats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= h($c['name']) ?></option><?php endforeach; ?></select>

                    </div>


                    <div class="pl-filter">

                        <label>
                            Community
                        </label>

                        <select id="communityFilter" disabled><option value="" selected><?= h($webComm['name'] ?? 'Your community') ?></option></select>

                    </div>


                    <div class="pl-filter">

                        <label>
                            State
                        </label>

                        <select id="stateFilter"><option value="">All States</option><?php foreach ($dhLoc['state'] as $v): ?><option><?= h($v) ?></option><?php endforeach; ?></select>

                    </div>


                    <div class="pl-filter">

                        <label>
                            Area / Locality
                        </label>

                        <select id="districtFilter"><option value="">All Areas</option><?php foreach ($dhLoc['area'] as $v): ?><option><?= h($v) ?></option><?php endforeach; ?></select>

                    </div>


                    <div class="pl-filter">

                        <label>
                            City
                        </label>

                        <select id="cityFilter"><option value="">All Cities</option><?php foreach ($dhLoc['city'] as $v): ?><option><?= h($v) ?></option><?php endforeach; ?></select>

                    </div>


                    <div class="pl-filter">

                        <label>
                            Service Type
                        </label>

                        <select id="serviceFilter"><option value="">Professionals &amp; Businesses</option><option value="Professional">Professionals only</option><option value="Business">Businesses only</option></select>

                    </div>

                </div>


                <div class="pl-search-actions">

                    <button type="button"
                            class="pl-reset-button"
                            id="resetDirectory">

                        <i class="bi bi-arrow-counterclockwise"></i>
                        Reset Filters

                    </button>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================================
         PROFESSIONAL CATEGORIES
    ====================================================== -->

    <section class="pl-directory-category-section">

        <div class="pl-directory-container">

            <div class="pl-directory-section-heading centered">

                <span class="section-label">
                    PROFESSIONAL CATEGORIES
                </span>

                <h2>
                    Explore Professionals by Expertise
                </h2>

                <p>
                    Browse professionals across different fields and
                    areas of expertise.
                </p>

            </div>


            <div class="pl-category-grid">
                <?php foreach ($dhProCats as $i => $c): $n = $dhCount[(int)$c['id']]['Professional'] ?? 0; ?>
                <a href="<?= h($dhUrl(['category' => $c['id'], 'profile_type' => 'Professional'])) ?>" class="pl-category-card"><div class="pl-category-icon <?= ['blue', 'purple', 'green', 'orange', 'red'][$i % 5] ?>"><i class="<?= h($dhIcon($c)) ?>"></i></div><strong><?= h($c['name']) ?></strong><span><?= $n ?> professional<?= $n === 1 ? '' : 's' ?></span><i class="bi bi-arrow-right"></i></a>
                <?php endforeach; ?>
                <?php if (!$dhProCats): ?><p style="grid-column:1/-1;text-align:center">Categories will appear here once the admin adds them.</p><?php endif; ?>
            </div>

        </div>

    </section>


    <!-- =====================================================
         BUSINESS CATEGORIES
    ====================================================== -->

    <section class="pl-business-section"
             id="businesses">

        <div class="pl-directory-container">

            <div class="pl-directory-section-heading">

                <span class="section-label">
                    BUSINESS CATEGORIES
                </span>

                <h2>
                    Discover Community Businesses
                </h2>

                <p>
                    Explore businesses and service providers across
                    different industries.
                </p>

            </div>


            <div class="pl-business-grid">
                <?php foreach ($dhBizCats as $c): $n = $dhCount[(int)$c['id']]['Business'] ?? 0; ?>
                <a class="pl-business-card" style="text-decoration:none;color:inherit" href="<?= h($dhUrl(['category' => $c['id'], 'profile_type' => 'Business'])) ?>"><i class="<?= h($dhIcon($c)) ?>"></i><strong><?= h($c['name']) ?></strong><span><?= $n ?> business<?= $n === 1 ? '' : 'es' ?></span></a>
                <?php endforeach; ?>
            </div>

        </div>

    </section>


    <!-- =====================================================
         PROFESSIONAL LISTING
    ====================================================== -->

    <section class="pl-listing-section">

        <div class="pl-directory-container">

            <div class="pl-directory-section-heading centered">

                <span class="section-label">
                    PROFESSIONAL DIRECTORY
                </span>

                <h2>
                    Featured Professionals
                </h2>

                <p>
                    Discover registered professionals and explore
                    their expertise.
                </p>

            </div>


            <div class="pl-professional-grid">
                <?php if (!$dhPros): ?><p style="grid-column:1/-1;text-align:center">No professionals listed yet. <a href="bussiness/submit-professional-business-listing.php?type=Professional">Add your professional profile</a>.</p><?php endif; ?>
                <?php foreach ($dhPros as $d): ?>
                <div class="pl-professional-card">
                    <div class="pl-profile-top"><div class="pl-profile-image"><?php if ($d['image']): ?><img src="<?= h($d['image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:inherit"><?php else: ?><i class="bi bi-person"></i><?php endif; ?></div><?php if (!empty($d['is_verified'])): ?><span class="pl-verified"><i class="bi bi-patch-check-fill"></i> Verified</span><?php endif; ?></div>
                    <h3><?= h($d['title']) ?></h3>
                    <strong><?= h($d['category_name']) ?></strong>
                    <span class="pl-specialisation"><?= h($d['subcategory_name'] ?? $d['qualification'] ?? '') ?></span>
                    <div class="pl-profile-info">
                        <?php if (!empty($d['experience_years'])): ?><span><i class="bi bi-award"></i> <?= (int)$d['experience_years'] ?>+ Years Experience</span><?php endif; ?>
                        <?php if (!empty($d['business_name'])): ?><span><i class="bi bi-building"></i> <?= h($d['business_name']) ?></span><?php endif; ?>
                        <span><i class="bi bi-geo-alt"></i> <?= h($d['location_text']) ?></span>
                    </div>
                    <p><?= h(mb_strimwidth((string)$d['description'], 0, 140, '…')) ?></p>
                    <a href="<?= h($d['url']) ?>" class="pl-card-button">View Profile <i class="bi bi-arrow-right"></i></a>
                </div>
                <?php endforeach; ?>
            </div>
            <div style="text-align:center;margin-top:20px"><a class="pl-card-button" style="display:inline-flex" href="bussiness/professional-and-business-directory-search-results.php?type=Professional">View all professionals <i class="bi bi-arrow-right"></i></a></div>
        </div>
    </section>


    <!-- =====================================================
         BUSINESS LISTINGS
    ====================================================== -->

    <section class="pl-business-listing-section">

        <div class="pl-directory-container">

            <div class="pl-directory-section-heading centered">

                <span class="section-label">
                    BUSINESS DIRECTORY
                </span>

                <h2>
                    Discover Community Businesses
                </h2>

                <p>
                    Find businesses, products and services registered
                    within the PeopleLink ecosystem.
                </p>

            </div>


            <div class="pl-business-listing-grid">
                <?php if (!$dhBiz): ?><p style="grid-column:1/-1;text-align:center">No businesses listed yet. <a href="bussiness/submit-professional-business-listing.php?type=Business">Add your business</a>.</p><?php endif; ?>
                <?php foreach ($dhBiz as $i => $d): ?>
                <div class="pl-business-listing-card">
                    <div class="pl-business-logo<?= ['', ' green', ' orange', ' purple'][$i % 4] ?>"><?php if ($d['image']): ?><img src="<?= h($d['image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:inherit"><?php else: ?><i class="bi bi-shop"></i><?php endif; ?></div>
                    <div class="pl-business-listing-content">
                        <div class="pl-business-title-row"><div><h3><?= h($d['title']) ?></h3><span><?= h($d['category_text']) ?></span></div><?php if (!empty($d['is_verified'])): ?><i class="bi bi-patch-check-fill" title="Verified"></i><?php endif; ?></div>
                        <div class="pl-business-meta"><span><i class="bi bi-person"></i> <?= h($d['name']) ?></span><span><i class="bi bi-geo-alt"></i> <?= h($d['location_text']) ?></span></div>
                        <p><?= h(mb_strimwidth((string)$d['description'], 0, 160, '…')) ?></p>
                        <?php if ($d['services_list']): ?><div class="pl-business-services"><?php foreach (array_slice($d['services_list'], 0, 4) as $sv): ?><span><?= h($sv) ?></span><?php endforeach; ?></div><?php endif; ?>
                        <div class="pl-business-actions"><a href="<?= h($d['url']) ?>">View Business <i class="bi bi-arrow-right"></i></a><?php if (!empty($d['website'])): ?><a href="<?= h($d['website']) ?>" target="_blank" rel="noopener"><i class="bi bi-globe"></i> Website</a><?php endif; ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div style="text-align:center;margin-top:20px"><a class="pl-card-button" style="display:inline-flex" href="bussiness/professional-and-business-directory-search-results.php?type=Business">View all businesses <i class="bi bi-arrow-right"></i></a></div>
        </div>
    </section>


    <!-- =====================================================
         COMMUNITY DIRECTORY
    ====================================================== -->

    <section class="pl-community-directory">

        <div class="pl-directory-container">

            <div class="pl-community-directory-inner">

                <div class="pl-community-content">

                    <span class="section-label">
                        COMMUNITY-SPECIFIC DIRECTORY
                    </span>

                    <h2>
                        Discover Professionals
                        Within Your Community
                    </h2>

                    <p>
                        Professional and business listings can remain
                        associated with their respective communities.
                    </p>

                    <div class="pl-community-examples">

                        <div>
                            <i class="bi bi-people-fill"></i>

                            <span>
                                <?= h($webComm['name'] ?? 'Community') ?> Directory
                            </span>

                            <small>
                                Professionals & Businesses
                            </small>
                        </div>

                        <div>
                            <i class="bi bi-people-fill"></i>

                            <span>
                                Reddy Directory
                            </span>

                            <small>
                                Professionals & Businesses
                            </small>
                        </div>

                    </div>

                </div>


                <div class="pl-community-visual">

                    <div class="pl-community-circle large">

                        <i class="bi bi-people-fill"></i>

                    </div>

                    <div class="pl-community-circle small one">
                        <i class="bi bi-person-badge"></i>
                    </div>

                    <div class="pl-community-circle small two">
                        <i class="bi bi-building"></i>
                    </div>

                    <div class="pl-community-circle small three">
                        <i class="bi bi-briefcase"></i>
                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================================
         NEAR ME
    ====================================================== -->

    <section class="pl-near-me-section">

        <div class="pl-directory-container">

            <div class="pl-near-me-box">

                <div class="pl-near-me-icon">
                    <i class="bi bi-geo-alt-fill"></i>
                </div>

                <div class="pl-near-me-content">

                    <span>
                        LOCATION DISCOVERY
                    </span>

                    <h2>
                        Find Professionals & Businesses Near You
                    </h2>

                    <p>
                        Users can discover registered businesses and
                        professionals near their current location where
                        location access is permitted.
                    </p>

                </div>

                <button type="button"
                        id="nearMeButton"
                        class="pl-near-me-button">

                    <i class="bi bi-crosshair"></i>
                    Explore Near Me

                </button>

            </div>

        </div>

    </section>


    <!-- =====================================================
         ADD PROFILE / BUSINESS
    ====================================================== -->

    <section class="pl-add-directory-section">

        <div class="pl-directory-container">

            <div class="pl-add-directory-grid">


                <!-- PROFESSIONAL -->

                <div class="pl-add-card professional">

                    <div class="pl-add-card-icon">
                        <i class="bi bi-person-plus-fill"></i>
                    </div>

                    <span>
                        FOR PROFESSIONALS
                    </span>

                    <h2>
                        Add Your Professional Profile
                    </h2>

                    <p>
                        Registered users can submit their professional
                        information and connect with people looking for
                        relevant expertise.
                    </p>

                    <div class="pl-add-items">

                        <span>Profession</span>
                        <span>Specialisation</span>
                        <span>Experience</span>
                        <span>Organisation</span>
                        <span>Services</span>
                        <span>Location</span>

                    </div>

                    <a href="#"
                       class="pl-add-button">
                        Register as Professional
                        <i class="bi bi-arrow-right"></i>
                    </a>

                </div>


                <!-- BUSINESS -->

                <div class="pl-add-card business">

                    <div class="pl-add-card-icon">
                        <i class="bi bi-shop-window"></i>
                    </div>

                    <span>
                        FOR BUSINESS OWNERS
                    </span>

                    <h2>
                        List Your Business
                    </h2>

                    <p>
                        Business owners can submit their business details,
                        products, services and location for directory
                        consideration.
                    </p>

                    <div class="pl-add-items">

                        <span>Business Name</span>
                        <span>Category</span>
                        <span>Products</span>
                        <span>Services</span>
                        <span>Address</span>
                        <span>Website</span>

                    </div>

                    <a href="#"
                       class="pl-add-button">
                        Add Business Listing
                        <i class="bi bi-arrow-right"></i>
                    </a>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================================
         APPROVAL & PRIVACY
    ====================================================== -->

    <section class="pl-directory-trust">

        <div class="pl-directory-container">

            <div class="pl-trust-grid">


                <div class="pl-trust-card">

                    <div class="pl-trust-icon green">
                        <i class="bi bi-patch-check-fill"></i>
                    </div>

                    <div>

                        <h3>
                            Approval & Verification
                        </h3>

                        <p>
                            New professional and business listings can be
                            reviewed by the authorised admin before
                            publication.
                        </p>

                        <div class="pl-status-list">

                            <span>Pending</span>
                            <span>Approved</span>
                            <span>Requires Changes</span>
                            <span>Rejected</span>

                        </div>

                    </div>

                </div>


                <div class="pl-trust-card">

                    <div class="pl-trust-icon blue">
                        <i class="bi bi-shield-lock-fill"></i>
                    </div>

                    <div>

                        <h3>
                            Privacy & Contact Controls
                        </h3>

                        <p>
                            Personal contact details should only be displayed
                            according to user consent, directory settings,
                            community rules and admin approval.
                        </p>

                        <div class="pl-privacy-list">

                            <span>
                                <i class="bi bi-check"></i>
                                User Consent
                            </span>

                            <span>
                                <i class="bi bi-check"></i>
                                Directory Settings
                            </span>

                            <span>
                                <i class="bi bi-check"></i>
                                Community Rules
                            </span>

                            <span>
                                <i class="bi bi-check"></i>
                                Admin Approval
                            </span>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================================
         FINAL CTA
    ====================================================== -->

    <section class="pl-directory-final">

        <div class="pl-directory-container">

            <span class="pl-directory-final-icon">
                <i class="bi bi-diagram-3-fill"></i>
            </span>

            <h2>
                Build Stronger Community Connections
            </h2>

            <p>
                Discover professionals, support community businesses and
                connect with trusted service providers through PeopleLink.
            </p>

            <div class="pl-directory-final-buttons">

                <a href="#directory-search"
                   class="pl-directory-btn primary">
                    <i class="bi bi-search"></i>
                    Search Directory
                </a>

                <a href="#"
                   class="pl-directory-btn light">
                    <i class="bi bi-person-plus"></i>
                    Add Professional Profile
                </a>

                <a href="#"
                   class="pl-directory-btn light">
                    <i class="bi bi-shop"></i>
                    List Your Business
                </a>

            </div>

        </div>

    </section>

</div>



<script>
// Directory Home: real links (search, categories, add profile, near me)
document.addEventListener('DOMContentLoaded', function () {
  var R = 'bussiness/professional-and-business-directory-search-results.php';
  var btn = document.getElementById('directorySearchBtn');
  if (btn) btn.addEventListener('click', function (e) {
    e.preventDefault(); e.stopImmediatePropagation();
    var q = new URLSearchParams();
    var k = document.getElementById('directoryKeyword'); if (k && k.value.trim()) q.set('keyword', k.value.trim());
    var v = function (id) { var el = document.getElementById(id); return el && el.value ? el.value : ''; };
    var p = v('professionFilter'), b = v('businessFilter'), t = v('serviceFilter');
    if (p && !b) { q.set('category', p); q.set('profile_type', 'Professional'); }
    else if (b && !p) { q.set('category', b); q.set('profile_type', 'Business'); }
    else if (p) q.set('category', p);
    if (t && !q.get('profile_type')) q.set('profile_type', t);
    if (v('stateFilter')) q.set('state', v('stateFilter'));
    if (v('cityFilter')) q.set('city', v('cityFilter'));
    if (v('districtFilter')) q.set('area', v('districtFilter'));
    location.href = R + '?' + q.toString();
  }, true);
  var kw = document.getElementById('directoryKeyword');
  if (kw) kw.addEventListener('keydown', function (e) { if (e.key === 'Enter' && btn) { e.preventDefault(); btn.click(); } });
  document.querySelectorAll('.pl-add-card.professional a.pl-add-button').forEach(function (a) { a.href = 'bussiness/submit-professional-business-listing.php?type=Professional'; });
  document.querySelectorAll('.pl-add-card.business a.pl-add-button').forEach(function (a) { a.href = 'bussiness/submit-professional-business-listing.php?type=Business'; });
  var nm = document.getElementById('nearMeButton');
  if (nm) nm.addEventListener('click', function (e) { e.stopImmediatePropagation(); location.href = 'near-me.php'; }, true);
});
</script>
<?php include 'footer.php'; ?>
