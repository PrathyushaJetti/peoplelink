<?php
// Admin accounts, their role and communities, and what each role may do.
require __DIR__ . '/_boot.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $comms = implode(',', array_map('intval', (array)($_POST['communities'] ?? []))) ?: null;
    $role = isset(PL_ADMIN_ROLES[$_POST['admin_role'] ?? '']) ? $_POST['admin_role'] : 'moderator';
    if ($act === 'add') {
        $u = rows('SELECT * FROM users WHERE email=? OR phone=? OR id=?', [trim((string)($_POST['user'] ?? '')), trim((string)($_POST['user'] ?? '')), (int)($_POST['user'] ?? 0)])[0] ?? null;
        if (!$u) flash('No user with that email, mobile or ID.', 'error');
        elseif ($u['role'] === 'admin') flash($u['name'] . ' is already an admin.', 'error');
        else {
            db()->prepare("UPDATE users SET role='admin', admin_role=?, admin_communities=? WHERE id=?")->execute([$role, $comms, $u['id']]);
            pl_audit('admin:added', null, (int)$u['id'], $u['email'] . ' as ' . PL_ADMIN_ROLES[$role]);
            flash($u['name'] . ' is now a ' . PL_ADMIN_ROLES[$role] . '.');
        }
    } elseif ($act === 'edit_role' && $id) {
        if ($id === (int)$user['id'] && $role !== 'super_admin') flash('You cannot lower your own role.', 'error');
        else {
            $old = rows("SELECT admin_role FROM users WHERE id=? AND role='admin'", [$id])[0]['admin_role'] ?? null;
            db()->prepare("UPDATE users SET admin_role=?, admin_communities=? WHERE id=? AND role='admin'")->execute([$role, $role === 'super_admin' ? null : $comms, $id]);
            pl_audit('admin:role', null, $id, ($old ?: 'super_admin') . ' -> ' . $role);
            flash('Role saved');
        }
    } elseif ($act === 'remove_admin' && $id) {
        $supers = (int)scalar("SELECT COUNT(*) FROM users WHERE role='admin' AND (admin_role IS NULL OR admin_role='super_admin') AND id<>?", [$id]);
        if ($id === (int)$user['id']) flash('You cannot remove your own admin access.', 'error');
        elseif (!$supers) flash('Keep at least one Super Admin.', 'error');
        else {
            db()->prepare("UPDATE users SET role='member', admin_role=NULL, admin_communities=NULL WHERE id=? AND role='admin'")->execute([$id]);
            pl_revoke_all_sessions($id);
            pl_audit('admin:removed', null, $id);
            flash('Admin access removed. The account is a normal member now.');
        }
    } elseif ($act === 'perms') {
        $out = [];
        foreach (array_keys(PL_ADMIN_ROLES) as $r) {
            if ($r === 'super_admin') continue;
            foreach (array_keys(PL_ADMIN_AREAS) as $a) {
                if ($a === 'admins') continue; // only Super Admins manage admins
                $out[$r][$a] = array_values(array_intersect(array_keys(PL_ADMIN_PERMS), (array)($_POST['p'][$r][$a] ?? [])));
            }
        }
        pl_setting_set('admin_permissions', json_encode($out));
        pl_audit('admin:permissions', null, null, 'Role permissions updated');
        flash('Permissions saved');
    } elseif ($act === 'perms_reset') {
        db()->exec("DELETE FROM settings WHERE k='admin_permissions'");
        flash('Permissions reset to the defaults');
    }
    header('Location: admins.php' . (in_array($act, ['perms', 'perms_reset'], true) ? '?tab=perms' : '')); exit;
}

