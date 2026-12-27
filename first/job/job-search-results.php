<?php
// Page 37 – Job Search Results (live data: same backend as the mobile app, matrimoney/includes/jobs_api.php)
require_once dirname(__DIR__) . '/_web.php';
require_once dirname(__DIR__) . '/_filters.php'; // Advanced filters

if (isset($_GET['job_title']) && !isset($_GET['designation'])) $_GET['designation'] = $_GET['job_title']; // links of the older search form
if (isset($_GET['visibility']) && !isset($_GET['scope'])) $_GET['scope'] = $_GET['visibility'];
unset($_GET['job_title'], $_GET['visibility']);
$keyword = trim($_GET['keyword'] ?? '');
$location = trim($_GET['location'] ?? '');
$jobType = trim($_GET['job_type'] ?? '');
$jobScope = trim($_GET['scope'] ?? 'all'); // all, community, global
if (!in_array($jobScope, ['community', 'global'], true)) { $jobScope = 'all'; unset($_GET['scope']); }
$sort = trim($_GET['sort'] ?? 'latest');
$category = trim($_GET['category'] ?? ''); // category slug (from Jobs home: Browse by Category)
$categoryName = '';
foreach (pl_categories('jobs') as $c) if ($category !== '' && ($c['slug'] === $category || (string)$c['id'] === $category)) $categoryName = $c['name'];
if ($categoryName === '') $category = '';

// Community jobs need a selected community; without one, only global jobs are shown.
if (!$webCid && $jobScope !== 'global') $jobScope = 'global';
$apiSort = ['latest' => 'latest', 'relevant' => 'relevant', 'salary_high' => 'salary_desc', 'salary_low' => 'salary_asc'][$sort] ?? 'latest';
$filters = ['keyword' => $keyword, 'location' => $location, 'job_type' => $jobType, 'sort' => $apiSort];
if (in_array($jobScope, ['community', 'global'], true)) $filters['visibility'] = $jobScope;
if ($category !== '') $filters['category'] = $category;
// Company, role, industry, qualification, employment type, work mode, experience, State / District / City, salary, dates
$jbCats = []; foreach (pl_categories('jobs') as $c) if (empty($c['parent_id'])) $jbCats[$c['slug'] ?: (string)$c['id']] = $c['name'];
$jbGroups = [
    ['title' => 'Job', 'icon' => 'fa-briefcase', 'fields' => [
        'category' => ['Job category', 'select', $jbCats],
        'scope' => ['Community / Global', 'select', ['community' => 'Community jobs', 'global' => 'Global jobs']],
        'employment_type' => ['Employment type', 'checks', pl_entity('job')['fields']['employment_type']['opts'] ?? PL_JOB_EMPLOYMENT],
        'work_mode' => ['Work mode', 'checks', ['On-site', 'Remote', 'Hybrid']],
        'experience' => ['Experience', 'checks', PL_JOB_EXPERIENCE],
        'joining',
        'community' => ['Posted by community', 'text', 'community', 'Any community'],
    ]],
    ['title' => 'Company & Role', 'icon' => 'fa-building', 'fields' => [
        'company', 'designation' => ['Job title / Designation', 'text', 'designation', 'e.g. Accountant'], 'industry', 'education_level', 'qualification', 'specialization' => ['Skills / Specialization', 'text', 'specialization', 'e.g. Java, Nursing'],
    ]],
    ['title' => 'Location', 'icon' => 'fa-location-dot', 'fields' => ['country', 'state', 'district', 'mandal', 'village', 'city', 'area']],
    ['title' => 'Salary & Dates', 'icon' => 'fa-indian-rupee-sign', 'fields' => [
        'salary' => ['Monthly salary (₹)', 'range', [0, null]],
        'posted_within' => ['Posted within', 'select', ['1' => 'Last 24 hours', '3' => 'Last 3 days', '7' => 'Last 7 days', '30' => 'Last 30 days']],
        'registered' => ['Posted between', 'date'],
        'closing' => ['Last date to apply between', 'date'],
    ]],
];
$jbAction = '/peoplelink/first/job/job-search-results.php';
$jbKeep = ['keyword', 'location', 'job_type', 'sort'];
foreach (['salary_min', 'salary_max', 'posted_within'] as $k) if (is_numeric($_GET[$k] ?? null) && $_GET[$k] > 0) $filters[$k] = $_GET[$k];
$jbArgs = [];
$jbExtra = preg_replace('/^ AND /', '', pl_flt_sql(pl_flt_jobs(), $_GET, $jbArgs)) ?: null;
$jbPage = max(1, (int)($_GET['page'] ?? 1));
$_REQUEST['per'] = 20; $_REQUEST['page'] = $jbPage;
$result = pl_jobs_list(web_ctx(), $filters, $jbExtra, $jbArgs);
plf_count_reply((int)$result['total']);
$filteredJobs = array_map('web_job_card', $result['items']);

