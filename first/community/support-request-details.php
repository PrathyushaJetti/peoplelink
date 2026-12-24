<?php
// Support request details (live: support_details; offer help -> support_offer_help; owner sees documents, offers and can close)
require_once dirname(__DIR__) . '/_web.php';
web_require_login();
$requestId = (int)($_GET['id'] ?? 0);
$sdRes = $requestId ? web_call('support_details', ['id' => $requestId]) : ['error' => 'missing'];
if (!empty($sdRes['error'])) { flash('This support request is not available.', 'error'); header('Location: support-requests.php'); exit; }
$it = $sdRes['item'];
$sdOwn = !empty($it['is_own']);
$sdStatusLabels = ['pending' => 'Pending Approval', 'approved' => 'Active', 'in_progress' => 'Support in progress', 'resolved' => 'Completed', 'rejected' => 'Rejected', 'more_info' => 'More Info Needed', 'closed' => 'Closed'];
$sdOpen = in_array($it['status'], ['approved', 'in_progress'], true);
$sdUser = rows('SELECT name FROM users WHERE id=?', [(int)(pl_entity_row(pl_entity('support'), $requestId)['user_id'] ?? 0)])[0]['name'] ?? 'Community member';
$sdDetails = (array)($it['details'] ?? []);
$request = [
    'title' => $it['title'], 'category' => trim(($it['category_name'] ?? 'Support') . (!empty($it['subcategory_name']) ? ' · ' . $it['subcategory_name'] : '')),
    'community' => $it['community_name'] ?? '', 'location' => trim(implode(', ', array_filter([$it['location'] ?? '', $it['city'] ?? ''])), ', ') ?: 'Not shared',
    'date' => date('d F Y', strtotime($it['created_at'])), 'urgency' => ($it['urgency'] ?: 'Medium') . ' priority', 'status' => $sdStatusLabels[$it['status']] ?? ucfirst($it['status']),
    'short_description' => (string)($sdDetails['short_description'] ?? mb_strimwidth((string)$it['description'], 0, 200, '…')),
    'description' => (string)$it['description'], 'amount' => $it['amount_required'], 'people' => (int)($sdDetails['people_affected'] ?? 0),
    'reason' => $it['required_by'] ? 'Needed by ' . date('d M Y', strtotime($it['required_by'])) . '.' : '',
    'requester' => ($sdDetails['show_name'] ?? '1') === '0' && !$sdOwn ? 'Community member' : ($it['contact_name'] ?: $sdUser),
    'phone' => (string)($it['phone'] ?? ''), 'email' => (string)($it['email'] ?? ''),
    'allow_phone' => !empty($it['phone']), 'allow_email' => !empty($it['email']),
];
$currency = $request['amount'] ? web_inr($request['amount']) : 'Not applicable';
$sdIcons = ['education' => ['fa-graduation-cap', 'blue'], 'emergency' => ['fa-truck-medical', 'orange'], 'medical' => ['fa-kit-medical', 'orange'], 'financial-assistance' => ['fa-indian-rupee-sign', 'green'], 'general-assistance' => ['fa-hands-holding-circle', 'blue'],
    'education-support' => ['fa-graduation-cap', 'blue'], 'emergency-help' => ['fa-truck-medical', 'orange'], 'medical-support' => ['fa-kit-medical', 'orange'], 'blood-requirement' => ['fa-droplet', 'orange'],
    'student-support' => ['fa-user-graduate', 'blue'], 'women-support' => ['fa-person-dress', 'green'], 'senior-citizen-support' => ['fa-person-cane', 'green'], 'employment-guidance' => ['fa-briefcase', 'blue']];
$sdCatSlug = pl_slugify((string)($it['category_name'] ?? ''));
$relatedRequests = [];
foreach (pl_ent_list(pl_entity('support'), $webCid, ['category_id' => $it['category_id']], $webUid, 1, 4)['items'] as $r) {
    if ((int)$r['id'] === $requestId) continue;
    $ic = $sdIcons[pl_slugify((string)($r['category_name'] ?? ''))] ?? ['fa-hand-holding-heart', 'green'];
    $relatedRequests[] = ['id' => $r['id'], 'title' => $r['title'], 'category' => $r['category_name'] ?? 'Support', 'location' => $r['city'] ?: 'Community', 'status' => $sdStatusLabels[$r['status']] ?? 'Active', 'icon' => $ic[0], 'color' => $ic[1]];
}
$relatedRequests = array_slice($relatedRequests, 0, 3);
$sdOffers = $sdOwn ? rows('SELECT * FROM support_offers WHERE request_id=? ORDER BY id DESC', [$requestId]) : [];
// Status history (owner) from the audit log
$sdHistory = $sdOwn ? array_merge([['status' => 'pending', 'at' => $it['created_at'], 'note' => 'Request submitted']],
    array_map(fn($l) => ['status' => str_replace('status:', '', $l['action']), 'at' => $l['created_at'], 'note' => (string)$l['details']],
        rows("SELECT action, details, created_at FROM audit_log WHERE entity='support' AND entity_id=? AND action LIKE 'status:%' ORDER BY id", [$requestId]))) : [];