$tab = ($_GET['tab'] ?? '') === 'perms' ? 'perms' : 'admins';
$allComms = rows('SELECT id, name FROM communities WHERE is_active=1 ORDER BY sort_order, name');
$commSelect = function (string $sel) use ($allComms): string {
    $on = array_filter(explode(',', $sel));
    $h = '<select name="communities[]" multiple size="4" style="min-width:200px" title="Hold Ctrl to pick more than one">';
    foreach ($allComms as $c) $h .= '<option value="' . (int)$c['id'] . '"' . (in_array((string)$c['id'], $on, true) ? ' selected' : '') . '>' . e($c['name']) . '</option>';
    return $h . '</select>';
};
$roleSelect = function (string $sel): string {
    $h = '<select name="admin_role">';
    foreach (PL_ADMIN_ROLES as $k => $l) $h .= '<option value="' . $k . '"' . ($sel === $k ? ' selected' : '') . '>' . e($l) . '</option>';
    return $h . '</select>';
};
render_header('Admins & Roles', 'auto', $user, $comm); ?>
<div class="tabs anim"><a class="<?= $tab === 'admins' ? 'on' : '' ?>" href="admins.php">Admins</a><a class="<?= $tab === 'perms' ? 'on' : '' ?>" href="admins.php?tab=perms">Role permissions</a></div>
<?php if ($tab === 'perms'): $P = pl_admin_perms(); ?>
<div class="card anim"><div class="card-h"><div><h3>What each role can do</h3><small class="muted">Super Admin can do everything. Community-scoped roles only work inside the communities given to the admin.</small></div>
  <form method="post" class="inline" onsubmit="return confirm('Reset every role to the default permissions?')"><?= pl_csrf_field() ?><input type="hidden" name="action" value="perms_reset"><button class="btn btn-sm btn-line">Reset to defaults</button></form></div>
  <form method="post"><?= pl_csrf_field() ?><input type="hidden" name="action" value="perms">
  <?php foreach (PL_ADMIN_ROLES as $r => $rl): if ($r === 'super_admin') continue; ?>
    <h4 class="mt"><?= e($rl) ?></h4>
    <div class="tw"><table class="rt"><thead><tr><th>Area</th><?php foreach (PL_ADMIN_PERMS as $pl): ?><th><?= e($pl) ?></th><?php endforeach; ?></tr></thead><tbody>
    <?php foreach (PL_ADMIN_AREAS as $a => $al): if ($a === 'admins') continue; ?><tr><td data-label="Area"><?= e($al) ?></td>
      <?php foreach (PL_ADMIN_PERMS as $pk => $pl): ?><td data-label="<?= e($pl) ?>"><input type="checkbox" name="p[<?= $r ?>][<?= $a ?>][]" value="<?= $pk ?>" <?= in_array($pk, (array)($P[$r][$a] ?? []), true) ? 'checked' : '' ?> aria-label="<?= e("$rl $al $pl") ?>"></td><?php endforeach; ?></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endforeach; ?>
  <button class="btn btn-primary mt"><?= icon('fa-floppy-disk') ?> Save permissions</button></form></div>
<?php else: $admins = rows("SELECT id, name, email, phone, admin_role, admin_communities, last_login_at, status FROM users WHERE role='admin' ORDER BY name"); $names = pl_community_names(); ?>
<div class="card anim"><div class="card-h"><h3>Add an admin</h3></div>
  <form method="post" class="toolbar" style="flex-wrap:wrap;align-items:flex-start"><?= pl_csrf_field() ?><input type="hidden" name="action" value="add">
    <input class="grow" name="user" required placeholder="Existing user's email, mobile or ID"><?= $roleSelect('moderator') ?><?= $commSelect('') ?>
    <button class="btn btn-primary"><?= icon('fa-user-plus') ?> Make admin</button></form>
  <small class="muted">Pick communities for a Community Admin (or any role you want to limit); leave none picked for all communities.</small></div>
<div class="card anim"><div class="tw"><table class="rt"><thead><tr><th>Admin</th><th>Role</th><th>Communities</th><th>Last login</th><th></th></tr></thead><tbody>
  <?php foreach ($admins as $a): $r = isset(PL_ADMIN_ROLES[$a['admin_role'] ?? '']) ? $a['admin_role'] : 'super_admin'; ?><tr>
    <td data-label="Admin"><b><?= e($a['name']) ?></b><?= (int)$a['id'] === (int)$user['id'] ? ' <small>(you)</small>' : '' ?><br><small><?= e($a['email']) ?></small></td>
    <td data-label="Role" colspan="2"><form method="post" class="toolbar" style="flex-wrap:wrap;align-items:flex-start"><?= pl_csrf_field() ?><input type="hidden" name="action" value="edit_role"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
      <?= $roleSelect($r) ?><?= $commSelect((string)$a['admin_communities']) ?><button class="btn btn-sm btn-blue">Save</button></form>
      <small class="muted"><?= $a['admin_communities'] ? e(implode(', ', array_map(fn($i) => $names[(int)$i] ?? '#' . $i, explode(',', $a['admin_communities'])))) : 'All communities' ?></small></td>
    <td data-label="Last login"><?= $a['last_login_at'] ? dshort($a['last_login_at']) : '—' ?></td>
    <td><?php if ((int)$a['id'] !== (int)$user['id']): ?><form class="inline" method="post" onsubmit="return confirm('Remove admin access from this account?')"><?= pl_csrf_field() ?><input type="hidden" name="action" value="remove_admin"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-sm btn-red">Remove admin</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php endif;
render_footer();
