<?php
require_once __DIR__ . '/../../matrimoney/config.php';
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
$plLoggedIn = !empty($_SESSION['uid']);
$plUserName = 'My Account';
if ($plLoggedIn) {
    try { $plN = db()->prepare('SELECT name FROM users WHERE id = ?'); $plN->execute([(int)$_SESSION['uid']]); $plUserName = $plN->fetchColumn() ?: 'My Account'; } catch (Throwable $e) {}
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

<?php if (!empty($plMeta)): // title, text, url and image of one post, used when its link is shared
        $plM = array_map(fn($v) => htmlspecialchars(trim(preg_replace('/\s+/', ' ', (string)$v)), ENT_QUOTES, 'UTF-8'), ['text' => mb_strimwidth((string)$plMeta['text'], 0, 200, '…'),
            'image' => preg_match('#^https?://#', (string)$plMeta['image']) ? $plMeta['image'] : preg_replace('#^(https?://.+?)/peoplelink/.*#', '', FRONTEND_URL) . $plMeta['image']] + $plMeta); ?>
    <meta name="description" content="<?= $plM['text'] ?>">
    <link rel="canonical" href="<?= $plM['url'] ?>">
    <meta property="og:type" content="article">
    <meta property="og:site_name" content="PeopleLink Communities">
    <meta property="og:title" content="<?= $plM['title'] ?>">
    <meta property="og:description" content="<?= $plM['text'] ?>">
    <meta property="og:url" content="<?= $plM['url'] ?>">
    <meta property="og:image" content="<?= $plM['image'] ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= $plM['title'] ?>">
    <meta name="twitter:description" content="<?= $plM['text'] ?>">
    <meta name="twitter:image" content="<?= $plM['image'] ?>">
    <?php else: ?>
    <meta name="description" content="PeopleLink — Connect, discover and belong to your community.">
    <?php endif; ?>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

 
    <title><?= !empty($plMeta) ? $plM['title'] . ' | PeopleLink' : 'PeopleLink | Connect • Discover • Belong' ?></title>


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
    <!-- =====================================================
         HEADER CSS
    ====================================================== -->

    <link
        rel="stylesheet"
        href="style.css"
    >

</head>


<body>


<!-- =========================================================
     PEOPLELINK HEADER
========================================================= -->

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


            <?php include dirname(__DIR__) . '/_app_top.php'; ?>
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
<?php include dirname(__DIR__) . '/_community_menu.php'; /* members see only their own community */ ?>

                    </div>

                </div>


                <!-- =============================================
                     SERVICES
                ============================================== -->

                <?php include dirname(__DIR__) . '/_services_menu.php'; /* Services dropdown with every service */ ?>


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


                <!-- Login -->
                <?php if ($plLoggedIn): ?>
                <?php $plBellN = 0; if (!empty($_SESSION['uid'])) { try { require_once __DIR__ . '/../../matrimoney/includes/notifications.php'; $plBellN = pl_notif_unread((int)$_SESSION['uid']); } catch (Throwable $plBe) {} } ?>
                <a href="/peoplelink/first/profile/notifications.php" class="pl-login pl-bell" title="Notifications" aria-label="Notifications<?= $plBellN ? ' (' . (int)$plBellN . ' unread)' : '' ?>"><i class="fa-regular fa-bell"></i><?php if ($plBellN): ?><span class="pl-bell-count"><?= $plBellN > 99 ? '99+' : (int)$plBellN ?></span><?php endif; ?></a>
                <style>.pl-bell{position:relative;display:inline-flex;align-items:center;justify-content:center;min-width:38px}.pl-bell i{font-size:19px}.pl-bell-count{position:absolute;top:-4px;right:-2px;min-width:18px;height:18px;padding:0 5px;border-radius:9px;background:#e0245e;color:#fff;font:700 11px/18px Inter,Arial,sans-serif;text-align:center;box-shadow:0 0 0 2px #fff}/* pl-compact-actions: logged-in header fits narrower desktops */@media (max-width:1500px){.pl-header-actions{gap:8px}.pl-header-actions .pl-login-text{display:none}.pl-header-actions .pl-login{padding-left:10px;padding-right:10px}}</style>
                <a href="/peoplelink/first/profile/my-profile.php" class="pl-login pl-login-user" title="My account">
                    <i class="fa-regular fa-user"></i> <span class="pl-login-text"><?= htmlspecialchars($plUserName) ?></span>
                </a>
                <a href="/peoplelink/first/logout.php" class="pl-login pl-login-out" title="Logout" aria-label="Logout">
                    <i class="fa-solid fa-right-from-bracket"></i> <span class="pl-login-text">Logout</span>
                </a>
                <?php else: ?>
                <a href="/peoplelink/matrimoney/login.php" class="pl-login">
                    <i class="fa-regular fa-user"></i> Login
                </a>
                <?php endif; ?>


                <!-- Select Community -->

                <?php $plMyComm = null; if (!empty($_SESSION['uid'])) { try { $plq = db()->prepare('SELECT c.id, c.name, c.slug, c.icon, c.icon_image FROM users u JOIN communities c ON c.id=u.community_id WHERE u.id=?'); $plq->execute([(int)$_SESSION['uid']]); $plMyComm = $plq->fetch(PDO::FETCH_ASSOC) ?: null; } catch (Throwable $plE) {} } ?>
                <?php if ($plMyComm): ?>
                <a href="/peoplelink/first/community-home.php?c=<?= urlencode($plMyComm['slug']) ?>" class="pl-community-button" title="My community">
                    <?= function_exists('pl_comm_icon') ? pl_comm_icon($plMyComm, 'inline') : '<i class="fa-solid fa-users"></i>' ?> <?= htmlspecialchars($plMyComm['name'], ENT_QUOTES, 'UTF-8') ?>
                </a>
                <?php else: ?>
                <a href="/peoplelink/first/community-page.php?join=1" class="pl-community-button">
                    <i class="fa-solid fa-users"></i> Join the Community
                </a>
                <?php endif; ?>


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


 