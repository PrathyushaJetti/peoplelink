<?php
// Page – Saved Jobs (live: jobs_saved / jobs_unsave backend actions; saved in the member's account)
require_once dirname(__DIR__) . '/_web.php';
web_require_login();
web_require_community();
$_REQUEST['per'] = 50; $_REQUEST['page'] = 1;
$saved = web_call('jobs_saved', ['per' => 50]);
$savedJobs = array_map('web_job_card', $saved['items'] ?? []);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Manage your saved job opportunities on PeopleLink.">
  <title>PeopleLink | Saved Jobs</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="header.css">
  <link rel="stylesheet" href="saved-jobs.css">
  <link rel="stylesheet" href="footer.css">
</head>
<body>
  <!-- PEOPLELINK HEADER -->
  <?php include __DIR__ . '/../_site_header.php'; ?>

  <main class="sj-page">
    <section class="sj-hero">
      <div class="sj-container sj-hero-inner">
        <div class="sj-hero-copy">
          <span class="sj-eyebrow"><i class="fa-solid fa-bookmark"></i> PEOPLELINK CAREER NETWORK</span>
          <h1>Saved Jobs</h1>
          <p>Keep promising opportunities close. Revisit, compare and apply when you’re ready.</p>
          <div class="sj-hero-points">
            <span><i class="fa-solid fa-check-circle"></i> Your shortlist in one place</span>
            <span><i class="fa-solid fa-bell"></i> Keep an eye on closing dates</span>
          </div>
        </div>
        <div class="sj-hero-art" aria-hidden="true">
          <div class="sj-art-card"><i class="fa-solid fa-bookmark"></i><span class="sj-art-line long"></span><span class="sj-art-line"></span><span class="sj-art-line short"></span></div>
          <span class="sj-art-bubble bubble-one"><i class="fa-solid fa-briefcase"></i></span>
          <span class="sj-art-bubble bubble-two"><i class="fa-solid fa-star"></i></span>
        </div>
      </div>
    </section>

    <section class="sj-container sj-content">
      <div class="sj-heading-row">
        <div>
          <span class="sj-kicker">YOUR CAREER SHORTLIST</span>
          <h2>Jobs you’ve saved</h2>
          <p>Check availability and take the next step before an opportunity closes.</p>
        </div>
        <a href="job-search-results.php" class="sj-btn sj-btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Browse Jobs</a>
      </div>

      <div class="sj-summary-row">
        <div class="sj-summary-card"><span class="sj-summary-icon blue"><i class="fa-solid fa-bookmark"></i></span><div><small>Saved Jobs</small><strong id="savedCount">4</strong></div></div>
        <div class="sj-summary-card"><span class="sj-summary-icon green"><i class="fa-solid fa-circle-check"></i></span><div><small>Still Active</small><strong id="activeCount">3</strong></div></div>
        <div class="sj-summary-card"><span class="sj-summary-icon orange"><i class="fa-regular fa-clock"></i></span><div><small>Closing Soon</small><strong id="closingCount">1</strong></div></div>
      </div>

      <div class="sj-toolbar">
        <div class="sj-filter-tabs" role="group" aria-label="Filter saved jobs">
          <button class="sj-filter-tab active" type="button" data-filter="all">All Saved <span id="allTabCount">4</span></button>
          <button class="sj-filter-tab" type="button" data-filter="community">Community Jobs</button>
          <button class="sj-filter-tab" type="button" data-filter="global">Global Jobs</button>
        </div>
        <label class="sj-sort-wrap"><i class="fa-solid fa-arrow-down-wide-short"></i><span class="sr-only">Sort saved jobs</span>
          <select id="sortJobs">
            <option value="latest">Latest Saved</option>
            <option value="closing">Closing Soon</option>
          </select>
        </label>
      </div>

      <div class="sj-results-line"><strong id="resultsCount">4 saved jobs</strong><span>Availability may change as employers update listings.</span></div>

                <div class="sj-job-list" id="savedJobList">
                <?php foreach ($savedJobs as $j):
                    $g = $j['scope'] === 'global';
                    $st = !empty($j['accepting_applications']) ? 'active' : (!empty($j['expired']) ? 'expired' : 'closed');
                    $stLabel = ['active' => 'Active', 'expired' => 'Expired', 'closed' => 'Job Closed'][$st]; ?>
                    <article class="sj-job-card" data-id="<?= (int)$j['id'] ?>" data-type="<?= $g ? 'global' : 'community' ?>" data-saved="<?= h(substr((string)($j['saved_at'] ?? $j['created_at']), 0, 10)) ?>" data-closing="<?= h($j['closing_date'] ?: '9999-12-31') ?>" data-status="<?= $st ?>">
                        <div class="sj-job-main">
                            <div class="sj-company-mark<?= $g ? ' global' : '' ?>"><i class="fa-solid <?= $g ? 'fa-earth-asia' : 'fa-building' ?>"></i></div>
                            <div class="sj-job-info">
                                <div class="sj-badge-row"><span class="sj-type-badge<?= $g ? ' global' : '' ?>"><?= $g ? 'Global Job' : 'Community Job' ?></span><?php if (!$g && $j['community']): ?><span class="sj-community-tag"><i class="fa-solid fa-users"></i> <?= h($j['community']) ?></span><?php endif; ?><span class="sj-status <?= $st ?>"><i class="fa-solid fa-circle"></i> <?= $stLabel ?></span></div>
                                <h3><?= h($j['title']) ?></h3>
                                <p class="sj-company"><?= h($j['company']) ?></p>
                                <div class="sj-meta-grid">
                                    <span><i class="fa-solid fa-location-dot"></i> <?= h($j['location']) ?></span>
                                    <span><i class="fa-solid fa-briefcase"></i> <?= h($j['experience'] ?: 'Not specified') ?></span>
                                    <span><i class="fa-regular fa-clock"></i> <?= h($j['job_type']) ?></span>
                                    <span><i class="fa-solid fa-laptop"></i> <?= h($j['work_mode']) ?></span>
                                </div>
                                <div class="sj-job-bottom"><span class="sj-salary"><i class="fa-solid fa-indian-rupee-sign"></i> <?= h($j['salary_text'] ?: 'Salary not disclosed') ?></span><span><i class="fa-regular fa-calendar"></i> Posted <?= h(date('d M Y', strtotime($j['created_at']))) ?></span><?php if ($j['closing_date']): ?><span><i class="fa-solid fa-hourglass-half"></i> Closes <?= h(date('d M Y', strtotime($j['closing_date']))) ?></span><?php endif; ?></div>
                            </div>
                        </div>
                        <div class="sj-card-actions"><a class="sj-btn sj-btn-outline" href="job-details.php?id=<?= (int)$j['id'] ?>"><i class="fa-regular fa-eye"></i> View Details</a><?php if ($st === 'active' && empty($j['applied'])): ?><a class="sj-btn sj-btn-primary" href="job-details.php?id=<?= (int)$j['id'] ?>#apply"><i class="fa-solid fa-paper-plane"></i> Apply Now</a><?php elseif (!empty($j['applied'])): ?><a class="sj-btn sj-btn-outline" href="my-applications.php"><i class="fa-solid fa-circle-check"></i> Applied</a><?php endif; ?><button class="sj-remove" type="button" data-remove data-job-id="<?= (int)$j['id'] ?>" aria-label="Remove <?= h($j['title']) ?> from saved jobs"><i class="fa-solid fa-bookmark"></i> Remove from Saved</button></div>
                    </article>
                <?php endforeach; ?>
                </div>

      <section class="sj-empty" id="savedEmpty" hidden>
        <div class="sj-empty-icon"><i class="fa-regular fa-bookmark"></i></div>
        <h3>You have not saved any jobs yet.</h3>
        <p>Save interesting opportunities while browsing and they’ll appear here for easy access.</p>
        <a href="job-search-results.php" class="sj-btn sj-btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Browse Jobs</a>
      </section>
    </section>
  </main>

