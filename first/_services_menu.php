<?php
// "Services" dropdown in every site header: every PeopleLink service with a working link and one line saying what it is for.
// The same list is the "All services" page (service.php).
// Services included free with the one-time registration fee carry a FREE tag.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
$plSvc = [
    ['Matrimony', 'fa-heart', '/peoplelink/module-4/Frontend/pages/index.php', false, 'Find a match within your community'],
    ['Member & Family Registration', 'fa-people-roof', '/peoplelink/first/m-f-registration/member-family-registration.php', true, 'Add yourself and your family members'],
    ['Community Members', 'fa-users', '/peoplelink/first/m-f-registration/community-members.php', true, 'See the members of your community'],
    ['Family Tree', 'fa-sitemap', '/peoplelink/first/family-tree/family-tree.php', false, 'Build and view your family tree'],
    ['Community Jobs', 'fa-briefcase', '/peoplelink/first/job/job-search-results.php?scope=community', true, 'Jobs posted by your community'],
    ['Global Jobs', 'fa-globe', '/peoplelink/first/job/job-search-results.php?scope=global', true, 'Jobs open to every community'],
    ['Career Opportunities', 'fa-chart-line', '/peoplelink/first/job/jobs-home.php', true, 'Search, apply or post a job'],
    ['Near Me: Shops & Services', 'fa-location-dot', '/peoplelink/first/near-me/near-me.php', true, 'Shops, hospitals and restaurants around you now'],
    ['Directory: Professionals & Businesses', 'fa-address-book', '/peoplelink/first/professional-and-business-directory.php', false, 'Find a doctor, lawyer or company in any city'],
    ['Marketplace', 'fa-store', '/peoplelink/first/marketplace/marketplace-home.php', false, 'Buy and sell property, vehicles and more'],
    ['Events & Advertisements', 'fa-calendar-days', '/peoplelink/first/events-ads/events-ads-home.php', false, 'Community events and offers'],
    ['Emergency & Education Help', 'fa-hand-holding-heart', '/peoplelink/first/community/community-support.php', true, 'Ask for help or offer it'],
    ['Community Leadership', 'fa-user-tie', '/peoplelink/first/community-leadership.php', false, 'Leaders serving your community'],
    ['Global Leadership', 'fa-earth-asia', '/peoplelink/first/global-leadership.php', false, 'Leaders across all communities'],
];
$plSvcHere = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
?>
<div class="pl-nav-dropdown pl-services-dd">
    <button type="button" class="pl-nav-dropdown-btn<?= str_contains((string)$plSvcHere, '/service.php') ? ' active' : '' ?>">
        Services <i class="fa-solid fa-chevron-down"></i>
    </button>
    <div class="pl-dropdown-menu pl-services-menu">
        <div class="pl-dropdown-title">
            <strong>OUR SERVICES</strong>
            <span>Everything for your community in one place</span>
        </div>
        <div class="pl-svc-grid">
            <?php foreach ($plSvc as [$plSvcName, $plSvcIcon, $plSvcUrl, $plSvcFree, $plSvcText]): ?>
            <a href="<?= htmlspecialchars($plSvcUrl, ENT_QUOTES, 'UTF-8') ?>"<?= $plSvcHere && str_starts_with($plSvcUrl, (string)$plSvcHere) ? ' aria-current="page"' : '' ?>><i class="fa-solid <?= $plSvcIcon ?>"></i> <span><?= htmlspecialchars($plSvcName, ENT_QUOTES, 'UTF-8') ?><small><?= htmlspecialchars($plSvcText, ENT_QUOTES, 'UTF-8') ?></small></span><?php if ($plSvcFree): ?><b class="pl-svc-free">FREE</b><?php endif; ?></a>
            <?php endforeach; ?>
        </div>
        <a href="/peoplelink/first/service.php" class="pl-dropdown-all">View all services <i class="fa-solid fa-arrow-right"></i></a>
    </div>
</div>
<?php if (empty($GLOBALS['plSvcAssets'])): $GLOBALS['plSvcAssets'] = true; ?>
<style>
/* Services menu: two columns on large screens, one column inside the mobile menu */
@media (min-width: 951px) {
    .pl-services-dd .pl-services-menu { width: 680px !important; }
    .pl-services-dd .pl-svc-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 2px 8px; }
}
.pl-services-dd .pl-svc-grid > a { display: flex; align-items: center; gap: 10px; padding: 8px 9px; border-radius: 11px; color: #092B4C; font: 700 13px/1.3 Inter, system-ui, sans-serif; text-decoration: none; transition: background .2s, color .2s; }
.pl-services-dd .pl-svc-grid > a i { width: 32px; height: 32px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border-radius: 10px; color: #1261a8; background: #edf7fc; font-size: 13px; font-family: "Font Awesome 6 Free" !important; font-weight: 900 !important; }
.pl-services-dd .pl-svc-grid > a:hover { color: #1261a8; background: #f5fafd; }
.pl-services-dd .pl-svc-grid > a span { flex: 1; min-width: 0; }
.pl-services-dd .pl-svc-grid > a small { display: block; margin-top: 1px; color: #5c7183; font-size: 12px; font-weight: 500; line-height: 1.35; }
.pl-svc-free { font-size: 10px; font-weight: 800; letter-spacing: .04em; color: #1a8a67; background: #eaf8f2; border-radius: 20px; padding: 2px 7px; flex: none; }
.pl-services-dd .pl-svc-grid > a[aria-current="page"] { background: #eef5fc; }
</style>
<script>
/* phones: the header script opens only the first dropdown, so the Services menu toggles itself */
document.addEventListener('click', function (e) {
    var b = e.target.closest('.pl-services-dd > .pl-nav-dropdown-btn');
    if (!b || window.innerWidth > 950) return;
    e.preventDefault(); e.stopPropagation();
    b.parentNode.classList.toggle('mobile-open');
}, true);
</script>
<?php include __DIR__ . '/_bell_panel.php'; endif;
