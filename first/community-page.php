<?php
require_once dirname(__DIR__, 1) . '/matrimoney/includes/bridge.php';
pl_ensure_schema();
$slug = pl_slug_from_request();
$plNext = safe_next($_GET['next'] ?? null); // page to return to after choosing a community
$plNextLabel = $plNext && str_contains($plNext, 'm-f-registration') ? 'Member & Family Registration' : ($plNext && str_contains($plNext, 'community-home') ? 'Community Home' : ($plNext && str_contains($plNext, 'module-4') ? 'Matrimony' : 'where you were'));
$plLoggedUser = current_user();
$cm = $slug !== '' ? pl_community_page($slug) : null;
// the member's own community (members are locked to one; admins and visitors are not)
$plOwnComm = ($plLoggedUser && ($plLoggedUser['role'] ?? '') !== 'admin' && !empty($plLoggedUser['community_id'])) ? (rows('SELECT * FROM communities WHERE id=?', [(int)$plLoggedUser['community_id']])[0] ?? null) : null;
// members are locked to their community: the list of all communities and other communities' pages open their own instead
if ($plOwnComm && (!$cm || (int)$cm['id'] !== (int)$plOwnComm['id'])) { header('Location: community-page.php?c=' . urlencode($plOwnComm['slug'])); exit; }
// without a community, a page to return to or "Join", this address is the plain list
if ($slug === '' && !$plNext && !isset($_GET['join']) && (!$plLoggedUser || ($plLoggedUser['role'] ?? '') === 'admin')) { header('Location: communities.php'); exit; }
if ($cm && $plLoggedUser && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['choose'] ?? '') === '1') {
    if (hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? '')) && !$plOwnComm && ($plLoggedUser['role'] ?? '') !== 'admin') {
        db()->prepare('UPDATE users SET community_id=? WHERE id=? AND community_id IS NULL')->execute([(int)$cm['id'], (int)$plLoggedUser['id']]);
        $_SESSION['community_slug'] = $cm['slug'];
        pl_audit('user:community_chosen', null, (int)$plLoggedUser['id'], $cm['name'], (int)$cm['id']);
    }
    header('Location: ' . ($plNext ?: 'community-home.php?c=' . urlencode($cm['slug']))); exit;
}
$pageTitle = $cm ? $cm['name'] . ' Community | PeopleLink' : 'Communities | PeopleLink';
if (!$cm && $slug !== '') http_response_code(404);
include('header.php');
if (!$cm):
    $all = rows('SELECT id, name, slug, about, icon, icon_image FROM communities WHERE is_active=1 ORDER BY sort_order, name');
    $accents = ['#1261a8', '#42b72a', '#f7941d', '#e72d55', '#7434c4', '#10a8a1'];
    $plJoinMode = !$plLoggedUser; // Visitors join a community from here
    ?>
