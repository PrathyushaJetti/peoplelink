<?php
// Branded emails: one HTML layout and one sender used by every automatic email. Loaded from bridge.php.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

/* Run something after the page has been delivered, so visitors do not wait for the mail server. */
function pl_after_response(callable $fn): void {
    register_shutdown_function(function () use ($fn) {
        ignore_user_abort(true);
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
        elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
        try { $fn(); } catch (Throwable $e) { error_log('PL after response: ' . $e->getMessage()); }
    });
}

/* PeopleLink Communities email layout. $side = small text at the top right, $footer = ready-made HTML. */
function pl_email_shell(string $title, string $inner, string $footer, string $side = ''): string {
    $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $h($title) . '</title></head>
<body style="margin:0;padding:0;background:#eef3f8;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef3f8"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 4px 18px rgba(7,59,112,.08)">
<tr><td style="background:#073b70;background:linear-gradient(135deg,#073b70,#1261a8);padding:22px 28px">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
    <td style="vertical-align:middle"><img src="' . $h(function_exists('pl_logo_url') ? pl_logo_url() : LOGO_URL) . '" alt="PeopleLink Communities" height="46" style="display:block;height:46px;border-radius:8px;background:#ffffff;padding:3px"></td>
    <td align="right" style="vertical-align:middle;color:#cfe3f7;font-size:12px;letter-spacing:.06em;text-transform:uppercase">' . $side . '</td>
  </tr></table></td></tr>
<tr><td style="padding:28px 28px 8px">
  <h1 style="margin:0 0 14px;font-size:22px;line-height:1.3;color:#073b70">' . $h($title) . '</h1>' . $inner . '
</td></tr>
<tr><td style="padding:18px 28px 24px;color:#3a4d61;font-size:14px">With best wishes,<br><b style="color:#073b70">PeopleLink Communities</b></td></tr>
<tr><td style="background:#f5f8fb;border-top:1px solid #e3ebf3;padding:18px 28px;color:#7b8fa1;font-size:12px;line-height:1.6">' . $footer . '</td></tr>
</table></td></tr></table></body></html>';
}

function pl_email_rows(array $rows): string {
    $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); $out = '';
    foreach ($rows as $k => $v) if (trim((string)$v) !== '')
        $out .= '<tr><td style="padding:7px 12px;color:#5b6b7b;font-size:13px;width:38%;border-bottom:1px solid #edf2f7">' . $h($k) . '</td><td style="padding:7px 12px;color:#0f2742;font-size:14px;font-weight:600;border-bottom:1px solid #edf2f7">' . $h($v) . '</td></tr>';
    return $out ? '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e3ebf3;border-radius:10px;border-collapse:separate;margin:18px 0;overflow:hidden">' . $out . '</table>' : '';
}

function pl_email_button(string $url, string $label): string {
    $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    return '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:22px 0 6px"><tr><td style="border-radius:8px;background:#e8572a"><a href="' . $h($url) . '" style="display:inline-block;padding:12px 24px;color:#ffffff;font-size:15px;font-weight:700;text-decoration:none">' . $h($label) . '</a></td></tr></table>';
}

/* One HTML email with a plain-text part. Returns '' when the mail server accepted it, else the error. */
function pl_mail_html(string $to, string $toName, string $subject, string $html, array $headers = [], ?string $replyTo = null): string {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return 'The email address is not valid.';
    $from = 'no-reply@' . BASE_DOMAIN;
    $replyTo = $replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL) ? $replyTo : $from;
    $b = 'plb' . bin2hex(random_bytes(8));
    $text = preg_replace(['#<(style|head)[^>]*>.*?</\1>#is', '#</td>\s*<td[^>]*>#i', '#<a href="([^"]*)"[^>]*>(.*?)</a>#is', '#<br\s*/?>|</(p|tr|h1|h2|div)>#i'], ['', ': ', '$2: $1', "\n"], $html);
    $text = ltrim(trim(html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8')), ': ');
    $text = preg_replace("/\n[ \t]+/", "\n", preg_replace("/\n{3,}/", "\n\n", $text));
    $head = implode("\r\n", array_merge(['From: =?UTF-8?B?' . base64_encode('PeopleLink Communities') . "?= <$from>", "Reply-To: $replyTo", 'MIME-Version: 1.0',
        "Content-Type: multipart/alternative; boundary=\"$b\""], $headers, ['X-Auto-Response-Suppress: All', 'Auto-Submitted: auto-generated']));
    $body = "--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text))
        . "--$b\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "--$b--\r\n";
    error_clear_last();
    $ok = @mail($toName !== '' ? '=?UTF-8?B?' . base64_encode($toName) . '?= <' . $to . '>' : $to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $head, '-f' . $from);
    if ($ok) return '';
    return trim(html_entity_decode(strip_tags((string)(error_get_last()['message'] ?? '')), ENT_QUOTES, 'UTF-8')) ?: 'The mail server did not accept the email.';
}
