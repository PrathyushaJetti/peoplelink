<?php
// Contact Us: the company details shown on the page and in every footer, and the enquiries visitors send.
// Page: first/contact.php. Admin: admin/contact.php. App: contact_info / contact_submit.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

pl_need_table('contact_messages', "CREATE TABLE IF NOT EXISTS contact_messages (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, community_id INT NULL,
    name VARCHAR(100) NOT NULL, phone VARCHAR(20) NOT NULL, email VARCHAR(160) NOT NULL, subject VARCHAR(160) NOT NULL, message TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'new', admin_notes TEXT NULL, reply TEXT NULL, replied_at DATETIME NULL, replied_by INT NULL,
    mail_status VARCHAR(12) NULL, mail_error VARCHAR(255) NULL, ip VARCHAR(45) NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NULL,
    KEY idx_status (status, id), KEY idx_email (email), KEY idx_ip (ip, created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

const PL_CONTACT_STATUS = ['new' => 'New', 'in_progress' => 'In progress', 'replied' => 'Replied', 'closed' => 'Closed'];
const PL_CONTACT_SOCIAL = ['facebook' => ['Facebook', 'fa-facebook-f'], 'instagram' => ['Instagram', 'fa-instagram'], 'linkedin' => ['LinkedIn', 'fa-linkedin-in'],
    'youtube' => ['YouTube', 'fa-youtube'], 'x' => ['X', 'fa-x-twitter'], 'whatsapp' => ['WhatsApp', 'fa-whatsapp']];

// saved from Admin > Contact Enquiries > Contact page details ('contact' keeps them off the General Settings page)
$GLOBALS['PL_SETTINGS'] += [
    'contact_company' => ['Company name', 'PeopleLink Technologies Private Limited', 'text', 'contact'],
    'contact_address' => ['Office address', '', 'text', 'contact'],
    'contact_hours' => ['Working hours', '', 'text', 'contact'],
    'contact_map' => ['Place shown on the map', '', 'text', 'contact'],
    'contact_notify_email' => ['Send new enquiries to', '', 'text', 'contact'],
];
foreach (PL_CONTACT_SOCIAL as $k => $s) $GLOBALS['PL_SETTINGS']['social_' . $k] = [$s[0], '', 'text', 'contact'];

function pl_contact_email(): string { return trim((string)pl_setting('support_email')) ?: 'info@peoplelinktech.com'; }

/* details for the page, the footers and the app; anything the admin has not filled in stays empty */
function pl_contact_info(): array {
    static $c = null;
    if ($c !== null) return $c;
    $s = fn($k) => trim((string)pl_setting($k));
    $address = $s('contact_address'); $map = $s('contact_map'); $phone = $s('support_mobile');
    $place = $map !== '' && !str_starts_with($map, 'https://') ? $map : ($address !== '' ? preg_replace('/\s*\n\s*/', ', ', $address) : 'India');
    $social = [];
    foreach (PL_CONTACT_SOCIAL as $k => [$label, $icon]) {
        $v = $s('social_' . $k);
        if ($k === 'whatsapp' && $v !== '' && !str_starts_with($v, 'http')) $v = 'https://wa.me/' . preg_replace('/^0?(\d{10})$/', '91$1', preg_replace('/\D/', '', $v));
        if ($v !== '') $social[] = ['key' => $k, 'label' => $label, 'icon' => $icon, 'url' => $v];
    }
    return $c = ['company' => $s('contact_company') ?: 'PeopleLink Technologies Private Limited', 'address' => $address, 'phone' => $phone,
        'phone_link' => $phone !== '' ? 'tel:' . preg_replace('/[^\d+]/', '', $phone) : '', 'email' => pl_contact_email(), 'hours' => $s('contact_hours'),
        'map_embed' => str_starts_with($map, 'https://www.google.com/maps/embed') ? $map : 'https://www.google.com/maps?q=' . rawurlencode($place) . '&z=' . ($place === 'India' ? 4 : 15) . '&output=embed',
        'map_link' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($place), 'social' => $social];
}

/* [clean values, field => what is wrong] */
function pl_contact_check(array $in): array {
    $s = fn($k) => trim(is_string($in[$k] ?? null) ? $in[$k] : '');
    $c = ['name' => preg_replace('/\s+/', ' ', $s('name')), 'phone' => preg_replace('/[\s().-]/', '', $s('phone')), 'email' => strtolower($s('email')),
        'subject' => preg_replace('/\s+/', ' ', $s('subject')), 'message' => str_replace("\r\n", "\n", $s('message'))];
    $e = [];
    if (mb_strlen($c['name']) < 2) $e['name'] = 'Enter your name.';
    elseif (mb_strlen($c['name']) > 100 || !preg_match("/^[\p{L}\p{M}][\p{L}\p{M} .'’-]*$/u", $c['name'])) $e['name'] = 'Use letters only in the name.';
    if ($c['phone'] === '') $e['phone'] = 'Enter your mobile number.';
    elseif (!preg_match('/^(\+91|0)?[6-9]\d{9}$/', $c['phone']) && !preg_match('/^\+(?!91)[1-9]\d{7,14}$/', $c['phone'])) $e['phone'] = 'Enter a 10-digit mobile number, or start with + and the country code.';
    if ($c['email'] === '') $e['email'] = 'Enter your email address.';
    elseif (strlen($c['email']) > 160 || !filter_var($c['email'], FILTER_VALIDATE_EMAIL)) $e['email'] = 'Enter a valid email address, like name@example.com.';
    if (mb_strlen($c['subject']) < 3) $e['subject'] = 'Enter a subject.';
    elseif (mb_strlen($c['subject']) > 150) $e['subject'] = 'Keep the subject under 150 characters.';
    if (mb_strlen($c['message']) < 10) $e['message'] = 'Write your message (at least 10 characters).';
    elseif (mb_strlen($c['message']) > 3000) $e['message'] = 'Keep the message under 3,000 characters.';
    return [$c, $e];
}

function pl_contact_ref(int $id): string { return sprintf('PLC-%05d', $id); }

function pl_contact_submit(array $in, ?array $user, int $cid): array {
    $thanks = 'Thank you. We have received your enquiry and will reply to you by email or phone.';
    if (trim((string)($in['website'] ?? '')) !== '') return ['success' => true, 'message' => $thanks]; // hidden field, only bots fill it
    [$c, $err] = pl_contact_check($in);
    if ($err) return ['error' => reset($err), 'errors' => $err, 'code' => 'VALIDATION_ERROR'];
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $same = rows('SELECT id FROM contact_messages WHERE email=? AND subject=? AND message=? AND created_at > NOW() - INTERVAL 1 DAY LIMIT 1', [$c['email'], $c['subject'], $c['message']])[0] ?? null;
    if ($same) return ['success' => true, 'message' => $thanks, 'reference' => pl_contact_ref((int)$same['id'])];
    if ((int)scalar('SELECT COUNT(*) FROM contact_messages WHERE (ip=? OR email=?) AND created_at > NOW() - INTERVAL 1 HOUR', [$ip, $c['email']]) >= 6)
        return ['error' => 'You have sent several enquiries in the last hour. Please try again later, or email us at ' . pl_contact_email() . '.', 'code' => 'RATE_LIMITED'];
    db()->prepare('INSERT INTO contact_messages (user_id, community_id, name, phone, email, subject, message, ip) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$user ? (int)$user['id'] : null, $user && $cid ? $cid : null, $c['name'], $c['phone'], $c['email'], $c['subject'], $c['message'], $ip]);
    $id = (int)db()->lastInsertId();
    admin_notify('enquiry', 'New contact enquiry', $c['name'] . ': ' . $c['subject'], 'admin/contact.php?id=' . $id, null, 'contact', $id);
    pl_after_response(fn() => pl_contact_mail($id));
    return ['success' => true, 'message' => $thanks, 'reference' => pl_contact_ref($id)];
}

/* the enquiry to the office, and a short confirmation to the sender (without their text, so the form cannot be used to send spam) */
function pl_contact_mail(int $id): string {
    $m = rows('SELECT m.*, c.name community FROM contact_messages m LEFT JOIN communities c ON c.id=m.community_id WHERE m.id=?', [$id])[0] ?? null;
    if (!$m) return 'Enquiry not found.';
    $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); $ref = pl_contact_ref($id);
    $p = 'style="margin:0 0 10px;color:#3a4d61;font-size:15px;line-height:1.6"';
    $err = pl_mail_html(trim((string)pl_setting('contact_notify_email')) ?: pl_contact_email(), '', "New enquiry $ref: " . $m['subject'],
        pl_email_shell('New enquiry: ' . $m['subject'], "<p $p>" . $h($m['name']) . ' sent an enquiry from the Contact Us page. Reply to this email to answer them.</p>'
            . pl_email_rows(['Reference' => $ref, 'Name' => $m['name'], 'Mobile' => $m['phone'], 'Email' => $m['email'], 'Community' => $m['community'], 'Received' => date('d M Y, g:i A', strtotime($m['created_at']))])
            . '<div style="padding:14px 16px;background:#f3f8fd;border-left:4px solid #1261a8;border-radius:6px;color:#26415c;font-size:14px;line-height:1.6">' . nl2br($h($m['message'])) . '</div>'
            . pl_email_button(DASHBOARD_URL . 'admin/contact.php?id=' . $id, 'Open in the admin panel'), 'Sent automatically by the PeopleLink Communities website.', 'Contact us'), [], $m['email']);
    db()->prepare('UPDATE contact_messages SET mail_status=?, mail_error=? WHERE id=?')->execute([$err === '' ? 'sent' : 'failed', $err === '' ? null : mb_substr($err, 0, 255), $id]);
    pl_mail_html($m['email'], $m['name'], "We received your enquiry ($ref)",
        pl_email_shell('We received your enquiry', "<p $p>Dear " . $h($m['name']) . ",</p><p $p>Thank you for contacting PeopleLink Communities. Your reference number is <b>$ref</b>. Our team will read your message and reply to you.</p>",
            'You received this email because this address was entered on the Contact Us page. If that was not you, please ignore it.', 'Contact us'), [], pl_contact_email());
    return $err;
}

/* admin reply by email */
function pl_contact_reply(array $m, string $text, array $admin): string {
    $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); $ref = pl_contact_ref((int)$m['id']);
    $p = 'style="margin:0 0 14px;color:#3a4d61;font-size:15px;line-height:1.6"';
    $err = pl_mail_html($m['email'], $m['name'], 'Re: ' . $m['subject'] . " ($ref)",
        pl_email_shell('Reply to your enquiry', "<p $p>Dear " . $h($m['name']) . ",</p><p $p>" . nl2br($h($text)) . '</p>'
            . '<div style="padding:12px 16px;background:#f3f8fd;border-left:4px solid #cbdcec;border-radius:6px;color:#5b6b7b;font-size:13px;line-height:1.6"><b>Your message</b><br>' . nl2br($h($m['message'])) . '</div>',
            'Reference ' . $ref . '. You can reply to this email.', 'Contact us'), [], pl_contact_email());
    if ($err === '') db()->prepare("UPDATE contact_messages SET reply=?, replied_at=NOW(), replied_by=?, status='replied', updated_at=NOW() WHERE id=?")->execute([$text, (int)$admin['id'], (int)$m['id']]);
    return $err;
}
