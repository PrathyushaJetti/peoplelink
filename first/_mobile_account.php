<?php if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; } // include only
// Phone menu: the member's photo, name, community and logout. Visitors get Login and Join.
require_once __DIR__ . '/../matrimoney/config.php';
require_once __DIR__ . '/../matrimoney/includes/profile.php';
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
$maE = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); $maU = null;
if (!empty($_SESSION['uid'])) { try { $maQ = db()->prepare('SELECT u.name, u.photo, c.name AS community, c.slug FROM users u LEFT JOIN communities c ON c.id=u.community_id WHERE u.id=?'); $maQ->execute([(int)$_SESSION['uid']]); $maU = $maQ->fetch(PDO::FETCH_ASSOC) ?: null; } catch (Throwable $e) {} }
if ($maU): ?>
                    <div class="pl-ma-row">
                        <a href="/peoplelink/first/profile/my-profile.php" class="pl-ma-user"><?= pl_avatar($maU['photo'], $maU['name'], 'pl-ava-me') ?><span><b><?= $maE($maU['name']) ?></b><small>My profile</small></span></a>
                        <a href="/peoplelink/first/logout.php" class="pl-ma-out"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
                    </div>
                    <?php if ($maU['slug']): ?><a href="/peoplelink/first/community-home.php?c=<?= urlencode($maU['slug']) ?>" class="pl-mobile-community"><i class="fa-solid fa-users"></i> <?= $maE($maU['community']) ?></a>
                    <?php else: ?><a href="/peoplelink/first/community-page.php?join=1" class="pl-mobile-community"><i class="fa-solid fa-users"></i> Join the Community</a><?php endif; ?>
<?php else: ?>
                    <a href="/peoplelink/matrimoney/login.php" class="pl-mobile-community"><i class="fa-regular fa-user"></i> Login</a>
                    <a href="/peoplelink/first/community-page.php?join=1" class="pl-mobile-community"><i class="fa-solid fa-users"></i> Join the Community</a>
<?php endif; ?>
