<?php if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; } // include only /* Shared site header (same as Member & Family / Profile pages). Included by the Jobs, Directory and old Matrimony pages. */ ?>
<header
    class="pl-header"
    id="peoplelinkHeader"
>


    <!-- =====================================================
         TOP BAR
    ====================================================== -->

    <div class="pl-topbar">

        <div class="pl-container">

            <div class="pl-top-left">

                <span>
                    <i class="fa-solid fa-heart"></i>
                    Connecting Communities
                </span>

                <span>
                    <i class="fa-solid fa-location-dot"></i>
                    Communities Across India
                </span>

            </div>


            <?php include __DIR__ . '/_app_top.php'; ?>
            <div class="pl-top-right">

                <a href="/peoplelink/module-4/Frontend/pages/support.php">
                    Help & Support
                </a>

                <a href="/peoplelink/first/contact.php">
                    Contact Us
                </a>

            </div>

        </div>

    </div>


    <!-- =====================================================
         MAIN NAVIGATION
    ====================================================== -->

    <div class="pl-navbar">

        <div class="pl-container">


            <!-- =================================================
                 ACTUAL PEOPLELINK LOGO
            ================================================== -->

            <a
                href="/peoplelink/first/index.php"
                class="pl-logo"
                aria-label="PeopleLink Home"
            >

                <?php include (is_file(__DIR__ . '/_brand.php') ? __DIR__ : (is_file(dirname(__DIR__) . '/_brand.php') ? dirname(__DIR__) : dirname(__DIR__, 3) . '/first')) . '/_brand.php'; ?>

            </a>


            <!-- =================================================
                 MOBILE MENU BUTTON
            ================================================== -->

            <button
                type="button"
                class="pl-mobile-toggle"
                id="plMobileToggle"
                aria-label="Open navigation"
                aria-expanded="false"
            >

                <span></span>
                <span></span>
                <span></span>

            </button>


            <!-- =================================================
                 MAIN NAVIGATION
            ================================================== -->

            <nav
                class="pl-main-nav"
                id="plMainNav"
                aria-label="Main Navigation"
            >


                <a
                    href="/peoplelink/first/index.php"
                    class="pl-nav-link active"
                >
                    Home
                </a>


                <!-- =============================================
                     COMMUNITIES
                ============================================== -->

                <div class="pl-nav-dropdown">

                    <button
                        type="button"
                        class="pl-nav-dropdown-btn"
                    >

                        Communities

                        <i class="fa-solid fa-chevron-down"></i>

                    </button>


                    <div class="pl-dropdown-menu">
<?php include __DIR__ . '/_community_menu.php'; /* members see only their own community */ ?>

                    </div>

                </div>


                <!-- =============================================
                     SERVICES
                ============================================== -->

                <?php include __DIR__ . '/_services_menu.php'; /* Services dropdown with every service */ ?>


                <!-- =============================================
                     ABOUT
                ============================================== -->

                <a
                    href="/peoplelink/first/about.php"
                    class="pl-nav-link"
                >
                    About Us
                </a>


                <!-- =============================================
                     EVENTS
                ============================================== -->

                <a
                    href="/peoplelink/first/events-ads.php"
                    class="pl-nav-link"
                >
                    Events
                </a>


                <!-- =============================================
                     CONTACT
                ============================================== -->

                <a
                    href="/peoplelink/first/contact.php"
                    class="pl-nav-link"
                >
                    Contact
                </a>


                <!-- =============================================
                     MOBILE ACTIONS
                ============================================== -->

                <div class="pl-mobile-actions">

                    <a
                        href="/peoplelink/first/community-page.php?join=1"
                        class="pl-mobile-community"
                    >

                        <i class="fa-solid fa-users"></i>

                        Join the Community

                    </a>


                    <a
                        href="#downloadApp"
                        class="pl-mobile-download"
                    >

                        <i class="fa-solid fa-mobile-screen-button"></i>

                        Download App

                    </a>

                </div>


            </nav>


            <!-- =================================================
                 DESKTOP ACTIONS
            ================================================== -->

            <div class="pl-header-actions">


                <?php include __DIR__ . '/_header_actions.php'; ?>
                <!-- Download App -->

                <a
                    href="#downloadApp"
                    class="pl-download-button"
                >

                    <i class="fa-solid fa-mobile-screen-button"></i>

                    Download App

                </a>


            </div>

        </div>

    </div>

</header>
