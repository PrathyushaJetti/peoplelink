<?php
// Community Support home (live: support categories, latest approved requests of the member's community)
require_once dirname(__DIR__) . '/_web.php';
$csCats = pl_categories('support');
$csList = $webUid ? pl_ent_list(pl_entity('support'), $webCid, [], $webUid, 1, 5) : ['items' => [], 'total' => 0];
$csUrgent = $webUid ? pl_ent_list(pl_entity('support'), $webCid, [], $webUid, 1, 3, "t.urgency IN ('High','Critical')", []) : ['items' => [], 'total' => 0];
$csStyle = ['education-support' => ['pl-cat-blue', '✦', 'Learning resources, fees, books and educational guidance.'], 'emergency-help' => ['pl-cat-red', '✚', 'Accidents, disasters and other urgent situations.'],
    'medical-support' => ['pl-cat-orange', '♥', 'Surgery, treatment and medicine support.'], 'blood-requirement' => ['pl-cat-red', '🩸', 'Urgent blood and platelet donors for patients.'],
    'financial-assistance' => ['pl-cat-green', '₹', 'Livelihood, housing and other verified financial needs.'], 'student-support' => ['pl-cat-blue', '✎', 'Hostel, coaching and mentoring for students.'],
    'women-support' => ['pl-cat-purple', '♀', 'Safety, skills, livelihood and legal guidance for women.'], 'senior-citizen-support' => ['pl-cat-orange', '☂', 'Care, companionship and daily needs of elders.'],
    'employment-guidance' => ['pl-cat-green', '⚑', 'Job search, resumes and career counselling.'], 'general-assistance' => ['pl-cat-purple', '◎', 'Guidance, volunteers and everyday needs.']];
$csStyle += ['education' => $csStyle['education-support'], 'emergency' => $csStyle['emergency-help'], 'medical' => $csStyle['medical-support']]; // names the admin kept
include 'header.php'; ?>
<?php $plFreeWhat = 'Emergency Help and Education Help'; include dirname(__DIR__) . '/_free_note.php'; ?>
<?= web_flash_html() ?>

 