function moneyRange($min, $max) {
    if (!$min && !$max) return 'Salary not disclosed';
    if (!$min || !$max) return '₹' . number_format((int)($min ?: $max)) . ' / month';
    return '₹'.number_format((int)$min).' – ₹'.number_format((int)$max).' / month';
}
function dateLabel($date) { return $date ? date('d M Y', strtotime($date)) : ''; }
$totalJobs = (int)$result['total'];
$displayJobs = $filteredJobs; // all 20 of this page (page numbers below)
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <!-- =====================================================
         BASIC META
    ====================================================== -->

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="description"
        content="PeopleLink — Connect, discover and belong to your community."
    >

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

 
    <title>
        PeopleLink | Connect • Discover • Belong
    </title>


    <!-- =====================================================
         GOOGLE FONTS
    ====================================================== -->

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap"
        rel="stylesheet"
    >


    <!-- =====================================================
         FONT AWESOME
    ====================================================== -->

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >
    <!-- =====================================================
         HEADER CSS
    ====================================================== -->

    <link
        rel="stylesheet"
        href="header.css"
    >

     <link
        rel="stylesheet"
        href="job-search-results.css?v=3"
    >

        <link
        rel="stylesheet"
        href="footer.css"
    >

</head>


<body>


<!-- =========================================================
     PEOPLELINK HEADER
========================================================= -->

<?php include __DIR__ . '/../_site_header.php'; ?>