<!-- =====================================================
     PEOPLELINK FOOTER
====================================================== -->

<div class="pl-footer-main">

    <div class="pl-footer-container">

        <div class="pl-footer-grid">

            <!-- BRAND -->
            <div class="pl-footer-brand">

                <a href="index.php" class="pl-footer-logo">
                    <img src="images/logo.jpeg?v=plc1" alt="PeopleLink">
                </a>

                <p>
                    PeopleLink brings communities together,
                    helping people connect with family,
                    discover opportunities, build relationships
                    and access trusted services.
                </p>

                <div class="pl-footer-social">

                    <a href="#" aria-label="Facebook">
                        <i class="fa-brands fa-facebook-f"></i>
                    </a>

                    <a href="#" aria-label="Instagram">
                        <i class="fa-brands fa-instagram"></i>
                    </a>

                    <a href="#" aria-label="LinkedIn">
                        <i class="fa-brands fa-linkedin-in"></i>
                    </a>

                    <a href="#" aria-label="YouTube">
                        <i class="fa-brands fa-youtube"></i>
                    </a>

                    <a href="#" aria-label="X">
                        <i class="fa-brands fa-x-twitter"></i>
                    </a>

                </div>
            </div>


            <!-- PEOPLELINK -->
            <div class="pl-footer-column">

                <h3>PeopleLink</h3>

                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="#communityList">Our Communities</a></li>
                    <li><a href="service.php">Our Services</a></li>
                    <li><a href="#events">Events</a></li>
                    <li><a href="#contact">Contact Us</a></li>
                </ul>

            </div>


            <!-- COMMUNITY -->
            <div class="pl-footer-column">

                <h3>Community</h3>

                <ul>
                    <li><a href="#communityList">Matrimony &amp; Relationships</a></li>
                    <li><a href="#platformServices">Family &amp; Community</a></li>
                    <li><a href="jobs-home.php">Jobs &amp; Career</a></li>
                    <li><a href="#platformServices">Professionals &amp; Businesses</a></li>
                    <li><a href="#platformServices">Marketplace</a></li>
                    <li><a href="#events">Community Events</a></li>
                </ul>

            </div>


            <!-- SUPPORT -->
            <div class="pl-footer-column">

                <h3>Support</h3>

                <ul>
                    <li><a href="#help">Help Center</a></li>
                    <li><a href="#contact">Contact Support</a></li>
                    <li><a href="#faq">FAQs</a></li>
                    <li><a href="#privacy">Privacy Policy</a></li>
                    <li><a href="#terms">Terms &amp; Conditions</a></li>
                    <li><a href="#safety">Community Guidelines</a></li>
                </ul>

            </div>


            <!-- CONTACT -->
            <div class="pl-footer-contact">

                <h3>Get In Touch</h3>

                <a href="#contact" class="pl-contact-item">

                    <div class="pl-contact-icon">
                        <i class="fa-solid fa-location-dot"></i>
                    </div>

                    <div>
                        <span>Location</span>
                        <strong>India</strong>
                    </div>

                </a>

                <a href="mailto:info@peoplelink.com"
                   class="pl-contact-item">

                    <div class="pl-contact-icon">
                        <i class="fa-solid fa-envelope"></i>
                    </div>

                    <div>
                        <span>Email</span>
                        <strong>info@peoplelink.com</strong>
                    </div>

                </a>

                <a href="tel:+910000000000"
                   class="pl-contact-item">

                    <div class="pl-contact-icon">
                        <i class="fa-solid fa-phone"></i>
                    </div>

                    <div>
                        <span>Phone</span>
                        <strong>+91 00000 00000</strong>
                    </div>

                </a>

            </div>

        </div>
    </div>