<main class="support-home-page">
    <!-- Premium Hero -->
    <section class="pl-support-hero">
        <div class="pl-support-hero-orb pl-orb-one"></div>
        <div class="pl-support-hero-orb pl-orb-two"></div>
        <div class="pl-support-container pl-support-hero-grid">
            <div class="pl-support-hero-copy">
                <span class="pl-eyebrow"><span class="pl-eyebrow-dot"></span> PEOPLELINK COMMUNITY CARE</span>
                <h1>When we stand together,<br><span>everyone grows stronger.</span></h1>
                <p class="pl-hero-lead">A trusted space to ask for help, offer support, and turn community connections into meaningful action.</p>
                <div class="pl-hero-actions">
                    <a href="request-support.php" class="pl-btn pl-btn-light">Request Support <span aria-hidden="true">↗</span></a>
                    <a href="support-requests.php" class="pl-btn pl-btn-outline-light">Explore Requests</a>
                </div>
                <div class="pl-hero-trust"><span class="pl-trust-check">✓</span> Built around care, dignity and community</div>
            </div>
            <div class="pl-hero-feature">
                <div class="pl-feature-icon">♡</div>
                <span class="pl-feature-kicker">A LITTLE HELP CAN</span>
                <strong>Make a<br>big difference.</strong>
                <p>Every genuine request is an opportunity for someone to make a positive impact.</p>
                <div class="pl-feature-footer"><span class="pl-feature-line"></span> Connect. Care. Contribute.</div>
                <div class="pl-feature-bubble pl-bubble-green">Community first</div>
                <div class="pl-feature-bubble pl-bubble-orange">Help that matters</div>
            </div>
        </div>
    </section>

    <!-- Intro strip -->
    <section class="pl-support-intro">
        <div class="pl-support-container pl-intro-grid">
            <div>
                <span class="pl-section-kicker">A COMMUNITY THAT CARES</span>
                <h2>One place to request<br>or offer help.</h2>
            </div>
            <div class="pl-intro-text">
                <p>Life can bring unexpected challenges. PeopleLink helps members find support within their community, share useful resources, and connect with people who are ready to help.</p>
                <p>Whether you need assistance or want to make a difference, start here.</p>
            </div>
        </div>
    </section>

    <?php include dirname(__DIR__) . '/_ad_banner.php'; ?>

    <!-- Categories -->
    <section class="pl-support-section pl-support-categories">
        <div class="pl-support-container">
            <div class="pl-section-heading">
                <div><span class="pl-section-kicker">FIND THE RIGHT SUPPORT</span><h2>How can we help?</h2></div>
                <p>Explore support areas or choose a category to find relevant requests.</p>
            </div>
            <div class="pl-category-grid">
                <?php foreach ($csCats as $c): $st = $csStyle[$c['slug']] ?? ['pl-cat-blue', '＋', 'Community support requests.']; ?>
                <a class="pl-category-card <?= $st[0] ?>" href="support-requests.php?category=<?= h($c['slug']) ?>"><span class="pl-category-icon"><?= $st[1] ?></span><span class="pl-category-title"><?= h($c['name']) ?></span><span class="pl-category-desc"><?= h($c['subcategories'] ? implode(', ', array_column($c['subcategories'], 'name')) : $st[2]) ?></span><span class="pl-card-link">Explore requests <b>↗</b></span></a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Urgent -->
    <section class="pl-urgent-section">
        <div class="pl-support-container">
            <div class="pl-urgent-heading">
                <div><span class="pl-section-kicker pl-kicker-red">WHEN TIME MATTERS</span><h2>Urgent support requests</h2><p>Help bring visibility to time-sensitive needs in the community.</p></div>
                <a href="support-requests.php?urgency=Critical" class="pl-text-link">View urgent requests <span>↗</span></a>
            </div>
            <div class="pl-urgent-grid">
                <?php if (!$csUrgent['items']): ?>
                <a href="support-requests.php?category=emergency-help" class="pl-urgent-card"><span class="pl-urgent-mark">!</span><span class="pl-urgent-label">EMERGENCY</span><h3>Emergency &amp; blood requests</h3><p>No urgent requests right now. Approved urgent requests appear here.</p><span class="pl-urgent-arrow">View requests ↗</span></a>
                <?php endif; foreach ($csUrgent['items'] as $u): ?>
                <a href="support-request-details.php?id=<?= (int)$u['id'] ?>" class="pl-urgent-card"><span class="pl-urgent-mark">!</span><span class="pl-urgent-label"><?= h(strtoupper($u['urgency'])) ?></span><h3><?= h($u['title']) ?></h3><p><?= h(mb_strimwidth((string)$u['description'], 0, 110, '…')) ?></p><span class="pl-urgent-arrow">View request ↗</span></a>
                <?php endforeach; ?>
            </div>
            <p class="pl-urgent-note">Every request is checked by the PeopleLink team before it is shown.</p>
        </div>
    </section>

    <!-- Requests -->
    <section class="pl-support-section pl-request-list-section">
        <div class="pl-support-container">
            <div class="pl-section-heading">
                <div><span class="pl-section-kicker">COMMUNITY NEEDS</span><h2>Active support requests</h2></div>
                <a href="support-requests.php" class="pl-text-link">Browse all requests <span>↗</span></a>
            </div>
            <?php if (!$webUid): ?><p>Please <a href="<?= h(DASHBOARD_URL . 'login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '')) ?>">login</a> to see support requests from your community.</p><?php endif; ?>
            <?php foreach ($csList['items'] as $r): ?>
            <article class="pl-request-card">
                <div class="pl-request-main">
                    <div class="pl-request-badges"><span class="pl-status-pill pl-status-open"><?= $r['status'] === 'in_progress' ? 'Help in progress' : 'Open request' ?></span><span class="pl-category-pill"><?= h($r['category_name'] ?? 'Support') ?></span></div>
                    <h3><?= h($r['title']) ?></h3>
                    <p><?= h(mb_strimwidth((string)$r['description'], 0, 180, '…')) ?></p>
                    <div class="pl-request-meta"><span>⌖ <?= h($r['city'] ?: 'Community') ?></span><span>◷ <?= h(web_ago($r['created_at'])) ?></span><span>◎ <?= h($r['request_code']) ?></span></div>
                </div>
                <div class="pl-request-side"><span class="pl-request-urgency"><?= h($r['urgency'] ?: 'Medium') ?> priority</span><a class="pl-btn pl-btn-blue" href="support-request-details.php?id=<?= (int)$r['id'] ?>">View details</a><?php if (empty($r['is_own'])): ?><a class="pl-btn pl-btn-soft" href="offer-help.php?id=<?= (int)$r['id'] ?>">Offer help</a><?php endif; ?></div>
            </article>
            <?php endforeach; ?>
            <div class="pl-empty-state"><span class="pl-empty-icon">♡</span><div><strong>Good things happen when we show up.</strong><p>Browse approved requests and find a meaningful way to help someone today.</p></div></div>
        </div>
    </section>

    <!-- Search -->
    <section class="pl-search-section">
        <div class="pl-support-container pl-search-layout">
            <div class="pl-search-copy"><span class="pl-section-kicker">FIND A WAY TO HELP</span><h2>Search support requests</h2><p>Filter requests by keyword, category, location or community.</p><div class="pl-search-note">You see approved requests from your own community.</div></div>
            <form action="support-requests.php" method="GET" class="pl-search-form">
                <div class="pl-field"><label for="support-keyword">Keyword</label><input type="search" id="support-keyword" name="keyword" placeholder="e.g. books, blood, job"></div>
                <div class="pl-field"><label for="support-category">Category</label><select id="support-category" name="category"><option value="">All categories</option><?php foreach ($csCats as $c): ?><option value="<?= h($c['slug']) ?>"><?= h($c['name']) ?></option><?php endforeach; ?></select></div>
                <div class="pl-field"><label for="support-location">Location</label><input type="text" id="support-location" name="city" placeholder="City"></div>
                <button type="submit" class="pl-btn pl-btn-blue pl-search-submit">Search requests <span>↗</span></button>
            </form>
        </div>
    </section>

    <!-- Member dashboard links -->
    <section class="pl-member-actions">
        <div class="pl-support-container pl-member-actions-inner">
            <div><span class="pl-section-kicker">YOUR CONTRIBUTION MATTERS</span><h2>Your support activity</h2><p>Keep track of the requests you create and the people you respond to.</p></div>
            <div class="pl-member-action-links"><a href="my-support-requests.php"><span class="pl-action-icon">▤</span><span><strong>My Requests</strong><small>Manage your submitted requests</small></span><b>↗</b></a><a href="my-support-requests.php#offers"><span class="pl-action-icon pl-action-green">♡</span><span><strong>Requests I Responded To</strong><small>Follow up on the help you offered</small></span><b>↗</b></a></div>
        </div>
    </section>

    <!-- Privacy -->
    <section class="pl-privacy-section">
        <div class="pl-support-container pl-privacy-panel">
            <div class="pl-privacy-icon">✓</div>
            <div><span class="pl-section-kicker">CARE WITH CONFIDENCE</span><h2>A trusted community starts with respect.</h2><p>Requests should normally be visible within the relevant community. Wider visibility should depend on member consent, privacy settings and administrator-approved policy. Avoid publishing sensitive details and verify requests before offering financial or other assistance.</p></div>
            <a href="request-support.php" class="pl-btn pl-btn-blue">Create a request <span>↗</span></a>
        </div>
    </section>
</main>

 
<?php include 'footer.php'; ?>
