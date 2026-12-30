<?php
// Page 40 – Post a Job / Edit Job (live: jobs_create, or jobs_update with ?edit=ID → admin approval queue)
require_once dirname(__DIR__) . '/_web.php';
web_require_login();
web_require_community();

$errors = [];
$success = false;
$submittedJob = null;
// Edit mode: only the poster's own job, and not a closed one (closed jobs are renewed from My Posted Jobs)
$editId = (int)($_GET['edit'] ?? 0);
$editJob = $editId ? pl_api_own(pl_entity('job'), $editId, $webUid) : null;
if ($editId && (!$editJob || $editJob['status'] === 'closed')) { flash($editJob ? 'This job is closed. Renew it to make changes.' : 'Job not found.', 'error'); header('Location: my-posted-jobs.php'); exit; }
$jobCats = pl_categories('jobs');
$jobOpts = pl_entity('job')['fields'];
$optList = fn($col) => pl_opts($jobOpts[$col]); // value => label, the same choices the backend accepts
// who can see the job: this community, or all of them (a global job may need a package, see Settings)
$pjScope = $editJob['visibility_type'] ?? (($_GET['for'] ?? '') === 'global' ? 'global' : 'community');
$pjNeedPackage = pl_setting('jobs_global_requires_package') && !pl_jobs_is_admin($webUser) && ($editJob['visibility_type'] ?? '') !== 'global' && pl_job_remaining($webUid) < 1;
function pj_options(array $opts, string $placeholder): string {
    $h = '<option value="">' . h($placeholder) . '</option>';
    foreach ($opts as $v => $l) $h .= '<option value="' . h($v) . '">' . h($l) . '</option>';
    return $h;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) {
        $errors[] = 'Your session expired. Please submit the form again.';
    } else {
        $in = array_map(fn($v) => is_string($v) ? trim($v) : '', $_POST);
        $mobile = preg_replace('/[\s-]/', '', $in['contact_mobile'] ?? '');
        $email = $in['application_email'] ?? ''; $url = $in['application_url'] ?? ''; $wa = $in['whatsapp'] ?? '';
        $pjScope = ($in['visibility_type'] ?? '') === 'global' ? 'global' : 'community';
        if (($in['experience'] ?? '') === '') $errors[] = 'Choose the required experience.';
        foreach (['job_title' => 'Job title', 'company_name' => 'Company name', 'job_location' => 'Job location', 'job_description' => 'Job description', 'contact_name' => 'Contact person name'] as $k => $label)
            if (($in[$k] ?? '') === '') $errors[] = "$label is required.";
        if ($email === '' && $url === '' && $wa === '') $errors[] = 'Contact to Apply: add at least one of Email ID, Application URL or WhatsApp Number.';
        if ($mobile !== '' && !preg_match('/^\+?\d{10,13}$/', $mobile)) $errors[] = 'Enter a valid mobile number (10 digits).';
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid Email ID.';
        $file = $_FILES['job_resume'] ?? null;
        $hasFile = $file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $stored = null;
        if (!$errors && $hasFile) { $stored = pl_job_resume_store($file); if (!empty($stored['error'])) { $errors[] = $stored['error']; $stored = null; } }
    }
    if (!$errors) {
        $place = array_map('trim', explode(',', $in['job_location']));
        $other = 0; foreach ($jobCats as $c) if (($c['slug'] ?? '') === 'other') $other = (int)$c['id'];
        $map = [
            'visibility_type' => $pjScope, 'job_title' => $in['job_title'], 'company_name' => $in['company_name'],
            'location' => $in['job_location'], 'city' => $place[0] ?? '', 'state' => $place[1] ?? '',
            'experience' => $in['experience'], 'description' => $in['job_description'],
            'contact_person' => $in['contact_name'], 'contact_mobile' => $mobile, 'contact_email' => $email,
            'application_email' => $email, 'application_url' => $url, 'whatsapp' => $wa, 'apply_via' => 'all',
        ];
        // the short form has no category / type / mode: new jobs get the defaults, edits keep what is saved
        if (!$editJob) $map += ['category_id' => $other ?: (int)(end($jobCats)['id'] ?? 0), 'employment_type' => 'Full Time', 'work_mode' => 'On-site', 'openings' => 1];
        $r = web_call($editJob ? 'jobs_update' : 'jobs_create', $map + ['csrf' => $_POST['csrf']] + ($editJob ? ['id' => $editId] : []), true);
        if (!empty($r['error'])) {
            $errors[] = $r['error'];
            if ($stored) pl_job_resume_unlink($stored['path']);
        } else {
            $it = $r['item'] ?? [];
            $jid = (int)($it['id'] ?? $editId);
            if ($stored && $jid) {
                $prev = $editJob['resume_path'] ?? null;
                pl_entity_update(pl_entity('job'), $jid, ['resume_path' => $stored['path'], 'resume_name' => $stored['name'],
                    'resume_url' => DASHBOARD_URL . 'api.php?action=jobs_resume_download&job_id=' . $jid]);
                if ($prev && $prev !== $stored['path']) pl_job_resume_unlink($prev);
            }
            $success = true;
            $submittedJob = ['title' => $it['job_title'] ?? $map['job_title'], 'company' => $it['company_name'] ?? $map['company_name'],
                'visibility' => $it['visibility_type'] ?? 'community', 'id' => $jid, 'warning' => $r['warning'] ?? '', 'message' => $r['message'] ?? ''];
        }
    }
}
$jsOld = (!$success && $_SERVER['REQUEST_METHOD'] === 'POST') ? array_diff_key($_POST, ['csrf' => 1]) : [];
// Edit mode, first visit: fill the form from the saved job
if ($editJob && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $d = json_decode((string)($editJob['details'] ?? ''), true) ?: [];
    $jsOld = [
        'job_title' => $editJob['job_title'], 'company_name' => $editJob['company_name'],
        'job_location' => $editJob['location'] ?: trim($editJob['city'] . ', ' . $editJob['state'], ', '),
        'experience' => $editJob['experience'], 'job_description' => $editJob['description'],
        'contact_name' => $editJob['contact_person'], 'contact_mobile' => $d['contact_mobile'] ?? '',
        'application_email' => $editJob['application_email'] ?: ($d['contact_email'] ?? ''), 'application_url' => $editJob['application_url'] ?? '', 'whatsapp' => $editJob['whatsapp'],
    ];
}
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
        href="post-a-job.css?v=4"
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

