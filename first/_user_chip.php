<?php if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; } // include only
// Account link of every header: the member's photo (or initials) and name
require_once __DIR__ . '/../matrimoney/includes/profile.php';
$ucRow = null;
try { $ucQ = db()->prepare('SELECT name, photo FROM users WHERE id=?'); $ucQ->execute([(int)($_SESSION['uid'] ?? 0)]); $ucRow = $ucQ->fetch(PDO::FETCH_ASSOC) ?: null; } catch (Throwable $e) {}
$ucName = ($ucRow['name'] ?? '') ?: 'My Account';
?>
                <a href="/peoplelink/first/profile/my-profile.php" class="pl-login pl-login-user" title="My profile" aria-label="My profile: <?= htmlspecialchars($ucName, ENT_QUOTES, 'UTF-8') ?>">
                    <?= pl_avatar($ucRow['photo'] ?? null, $ucName, 'pl-ava-me') ?> <span class="pl-login-text"><?= htmlspecialchars($ucName, ENT_QUOTES, 'UTF-8') ?></span>
                </a>
