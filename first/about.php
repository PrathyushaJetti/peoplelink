<?php include('header.php'); ?>
<?php
/* =========================================================
   ABOUT PEOPLELINK TECHNOLOGIES
   1 About · 2 Vision & Mission · 3 Goals · 4 Services · 5 How communities connect
   6 Founder · 7 Journey & future goals.   (Previous page kept as about-previous.php)
========================================================= */
require_once __DIR__ . '/_member_comm.php';
$abOwn = pl_member_comm();               // members see only their own community
$abComms = []; $abCount = 0;
try {
    $abComms = db()->query("SELECT * FROM communities WHERE is_active=1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    $abCount = count($abComms);
} catch (Throwable $e) { $abComms = []; }
$abShow = $abOwn ? [$abOwn] : array_slice($abComms, 0, 12);
$abFounderImg = is_file(__DIR__ . '/images/Srinivas-fonder.jpeg') ? 'images/Srinivas-fonder.jpeg' : 'images/peoplelink-logo.png?v=plc1';
$abSignup = '/peoplelink/matrimoney/signup.php';
$abServices = [
    ['Matrimony', 'fa-heart', '#E51E4D', 'Verified profiles and trusted matches within your own community.', '/peoplelink/module-4/Frontend/pages/index.php'],
    ['Member & Family Registration', 'fa-people-roof', '#07579D', 'Register every member of the family in one structured record.', '/peoplelink/first/m-f-registration/member-family-registration.php'],
    ['Family Tree', 'fa-sitemap', '#2E9A5B', 'Build and preserve your family history across generations.', '/peoplelink/first/family-tree/family-tree.php'],
    ['Jobs & Careers', 'fa-briefcase', '#F58A16', 'Community jobs, global jobs and career guidance in one place.', '/peoplelink/first/job/jobs-home.php'],
    ['Professional & Business Directory', 'fa-address-book', '#1689CF', 'Find doctors, lawyers, engineers and businesses you can trust.', '/peoplelink/first/professional-and-business-directory.php'],
    ['Marketplace', 'fa-store', '#6333C5', 'Buy, sell and rent property, vehicles and more within the network.', '/peoplelink/first/marketplace/marketplace-home.php'],
    ['Events & Advertisements', 'fa-calendar-days', '#D9480F', 'Share festivals, meetings, celebrations and announcements.', '/peoplelink/first/events-ads/events-ads-home.php'],
    ['Emergency & Education Help', 'fa-hand-holding-heart', '#0F9D8A', 'Request and offer support for education, medical and emergency needs.', '/peoplelink/first/community/community-support.php'],
    ['Near Me', 'fa-location-dot', '#C2255C', 'Discover members, services and businesses close to you.', '/peoplelink/first/near-me/near-me.php'],
    ['Community & Global Leadership', 'fa-user-tie', '#092B4C', 'Meet the leaders and representatives who guide each community.', '/peoplelink/first/community-leadership.php'],
];
?>

<main class="ab">

<!-- ================= HERO ================= -->
<section class="ab-hero">
    <div class="ab-wrap ab-hero-grid">
        <div class="ab-hero-text">
            <nav class="ab-crumb" aria-label="Breadcrumb"><a href="index.php">Home</a> <i class="fa-solid fa-chevron-right"></i> <span>About Us</span></nav>
            <span class="ab-eyebrow light"><i class="fa-solid fa-circle-nodes"></i> About PeopleLink Communities</span>
            <h1>Connecting Communities Through <em>One Trusted Digital Platform</em></h1>
            <p>PeopleLink brings families, professionals, businesses and community organisations together, giving every community its own secure digital home while keeping everyone connected.</p>
            <div class="ab-hero-btns">
                <a href="#ab-founder" class="ab-btn"><i class="fa-solid fa-user-tie"></i> Meet Our Founder</a>
                <a href="#ab-services" class="ab-btn ghost"><i class="fa-solid fa-layer-group"></i> Explore Our Services</a>
            </div>
            <div class="ab-stats">
                <div><strong><?= $abCount ?: '40' ?>+</strong><span>Communities</span></div>
                <div><strong>13</strong><span>Services</span></div>
                <div><strong>1</strong><span>Platform</span></div>
            </div>
        </div>
        <div class="ab-hero-art">
            <img class="ab-hero-main" src="https://images.unsplash.com/photo-1511895426328-dc8714191300?auto=format&fit=crop&w=1000&q=80" alt="A family spending time together">
            <img class="ab-hero-small" src="images/in/family-2.jpg" alt="A wedding ceremony with family">
            <div class="ab-hero-badge"><i class="fa-solid fa-shield-halved"></i><div><strong>Secure &amp; private</strong><span>Every community, its own space</span></div></div>
        </div>
    </div>
</section>

<!-- ================= 1. ABOUT ================= -->
<section class="ab-sec">
    <div class="ab-wrap ab-split">
        <div class="ab-photo-stack">
            <img src="https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=900&q=80" alt="The PeopleLink Communities team at work" loading="lazy">
            <div class="ab-photo-tag"><img src="images/plc-mark.png" alt="PeopleLink Communities logo"><span>PeopleLink Communities</span></div>
        </div>
        <div>
            <span class="ab-eyebrow"><i class="fa-solid fa-layer-group"></i> Our Product</span>
            <h2>About <em>PeopleLink Communities</em></h2>
            <p class="ab-lead">PeopleLink Communities (PLC) is a multi-community digital platform that helps communities stay connected, organised and supportive of one another.</p>
            <p>Each community gets its own dedicated environment with its own members, families, leaders, services and announcements, all running on one shared, secure technology foundation.</p>
            <p>From finding a life partner and building a family tree to discovering jobs, trusted professionals, local businesses and emergency help, PeopleLink brings the everyday needs of a community into one simple place on the web and on mobile.</p>
            <ul class="ab-ticks">
                <li><i class="fa-solid fa-circle-check"></i> One account for every service</li>
                <li><i class="fa-solid fa-circle-check"></i> Community-wise data privacy</li>
                <li><i class="fa-solid fa-circle-check"></i> Verified members and families</li>
                <li><i class="fa-solid fa-circle-check"></i> Built for India, ready for the world</li>
            </ul>
            <!-- Issue 14: the parent company, shown separately from the product -->
            <div class="ab-company">
                <img src="images/plt-logo.jpeg" alt="PeopleLink Technologies Private Limited logo">
                <div><small>Developed &amp; owned by</small><b>PeopleLink Technologies Private Limited (PLT)</b><span>PeopleLink Communities is a product of PeopleLink Technologies Private Limited.</span></div>
            </div>
        </div>
    </div>
</section>

<!-- ================= 2. VISION & MISSION ================= -->
<section class="ab-sec ab-tint">
    <div class="ab-wrap">
        <div class="ab-head">
            <span class="ab-eyebrow"><i class="fa-solid fa-compass"></i> Our Purpose</span>
            <h2>Our <em>Vision</em> and <em>Mission</em></h2>
        </div>
        <div class="ab-vm">
            <article class="ab-vm-card">
                <span class="ab-vm-ic"><i class="fa-solid fa-eye"></i></span>
                <h3>Our Vision</h3>
                <p>To become the most trusted digital home for communities, where every member, family and organisation can preserve its identity, support one another and grow together, in India and across the world.</p>
            </article>
            <article class="ab-vm-card green">
                <span class="ab-vm-ic"><i class="fa-solid fa-bullseye"></i></span>
                <h3>Our Mission</h3>
                <p>To give every community a secure, easy-to-use platform that brings together relationships, families, careers, businesses and support services, so that people can connect, help each other and access opportunities with confidence.</p>
            </article>
        </div>
    </div>
</section>

<!-- ================= 3. GOALS & OBJECTIVES ================= -->
<section class="ab-sec">
    <div class="ab-wrap">
        <div class="ab-head">
            <span class="ab-eyebrow"><i class="fa-solid fa-flag-checkered"></i> What We Work Towards</span>
            <h2>Our Goals and <em>Objectives</em></h2>
            <p>Clear goals guide every feature we build and every community we welcome.</p>
        </div>
        <div class="ab-goals">
            <?php foreach ([
                ['fa-people-group', 'Unite communities', 'Bring members, families and leaders of each community onto one organised platform.'],
                ['fa-user-shield', 'Protect privacy and identity', 'Keep each community’s information within that community, with clear control over what is shared.'],
                ['fa-handshake-angle', 'Strengthen mutual support', 'Make it easy to ask for and offer help with education, medical and emergency needs.'],
                ['fa-briefcase', 'Create opportunities', 'Connect members to jobs, careers, trusted professionals and businesses.'],
                ['fa-mobile-screen-button', 'Make technology simple', 'Offer one easy app and website that works for every age group and device.'],
                ['fa-earth-asia', 'Grow globally', 'Link communities in India with their members living and working around the world.'],
            ] as $i => [$ic, $t, $d]): ?>
            <div class="ab-goal">
                <span class="ab-goal-no"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                <span class="ab-goal-ic"><i class="fa-solid <?= $ic ?>"></i></span>
                <h3><?= $t ?></h3>
                <p><?= $d ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ================= 4. SERVICES & PLATFORM ================= -->
<section class="ab-sec ab-tint" id="ab-services">
    <div class="ab-wrap">
        <div class="ab-head">
            <span class="ab-eyebrow"><i class="fa-solid fa-layer-group"></i> Platform Overview</span>
            <h2>Our Services and <em>Platform Overview</em></h2>
            <p>One registration opens a complete set of community services, available on the website and the PeopleLink mobile app.</p>
        </div>
        <div class="ab-svc">
            <?php foreach ($abServices as [$n, $ic, $col, $d, $url]): ?>
            <a class="ab-svc-card" href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>" style="--c:<?= $col ?>">
                <span class="ab-svc-ic"><i class="fa-solid <?= $ic ?>"></i></span>
                <h3><?= htmlspecialchars($n, ENT_QUOTES, 'UTF-8') ?></h3>
                <p><?= htmlspecialchars($d, ENT_QUOTES, 'UTF-8') ?></p>
                <span class="ab-svc-go">Open <i class="fa-solid fa-arrow-right"></i></span>
            </a>
            <?php endforeach; ?>
        </div>
        <div class="ab-platform">
            <div><i class="fa-solid fa-globe"></i><strong>Website</strong><span>Full access from any browser</span></div>
            <div><i class="fa-solid fa-mobile-screen"></i><strong>Mobile app</strong><span>Your community in your pocket</span></div>
            <div><i class="fa-solid fa-user-gear"></i><strong>Community admin</strong><span>Leaders manage members and content</span></div>
            <div><i class="fa-solid fa-lock"></i><strong>Secure cloud</strong><span>Protected, community-wise data</span></div>
        </div>
    </div>
</section>

<!-- ================= 5. HOW COMMUNITIES CONNECT ================= -->
<section class="ab-sec">
    <div class="ab-wrap">
        <div class="ab-head">
            <span class="ab-eyebrow"><i class="fa-solid fa-diagram-project"></i> One Platform, Many Communities</span>
            <h2>How PeopleLink Connects <em>Multiple Communities</em></h2>
            <p>Every community keeps its own identity and private space, while shared services like global jobs and events can reach across communities when it helps everyone.</p>
        </div>
        <div class="ab-steps">
            <div class="ab-step"><span>1</span><i class="fa-solid fa-user-plus"></i><h3>Join your community</h3><p>Sign up and choose your community and sub-community.</p></div>
            <div class="ab-step"><span>2</span><i class="fa-solid fa-house-user"></i><h3>Your own space</h3><p>See members, families, leaders and updates of your community only.</p></div>
            <div class="ab-step"><span>3</span><i class="fa-solid fa-layer-group"></i><h3>Use every service</h3><p>Matrimony, jobs, directory, marketplace and support in one account.</p></div>
            <div class="ab-step"><span>4</span><i class="fa-solid fa-earth-asia"></i><h3>Reach further</h3><p>Global jobs, events and opportunities connect communities together.</p></div>
        </div>
        <?php if ($abShow): ?>
        <div class="ab-comms">
            <p class="ab-comms-title"><?= $abOwn ? 'Your community on PeopleLink' : 'Some of the ' . $abCount . ' communities on PeopleLink' ?></p>
            <div class="ab-comms-list">
                <?php foreach ($abShow as $c): ?>
                <span class="ab-comm"><?= pl_comm_icon($c, 'inline') ?> <?= htmlspecialchars((string)$c['name'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endforeach; ?>
                <?php if (!$abOwn && $abCount > count($abShow)): ?><a class="ab-comm more" href="community-page.php">+<?= $abCount - count($abShow) ?> more <i class="fa-solid fa-arrow-right"></i></a><?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ================= 6. FOUNDER ================= -->
<section class="ab-sec ab-founder" id="ab-founder">
    <div class="ab-wrap ab-founder-grid">
        <div class="ab-founder-photo">
            <div class="ab-founder-frame"><img src="<?= $abFounderImg ?>" alt="Srinivas, Founder of PeopleLink Technologies" loading="lazy"></div>
            <div class="ab-founder-name"><strong>Srinivas</strong><span>Founder, PeopleLink Technologies</span></div>
        </div>
        <div class="ab-founder-text">
            <span class="ab-eyebrow light"><i class="fa-solid fa-user-tie"></i> Founder Profile</span>
            <h2>Meet Our <em>Founder</em></h2>
            <h3 class="ab-founder-sub">Professional Background</h3>
            <p>Srinivas is the founder of PeopleLink Technologies. He leads the company’s product vision, technology direction and community partnerships, bringing together a deep understanding of how communities work with a strong belief in the power of technology to make everyday life easier for families.</p>
            <p>Under his leadership, PeopleLink has grown from a single idea into a multi-community platform that brings matrimony, family records, jobs, business networking and community support onto one trusted system.</p>
            <blockquote class="ab-quote">
                <i class="fa-solid fa-quote-left"></i>
                <p>“Every community has its own culture, values and strength. I started PeopleLink so that no family feels alone and no opportunity is missed, with one platform where communities can preserve their identity, support their people and grow together with confidence.”</p>
                <cite>— Srinivas, Founder</cite>
            </blockquote>
        </div>
    </div>
</section>

<!-- ================= 7. JOURNEY & FUTURE ================= -->
<section class="ab-sec">
    <div class="ab-wrap">
        <div class="ab-head">
            <span class="ab-eyebrow"><i class="fa-solid fa-route"></i> Our Story So Far</span>
            <h2>Company Journey and <em>Future Goals</em></h2>
            <p>We are building PeopleLink step by step, together with the communities we serve.</p>
        </div>
        <div class="ab-journey">
            <?php foreach ([
                ['done', 'fa-lightbulb', 'The idea', 'PeopleLink began with a simple question: how can communities stay connected and support each other in a digital world?'],
                ['done', 'fa-code', 'Building the platform', 'We designed one secure platform where every community gets its own private space, members and services.'],
                ['done', 'fa-rocket', 'Communities on board', ($abCount ?: 'Many') . ' communities are now on PeopleLink, with matrimony, family registration, jobs, directory, marketplace, events and support services live.'],
                ['next', 'fa-mobile-screen-button', 'Mobile app & more services', 'A full PeopleLink mobile app, online payments and smarter matching to make every service faster and simpler.'],
                ['next', 'fa-earth-asia', 'Going global', 'Connecting communities in India with their members across the world through global jobs, events and leadership networks.'],
            ] as [$st, $ic, $t, $d]): ?>
            <div class="ab-jitem <?= $st ?>">
                <span class="ab-jdot"><i class="fa-solid <?= $ic ?>"></i></span>
                <div class="ab-jcard">
                    <span class="ab-jtag"><?= $st === 'done' ? 'Achieved' : 'Coming next' ?></span>
                    <h3><?= $t ?></h3>
                    <p><?= $d ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ================= CTA ================= -->
<section class="ab-cta">
    <div class="ab-wrap">
        <h2>Be Part of the PeopleLink Community</h2>
        <p>Join your community, connect with people you trust and discover opportunities, all in one place.</p>
        <div class="ab-hero-btns center">
            <?php if (empty($_SESSION['uid'])): ?>
            <a href="<?= $abSignup ?>" class="ab-btn white"><i class="fa-solid fa-user-plus"></i> Create Your Account</a>
            <?php else: ?>
            <a href="community-home.php" class="ab-btn white"><i class="fa-solid fa-house-user"></i> Go to My Community</a>
            <?php endif; ?>
            <a href="service.php" class="ab-btn ghost-white"><i class="fa-solid fa-layer-group"></i> View All Services</a>
        </div>
    </div>
</section>

</main>

<style>
.ab{--b:#07579D;--sky:#1689CF;--g:#42B82A;--dk:#092B4C;--tx:#536C80;--bd:#DFEAF1;font-family:Inter,system-ui,sans-serif;color:var(--dk);overflow-x:hidden}
.ab *{box-sizing:border-box}
.ab i.fa-solid{font-family:"Font Awesome 6 Free"!important;font-weight:900!important;font-style:normal}
.ab h1,.ab h2,.ab h3{font-family:Manrope,Inter,sans-serif;color:var(--dk);margin:0}
.ab h2 em,.ab h1 em{font-style:normal;color:var(--b)}
.ab p{color:var(--tx);line-height:1.75;margin:0 0 14px}
.ab-wrap{max-width:1200px;margin:0 auto;padding:0 20px}
.ab-sec{padding:88px 0}
.ab-tint{background:linear-gradient(180deg,#F5F9FC,#EEF6FB)}
.ab-head{text-align:center;max-width:720px;margin:0 auto 46px}
.ab-head h2{font-size:clamp(28px,3.4vw,40px);line-height:1.2;margin-bottom:12px}
.ab-eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--b);background:#E7F2FB;padding:7px 14px;border-radius:30px;margin-bottom:16px}
.ab-eyebrow.light{color:#fff;background:rgba(255,255,255,.14)}
.ab-btn{display:inline-flex;align-items:center;gap:9px;padding:13px 24px;border-radius:12px;background:var(--g);color:#fff;font-weight:700;font-size:15px;text-decoration:none;transition:transform .2s,box-shadow .2s}
.ab-btn:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(0,0,0,.15);color:#fff}
.ab-btn.ghost,.ab-btn.ghost-white{background:transparent;border:1.5px solid rgba(255,255,255,.6)}
.ab-btn.white{background:#fff;color:var(--b)}
.ab-btn.white:hover{color:var(--b)}
.ab-hero-btns{display:flex;flex-wrap:wrap;gap:12px}
.ab-hero-btns.center{justify-content:center}

/* hero */
.ab-hero{background:radial-gradient(circle at 85% 20%,rgba(66,184,42,.25),transparent 40%),linear-gradient(135deg,#062F57,#07579D 55%,#1689CF);padding:70px 0 90px;color:#fff}
.ab-hero-grid{display:grid;grid-template-columns:1.05fr .95fr;gap:50px;align-items:center}
.ab-crumb{font-size:13px;color:rgba(255,255,255,.75);margin-bottom:18px}
.ab-crumb a{color:#fff;text-decoration:none}
.ab-crumb i{font-size:10px;margin:0 6px}
.ab-hero h1{color:#fff;font-size:clamp(32px,4vw,48px);line-height:1.12;margin-bottom:18px}
.ab-hero h1 em{color:#9BE68A}
.ab-hero p{color:rgba(255,255,255,.85);font-size:17px;max-width:560px;margin-bottom:26px}
.ab-stats{display:flex;gap:14px;margin-top:34px;flex-wrap:wrap}
.ab-stats div{background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);border-radius:14px;padding:14px 20px;min-width:110px}
.ab-stats strong{display:block;font:800 26px Manrope,sans-serif}
.ab-stats span{font-size:13px;color:rgba(255,255,255,.8)}
.ab-hero-art{position:relative;padding:0 0 40px 40px}
.ab-hero-main{width:100%;aspect-ratio:4/3.3;object-fit:cover;border-radius:26px;box-shadow:0 30px 60px rgba(0,0,0,.3);display:block}
.ab-hero-small{position:absolute;left:0;bottom:0;width:42%;aspect-ratio:1;object-fit:cover;border-radius:20px;border:6px solid #fff;box-shadow:0 18px 40px rgba(0,0,0,.25)}
.ab-hero-badge{position:absolute;right:-10px;top:24px;display:flex;gap:10px;align-items:center;background:#fff;color:var(--dk);padding:12px 16px;border-radius:14px;box-shadow:0 14px 30px rgba(0,0,0,.2)}
.ab-hero-badge i{width:38px;height:38px;border-radius:10px;background:#EAF8E6;color:var(--g);display:flex;align-items:center;justify-content:center}
.ab-hero-badge strong{display:block;font-size:14px}
.ab-hero-badge span{font-size:12px;color:var(--tx)}

/* about split */
.ab-split{display:grid;grid-template-columns:1fr 1fr;gap:60px;align-items:center}
.ab-split h2{font-size:clamp(28px,3.4vw,40px);line-height:1.2;margin-bottom:16px}
.ab-lead{font-size:18px;color:var(--dk)!important;font-weight:500}
.ab-photo-stack{position:relative}
.ab-photo-stack>img{width:100%;aspect-ratio:1/1.05;object-fit:cover;border-radius:26px;display:block;box-shadow:0 24px 50px rgba(9,43,76,.15)}
.ab-photo-tag{position:absolute;right:20px;bottom:-22px;display:flex;align-items:center;gap:10px;background:#fff;padding:10px 16px;border-radius:14px;box-shadow:0 14px 30px rgba(9,43,76,.15);font-weight:800;font-size:14px}
.ab-photo-tag img{height:36px}
.ab-ticks{list-style:none;padding:0;margin:20px 0 0;display:grid;grid-template-columns:1fr 1fr;gap:10px 18px}
.ab-company{display:flex;align-items:center;gap:16px;margin-top:24px;padding:14px 18px;border:1px solid var(--bd);border-left:4px solid #0d2f7a;border-radius:16px;background:#f7fafc}
.ab-company img{width:118px;height:auto;flex:none;border-radius:10px;background:#fff;mix-blend-mode:multiply}
.ab-company small{display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--tx)}
.ab-company b{display:block;font:800 16px/1.3 Manrope,Inter,sans-serif;color:var(--dk);margin:2px 0 4px}
.ab-company span{font-size:13.5px;color:var(--tx);line-height:1.5}
@media(max-width:480px){.ab-company{flex-direction:column;align-items:flex-start}}
.ab-ticks li{font-weight:600;font-size:14.5px;display:flex;gap:8px;align-items:flex-start}
.ab-ticks i{color:var(--g);margin-top:3px}

/* vision & mission */
.ab-vm{display:grid;grid-template-columns:1fr 1fr;gap:26px}
.ab-vm-card{background:#fff;border-radius:22px;padding:36px;border-top:5px solid var(--b);box-shadow:0 18px 40px rgba(9,43,76,.08)}
.ab-vm-card.green{border-top-color:var(--g)}
.ab-vm-ic{width:58px;height:58px;border-radius:16px;background:var(--b);color:#fff;display:flex;align-items:center;justify-content:center;font-size:24px;margin-bottom:18px}
.ab-vm-card.green .ab-vm-ic{background:var(--g)}
.ab-vm-card h3{font-size:24px;margin-bottom:12px}
.ab-vm-card p{font-size:16px;margin:0}

/* goals */
.ab-goals{display:grid;grid-template-columns:repeat(3,1fr);gap:22px}
.ab-goal{position:relative;background:#fff;border:1px solid var(--bd);border-radius:20px;padding:28px;transition:transform .2s,box-shadow .2s}
.ab-goal:hover{transform:translateY(-4px);box-shadow:0 18px 36px rgba(9,43,76,.1)}
.ab-goal-no{position:absolute;right:22px;top:18px;font:800 30px Manrope,sans-serif;color:#E3EEF6}
.ab-goal-ic{width:50px;height:50px;border-radius:14px;background:#E7F2FB;color:var(--b);display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:16px}
.ab-goal h3{font-size:18px;margin-bottom:8px}
.ab-goal p{font-size:14.5px;margin:0}

/* services */
.ab-svc{display:grid;grid-template-columns:repeat(5,1fr);gap:18px}
.ab-svc-card{display:flex;flex-direction:column;background:#fff;border-radius:18px;padding:22px;text-decoration:none;border:1px solid var(--bd);transition:transform .2s,box-shadow .2s,border-color .2s}
.ab-svc-card:hover{transform:translateY(-4px);box-shadow:0 16px 32px rgba(9,43,76,.1);border-color:var(--c)}
.ab-svc-ic{width:48px;height:48px;border-radius:14px;background:var(--c);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;margin-bottom:14px}
.ab-svc-card h3{font-size:15.5px;line-height:1.3;margin-bottom:8px}
.ab-svc-card p{font-size:13.5px;line-height:1.6;flex:1;margin-bottom:12px}
.ab-svc-go{font-size:13px;font-weight:700;color:var(--c)}
.ab-platform{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-top:34px;background:var(--dk);border-radius:22px;padding:26px}
.ab-platform div{display:grid;grid-template-columns:auto 1fr;column-gap:12px;align-items:center;color:#fff}
.ab-platform i{grid-row:span 2;width:44px;height:44px;border-radius:12px;background:rgba(255,255,255,.1);color:#9BE68A;display:flex;align-items:center;justify-content:center;font-size:18px}
.ab-platform strong{font-size:15px}
.ab-platform span{font-size:12.5px;color:rgba(255,255,255,.7)}

/* communities */
.ab-steps{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;position:relative}
.ab-steps:before{content:"";position:absolute;left:12%;right:12%;top:46px;border-top:2px dashed #BFD7EA;z-index:0}
.ab-step{position:relative;z-index:1;text-align:center;background:#fff;border:1px solid var(--bd);border-radius:20px;padding:26px 20px}
.ab-step span{position:absolute;top:-12px;left:50%;transform:translateX(-50%);background:var(--g);color:#fff;font-weight:800;font-size:12px;width:26px;height:26px;border-radius:50%;display:flex;align-items:center;justify-content:center}
.ab-step>i{width:56px;height:56px;border-radius:50%;background:linear-gradient(135deg,var(--b),var(--sky));color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:21px;margin:6px 0 14px}
.ab-step h3{font-size:17px;margin-bottom:8px}
.ab-step p{font-size:14px;margin:0}
.ab-comms{margin-top:40px;text-align:center}
.ab-comms-title{font-weight:700;color:var(--dk)!important}
.ab-comms-list{display:flex;flex-wrap:wrap;justify-content:center;gap:10px}
.ab-comm{display:inline-flex;align-items:center;gap:8px;padding:9px 16px;border-radius:30px;background:#fff;border:1px solid var(--bd);font-weight:600;font-size:14px;color:var(--dk);text-decoration:none}
.ab-comm.more{background:var(--b);color:#fff;border-color:var(--b)}

/* founder */
.ab-founder{background:radial-gradient(circle at 10% 90%,rgba(66,184,42,.2),transparent 40%),linear-gradient(135deg,#062F57,#07579D);color:#fff}
.ab-founder-grid{display:grid;grid-template-columns:.8fr 1.2fr;gap:60px;align-items:center}
.ab-founder-frame{background:#fff;border-radius:28px;overflow:hidden;box-shadow:0 30px 60px rgba(0,0,0,.3);border:6px solid rgba(255,255,255,.2)}
.ab-founder-frame img{width:100%;aspect-ratio:1/1.08;object-fit:cover;object-position:top;display:block}
.ab-founder-name{margin:-34px auto 0;position:relative;width:86%;background:#fff;border-radius:16px;padding:14px;text-align:center;box-shadow:0 14px 30px rgba(0,0,0,.2)}
.ab-founder-name strong{display:block;font:800 22px Manrope,sans-serif;color:var(--dk)}
.ab-founder-name span{font-size:14px;color:var(--b);font-weight:600}
.ab-founder h2{color:#fff;font-size:clamp(28px,3.4vw,40px);margin-bottom:18px}
.ab-founder h2 em{color:#9BE68A}
.ab-founder-sub{color:#fff!important;font-size:18px;margin-bottom:10px!important}
.ab-founder p{color:rgba(255,255,255,.85)}
.ab-quote{margin:24px 0 0;background:rgba(255,255,255,.08);border-left:4px solid var(--g);border-radius:0 18px 18px 0;padding:24px 26px}
.ab-quote>i{color:#9BE68A;font-size:24px;margin-bottom:8px;display:block}
.ab-quote p{color:#fff;font-size:17px;font-style:italic;margin-bottom:10px}
.ab-quote cite{font-style:normal;font-weight:700;color:#9BE68A}

/* journey */
.ab-journey{position:relative;max-width:900px;margin:0 auto}
.ab-journey:before{content:"";position:absolute;left:50%;top:0;bottom:0;width:3px;background:linear-gradient(var(--b),var(--g));transform:translateX(-50%);border-radius:3px}
.ab-jitem{position:relative;width:50%;padding:0 46px 34px 0}
.ab-jitem:nth-child(even){margin-left:50%;padding:0 0 34px 46px}
@media (min-width:901px){.ab-jitem+.ab-jitem{margin-top:-70px}}
.ab-jdot{position:absolute;right:-24px;top:4px;width:48px;height:48px;border-radius:50%;background:var(--b);color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;border:5px solid #fff;box-shadow:0 6px 16px rgba(9,43,76,.2);z-index:1}
.ab-jitem:nth-child(even) .ab-jdot{right:auto;left:-24px}
.ab-jitem.next .ab-jdot{background:var(--g)}
.ab-jcard{background:#fff;border:1px solid var(--bd);border-radius:18px;padding:22px;box-shadow:0 12px 28px rgba(9,43,76,.06)}
.ab-jtag{display:inline-block;font-size:11px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--b);background:#E7F2FB;padding:4px 10px;border-radius:20px;margin-bottom:10px}
.ab-jitem.next .ab-jtag{color:#2E8A1C;background:#EAF8E6}
.ab-jcard h3{font-size:18px;margin-bottom:6px}
.ab-jcard p{font-size:14.5px;margin:0}

/* cta */
.ab-cta{background:linear-gradient(135deg,var(--g),#2E9A5B);padding:70px 0;text-align:center}
.ab-cta h2{color:#fff;font-size:clamp(26px,3.2vw,38px);margin-bottom:12px}
.ab-cta p{color:rgba(255,255,255,.9);font-size:17px;margin-bottom:26px}

/* responsive */
@media (max-width:1100px){.ab-svc{grid-template-columns:repeat(3,1fr)}.ab-platform{grid-template-columns:1fr 1fr}}
@media (max-width:900px){
  .ab-sec{padding:64px 0}
  .ab-hero-grid,.ab-split,.ab-founder-grid{grid-template-columns:1fr;gap:40px}
  .ab-hero-art{max-width:560px;margin:0 auto;width:100%}
  .ab-founder-photo{max-width:380px;margin:0 auto;width:100%}
  .ab-goals{grid-template-columns:1fr 1fr}
  .ab-steps{grid-template-columns:1fr 1fr;row-gap:30px}.ab-steps:before{display:none}
  .ab-journey:before{left:24px}
  .ab-jitem,.ab-jitem:nth-child(even){width:100%;margin-left:0;padding:0 0 26px 70px}
  .ab-jdot,.ab-jitem:nth-child(even) .ab-jdot{left:0;right:auto}
}
@media (max-width:640px){
  .ab-sec{padding:52px 0}
  .ab-hero{padding:44px 0 60px}
  .ab-hero p{font-size:15.5px}
  .ab-stats div{flex:1;min-width:0;padding:12px}
  .ab-stats strong{font-size:22px}
  .ab-hero-art{padding:0 0 30px 24px}
  .ab-hero-badge{right:0;top:12px;padding:9px 12px}
  .ab-vm,.ab-goals,.ab-steps,.ab-platform,.ab-ticks{grid-template-columns:1fr}
  .ab-svc{grid-template-columns:1fr 1fr;gap:12px}
  .ab-svc-card{padding:16px}
  .ab-svc-card p{display:none}
  .ab-vm-card{padding:26px}
  .ab-btn{width:100%;justify-content:center}
  .ab-quote{padding:20px}
  .ab-quote p{font-size:15.5px}
}
</style>

<?php include('footer.php'); ?>