<main class="pl-jobs-page">
<?= web_flash_html() ?>
    <section class="jobs-hero">
        <div class="jobs-container">
            <div class="hero-copy">
                <span class="eyebrow"><i class="fa-solid fa-people-group"></i> PEOPLELINK CAREER NETWORK</span>
                <h1>Find your next <span>opportunity.</span></h1>
                <p>Explore career opportunities shared by your community and employers across India.</p>
                <div class="hero-actions">
                    <a class="btn hero-post" href="<?= $webUid ? 'post-a-job.php' : h(DASHBOARD_URL . 'login.php?next=' . urlencode('/peoplelink/first/job/post-a-job.php')) ?>"><i class="fa-solid fa-plus"></i> Post a Job</a>
                    <?php if ($webUid): ?><a class="btn hero-mine" href="my-posted-jobs.php"><i class="fa-solid fa-list-check"></i> My Posted Jobs</a><?php endif; ?>
                </div>
            </div>
            <div class="hero-graphic" aria-hidden="true">
                <div class="hero-icon"><i class="fa-solid fa-briefcase"></i></div>
                <span class="float-icon float-one"><i class="fa-solid fa-user-tie"></i></span>
                <span class="float-icon float-two"><i class="fa-solid fa-location-dot"></i></span>
                <span class="float-icon float-three"><i class="fa-solid fa-arrow-trend-up"></i></span>
            </div>
        </div>
    </section>

    <section class="jobs-container results-area">
        <form class="filter-summary" id="filterForm" method="get" action="">
            <div class="summary-heading">
                <div>
                    <span class="section-kicker">YOUR SEARCH</span>
                    <h2>Job Search Results</h2>
                    <p>Review roles that match your selected filters.</p>
                </div>
                <a class="btn btn-outline" href="#plfPanel" data-plf-open="plfPanel"><i class="fa-solid fa-sliders"></i> Edit Filters</a>
            </div>
            <div class="summary-fields">
                <label class="summary-field"><span>Search Keyword</span><strong><i class="fa-solid fa-magnifying-glass"></i> <?= $keyword !== '' ? h($keyword) : 'All opportunities' ?></strong></label>
                <label class="summary-field"><span>Selected Location</span><strong><i class="fa-solid fa-location-dot"></i> <?= $location !== '' ? h($location) : 'Any location' ?></strong></label>
                <label class="summary-field"><span>Job Type</span><strong><i class="fa-solid fa-clock"></i> <?= $jobType !== '' ? h($jobType) : 'Any job type' ?></strong></label>
                <label class="summary-field"><span>Job Category</span><strong><i class="fa-solid fa-layer-group"></i> <?= $categoryName !== '' ? h($categoryName) : 'All categories' ?></strong></label>
                <label class="summary-field"><span>Job Network</span><strong><i class="fa-solid fa-earth-asia"></i> <?= $jobScope === 'all' ? 'Community + Global' : h(ucfirst($jobScope).' Jobs') ?></strong></label>
            </div>
            <input type="hidden" name="keyword" value="<?= h($keyword) ?>">
            <input type="hidden" name="location" value="<?= h($location) ?>">
            <input type="hidden" name="job_type" value="<?= h($jobType) ?>">
            <input type="hidden" name="scope" value="<?= h($jobScope) ?>">
            <input type="hidden" name="category" value="<?= h($category) ?>">
        </form>

        <div class="jb-layout">
        <?= plf_panel($jbGroups, ['action' => $jbAction, 'total' => $totalJobs, 'noun' => 'jobs', 'keep' => $jbKeep, 'community_id' => $webCid, 'title' => 'Filter Jobs']) ?>
        <div class="jb-main">
        <div class="results-toolbar">
            <div class="results-count"><strong><?= number_format($totalJobs) ?> Jobs Found</strong><span>Opportunities picked for your search</span></div>
            <label class="sort-control">Sort By
                <select id="sortJobsLinks" aria-label="Sort jobs" onchange="location.href=this.value">
                    <?php foreach (['latest' => 'Latest', 'relevant' => 'Most Relevant', 'salary_high' => 'Salary: High to Low', 'salary_low' => 'Salary: Low to High'] as $sv => $sl): ?>
                    <option value="<?= h(plf_url($jbAction, $_GET, ['sort' => $sv === 'latest' ? null : $sv])) ?>"<?= $sort === $sv ? ' selected' : '' ?>><?= $sl ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?= plf_toggle($jbGroups) ?>
        </div>
        <?= plf_chips($jbGroups, $jbAction, $_GET, $jbKeep) ?>

        <?php if ($totalJobs > 0): ?>
        <div class="job-list" id="jobList">
            <?php foreach ($displayJobs as $job): ?>
            <article class="job-card" data-salary="<?= (int)$job['salary_max'] ?>" data-date="<?= h($job['posted']) ?>">
                <div class="job-card-top">
                    <div class="company-mark"><?= h(strtoupper(substr($job['company'], 0, 1))) ?></div>
                    <div class="job-main">
                        <div class="job-tags">
                            <span class="job-type-tag"><?= h($job['scope']==='community'?'Community Job':'Global Job') ?></span>
                            <?php if ($job['scope']==='community' && $job['community']!==''): ?><span class="community-tag"><?= h($job['community']) ?> Community</span><?php endif; ?>
                        </div>
                        <h3><?= h($job['title']) ?></h3>
                        <p class="company-name"><?= h($job['company']) ?></p>
                    </div>
                    <button type="button" class="save-job<?= !empty($job['saved']) ? ' is-saved' : '' ?>" aria-pressed="<?= !empty($job['saved']) ? 'true' : 'false' ?>" aria-label="Save <?= h($job['title']) ?>" data-job-id="<?= (int)$job['id'] ?>"><?= !empty($job['saved']) ? '<i class="fa-solid fa-bookmark"></i><span>Saved</span>' : '<i class="fa-regular fa-bookmark"></i><span>Save Job</span>' ?></button>
                </div>
                <div class="job-meta">
                    <span><i class="fa-solid fa-location-dot"></i><?= h($job['location']) ?></span>
                    <span><i class="fa-solid fa-briefcase"></i><?= h($job['experience']) ?></span>
                    <span><i class="fa-solid fa-graduation-cap"></i><?= h($job['qualification']) ?></span>
                    <span><i class="fa-solid fa-clock"></i><?= h($job['job_type']) ?></span>
                    <span><i class="fa-solid fa-laptop"></i><?= h($job['work_mode']) ?></span>
                </div>
                <div class="job-card-bottom">
                    <div class="salary"><i class="fa-solid fa-indian-rupee-sign"></i><strong><?= h(moneyRange($job['salary_min'], $job['salary_max'])) ?></strong><small>Posted <?= h(dateLabel($job['posted'])) ?></small></div>
                    <div class="job-actions">
                        <a class="btn btn-outline" href="job-details.php?id=<?= (int)$job['id'] ?>">View Details <i class="fa-solid fa-arrow-right"></i></a>
                        <a class="btn btn-primary" href="job-details.php?id=<?= (int)$job['id'] ?>#apply">Apply Now</a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?= plf_pager($jbAction, $jbPage, (int)$result['total_pages']) ?>
        <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="fa-solid fa-magnifying-glass"></i></div>
            <h3>No jobs found matching your search.</h3>
            <p>Try changing your keyword, location or job type to discover more opportunities.</p>
            <div class="empty-actions"><a class="btn btn-primary" href="#plfPanel" data-plf-open="plfPanel"><i class="fa-solid fa-sliders"></i> Modify Filters</a><a class="btn btn-outline" href="job-search-results.php">View All Jobs</a></div>
        </div>
        <?php endif; ?>
        </div>
        </div>
    </section>