<style>
.plc-hero { background: linear-gradient(135deg, #0b3d73 0%, #1261a8 55%, #1685c8 100%); color: #fff; padding: 72px 20px 96px; text-align: center; position: relative; overflow: hidden; }
.plc-hero::before, .plc-hero::after { content: ""; position: absolute; border-radius: 50%; background: rgba(255,255,255,.07); }
.plc-hero::before { width: 380px; height: 380px; top: -160px; left: -120px; }
.plc-hero::after { width: 300px; height: 300px; bottom: -150px; right: -80px; }
.plc-hero, .plc-body, .plc-hero *, .plc-body * { font-family: "Inter", "Segoe UI", Arial, sans-serif; }
.plc-hero h1, .plc-card h3, .plc-avatar { font-family: "Manrope", "Inter", "Segoe UI", Arial, sans-serif; }
.plc-hero i, .plc-body i { font-family: "bootstrap-icons" !important; }
.plc-wrap { max-width: 1240px; margin: 0 auto; padding: 0 20px; position: relative; z-index: 1; }
.plc-eyebrow { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 700; letter-spacing: .14em; color: #bfe3ff; margin-bottom: 14px; }
.plc-hero h1 { font-family: "Manrope", "Inter", sans-serif; font-size: clamp(32px, 5vw, 54px); font-weight: 800; line-height: 1.1; margin: 0 0 14px; }
.plc-hero h1 span { color: #8be36f; }
.plc-hero p { max-width: 640px; margin: 0 auto 30px; font-size: 17px; line-height: 1.6; color: #d6e8f8; }
.plc-search { max-width: 560px; margin: 0 auto; position: relative; }
.plc-search i { position: absolute; left: 20px; top: 50%; transform: translateY(-50%); color: #1261a8; font-size: 18px; }
.plc-search input { width: 100%; height: 58px; border: 0; border-radius: 40px; padding: 0 24px 0 52px; font-size: 16px; font-family: inherit; color: #10233f; box-shadow: 0 14px 40px rgba(6,30,60,.28); outline: none; }
.plc-search input:focus { box-shadow: 0 14px 40px rgba(6,30,60,.28), 0 0 0 4px rgba(139,227,111,.55); }
.plc-notice { max-width: 560px; margin: 0 auto 18px; background: rgba(247,148,29,.18); border: 1px solid rgba(247,148,29,.6); color: #fff; padding: 12px 18px; border-radius: 12px; font-size: 15px; }
.plc-body { background: #f5f8fc; padding: 0 0 80px; }
.plc-bar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; padding: 28px 0 22px; margin-top: -34px; }
.plc-count { background: #fff; border: 1px solid #e5ebf2; border-radius: 40px; padding: 10px 20px; font-weight: 700; color: #10233f; box-shadow: 0 8px 24px rgba(16,35,63,.08); }
.plc-count b { color: #1261a8; }
.plc-hint { color: #64748b; font-size: 14px; }
.plc-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 22px; }
a.plc-card, a.plc-card:hover, a.plc-card:visited { text-decoration: none; color: inherit; }
.plc-card { --ac: #1261a8; background: #fff; border: 1px solid #e5ebf2; border-radius: 20px; padding: 26px 24px 22px; display: flex; flex-direction: column; position: relative; overflow: hidden; transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease; }
.plc-card::before { content: ""; position: absolute; left: 0; top: 0; right: 0; height: 5px; background: var(--ac); }
.plc-card:hover { transform: translateY(-6px); box-shadow: 0 22px 44px rgba(16,35,63,.14); border-color: var(--ac); }
.plc-avatar { width: 56px; height: 56px; border-radius: 16px; background: var(--ac); color: #fff; display: flex; align-items: center; justify-content: center; font-family: "Manrope", "Inter", sans-serif; font-size: 24px; font-weight: 800; margin-bottom: 16px; box-shadow: 0 10px 22px rgba(16,35,63,.18); }
.plc-card h3 { font-family: "Manrope", "Inter", sans-serif; font-size: 19px; font-weight: 800; color: #10233f; margin: 0 0 8px; line-height: 1.25; }
.plc-card p { font-size: 14px; line-height: 1.6; color: #64748b; margin: 0 0 18px; flex: 1; }
.plc-go { display: inline-flex; align-items: center; gap: 8px; font-weight: 700; font-size: 14px; color: var(--ac); }
.plc-go i { transition: transform .25s ease; }
.plc-card:hover .plc-go i { transform: translateX(5px); }
.plc-empty { display: none; text-align: center; padding: 60px 20px; color: #64748b; }
.plc-empty i { font-size: 40px; color: #1261a8; display: block; margin-bottom: 12px; }
/* Join Now cards */
.plc-joincard:hover { transform: translateY(-4px); }
.plc-actions { display: flex; gap: 8px; margin-top: auto; }
.plc-join, .plc-about { display: inline-flex; align-items: center; justify-content: center; gap: 7px; border-radius: 12px; padding: 10px 14px; font-weight: 700; font-size: 14px; text-decoration: none !important; transition: background .2s, color .2s; }
.plc-join { flex: 1; background: var(--ac); color: #fff !important; }
.plc-join:hover { filter: brightness(.92); }
.plc-about { border: 1px solid #dbe5ef; color: #10233f !important; background: #fff; }
.plc-about:hover { border-color: var(--ac); color: var(--ac) !important; }
@media (max-width: 640px) { .plc-actions { flex-direction: column; } .plc-join, .plc-about { width: 100%; } }
@media (max-width: 640px) { .plc-hero { padding: 52px 16px 84px; } .plc-grid { grid-template-columns: 1fr 1fr; gap: 14px; } .plc-card { padding: 20px 16px 18px; } .plc-card h3 { font-size: 16px; } .plc-card p { display: none; } }
@media (max-width: 400px) { .plc-grid { grid-template-columns: 1fr; } }
</style>

<section class="plc-hero">
    <div class="plc-wrap">
        <span class="plc-eyebrow"><i class="bi bi-people-fill"></i> OUR COMMUNITIES</span>
        <?php if ($plJoinMode): ?>
        <h1>Join <span>Your Community</span></h1>
        <p>Choose your community and tap <b>Join Now</b> to become part of the family — matrimony, jobs, business directory and more, all within your own community.</p>
        <?php else: ?>
        <h1>Find <span>Your Community</span></h1>
        <p>Choose your community to read its introduction and history, and explore matrimony, jobs, business directory and more.</p>
        <?php endif; ?>
        <?php if ($plNext && $slug === ''): ?>
        <div class="plc-notice"><i class="bi bi-info-circle-fill"></i> Please choose your community first to continue to <?= e($plNextLabel) ?>.<?php if ($plLoggedUser && ($plLoggedUser['role'] ?? '') !== 'admin'): ?> Your account will be linked to the community you choose.<?php endif; ?></div>
        <?php elseif ($slug === '' && $plLoggedUser && !$plOwnComm && ($plLoggedUser['role'] ?? '') !== 'admin'): ?>
        <div class="plc-notice"><i class="bi bi-info-circle-fill"></i> Welcome<?= !empty($plLoggedUser['name']) ? ', ' . e($plLoggedUser['name']) : '' ?>! Please choose your community below. Your account will be linked to the community you choose.</div>
        <?php endif; ?>
        <?php if ($slug !== ''): ?>
        <div class="plc-notice"><i class="bi bi-info-circle-fill"></i> We could not find that community. Please pick one from the list below.</div>
        <?php endif; ?>
        <div class="plc-search">
            <i class="bi bi-search"></i>
            <input type="search" id="plcSearch" placeholder="Search your community..." autocomplete="off" aria-label="Search communities">
        </div>
    </div>
</section>

<section class="plc-body">
    <div class="plc-wrap">

        <div class="plc-bar">
            <div class="plc-count"><b id="plcCount"><?= count($all) ?></b> communities</div>
            <div class="plc-hint"><?= $plJoinMode ? 'Tap <b>Join Now</b> on your community to register' : 'Tap a community to open its page' ?></div>
        </div>

        <div class="plc-grid" id="plcGrid">
            <?php foreach ($all as $i => $c):
                $name = trim((string)$c['name']);
                $initial = mb_strtoupper(mb_substr($name, 0, 1));
                $snippet = trim(preg_replace('/\s+/', ' ', (string)($c['about'] ?? '')));
                if ($snippet !== '' && mb_strlen($snippet) > 105) $snippet = rtrim(mb_substr($snippet, 0, 105)) . '...';
                if ($snippet === '') $snippet = 'Read the introduction and history of the ' . $name . ' community.';
                ?>
            <?php if ($plJoinMode): ?>
            <div class="plc-card plc-joincard" data-name="<?= e(mb_strtolower($name)) ?>" style="--ac: <?= pl_comm_icon_data($c)[1] ?>">
                <?= pl_comm_icon_css() ?><?= pl_comm_icon($c) ?>
                <h3><?= e($name) ?></h3>
                <p><?= e($snippet) ?></p>
                <div class="plc-actions">
                    <a class="plc-join" href="/peoplelink/matrimoney/signup.php?c=<?= urlencode($c['slug']) ?>"><i class="bi bi-person-plus-fill"></i> Join Now</a>
                    <a class="plc-about" href="community-page.php?c=<?= urlencode($c['slug']) ?>" aria-label="About the <?= e($name) ?> community">About</a>
                </div>
            </div>
            <?php continue; endif; ?>
            <a class="plc-card" href="community-page.php?c=<?= urlencode($c['slug']) ?><?= $plNext ? '&amp;next=' . urlencode($plNext) : '' ?>"
               data-name="<?= e(mb_strtolower($name)) ?>" style="--ac: <?= pl_comm_icon_data($c)[1] ?>">
                <?= pl_comm_icon_css() ?><?= pl_comm_icon($c) /* the community's own icon (Admin -> Communities) */ ?>
                <h3><?= e($name) ?></h3>
                <p><?= e($snippet) ?></p>
                <span class="plc-go">Explore community <i class="bi bi-arrow-right"></i></span>
            </a>
            <?php endforeach; ?>
        </div>

        <div class="plc-empty" id="plcEmpty">
            <i class="bi bi-search"></i>
            No community matches your search.
        </div>

    </div>
</section>

<script>
(function () {
    var input = document.getElementById('plcSearch');
    var cards = document.querySelectorAll('#plcGrid .plc-card');
    var count = document.getElementById('plcCount');
    var empty = document.getElementById('plcEmpty');
    if (!input) return;
    input.addEventListener('input', function () {
        var q = input.value.trim().toLowerCase(), shown = 0;
        cards.forEach(function (c) {
            var ok = q === '' || c.getAttribute('data-name').indexOf(q) !== -1;
            c.style.display = ok ? '' : 'none';
            if (ok) shown++;
        });
        count.textContent = shown;
        empty.style.display = shown === 0 ? 'block' : 'none';
    });
})();
</script>
<?php include('footer.php'); return; endif; ?>
<?php
/* Everything below belongs to this community only - its own images (Admin -> Communities), leaders, events and numbers */
$cmColor = pl_comm_icon_data($cm)[1];
$cmGal = pl_comm_gallery($cm);
$cmLines = fn($t) => array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string)$t))));
$cmFest = $cmLines($cm['festivals'] ?? ''); $cmActs = $cmLines($cm['activities'] ?? '');
$cmCulture = pl_paras($cm['culture'] ?? '');
$cmQ = function (string $sql, array $a = []) { try { return rows($sql, $a); } catch (Throwable $e) { return []; } };
$cmN = function (string $sql) use ($cm) { try { return (int)scalar($sql, [(int)$cm['id']]); } catch (Throwable $e) { return 0; } };
$cmLeaders = $cmQ("SELECT * FROM leaders WHERE leader_scope='community' AND community_id=? AND is_active=1 ORDER BY sort_order, id LIMIT 8", [(int)$cm['id']]);
$cmEvents = $cmQ("SELECT id, title, description, event_date, city, venue, image FROM events WHERE community_id=? AND status='approved' AND is_active=1 AND COALESCE(end_date, event_date) >= CURDATE() ORDER BY event_date LIMIT 3", [(int)$cm['id']]);
$cmStats = [
    ['bi-people-fill', $cmN("SELECT COUNT(*) FROM users WHERE community_id=? AND role='member'"), 'Members on PeopleLink'],
    ['bi-house-heart-fill', $cmN('SELECT COUNT(*) FROM families WHERE community_id=?'), 'Families registered'],
    ['bi-heart-fill', $cmN("SELECT COUNT(*) FROM matrimony_profiles WHERE community_id=? AND status='approved'"), 'Matrimony profiles'],
    ['bi-person-badge-fill', count($cmLeaders), 'Community leaders'],
];
?>
<style>
/* this community's own colour on its page */
.pl-about-page { --cc: <?= e($cmColor) ?>; }
/* the community's own colour for its highlights */
.pl-about-page .pl-eyebrow, .pl-about-page .pl-eyebrow i { color: var(--cc) !important; }
.pl-about-page h2 span, .pl-about-page .pl-section-title h2 span { color: var(--cc) !important; background: none !important; -webkit-text-fill-color: currentColor; }
.pl-about-page .pl-about-hero h1 span { background: linear-gradient(90deg, var(--cc), color-mix(in srgb, var(--cc) 65%, #42b72a)) !important; -webkit-background-clip: text !important; background-clip: text !important; -webkit-text-fill-color: transparent !important; }
.pl-about-page .pl-image-main .pl-cv, .pl-about-page .pl-image-small .pl-cv { height: 100%; min-height: 0; border-radius: 0; }
.pl-about-page .pl-intro-visual .pl-cv { height: 350px; border-radius: 24px; }
.pl-about-page .pl-history-image .pl-cv { min-height: 380px; border-radius: 26px; }
.plx-sec { padding: 80px 0; font-family: Inter, sans-serif; }
.plx-sec.tint { background: linear-gradient(180deg, color-mix(in srgb, var(--cc) 6%, #fff), #fff); }
.plx-head { text-align: center; max-width: 760px; margin: 0 auto 36px; }
.plx-kick { display: inline-flex; align-items: center; gap: 8px; font: 800 12px Inter, sans-serif; letter-spacing: .14em; text-transform: uppercase; color: var(--cc); margin-bottom: 12px; }
.plx-head h2 { font: 800 clamp(28px, 3.2vw, 40px)/1.15 Manrope, Inter, sans-serif; color: #10233f; margin: 0 0 10px; }
.plx-head h2 span { color: var(--cc); }
.plx-head p { color: #64748b; font-size: 15.5px; line-height: 1.7; margin: 0; }
.plx-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; margin-top: 26px; }
.plx-stat { background: #fff; border: 1px solid #e5ebf2; border-top: 4px solid var(--cc); border-radius: 18px; padding: 22px; box-shadow: 0 10px 26px rgba(16,35,63,.06); }
.plx-stat i { width: 46px; height: 46px; border-radius: 14px; display: grid; place-items: center; font-size: 20px; color: var(--cc); background: color-mix(in srgb, var(--cc) 12%, #fff); margin-bottom: 14px; font-family: bootstrap-icons !important; }
.plx-stat b { display: block; font: 800 30px Manrope, Inter, sans-serif; color: #10233f; }
.plx-stat small { color: #64748b; font-size: 13.5px; }
.plx-culture { display: grid; grid-template-columns: 1fr 1fr; gap: 44px; align-items: center; }
.plx-culture-media { border-radius: 26px; overflow: hidden; min-height: 360px; box-shadow: 0 24px 50px rgba(16,35,63,.14); }
.plx-culture-media img { width: 100%; height: 100%; min-height: 360px; object-fit: cover; display: block; }
.plx-culture-media .pl-cv { min-height: 360px; }
.plx-text p { color: #475569; font-size: 15.5px; line-height: 1.8; margin: 0 0 14px; }
.plx-fest { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; margin-top: 18px; }
.plx-fest div { display: flex; gap: 10px; align-items: flex-start; background: #fff; border: 1px solid #e5ebf2; border-radius: 14px; padding: 12px 14px; }
.plx-fest i { color: var(--cc); font-size: 18px; margin-top: 1px; font-family: bootstrap-icons !important; }
.plx-fest b { display: block; font-size: 14.5px; color: #10233f; } .plx-fest small { color: #64748b; font-size: 13px; }
.plx-leaders { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 18px; }
.plx-leader { background: #fff; border: 1px solid #e5ebf2; border-radius: 20px; padding: 24px 20px; text-align: center; box-shadow: 0 10px 26px rgba(16,35,63,.06); }
.plx-leader .ph { width: 92px; height: 92px; border-radius: 50%; margin: 0 auto 14px; overflow: hidden; border: 4px solid color-mix(in srgb, var(--cc) 30%, #fff); background: color-mix(in srgb, var(--cc) 12%, #fff); display: grid; place-items: center; font: 800 32px Manrope, sans-serif; color: var(--cc); }
.plx-leader .ph img { width: 100%; height: 100%; object-fit: cover; }
.plx-leader b { display: block; font: 800 17px Manrope, Inter, sans-serif; color: #10233f; }
.plx-leader span { display: inline-block; margin: 6px 0 4px; font-size: 12.5px; font-weight: 700; color: var(--cc); background: color-mix(in srgb, var(--cc) 10%, #fff); border-radius: 20px; padding: 3px 10px; }
.plx-leader small { display: block; color: #64748b; font-size: 13px; }
.plx-acts { display: grid; grid-template-columns: 1fr 1.2fr; gap: 30px; align-items: start; }
.plx-list { display: grid; gap: 10px; }
.plx-list div { display: flex; gap: 12px; align-items: flex-start; background: #fff; border: 1px solid #e5ebf2; border-left: 4px solid var(--cc); border-radius: 12px; padding: 12px 14px; color: #334155; font-size: 14.5px; line-height: 1.55; }
.plx-list i { color: var(--cc); font-family: bootstrap-icons !important; }
.plx-events { display: grid; gap: 14px; }
.plx-event { display: grid; grid-template-columns: 74px 1fr; gap: 14px; background: #fff; border: 1px solid #e5ebf2; border-radius: 16px; padding: 14px; text-decoration: none !important; color: inherit; transition: box-shadow .2s, transform .2s; }
.plx-event:hover { box-shadow: 0 14px 30px rgba(16,35,63,.1); transform: translateY(-2px); }
.plx-date { border-radius: 14px; background: var(--cc); color: #fff; display: grid; place-items: center; text-align: center; padding: 8px 4px; font: 800 24px/1 Manrope, sans-serif; }
.plx-date small { display: block; font: 700 11px Inter, sans-serif; letter-spacing: .08em; margin-top: 4px; }
.plx-event b { display: block; color: #10233f; font-size: 15.5px; margin-bottom: 4px; }
.plx-event p { margin: 0; color: #64748b; font-size: 13.5px; line-height: 1.5; }
.plx-gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; }
.plx-gallery a { display: block; border-radius: 16px; overflow: hidden; aspect-ratio: 4/3; }
.plx-gallery img { width: 100%; height: 100%; object-fit: cover; transition: transform .3s; }
.plx-gallery a:hover img { transform: scale(1.05); }
.plx-more { text-align: center; margin-top: 24px; }
.plx-more a { display: inline-flex; align-items: center; gap: 8px; border: 1px solid color-mix(in srgb, var(--cc) 40%, #fff); color: var(--cc); border-radius: 12px; padding: 10px 18px; font-weight: 700; text-decoration: none; }
@media (max-width: 900px) { .plx-stats { grid-template-columns: 1fr 1fr; } .plx-culture, .plx-acts { grid-template-columns: 1fr; } .plx-sec { padding: 56px 0; } }
@media (max-width: 480px) { .plx-stats { gap: 10px; } .plx-stat { padding: 16px; } .plx-stat b { font-size: 24px; } }
</style>

<style>
/* Responsive tuning for a single community page (all devices) */
.pl-about-page { overflow-x: hidden; }
.pl-about-page .pl-hero-buttons { display: flex; flex-wrap: wrap; gap: 12px; }
.pl-about-page .pl-join-btn { background: linear-gradient(120deg, #2e9a1f, #42b72a) !important; border-color: #42b72a !important; color: #fff !important; box-shadow: 0 10px 22px rgba(66,183,42,.28); }
.pl-about-page .pl-intro-grid { align-items: center; }
.pl-about-page .pl-intro-text { align-self: start; }
/* hero: one clean left-aligned block (older centred rules from style.css also match these classes) */
.pl-about-page .pl-about-hero-content { text-align: left; margin: 0; padding: 40px 0; max-width: none; }
.pl-about-page .pl-about-hero-content > p { margin: 0 0 22px; max-width: 590px; }
.pl-about-page .pl-about-hero-content .pl-eyebrow { justify-content: flex-start; }
.pl-about-page .pl-about-hero h1 { margin: 18px 0 18px; }
.pl-about-page .pl-history-image img { object-fit: cover; object-position: center; }
#values .pl-values-grid { grid-template-columns: repeat(4, 1fr); }
#values .pl-intro-text { max-width: 860px; }
@media (max-width: 1024px) {
    #values .pl-values-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 768px) {
    .pl-about-page .pl-about-hero-content h1 { font-size: clamp(32px, 9vw, 46px); line-height: 1.12; }
    .pl-about-page .pl-hero-buttons { justify-content: flex-start; }
    .pl-about-page .pl-hero-buttons .pl-about-btn { flex: 1 1 auto; justify-content: center; text-align: center; }
    .pl-about-page .pl-section-title h2, .pl-about-page .pl-history-content h2 { font-size: clamp(26px, 7vw, 34px); }
}
@media (max-width: 560px) {
    #values .pl-values-grid { grid-template-columns: 1fr; }
    .pl-about-page .pl-hero-buttons .pl-about-btn { width: 100%; }
}
</style>

<?php if ($plNext || ($plLoggedUser && !$plOwnComm && ($plLoggedUser['role'] ?? '') !== 'admin')): /* members without a community can always choose this one */ ?>
<div style="background:#e9f8ee;border-bottom:1px solid #b9e6c8">
  <div style="max-width:1240px;margin:0 auto;padding:14px 20px;display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;font-family:Inter,Arial,sans-serif;color:#17663a">
    <?php if ($plOwnComm && (int)$plOwnComm['id'] !== (int)$cm['id']): ?>
    <span><i class="bi bi-info-circle-fill"></i> Your account belongs to <strong><?= e($plOwnComm['name']) ?></strong>. To change it, please contact support.</span>
    <a href="community-page.php?c=<?= urlencode($plOwnComm['slug']) ?>&amp;next=<?= urlencode($plNext) ?>" style="background:#17663a;color:#fff;border-radius:10px;padding:10px 18px;font-weight:700;text-decoration:none">Go to <?= e($plOwnComm['name']) ?></a>
    <?php elseif ($plOwnComm || !$plLoggedUser || ($plLoggedUser['role'] ?? '') === 'admin'): ?>
    <span><i class="bi bi-check-circle-fill"></i> Your community is <strong><?= e($cm['name']) ?></strong>.</span>
    <a href="<?= e($plNext) ?>" style="background:#17663a;color:#fff;border-radius:10px;padding:10px 18px;font-weight:700;text-decoration:none">Continue to <?= e($plNextLabel) ?> <i class="bi bi-arrow-right"></i></a>
    <?php else: ?>
    <span><i class="bi bi-people-fill"></i> Is <strong><?= e($cm['name']) ?></strong> your community? Your account will be linked to it.</span>
    <form method="post" action="community-page.php?c=<?= urlencode($cm['slug']) ?>&amp;next=<?= urlencode($plNext) ?>" style="margin:0">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="choose" value="1">
      <button type="submit" style="background:#17663a;color:#fff;border:0;border-radius:10px;padding:10px 18px;font-weight:700;cursor:pointer;font-size:15px">Yes, choose <?= e($cm['name']) ?> and continue <i class="bi bi-arrow-right"></i></button>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
<div class="pl-about-page">

    <section class="pl-about-hero">

        <div class="pl-about-container">

            <div class="pl-about-hero-grid">

                <div class="pl-about-hero-content">

                    <span class="pl-eyebrow">
                        <?= pl_comm_icon($cm, 'inline') ?>
                        <?= e(strtoupper($cm['name'])) ?>
                    </span>

                    <h1>
                        Our Community.<br>
                        <span>Our Identity.</span>
                        Our Legacy.
                    </h1>

                    <?php foreach ($cm['about_paras'] ?: ['Discover the introduction and history of the ' . $cm['name'] . ' community.'] as $para): ?>
                    <p><?= nl2br(e($para)) ?></p>
                    <?php endforeach; ?>

                    <div class="pl-hero-buttons">

                        <?php if (!$plLoggedUser): /* Join straight from the community page */ ?>
                        <a href="/peoplelink/matrimoney/signup.php?c=<?= urlencode($cm['slug']) ?>" class="pl-about-btn pl-primary-btn pl-join-btn">
                            <i class="bi bi-person-plus-fill"></i> Join the <?= e($cm['name']) ?> Family
                        </a>
                        <?php endif; ?>

                        <a href="#introduction"
                           class="pl-about-btn pl-primary-btn">
                            Community Introduction
                            <i class="bi bi-arrow-down"></i>
                        </a>

                        <a href="#history"
                           class="pl-about-btn pl-light-btn">
                            Community History
                        </a>

                        <a href="community-home.php?c=<?= urlencode($cm['slug']) ?>"
                           class="pl-about-btn pl-primary-btn">
                            <i class="bi bi-house-door-fill"></i> Community Home
                        </a>
                        <a href="#values"
                           class="pl-about-btn pl-light-btn">
                            Community Values
                        </a>

                    </div>

                </div>


                <div class="pl-about-hero-image">

                    <div class="pl-image-main">

                        <?= pl_comm_visual($cm, $cm['banner'] ?: null, 'Community') ?>

                    </div>


                    <?php if (isset($cmGal[0])): /* small photos only when the community has gallery photos */ ?><div class="pl-image-small pl-image-one">

                        <?= pl_comm_visual($cm, $cmGal[0] ?? null, '', 'sm') ?>

                    </div><?php endif; ?>


                    <?php if (isset($cmGal[1])): ?><div class="pl-image-small pl-image-two">

                        <?= pl_comm_visual($cm, $cmGal[1] ?? null, '', 'sm') ?>

                    </div><?php endif; ?>


                    <div class="pl-hero-badge">

                        <i class="bi bi-heart-fill"></i>

                        <div>
                            <strong><?= e($cm['name']) ?></strong>
                            <span>Our community</span>
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>

    <section class="pl-about-intro" id="introduction">

        <div class="pl-about-container">

            <div class="pl-section-title center">

                <span class="pl-eyebrow">
                    <i class="bi bi-people-fill"></i>
                    COMMUNITY INTRODUCTION
                </span>

                <h2>
                    About
                    <span><?= e($cm['name']) ?></span>
                </h2>

            </div>


            <div class="pl-intro-grid">

                <div class="pl-intro-text">

                    <?php foreach ($cm['intro_paras'] ?: ['Introduction for the ' . $cm['name'] . ' community will be added soon.'] as $para): ?>
                    <p><?= nl2br(e($para)) ?></p>
                    <?php endforeach; ?>

                </div>


                <div class="pl-intro-visual">

                    <?= pl_comm_visual($cm, $cm['about_banner'] ?: ($cmGal[2] ?? null), 'About') ?>

                    <div class="pl-visual-caption">

                        <i class="bi bi-camera-fill"></i>

                        <span>
                            Preserving memories for generations
                        </span>

                    </div>

                </div>

            </div>

        </div>

    </section>

    <section class="pl-history-section" id="history">

        <div class="pl-about-container">

            <div class="pl-history-grid">

                <div class="pl-history-image">

                    <?= pl_comm_visual($cm, $cm['history_image'] ?: ($cmGal[3] ?? null), 'Our History') ?>

                    <div class="pl-year-card">

                        <span>OUR</span>

                        <strong>LEGACY</strong>

                        <i class="bi bi-clock-history"></i>

                    </div>

                </div>


                <div class="pl-history-content">

                    <span class="pl-eyebrow">
                        <i class="bi bi-clock-history"></i>
                        COMMUNITY HISTORY
                    </span>

                    <h2>
                        A Journey Built
                        <span>Across Generations</span>
                    </h2>

                    <?php foreach ($cm['history_paras'] ?: ['History of the ' . $cm['name'] . ' community will be added soon.'] as $para): ?>
                    <p><?= nl2br(e($para)) ?></p>
                    <?php endforeach; ?>

                </div>

            </div>

        </div>

    </section>

    <section class="pl-values-section" id="values">

        <div class="pl-about-container">

            <div class="pl-section-title">

                <span class="pl-eyebrow">
                    <i class="bi bi-gem"></i>
                    <?= e(mb_strtoupper($cm['name'])) ?> AT A GLANCE
                </span>

                <h2>
                    What Keeps
                    <span><?= e($cm['name']) ?> Strong</span>
                </h2>

            </div>

            <?php if (!empty($cm['values_paras'])): ?>

            <div class="pl-intro-text">
                <?php foreach ($cm['values_paras'] as $para): ?>
                <p><?= nl2br(e($para)) ?></p>
                <?php endforeach; ?>
            </div>

            <?php endif; ?>

            <div class="plx-stats" aria-label="<?= e($cm['name']) ?> at a glance">
                <?php foreach ($cmStats as [$si, $sn, $sl]): ?><div class="plx-stat"><i class="bi <?= $si ?>"></i><b><?= number_format($sn) ?></b><small><?= e($sl) ?></small></div><?php endforeach; ?>
            </div>

        </div>

    </section>

    <?php if ($cmCulture || $cmFest || !empty($cm['culture_image'])): ?>
    <section class="plx-sec tint" id="culture">
        <div class="pl-about-container">
            <div class="plx-head"><span class="plx-kick"><i class="bi bi-flower1"></i> Culture &amp; Traditions</span><h2>The Culture of <span><?= e($cm['name']) ?></span></h2></div>
            <div class="plx-culture">
                <div class="plx-culture-media"><?= pl_comm_visual($cm, $cm['culture_image'] ?: ($cmGal[4] ?? null), 'Culture & Traditions') ?></div>
                <div class="plx-text">
                    <?php foreach ($cmCulture as $para): ?><p><?= nl2br(e($para)) ?></p><?php endforeach; ?>
                    <?php if ($cmFest): ?>
                    <h3 style="font:800 19px Manrope,Inter,sans-serif;color:#10233f;margin:22px 0 4px">Festivals &amp; celebrations</h3>
                    <div class="plx-fest"><?php foreach ($cmFest as $fe): [$fn, $fd] = array_map('trim', preg_split('/\s+[–-]\s+/u', $fe, 2) + [1 => '']); ?><div><i class="bi bi-stars"></i><span><b><?= e($fn) ?></b><?php if ($fd !== ''): ?><small><?= e($fd) ?></small><?php endif; ?></span></div><?php endforeach; ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($cmLeaders): ?>
    <section class="plx-sec" id="leaders">
        <div class="pl-about-container">
            <div class="plx-head"><span class="plx-kick"><i class="bi bi-person-badge-fill"></i> Community Leaders</span><h2>Leaders of <span><?= e($cm['name']) ?></span></h2><p>The people who guide and serve the <?= e($cm['name']) ?> community.</p></div>
            <div class="plx-leaders">
                <?php foreach ($cmLeaders as $ld): ?>
                <div class="plx-leader">
                    <div class="ph"><?php if (!empty($ld['photo'])): ?><img src="<?= e($ld['photo']) ?>" alt="<?= e($ld['name']) ?>" loading="lazy"><?php else: ?><?= e(mb_strtoupper(mb_substr((string)$ld['name'], 0, 1))) ?><?php endif; ?></div>
                    <b><?= e($ld['name']) ?></b>
                    <?php if (!empty($ld['leadership_role'])): ?><span><?= e($ld['leadership_role']) ?></span><?php endif; ?>
                    <small><?= e(trim(implode(' · ', array_filter([$ld['designation'] ?? '', $ld['city'] ?: ($ld['region'] ?? '')])))) ?></small>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="plx-more"><a href="community-leadership.php">All community leaders <i class="bi bi-arrow-right"></i></a></div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($cmActs || $cmEvents): ?>
    <section class="plx-sec tint" id="activities">
        <div class="pl-about-container">
            <div class="plx-head"><span class="plx-kick"><i class="bi bi-calendar-heart"></i> Social Activities &amp; Events</span><h2>What <span><?= e($cm['name']) ?></span> Is Doing</h2></div>
            <div class="plx-acts"<?= !$cmActs || !$cmEvents ? ' style="grid-template-columns:1fr"' : '' ?>>
                <?php if ($cmActs): ?><div class="plx-list"><?php foreach ($cmActs as $ac): ?><div><i class="bi bi-check-circle-fill"></i><span><?= e($ac) ?></span></div><?php endforeach; ?></div><?php endif; ?>
                <?php if ($cmEvents): ?><div class="plx-events"><?php foreach ($cmEvents as $ev): $et = strtotime((string)$ev['event_date']) ?: time(); ?>
                    <a class="plx-event" href="event-details.php?id=<?= (int)$ev['id'] ?>"><span class="plx-date"><?= date('d', $et) ?><small><?= strtoupper(date('M Y', $et)) ?></small></span><span><b><?= e($ev['title']) ?></b><p><?= e(mb_strimwidth(trim((string)$ev['description']), 0, 120, '…')) ?></p></span></a>
                <?php endforeach; ?></div><?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($cmGal): ?>
    <section class="plx-sec" id="gallery">
        <div class="pl-about-container">
            <div class="plx-head"><span class="plx-kick"><i class="bi bi-images"></i> Gallery</span><h2>Moments from <span><?= e($cm['name']) ?></span></h2></div>
            <div class="plx-gallery"><?php foreach ($cmGal as $gu): ?><a href="<?= e($gu) ?>" target="_blank" rel="noopener"><img src="<?= e($gu) ?>" alt="<?= e($cm['name']) ?> community photo" loading="lazy"></a><?php endforeach; ?></div>
        </div>
    </section>
    <?php endif; ?>

    <?= pl_comm_photo_credits_html($cm) ?>
    <?php include('community-services.php'); ?>

</div>

<?php include('footer.php'); ?>