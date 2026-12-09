<?php
// Main admin dashboard for the selected community: totals + everything waiting for approval.
require __DIR__ . '/_boot.php';

$users = scalar('SELECT COUNT(*) FROM users WHERE community_id=?', [$cid]);
$revenue = scalar("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE status='paid' AND community_id=?", [$cid])
    + scalar("SELECT COALESCE(SUM(amount),0) FROM matrimony_payments WHERE status='paid' AND community_id=?", [$cid]);
$queue = [['Matrimony profiles', scalar("SELECT COUNT(*) FROM matrimony_profiles WHERE community_id=? AND status='pending'", [$cid]), '../matrimony/profiles.php?status=pending', 'fa-heart'],
    ['Matrimony photos', scalar("SELECT COUNT(*) FROM matrimony_photos ph JOIN matrimony_profiles p ON p.id=ph.profile_id WHERE p.community_id=? AND ph.status='pending'", [$cid]), '../matrimony/photo-approval.php', 'fa-image']];
foreach (['member' => 'members', 'family_member' => 'family members', 'family_tree' => 'family trees', 'tree_relation' => 'family tree relations', 'mp_listing' => 'marketplace listings',
    'directory' => 'directory profiles', 'job' => 'jobs', 'event' => 'events', 'ad' => 'advertisements', 'support' => 'support requests'] as $k => $l) {
    $E = pl_entity($k);
    $queue[] = [ucfirst($l), pl_count($k, $cid, "t.{$E['status_col']}='pending'"), "manage.php?e=$k&status=pending", $E['icon']];
}
$queue[] = ['Reported content', scalar("SELECT COUNT(*) FROM content_reports WHERE status IN ('submitted','under_review') AND (community_id=? OR community_id IS NULL)", [$cid]), 'abuse-reports.php', 'fa-flag'];
$queue[] = ['Account delete requests', scalar("SELECT COUNT(*) FROM users WHERE delete_requested_at IS NOT NULL AND status<>'deleted' AND community_id=?", [$cid]), 'users.php?status=delete_requests', 'fa-user-xmark'];
// only queues this admin may open
$queue = array_values(array_filter($queue, fn($q) => pl_admin_can(pl_admin_area(str_starts_with($q[2], '../') ? substr($q[2], 3) : 'admin/' . $q[2]), 'view', $user)));
$waiting = array_sum(array_column($queue, 1));
$log = rows('SELECT a.*, u.name uname FROM audit_log a LEFT JOIN users u ON u.id=a.user_id WHERE a.community_id=? OR a.community_id IS NULL ORDER BY a.id DESC LIMIT 8', [$cid]);

render_header('Dashboard', 'auto', $user, $comm);
// the whole platform, for admins who are not limited to some communities
if (!pl_admin_communities($user)) { $P = pl_admin_dashboard(); ?>
<div class="card anim"><div class="card-h"><h3>Whole platform</h3><a class="btn btn-line btn-sm" href="analytics.php"><?= icon('fa-chart-simple') ?> Analytics</a></div></div>
<?php echo pl_stat_cards([['Total users', $P['total_users'], 'fa-users'], ['Active users', $P['active_users'], 'fa-user-check'], ['Communities', $P['communities'], 'fa-people-group'],
        ['Matrimony profiles', $P['matrimony_profiles'], 'fa-heart'], ['Jobs', $P['jobs'], 'fa-briefcase'], ['Marketplace listings', $P['marketplace_listings'], 'fa-store']]);
    echo pl_stat_cards([['Directory listings', $P['directory_listings'], 'fa-address-book'], ['Events', $P['events'], 'fa-calendar'], ['Support requests', $P['support_requests'], 'fa-hand-holding-heart'],
        ['Payments', $P['payments'], 'fa-receipt'], ['Pending approvals', $P['pending_approvals'], 'fa-hourglass-half'], ['Reported content', $P['reported_content'], 'fa-flag']]); ?>
<div class="card anim"><div class="card-h"><h3><?= e($comm['name']) ?></h3></div></div>
<?php }
echo pl_stat_cards([
    ['Users in community', $users, 'fa-users'],
    ['Waiting for approval', $waiting, 'fa-hourglass-half'],
    ['Upcoming events', pl_count('event', $cid, "t.status='approved' AND t.event_date>=CURDATE()"), 'fa-calendar-check'],
    ['Revenue (paid)', [$revenue, '₹'], 'fa-indian-rupee-sign'],
]);
echo pl_stat_cards([
    ['Members', pl_count('member', $cid), 'fa-id-card'],
    ['Active listings', pl_count('mp_listing', $cid, "t.status='approved' AND t.is_active=1"), 'fa-store'],
    ['Directory profiles', pl_count('directory', $cid, "t.status='approved'"), 'fa-address-book'],
    ['Open support requests', pl_count('support', $cid, "t.status IN ('pending','approved','in_progress')"), 'fa-hand-holding-heart'],
]); ?>
<div class="grid2 anim">
  <div class="card"><div class="card-h"><h3>Approval queue</h3></div>
    <div class="tw"><table class="rt"><thead><tr><th>Module</th><th>Pending</th><th></th></tr></thead><tbody>
    <?php foreach ($queue as [$l, $n, $href, $ic]): ?><tr><td data-label="Module"><?= icon($ic) ?> <?= e($l) ?></td><td data-label="Pending"><?= $n ? '<span class="badge b-pending">' . (int)$n . '</span>' : '<span class="muted">0</span>' ?></td>
      <td><a class="btn btn-sm btn-line" href="<?= e($href) ?>">Open <?= icon('fa-arrow-right') ?></a></td></tr><?php endforeach; ?></tbody></table></div></div>
  <div class="card"><div class="card-h"><h3>Recent admin activity</h3><a class="btn btn-line btn-sm" href="audit-log.php">Audit log</a></div>
    <?php if (!$log): ?><div class="empty"><?= icon('fa-clock-rotate-left', 'big') ?>No activity yet.</div><?php else: foreach ($log as $l): $LE = $l['entity'] ? pl_entity($l['entity']) : null; ?>
      <div class="note"><div class="note-i"><?= icon($LE['icon'] ?? 'fa-clock-rotate-left') ?></div><div class="note-b"><b><?= e(pl_status_label(str_replace(':', ' → ', $l['action']))) ?> <?= $LE ? '· ' . e($LE['label']) . ' #' . (int)$l['entity_id'] : '' ?></b>
        <div><?= e($l['uname'] ?? 'System') ?><?= $l['details'] && $l['details'][0] !== '[' ? ' — ' . e(mb_strimwidth($l['details'], 0, 80, '…')) : '' ?></div><small class="muted"><?= e(date('d M Y, H:i', strtotime($l['created_at']))) ?></small></div></div>
    <?php endforeach; endif; ?></div>
</div>
<?php render_footer();
