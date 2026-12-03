<?php
// "Services" dropdown in every site header: every PeopleLink service with a working link.
// Services included free with the one-time registration fee carry a FREE tag.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
$plSvc = [
    ['Matrimony', 'fa-heart', '/peoplelink/module-4/Frontend/pages/index.php', false],
    ['Member & Family Registration', 'fa-people-roof', '/peoplelink/first/m-f-registration/member-family-registration.php', true],
    ['Community Members', 'fa-users', '/peoplelink/first/m-f-registration/community-members.php', true],
    ['Family Tree', 'fa-sitemap', '/peoplelink/first/family-tree/family-tree.php', false],
    ['Community Jobs', 'fa-briefcase', '/peoplelink/first/job/job-search-results.php?scope=community', true],
    ['Global Jobs', 'fa-globe', '/peoplelink/first/job/job-search-results.php?scope=global', true],
    ['Career Opportunities', 'fa-chart-line', '/peoplelink/first/job/jobs-home.php', true],
    ['Professional & Business Directory', 'fa-address-book', '/peoplelink/first/professional-and-business-directory.php', false],
    ['Marketplace', 'fa-store', '/peoplelink/first/marketplace/marketplace-home.php', false],
    ['Events & Advertisements', 'fa-calendar-days', '/peoplelink/first/events-ads/events-ads-home.php', false],
    ['Emergency & Education Help', 'fa-hand-holding-heart', '/peoplelink/first/community/community-support.php', true],
    ['Near Me', 'fa-location-dot', '/peoplelink/first/near-me/near-me.php', true],
    ['Community Leadership', 'fa-user-tie', '/peoplelink/first/community-leadership.php', false],
    ['Global Leadership', 'fa-earth-asia', '/peoplelink/first/global-leadership.php', false],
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
            <?php foreach ($plSvc as [$plSvcName, $plSvcIcon, $plSvcUrl, $plSvcFree]): ?>
            <a href="<?= htmlspecialchars($plSvcUrl, ENT_QUOTES, 'UTF-8') ?>"<?= $plSvcHere && str_starts_with($plSvcUrl, (string)$plSvcHere) ? ' aria-current="page"' : '' ?>><i class="fa-solid <?= $plSvcIcon ?>"></i> <span><?= htmlspecialchars($plSvcName, ENT_QUOTES, 'UTF-8') ?></span><?php if ($plSvcFree): ?><b class="pl-svc-free">FREE</b><?php endif; ?></a>
            <?php endforeach; ?>
        </div>
        <a href="/peoplelink/first/service.php" class="pl-dropdown-all">View all services <i class="fa-solid fa-arrow-right"></i></a>
    </div>
</div>
<?php if (empty($GLOBALS['plSvcAssets'])): $GLOBALS['plSvcAssets'] = true; ?>
<style>
/* Services menu: two columns on large screens, one column inside the mobile menu */
@media (min-width: 951px) {
    .pl-services-dd .pl-services-menu { width: 560px !important; }
    .pl-services-dd .pl-svc-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 2px 8px; }
}
.pl-services-dd .pl-svc-grid > a { display: flex; align-items: center; gap: 10px; padding: 8px 9px; border-radius: 11px; color: #092B4C; font: 700 13px/1.3 Inter, system-ui, sans-serif; text-decoration: none; transition: background .2s, color .2s; }
.pl-services-dd .pl-svc-grid > a i { width: 32px; height: 32px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border-radius: 10px; color: #1261a8; background: #edf7fc; font-size: 13px; font-family: "Font Awesome 6 Free" !important; font-weight: 900 !important; }
.pl-services-dd .pl-svc-grid > a:hover { color: #1261a8; background: #f5fafd; }
.pl-services-dd .pl-svc-grid > a span { flex: 1; min-width: 0; }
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
<?php endif;
