<?php include('header.php'); ?>


<!-- =========================================================
     PEOPLELINK — EXPLORE COMMUNITIES PAGE
========================================================= -->

<main class="pl-explore-page">


    <!-- =====================================================
         PAGE HERO
    ====================================================== -->

    <section class="pl-explore-hero">

        <div class="pl-explore-orb pl-explore-orb-one"></div>
        <div class="pl-explore-orb pl-explore-orb-two"></div>

        <div class="pl-about-container">

            <div class="pl-explore-hero-content">

                <span class="pl-explore-eyebrow">
                    <i class="fa-solid fa-people-group"></i>
                    EXPLORE COMMUNITIES
                </span>

                <h1>
                    Find Your Community.
                    <span>Access Your Network.</span>
                </h1>

                <p>
                    PeopleLink brings multiple communities together
                    through one common digital platform while keeping
                    each community's members, data, services and
                    activities independently managed.
                </p>

                <div class="pl-explore-breadcrumb">

                    <a href="index.php">
                        Home
                    </a>

                    <i class="fa-solid fa-chevron-right"></i>

                    <span>
                        Communities
                    </span>

                </div>

            </div>

        </div>

    </section>



    <!-- =====================================================
         SELECT COMMUNITY
    ====================================================== -->

    <?php require_once __DIR__ . '/_member_comm.php'; if (!pl_member_comm()): /* members already belong to a community */ ?>
    <section class="pl-community-selection">

        <div class="pl-about-container">

            <div class="pl-community-heading">

                <span class="pl-about-section-label">
                    SELECT YOUR COMMUNITY
                </span>

                <h2>
                    Find Your People.
                    <span>Choose Your Community.</span>
                </h2>

                <p>
                    Browse the available communities and enter the
                    community environment you belong to.
                </p>

            </div>


            <div class="pl-community-selection-layout">


                <!-- LEFT INTRO PANEL -->

                <div class="pl-community-selection-intro">

                    <div class="pl-selection-icon">

                        <i class="fa-solid fa-users"></i>

                    </div>

                    <span>
                        COMMUNITY FIRST
                    </span>

                    <h3>
                        Your Community.
                        <strong>Your Space.</strong>
                    </h3>

                    <p>
                        Select your community to discover relevant
                        people, families, opportunities, services
                        and community information.
                    </p>

                    <div class="pl-selection-stat">

                        <strong>12+</strong>

                        <span>
                            Communities available
                        </span>

                    </div>

                    <div class="pl-selection-mini">

                        <div>
                            <i class="fa-solid fa-heart"></i>
                            <span>Relationships</span>
                        </div>

                        <div>
                            <i class="fa-solid fa-briefcase"></i>
                            <span>Opportunities</span>
                        </div>

                        <div>
                            <i class="fa-solid fa-store"></i>
                            <span>Businesses</span>
                        </div>

                        <div>
                            <i class="fa-solid fa-calendar"></i>
                            <span>Events</span>
                        </div>

                    </div>

                </div>


                <!-- COMMUNITY GRID -->

                <div class="pl-community-grid">


                    <button
                        type="button"
                        class="pl-community-option active"
                        data-community="Arya Vysya"
                    >

                        <span class="pl-community-option-icon blue">
                            <?= pl_comm_icon(['slug' => 'aryavysya', 'name' => 'Arya Vysya'], 'inline') ?>
                        </span>

                        <span class="pl-community-option-text">
                            <strong>Arya Vysya</strong>
                            <small>Community Network</small>
                        </span>

                        <i class="fa-solid fa-arrow-right"></i>

                    </button>


                    <button
                        type="button"
                        class="pl-community-option"
                        data-community="Reddy"
                    >

                        <span class="pl-community-option-icon green">
                            <?= pl_comm_icon(['slug' => 'reddy', 'name' => 'Reddy'], 'inline') ?>
                        </span>

                        <span class="pl-community-option-text">
                            <strong>Reddy</strong>
                            <small>Community Network</small>
                        </span>

                        <i class="fa-solid fa-arrow-right"></i>

                    </button>


                    <button
                        type="button"
                        class="pl-community-option"
                        data-community="Kamma"
                    >

                        <span class="pl-community-option-icon orange">
                            <?= pl_comm_icon(['slug' => 'kamma', 'name' => 'Kamma'], 'inline') ?>
                        </span>

                        <span class="pl-community-option-text">
                            <strong>Kamma</strong>
                            <small>Community Network</small>
                        </span>

                        <i class="fa-solid fa-arrow-right"></i>

                    </button>


                    <button
                        type="button"
                        class="pl-community-option"
                        data-community="Kapu"
                    >

                        <span class="pl-community-option-icon purple">
                            <?= pl_comm_icon(['slug' => 'kapu', 'name' => 'Kapu'], 'inline') ?>
                        </span>

                        <span class="pl-community-option-text">
                            <strong>Kapu</strong>
                            <small>Community Network</small>
                        </span>

                        <i class="fa-solid fa-arrow-right"></i>

                    </button>


                    <button
                        type="button"
                        class="pl-community-option"
                        data-community="Banjara / Lambadi"
                    >

                        <span class="pl-community-option-icon red">
                            <?= pl_comm_icon(['slug' => 'banjara', 'name' => 'Banjara / Lambadi'], 'inline') ?>
                        </span>

                        <span class="pl-community-option-text">
                            <strong>Banjara / Lambadi</strong>
                            <small>Community Network</small>
                        </span>

                        <i class="fa-solid fa-arrow-right"></i>

                    </button>


                    <button
                        type="button"
                        class="pl-community-option"
                        data-community="Yadava / Golla"
                    >

                        <span class="pl-community-option-icon green">
                            <?= pl_comm_icon(['slug' => 'yadava', 'name' => 'Yadava / Golla'], 'inline') ?>
                        </span>

                        <span class="pl-community-option-text">
                            <strong>Yadava / Golla</strong>
                            <small>Community Network</small>
                        </span>

                        <i class="fa-solid fa-arrow-right"></i>

                    </button>


                    <button
                        type="button"
                        class="pl-community-option"
                        data-community="Padmashali"
                    >

                        <span class="pl-community-option-icon blue">
                            <?= pl_comm_icon(['slug' => 'padmashali', 'name' => 'Padmashali'], 'inline') ?>
                        </span>

                        <span class="pl-community-option-text">
                            <strong>Padmashali</strong>
                            <small>Community Network</small>
                        </span>

                        <i class="fa-solid fa-arrow-right"></i>

                    </button>


                    <button
                        type="button"
                        class="pl-community-option"
                        data-community="Goud"
                    >

                        <span class="pl-community-option-icon orange">
                            <?= pl_comm_icon(['slug' => 'goud', 'name' => 'Goud'], 'inline') ?>
                        </span>

                        <span class="pl-community-option-text">
                            <strong>Goud</strong>
                            <small>Community Network</small>
                        </span>

                        <i class="fa-solid fa-arrow-right"></i>

                    </button>


                    <button
                        type="button"
                        class="pl-community-option"
                        data-community="Chakali/Rajaka"
                    >

                        <span class="pl-community-option-icon purple">
                            <?= pl_comm_icon(['slug' => 'chakali', 'name' => 'Chakali/Rajaka'], 'inline') ?>
                        </span>

                        <span class="pl-community-option-text">
                            <strong>Chakali/Rajaka</strong>
                            <small>Community Network</small>
                        </span>

                        <i class="fa-solid fa-arrow-right"></i>

                    </button>


                    <button
                        type="button"
                        class="pl-community-option"
                        data-community="Mudiraj"
                    >

                        <span class="pl-community-option-icon red">
                            <?= pl_comm_icon(['slug' => 'mudiraj', 'name' => 'Mudiraj'], 'inline') ?>
                        </span>

                        <span class="pl-community-option-text">
                            <strong>Mudiraj</strong>
                            <small>Community Network</small>
                        </span>

                        <i class="fa-solid fa-arrow-right"></i>

                    </button>


                    <button
                        type="button"
                        class="pl-community-option"
                        data-community="Viswakarma"
                    >

                        <span class="pl-community-option-icon blue">
                            <?= pl_comm_icon(['slug' => 'viswakarma', 'name' => 'Viswakarma'], 'inline') ?>
                        </span>

                        <span class="pl-community-option-text">
                            <strong>Viswakarma</strong>
                            <small>Community Network</small>
                        </span>

                        <i class="fa-solid fa-arrow-right"></i>

                    </button>


                    <button
                        type="button"
                        class="pl-community-option"
                        data-community="Other Communities"
                    >

                        <span class="pl-community-option-icon green">
                            <i class="fa-solid fa-plus"></i>
                        </span>

                        <span class="pl-community-option-text">
                            <strong>Other Communities</strong>
                            <small>Coming to PeopleLink</small>
                        </span>

                        <i class="fa-solid fa-arrow-right"></i>

                    </button>

                </div>

            </div>


            <div class="pl-community-selection-note">

                <i class="fa-solid fa-circle-info"></i>

                <p>
                    More communities can be added to the PeopleLink
                    platform as they are onboarded.
                </p>

            </div>

        </div>

    </section>


    <?php endif; ?>

    <!-- =====================================================
         YOUR COMMUNITY DIGITAL SPACE
    ====================================================== -->

    <section class="pl-community-space">

        <div class="pl-about-container">

            <div class="pl-community-space-heading">

                <span class="pl-about-section-label">
                    YOUR COMMUNITY. YOUR DIGITAL SPACE.
                </span>

                <h2>
                    Everything Your Community
                    <span>Needs in One Place</span>
                </h2>

                <p>
                    Once you select a community, you can access that
                    community's dedicated services and information.
                </p>

            </div>


            <div class="pl-community-services-grid">


                <style>a.pl-community-service-card{text-decoration:none!important;color:inherit;cursor:pointer;transition:transform .2s,box-shadow .2s}a.pl-community-service-card:hover{transform:translateY(-3px)}a.pl-community-service-card:focus-visible{outline:3px solid #1689CF;outline-offset:3px}</style>
<a href="/peoplelink/module-4/Frontend/pages/index.php" class="pl-community-service-card blue">
                    <i class="fa-solid fa-heart"></i>
                    <strong>Matrimony</strong>
                    <span>Relationships & Matches</span>
                </a>


                <a href="/peoplelink/first/m-f-registration/member-family-registration.php" class="pl-community-service-card green">
                    <i class="fa-solid fa-people-group"></i>
                    <strong>Family Registration</strong>
                    <span>Family Tree & Members</span>
                </a>


                <a href="/peoplelink/first/job/job-search-results.php?scope=community" class="pl-community-service-card orange">
                    <i class="fa-solid fa-briefcase"></i>
                    <strong>Community Jobs</strong>
                    <span>Jobs & Career Opportunities</span>
                </a>


                <a href="/peoplelink/first/professional-and-business-directory.php" class="pl-community-service-card purple">
                    <i class="fa-solid fa-store"></i>
                    <strong>Professionals & Businesses</strong>
                    <span>Community Directory</span>
                </a>


                <a href="/peoplelink/first/community-leadership.php" class="pl-community-service-card red">
                    <i class="fa-solid fa-user-tie"></i>
                    <strong>Leadership Directory</strong>
                    <span>Leaders & Representatives</span>
                </a>


                <a href="/peoplelink/first/events-ads/events-ads-home.php" class="pl-community-service-card blue">
                    <i class="fa-solid fa-calendar-days"></i>
                    <strong>Events</strong>
                    <span>Programs & Celebrations</span>
                </a>


                <a href="/peoplelink/first/events-ads/events-ads-listings.php?type=ad" class="pl-community-service-card orange">
                    <i class="fa-solid fa-bullhorn"></i>
                    <strong>Advertisements</strong>
                    <span>Community Promotions</span>
                </a>


                <a href="/peoplelink/first/marketplace/marketplace-home.php" class="pl-community-service-card green">
                    <i class="fa-solid fa-house"></i>
                    <strong>Property & Marketplace</strong>
                    <span>Listings & Opportunities</span>
                </a>


                <a href="/peoplelink/first/community/support-requests.php?category=education" class="pl-community-service-card purple">
                    <i class="fa-solid fa-graduation-cap"></i>
                    <strong>Education Support</strong>
                    <span>Education Opportunities</span>
                </a>


                <a href="/peoplelink/first/community/support-requests.php?category=emergency" class="pl-community-service-card red">
                    <i class="fa-solid fa-kit-medical"></i>
                    <strong>Emergency Support</strong>
                    <span>Approved Support Requests</span>
                </a>


                <a href="/peoplelink/first/near-me/near-me.php" class="pl-community-service-card blue">
                    <i class="fa-solid fa-location-dot"></i>
                    <strong>Near Me</strong>
                    <span>Useful Nearby Services</span>
                </a>


                <a href="/peoplelink/first/events-ads/events-ads-home.php" class="pl-community-service-card green">
                    <i class="fa-solid fa-video"></i>
                    <strong>Live Streaming</strong>
                    <span>Community Live Events</span>
                </a>


                <a href="/peoplelink/first/profile/notifications.php" class="pl-community-service-card orange">
                    <i class="fa-solid fa-bell"></i>
                    <strong>Notifications</strong>
                    <span>Important Community Updates</span>
                </a>

            </div>

        </div>

    </section>



    <!-- =====================================================
         COMMUNITY SPECIFIC EXPERIENCE
    ====================================================== -->

    <section class="pl-community-experience">

        <div class="pl-about-container">

            <div class="pl-experience-box">


                <div class="pl-experience-visual">

                    <div class="pl-experience-main">

                        <div class="pl-experience-logo">

                            <img
                                src="images/logo.jpeg?v=plc1"
                                alt="PeopleLink"
                            >

                        </div>

                        <span>
                            PEOPLELINK
                        </span>

                        <strong>
                            Reddy Community
                        </strong>

                        <small>
                            Dedicated Digital Environment
                        </small>

                    </div>


                    <div class="pl-experience-floating one">
                        <i class="fa-solid fa-users"></i>
                        Members
                    </div>

                    <div class="pl-experience-floating two">
                        <i class="fa-solid fa-heart"></i>
                        Matrimony
                    </div>

                    <div class="pl-experience-floating three">
                        <i class="fa-solid fa-briefcase"></i>
                        Jobs
                    </div>

                    <div class="pl-experience-floating four">
                        <i class="fa-solid fa-calendar"></i>
                        Events
                    </div>

                </div>


                <div class="pl-experience-content">

                    <span class="pl-about-section-label">
                        COMMUNITY-SPECIFIC EXPERIENCE
                    </span>

                    <h2>
                        Your Community.
                        <span>Your Relevant Experience.</span>
                    </h2>

                    <p>
                        PeopleLink keeps community information properly
                        separated so members can focus on the people,
                        services and opportunities relevant to their
                        community.
                    </p>

                    <p>
                        For example, if you select
                        <strong>Reddy Community</strong>, you will
                        primarily see Reddy community members, matrimony
                        profiles, families, jobs, professionals, leaders
                        and other community-specific services.
                    </p>

                    <div class="pl-experience-note">

                        <i class="fa-solid fa-shield-halved"></i>

                        <span>
                            Information belonging exclusively to another
                            community will not be mixed into your
                            community environment.
                        </span>

                    </div>

                </div>

            </div>

        </div>

    </section>



    <!-- =====================================================
         ONE PLATFORM MANY COMMUNITIES
    ====================================================== -->

    <section class="pl-community-structure">

        <div class="pl-about-container">

            <div class="pl-structure-heading">

                <span class="pl-about-section-label">
                    COMMON TECHNOLOGY
                </span>

                <h2>
                    One Platform,
                    <span>Many Communities.</span>
                </h2>

                <p>
                    Every community can maintain its own digital identity
                    while operating through the common PeopleLink
                    technology platform.
                </p>

            </div>


            <div class="pl-community-identity-row">

                <div class="pl-community-identity-item blue">
                    <i class="fa-solid fa-image"></i>
                    <strong>Logo</strong>
                </div>

                <div class="pl-community-identity-item green">
                    <i class="fa-solid fa-palette"></i>
                    <strong>Branding</strong>
                </div>

                <div class="pl-community-identity-item orange">
                    <i class="fa-solid fa-globe"></i>
                    <strong>Domain / Subdomain</strong>
                </div>

                <div class="pl-community-identity-item purple">
                    <i class="fa-solid fa-users"></i>
                    <strong>Members</strong>
                </div>

                <div class="pl-community-identity-item red">
                    <i class="fa-solid fa-user-shield"></i>
                    <strong>Admins</strong>
                </div>

                <div class="pl-community-identity-item blue">
                    <i class="fa-solid fa-layer-group"></i>
                    <strong>Services</strong>
                </div>

                <div class="pl-community-identity-item green">
                    <i class="fa-solid fa-file-lines"></i>
                    <strong>Community Content</strong>
                </div>

            </div>

        </div>

    </section>



    <!-- =====================================================
         GLOBAL SERVICES
    ====================================================== -->

    <section class="pl-community-global">

        <div class="pl-about-container">

            <div class="pl-global-community-box">

                <div class="pl-global-community-content">

                    <span class="pl-about-section-label">
                        GLOBAL SERVICES
                    </span>

                    <h2>
                        Opportunities Can
                        <span>Go Beyond One Community</span>
                    </h2>

                    <p>
                        Certain approved services may also be available
                        across communities depending on the configured
                        visibility.
                    </p>

                    <p>
                        Community-specific information remains restricted
                        to the relevant community.
                    </p>

                </div>


                <div class="pl-global-community-services">

                    <div>
                        <i class="fa-solid fa-briefcase"></i>
                        <strong>Global Jobs</strong>
                    </div>

                    <div>
                        <i class="fa-solid fa-calendar-days"></i>
                        <strong>Global Events</strong>
                    </div>

                    <div>
                        <i class="fa-solid fa-bullhorn"></i>
                        <strong>Global Advertisements</strong>
                    </div>

                    <div>
                        <i class="fa-solid fa-house"></i>
                        <strong>Global Property</strong>
                    </div>

                </div>

            </div>

        </div>

    </section>



    <!-- =====================================================
         CAN'T FIND COMMUNITY
    ====================================================== -->

    <section class="pl-missing-community">

        <div class="pl-about-container">

            <div class="pl-missing-box">

                <div class="pl-missing-icon">

                    <i class="fa-solid fa-circle-question"></i>

                </div>

                <div class="pl-missing-content">

                    <span class="pl-about-section-label">
                        EXPANDING THE NETWORK
                    </span>

                    <h2>
                        Can't Find Your
                        <span>Community?</span>
                    </h2>

                    <p>
                        PeopleLink is continuously expanding to support
                        more communities. If your community is not
                        currently available, you can contact PeopleLink
                        for onboarding.
                    </p>

                </div>

                <div class="pl-missing-buttons">

                    <a
                        href="#"
                        class="pl-community-btn primary"
                    >
                        <i class="fa-solid fa-plus"></i>
                        Request Community Addition
                    </a>

                    <a
                        href="#contact"
                        class="pl-community-btn secondary"
                    >
                        <i class="fa-solid fa-envelope"></i>
                        Contact Us
                    </a>

                </div>

            </div>

        </div>

    </section>



    <!-- =====================================================
         FINAL CTA
    ====================================================== -->

    <section class="pl-community-final">

        <div class="pl-community-final-orb"></div>

        <div class="pl-about-container">

            <div class="pl-community-final-content">

                <span>
                    CONNECT • DISCOVER • BELONG
                </span>

                <h2>
                    Continue to
                    <strong>Your Community</strong>
                </h2>

                <p>
                    Select your community to access your personalised
                    community dashboard and services.
                </p>

                <div class="pl-community-final-buttons">

                    <a
                        href="#communityList"
                        class="pl-community-final-btn white"
                    >
                        <i class="fa-solid fa-users"></i>
                        Select Community
                    </a>

                    <a
                        href="#login"
                        class="pl-community-final-btn green"
                    >
                        <i class="fa-solid fa-right-to-bracket"></i>
                        Login
                    </a>

                    <a
                        href="#"
                        class="pl-community-final-btn outline"
                    >
                        <i class="fa-solid fa-user-plus"></i>
                        Create Account
                    </a>

                </div>

            </div>

        </div>

    </section>


</main>


<?php include('footer.php'); ?>
<script>/* plSelIcon: the selected-community box shows the icon of the community the visitor picks */
document.addEventListener('click', function (e) { var c = e.target.closest('[data-community]'); if (!c) return; var i = c.querySelector('i'), box = document.querySelector('.selected-icon'); if (i && box) box.innerHTML = i.outerHTML; });
</script>
