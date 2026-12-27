<?php
// Sends queued matrimony emails. Emails are also sent automatically after each page that queues them;
// this is the backup for a cPanel cron job (every 5 minutes):
//   php /home/<account>/public_html/peoplelink/matrimoney/cron-mat-email.php
// or by URL: cron-mat-email.php?key=<key shown in Admin > Matrimony > Email Logs>
require_once __DIR__ . '/includes/bridge.php';
if (PHP_SAPI !== 'cli' && !hash_equals(substr(hash_hmac('sha256', 'cron', pl_mat_email_secret()), 0, 24), (string)($_GET['key'] ?? ''))) { http_response_code(403); exit('Forbidden'); }
header('Content-Type: text/plain');
$r = pl_mat_email_process(100);
pl_ads_daily(); // advertisement expiry reminders
echo 'sent ' . $r['sent'] . ', failed ' . $r['failed'] . "\n";
