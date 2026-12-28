<?php
// "Get In Touch" in every footer: the same details as the Contact Us page.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
if (!function_exists('pl_contact_info')) require_once dirname(__DIR__) . '/matrimoney/includes/bridge.php';
$plC = pl_contact_info(); $plCh = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>
<div class="pl-footer-contact">
    <h3>Get In Touch</h3>
    <a href="/peoplelink/first/contact.php" class="pl-contact-item">
        <div class="pl-contact-icon"><i class="fa-solid fa-location-dot"></i></div>
        <div><span>Location</span><strong><?= $plC['address'] !== '' ? nl2br($plCh($plC['address'])) : 'India' ?></strong></div>
    </a>
    <a href="mailto:<?= $plCh($plC['email']) ?>" class="pl-contact-item">
        <div class="pl-contact-icon"><i class="fa-solid fa-envelope"></i></div>
        <div><span>Email</span><strong><?= $plCh($plC['email']) ?></strong></div>
    </a>
    <?php if ($plC['phone'] !== ''): ?>
    <a href="<?= $plCh($plC['phone_link']) ?>" class="pl-contact-item">
        <div class="pl-contact-icon"><i class="fa-solid fa-phone"></i></div>
        <div><span>Phone</span><strong><?= $plCh($plC['phone']) ?></strong></div>
    </a>
    <?php endif; ?>
</div>