<main class="pl-post-job">
    <section class="pj-hero">
        <div class="pj-container pj-hero-inner">
            <div>
                <span class="pj-eyebrow"><i class="fa-solid fa-people-group"></i> PEOPLELINK CAREER NETWORK</span>
                <h1>Post a job. Find the right people.</h1>
                <p>Share a job with your community or with all communities. It goes live after the admin approves it.</p>
            </div>
            <div class="pj-hero-art" aria-hidden="true"><div class="pj-art-main"><i class="fa-solid fa-briefcase"></i></div><span class="pj-art-bubble one"><i class="fa-solid fa-user-check"></i></span><span class="pj-art-bubble two"><i class="fa-solid fa-bullhorn"></i></span></div>
        </div>
    </section>

    <div class="pj-container pj-page-content">
        <?php if ($success): ?>
            <section class="pj-success-card">
                <div class="pj-success-icon"><i class="fa-solid fa-check"></i></div>
                <span class="pj-section-kicker">JOB RECEIVED</span>
                <h2><?= $editJob ? 'Job Updated' : 'Job Submitted Successfully' ?></h2>
                <p><strong><?= h($submittedJob['title']) ?></strong> at <?= h($submittedJob['company']) ?> has been <?= $editJob ? 'updated' : 'submitted' ?>.<?= $editJob && $submittedJob['message'] ? ' ' . h($submittedJob['message']) : '' ?></p><?php if (!empty($submittedJob['warning'])): ?><div class="pj-review-note payment-note"><i class="fa-solid fa-circle-info"></i><span><?= h($submittedJob['warning']) ?></span></div><?php endif; ?>
                <div class="pj-review-note"><i class="fa-solid fa-shield-halved"></i><span>Your job is under review and will be published after the admin approves it.</span></div>
                <?php if ($submittedJob['visibility'] === 'global'): ?><div class="pj-review-note payment-note"><i class="fa-solid fa-earth-asia"></i><span>This is a Global Job: members of all communities will see it once it is approved.</span></div><?php endif; ?>
                <div class="pj-success-actions"><a class="pj-btn pj-btn-outline" href="post-a-job.php">Post Another Job</a><a class="pj-btn pj-btn-primary" href="my-posted-jobs.php">View My Posted Jobs</a></div>
            </section>
        <?php else: ?>
            <?php if ($errors): ?><div class="pj-errors"><strong>Please review the following:</strong><ul><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

            <div class="pj-form-heading">
                <div><span class="pj-section-kicker">COMMUNITY AND GLOBAL JOBS</span><h2>Post a Job</h2><p>Fill in the details below. Your job is checked by the admin before it is published.</p></div>
            </div>

            <form id="postJobForm" class="pj-short-form" method="post" enctype="multipart/form-data" action="<?= $editJob ? 'post-a-job.php?edit=' . (int)$editId : '' ?>"><?= web_csrf_field() ?>
                <section class="pj-form-card">
                    <div class="pj-card-heading"><span class="pj-card-icon"><i class="fa-solid fa-briefcase"></i></span><div><h3>Job Details</h3><p>What the job is and where it is.</p></div></div>
                    <div class="pj-form-grid">
                        <div class="pj-field"><label for="job_title">Job Title <span>*</span></label><input id="job_title" name="job_title" required maxlength="150" placeholder="e.g. Accountant"></div>
                        <div class="pj-field"><label for="company_name">Company Name <span>*</span></label><input id="company_name" name="company_name" required maxlength="150" placeholder="Enter company or shop name"></div>
                        <div class="pj-field"><label for="job_location">Job Location <span>*</span></label><input id="job_location" name="job_location" required maxlength="150" placeholder="City, State"></div>
                        <div class="pj-field"><label for="experience">Required Experience <span>*</span></label><select id="experience" name="experience" required><?= pj_options($optList('experience'), 'Select experience') ?></select></div>
                        <div class="pj-field span-2"><label for="job_description">Job Description <span>*</span></label><textarea id="job_description" name="job_description" rows="5" required placeholder="Describe the work, timings, salary and any other details"></textarea></div>
                    </div>
                </section>

                <section class="pj-form-card">
                    <div class="pj-card-heading"><span class="pj-card-icon orange"><i class="fa-solid fa-eye"></i></span><div><h3>Who can see this job?</h3><p>Choose one community or all of them.</p></div></div>
                    <div class="pj-visibility-options">
                        <label class="pj-visibility-option"><input type="radio" name="visibility_type" value="community"<?= $pjScope !== 'global' ? ' checked' : '' ?>><span class="pj-radio-mark"></span><span class="pj-visibility-symbol"><i class="fa-solid fa-people-group"></i></span><span class="pj-visibility-copy"><strong>Community job</strong><small>Only members of <?= h($webComm['name']) ?></small></span></label>
                        <label class="pj-visibility-option"><input type="radio" name="visibility_type" value="global"<?= $pjScope === 'global' ? ' checked' : '' ?>><span class="pj-radio-mark"></span><span class="pj-visibility-symbol global"><i class="fa-solid fa-earth-asia"></i></span><span class="pj-visibility-copy"><strong>Global job</strong><small>Members of all communities</small></span></label>
                    </div>
                    <?php if ($pjNeedPackage): ?><p class="pj-package-note"><i class="fa-solid fa-circle-info"></i><span>A global job needs a Global Job Package. <a href="global-job-packages.php">See packages</a></span></p><?php endif; ?>
                </section>

                <section class="pj-form-card" id="contactToApply">
                    <div class="pj-card-heading"><span class="pj-card-icon green"><i class="fa-solid fa-paper-plane"></i></span><div><h3>Contact to Apply</h3><p>How candidates apply. Fill in at least one; each one you add is shown on the job post.</p></div></div>
                    <div class="pj-ways">
                        <div class="pj-way"><span class="pj-method-icon email"><i class="fa-regular fa-envelope"></i></span><div class="pj-field"><label for="application_email">Email ID</label><input id="application_email" name="application_email" type="email" maxlength="150" placeholder="jobs@company.com" autocomplete="email"></div></div>
                        <div class="pj-way"><span class="pj-method-icon url"><i class="fa-solid fa-globe"></i></span><div class="pj-field"><label for="application_url">Application URL</label><input id="application_url" name="application_url" type="text" inputmode="url" maxlength="300" placeholder="www.company.com/careers" autocomplete="url"></div></div>
                        <div class="pj-way"><span class="pj-method-icon whatsapp"><i class="fa-brands fa-whatsapp"></i></span><div class="pj-field"><label for="whatsapp">WhatsApp Number</label><input id="whatsapp" name="whatsapp" type="tel" inputmode="tel" maxlength="18" placeholder="10-digit number" autocomplete="tel"></div></div>
                    </div>
                    <p class="pj-way-error" id="pjWayError" role="alert" hidden>Add at least one: Email ID, Application URL or WhatsApp Number.</p>
                </section>

                <section class="pj-form-card">
                    <div class="pj-card-heading"><span class="pj-card-icon"><i class="fa-solid fa-address-card"></i></span><div><h3>Contact Person</h3><p>The name is shown on the job post. The mobile number is only for the admin.</p></div></div>
                    <div class="pj-form-grid">
                        <div class="pj-field"><label for="contact_name">Contact Person Name <span>*</span></label><input id="contact_name" name="contact_name" required maxlength="120" placeholder="Full name" value="<?= h($webUser['name'] ?? '') ?>"></div>
                        <div class="pj-field"><label for="contact_mobile">Mobile Number</label><input id="contact_mobile" name="contact_mobile" type="tel" inputmode="numeric" maxlength="15" placeholder="10-digit mobile number" value="<?= h($webUser['phone'] ?? '') ?>"></div>
                    </div>
                </section>

                <section class="pj-form-card">
                    <div class="pj-card-heading"><span class="pj-card-icon purple"><i class="fa-solid fa-file-arrow-up"></i></span><div><h3>Resume Upload</h3><p>Optional. Attach a resume or job document for the admin and candidates.</p></div></div>
                    <label class="pj-upload-box pj-file-drop" for="job_resume">
                        <i class="fa-regular fa-file-lines"></i>
                        <div><strong>Choose a file</strong><small>PDF, DOC or DOCX · up to <?= (int)pl_setting('max_upload_mb') ?> MB</small><span id="resumeFileName"><?= !empty($editJob['resume_name']) ? 'Current file: ' . h($editJob['resume_name']) : 'No file selected' ?></span></div>
                        <input id="job_resume" name="job_resume" type="file" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"><em class="pj-file-btn">Browse</em>
                    </label>
                </section>

                <div class="pj-submit-bar">
                    <div class="pj-submit-note"><i class="fa-solid fa-shield-halved"></i><span>Your job is sent to the admin for approval and goes live once approved.</span></div>
                    <div class="pj-submit-actions">
                        <a class="pj-btn pj-btn-outline" href="my-posted-jobs.php">Cancel</a>
                        <button type="submit" class="pj-btn pj-btn-primary" name="submit_job" value="1"><i class="fa-solid fa-paper-plane"></i> Submit Job</button>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</main>


    <!-- =====================================================
         MAIN FOOTER
    ====================================================== -->

    <?php include dirname(__DIR__) . '/_app_download.php'; ?>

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

                    <?php include dirname(__DIR__) . '/_footer_social.php'; ?>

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
                            <a href="/peoplelink/first/contact.php">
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
                            <a href="/peoplelink/first/contact.php">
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

                <?php include dirname(__DIR__) . '/_footer_contact.php'; ?>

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
<?php if ($editJob && !$success): ?><script>
// edit mode: change the page wording
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.pj-form-heading h2').forEach(function (el) { el.textContent = 'Edit Job'; });
  var b = document.querySelector('button[name="submit_job"]'); if (b) b.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Save Changes';
});
</script><?php endif; ?>
<?php if ($jsOld): ?><script>
// refill the form after an error so nothing typed is lost
document.addEventListener('DOMContentLoaded', function () {
  const old = <?= json_encode($jsOld, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const f = document.getElementById('postJobForm'); if (!f) return;
  Object.keys(old).forEach(function (k) {
    const v = old[k];
    if (Array.isArray(v)) { f.querySelectorAll('[name="' + k + '[]"]').forEach(function (el) { el.checked = v.indexOf(el.value) !== -1; el.dispatchEvent(new Event('change', {bubbles: true})); }); return; }
    f.querySelectorAll('[name="' + k + '"]').forEach(function (el) {
      if (el.type === 'radio' || el.type === 'checkbox') { el.checked = el.value === v; if (el.checked) el.dispatchEvent(new Event('change', {bubbles: true})); }
      else if (el.type !== 'file') el.value = v;
    });
  });
});
</script><?php endif; ?>
<script>
// file name under the upload box, and no double submit
document.addEventListener('DOMContentLoaded', function () {
  var f = document.getElementById('postJobForm'); if (!f) return;
  var file = document.getElementById('job_resume'), name = document.getElementById('resumeFileName');
  if (file && name) file.addEventListener('change', function () { if (file.files[0]) name.textContent = file.files[0].name; });
  // contact to apply: at least one of the three
  var ways = ['application_email', 'application_url', 'whatsapp'].map(function (id) { return document.getElementById(id); }), wayErr = document.getElementById('pjWayError');
  ways.forEach(function (w) { w.addEventListener('input', function () { wayErr.hidden = true; }); });
  f.addEventListener('submit', function (e) {
    if (!ways.some(function (w) { return w.value.trim(); })) { e.preventDefault(); wayErr.hidden = false; ways[0].focus(); return; }
    var b = f.querySelector('button[name="submit_job"]'); if (b) { b.disabled = true; b.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Submitting...'; } });
});
</script>
</body>
</html>
