<?php
// Community Home: the selected community's landing page (real data, links into every module).
require_once dirname(__DIR__) . '/matrimoney/includes/bridge.php';
pl_ensure_schema();
$chUser = current_user();
pl_registration_gate($chUser); // one-time registration fee
$chComm = pl_resolve_community($chUser ? (int)$chUser['id'] : null);
if (!$chComm) { header('Location: community-page.php?next=' . urlencode('/peoplelink/first/community-home.php')); exit; } // no community chosen yet: pick one first
$chCid = (int)$chComm['id']; $chSlug = $chComm['slug']; $chName = $chComm['name'];
$chQ = '?c=' . urlencode($chSlug);
$chIntro = pl_paras($chComm['intro'] ?? '') ?: pl_paras($chComm['about'] ?? '');
$chE = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$U = [
    'about' => 'community-page.php' . $chQ, 'matrimony' => '/peoplelink/module-4/Frontend/pages/index.php' . $chQ,
    'family' => 'family-tree/family-tree.php' . $chQ, 'jobs' => 'job/jobs-home.php' . $chQ, 'directory' => 'professional-and-business-directory.php' . $chQ,
    'marketplace' => 'marketplace/marketplace-home.php' . $chQ, 'events' => 'events-ads/events-ads-home.php' . $chQ, 'support' => 'community/community-support.php' . $chQ,
    'leaders' => 'community-leadership.php' . $chQ, 'register' => '/peoplelink/matrimoney/signup.php?next=' . urlencode('/peoplelink/first/community-home.php' . $chQ),
    'profile' => $chUser ? 'profile/edit-profile.php' : '/peoplelink/matrimoney/login.php?next=' . urlencode('/peoplelink/first/profile/edit-profile.php'),
    'family_reg' => 'm-f-registration/member-family-registration.php' . $chQ,
];
$U['join'] = $chUser ? $U['family_reg'] : $U['register'];
$chSafe = function (string $sql, array $a) { try { return rows($sql, $a); } catch (Throwable $e) { return []; } };
// latest approved jobs of this community (and jobs shared with every community)
$chJobs = $chSafe("SELECT id, job_title, company_name, location, city, experience, employment_type FROM jobs WHERE status='approved' AND is_active=1 AND (community_id=? OR community_id IS NULL) AND (closing_date IS NULL OR closing_date >= CURDATE()) ORDER BY is_featured DESC, id DESC LIMIT 4", [$chCid]);
// updates: community announcements, upcoming events, newest jobs - newest first
$chUpdates = [];
foreach ($chSafe("SELECT title, message, entity, route, created_at FROM user_notifications WHERE user_id IS NULL AND (community_id=? OR community_id IS NULL) AND (entity IS NULL OR entity='support_requests') ORDER BY id DESC LIMIT 3", [$chCid]) as $n)
    $chUpdates[] = ['tag' => $n['entity'] ? 'HELP NEEDED' : 'ANNOUNCEMENT', 'date' => $n['created_at'], 'title' => $n['title'], 'text' => $n['message'], 'url' => $n['route'] ?: 'profile/notifications.php', 'img' => null];
$chEvents = $chSafe("SELECT id, title, description, event_date, image FROM events WHERE status='approved' AND is_active=1 AND community_id=? AND COALESCE(end_date, event_date) >= CURDATE() ORDER BY event_date LIMIT 3", [$chCid]);
$chEvPics = pl_ent_covers(pl_entity('event'), array_column($chEvents, 'id'));
foreach ($chEvents as $ev)
    $chUpdates[] = ['tag' => 'EVENT', 'date' => $ev['event_date'], 'title' => $ev['title'], 'text' => $ev['description'], 'url' => 'event-details.php?id=' . (int)$ev['id'], 'img' => $ev['image'] ?: ($chEvPics[$ev['id']] ?? null)];
foreach (array_slice($chJobs, 0, 3) as $j)
    $chUpdates[] = ['tag' => 'NEW JOB', 'date' => null, 'title' => $j['job_title'] . ' at ' . $j['company_name'], 'text' => 'A new job was shared in the ' . $chName . ' community.', 'url' => 'job/job-details.php?id=' . (int)$j['id'], 'img' => null];
