<?php
// Inside of the "Communities" dropdown in every site header.
// A logged-in member sees only their own community; visitors and admins see the community list.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
require_once __DIR__ . '/_member_comm.php';
$plCmOwn = pl_member_comm();
$plCmE = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
if ($plCmOwn):
    $plCmQ = '?c=' . urlencode($plCmOwn['slug']); ?>
                        <div class="pl-dropdown-title">
                            <strong>MY COMMUNITY</strong>
                            <span><?= $plCmE($plCmOwn['name']) ?></span>
                        </div>
                        <a href="/peoplelink/first/community-home.php<?= $plCmQ ?>"><?= pl_comm_icon($plCmOwn, 'inline') ?> <?= $plCmE($plCmOwn['name']) ?> Home</a>
                        <a href="/peoplelink/first/community-page.php<?= $plCmQ ?>"><i class="fa-solid fa-circle-info"></i> About <?= $plCmE($plCmOwn['name']) ?></a>
                        <a href="/peoplelink/module-4/Frontend/pages/index.php<?= $plCmQ ?>"><i class="fa-solid fa-heart"></i> <?= $plCmE($plCmOwn['name']) ?> Matrimony</a>
                        <a href="/peoplelink/first/m-f-registration/community-members.php"><i class="fa-solid fa-users"></i> Find <?= $plCmE($plCmOwn['name']) ?> Members</a>
<?php else: ?>
                        <div class="pl-dropdown-title">
                            <strong>OUR COMMUNITIES</strong>
                            <span>Choose your community</span>
                        </div>
                        <a href="/peoplelink/first/community-page.php?c=aryavysya"><?= pl_comm_icon(['slug' => 'aryavysya', 'name' => 'Arya Vysya'], 'inline') ?> Arya Vysya</a>
                        <a href="/peoplelink/first/community-page.php?c=reddy"><?= pl_comm_icon(['slug' => 'reddy', 'name' => 'Reddy'], 'inline') ?> Reddy</a>
                        <a href="/peoplelink/first/community-page.php?c=kamma"><?= pl_comm_icon(['slug' => 'kamma', 'name' => 'Kamma'], 'inline') ?> Kamma</a>
                        <a href="/peoplelink/first/community-page.php?c=kapu"><?= pl_comm_icon(['slug' => 'kapu', 'name' => 'Kapu'], 'inline') ?> Kapu</a>
                        <a href="/peoplelink/first/community-page.php?c=banjara"><?= pl_comm_icon(['slug' => 'banjara', 'name' => 'Banjara'], 'inline') ?> Banjara</a>
                        <a href="/peoplelink/first/community-page.php" class="pl-dropdown-all">View All Communities <i class="fa-solid fa-arrow-right"></i></a>
<?php endif; ?>
<script src="/peoplelink/first/js/pl-master.js?v=3" defer></script><?php /* master data suggestions on every form (State, District, City, Qualification, Occupation ...) */ ?>
