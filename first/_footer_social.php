<?php
// Social links in every footer. The addresses are set in Admin > Contact Enquiries > Contact page details.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
if (!function_exists('pl_contact_info')) require_once dirname(__DIR__) . '/matrimoney/includes/bridge.php';
$plSocial = pl_contact_info()['social'];
if ($plSocial): ?>
<div class="pl-footer-social">
    <?php foreach ($plSocial as $plS): ?><a href="<?= htmlspecialchars($plS['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="<?= htmlspecialchars($plS['label'], ENT_QUOTES, 'UTF-8') ?>"><i class="fa-brands <?= htmlspecialchars($plS['icon'], ENT_QUOTES, 'UTF-8') ?>"></i></a>
    <?php endforeach; ?>
</div>
<?php endif;