$chUpdates = array_slice($chUpdates, 0, 3);
$chMembers = (int)($chSafe("SELECT COUNT(*) n FROM users WHERE community_id=?", [$chCid])[0]['n'] ?? 0);
// This community's own pictures and colour (Admin -> Communities)
$chGal = pl_comm_gallery($chComm);
$chColor = pl_comm_icon_data($chComm)[1];
$chPic = fn(?string $img, string $label, string $cls = '') => pl_comm_visual($chComm, $img, $label, $cls);
// Hero: the community's own photo with its services around it.
// A service switched off for this community (Admin -> Module Access) is left out; admins still see all of them.
$chAdmin = ($chUser['role'] ?? '') === 'admin';
$chHub = array_values(array_filter([
    ['matrimony', 'Matrimony', 'bi-heart-fill', 'red', $U['matrimony']],
    [null, 'Family Tree', 'bi-diagram-3-fill', 'green', $U['family']],
    ['jobs', 'Jobs', 'bi-briefcase-fill', 'blue', $U['jobs']],
    ['directory', 'Professionals', 'bi-person-badge-fill', 'purple', $U['directory']],
    ['marketplace', 'Marketplace', 'bi-shop-window', 'orange', $U['marketplace']],
    ['events', 'Events', 'bi-calendar-heart-fill', 'pink', $U['events']],
    ['support', 'Support', 'bi-life-preserver', 'teal', $U['support']],
    ['leadership', 'Leaders', 'bi-award-fill', 'gold', $U['leaders']],
], fn($s) => $chAdmin || $s[0] === null || pl_module_enabled($s[0], $chCid)));
// hero photo (banner, else about, else history), and a different one for the "Festivals & Celebrations" card further down
$chCols = ['banner' => 'banner', 'about' => 'about_banner', 'history' => 'history_image'];
$chHubKey = null;
foreach (['banner', 'about', 'history'] as $k) if (!empty($chComm[$chCols[$k]])) { $chHubKey = $k; break; }
$chHubImg = $chHubKey ? $chComm[$chCols[$chHubKey]] : ($chGal[0] ?? null);
$chCelebKey = null;
foreach (['about', 'history'] as $k) if ($k !== $chHubKey && !empty($chComm[$chCols[$k]])) { $chCelebKey = $k; break; }
$chCelebImg = $chCelebKey ? $chComm[$chCols[$chCelebKey]] : ($chGal[2] ?? null);
$chCredits = [];
if ($chHubKey) $chCredits[$chHubKey] = 'Top photo';
if ($chCelebKey) $chCredits[$chCelebKey] = 'Festivals & Celebrations photo';
// the Matrimony card gets the photo that is not used above
$chMatKey = null;
foreach (['history', 'about'] as $k) if ($k !== $chHubKey && $k !== $chCelebKey && !empty($chComm[$chCols[$k]])) { $chMatKey = $k; break; }
$chMatImg = $chMatKey ? $chComm[$chCols[$chMatKey]] : ($chGal[1] ?? null);
if ($chMatKey) $chCredits[$chMatKey] = 'Matrimony photo';
// name on the hero photo: may wrap after a slash ("Chakali/Rajaka"), never just before one ("Nai Brahmin / Mangali")
$chHubName = preg_replace('~/(?=\S)~', '/<wbr>', str_replace(' / ', '&nbsp;/ ', $chE($chName)));
$pageTitle = $chName . ' Community Home | PeopleLink';
include('header.php');
echo '<style>/* the community\'s own pictures */.leader-image{position:relative}.service-image .pl-cv,.pl-event-big .pl-cv,.leader-image .pl-cv,.news-image .pl-cv{position:absolute;inset:0;height:100%;min-height:0;border-radius:0}/* Professionals card: the icons sit in a row under the text (they covered the heading when the card is narrow) */.service-professionals{display:flex;flex-direction:column-reverse;justify-content:flex-end}.service-professionals .professional-visual{position:static;width:auto;height:auto;opacity:1;display:flex;flex-wrap:wrap;gap:12px;padding:0 35px 32px}.service-professionals .professional-circle{position:static;width:54px;height:54px;font-size:19px}.service-professionals .professional-content{padding-bottom:20px}/* Marketplace card: full width, so the last row has no empty half */.pl-service-grid>.service-marketplace:last-child{grid-column:1/-1}</style>';
?>
<style>
/* Hero: the community's own photo with its services around it.
   Every size is a share of the box, and the box never gets wider than its column,
   so the ring and its labels always fit the space they have. */
.ch-hub-wrap { display: flex; justify-content: center; width: 100%; min-width: 0; container-type: inline-size; }
.ch-hub { --max: 540px; --rr: .381; --pr: .459; --br: .107; --lr: .0241;
    --box: min(var(--max), 100cqi); --r: calc(var(--box) * var(--rr)); --photo: calc(var(--box) * var(--pr));
    --btn: calc(var(--box) * var(--br)); --lab: calc(var(--box) * var(--lr));
    position: relative; flex: none; width: var(--box); aspect-ratio: 1; }
