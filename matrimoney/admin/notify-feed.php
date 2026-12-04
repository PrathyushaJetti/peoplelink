<?php
// Issue 21: the admin bell. Admins only (require_login sends members away).
//   GET  ?after=ID         -> {unread, items[latest 15], newest}   (polled every 20 seconds by assets/app.js)
//   GET  ?go=ID            -> marks it read and opens the record
//   POST action=read|unread&id=ID, action=read_all  (CSRF)
$GLOBALS['ROOT'] = '../';
require_once __DIR__ . '/../includes/auth.php'; require_once __DIR__ . '/../includes/layout.php';
[$user, $comm] = require_login();
$aid = (int)$user['id'];

if (isset($_GET['go'])) {
    $n = rows('SELECT url FROM admin_notifications WHERE id=?', [(int)$_GET['go']])[0] ?? null;
    if ($n) pl_an_mark($aid, (int)$_GET['go'], true);
    $url = (string)($n['url'] ?? '');
    // only our own admin pages (stored as relative paths)
    header('Location: ' . ($url !== '' && preg_match('#^(admin|matrimony)/[a-z0-9\-]+\.php(\?.*)?$#i', $url) ? '../' . $url : 'activity.php')); exit;
}

header('Content-Type: application/json'); header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('{"ok":false,"error":"Session expired. Reload the page."}'); }
    $act = $_POST['action'] ?? '';
    if ($act === 'read_all') pl_an_mark_all($aid);
    elseif (in_array($act, ['read', 'unread'], true)) pl_an_mark($aid, (int)($_POST['id'] ?? 0), $act === 'read');
}
session_write_close(); // polling must not block the admin's other tabs
$items = array_map('pl_an_out', pl_an_list($aid, [], 15));
echo json_encode(['ok' => true, 'unread' => pl_an_unread($aid), 'newest' => $items[0]['id'] ?? 0, 'items' => $items,
    'fresh' => isset($_GET['after']) ? array_values(array_filter($items, fn($i) => $i['id'] > (int)$_GET['after'] && !$i['read'])) : []]);