</main>
<style>
.jb-layout { display: grid; grid-template-columns: 310px minmax(0, 1fr); gap: 24px; align-items: start; margin-top: 8px; }
.jb-main { min-width: 0; }
.jb-main .results-toolbar { flex-wrap: wrap; gap: 12px; }
@media (max-width: 960px) { .jb-layout { grid-template-columns: 1fr; } }
</style>

    <!-- =====================================================
         MAIN FOOTER
    ====================================================== -->

    <div class="pl-footer-main">

        <div class="pl-footer-container">

            <div class="pl-footer-grid">


                <!-- =================================================
                     BRAND
                ================================================== -->

                <div class="pl-footer-brand">

                    <a
                        href="index.php"
                        class="pl-footer-logo"
                    >

                        <img
                            src="images/logo.jpeg?v=plc2"
                            alt="PeopleLink"
                        >

                    </a>


                    <p>
                        PeopleLink brings communities together,
                        helping people connect with family,
                        discover opportunities, build relationships
                        and access trusted services.
                    </p>


                    <!-- Social Media -->

                    <div class="pl-footer-social">

                        <a
                            href="#"
                            aria-label="Facebook"
                        >
                            <i class="fa-brands fa-facebook-f"></i>
                        </a>

                        <a
                            href="#"
                            aria-label="Instagram"
                        >
                            <i class="fa-brands fa-instagram"></i>
                        </a>

                        <a
                            href="#"
                            aria-label="LinkedIn"
                        >
                            <i class="fa-brands fa-linkedin-in"></i>
                        </a>

                        <a
                            href="#"
                            aria-label="YouTube"
                        >
                            <i class="fa-brands fa-youtube"></i>
                        </a>

                        <a
                            href="#"
                            aria-label="X"
                        >
                            <i class="fa-brands fa-x-twitter"></i>
                        </a>

                    </div>

                </div>



                <!-- =================================================
                     PEOPLELINK
                ================================================== -->

                <div class="pl-footer-column">

                    <h3>
                        PeopleLink
                    </h3>

                    <ul>

                        <li>
                            <a href="index.php">
                                Home
                            </a>
                        </li>

                        <li>
                            <a href="#about">
                                About Us
                            </a>
                        </li>

                        <li>
                            <a href="#communityList">
                                Our Communities
                            </a>
                        </li>

                        <li>
                            <a href="#platformServices">
                                Our Services
                            </a>
                        </li>

                        <li>
                            <a href="#events">
                                Events
                            </a>
                        </li>

                        <li>
                            <a href="#contact">
                                Contact Us
                            </a>
                        </li>

                    </ul>

                </div>



                <!-- =================================================
                     COMMUNITY
                ================================================== -->

                <div class="pl-footer-column">

                    <h3>
                        Community
                    </h3>

                    <ul>

                        <li>
                            <a href="#communityList">
                                Matrimony & Relationships
                            </a>
                        </li>

                        <li>
                            <a href="#platformServices">
                                Family & Community
                            </a>
                        </li>

                        <li>
                            <a href="#platformServices">
                                Jobs & Career
                            </a>
                        </li>

                        <li>
                            <a href="#platformServices">
                                Professionals & Businesses
                            </a>
                        </li>

                        <li>
                            <a href="#platformServices">
                                Marketplace
                            </a>
                        </li>

                        <li>
                            <a href="#events">
                                Community Events
                            </a>
                        </li>

                    </ul>

                </div>



                <!-- =================================================
                     SUPPORT
                ================================================== -->

                <div class="pl-footer-column">

                    <h3>
                        Support
                    </h3>

                    <ul>

                        <li>
                            <a href="#help">
                                Help Center
                            </a>
                        </li>

                        <li>
                            <a href="#contact">
                                Contact Support
                            </a>
                        </li>

                        <li>
                            <a href="#faq">
                                FAQs
                            </a>
                        </li>

                        <li>
                            <a href="#privacy">
                                Privacy Policy
                            </a>
                        </li>

                        <li>
                            <a href="#terms">
                                Terms & Conditions
                            </a>
                        </li>

                        <li>
                            <a href="#safety">
                                Community Guidelines
                            </a>
                        </li>

                    </ul>

                </div>



                <!-- =================================================
                     CONTACT
                ================================================== -->

                <div class="pl-footer-contact">

                    <h3>
                        Get In Touch
                    </h3>


                    <!-- Location -->

                    <a
                        href="#"
                        class="pl-contact-item"
                    >

                        <div class="pl-contact-icon">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>

                        <div>

                            <span>
                                Location
                            </span>

                            <strong>
                                India
                            </strong>

                        </div>

                    </a>


                    <!-- Email -->

                    <a
                        href="mailto:info@peoplelink.com"
                        class="pl-contact-item"
                    >

                        <div class="pl-contact-icon">
                            <i class="fa-solid fa-envelope"></i>
                        </div>

                        <div>

                            <span>
                                Email
                            </span>

                            <strong>
                                info@peoplelink.com
                            </strong>

                        </div>

                    </a>


                    <!-- Phone -->

                    <a
                        href="tel:+910000000000"
                        class="pl-contact-item"
                    >

                        <div class="pl-contact-icon">
                            <i class="fa-solid fa-phone"></i>
                        </div>

                        <div>

                            <span>
                                Phone
                            </span>

                            <strong>
                                +91 00000 00000
                            </strong>

                        </div>

                    </a>


                </div>

            </div>

        </div>

    </div>



    <!-- =====================================================
         COMMUNITY STRIP
    ====================================================== -->

    <div class="pl-footer-community-strip">

        <div class="pl-footer-container">

            <div class="pl-community-strip-content">

                <div class="pl-strip-icon">

                    <i class="fa-solid fa-people-group"></i>

                </div>

                <div>

                    <strong>
                        One Platform. Many Communities.
                    </strong>

                    <span>
                        Bringing people, families and opportunities
                        closer together.
                    </span>

                </div>

            </div>


            <div class="pl-strip-items">

                <span>
                    <i class="fa-solid fa-heart"></i>
                    Relationships
                </span>

                <span>
                    <i class="fa-solid fa-briefcase"></i>
                    Opportunities
                </span>

                <span>
                    <i class="fa-solid fa-store"></i>
                    Businesses
                </span>

                <span>
                    <i class="fa-solid fa-calendar-days"></i>
                    Events
                </span>

            </div>

        </div>

    </div>



    <!-- =====================================================
         FOOTER BOTTOM
    ====================================================== -->

    <?php include (is_file(__DIR__ . '/_parent_company.php') ? __DIR__ : (is_file(dirname(__DIR__) . '/_parent_company.php') ? dirname(__DIR__) : dirname(__DIR__, 3) . '/first')) . '/_parent_company.php'; /* Parent company */ ?>
    <div class="pl-footer-bottom">

        <div class="pl-footer-container">

            <div class="pl-copyright">

                ©
                <span id="plCopyrightYear"></span>
                PeopleLink Technologies Private Limited · <span class="pl-copy-domain">www.peoplelinkcommunities.com</span>.
                All Rights Reserved.

            </div>


            <div class="pl-footer-bottom-links">

                <a href="#privacy">
                    Privacy
                </a>

                <a href="#terms">
                    Terms
                </a>

                <a href="#cookies">
                    Cookies
                </a>

            </div>


            <div class="pl-back-top">

                <button
                    type="button"
                    id="plBackToTop"
                    aria-label="Back to top"
                >

                    <i class="fa-solid fa-arrow-up"></i>

                </button>

            </div>

        </div>

    </div>

</footer>

<script src="header.js"></script>
<?= web_js_boot() ?>
<script src="job-search-results.js?v=2"></script>
<script src="js/jobs-global.js"></script>
</body>
</html>
