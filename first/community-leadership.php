<?php
// Community Leadership (live: leaders_list / leaders_details) and Global Leadership (global-leadership.php sets $ldGlobal: global_leaders_*).
// Leaders are added and ordered by the admin (Admin → Leadership). Contact details show only when the admin allows it.
require_once __DIR__ . '/_web.php';
$ldGlobal = !empty($ldGlobal);
$ldE = pl_entity($ldGlobal ? 'global_leader' : 'community_leader');
if (!$ldGlobal) { web_require_login(); web_require_community(); }
$ldF = ['q' => trim((string)($_GET['q'] ?? '')), 'region' => trim((string)($_GET['region'] ?? '')), 'leadership_role' => trim((string)($_GET['role'] ?? ''))];
if (!$ldGlobal) $ldF['city'] = trim((string)($_GET['city'] ?? ''));
else { $ldF['country'] = trim((string)($_GET['country'] ?? '')); $ldF['position_type'] = trim((string)($_GET['position'] ?? '')); }
$ldF['leader_level'] = in_array($_GET['level'] ?? '', pl_opts($ldE['fields']['leader_level']), true) ? (string)$_GET['level'] : '';
$ldRes = pl_ent_list($ldE, $webCid, $ldF, $webUid, max(1, (int)($_GET['page'] ?? 1)), 24);
$ldOpts = function (string $col) use ($ldE, $webCid) {
    $a = []; $w = pl_ent_where($ldE, $webCid, $a);
    return array_column(rows("SELECT DISTINCT t.$col v FROM leaders t WHERE $w AND t.$col IS NOT NULL AND t.$col<>'' ORDER BY t.$col", $a), 'v');
};
// Founder / Chairman / President highlighted at the top of Global Leadership
$ldTop = $ldGlobal && !array_filter($ldF) ? pl_ent_list($ldE, $webCid, [], $webUid, 1, 50, "t.position_type IN ('Founder','Co-Founder','Chairman','President')", [])['items'] : [];
usort($ldTop, fn($a, $b) => array_search($a['position_type'], ['Founder', 'Co-Founder', 'Chairman', 'President']) <=> array_search($b['position_type'], ['Founder', 'Co-Founder', 'Chairman', 'President']));
$ldOne = null;
if (!empty($_GET['id'])) {
    $r = web_call(($ldGlobal ? 'global_leaders' : 'leaders') . '_details', ['id' => (int)$_GET['id']]);
    $ldOne = $r['item'] ?? null;
}
$ldPhoto = fn($l) => $l['photo'] ?: '/peoplelink/first/marketplace/images/no-photo.svg';
$ldSelf = $ldGlobal ? 'global-leadership.php' : 'community-leadership.php';
$ldFiltered = array_filter($ldF) !== [];
include('header.php'); ?>
<link rel="stylesheet" href="/peoplelink/first/css/pl-live.css?v=1">
<?= web_flash_html() ?>


<!-- =========================================================
     PEOPLELINK - COMMUNITY LEADERSHIP DIRECTORY
     PAGE 06
     No Header / No Footer
========================================================= -->

