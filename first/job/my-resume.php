<?php
// My Resume & Job Profile (Jobs specification 13, 14, 38): resume upload / replace / download / delete,
// candidate profile used for applications and recommended jobs, and employers the member has blocked.
// Same backend actions as the app: jobs_resume_*, jobs_candidate_profile(_save), jobs_blocked_employers, jobs_unblock_employer.
require_once dirname(__DIR__) . '/_web.php';
web_require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = (string)($_POST['do'] ?? '');
    $map = ['upload' => 'jobs_resume_upload', 'delete_resume' => 'jobs_resume_delete', 'profile' => 'jobs_candidate_profile_save', 'unblock' => 'jobs_unblock_employer'];
    if (isset($map[$do])) web_post($map[$do], 'my-resume.php' . ($do === 'unblock' ? '#blocked' : ($do === 'profile' ? '#profile' : '')));
}

$profile = pl_job_candidate($webUid);
$resume = $profile['resume'];
$blocked = web_call('jobs_blocked_employers')['employers'] ?? [];
$cats = pl_categories('jobs');
$maxMb = max(1, (int)pl_setting('max_upload_mb'));
$filled = count(array_filter([$resume, $profile['qualification'], $profile['profession'], $profile['skills'], $profile['current_city'], $profile['preferred_location']]));
$pct = (int)round($filled / 6 * 100);
$kb = fn($b) => $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : max(1, round($b / 1024)) . ' KB';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Your resume and job profile on PeopleLink.">
  <title>PeopleLink | My Resume &amp; Job Profile</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="header.css">
  <link rel="stylesheet" href="saved-jobs.css">
  <link rel="stylesheet" href="my-resume.css?v=1">
  <link rel="stylesheet" href="footer.css">