$sdBlood = trim(implode(' · ', array_filter([$it['blood_group'] ? 'Blood group ' . $it['blood_group'] : '', $it['units_required'] ? (int)$it['units_required'] . ' unit' . ($it['units_required'] > 1 ? 's' : '') : '', (string)($it['hospital'] ?? '')])));
$sdMyOffer = !$sdOwn ? (rows("SELECT * FROM support_offers WHERE request_id=? AND user_id=? AND status<>'closed' ORDER BY id DESC LIMIT 1", [$requestId, $webUid])[0] ?? null) : null;
include 'header.php'; ?>
<?= web_flash_html() ?>
<?= web_js_boot() ?>

<main class="pl-support-page">

    <!-- Page Banner -->
    <section class="pl-page-banner">
        <div class="pl-container">
            <div class="pl-breadcrumb">
                <a href="/peoplelink/first/community-home.php">Home</a>
                <i class="fa-solid fa-chevron-right"></i>
                <a href="support-requests.php">Community Support</a>
                <i class="fa-solid fa-chevron-right"></i>
                <span>Request Details</span>
            </div>

            <div class="pl-banner-content">
                <span class="pl-eyebrow">
                    <i class="fa-solid fa-hand-holding-heart"></i>
                    COMMUNITY CARE &amp; SUPPORT
                </span>

                <h1>Support Request Details</h1>

                <p>
                    Every helping hand matters. Discover community needs,
                    connect with people and make a meaningful difference.
                </p>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <section class="pl-main-section">
        <div class="pl-container">

            <div class="pl-back-row">
                <a href="support-requests.php" class="pl-back-link">
                    <i class="fa-solid fa-arrow-left"></i>
                    Back to Support Requests
                </a>

                <button type="button" class="pl-share-btn" id="shareRequest">
                    <i class="fa-solid fa-share-nodes"></i>
                    Share Request
                </button>
            </div>

            <div class="pl-details-layout">

                <!-- LEFT CONTENT -->
                <div class="pl-primary-content">

                    <!-- Request Header -->
                    <article class="pl-card pl-request-header">

                        <div class="pl-request-top">
                            <div class="pl-category-icon">
                                <i class="fa-solid <?php echo h(($sdIcons[$sdCatSlug] ?? ['fa-hand-holding-heart'])[0]); ?>"></i>
                            </div>

                            <div class="pl-request-heading">
                                <span class="pl-category-label">
                                    <?php echo htmlspecialchars($request['category']); ?>
                                </span>

                                <h2>
                                    <?php echo htmlspecialchars($request['title']); ?>
                                </h2>

                                <div class="pl-request-meta">
                                    <span>
                                        <i class="fa-solid fa-location-dot"></i>
                                        <?php echo htmlspecialchars($request['location']); ?>
                                    </span>

                                    <span>
                                        <i class="fa-regular fa-calendar"></i>
                                        <?php echo htmlspecialchars($request['date']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="pl-badge-row">
                            <span class="pl-badge pl-badge-active">
                                <span class="pl-status-dot"></span>
                                <?php echo htmlspecialchars($request['status']); ?>
                            </span>

                            <span class="pl-badge pl-badge-urgent">
                                <i class="fa-solid fa-bolt"></i>
                                <?php echo htmlspecialchars($request['urgency']); ?>
                            </span>

                            <span class="pl-badge pl-badge-neutral">
                                <i class="fa-solid fa-users"></i>
                                <?php echo htmlspecialchars($request['community']); ?>
                            </span>
                        </div>

                        <div class="pl-request-intro">
                            <p>
                                <?php echo htmlspecialchars($request['short_description']); ?>
                            </p>
                            <?php if ($sdBlood !== ''): ?><p style="margin-top:10px;font-weight:600;color:#b91c1c"><i class="fa-solid fa-droplet"></i> <?php echo h($sdBlood); ?></p><?php endif; ?>
                        </div>

                        <div class="pl-quick-stats">

                            <div class="pl-stat-box">
                                <div class="pl-stat-icon pl-stat-blue">
                                    <i class="fa-solid fa-indian-rupee-sign"></i>
                                </div>
                                <div>
                                    <span>Amount Required</span>
                                    <strong><?php echo $currency; ?></strong>
                                </div>
                            </div>

                            <div class="pl-stat-box">
                                <div class="pl-stat-icon pl-stat-green">
                                    <i class="fa-solid fa-user-group"></i>
                                </div>
                                <div>
                                    <span>People Affected</span>
                                    <strong><?php echo $request['people'] ? (int)$request['people'] . ' people' : 'Not specified'; ?></strong>
                                </div>
                            </div>

                        </div>

                        <?php if ($sdOwn): ?>
                        <a class="pl-btn pl-btn-primary pl-btn-full" href="#offers"><i class="fa-solid fa-handshake-angle"></i> Offers received (<?php echo count($sdOffers); ?>)</a>
                        <?php if ($sdOpen): ?><button type="button" class="pl-btn pl-btn-full" id="sdResolvedBtn" style="margin-top:10px"><i class="fa-solid fa-hand-holding-heart"></i> I received the support</button><?php endif; ?>
                        <?php if (!in_array($it['status'], ['closed', 'resolved', 'rejected'], true)): ?><button type="button" class="pl-btn pl-btn-full" id="sdCloseBtn" style="margin-top:10px"><i class="fa-solid fa-circle-xmark"></i> Close my request</button><?php endif; ?>
                        <?php elseif ($sdMyOffer): ?>
                        <span class="pl-btn pl-btn-primary pl-btn-full"><i class="fa-solid fa-circle-check"></i> <?php echo $sdMyOffer['status'] === 'connected' ? 'Your offer was accepted' : 'You offered help — waiting for a reply'; ?></span>
                        <?php if ($sdMyOffer['status'] === 'offered'): ?><button type="button" class="pl-btn pl-btn-full" data-offer-withdraw="<?php echo (int)$sdMyOffer['id']; ?>" style="margin-top:10px"><i class="fa-solid fa-rotate-left"></i> Withdraw my offer</button><?php endif; ?>
                        <?php if ($sdMyOffer['status'] === 'connected'): ?><a class="pl-btn pl-btn-full" href="my-support-requests.php#offers" style="margin-top:10px"><i class="fa-solid fa-address-card"></i> See requester contact</a><?php endif; ?>
                        <?php elseif ($sdOpen): ?>
                        <button type="button"
                                class="pl-btn pl-btn-primary pl-btn-full"
                                id="openHelpModal">
                            <i class="fa-solid fa-hand-holding-heart"></i>
                            Offer Help
                            <i class="fa-solid fa-arrow-right pl-btn-arrow"></i>
                        </button>
                        <?php endif; ?>

                        <p class="pl-secure-note">
                            <i class="fa-solid fa-shield-halved"></i>
                            Please verify the request and supporting information
                            before making a contribution.
                        </p>
                    </article>

                    <!-- Request Summary -->
                    <section class="pl-card pl-content-card">
                        <div class="pl-section-heading">
                            <div class="pl-heading-icon">
                                <i class="fa-solid fa-clipboard-list"></i>
                            </div>
                            <div>
                                <h3>Request Summary</h3>
                                <p>Important information about this request</p>
                            </div>
                        </div>

                        <div class="pl-summary-grid">
                            <div class="pl-summary-item">
                                <span>Request Title</span>
                                <strong><?php echo htmlspecialchars($request['title']); ?></strong>
                            </div>

                            <div class="pl-summary-item">
                                <span>Support Category</span>
                                <strong><?php echo htmlspecialchars($request['category']); ?></strong>
                            </div>

                            <div class="pl-summary-item">
                                <span>Community Name</span>
                                <strong><?php echo htmlspecialchars($request['community']); ?></strong>
                            </div>

                            <div class="pl-summary-item">
                                <span>Location</span>
                                <strong><?php echo htmlspecialchars($request['location']); ?></strong>
                            </div>

                            <div class="pl-summary-item">
                                <span>Date Posted</span>
                                <strong><?php echo htmlspecialchars($request['date']); ?></strong>
                            </div>

                            <div class="pl-summary-item">
                                <span>Urgency Level</span>
                                <strong class="pl-text-urgent">
                                    <?php echo htmlspecialchars($request['urgency']); ?>
                                </strong>
                            </div>
                        </div>
                    </section>

                    <!-- Description -->
                    <section class="pl-card pl-content-card">
                        <div class="pl-section-heading">
                            <div class="pl-heading-icon pl-heading-green">
                                <i class="fa-solid fa-file-lines"></i>
                            </div>
                            <div>
                                <h3>Request Description</h3>
                                <p>Understand the requirement and reason for support</p>
                            </div>
                        </div>

                        <div class="pl-description-block">
                            <h4>Short Description</h4>
                            <p><?php echo htmlspecialchars($request['short_description']); ?></p>
                        </div>

                        <div class="pl-description-block">
                            <h4>Detailed Requirement</h4>
                            <p><?php echo htmlspecialchars($request['description']); ?></p>
                        </div>

                        <?php if (!empty($it['beneficiary_name'])): ?>
                        <div class="pl-description-block">
                            <h4>Beneficiary</h4>
                            <p><?php echo h($it['beneficiary_name']); ?><?php if (!empty($it['subcategory_name'])): ?> &middot; <?php echo h($it['subcategory_name']); ?><?php endif; ?></p>
                        </div>
                        <?php endif; ?>
                        <?php if ($sdOwn && !empty($it['bank_account'])): ?>
                        <div class="pl-description-block">
                            <h4>Bank and UPI details <small style="color:#64748b;font-weight:500">(seen only by you and the admin)</small></h4>
                            <p>Account holder: <?php echo h($it['bank_holder']); ?><br>
                               Account number: <?php echo h($it['bank_account']); ?><br>
                               IFSC: <?php echo h($it['bank_ifsc']); ?><br>
                               UPI ID: <?php echo h($it['upi_id']); ?></p>
                        </div>
                        <?php endif; ?>

                        <div class="pl-description-block">
                            <h4>Reason for Support</h4>
                            <p><?php echo htmlspecialchars($request['reason']); ?></p>
                        </div>

                        <div class="pl-amount-highlight">
                            <div class="pl-amount-icon">
                                <i class="fa-solid fa-wallet"></i>
                            </div>
                            <div>
                                <span>Requested Support Amount</span>
                                <strong><?php echo $currency; ?></strong>
                            </div>
                            <span class="pl-optional-note">As applicable</span>
                        </div>
                    </section>

                    <!-- Supporting Documents -->
                    <section class="pl-card pl-content-card">
                        <div class="pl-section-heading">
                            <div class="pl-heading-icon pl-heading-orange">
                                <i class="fa-solid fa-folder-open"></i>
                            </div>
                            <div>
                                <h3>Supporting Documents</h3>
                                <p>Documents provided to support this request</p>
                            </div>
                        </div>

                        <div class="pl-document-list">
                            <?php $sdDocs = $sdOwn ? (array)($it['documents'] ?? []) : []; ?>
                            <?php if (!$sdOwn): ?><p>Documents are seen only by the requester and the PeopleLink admin team.</p>
                            <?php elseif (!$sdDocs): ?><p>No documents uploaded.</p><?php endif; ?>
                            <?php foreach ($sdDocs as $d): $isPdf = str_ends_with(strtolower((string)$d['url']), '.pdf'); ?>
                            <div class="pl-document-item">
                                <div class="pl-document-icon <?php echo $isPdf ? 'pl-pdf-icon' : 'pl-image-icon'; ?>"><i class="fa-solid <?php echo $isPdf ? 'fa-file-pdf' : 'fa-file-image'; ?>"></i></div>
                                <div class="pl-document-info"><strong><?php echo h(basename((string)$d['url'])); ?></strong><span><?php echo $isPdf ? 'PDF document' : 'Image'; ?></span></div>
                                <a class="pl-icon-btn" href="<?php echo h($d['url']); ?>" target="_blank" rel="noopener" aria-label="View document"><i class="fa-regular fa-eye"></i></a>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="pl-privacy-notice">
                            <i class="fa-solid fa-lock"></i>
                            <p>
                                Medical records, identity documents and other
                                sensitive files must be accessible only to
                                authorized users.
                            </p>
                        </div>
                    </section>

                    <!-- Support Status -->
                    <section class="pl-card pl-content-card">
                        <div class="pl-section-heading">
                            <div class="pl-heading-icon pl-heading-purple">
                                <i class="fa-solid fa-chart-line"></i>
                            </div>
                            <div>
                                <h3>Support Status</h3>
                                <p>Current stage of the request</p>
                            </div>
                        </div>

                        <div class="pl-current-status">
                            <span class="pl-status-dot"></span>
                            <div>
                                <strong><?php echo htmlspecialchars($request['status']); ?></strong>
                                <p><?php echo $sdOpen ? 'This request is currently accepting offers of help.' : ($it['status'] === 'pending' ? 'Waiting for admin approval. Only you can see it now.' : 'This request is not accepting new offers.'); ?></p>
                            </div>
                        </div>

                        <?php if ($sdHistory): ?>
                        <ol class="sd-timeline" style="list-style:none;margin:14px 0;padding:0 0 0 18px;border-left:2px solid #e5e7eb">
                            <?php foreach ($sdHistory as $hs): ?>
                            <li style="position:relative;margin:0 0 12px"><span style="position:absolute;left:-25px;top:4px;width:12px;height:12px;border-radius:50%;background:#2563eb"></span>
                                <strong><?php echo h($sdStatusLabels[$hs['status']] ?? ucfirst($hs['status'])); ?></strong> <small style="color:#64748b"><?php echo h(date('d M Y, g:i A', strtotime($hs['at']))); ?></small>
                                <?php if ($hs['note'] !== '' && $hs['note'] !== 'Request submitted' && $hs['note'] !== (string)$it['title'] && !preg_match('/^#?\d+$/', $hs['note'])): ?><div style="font-size:13px;color:#475569"><?php echo h($hs['note']); ?></div><?php endif; ?></li>
                            <?php endforeach; ?>
                        </ol>
                        <?php endif; ?>
                        <div class="pl-status-legend">
                            <span class="pl-status-pending">Pending Approval</span>
                            <span class="pl-status-active">Active</span>
                            <span class="pl-status-received">Support Received</span>
                            <span class="pl-status-completed">Completed</span>
                            <span class="pl-status-closed">Closed</span>
                        </div>
                    </section>

                    <!-- Related Requests -->
                    <section class="pl-related-section">
                        <div class="pl-related-heading">
                            <div>
                                <span class="pl-eyebrow pl-eyebrow-dark">
                                    MORE WAYS TO HELP
                                </span>
                                <h3>Similar Support Requests</h3>
                                <p>Explore other community needs</p>
                            </div>

                            <a href="support-requests.php" class="pl-view-all">
                                View All <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>

                        <div class="pl-related-grid">
                            <?php if (!$relatedRequests): ?><p>No other open requests in this category right now.</p><?php endif; ?>
                            <?php foreach ($relatedRequests as $related): ?>
                                <article class="pl-related-card">

                                    <div class="pl-related-card-top">
                                        <div class="pl-related-icon pl-related-<?php echo htmlspecialchars($related['color']); ?>">
                                            <i class="fa-solid <?php echo htmlspecialchars($related['icon']); ?>"></i>
                                        </div>
                                        <span class="pl-related-status">
                                            <span class="pl-status-dot"></span>
                                            <?php echo htmlspecialchars($related['status']); ?>
                                        </span>
                                    </div>

                                    <span class="pl-related-category">
                                        <?php echo htmlspecialchars($related['category']); ?>
                                    </span>

                                    <h4><?php echo htmlspecialchars($related['title']); ?></h4>

                                    <p>
                                        <i class="fa-solid fa-location-dot"></i>
                                        <?php echo htmlspecialchars($related['location']); ?>
                                    </p>

                                    <a href="support-request-details.php?id=<?php echo (int)$related['id']; ?>"
                                       class="pl-related-link">
                                        View Request
                                        <i class="fa-solid fa-arrow-right"></i>
                                    </a>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>

                </div>

                <!-- RIGHT SIDEBAR -->
                <aside class="pl-sidebar">

                    <!-- Requester Information -->
                    <section class="pl-card pl-sidebar-card">
                        <div class="pl-sidebar-title">
                            <i class="fa-solid fa-user-shield"></i>
                            <h3>Requester Information</h3>
                        </div>

                        <div class="pl-requester-profile">
                            <div class="pl-avatar">
                                <i class="fa-solid fa-user"></i>
                            </div>
                            <div>
                                <strong><?php echo htmlspecialchars($request['requester']); ?></strong>
                                <span>Community Member</span>
                            </div>
                        </div>

                        <div class="pl-contact-detail">
                            <i class="fa-solid fa-users"></i>
                            <div>
                                <span>Community</span>
                                <strong><?php echo htmlspecialchars($request['community']); ?></strong>
                            </div>
                        </div>

                        <div class="pl-contact-detail">
                            <i class="fa-solid fa-location-dot"></i>
                            <div>
                                <span>Location</span>
                                <strong><?php echo htmlspecialchars($request['location']); ?></strong>
                            </div>
                        </div>

                        <?php if ($request['allow_phone'] && !empty($request['phone'])): ?>
                            <div class="pl-contact-detail">
                                <i class="fa-solid fa-phone"></i>
                                <div>
                                    <span>Mobile Number</span>
                                    <strong><?php echo htmlspecialchars($request['phone']); ?></strong>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($request['allow_email'] && !empty($request['email'])): ?>
                            <div class="pl-contact-detail">
                                <i class="fa-solid fa-envelope"></i>
                                <div>
                                    <span>Email Address</span>
                                    <strong><?php echo htmlspecialchars($request['email']); ?></strong>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="pl-sidebar-privacy">
                            <i class="fa-solid fa-shield-halved"></i>
                            Contact information is shown only when permitted
                            by the requester's privacy settings.
                        </div>

                        <style>#openMessageModal[hidden],#sidebarOfferHelp[hidden]{display:none!important}</style>
                        <button type="button"
                                class="pl-btn pl-btn-outline pl-btn-full"
                                id="openMessageModal"<?php echo $sdOpen && !$sdOwn ? "" : " hidden"; ?>>
                            <i class="fa-regular fa-message"></i>
                            Send Message
                        </button>

                        <?php if ($request['allow_phone'] && !empty($request['phone'])): ?>
                            <a href="tel:<?php echo htmlspecialchars($request['phone'], ENT_QUOTES); ?>"
                               class="pl-btn pl-btn-call pl-btn-full">
                                <i class="fa-solid fa-phone"></i> Call Requester
                            </a>

                            <a href="https://wa.me/<?php echo preg_replace('/\D+/', '', $request['phone']); ?>"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="pl-btn pl-btn-whatsapp pl-btn-full">
                                <i class="fa-brands fa-whatsapp"></i> WhatsApp
                            </a>
                        <?php endif; ?>

                        <?php if ($request['allow_email'] && !empty($request['email'])): ?>
                            <a href="mailto:<?php echo htmlspecialchars($request['email'], ENT_QUOTES); ?>"
                               class="pl-btn pl-btn-outline pl-btn-full">
                                <i class="fa-solid fa-envelope"></i> Email Requester
                            </a>
                        <?php endif; ?>
                    </section>

                    <!-- Offer Help Card -->
                    <section class="pl-help-sidebar">
                        <div class="pl-help-decoration">
                            <i class="fa-solid fa-heart"></i>
                        </div>

                        <span class="pl-help-kicker">BE THE REASON SOMEONE SMILES</span>
                        <h3>Your Support Can Change a Life</h3>
                        <p>
                            Your time, resources or contribution can make a
                            real difference to a family in need.
                        </p>

                        <button type="button"
                                class="pl-btn pl-btn-white pl-btn-full"
                                id="sidebarOfferHelp"<?php echo $sdOpen && !$sdOwn && !$sdMyOffer ? '' : ' hidden'; ?>>
                            <i class="fa-solid fa-hand-holding-heart"></i>
                            Offer Help Now
                        </button>

                        <div class="pl-help-footer">
                            <i class="fa-solid fa-shield-heart"></i>
                            Help responsibly. Verify before contributing.
                        </div>
                    </section>

                    <!-- Share Card -->
                    <section class="pl-card pl-share-card">
                        <div class="pl-sidebar-title">
                            <i class="fa-solid fa-share-nodes"></i>
                            <h3>Spread the Word</h3>
                        </div>

                        <p>
                            Share this request with friends and community
                            members who may be able to help.
                        </p>

                        <button type="button"
                                class="pl-btn pl-btn-outline pl-btn-full"
                                id="sidebarShare">
                            <i class="fa-solid fa-share"></i>
                            Share Request
                        </button>
                    </section>

                </aside>

            </div>
        </div>
    </section>

</main>

<!-- Offer Help Modal -->
<div class="pl-modal" id="helpModal" aria-hidden="true">
    <div class="pl-modal-overlay" data-close-modal></div>

    <div class="pl-modal-dialog" role="dialog"
         aria-modal="true" aria-labelledby="helpModalTitle">

        <div class="pl-modal-header">
            <div>
                <span class="pl-eyebrow pl-eyebrow-dark">COMMUNITY SUPPORT</span>
                <h2 id="helpModalTitle">Offer Help</h2>
                <p>Let the requester know how you can help.</p>
            </div>
            <button type="button" class="pl-modal-close" data-close-modal
                    aria-label="Close modal">&times;</button>
        </div>

        <form id="helpForm" action="submit-support-offer.php" method="POST">
            <input type="hidden" name="request_id"
                   value="<?php echo (int) $requestId; ?>">

            <div class="pl-form-group">
                <label for="helpType">How would you like to help?</label>
                <select name="help_type" id="helpType" required>
                    <option value="">Select support type</option>
                    <option value="financial">Financial Contribution</option>
                    <option value="materials">Books / Educational Materials</option>
                    <option value="services">Services or Assistance</option>
                    <option value="volunteer">Volunteer Support</option>
                    <option value="other">Other Support</option>
                </select>
            </div>

            <div class="pl-form-group" id="amountGroup" hidden>
                <label for="contributionAmount">Contribution Amount (₹)</label>
                <input type="number" id="contributionAmount"
                       name="contribution_amount" min="1" step="1"
                       placeholder="Enter amount">
            </div>

            <div class="pl-form-group">
                <label for="supportName">Your Name</label>
                <input type="text" id="supportName" name="support_name" value="<?php echo h($webUser['name'] ?? ''); ?>"
                       maxlength="100" required
                       placeholder="Enter your full name">
            </div>

            <div class="pl-form-group">
                <label for="supportEmail">Email Address</label>
                <input type="email" id="supportEmail" name="support_email" value="<?php echo h($webUser['email'] ?? ''); ?>"
                       maxlength="254" required
                       placeholder="Enter your email address">
            </div>

            <div class="pl-form-group">
                <label for="supportMessage">Message</label>
                <textarea id="supportMessage" name="message"
                          rows="4" maxlength="2000"
                          placeholder="Tell the requester how you can help..."
                          required></textarea>
            </div>

            <label class="pl-checkbox-row">
                <input type="checkbox" name="contact_consent"
                       value="1" required>
                <span>I agree to be contacted about this support offer.</span>
            </label>

            <button type="submit" class="pl-btn pl-btn-primary pl-btn-full">
                Submit Offer
                <i class="fa-solid fa-arrow-right"></i>
            </button>

            <p class="pl-form-note">
                Your offer should be processed securely. Do not include
                bank passwords, OTPs or other sensitive credentials.
            </p>
        </form>
    </div>
</div>

<!-- Send Message Modal -->
<div class="pl-modal" id="messageModal" aria-hidden="true">
    <div class="pl-modal-overlay" data-close-modal></div>

    <div class="pl-modal-dialog" role="dialog"
         aria-modal="true" aria-labelledby="messageModalTitle">

        <div class="pl-modal-header">
            <div>
                <span class="pl-eyebrow pl-eyebrow-dark">CONNECT &amp; HELP</span>
                <h2 id="messageModalTitle">Send a Message</h2>
                <p>Send a message about this support request.</p>
            </div>
            <button type="button" class="pl-modal-close" data-close-modal
                    aria-label="Close modal">&times;</button>
        </div>

        <form id="messageForm" action="submit-support-message.php" method="POST">
            <input type="hidden" name="request_id"
                   value="<?php echo (int) $requestId; ?>">

            <div class="pl-form-group">
                <label for="messageName">Your Name</label>
                <input type="text" id="messageName" name="sender_name" value="<?php echo h($webUser['name'] ?? ''); ?>"
                       maxlength="100" required placeholder="Your name">
            </div>

            <div class="pl-form-group">
                <label for="messageEmail">Email Address</label>
                <input type="email" id="messageEmail" name="sender_email" value="<?php echo h($webUser['email'] ?? ''); ?>"
                       maxlength="254" required placeholder="Your email">
            </div>

            <div class="pl-form-group">
                <label for="messageContent">Your Message</label>
                <textarea id="messageContent" name="message"
                          rows="5" maxlength="2000" required
                          placeholder="Write your message here..."></textarea>
            </div>

            <button type="submit" class="pl-btn pl-btn-primary pl-btn-full">
                <i class="fa-regular fa-paper-plane"></i>
                Send Message
            </button>

            <p class="pl-form-note">
                Your message is sent to the requester and the PeopleLink team.
            </p>
        </form>
    </div>
</div>

<!-- Toast -->
<div class="pl-toast" id="plToast" role="status" aria-live="polite">
    <i class="fa-solid fa-circle-check"></i>
    <span id="plToastMessage">Link copied successfully.</span>
</div>

<?php if ($sdOwn): ?>
<section class="pl-container" id="offers" style="margin:0 auto 40px">
  <div class="plv-card">
    <h2 style="margin:0 0 6px"><i class="fa-solid fa-handshake-angle"></i> Offers of help</h2>
    <p style="margin:0 0 14px">Members who offered help. The PeopleLink team may also contact you to connect.</p>
    <?php if (!$sdOffers): ?><p>No offers yet.</p><?php endif; ?>
    <?php foreach ($sdOffers as $o): ?>
    <div class="plv-enquiry"><div><strong><?php echo h($o['name']); ?></strong> <span class="plv-status is-approved"><?php echo h($o['offer_type'] ?: 'Help'); ?></span>
      <span class="plv-status <?php echo $o['status'] === 'connected' ? 'is-approved' : ($o['status'] === 'closed' ? 'is-closed' : 'is-pending'); ?>"><?php echo h(['offered' => 'New offer', 'connected' => 'Accepted', 'closed' => 'Declined / withdrawn'][$o['status']] ?? $o['status']); ?></span> <small><?php echo h(web_ago($o['created_at'])); ?></small></div>
      <?php if ($o['status'] === 'offered' && $sdOpen): ?><div style="display:flex;gap:8px;margin:8px 0"><button type="button" class="pl-btn pl-btn-primary" data-offer-respond="accept" data-offer="<?php echo (int)$o['id']; ?>"><i class="fa-solid fa-check"></i> Accept help</button><button type="button" class="pl-btn" data-offer-respond="decline" data-offer="<?php echo (int)$o['id']; ?>"><i class="fa-solid fa-xmark"></i> Decline</button></div><?php endif; ?>
      <?php if ($o['message']): ?><p style="margin:6px 0;white-space:pre-line"><?php echo h($o['message']); ?></p><?php endif; ?>
      <div style="display:flex;gap:14px;flex-wrap:wrap"><?php if ($o['phone']): ?><a href="tel:<?php echo h($o['phone']); ?>"><i class="fa-solid fa-phone"></i> <?php echo h($o['phone']); ?></a><?php endif; ?><?php if ($o['email']): ?><a href="mailto:<?php echo h($o['email']); ?>"><i class="fa-regular fa-envelope"></i> <?php echo h($o['email']); ?></a><?php endif; ?></div></div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<script>
(function () {
  var id = <?php echo $requestId; ?>;
  function open(m) { var el = document.getElementById(m); if (el) { el.classList.add('is-open', 'active', 'open'); el.setAttribute('aria-hidden', 'false'); el.style.display = 'flex'; document.body.style.overflow = 'hidden'; } }
  function close(el) { el.classList.remove('is-open', 'active', 'open'); el.setAttribute('aria-hidden', 'true'); el.style.display = ''; document.body.style.overflow = ''; }
  ['openHelpModal', 'sidebarOfferHelp'].forEach(function (b) { var x = document.getElementById(b); if (x) x.addEventListener('click', function () { open('helpModal'); }); });
  var om = document.getElementById('openMessageModal'); if (om) om.addEventListener('click', function () { open('messageModal'); });
  document.querySelectorAll('[data-close-modal]').forEach(function (x) { x.addEventListener('click', function () { close(x.closest('.pl-modal')); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') document.querySelectorAll('.pl-modal[aria-hidden="false"]').forEach(close); });
  var ht = document.getElementById('helpType'), ag = document.getElementById('amountGroup');
  if (ht && ag) ht.addEventListener('change', function () { ag.hidden = ht.value !== 'financial'; });
  var types = { financial: 'Financial', materials: 'Material / Supplies', services: 'Guidance', volunteer: 'Volunteer', other: 'Other' };
  function send(form, data) {
    var btn = form.querySelector('button[type="submit"]'); if (btn) btn.disabled = true;
    PL.post('support_offer_help', data).then(function (r) {
      if (btn) btn.disabled = false;
      PL.toast(r.error || r.message, !!r.error);
      if (!r.error) { close(form.closest('.pl-modal')); setTimeout(function () { location.reload(); }, 1400); }
    });
  }
  var hf = document.getElementById('helpForm');
  if (hf) hf.addEventListener('submit', function (e) {
    e.preventDefault(); if (!hf.reportValidity()) return;
    var amt = (document.getElementById('contributionAmount') || {}).value;
    send(hf, { request_id: id, offer_type: types[ht.value] || 'Other', name: hf.support_name.value, email: hf.support_email.value,
      message: (amt && ht.value === 'financial' ? 'Offering ₹' + amt + '. ' : '') + hf.message.value });
  });
  var mf = document.getElementById('messageForm');
  if (mf) mf.addEventListener('submit', function (e) {
    e.preventDefault(); if (!mf.reportValidity()) return;
    send(mf, { request_id: id, offer_type: 'Other', name: mf.sender_name.value, email: mf.sender_email.value, message: mf.message.value });
  });
  var cb = document.getElementById('sdCloseBtn');
  if (cb) cb.addEventListener('click', function () {
    if (!confirm('Close this request? Members will no longer be able to offer help.')) return;
    PL.post('support_close', { id: id }).then(function (r) { PL.toast(r.error || r.message, !!r.error); if (!r.error) setTimeout(function () { location.reload(); }, 1000); });
  });
  var rb = document.getElementById('sdResolvedBtn');
  if (rb) rb.addEventListener('click', function () {
    if (!confirm('Mark this request as support received? It will be shown as completed.')) return;
    PL.post('support_close', { id: id, resolved: 1 }).then(function (r) { PL.toast(r.error || r.message, !!r.error); if (!r.error) setTimeout(function () { location.reload(); }, 1000); });
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-offer-respond],[data-offer-withdraw]'); if (!b) return;
    var w = b.hasAttribute('data-offer-withdraw');
    if (w && !confirm('Withdraw your offer of help?')) return;
    if (!w && b.dataset.offerRespond === 'decline' && !confirm('Decline this offer?')) return;
    b.disabled = true;
    PL.post(w ? 'support_offer_withdraw' : 'support_offer_respond', w ? { offer_id: b.dataset.offerWithdraw } : { offer_id: b.dataset.offer, do: b.dataset.offerRespond }).then(function (r) {
      PL.toast(r.error || r.message, !!r.error); if (r.error) b.disabled = false; else setTimeout(function () { location.reload(); }, 900);
    });
  });
  var sh = function () { if (navigator.share) navigator.share({ title: document.title, url: location.href }).catch(function () {}); else if (navigator.clipboard) navigator.clipboard.writeText(location.href).then(function () { PL.toast('Link copied.'); }); };
  ['shareRequest', 'sidebarShare'].forEach(function (b) { var x = document.getElementById(b); if (x) x.addEventListener('click', sh); });
})();
</script>
<?php include 'footer.php'; ?>

 