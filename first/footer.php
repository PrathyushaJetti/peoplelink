<!-- =========================================================
     PEOPLELINK FOOTER
========================================================= -->

<footer class="pl-footer" id="contact">


    <!-- =====================================================
         FOOTER TOP CTA
    ====================================================== -->

    <div class="pl-footer-cta">

        <div class="pl-footer-container">

            <div class="pl-footer-cta-content">

                <span class="pl-footer-eyebrow">
                    CONNECT • DISCOVER • BELONG
                </span>

                <h2>
                    Your Community.
                    <span>Your Connections.</span>
                </h2>

                <p>
                    Join your community on PeopleLink and discover
                    meaningful relationships, opportunities, trusted
                    services, businesses and events — all in one place.
                </p>

            </div>


            <div class="pl-footer-cta-actions">

                <a href="<?= !empty($_SESSION['uid']) ? '/peoplelink/first/community-home.php' : '/peoplelink/first/community-page.php?join=1' ?>" class="pl-footer-primary-btn">

                    <i class="fa-solid fa-users"></i>

                    <?= !empty($_SESSION['uid']) ? 'Go to My Community' : 'Join the Community' ?>

                    <i class="fa-solid fa-arrow-right"></i>

                </a>


                <a
                    href="/peoplelink/first/coming-soon.php"
                    class="pl-footer-secondary-btn"
                >

                    <i class="fa-solid fa-mobile-screen-button"></i>

                    Download App

                </a>

            </div>

        </div>

    </div>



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
                        href="/peoplelink/first/index.php"
                        class="pl-footer-logo"
                    >

                        <img
                            src="images/logo.jpeg?v=plc1"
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
                            <a href="/peoplelink/first/index.php">
                                Home
                            </a>
                        </li>

                        <li>
                            <a href="/peoplelink/first/about-us.php">
                                About Us
                            </a>
                        </li>

                        <li>
                            <a href="/peoplelink/first/community-page.php">
                                Our Communities
                            </a>
                        </li>

                        <li>
                            <a href="/peoplelink/first/service.php">
                                Our Services
                            </a>
                        </li>

                        <li>
                            <a href="/peoplelink/first/events-ads.php">
                                Events
                            </a>
                        </li>

                        <li>
                            <a href="/peoplelink/module-4/Frontend/pages/support.php">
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
                            <a href="/peoplelink/module-4/Frontend/pages/index.php">
                                Matrimony & Relationships
                            </a>
                        </li>

                        <li>
                            <a href="/peoplelink/first/m-f-registration/member-family-registration.php">
                                Family & Community
                            </a>
                        </li>

                        <li>
                            <a href="/peoplelink/first/job/jobs-home.php">
                                Jobs & Career
                            </a>
                        </li>

                        <li>
                            <a href="/peoplelink/first/professional-and-business-directory.php">
                                Professionals & Businesses
                            </a>
                        </li>

                        <li>
                            <a href="/peoplelink/first/marketplace/marketplace-home.php">
                                Marketplace
                            </a>
                        </li>

                        <li>
                            <a href="/peoplelink/first/events-ads.php">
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
                            <a href="/peoplelink/module-4/Frontend/pages/support.php">
                                Help Center
                            </a>
                        </li>

                        <li>
                            <a href="/peoplelink/module-4/Frontend/pages/support.php">
                                Contact Support
                            </a>
                        </li>

                        <li>
                            <a href="/peoplelink/module-4/Frontend/pages/support.php">
                                FAQs
                            </a>
                        </li>

                        <li>
                            <a href="/peoplelink/new/privacy-policy.php">
                                Privacy Policy
                            </a>
                        </li>

                        <li>
                            <a href="/peoplelink/new/terms-conditions.php">
                                Terms & Conditions
                            </a>
                        </li>

                        <li>
                            <a href="/peoplelink/new/community-guidelines.php">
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

    <?php include (is_file(__DIR__ . '/_parent_company.php') ? __DIR__ : (is_file(dirname(__DIR__) . '/_parent_company.php') ? dirname(__DIR__) : dirname(__DIR__, 3) . '/first')) . '/_parent_company.php'; /* Issue 14: parent company */ ?>
    <div class="pl-footer-bottom">

        <div class="pl-footer-container">

            <div class="pl-copyright">

                ©
                <span id="plCopyrightYear"></span>
                PeopleLink Technologies Private Limited · <span class="pl-copy-domain">www.peoplelinkcommunities.com</span>.
                All Rights Reserved.

            </div>


            <div class="pl-footer-bottom-links">

                <a href="/peoplelink/new/privacy-policy.php">
                    Privacy
                </a>

                <a href="/peoplelink/new/terms-conditions.php">
                    Terms
                </a>

                <a href="/peoplelink/new/cookie-policy.php">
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

<script src="main.js"></script>

<script src="js/matrimony-global.js"></script>
</body>
</html><style>/* footer "Get In Touch": icon + text left-aligned on every page (other page styles share these class names) */.pl-footer .pl-contact-item{display:flex!important;align-items:center!important;justify-content:flex-start!important;text-align:left!important;gap:12px!important;width:100%;margin-left:0!important}.pl-footer .pl-contact-item>div:last-child{text-align:left!important;margin:0!important;flex:1 1 auto}.pl-footer .pl-contact-icon{margin:0!important;flex:0 0 42px}.pl-footer .pl-contact-item span,.pl-footer .pl-contact-item strong{text-align:left!important}</style>