</div>


<!-- COMMUNITY STRIP -->
<div class="pl-footer-community-strip">

    <div class="pl-footer-container">

        <div class="pl-community-strip-content">

            <div class="pl-strip-icon">
                <i class="fa-solid fa-people-group"></i>
            </div>

            <div>
                <strong>One Platform. Many Communities.</strong>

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


<!-- FOOTER BOTTOM -->
<div class="pl-footer-bottom">

    <div class="pl-footer-container">

        <div class="pl-copyright">
            &copy;
            <span id="plCopyrightYear"></span>
            PeopleLink Technologies Private Limited · <span class="pl-copy-domain">www.peoplelinkcommunities.com</span>.
            All Rights Reserved.
        </div>

        <div class="pl-footer-bottom-links">
            <a href="#privacy">Privacy</a>
            <a href="#terms">Terms</a>
            <a href="#cookies">Cookies</a>
        </div>

        <div class="pl-back-top">
            <button type="button"
                    id="plBackToTop"
                    aria-label="Back to top">
                <i class="fa-solid fa-arrow-up"></i>
            </button>
        </div>

    </div>


  <div class="sj-toast" id="sjToast" role="status" aria-live="polite"></div>
  <div class="sj-modal" id="jobModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="modalJobTitle">
    <div class="sj-modal-backdrop" data-close-modal></div>
    <div class="sj-modal-panel">
      <div class="sj-modal-head"><div><span class="sj-kicker">SAVED JOB DETAILS</span><h2 id="modalJobTitle">Job title</h2><p id="modalCompany">Company</p></div><button type="button" class="sj-modal-close" data-close-modal aria-label="Close details"><i class="fa-solid fa-xmark"></i></button></div>
      <div class="sj-modal-content" id="modalContent"></div>
      <div class="sj-modal-actions"><button type="button" class="sj-btn sj-btn-outline" data-close-modal>Close</button><a href="job-details.php" id="modalApply" class="sj-btn sj-btn-primary"><i class="fa-solid fa-paper-plane"></i> Apply Now</a></div>
    </div>
  </div>

  <script src="header.js"></script>
  <?= web_js_boot() ?><script src="saved-jobs.js?v=2"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {

    const year = document.getElementById("plCopyrightYear");

    if (year) {
        year.textContent = new Date().getFullYear();
    }

    const backToTop = document.getElementById("plBackToTop");

    if (backToTop) {
        backToTop.addEventListener("click", function () {
            window.scrollTo({
                top: 0,
                behavior: "smooth"
            });
        });
    }

});
</script>
<script src="js/jobs-global.js"></script>
</body>
</html>