<div class="pl-leadership-page">

    <!-- =====================================================
         HERO
    ====================================================== -->
    <section class="pl-leader-hero">

        <div class="pl-leader-container">

            <div class="pl-leader-hero-grid">

                <div class="pl-leader-hero-content">

                    <span class="pl-leader-eyebrow">
                        <i class="bi bi-person-badge-fill"></i>
                        <?= $ldGlobal ? 'GLOBAL LEADERSHIP' : 'COMMUNITY LEADERSHIP' ?>
                    </span>

                    <h1>
                        Meet The People
                        <span><?= $ldGlobal ? 'Serving Every Community' : 'Serving ' . h($webComm['name'] ?? 'Our Community') ?></span>
                    </h1>

                    <p>
                        Discover leaders, representatives and key contributors
                        working towards the growth, development and welfare
                        of the community.
                    </p>

                    <div class="pl-leader-hero-buttons">

                        <a href="#leaders"
                           class="pl-leader-btn pl-leader-primary">
                            Explore Leaders
                            <i class="bi bi-arrow-down"></i>
                        </a>

                        <a href="#search-leaders"
                           class="pl-leader-btn pl-leader-soft">
                            <i class="bi bi-search"></i>
                            Search Directory
                        </a>

                        <a href="<?= $ldGlobal ? 'community-leadership.php' : 'global-leadership.php' ?>"
                           class="pl-leader-btn pl-leader-soft">
                            <i class="bi bi-globe2"></i>
                            <?= $ldGlobal ? 'Community Leaders' : 'Global Leaders' ?>
                        </a>

                    </div>

                    <div class="pl-leader-trust">

                        <span>
                            <i class="bi bi-shield-check"></i>
                            Approved Profiles
                        </span>

                        <span>
                            <i class="bi bi-geo-alt-fill"></i>
                            Community Specific
                        </span>

                    </div>

                </div>


                <!-- HERO VISUAL -->

                <div class="pl-leader-hero-visual">

                    <div class="pl-leader-main-image">

                        <img
                            src="/peoplelink/first/images/in/man-2.jpg?auto=format&fit=crop&w=1000&q=85"
                            alt="Community Leader">

                    </div>


                    <div class="pl-leader-mini-card pl-mini-top">

                        <div class="pl-mini-icon">
                            <i class="bi bi-people-fill"></i>
                        </div>

                        <div>
                            <strong>Community First</strong>
                            <span>Serving Together</span>
                        </div>

                    </div>


                    <div class="pl-leader-mini-card pl-mini-bottom">

                        <i class="bi bi-patch-check-fill"></i>

                        <div>
                            <strong>Verified</strong>
                            <span>Admin Approved</span>
                        </div>

                    </div>


                    <div class="pl-leader-circle">
                        <i class="bi bi-star-fill"></i>
                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================================
         INTRO
    ====================================================== -->
    <section class="pl-leader-intro">

        <div class="pl-leader-container">

            <div class="pl-leader-intro-grid">

                <div>

                    <span class="pl-leader-eyebrow">
                        <i class="bi bi-people-fill"></i>
                        <?= $ldGlobal ? 'GLOBAL LEADERS' : 'COMMUNITY LEADERS' ?>
                    </span>

                    <h2>
                        People Who Help
                        <span>Shape Our Future</span>
                    </h2>

                </div>

                <div>

                    <p>
                        <?= $ldGlobal ? 'These leaders represent PeopleLink across all communities.' : 'Leadership information displayed here is specific to the ' . h($webComm['name'] ?? 'selected') . ' community.' ?> Discover representatives,
                        committee members and contributors working across
                        different regions.
                    </p>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================================
         LEADER PROFILES
    ====================================================== -->
    <?php include __DIR__ . '/_ad_banner.php'; ?>

    <?php if ($ldOne): ?>
    <section class="pl-leader-intro" id="leader-profile">
        <div class="pl-leader-container">
            <div class="plv-card" style="display:grid;grid-template-columns:minmax(0,220px) 1fr;gap:28px;align-items:start">
                <img src="<?= h($ldPhoto($ldOne)) ?>" alt="<?= h($ldOne['name']) ?>" style="width:100%;aspect-ratio:1;object-fit:cover;border-radius:18px">
                <div>
                    <span class="pl-leader-eyebrow"><i class="bi bi-person-badge-fill"></i> <?= h(strtoupper($ldOne['designation'] ?: 'Leader')) ?></span>
                    <h2 style="margin:8px 0 4px"><?= h($ldOne['name']) ?></h2>
                    <strong class="pl-role"><?= h($ldOne['leadership_role']) ?></strong>
                    <div class="pl-profile-meta" style="margin:10px 0">
                        <?php if (!empty($ldOne['term_period'])): ?><span><i class="bi bi-calendar3"></i> <?= h($ldOne['term_period']) ?></span><?php endif; ?>
                        <?php if (!empty($ldOne['position_type'])): ?><span><i class="bi bi-award-fill"></i> <?= h($ldOne['position_type']) ?></span><?php endif; ?>
                        <?php $loc = trim(implode(', ', array_filter([$ldOne['city'] ?? '', $ldOne['region'] ?? '', $ldOne['country'] ?? ''])), ', '); if ($loc !== ''): ?><span><i class="bi bi-geo-alt-fill"></i> <?= h($loc) ?></span><?php endif; ?>
                    </div>
                    <?php if (!empty($ldOne['organisation'])): ?><p style="margin:0 0 10px"><i class="bi bi-building"></i> <strong><?= h($ldOne['organisation']) ?></strong></p><?php endif; ?>
                    <p style="white-space:pre-line"><?= h($ldOne['short_profile'] ?: ($ldOne['biography'] ?? '' ? '' : 'Profile details will be added soon.')) ?></p>
                    <?php if (!empty($ldOne['biography'])): ?><h3 style="margin:18px 0 6px;font-size:18px">Biography</h3><p style="white-space:pre-line"><?= h($ldOne['biography']) ?></p><?php endif; ?>
                    <?php if (!empty($ldOne['organisation_details'])): ?><h3 style="margin:18px 0 6px;font-size:18px">About <?= h($ldOne['organisation'] ?: 'the organisation') ?></h3><p style="white-space:pre-line"><?= h($ldOne['organisation_details']) ?></p><?php endif; ?>
                    <?php if ($webUser && !empty($ldOne['show_contact']) && ($ldOne['phone'] || $ldOne['email'])): ?>
                    <p style="display:flex;gap:18px;flex-wrap:wrap">
                        <?php if ($ldOne['phone']): ?><a style="color:#07579D;text-decoration:none;font-weight:600" href="tel:<?= h($ldOne['phone']) ?>"><i class="bi bi-telephone-fill"></i> <?= h($ldOne['phone']) ?></a><?php endif; ?>
                        <?php if ($ldOne['email']): ?><a style="color:#07579D;text-decoration:none;font-weight:600" href="mailto:<?= h($ldOne['email']) ?>"><i class="bi bi-envelope-fill"></i> <?= h($ldOne['email']) ?></a><?php endif; ?>
                    </p>
                    <?php elseif (!$webUser): ?><p><a href="<?= h(DASHBOARD_URL . 'login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '')) ?>">Login</a> to see contact details where shared.</p><?php endif; ?>
                    <a href="<?= h($ldSelf) ?>#leaders" class="pl-leader-small-btn">All leaders <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </section>
    <style>@media (max-width:640px){#leader-profile .plv-card{grid-template-columns:1fr !important}}</style>
    <?php endif; ?>

    <?php if ($ldTop && !$ldOne): ?>
    <section class="pl-leader-intro" id="founders">
        <div class="pl-leader-container">
            <span class="pl-leader-eyebrow"><i class="bi bi-stars"></i> FOUNDER, CHAIRMAN &amp; PRESIDENT</span>
            <h2 style="margin:8px 0 18px">Leading PeopleLink</h2>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:20px">
                <?php foreach ($ldTop as $t): ?>
                <a class="plv-card" href="<?= h($ldSelf) ?>?id=<?= (int)$t['id'] ?>#leader-profile" style="display:flex;gap:16px;align-items:center;text-decoration:none;color:inherit">
                    <img src="<?= h($ldPhoto($t)) ?>" alt="<?= h($t['name']) ?>" style="width:92px;height:92px;border-radius:50%;object-fit:cover;flex:none">
                    <span><small style="display:block;color:#07579D;font-weight:700;letter-spacing:.04em"><?= h(strtoupper($t['position_type'])) ?></small>
                        <strong style="display:block;font-size:18px"><?= h($t['name']) ?></strong>
                        <span style="display:block;color:#475569;font-size:14px"><?= h($t['designation'] ?: $t['leadership_role']) ?><?= !empty($t['organisation']) ? ' · ' . h($t['organisation']) : '' ?></span>
                        <?php if (!empty($t['country'])): ?><span style="display:block;color:#64748b;font-size:13px"><i class="bi bi-geo-alt-fill"></i> <?= h(trim(implode(', ', array_filter([$t['region'] ?? '', $t['country']])), ', ')) ?></span><?php endif; ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="pl-leader-profiles" id="leaders">

        <div class="pl-leader-container">

            <div class="pl-leader-section-heading">

                <div>

                    <span class="pl-leader-eyebrow">
                        <i class="bi bi-person-lines-fill"></i>
                        FEATURED LEADERS
                    </span>

                    <h2>
                        <?= $ldGlobal ? 'Global' : 'Community' ?>
                        <span><?= $ldFiltered ? 'Search results (' . (int)$ldRes['total'] . ')' : 'Representatives' ?></span>
                    </h2>

                </div>

                <a href="<?= $ldFiltered ? h($ldSelf) . '#leaders' : '#search-leaders' ?>"
                   class="pl-leader-small-btn">
                    <?= $ldFiltered ? 'Clear search' : 'Search Leaders' ?>
                    <i class="bi bi-arrow-right"></i>
                </a>

            </div>


            <div class="pl-leader-card-grid">
                <?php if (!$ldRes['items']): ?>
                <p style="grid-column:1/-1"><?= $ldFiltered ? 'No leaders match your search.' : 'Leader profiles will appear here once the admin adds them.' ?></p>
                <?php endif; foreach ($ldRes['items'] as $l): ?>
                <div class="pl-leader-profile-card">
                    <div class="pl-leader-profile-image">
                        <img src="<?= h($ldPhoto($l)) ?>" alt="<?= h($l['name']) ?>" loading="lazy">
                        <span class="pl-verified"><i class="bi bi-patch-check-fill"></i> Verified</span>
                    </div>
                    <div class="pl-leader-profile-body">
                        <div class="pl-leader-designation"><?= h(strtoupper($l['designation'] ?: ($l['position_type'] ?? '' ?: ($ldGlobal ? 'Global leadership' : 'Community leadership')))) ?></div>
                        <h3><?= h($l['name']) ?></h3>
                        <strong class="pl-role"><?= h($l['leadership_role']) ?></strong>
                        <?php if (!empty($l['organisation'])): ?><div style="font-size:13px;color:#475569;margin-top:4px"><i class="bi bi-building"></i> <?= h($l['organisation']) ?></div><?php endif; ?>
                        <div class="pl-profile-meta">
                            <?php if (!empty($l['term_period'])): ?><span><i class="bi bi-calendar3"></i> <?= h($l['term_period']) ?></span><?php endif; ?>
                            <?php $loc = trim(implode(', ', array_filter([$l['city'] ?? '', $l['region'] ?? '', $l['country'] ?? ''])), ', '); if ($loc !== ''): ?><span><i class="bi bi-geo-alt-fill"></i> <?= h($loc) ?></span><?php endif; ?>
                        </div>
                        <p><?= h(mb_strimwidth((string)$l['short_profile'], 0, 140, '…')) ?></p>
                        <a href="<?= h($ldSelf) ?>?id=<?= (int)$l['id'] ?>#leader-profile" class="pl-profile-link">View Profile <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>


    <!-- =====================================================
         IMAGE BREAK
    ====================================================== -->
    <section class="pl-leader-image-break">

        <div class="pl-leader-break-image">

            <img
                src="/peoplelink/first/images/in/family-1.jpg?auto=format&fit=crop&w=1800&q=85"
                alt="Community Leadership">

            <div class="pl-leader-break-overlay"></div>

            <div class="pl-leader-break-content">

                <i class="bi bi-people-fill"></i>

                <h2>
                    Leadership That
                    <span>Connects People</span>
                </h2>

                <p>
                    Strong communities grow when people work together.
                </p>

            </div>

        </div>

    </section>


    <!-- =====================================================
         LEADERSHIP LEVELS
    ====================================================== -->
    <section class="pl-leader-levels">

        <div class="pl-leader-container">

            <div class="pl-leader-section-heading">

                <div>

                    <span class="pl-leader-eyebrow">
                        <i class="bi bi-diagram-3-fill"></i>
                        LEADERSHIP BY LEVEL
                    </span>

                    <h2>
                        Find The Right
                        <span>Representative</span>
                    </h2>

                </div>

            </div>


            <div class="pl-leader-level-grid">


                <div class="pl-level-card">

                    <div class="pl-level-icon state">
                        <i class="bi bi-building"></i>
                    </div>

                    <span>01</span>

                    <h3>State Leadership</h3>

                    <p>
                        View state-level presidents, secretaries,
                        committee members and representatives.
                    </p>

                    <a href="<?= h($ldSelf) ?>?level=State#leaders">
                        Explore State Leaders
                        <i class="bi bi-arrow-right"></i>
                    </a>

                </div>


                <div class="pl-level-card">

                    <div class="pl-level-icon district">
                        <i class="bi bi-map-fill"></i>
                    </div>

                    <span>02</span>

                    <h3>District Leadership</h3>

                    <p>
                        Find community representatives responsible
                        for individual districts.
                    </p>

                    <a href="<?= h($ldSelf) ?>?level=District#leaders">
                        Explore District Leaders
                        <i class="bi bi-arrow-right"></i>
                    </a>

                </div>


                <div class="pl-level-card">

                    <div class="pl-level-icon regional">
                        <i class="bi bi-diagram-2-fill"></i>
                    </div>

                    <span>03</span>

                    <h3>Mandal / Regional</h3>

                    <p>
                        View Mandal, regional and local
                        community representatives.
                    </p>

                    <a href="<?= h($ldSelf) ?>?level=Mandal%20%2F%20Regional#leaders">
                        Explore Regional Leaders
                        <i class="bi bi-arrow-right"></i>
                    </a>

                </div>


                <div class="pl-level-card">

                    <div class="pl-level-icon local">
                        <i class="bi bi-geo-alt-fill"></i>
                    </div>

                    <span>04</span>

                    <h3>Local Representatives</h3>

                    <p>
                        Connect with authorised representatives
                        serving cities, towns and villages.
                    </p>

                    <a href="<?= h($ldSelf) ?>?level=Local#leaders">
                        Explore Local Leaders
                        <i class="bi bi-arrow-right"></i>
                    </a>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================================
         SEARCH DIRECTORY
    ====================================================== -->
    <section class="pl-leader-search-section" id="search-leaders">

        <div class="pl-leader-container">

            <div class="pl-leader-search-box">

                <div class="pl-search-title">

                    <div class="pl-search-icon">
                        <i class="bi bi-search"></i>
                    </div>

                    <div>

                        <span class="pl-leader-eyebrow">
                            LEADERSHIP DIRECTORY
                        </span>

                        <h2>
                            Find A <?= $ldGlobal ? "Global" : "Community" ?>
                            <span>Representative</span>
                        </h2>

                    </div>

                </div>


                <form class="pl-leader-search-form" method="get" action="<?= h($ldSelf) ?>#leaders"<?= $ldGlobal ? ' style="grid-template-columns:repeat(3,1fr)"' : '' ?>>
                    <?php if ($ldGlobal): ?><style>@media (max-width:900px){.pl-leader-search-form{grid-template-columns:repeat(2,1fr)!important}}@media (max-width:560px){.pl-leader-search-form{grid-template-columns:1fr!important}}</style><?php endif; ?>
                    <div class="pl-search-field"><i class="bi bi-globe2"></i>
                        <select name="region"><option value="">Region</option><?php foreach ($ldOpts('region') as $o): ?><option<?= $ldF['region'] === $o ? ' selected' : '' ?>><?= h($o) ?></option><?php endforeach; ?></select></div>
                    <?php if ($ldGlobal): ?>
                    <div class="pl-search-field"><i class="bi bi-flag"></i>
                        <select name="country"><option value="">Country</option><?php foreach ($ldOpts('country') as $o): ?><option<?= ($ldF['country'] ?? '') === $o ? ' selected' : '' ?>><?= h($o) ?></option><?php endforeach; ?></select></div>
                    <div class="pl-search-field"><i class="bi bi-award"></i>
                        <select name="position"><option value="">Position</option><?php foreach (pl_opts($ldE['fields']['position_type']) as $o): ?><option<?= ($ldF['position_type'] ?? '') === $o ? ' selected' : '' ?>><?= h($o) ?></option><?php endforeach; ?></select></div>
                    <?php endif; ?>
                    <?php if (!$ldGlobal): ?>
                    <div class="pl-search-field"><i class="bi bi-map"></i>
                        <select name="city"><option value="">City</option><?php foreach ($ldOpts('city') as $o): ?><option<?= ($ldF['city'] ?? '') === $o ? ' selected' : '' ?>><?= h($o) ?></option><?php endforeach; ?></select></div>
                    <?php endif; ?>
                    <div class="pl-search-field"><i class="bi bi-person-badge"></i>
                        <select name="role"><option value="">Role</option><?php foreach ($ldOpts('leadership_role') as $o): ?><option<?= $ldF['leadership_role'] === $o ? ' selected' : '' ?>><?= h($o) ?></option><?php endforeach; ?></select></div>
                    <div class="pl-search-field"><i class="bi bi-person"></i>
                        <input type="text" name="q" value="<?= h($ldF['q']) ?>" placeholder="Name or organisation"></div>
                    <?php if ($ldF['leader_level'] !== ''): ?><input type="hidden" name="level" value="<?= h($ldF['leader_level']) ?>"><?php endif; ?>
                    <button type="submit" class="pl-leader-search-btn">Search Leaders <i class="bi bi-search"></i></button>
                </form>

            </div>

        </div>

    </section>


    <!-- =====================================================
         PROFILE INFORMATION
    ====================================================== -->
    <section class="pl-profile-info-section">

        <div class="pl-leader-container">

            <div class="pl-profile-info-grid">

                <div class="pl-profile-info-image">

                    <img
                        src="/peoplelink/first/images/in/man-2.jpg?auto=format&fit=crop&w=900&q=85"
                        alt="Leader Profile">

                    <div class="pl-profile-floating">

                        <i class="bi bi-patch-check-fill"></i>

                        <div>
                            <strong>Approved Profile</strong>
                            <span>Community Admin Verified</span>
                        </div>

                    </div>

                </div>


                <div class="pl-profile-info-content">

                    <span class="pl-leader-eyebrow">
                        <i class="bi bi-person-vcard-fill"></i>
                        LEADER PROFILE
                    </span>

                    <h2>
                        Know The Person
                        <span>Behind The Role</span>
                    </h2>

                    <p>
                        Each detailed leader profile may contain
                        approved information about the person's role,
                        contribution, location and permitted contact details.
                    </p>


                    <div class="pl-profile-feature-list">

                        <div>
                            <i class="bi bi-person-fill"></i>
                            <span>Name & Photo</span>
                        </div>

                        <div>
                            <i class="bi bi-award-fill"></i>
                            <span>Designation</span>
                        </div>

                        <div>
                            <i class="bi bi-people-fill"></i>
                            <span>Community Role</span>
                        </div>

                        <div>
                            <i class="bi bi-geo-alt-fill"></i>
                            <span>Location</span>
                        </div>

                        <div>
                            <i class="bi bi-file-person-fill"></i>
                            <span>About / Contribution</span>
                        </div>

                        <div>
                            <i class="bi bi-telephone-fill"></i>
                            <span>Contact Information</span>
                        </div>

                    </div>


                    <div class="pl-profile-note">

                        <i class="bi bi-shield-lock-fill"></i>

                        <span>
                            Only approved information will be publicly displayed.
                        </span>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================================
         SUBMIT PROFILE
    ====================================================== -->
    <section class="pl-submit-section">

        <div class="pl-leader-container">

            <div class="pl-submit-box">

                <div class="pl-submit-icon">

                    <i class="bi bi-person-plus-fill"></i>

                </div>


                <div class="pl-submit-content">

                    <span class="pl-leader-eyebrow">
                        COMMUNITY PARTICIPATION
                    </span>

                    <h2>
                        Become A Listed
                        <span>Community Leader</span>
                    </h2>

                    <p>
                        Eligible leaders and authorised representatives
                        can submit their details for inclusion in the
                        community directory.
                    </p>

                    <small>
                        <i class="bi bi-shield-check"></i>
                        Profiles are published only after Community Admin approval.
                    </small>

                </div>


                <a href="/peoplelink/first/submit-leader.php" class="pl-leader-btn pl-leader-primary">

                    Submit Leadership Profile

                    <i class="bi bi-arrow-right"></i>

                </a>

            </div>

        </div>

    </section>


    <!-- =====================================================
         GLOBAL LEADERSHIP
    ====================================================== -->
    <section class="pl-global-leader-section">

        <div class="pl-leader-container">

            <div class="pl-global-leader-grid">

                <div class="pl-global-icon">

                    <i class="bi bi-globe-americas"></i>

                </div>


                <div class="pl-global-content">

                    <span class="pl-leader-eyebrow">
                        <i class="bi bi-globe2"></i>
                        GLOBAL LEADERSHIP
                    </span>

                    <h2>
                        Leadership Beyond
                        <span>One Community</span>
                    </h2>

                    <p>
                        PeopleLink may provide a separate Global Leadership
                        section for approved leaders intended to be visible
                        across the wider PeopleLink platform.
                    </p>

                </div>


                <a href="<?= $ldGlobal ? 'community-leadership.php' : 'global-leadership.php' ?>" class="pl-global-link">

                    <?= $ldGlobal ? 'View Community Leadership' : 'View Global Leadership' ?>

                    <i class="bi bi-arrow-right"></i>

                </a>

            </div>

        </div>

    </section>


    <!-- =====================================================
         FINAL CTA
    ====================================================== -->
    <section class="pl-leader-final">

        <div class="pl-leader-container">

            <div class="pl-leader-final-content">

                <div class="pl-final-leader-icon">
                    <i class="bi bi-people-fill"></i>
                </div>

                <span class="pl-leader-eyebrow">
                    STAY CONNECTED
                </span>

                <h2>
                    Connect With
                    <span>Your Community</span>
                </h2>

                <p>
                    Know your representatives and stay connected with
                    the people working for your community.
                </p>


                <div class="pl-final-leader-buttons">

                    <a href="/peoplelink/first/community-home.php" class="pl-leader-btn pl-white-btn">
                        <i class="bi bi-house-fill"></i>
                        Community Home
                    </a>

                    <a href="#search-leaders"
                       class="pl-leader-btn pl-outline-white-btn">
                        <i class="bi bi-grid-fill"></i>
                        Explore Directory
                    </a>

                    <a href="/peoplelink/module-4/Frontend/pages/support.php" class="pl-leader-btn pl-outline-white-btn">
                        <i class="bi bi-chat-dots-fill"></i>
                        Contact Community
                    </a>

                </div>

            </div>

        </div>

    </section>

</div>



<?php include('footer.php'); ?>