</head>
<body>
  <!-- PEOPLELINK HEADER -->
  <?php include __DIR__ . '/../_site_header.php'; ?>

  <main class="sj-page mr-page">
    <section class="sj-hero">
      <div class="sj-container sj-hero-inner">
        <div class="sj-hero-copy">
          <span class="sj-eyebrow"><i class="fa-solid fa-id-card"></i> PEOPLELINK CAREER NETWORK</span>
          <h1>My Resume &amp; Job Profile</h1>
          <p>Keep your resume and job details up to date. They are used when you apply and to recommend jobs that match you.</p>
          <div class="sj-hero-points">
            <span><i class="fa-solid fa-lock"></i> Your resume is private</span>
            <span><i class="fa-solid fa-stars"></i> Better job recommendations</span>
          </div>
        </div>
        <div class="mr-progress" aria-label="Profile <?= $pct ?>% complete">
          <div class="mr-ring" style="--p:<?= $pct ?>"><strong><?= $pct ?>%</strong><span>complete</span></div>
        </div>
      </div>
    </section>

    <section class="sj-container mr-content">
      <?= web_flash_html() ?>
      <div class="mr-grid">
        <!-- Resume -->
        <section class="mr-card" id="resume">
          <div class="mr-card-head"><span class="sj-summary-icon blue"><i class="fa-solid fa-file-lines"></i></span><div><h2>Resume</h2><p>PDF, DOC or DOCX, up to <?= $maxMb ?> MB. Only employers you apply to and the PeopleLink team can see it.</p></div></div>
          <?php if ($resume): ?>
          <div class="mr-file">
            <span class="mr-file-icon"><i class="fa-solid <?= str_contains((string)$resume['mime'], 'pdf') ? 'fa-file-pdf' : 'fa-file-word' ?>"></i></span>
            <div class="mr-file-info"><strong><?= h($resume['name']) ?></strong><small><?= h($kb((int)$resume['size'])) ?> · Uploaded <?= h(date('d M Y', strtotime((string)$resume['updated_at']))) ?></small></div>
          </div>
          <div class="mr-actions">
            <a class="sj-btn sj-btn-outline" href="<?= h($resume['download_url']) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-download"></i> View / Download</a>
            <form method="post" data-confirm="Delete your saved resume?"><?= web_csrf_field() ?><input type="hidden" name="do" value="delete_resume"><button class="sj-btn mr-btn-danger" type="submit"><i class="fa-regular fa-trash-can"></i> Delete</button></form>
          </div>
          <?php else: ?>
          <div class="mr-empty"><i class="fa-regular fa-file"></i><span>No resume uploaded yet.</span></div>
          <?php endif; ?>
          <form class="mr-upload" method="post" enctype="multipart/form-data"><?= web_csrf_field() ?><input type="hidden" name="do" value="upload">
            <label class="mr-drop" for="resumeFile"><i class="fa-solid fa-cloud-arrow-up"></i><strong><?= $resume ? 'Replace resume' : 'Upload resume' ?></strong><span id="resumeName">Choose a PDF, DOC or DOCX file</span>
              <input type="file" id="resumeFile" name="resume" required accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"></label>
            <button class="sj-btn sj-btn-primary" type="submit"><i class="fa-solid fa-upload"></i> <?= $resume ? 'Replace Resume' : 'Upload Resume' ?></button>
          </form>
        </section>

        <!-- Account details (from the PeopleLink account, not stored twice) -->
        <section class="mr-card">
          <div class="mr-card-head"><span class="sj-summary-icon green"><i class="fa-solid fa-user"></i></span><div><h2>Basic Details</h2><p>From your PeopleLink account. Employers see these when you apply.</p></div></div>
          <dl class="mr-facts">
            <div><dt>Full Name</dt><dd><?= h($profile['full_name'] ?: '—') ?></dd></div>
            <div><dt>Mobile</dt><dd><?= h($profile['mobile'] ?: '—') ?></dd></div>
            <div><dt>Email</dt><dd><?= h($profile['email'] ?: '—') ?></dd></div>
          </dl>
          <a class="mr-link" href="/peoplelink/first/profile/edit-profile.php"><i class="fa-solid fa-pen"></i> Edit account details</a>
        </section>
      </div>

      <!-- Job profile -->
      <section class="mr-card" id="profile">
        <div class="mr-card-head"><span class="sj-summary-icon orange"><i class="fa-solid fa-briefcase"></i></span><div><h2>Job Profile</h2><p>Used to fill your applications and to recommend matching jobs on the Jobs home page.</p></div></div>
        <form method="post" class="mr-form"><?= web_csrf_field() ?><input type="hidden" name="do" value="profile">
          <label>Qualification<input name="qualification" maxlength="160" value="<?= h($profile['qualification']) ?>" placeholder="e.g. B.Com, B.Tech, MBA"></label>
          <label>Current Profession<input name="profession" maxlength="160" value="<?= h($profile['profession']) ?>" placeholder="e.g. Accountant, Software Developer"></label>
          <label>Experience (years)<input name="experience_years" type="number" min="0" max="60" step="0.5" value="<?= h($profile['experience_years'] ?? '') ?>" placeholder="e.g. 2"></label>
          <label>Current City<input name="current_city" maxlength="120" value="<?= h($profile['current_city']) ?>" placeholder="e.g. Hyderabad"></label>
          <label>Preferred Location<input name="preferred_location" maxlength="160" value="<?= h($profile['preferred_location']) ?>" placeholder="e.g. Hyderabad, Bengaluru or Remote"></label>
          <label>Preferred Job Category<select name="preferred_category_id"><option value="">Any category</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$c['id'] === (int)$profile['preferred_category_id'] ? ' selected' : '' ?>><?= h($c['name']) ?></option><?php endforeach; ?></select></label>
          <label>Preferred Work Mode<select name="preferred_work_mode"><option value="">Any</option><?php foreach (['On-site', 'Remote', 'Hybrid'] as $m): ?><option<?= $profile['preferred_work_mode'] === $m ? ' selected' : '' ?>><?= $m ?></option><?php endforeach; ?></select></label>
          <label class="mr-wide">Skills<textarea name="skills" rows="3" maxlength="2000" placeholder="Separate skills with commas, e.g. Tally, Excel, GST"><?= h($profile['skills']) ?></textarea></label>
          <div class="mr-wide mr-form-actions"><button class="sj-btn sj-btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save Job Profile</button><a class="sj-btn sj-btn-outline" href="jobs-home.php#plj-for-you"><i class="fa-solid fa-stars"></i> See Recommended Jobs</a></div>
        </form>
      </section>

      <!-- Blocked employers -->
      <section class="mr-card" id="blocked">
        <div class="mr-card-head"><span class="sj-summary-icon blue"><i class="fa-solid fa-ban"></i></span><div><h2>Blocked Employers</h2><p>You do not see jobs from employers you have blocked.</p></div></div>
        <?php if (!$blocked): ?>
          <div class="mr-empty"><i class="fa-regular fa-face-smile"></i><span>You have not blocked any employer.</span></div>
        <?php else: foreach ($blocked as $b): ?>
          <div class="mr-blocked-row">
            <div><strong><?= h($b['company_name'] ?: $b['name'] ?: 'Employer') ?></strong><small>Blocked on <?= h(date('d M Y', strtotime((string)$b['blocked_at']))) ?></small></div>
            <form method="post"><?= web_csrf_field() ?><input type="hidden" name="do" value="unblock"><input type="hidden" name="employer_id" value="<?= (int)$b['employer_id'] ?>"><button class="sj-btn sj-btn-outline" type="submit"><i class="fa-solid fa-unlock"></i> Unblock</button></form>
          </div>
        <?php endforeach; endif; ?>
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
                    <img src="images/logo.jpeg?v=plc2" alt="PeopleLink">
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
<?php include (is_file(__DIR__ . '/_parent_company.php') ? __DIR__ : (is_file(dirname(__DIR__) . '/_parent_company.php') ? dirname(__DIR__) : dirname(__DIR__, 3) . '/first')) . '/_parent_company.php'; /* Issue 14: parent company */ ?>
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


  <script src="header.js"></script>
  <script>
  document.querySelectorAll('form[data-confirm]').forEach(function (f) { f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); }); });
  var rf = document.getElementById('resumeFile');
  if (rf) rf.addEventListener('change', function () { document.getElementById('resumeName').textContent = rf.files.length ? rf.files[0].name : 'Choose a PDF, DOC or DOCX file'; });
  </script>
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
