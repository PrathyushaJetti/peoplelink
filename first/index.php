<?php
require_once __DIR__ . '/../matrimoney/includes/bridge.php';
require_once __DIR__ . '/_member_comm.php';
pl_ensure_schema();
if ($plIdxComm = pl_member_comm()) { header('Location: community-home.php?c=' . urlencode($plIdxComm['slug'])); exit; } // members land on their community dashboard
include('header.php'); ?>

 

<!-- =========================================================
     PEOPLELINK COMMUNITY HERO
========================================================= -->

<section class="pl-community-hero" id="peoplelinkHero">

    <!-- Background Decoration -->
    <div class="pl-hero-bg-shape pl-bg-one"></div>
    <div class="pl-hero-bg-shape pl-bg-two"></div>
    <div class="pl-hero-grid"></div>

    <div class="pl-hero-container">

        <!-- =========================
             LEFT CONTENT
        ========================== -->
        <div class="pl-hero-content">

            <div class="pl-hero-eyebrow">
                <span class="pl-eyebrow-line"></span>
                CONNECT • DISCOVER • BELONG
                <span class="pl-eyebrow-line"></span>
            </div>

            <h1>
                One Platform.
                <span>Many Communities.</span>
                Stronger Connections.
            </h1>

            <p class="pl-hero-intro">
                A community where relationships begin, families stay connected,
                opportunities grow and everyday needs are easier to find.
            </p>

            <p class="pl-hero-description">
                PeopleLink brings together
                <strong>Matrimony, Families, Jobs, Businesses, Marketplace,
                Events and Community Services</strong>
                in one trusted place — designed around the people and
                communities that matter to you.
            </p>

            <!-- Buttons -->
            <div class="pl-hero-buttons">

                <a href="/peoplelink/first/community-page.php?join=1" class="pl-btn pl-btn-primary">
                    <i class="fa-solid fa-users"></i>
                    <span>Join the Community</span>
                    <i class="fa-solid fa-arrow-right pl-btn-arrow"></i>
                </a>

                <a href="/peoplelink/first/coming-soon.php" class="pl-btn pl-btn-secondary">
                    <i class="fa-solid fa-mobile-screen-button"></i>
                    <span>Download the App</span>
                </a>

            </div>

            <!-- Trust / Feature Points -->
            <div class="pl-hero-features">

                <style>a.pl-feature-item{text-decoration:none!important;color:inherit;cursor:pointer;transition:transform .2s,box-shadow .2s}a.pl-feature-item:hover{transform:translateY(-3px)}a.pl-feature-item:focus-visible{outline:3px solid #1689CF;outline-offset:3px}</style>
<a href="/peoplelink/module-4/Frontend/pages/index.php" class="pl-feature-item">
                    <div class="pl-feature-icon feature-red">
                        <i class="fa-solid fa-heart"></i>
                    </div>

                    <div>
                        <strong>Matrimony & Relationships</strong>
                        <span>
                            Find meaningful connections within your community.
                        </span>
                    </div>
                </a>

                <a href="/peoplelink/first/m-f-registration/member-family-registration.php" class="pl-feature-item">
                    <div class="pl-feature-icon feature-green">
                        <i class="fa-solid fa-people-roof"></i>
                    </div>

                    <div>
                        <strong>Family & Community</strong>
                        <span>
                            Stay connected with family and community members.
                        </span>
                    </div>
                </a>

                <a href="/peoplelink/first/job/jobs-home.php" class="pl-feature-item">
                    <div class="pl-feature-icon feature-orange">
                        <i class="fa-solid fa-briefcase"></i>
                    </div>

                    <div>
                        <strong>Jobs & Opportunities</strong>
                        <span>
                            Discover careers, businesses and new opportunities.
                        </span>
                    </div>
                </a>

            </div>

        </div>


        <!-- =========================
             RIGHT COMMUNITY VISUAL
        ========================== -->
        <div class="pl-hero-visual">

            <div class="pl-visual-glow"></div>

            <!-- Decorative Rings -->
            <div class="pl-ring pl-ring-one"></div>
            <div class="pl-ring pl-ring-two"></div>
            <div class="pl-ring pl-ring-three"></div>


            <!-- Main Community Circle -->
            <div class="pl-community-center">

                <div class="pl-center-inner">

                    <div class="pl-center-logo pl-center-plc" style="width:clamp(62px, 8.8vw, 120px);height:auto;background:none;box-shadow:none;border-radius:0;padding:0">
                        <img src="/peoplelink/first/images/plc-mark.png" alt="PeopleLink Communities logo" style="width:100%;height:auto;display:block;mix-blend-mode:multiply">
                    </div>

                    <strong>PeopleLink</strong>

                    <small>
                        Communities
                    </small>

                </div>

            </div>


            <!-- =====================
                 COMMUNITY CARDS
            ====================== -->

            <!-- Matrimony -->
            <style>a.pl-social-card{text-decoration:none!important;color:inherit;cursor:pointer;transition:transform .2s,box-shadow .2s}a.pl-social-card:focus-visible{outline:3px solid #1689CF;outline-offset:3px}</style>
<a href="/peoplelink/module-4/Frontend/pages/index.php" class="pl-social-card card-matrimony">

                <div class="pl-social-icon">
                    <i class="fa-solid fa-heart"></i>
                </div>

                <div>
                    <strong>Matrimony</strong>
                    <span>Relationships</span>
                </div>

            </a>


            <!-- Family -->
            <a href="/peoplelink/first/m-f-registration/member-family-registration.php" class="pl-social-card card-family">

                <div class="pl-social-icon">
                    <i class="fa-solid fa-people-roof"></i>
                </div>

                <div>
                    <strong>Family</strong>
                    <span>Stay Connected</span>
                </div>

            </a>


            <!-- Jobs -->
            <a href="/peoplelink/first/job/jobs-home.php" class="pl-social-card card-jobs">

                <div class="pl-social-icon">
                    <i class="fa-solid fa-briefcase"></i>
                </div>

                <div>
                    <strong>Jobs</strong>
                    <span>Opportunities</span>
                </div>

            </a>


            <!-- Business -->
            <a href="/peoplelink/first/professional-and-business-directory.php" class="pl-social-card card-business">

                <div class="pl-social-icon">
                    <i class="fa-solid fa-store"></i>
                </div>

                <div>
                    <strong>Businesses</strong>
                    <span>Trusted Services</span>
                </div>

            </a>


            <!-- Marketplace -->
            <a href="/peoplelink/first/marketplace/marketplace-home.php" class="pl-social-card card-market">

                <div class="pl-social-icon">
                    <i class="fa-solid fa-bag-shopping"></i>
                </div>

                <div>
                    <strong>Marketplace</strong>
                    <span>Buy & Sell</span>
                </div>

            </a>


            <!-- Events -->
            <a href="/peoplelink/first/events-ads/events-ads-home.php" class="pl-social-card card-events">

                <div class="pl-social-icon">
                    <i class="fa-solid fa-calendar-days"></i>
                </div>

                <div>
                    <strong>Events</strong>
                    <span>Community Life</span>
                </div>

            </a>


            <!-- Small floating notification -->
            <div class="pl-floating-message">

                <div class="pl-message-avatar">
                    <i class="fa-solid fa-user"></i>
                </div>

                <div>
                    <strong>Community Connected</strong>
                    <span>People. Families. Opportunities.</span>
                </div>

                <i class="fa-solid fa-circle-check"></i>

            </div>


        </div>

    </div>


    <!-- Bottom Scroll Indicator -->
    <div class="pl-scroll-indicator">

        <span>Explore PeopleLink</span>

        <i class="fa-solid fa-arrow-down"></i>

    </div>

</section>

<?php include __DIR__ . '/_ads_slider.php'; ?>
<?php include __DIR__ . '/_home_feed.php'; ?>

<!-- =========================================================
     PEOPLELINK COMMUNITIES SECTION
========================================================= -->

<section class="pl-communities" id="communityList">

    <!-- Decorative background -->
    <div class="pl-community-bg">
        <span class="pl-bg-circle circle-one"></span>
        <span class="pl-bg-circle circle-two"></span>
        <span class="pl-bg-dot dot-one"></span>
        <span class="pl-bg-dot dot-two"></span>
    </div>


    <div class="pl-community-container">

        <!-- =================================================
             SECTION HEADER
        ================================================== -->

        <div class="pl-community-heading">

            <span class="pl-community-eyebrow">
                <i class="fa-solid fa-people-group"></i>
                OUR COMMUNITIES
            </span>

            <h2>
                Choose Your
                <span>Community</span>
            </h2>

            <p>
                PeopleLink brings multiple communities together on one
                trusted technology platform, while keeping each community
                as its own independent digital environment.
            </p>

        </div>


        <!-- =================================================
             MAIN COMMUNITY AREA
        ================================================== -->

        <div class="pl-community-layout">


            <!-- =================================================
                 LEFT INTRO PANEL
            ================================================== -->

            <div class="pl-community-intro">

                <div class="pl-intro-top">

                    <span class="pl-intro-label">
                        <i class="fa-solid fa-heart"></i>
                        COMMUNITY FIRST
                    </span>

                    <div class="pl-intro-icon">
                        <i class="fa-solid fa-people-roof"></i>
                    </div>

                </div>


                <h3>
                    Find Your People.
                    <strong>Build Your Connections.</strong>
                </h3>

                <p>
                    Discover people, relationships, opportunities,
                    businesses and experiences connected to your
                    community.
                </p>


                <!-- Selected Community -->

                <div class="pl-selected-community">

                    <span class="selected-label">
                        SELECTED COMMUNITY
                    </span>

                    <div class="selected-community-name">

                        <span class="selected-icon">
                            <?= pl_comm_icon(['slug' => 'aryavysya', 'name' => 'Arya Vysya'], 'inline') ?>
                        </span>

                        <strong id="selectedCommunity">
                            Arya Vysya
                        </strong>

                        <i class="fa-solid fa-check selected-check"></i>

                    </div>

                </div>


                <!-- Benefits -->

                <div class="pl-community-benefits">

                    <div class="pl-benefit">
                        <span>
                            <i class="fa-solid fa-heart"></i>
                        </span>

                        <div>
                            <strong>Relationships</strong>
                            <small>Meaningful connections</small>
                        </div>
                    </div>


                    <div class="pl-benefit">
                        <span>
                            <i class="fa-solid fa-briefcase"></i>
                        </span>

                        <div>
                            <strong>Opportunities</strong>
                            <small>Jobs & careers</small>
                        </div>
                    </div>


                    <div class="pl-benefit">
                        <span>
                            <i class="fa-solid fa-store"></i>
                        </span>

                        <div>
                            <strong>Businesses</strong>
                            <small>Discover local businesses</small>
                        </div>
                    </div>


                    <div class="pl-benefit">
                        <span>
                            <i class="fa-solid fa-calendar-days"></i>
                        </span>

                        <div>
                            <strong>Events</strong>
                            <small>Stay connected</small>
                        </div>
                    </div>

                </div>

            </div>


            <!-- =================================================
                 RIGHT COMMUNITY SELECTOR
            ================================================== -->

            <div class="pl-community-selector">

                <div class="pl-selector-header">

                    <div>
                        <span class="selector-eyebrow">
                            SELECT YOUR COMMUNITY
                        </span>

                        <h3>
                            Choose a community to continue
                        </h3>
                    </div>

                    <span class="community-count">
                        <strong><?php try { echo (int)db()->query('SELECT COUNT(*) FROM communities WHERE is_active=1')->fetchColumn(); } catch (Throwable $e) { echo 40; } ?></strong>
                        Communities
                    </span>

                </div>


                <!-- Community Cards -->

                <div class="pl-community-grid">


                    <button
                        type="button"
                        class="pl-community-card active"
                        data-community="Arya Vysya"
                    >
                        <span class="community-card-icon blue">
                            <?= pl_comm_icon(['slug' => 'aryavysya', 'name' => 'Arya Vysya'], 'inline') ?>
                        </span>

                        <span class="community-card-content">
                            <strong>Arya Vysya</strong>
                            <small>Community</small>
                        </span>

                        <i class="fa-solid fa-arrow-right card-arrow"></i>
                    </button>


                    <button
                        type="button"
                        class="pl-community-card"
                        data-community="Reddy"
                    >
                        <span class="community-card-icon green">
                            <?= pl_comm_icon(['slug' => 'reddy', 'name' => 'Reddy'], 'inline') ?>
                        </span>

                        <span class="community-card-content">
                            <strong>Reddy</strong>
                            <small>Community</small>
                        </span>

                        <i class="fa-solid fa-arrow-right card-arrow"></i>
                    </button>


                    <button
                        type="button"
                        class="pl-community-card"
                        data-community="Kamma"
                    >
                        <span class="community-card-icon orange">
                            <?= pl_comm_icon(['slug' => 'kamma', 'name' => 'Kamma'], 'inline') ?>
                        </span>

                        <span class="community-card-content">
                            <strong>Kamma</strong>
                            <small>Community</small>
                        </span>

                        <i class="fa-solid fa-arrow-right card-arrow"></i>
                    </button>


                    <button
                        type="button"
                        class="pl-community-card"
                        data-community="Kapu"
                    >
                        <span class="community-card-icon red">
                            <?= pl_comm_icon(['slug' => 'kapu', 'name' => 'Kapu'], 'inline') ?>
                        </span>

                        <span class="community-card-content">
                            <strong>Kapu</strong>
                            <small>Community</small>
                        </span>

                        <i class="fa-solid fa-arrow-right card-arrow"></i>
                    </button>


                    <button
                        type="button"
                        class="pl-community-card"
                        data-community="Banjara"
                    >
                        <span class="community-card-icon purple">
                            <?= pl_comm_icon(['slug' => 'banjara', 'name' => 'Banjara'], 'inline') ?>
                        </span>

                        <span class="community-card-content">
                            <strong>Banjara</strong>
                            <small>Community</small>
                        </span>

                        <i class="fa-solid fa-arrow-right card-arrow"></i>
                    </button>


                    <button
                        type="button"
                        class="pl-community-card"
                        data-community="Yadava"
                    >
                        <span class="community-card-icon blue">
                            <?= pl_comm_icon(['slug' => 'yadava', 'name' => 'Yadava'], 'inline') ?>
                        </span>

                        <span class="community-card-content">
                            <strong>Yadava</strong>
                            <small>Community</small>
                        </span>

                        <i class="fa-solid fa-arrow-right card-arrow"></i>
                    </button>


                    <button
                        type="button"
                        class="pl-community-card"
                        data-community="Padmashali"
                    >
                        <span class="community-card-icon orange">
                            <?= pl_comm_icon(['slug' => 'padmashali', 'name' => 'Padmashali'], 'inline') ?>
                        </span>

                        <span class="community-card-content">
                            <strong>Padmashali</strong>
                            <small>Community</small>
                        </span>

                        <i class="fa-solid fa-arrow-right card-arrow"></i>
                    </button>


                    <button
                        type="button"
                        class="pl-community-card"
                        data-community="Goud"
                    >
                        <span class="community-card-icon green">
                            <?= pl_comm_icon(['slug' => 'goud', 'name' => 'Goud'], 'inline') ?>
                        </span>

                        <span class="community-card-content">
                            <strong>Goud</strong>
                            <small>Community</small>
                        </span>

                        <i class="fa-solid fa-arrow-right card-arrow"></i>
                    </button>


                    <button
                        type="button"
                        class="pl-community-card"
                        data-community="Chakali/Rajaka"
                    >
                        <span class="community-card-icon red">
                            <?= pl_comm_icon(['slug' => 'chakali', 'name' => 'Chakali/Rajaka'], 'inline') ?>
                        </span>

                        <span class="community-card-content">
                            <strong>Chakali/Rajaka</strong>
                            <small>Community</small>
                        </span>

                        <i class="fa-solid fa-arrow-right card-arrow"></i>
                    </button>


                    <button
                        type="button"
                        class="pl-community-card"
                        data-community="Mudiraj"
                    >
                        <span class="community-card-icon purple">
                            <?= pl_comm_icon(['slug' => 'mudiraj', 'name' => 'Mudiraj'], 'inline') ?>
                        </span>

                        <span class="community-card-content">
                            <strong>Mudiraj</strong>
                            <small>Community</small>
                        </span>

                        <i class="fa-solid fa-arrow-right card-arrow"></i>
                    </button>


                    <button
                        type="button"
                        class="pl-community-card"
                        data-community="Viswakarma"
                    >
                        <span class="community-card-icon blue">
                            <?= pl_comm_icon(['slug' => 'viswakarma', 'name' => 'Viswakarma'], 'inline') ?>
                        </span>

                        <span class="community-card-content">
                            <strong>Viswakarma</strong>
                            <small>Community</small>
                        </span>

                        <i class="fa-solid fa-arrow-right card-arrow"></i>
                    </button>


                    <button
                        type="button"
                        class="pl-community-card"
                        data-community="Other Communities"
                    >
                        <span class="community-card-icon green">
                            <i class="fa-solid fa-earth-asia"></i>
                        </span>

                        <span class="community-card-content">
                            <strong>Other Communities</strong>
                            <small>Explore more</small>
                        </span>

                        <i class="fa-solid fa-arrow-right card-arrow"></i>
                    </button>

                </div>


                <!-- View All -->

                <div class="pl-community-action">

                    <a href="communities.php" class="pl-view-all">
                        <span>
                            View All Communities
                        </span>

                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                </div>

            </div>

        </div>


        <!-- =================================================
             BOTTOM NOTICE
        ================================================== -->

        <div class="pl-community-notice">

            <div class="notice-icon">
                <i class="fa-solid fa-circle-info"></i>
            </div>

            <div class="notice-content">

                <strong>
                    Your Community, Your Connections
                </strong>

                <p>
                    Once a community is selected, members can access
                    services, profiles, opportunities, businesses,
                    events and information relevant to that community.
                </p>

            </div>

            <a href="#platformServices" class="notice-button">
                Explore Services
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </div>

    </div>

</section>






<section class="pl-service-explorer" id="platformServices">

    <div class="pl-se-container">

        <!-- HEADER -->
        <div class="pl-se-header">

            <span class="pl-se-eyebrow">
                <i class="fa-solid fa-people-group"></i>
                ONE CONNECTED PLATFORM
            </span>

            <h2>
                Everything Your Community
                <span>Needs, in One Place</span>
            </h2>

            <p>
                PeopleLink brings relationships, families, careers,
                businesses, events and everyday services together
                in one connected community platform.
            </p>

        </div>


        <!-- MAIN EXPLORER -->

        <div class="pl-se-box">

            <!-- LEFT OPTIONS -->

            <div class="pl-se-menu">

                <div class="pl-se-menu-title">
                    <span>EXPLORE</span>
                    <strong>Community Services</strong>
                </div>


                <button
                    type="button"
                    class="pl-se-tab active"
                    data-service="matrimony"
                >
                    <span class="pl-se-tab-icon blue">
                        <i class="fa-solid fa-heart"></i>
                    </span>

                    <span class="pl-se-tab-text">
                        <strong>Matrimony</strong>
                        <small>Relationships &amp; connections</small>
                    </span>

                    <i class="fa-solid fa-chevron-right"></i>
                </button>


                <button
                    type="button"
                    class="pl-se-tab"
                    data-service="family"
                >
                    <span class="pl-se-tab-icon green">
                        <i class="fa-solid fa-people-roof"></i>
                    </span>

                    <span class="pl-se-tab-text">
                        <strong>Family &amp; Community</strong>
                        <small>Connect your family</small>
                    </span>

                    <i class="fa-solid fa-chevron-right"></i>
                </button>


                <button
                    type="button"
                    class="pl-se-tab"
                    data-service="jobs"
                >
                    <span class="pl-se-tab-icon orange">
                        <i class="fa-solid fa-briefcase"></i>
                    </span>

                    <span class="pl-se-tab-text">
                        <strong>Jobs &amp; Career</strong>
                        <small>Find new opportunities</small>
                    </span>

                    <i class="fa-solid fa-chevron-right"></i>
                </button>


                <button
                    type="button"
                    class="pl-se-tab"
                    data-service="business"
                >
                    <span class="pl-se-tab-icon purple">
                        <i class="fa-solid fa-building"></i>
                    </span>

                    <span class="pl-se-tab-text">
                        <strong>Professionals &amp; Businesses</strong>
                        <small>Discover trusted services</small>
                    </span>

                    <i class="fa-solid fa-chevron-right"></i>
                </button>


                <button
                    type="button"
                    class="pl-se-tab"
                    data-service="marketplace"
                >
                    <span class="pl-se-tab-icon red">
                        <i class="fa-solid fa-store"></i>
                    </span>

                    <span class="pl-se-tab-text">
                        <strong>Property &amp; Marketplace</strong>
                        <small>Buy, sell &amp; discover</small>
                    </span>

                    <i class="fa-solid fa-chevron-right"></i>
                </button>


                <button
                    type="button"
                    class="pl-se-tab"
                    data-service="events"
                >
                    <span class="pl-se-tab-icon blue">
                        <i class="fa-solid fa-calendar-days"></i>
                    </span>

                    <span class="pl-se-tab-text">
                        <strong>Events</strong>
                        <small>Celebrate together</small>
                    </span>

                    <i class="fa-solid fa-chevron-right"></i>
                </button>


                <button
                    type="button"
                    class="pl-se-tab"
                    data-service="advertisements"
                >
                    <span class="pl-se-tab-icon orange">
                        <i class="fa-solid fa-bullhorn"></i>
                    </span>

                    <span class="pl-se-tab-text">
                        <strong>Advertisements</strong>
                        <small>Grow your community reach</small>
                    </span>

                    <i class="fa-solid fa-chevron-right"></i>
                </button>


                <button
                    type="button"
                    class="pl-se-tab"
                    data-service="near"
                >
                    <span class="pl-se-tab-icon green">
                        <i class="fa-solid fa-location-dot"></i>
                    </span>

                    <span class="pl-se-tab-text">
                        <strong>Near Me</strong>
                        <small>Shops and services around you</small>
                    </span>

                    <i class="fa-solid fa-chevron-right"></i>
                </button>

            </div>


            <!-- RIGHT CONTENT -->

            <div class="pl-se-content">

                <!-- IMAGE -->

                <div class="pl-se-image">

                    <img
                        id="serviceImage"
                        src="https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=1200&q=85"
                        alt="Matrimony and relationships"
                    >

                    <div class="pl-se-image-overlay"></div>

                    <div class="pl-se-image-label">
                        <span id="serviceNumber">01</span>
                        <span id="serviceCategory">
                            RELATIONSHIPS
                        </span>
                    </div>

                </div>


                <!-- DETAILS -->

                <div class="pl-se-details">

                    <span
                        class="pl-se-detail-label"
                        id="serviceSmallTitle"
                    >
                        RELATIONSHIPS &amp; MATRIMONY
                    </span>

                    <h3 id="serviceTitle">
                        Find Meaningful Relationships
                        Within Your Community
                    </h3>

                    <p id="serviceDescription">
                        PeopleLink provides a dedicated space for
                        members looking for meaningful relationships
                        and matrimonial connections within their
                        community. Discover profiles, understand
                        family backgrounds and connect with people
                        who share your community values and interests.
                    </p>


                    <!-- FEATURES -->

                    <div
                        class="pl-se-features"
                        id="serviceFeatures"
                    >

                        <div>
                            <i class="fa-solid fa-circle-check"></i>
                            Community-focused profiles
                        </div>

                        <div>
                            <i class="fa-solid fa-circle-check"></i>
                            Search suitable matches
                        </div>

                        <div>
                            <i class="fa-solid fa-circle-check"></i>
                            Family-oriented connections
                        </div>

                        <div>
                            <i class="fa-solid fa-circle-check"></i>
                            Meaningful introductions
                        </div>

                    </div>


                    <!-- BUTTON -->

                    <a
                        href="/peoplelink/module-4/Frontend/pages/index.php"
                        class="pl-se-button"
                        id="serviceButton"
                    >
                        Explore Matrimony
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                </div>

            </div>

        </div>


        <!-- BOTTOM MESSAGE -->

        <div class="pl-se-bottom">

            <div class="pl-se-bottom-icon">
                <i class="fa-solid fa-users"></i>
            </div>

            <div>
                <span>
                    YOUR COMMUNITY • YOUR CONNECTIONS
                </span>

                <strong>
                    One platform. Many ways to stay connected.
                </strong>
            </div>

            <a href="/peoplelink/first/community-page.php?join=1">
                Join the Community
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </div>

    </div>

</section>




<script>
/* Community cards: open the chosen community (Other Communities = full list) */
document.querySelectorAll('.pl-community-card[data-community]').forEach(function (card) {
    card.addEventListener('click', function () {
        var name = card.getAttribute('data-community');
        setTimeout(function () { location.href = name === 'Other Communities' ? 'communities.php' : 'community-page.php?c=' + encodeURIComponent(name); }, 150);
    });
});
</script>
<?php include('footer.php'); ?>
<script>/* plSelIcon: the selected-community box shows the icon of the community the visitor picks */
document.addEventListener('click', function (e) { var c = e.target.closest('[data-community]'); if (!c) return; var i = c.querySelector('i'), box = document.querySelector('.selected-icon'); if (i && box) box.innerHTML = i.outerHTML; });
</script>