.ch-hub::before { content: ""; position: absolute; left: 50%; top: 50%; width: calc(var(--r) * 2 + var(--btn) * 1.6); aspect-ratio: 1; transform: translate(-50%, -50%); border-radius: 50%;
    background: radial-gradient(circle, color-mix(in srgb, var(--cc) 16%, #fff) 0 38%, color-mix(in srgb, var(--cc) 7%, transparent) 62%, transparent 71%); }
.ch-hub-ring { position: absolute; left: 50%; top: 50%; width: calc(var(--r) * 2); aspect-ratio: 1; transform: translate(-50%, -50%); border-radius: 50%;
    border: 3px dotted color-mix(in srgb, var(--cc) 55%, #fff); }
.ch-hub-photo { position: absolute; left: 50%; top: 50%; width: var(--photo); aspect-ratio: 1; transform: translate(-50%, -50%); border-radius: 50%; overflow: hidden;
    background: #fff; border: 6px solid #fff; box-shadow: 0 0 0 3px var(--cc), 0 26px 50px rgba(16, 35, 63, .22); }
.ch-hub-photo > img, .ch-hub-photo > .pl-cv { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; border-radius: 0; }
/* no photo yet: the community's icon panel, scaled to the circle (its own name is replaced by .ch-hub-name) */
.ch-hub .ch-hub-photo .pl-cv.sm { min-height: 0; justify-content: flex-start; padding-top: 17%; }
.ch-hub .ch-hub-photo .pl-cv.sm .pl-cv-mark { width: 30%; height: auto; aspect-ratio: 1; border-radius: 28%; font-size: calc(var(--photo) * .12); }
.ch-hub .ch-hub-photo .pl-cv-name { display: none; }
.ch-hub-name { position: absolute; left: 0; right: 0; bottom: 0; padding: 26% 11% 20%; text-align: center; color: #fff;
    background: linear-gradient(to bottom, transparent, rgba(8, 24, 46, .85)); font: 800 calc(var(--lab) + 4px)/1.2 Manrope, Inter, sans-serif; text-shadow: 0 1px 3px rgba(0, 0, 0, .45); }
.ch-hub-item { --sc: #1261a8; position: absolute; left: 50%; top: 50%; width: var(--btn); height: var(--btn); margin: calc(var(--btn) / -2) 0 0 calc(var(--btn) / -2);
    transform: rotate(var(--a)) translate(var(--r)) rotate(calc(-1 * var(--a)));
    display: grid; place-items: center; border-radius: 50%; background: #fff; color: var(--sc); font-size: calc(var(--btn) * .4); text-decoration: none;
    box-shadow: 0 10px 24px rgba(16, 35, 63, .14), inset 0 0 0 2px color-mix(in srgb, var(--sc) 25%, #fff); transition: background .2s, color .2s, box-shadow .2s; }
.ch-hub-item i { line-height: 1; }
.ch-hub-item span { position: absolute; top: calc(100% + 7px); left: 50%; transform: translateX(-50%); white-space: nowrap; padding: 3px 10px; border-radius: 999px;
    background: rgba(255, 255, 255, .94); color: #10233f; font: 600 var(--lab)/1.25 Inter, sans-serif; box-shadow: 0 4px 12px rgba(16, 35, 63, .08); }
.ch-hub-item.up span { top: auto; bottom: calc(100% + 7px); }
.ch-hub-item:hover, .ch-hub-item:focus-visible { background: var(--sc); color: #fff; box-shadow: 0 14px 28px color-mix(in srgb, var(--sc) 40%, transparent); }
.ch-hub-item:focus-visible { outline: 3px solid #10233f; outline-offset: 3px; }
.ch-hub-item.red { --sc: var(--pl-red, #e72d55); }
.ch-hub-item.green { --sc: var(--pl-green, #42b72a); }
.ch-hub-item.blue { --sc: var(--pl-blue, #1261a8); }
.ch-hub-item.purple { --sc: var(--pl-purple, #7434c4); }
.ch-hub-item.orange { --sc: var(--pl-orange, #f7941d); }
.ch-hub-item.pink { --sc: var(--pl-pink, #ed4775); }
.ch-hub-item.teal { --sc: var(--pl-teal, #10a8a1); }
.ch-hub-item.gold { --sc: #b7791f; }
@media (prefers-reduced-motion: no-preference) {
    .ch-hub-item { animation: ch-hub-in .5s cubic-bezier(.2, .8, .3, 1.15) both; animation-delay: calc(var(--i) * 60ms + 120ms); }
    @keyframes ch-hub-in { from { opacity: 0; scale: .5; } }
}
.pl-hero-trust .ch-trust-icon.pl-ci { width: 46px; height: 46px; border-radius: 14px; font-size: 20px; }
@media (max-width: 1100px) { .ch-hub { --max: 450px; --rr: .378; --pr: .453; --br: .116; --lr: .0278; } }
@media (max-width: 900px) { .ch-hub { --max: 500px; --rr: .384; --pr: .464; --br: .112; --lr: .026; } }
@media (max-width: 650px) {
    /* on phones the ring may use a little of the side margin, so buttons and labels stay large enough to tap and read */
    .ch-hub { --max: 360px; --rr: .378; --pr: .456; --br: .133; --lr: .0333; --box: min(var(--max), 100cqi + 28px); }
}
@media (max-width: 400px) {
    .ch-hub { --max: 320px; --rr: .375; --pr: .45; --br: .1375; --lr: .0344; }
    .ch-hub-name { font-size: calc(var(--lab) + 2px); }
}
@media (max-width: 340px) { .ch-hub { --max: 290px; --rr: .372; --pr: .441; --br: .138; --lr: .0362; } }
</style>

<style>
/* One type scale and spacing for the whole page, so the sections match each other and the theme */
.peoplelink-community section.pl-intro-section, .peoplelink-community section.pl-services-section, .peoplelink-community section.pl-updates-section,
.peoplelink-community section.pl-jobs-section, .peoplelink-community section.pl-professionals-section, .peoplelink-community section.pl-events-section,
.peoplelink-community section.pl-support-section, .peoplelink-community section.pl-leadership-section { padding-top: 48px !important; padding-bottom: 48px !important; }
.peoplelink-community .pl-intro-section h2, .peoplelink-community .pl-updates-section h2, .peoplelink-community .pl-jobs-section h2,
.peoplelink-community .pl-professionals-section h2, .peoplelink-community .pl-events-section h2, .peoplelink-community .pl-leadership-section h2 {
    font-family: Poppins, Inter, sans-serif !important; font-size: clamp(28px, 2.6vw, 36px) !important; font-weight: 700 !important; line-height: 1.2 !important; }
.peoplelink-community .pl-service-grid h3, .peoplelink-community .pl-event-small h3, .peoplelink-community .pl-news-card h3 {
    font-family: Poppins, Inter, sans-serif !important; font-size: 22px !important; font-weight: 700 !important; line-height: 1.3 !important; }
.peoplelink-community .service-matrimony h3, .peoplelink-community .pl-event-big h3 { font-size: 28px !important; }
.peoplelink-community .pl-service-grid p, .peoplelink-community .pl-event-small p, .peoplelink-community .pl-event-big p, .peoplelink-community .pl-news-card p,
.peoplelink-community .pl-jobs-intro p, .peoplelink-community .job-details p, .peoplelink-community .pl-events-heading p, .peoplelink-community .pl-professionals-section p {
    font-family: Inter, sans-serif !important; font-size: 15px !important; line-height: 1.6 !important; }
.peoplelink-community .pl-service-card p, .peoplelink-community .service-professionals p, .peoplelink-community .service-marketplace p,
.peoplelink-community .pl-event-small p, .peoplelink-community .pl-news-card p, .peoplelink-community .job-details p { color: #4a5b70 !important; }
.peoplelink-community .job-details h3 { font-size: 17px !important; }
/* service cards: no tall empty cards, no cut-off background icons, the same card look for all of them */
.peoplelink-community .pl-service-large { min-height: 360px !important; }
.peoplelink-community .pl-service-card, .peoplelink-community .pl-service-wide { min-height: 0 !important; }
.peoplelink-community .pl-service-card { display: flex; flex-direction: column; }
.peoplelink-community .pl-service-card a { margin-top: auto; padding-top: 14px; }
.peoplelink-community .service-pattern { display: none !important; }
.peoplelink-community .service-professionals { background: #fff; border: 1px solid #e3ebf3; border-radius: 23px; }
/* events: cards only as tall as their content needs */
.peoplelink-community .pl-event-big, .peoplelink-community .pl-event-small { min-height: 340px !important; }
.peoplelink-community .pl-event-small { justify-content: flex-end; }
/* empty states use the full row instead of one small box */
.peoplelink-community .pl-news-slider:has(> .ch-news-empty) { grid-template-columns: 1fr !important; }
.peoplelink-community .ch-news-empty { display: grid; grid-template-columns: minmax(220px, 34%) 1fr; align-items: center; }
.peoplelink-community .ch-news-empty .news-image { height: 100%; min-height: 180px; }
.peoplelink-community .ch-news-empty .news-content { padding: 28px 32px; }
.peoplelink-community .pl-jobs-layout { align-items: center !important; }
@media (max-width: 700px) { .peoplelink-community .ch-news-empty { grid-template-columns: 1fr; } }
/* the member: photo and name */
@media (max-width: 900px) { .peoplelink-community .ch-me { margin-left: auto !important; margin-right: auto !important; text-align: left; } }
.peoplelink-community .ch-me { display: flex; width: fit-content; max-width: 100%; align-items: center; gap: 12px; margin-bottom: 18px; color: #092b4c; text-decoration: none; }
.peoplelink-community .ch-me .pl-ava { width: 52px; height: 52px; }
.peoplelink-community .ch-me > span:last-child { min-width: 0; } .peoplelink-community .ch-me > span b { display: block; font: 700 17px/1.3 "Manrope", "Inter", sans-serif; overflow-wrap: anywhere; }
.peoplelink-community .ch-me .pl-ava b { font: 700 18px/1 "Inter", sans-serif; } .peoplelink-community .ch-me small { font: 600 13px/1.4 "Inter", sans-serif; color: #07579d; }
.peoplelink-community .ch-me:hover small { text-decoration: underline; } .peoplelink-community .ch-me:focus-visible { outline: 3px solid #1689cf; outline-offset: 4px; border-radius: 10px; }
</style>
 <!-- ==========================================================
     PEOPLELINK COMMUNITY HOME
     PREMIUM VISUAL DESIGN
     HTML
========================================================== -->

<div class="peoplelink-community">

    <!-- ======================================================
         HERO
    ======================================================= -->

    <section class="pl-hero">

        <div class="pl-hero-bg-circle circle-1"></div>
        <div class="pl-hero-bg-circle circle-2"></div>
        <div class="pl-hero-bg-circle circle-3"></div>

        <div class="pl-container">

            <div class="pl-hero-layout">

                <div class="pl-hero-text">

                    <?php if ($chUser): ?><a href="profile/my-profile.php" class="ch-me"><?= pl_avatar($chUser['photo'] ?? null, $chUser['name'], 'pl-ava-me') ?><span><b>Welcome, <?= $chE($chUser['name']) ?></b><small>View my profile</small></span></a><?php endif; ?>
                    <div class="pl-small-label">
                        <?= pl_comm_icon($chComm, 'inline') ?>
                        <?= $chE(strtoupper($chName)) ?> COMMUNITY
                    </div>

                    <h1>
                        One Community.
                        <strong>Many Connections.</strong>
                    </h1>

                    <p>
                        Stay connected with your people, discover opportunities,
                        find trusted professionals, participate in events and
                        build meaningful relationships through PeopleLink.
                    </p>

                    <div class="pl-hero-actions">

                        <a href="<?= $chE($U['join']) ?>" class="pl-main-button">
                            <?= $chUser ? 'Register Your Family' : 'Join Your Community' ?>
                            <i class="bi bi-arrow-up-right"></i>
                        </a>

                        <a href="<?= $chE($U['about']) ?>" class="pl-second-button">
                            <i class="bi bi-play-circle"></i>
                            About Our Community
                        </a>

                    </div>

                    <div class="pl-hero-trust">

                        <?= pl_comm_icon_css() ?><?= pl_comm_icon($chComm, 'badge', 'ch-trust-icon') ?>

                        <div>

                            <strong><?= $chMembers ? number_format($chMembers) . ($chMembers === 1 ? ' Member' : ' Members') : 'Community Connections' ?></strong>

                            <small>
                                People bringing people together
                            </small>

                        </div>

                    </div>

                </div>


                <!-- HERO VISUAL: the community's photo with its services around it -->

                <div class="ch-hub-wrap">

                    <div class="ch-hub" style="--cc: <?= $chE($chColor) ?>">

                        <div class="ch-hub-ring" aria-hidden="true"></div>

                        <div class="ch-hub-photo">
                            <?php if ($chHubImg): ?>
                            <img src="<?= $chE($chHubImg) ?>" alt="<?= $chE($chName) ?> community" fetchpriority="high">
                            <?php else: ?>
                            <?= pl_comm_visual($chComm, null, '', 'sm') ?>
                            <?php endif; ?>
                            <span class="ch-hub-name"><?= $chHubName ?></span>
                        </div>

                        <nav class="ch-hub-services" aria-label="<?= $chE($chName) ?> community services">
                            <?php foreach ($chHub as $i => $s): $a = -90 + 360 / count($chHub) * $i; ?>
                            <a class="ch-hub-item <?= $s[3] ?><?= sin(deg2rad($a)) < -0.3 ? ' up' : '' ?>" href="<?= $chE($s[4]) ?>" style="--a: <?= round($a, 2) ?>deg; --i: <?= $i ?>">
                                <i class="bi <?= $s[2] ?>" aria-hidden="true"></i>
                                <span><?= $chE($s[1]) ?></span>
                            </a>
                            <?php endforeach; ?>
                        </nav>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <?php include __DIR__ . '/_ads_slider.php'; ?>

    <!-- ======================================================
         QUICK COMMUNITY NAVIGATION
    ======================================================= -->

    <section class="pl-quick-section">

        <div class="pl-container">

            <div class="pl-quick-wrapper">

                <a href="<?= $chE($U['matrimony']) ?>" class="pl-quick-item">

                    <div class="quick-icon red">
                        <i class="bi bi-heart-fill"></i>
                    </div>

                    <span>Matrimony</span>

                </a>


                <a href="<?= $chE($U['family']) ?>" class="pl-quick-item">

                    <div class="quick-icon green">
                        <i class="bi bi-diagram-3-fill"></i>
                    </div>

                    <span>Family Tree</span>

                </a>


                <a href="<?= $chE($U['jobs']) ?>" class="pl-quick-item">

                    <div class="quick-icon blue">
                        <i class="bi bi-briefcase-fill"></i>
                    </div>

                    <span>Jobs</span>

                </a>


                <a href="<?= $chE($U['directory']) ?>" class="pl-quick-item">

                    <div class="quick-icon purple">
                        <i class="bi bi-person-badge-fill"></i>
                    </div>

                    <span>Professionals</span>

                </a>


                <a href="<?= $chE($U['marketplace']) ?>" class="pl-quick-item">

                    <div class="quick-icon orange">
                        <i class="bi bi-shop-window"></i>
                    </div>

                    <span>Marketplace</span>

                </a>


                <a href="<?= $chE($U['events']) ?>" class="pl-quick-item">

                    <div class="quick-icon pink">
                        <i class="bi bi-calendar-heart-fill"></i>
                    </div>

                    <span>Events</span>

                </a>


                <a href="<?= $chE($U['support']) ?>" class="pl-quick-item">

                    <div class="quick-icon teal">
                        <i class="bi bi-life-preserver"></i>
                    </div>

                    <span>Support</span>

                </a>

            </div>

        </div>

    </section>


    <!-- ======================================================
         INTRO / COMMUNITY PURPOSE
    ======================================================= -->

    <section class="pl-intro-section">

        <div class="pl-container">

            <div class="pl-intro-grid">

                <div class="pl-intro-title">

                    <span class="pl-section-number">
                        01
                    </span>

                    <h2>
                        Everything your
                        <span>community</span>
                        needs.
                    </h2>

                </div>


                <div class="pl-intro-text">

                    <?php foreach (array_slice($chIntro ?: ['PeopleLink brings community members, families, professionals, businesses and opportunities together in one connected digital ecosystem.'], 0, 2) as $para): ?>
                        <p><?= $chE($para) ?></p>
                    <?php endforeach; ?>

                    <a href="<?= $chE($U['about']) ?>">
                        Read About <?= $chE($chName) ?>
                        <i class="bi bi-arrow-right"></i>
                    </a>

                </div>

            </div>

        </div>

    </section>


    <!-- ======================================================
         COMMUNITY SERVICES VISUAL GRID
    ======================================================= -->

    <section class="pl-services-section">

        <div class="pl-container">

            <div class="pl-service-grid">


                <!-- MATRIMONY -->

                <div
                    class="pl-service-large service-matrimony"
                    id="matrimony"
                >

                    <div class="service-image">

                        <?= $chPic($chMatImg, 'Matrimony') ?>

                    </div>

                    <div class="service-overlay"></div>

                    <div class="service-content">

                        <div class="service-icon">
                            <i class="bi bi-heart-fill"></i>
                        </div>

                        <span>CONNECTIONS</span>

                        <h3>
                            Matrimony
                        </h3>

                        <p>
                            Discover suitable profiles and
                            meaningful connections within your community.
                        </p>

                        <a href="<?= $chE($U['matrimony']) ?>">
                            Explore Matrimony
                            <i class="bi bi-arrow-up-right"></i>
                        </a>

                    </div>

                </div>


                <!-- FAMILY -->

                <div
                    class="pl-service-card service-family"
                    id="family"
                >

                    <div class="service-card-icon green">
                        <i class="bi bi-diagram-3-fill"></i>
                    </div>

                    <span>YOUR ROOTS</span>

                    <h3>
                        Build Your
                        Family Tree
                    </h3>

                    <p>
                        Connect generations and preserve
                        your family's digital story.
                    </p>

                    <a href="<?= $chE($U['family']) ?>">
                        Create Family Tree
                        <i class="bi bi-arrow-right"></i>
                    </a>

                    <div class="service-pattern">
                        <i class="bi bi-diagram-3"></i>
                    </div>

                </div>


                <!-- JOBS -->

                <div
                    class="pl-service-card service-jobs"
                    id="jobs"
                >

                    <div class="service-card-icon blue">
                        <i class="bi bi-briefcase-fill"></i>
                    </div>

                    <span>CAREER</span>

                    <h3>
                        Community
                        Jobs
                    </h3>

                    <p>
                        Discover opportunities shared by
                        people and businesses in your network.
                    </p>

                    <a href="<?= $chE($U['jobs']) ?>">
                        Explore Jobs
                        <i class="bi bi-arrow-right"></i>
                    </a>

                    <div class="service-pattern">
                        <i class="bi bi-briefcase"></i>
                    </div>

                </div>


                <!-- PROFESSIONALS -->

                <div
                    class="pl-service-wide service-professionals"
                    id="professionals"
                >

                    <div class="professional-visual">

                        <div class="professional-circle circle-a">
                            <i class="bi bi-heart-pulse-fill"></i>
                        </div>

                        <div class="professional-circle circle-b">
                            <i class="bi bi-briefcase-fill"></i>
                        </div>

                        <div class="professional-circle circle-c">
                            <i class="bi bi-calculator-fill"></i>
                        </div>

                        <div class="professional-circle circle-d">
                            <i class="bi bi-cpu-fill"></i>
                        </div>

                    </div>

                    <div class="professional-content">

                        <span>TRUSTED NETWORK</span>

                        <h3>
                            Professionals &
                            Businesses
                        </h3>

                        <p>
                            Find doctors, lawyers, CAs, engineers,
                            consultants, service providers and
                            community businesses.
                        </p>

                        <a href="<?= $chE($U['directory']) ?>">
                            Explore Directory
                            <i class="bi bi-arrow-up-right"></i>
                        </a>

                    </div>

                </div>


                <!-- MARKETPLACE -->

                <div
                    class="pl-service-wide service-marketplace"
                    id="marketplace"
                >

                    <div class="marketplace-content">

                        <span>COMMUNITY MARKETPLACE</span>

                        <h3>
                            Buy, Sell &
                            Discover
                        </h3>

                        <p>
                            Properties, vehicles, electronics,
                            furniture, machinery and more.
                        </p>

                        <a href="<?= $chE($U['marketplace']) ?>">
                            Explore Marketplace
                            <i class="bi bi-arrow-up-right"></i>
                        </a>

                    </div>

                    <div class="marketplace-icons">

                        <div>
                            <i class="bi bi-house-fill"></i>
                        </div>

                        <div>
                            <i class="bi bi-car-front-fill"></i>
                        </div>

                        <div>
                            <i class="bi bi-phone-fill"></i>
                        </div>

                        <div>
                            <i class="bi bi-gear-fill"></i>
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- ======================================================
         COMMUNITY UPDATES
    ======================================================= -->

    <section class="pl-updates-section">

        <div class="pl-container">

            <div class="pl-section-header-row">

                <div>

                    <span class="pl-section-number">
                        02
                    </span>

                    <h2>
                        What's happening
                        <span>around you?</span>
                    </h2>

                </div>

                <a href="<?= $chE($U['events']) ?>" class="pl-view-all">
                    View All Updates
                    <i class="bi bi-arrow-up-right"></i>
                </a>

            </div>


            <div class="pl-news-slider" id="newsSlider">
                <?php foreach ($chUpdates as $up): ?>
                <article class="pl-news-card">
                    <div class="news-image">
                        <?= $chPic($up['img'] ?: ($chGal[$upI = ($upI ?? -1) + 1] ?? null), ucfirst(strtolower($up['tag'])), 'sm') ?>
                        <span><?= $chE($up['tag']) ?></span>
                    </div>
                    <div class="news-content">
                        <?php if ($up['date']): ?><small><i class="bi bi-calendar3"></i> <?= $chE(date('d F', strtotime($up['date']))) ?></small><?php endif; ?>
                        <h3><?= $chE($up['title']) ?></h3>
                        <p><?= $chE(mb_strimwidth(trim(preg_replace('/\s+/', ' ', (string)$up['text'])), 0, 110, '...')) ?></p>
                        <a href="<?= $chE($up['url']) ?>">Read Update <i class="bi bi-arrow-right"></i></a>
                    </div>
                </article>
                <?php endforeach; ?>
                <?php if (!$chUpdates): ?>
                <article class="pl-news-card ch-news-empty">
                    <div class="news-image"><?= $chPic($chGal[0] ?? null, 'Updates', 'sm') ?><span>COMMUNITY</span></div>
                    <div class="news-content">
                        <h3>No updates yet</h3>
                        <p>Announcements, events and new jobs of the <?= $chE($chName) ?> community will appear here.</p>
                        <a href="<?= $chE($U['events']) ?>">See Events <i class="bi bi-arrow-right"></i></a>
                    </div>
                </article>
                <?php endif; ?>

            </div>

        </div>

    </section>


    <!-- ======================================================
         JOBS SECTION
    ======================================================= -->

    <section class="pl-jobs-section" id="community-jobs">

        <div class="pl-container">

            <div class="pl-jobs-layout">

                <div class="pl-jobs-intro">

                    <span class="pl-section-number">
                        03
                    </span>

                    <span class="pl-section-tag">
                        CAREER NETWORK
                    </span>

                    <h2>
                        Opportunities
                        <strong>within your network.</strong>
                    </h2>

                    <p>
                        Find jobs shared by businesses,
                        professionals and members of your community.
                    </p>

                    <a href="<?= $chE($U['jobs']) ?>" class="pl-main-button">
                        View Community Jobs
                        <i class="bi bi-arrow-up-right"></i>
                    </a>

                </div>


                <div class="pl-job-list">
                    <?php $chIcons = [['bi-briefcase', ''], ['bi-graph-up-arrow', 'green'], ['bi-code-slash', ''], ['bi-people', 'green']]; ?>
                    <?php foreach ($chJobs as $i => $j): [$ic, $col] = $chIcons[$i % 4]; ?>
                    <div class="pl-job-item">
                        <div class="job-company-icon <?= $col ?>"><i class="bi <?= $ic ?>"></i></div>
                        <div class="job-details">
                            <h3><?= $chE($j['job_title']) ?></h3>
                            <p><?= $chE($j['company_name']) ?></p>
                            <div class="job-tags">
                                <?php foreach (array_filter([$j['city'] ?: $j['location'], $j['experience'], $j['employment_type']]) as $t): ?><span><?= $chE($t) ?></span><?php endforeach; ?>
                            </div>
                        </div>
                        <a href="job/job-details.php?id=<?= (int)$j['id'] ?>" class="job-arrow" aria-label="View <?= $chE($j['job_title']) ?>"><i class="bi bi-arrow-up-right"></i></a>
                    </div>
                    <?php endforeach; ?>
                    <?php if (!$chJobs): ?>
                    <div class="pl-job-item ch-job-empty">
                        <div class="job-company-icon"><i class="bi bi-briefcase"></i></div>
                        <div class="job-details"><h3>No jobs posted yet</h3><p>Be the first to share a job with your community.</p></div>
                        <a href="job/post-a-job.php" class="job-arrow" aria-label="Post a job"><i class="bi bi-plus-lg"></i></a>
                    </div>
                    <?php endif; ?>

                </div>

            </div>

        </div>

    </section>


    <!-- ======================================================
         PROFESSIONALS
    ======================================================= -->

    <section class="pl-professionals-section">

        <div class="pl-container">

            <div class="pl-section-heading-left">

                <span class="pl-section-number">
                    04
                </span>

                <span class="pl-section-tag">
                    TRUSTED COMMUNITY
                </span>

                <h2>
                    People you can
                    <strong>connect with.</strong>
                </h2>

                <p>
                    Discover professionals and service providers
                    who are part of your community.
                </p>

            </div>


            <div class="pl-professional-icons">


                <a href="<?= $chE($U['directory'] . '&q=Doctors') ?>" class="pl-professional-item">

                    <div>
                        <i class="bi bi-heart-pulse-fill"></i>
                    </div>

                    <span>Doctors</span>

                </a>


                <a href="<?= $chE($U['directory'] . '&q=Lawyers') ?>" class="pl-professional-item">

                    <div>
                        <i class="bi bi-briefcase-fill"></i>
                    </div>

                    <span>Lawyers</span>

                </a>


                <a href="<?= $chE($U['directory'] . '&q=CAs') ?>" class="pl-professional-item">

                    <div>
                        <i class="bi bi-calculator-fill"></i>
                    </div>

                    <span>CAs</span>

                </a>


                <a href="<?= $chE($U['directory'] . '&q=Engineers') ?>" class="pl-professional-item">

                    <div>
                        <i class="bi bi-cpu-fill"></i>
                    </div>

                    <span>Engineers</span>

                </a>


                <a href="<?= $chE($U['directory'] . '&q=Consultants') ?>" class="pl-professional-item">

                    <div>
                        <i class="bi bi-person-lines-fill"></i>
                    </div>

                    <span>Consultants</span>

                </a>


                <a href="<?= $chE($U['directory'] . '&q=Real%20Estate') ?>" class="pl-professional-item">

                    <div>
                        <i class="bi bi-house-check-fill"></i>
                    </div>

                    <span>Real Estate</span>

                </a>

            </div>


            <div class="pl-professional-button">

                <a href="<?= $chE($U['directory']) ?>" class="pl-main-button">
                    Search Professionals
                    <i class="bi bi-arrow-up-right"></i>
                </a>

            </div>

        </div>

    </section>


    <!-- ======================================================
         EVENTS
    ======================================================= -->

    <section class="pl-events-section" id="events">

        <div class="pl-container">

            <div class="pl-events-heading">

                <div>

                    <span class="pl-section-number">
                        05
                    </span>

                    <h2>
                        Be part of
                        <strong>what's happening.</strong>
                    </h2>

                </div>

                <p>
                    Festivals, cultural programs, celebrations,
                    business promotions and community announcements.
                </p>

            </div>


            <div class="pl-events-grid">


                <div class="pl-event-big">

                    <?= $chPic($chCelebImg, 'Celebrations') ?>

                    <div class="pl-event-overlay"></div>

                    <div class="pl-event-text">

                        <span>
                            COMMUNITY EVENTS
                        </span>

                        <h3>
                            Festivals &
                            Celebrations
                        </h3>

                        <a href="<?= $chE($U['events']) ?>">
                            Explore Events
                            <i class="bi bi-arrow-up-right"></i>
                        </a>

                    </div>

                </div>


                <div class="pl-event-small green-event">

                    <div class="event-small-icon">
                        <i class="bi bi-megaphone-fill"></i>
                    </div>

                    <span>
                        BUSINESS
                    </span>

                    <h3>
                        Promotions &
                        Advertisements
                    </h3>

                    <p>
                        Discover businesses,
                        products and services.
                    </p>

                    <a href="<?= $chE($U['events']) ?>">
                        Explore
                        <i class="bi bi-arrow-right"></i>
                    </a>

                </div>


                <div class="pl-event-small purple-event">

                    <div class="event-small-icon">
                        <i class="bi bi-bell-fill"></i>
                    </div>

                    <span>
                        COMMUNITY
                    </span>

                    <h3>
                        Important
                        Announcements
                    </h3>

                    <p>
                        Stay informed with
                        important community news.
                    </p>

                    <a href="<?= $chE($U['events']) ?>">
                        View Updates
                        <i class="bi bi-arrow-right"></i>
                    </a>

                </div>

            </div>

        </div>

    </section>


    <!-- ======================================================
         SUPPORT
    ======================================================= -->

    <section class="pl-support-section" id="support">

        <div class="pl-container">

            <div class="pl-support-box">

                <div class="support-icon">
                    <i class="bi bi-heart-pulse-fill"></i>
                </div>

                <div class="support-content">

                    <span>
                        COMMUNITY CARE
                    </span>

                    <h2>
                        Education & Emergency Support
                    </h2>

                    <p>
                        Request or provide assistance for education,
                        medical needs, blood requirements and emergencies.
                    </p>

                </div>

                <a href="<?= $chE($U['support']) ?>">
                    Get Support
                    <i class="bi bi-arrow-up-right"></i>
                </a>

            </div>

        </div>

    </section>


    <!-- ======================================================
         LEADERSHIP + LIVE
    ======================================================= -->

    <section class="pl-leadership-section">

        <div class="pl-container">

            <div class="pl-leadership-grid">


                <div class="pl-leader-card">

                    <div class="leader-image">

                        <?= $chPic($chGal[3] ?? null, 'Leadership') ?>

                    </div>

                    <div class="leader-content">

                        <span>
                            COMMUNITY NETWORK
                        </span>

                        <h2>
                            Community
                            Leadership
                        </h2>

                        <p>
                            Know your community leaders,
                            representatives and key contributors.
                        </p>

                        <a href="<?= $chE($U['leaders']) ?>">
                            View Leadership Directory
                            <i class="bi bi-arrow-up-right"></i>
                        </a>

                    </div>

                </div>


                <div class="pl-live-card">

                    <div class="live-top">

                        <div class="live-icon">
                            <i class="bi bi-broadcast-pin"></i>
                        </div>

                        <span>
                            LIVE PROGRAMS
                        </span>

                    </div>

                    <h2>
                        Watch approved
                        community programs.
                    </h2>

                    <p>
                        Access approved third-party live-stream
                        links shared by community administration.
                    </p>

                    <a href="<?= $chE($U['events']) ?>">
                        View Live Links
                        <i class="bi bi-arrow-up-right"></i>
                    </a>

                </div>

            </div>

        </div>

    </section>


    <!-- photo credits for the pictures on this page -->
    <?= $chCredits ? pl_comm_photo_credits_html($chComm, array_keys($chCredits), $chCredits) : '' ?>

    <!-- ======================================================
         FINAL CTA
    ======================================================= -->

    <section class="pl-final-section">

        <div class="pl-final-shape shape-left"></div>
        <div class="pl-final-shape shape-right"></div>

        <div class="pl-container">

            <div class="pl-final-content">

                <div class="pl-final-icon">

                    <i class="bi bi-people-fill"></i>

                </div>

                <span>
                    PEOPLELINK COMMUNITY
                </span>

                <h2>
                    Your people.
                    Your opportunities.
                    <strong>Your community.</strong>
                </h2>

                <p>
                    Register your family, connect with professionals,
                    explore opportunities, participate in activities
                    and stay informed.
                </p>

                <div class="pl-final-buttons">

                    <a href="<?= $chE($U['register']) ?>" class="pl-main-button">
                        Create Account
                        <i class="bi bi-arrow-up-right"></i>
                    </a>

                    <a href="<?= $chE($U['profile']) ?>" class="pl-outline-button">
                        Complete Profile
                    </a>

                    <a href="/peoplelink/first/coming-soon.php" class="pl-outline-button">
                        Download App
                    </a>

                </div>

            </div>

        </div>

    </section>

</div>


<script>
/* every service card opens its service: a click anywhere on the card follows the card's own link */
document.querySelectorAll(".pl-service-card").forEach(function (card) {
    var link = card.querySelector("a[href]:not([href^='#'])"); if (!link) return;
    card.style.cursor = "pointer";
    card.addEventListener("click", function (e) { if (e.target.closest("a, button, input, select, textarea")) return; window.location.href = link.href; });
});
</script>
<?php include('footer.php'); ?>