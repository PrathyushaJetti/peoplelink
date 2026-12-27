<?php
// Master Data: the central dropdown values used by every form (Enter once - save once - reuse everywhere).
// Admin can add, edit, approve, hide, merge and delete values. Location values are linked State -> District -> Mandal -> Village.
require __DIR__ . '/_boot.php';
$F = PL_MASTER_FIELDS;
$field = isset($F[$_GET['f'] ?? '']) ? $_GET['f'] : 'state';
$pf = $F[$field][1];
// fields whose values sit under this one (district under state ...), as a quoted SQL list
$kidKeys = implode(',', array_map(fn($k) => db()->quote($k), array_keys(array_filter($F, fn($x) => $x[1] === $field))));
// locations are chosen step by step (State, then its districts, then their mandals); a town only has an optional link to its district
$chain = ['district' => ['state'], 'mandal' => ['state', 'district'], 'village' => ['state', 'district', 'mandal'], 'city' => ['state', 'district']][$field] ?? [];
$isPlace = $chain || $field === 'state'; $link = $field === 'city' ? 'link_id' : 'parent_id';
$parentName = function (int $pid, ?string $pfield) {
    static $seen = [];
    if (!$pid) return '';
    if ($pfield === 'community') return (string)(rows('SELECT name FROM communities WHERE id=?', [$pid])[0]['name'] ?? ''); // scalar() is for numbers only
    for ($names = [], $id = $pid; $id && count($names) < 4; $id = (int)$r['parent_id']) { // "Wyra, Khammam, Telangana"
        $r = $seen[$id] ??= rows('SELECT value, parent_id FROM master_values WHERE id=?', [$id])[0] ?? ['value' => '', 'parent_id' => 0];
        $names[] = $r['value'];
    }
    return implode(', ', array_filter($names));
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    $row = $id ? (rows('SELECT * FROM master_values WHERE id=?', [$id])[0] ?? null) : null;
    parse_str((string)($_POST['back'] ?? ''), $was);
    $qs = http_build_query(['f' => $field] + array_intersect_key($was, array_flip(['status', 'q', 'parent', 'state', 'district', 'mandal', 'page'])));
    if ($isPlace) pl_place_changed(); // the searches read the location names again
    if ($act === 'import') { $r = pl_master_import(); flash('Imported ' . $r['imported'] . ' values from the location list and existing member data. ' . $r['total'] . ' values in total.'); back($qs); }
    if ($act === 'add') {
        $v = trim((string)($_POST['value'] ?? '')); $pid = $pf ? (int)($_POST['parent_id'] ?? 0) : 0;
        if ($pf && !$pid) { flash('Choose the ' . strtolower($F[$pf][0] ?? 'community') . ' first.', 'error'); back($qs); }
        if ($pf && $pf !== 'community' && !scalar('SELECT COUNT(*) FROM master_values WHERE id=? AND field_key=?', [$pid, $pf])) { flash('Choose the ' . strtolower($F[$pf][0]) . ' again.', 'error'); back($qs); }
        if (!pl_master_ok_value($v)) { flash('Enter a valid value.', 'error'); back($qs); }
        $exists = pl_master_id($field, $v, $pid);
        [$nid] = pl_master_remember($field, $v, $pid, (int)$user['id'], true);
        if ($field === 'city' && ($did = (int)($_POST['link_id'] ?? 0)) && scalar("SELECT COUNT(*) FROM master_values WHERE id=? AND field_key='district'", [$did]))
            db()->prepare('UPDATE master_values SET link_id=? WHERE id=?')->execute([$did, $nid]);
        flash($exists ? 'This value already exists — it is now approved.' : 'Value added.');
        pl_audit('master:add', 'master_values', $nid, $field . ': ' . $v, null); back($qs);
    }
    if (!$row || $row['field_key'] !== $field) { flash('Value not found.', 'error'); back($qs); }
    if ($act === 'edit') {
        $v = trim((string)($_POST['value'] ?? ''));
        if (!pl_master_ok_value($v)) { flash('Enter a valid value.', 'error'); back($qs); }
        $dup = rows('SELECT id FROM master_values WHERE field_key=? AND parent_id=? AND norm=? AND id<>?', [$field, $row['parent_id'], pl_master_norm($v), $id])[0] ?? null;
        if ($dup) { flash('That value already exists. Use Merge to combine the two.', 'error'); back($qs); }
        db()->prepare('UPDATE master_values SET value=?, norm=? WHERE id=?')->execute([$v, pl_master_norm($v), $id]);
        flash('Value updated. New suggestions use the new spelling.');
    } elseif (in_array($act, ['approve', 'hide', 'unhide'], true)) {
        db()->prepare('UPDATE master_values SET status=? WHERE id=?')->execute([$act === 'hide' ? 'hidden' : 'approved', $id]);
        flash(['approve' => 'Approved — shown in every form.', 'hide' => 'Hidden — no longer suggested.', 'unhide' => 'Shown again.'][$act]);
    } elseif ($act === 'merge') {
        $into = rows('SELECT * FROM master_values WHERE field_key=? AND parent_id=? AND norm=? AND id<>?', [$field, $row['parent_id'], pl_master_norm((string)($_POST['into'] ?? '')), $id])[0] ?? null;
        if (!$into) { flash('Choose an existing value (same ' . ($pf ? strtolower($F[$pf][0] ?? 'community') : 'list') . ') to merge into.', 'error'); back($qs); }
        // children (e.g. districts of a duplicate state) move to the value that is kept
        if ($kidKeys) db()->prepare('UPDATE IGNORE master_values SET parent_id=? WHERE parent_id=? AND field_key IN (' . $kidKeys . ')')->execute([$into['id'], $id]);
        if ($field === 'district') db()->prepare('UPDATE master_values SET link_id=? WHERE link_id=?')->execute([$into['id'], $id]); // its towns
        db()->prepare("UPDATE master_values SET uses=uses+?, status='approved' WHERE id=?")->execute([(int)$row['uses'], $into['id']]);
        db()->prepare('DELETE FROM master_values WHERE id=?')->execute([$id]);
        flash('"' . $row['value'] . '" merged into "' . $into['value'] . '".');
    } elseif ($act === 'delete') {
        $kids = $kidKeys ? (int)scalar('SELECT COUNT(*) FROM master_values WHERE parent_id=? AND field_key IN (' . $kidKeys . ')', [$id]) : 0;
        if ($kids) { flash('This value has ' . $kids . ' linked values under it. Hide it, or merge it into another value instead.', 'error'); back($qs); }
        if ($field === 'district') db()->prepare('UPDATE master_values SET link_id=NULL WHERE link_id=?')->execute([$id]);
        db()->prepare('DELETE FROM master_values WHERE id=?')->execute([$id]);
        flash('Value deleted.');
    }
    pl_audit('master:' . $act, 'master_values', $id, $field . ': ' . $row['value'], null);
    back($qs);
}

pl_master_seed_if_empty();
$status = in_array($_GET['status'] ?? '', ['approved', 'new', 'pending', 'hidden'], true) ? $_GET['status'] : '';
$q = trim((string)($_GET['q'] ?? '')); $parent = (int)($_GET['parent'] ?? 0);
$w = 'field_key=?'; $a = [$field];
if ($status) { $w .= ' AND status=?'; $a[] = $status; }
if ($q !== '') { $w .= ' AND norm LIKE ?'; $a[] = '%' . pl_master_norm($q) . '%'; }
if ($pf === 'community' && $parent) { $w .= ' AND parent_id=?'; $a[] = $parent; }
$up = []; $above = 0; $deep = -1; // the chosen State / District / Mandal; a choice that does not belong to the one above it is dropped
foreach ($chain as $i => $lv) {
    $id = ($i === 0 || $above) ? (int)($_GET[$lv] ?? 0) : 0;
    $up[$lv] = $id && scalar('SELECT COUNT(*) FROM master_values WHERE id=? AND field_key=? AND parent_id=?', [$id, $lv, $above]) ? $id : 0;
    if (!($above = $up[$lv])) break;
    $deep = $i;
}
if ($deep >= 0) {
    $in = (string)$up[$chain[$deep]];
    foreach (array_slice($chain, $deep + 1) as $lv) $in = "SELECT id FROM master_values WHERE field_key='$lv' AND parent_id IN ($in)";
    $w .= " AND $link IN ($in)";
}
$direct = $chain && $deep === count($chain) - 1 ? $up[end($chain)] : 0; // new values are added under this one
$page = max(1, (int)($_GET['page'] ?? 1)); $per = 50;
$total = (int)scalar("SELECT COUNT(*) FROM master_values WHERE $w", $a);
$list = rows("SELECT * FROM master_values WHERE $w ORDER BY status='new' DESC, status='pending' DESC, value LIMIT $per OFFSET " . (($page - 1) * $per), $a);
$counts = array_column(rows('SELECT field_key, COUNT(*) n, SUM(status IN (\'new\',\'pending\')) fresh FROM master_values GROUP BY field_key'), null, 'field_key');
$pOpts = $pf === 'community' ? rows('SELECT id, name v FROM communities WHERE is_active=1 ORDER BY sort_order, name') : [];
$needApproval = (bool)pl_setting('master_values_need_approval');
$keep = fn(array $x = []) => http_build_query(array_merge(['f' => $field, 'status' => $status, 'q' => $q, 'parent' => $parent ?: '', 'page' => $page > 1 ? $page : ''] + $up, $x));
$hid = '<input type="hidden" name="csrf" value="' . csrf_token() . '"><input type="hidden" name="back" value="' . e($keep()) . '">';
render_header('Master Data', 'auto', $user, $comm); ?>
<div class="card anim" style="margin-bottom:14px">
  <p style="margin:0 0 6px"><b>Enter once – save once – reuse everywhere.</b> These values are suggested in every form on the website and app. New values typed by members are saved automatically
    (<?= $needApproval ? 'and suggested <b>after you approve them</b>' : 'and suggested <b>right away</b>' ?> — change this in <a class="lnk" href="settings.php">General Settings</a>). Duplicates are prevented: “Hyderabad”, “hyderabad ” and “HYDERABAD” are one value.</p>
  <small class="muted">Status: <?= badge('approved', 'approved') ?> checked by admin · <?= badge('pending', 'new') ?> typed by a member · <?= badge('rejected', 'hidden') ?> not suggested.</small>
</div>
<div class="tabs anim" style="flex-wrap:wrap"><?php foreach ($F as $k => [$label]): $c = $counts[$k] ?? ['n' => 0, 'fresh' => 0]; ?>
  <a class="<?= $field === $k ? 'on' : '' ?>" href="?f=<?= $k ?>"><?= e($label) ?> (<?= (int)$c['n'] ?>)<?= (int)$c['fresh'] ? ' <b class="md-new">• ' . (int)$c['fresh'] . ' new</b>' : '' ?></a>
<?php endforeach; ?></div>
<style>
/* Master Data: filters on one line, action buttons lined up at one height */
.md-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center}
.md-bar>input,.md-bar>select,.md-bar>.btn{width:auto;margin:0;height:42px}
.md-bar .grow{flex:1 1 260px;min-width:0}
.md-bar select{flex:0 1 230px}
.md-table td{vertical-align:middle}
.md-table th:first-child{width:24%}
.md-acts{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.md-acts .btn{height:34px;display:inline-flex;align-items:center;gap:6px;white-space:nowrap}
.md-acts form.inline{display:inline-flex;margin:0}
.md-ig{display:inline-flex;align-items:stretch}
.md-new{color:#d6336c}.on .md-new{color:#fff}
.md-ig input{width:128px!important;height:34px;margin:0;padding:6px 10px;font-size:.85rem;border-radius:8px 0 0 8px;border-right:0}
.md-ig .btn{border-radius:0 8px 8px 0;height:34px}
@media(max-width:768px){.md-bar>*{flex:1 1 100%}.md-ig{flex:1 1 100%}.md-ig input{width:auto!important;flex:1}}
</style>
<div class="card anim">
  <form class="toolbar md-bar" method="get"><input type="hidden" name="f" value="<?= e($field) ?>">
    <input class="grow" name="q" value="<?= e($q) ?>" placeholder="Search <?= e(strtolower($F[$field][0])) ?>">
    <?php foreach ($chain as $i => $lv): if ($i && !$up[$chain[$i - 1]]) break; ?>
    <select name="<?= $lv ?>" onchange="this.form.submit()" aria-label="<?= e($F[$lv][0]) ?>"><option value="">All <?= e(strtolower($F[$lv][0])) ?>s</option><?php foreach (rows('SELECT id, value v FROM master_values WHERE field_key=? AND parent_id=? ORDER BY value', [$lv, $i ? $up[$chain[$i - 1]] : 0]) as $o): ?><option value="<?= (int)$o['id'] ?>"<?= ($up[$lv] ?? 0) === (int)$o['id'] ? ' selected' : '' ?>><?= e($o['v']) ?></option><?php endforeach; ?></select>
    <?php endforeach; ?>
    <?php if ($pf === 'community'): ?><select name="parent"><option value="">All communities</option><?php foreach ($pOpts as $o): ?><option value="<?= (int)$o['id'] ?>"<?= $parent === (int)$o['id'] ? ' selected' : '' ?>><?= e($o['v']) ?></option><?php endforeach; ?></select><?php endif; ?>
    <select name="status"><option value="">All statuses</option><?php foreach (['new' => 'New (typed by members)', 'pending' => 'Waiting for approval', 'approved' => 'Approved', 'hidden' => 'Hidden'] as $k => $l): ?><option value="<?= $k ?>"<?= $status === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
    <button class="btn btn-primary"><?= icon('fa-magnifying-glass') ?> Search</button>
  </form>
  <?php if ($chain && $field !== 'city' && !$direct): ?><p class="muted" style="margin:12px 0 0"><?= icon('fa-circle-info') ?> To add a <?= e(strtolower($F[$field][0])) ?>, first choose its <?= e(implode(', ', array_map(fn($l) => strtolower($F[$l][0]), $chain))) ?> above.</p><?php else: ?>
  <form class="toolbar md-bar" method="post" style="margin-top:10px"><?= $hid ?><input type="hidden" name="action" value="add">
    <?php if ($chain): ?><input type="hidden" name="<?= $link ?>" value="<?= $direct ?: '' ?>"><?php endif; ?>
    <?php if ($pf === 'community'): ?><select name="parent_id" required><option value="">Choose community</option><?php foreach ($pOpts as $o): ?><option value="<?= (int)$o['id'] ?>"<?= $parent === (int)$o['id'] ? ' selected' : '' ?>><?= e($o['v']) ?></option><?php endforeach; ?></select><?php endif; ?>
    <input class="grow" name="value" required maxlength="150" placeholder="New <?= e(strtolower($F[$field][0]) . ($direct ? ' in ' . $parentName($direct, null) : '')) ?>">
    <button class="btn btn-blue"><?= icon('fa-plus') ?> Add value</button>
  </form><?php endif; ?>
  <?php if (!$list): ?><div class="empty"><?= icon('fa-list-check', 'big') ?>No values yet.</div><?php else: ?>
  <div class="tw"><table class="rt md-table"><thead><tr><th>Value</th><?php if ($pf || $chain): ?><th><?= e($pf === 'community' ? 'Community' : $F[end($chain)][0]) ?></th><?php endif; ?><th>Status</th><th>Used</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($list as $r): $h = fn($act, $label, $cls, $conf = '') => '<form class="inline" method="post"' . ($conf ? ' data-confirm="' . e($conf) . '"' : '') . '>' . $hid . '<input type="hidden" name="action" value="' . $act . '"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn btn-sm ' . $cls . '">' . $label . '</button></form>'; ?>
    <tr><td data-label="Value"><b><?= e($r['value']) ?></b></td>
      <?php if ($pf || $chain): ?><td data-label="<?= e($pf === 'community' ? 'Community' : $F[end($chain)][0]) ?>"><?= e($parentName((int)$r[$link], $pf) ?: '—') ?></td><?php endif; ?>
      <td data-label="Status"><?= badge(['approved' => 'approved', 'new' => 'pending', 'pending' => 'pending', 'hidden' => 'rejected'][$r['status']] ?? 'pending', ['approved' => 'approved', 'new' => 'new', 'pending' => 'waiting', 'hidden' => 'hidden'][$r['status']] ?? $r['status']) ?></td>
      <td data-label="Used"><?= (int)$r['uses'] ?></td>
      <td data-label="Actions"><div class="actions md-acts">
        <?php if ($r['status'] !== 'approved' && $r['status'] !== 'hidden') echo $h('approve', icon('fa-check') . ' Approve', 'btn-blue'); ?>
        <?= $r['status'] === 'hidden' ? $h('unhide', icon('fa-eye') . ' Show', 'btn-line') : $h('hide', icon('fa-eye-slash') . ' Hide', 'btn-orange', 'Stop suggesting this value?') ?>
        <form class="inline md-ig" method="post"><?= $hid ?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input name="value" value="<?= e($r['value']) ?>" maxlength="150" aria-label="New spelling" title="Correct the spelling, then Save"><button class="btn btn-sm btn-line"><?= icon('fa-pen') ?> Save</button></form>
        <form class="inline md-ig" method="post" data-confirm="Merge this value into the one you typed? It will be removed."><?= $hid ?><input type="hidden" name="action" value="merge"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input name="into" placeholder="Merge into…" aria-label="Merge into" title="Type the value to keep, then Merge"><button class="btn btn-sm btn-line"><?= icon('fa-code-merge') ?> Merge</button></form>
        <?= $h('delete', icon('fa-trash') . ' Delete', 'btn-red', 'Delete this value?') ?>
      </div></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php $pages = (int)ceil($total / $per); if ($pages > 1): ?><div class="toolbar" style="justify-content:center;margin-top:10px"><?php foreach (array_unique(array_merge([1], range(max(1, min($page, $pages) - 2), min($pages, $page + 2)), [$pages])) as $i): if ($i > ($prev ?? 0) + 1): ?><span class="muted">…</span><?php endif; $prev = $i; ?><a class="btn btn-sm <?= $i === $page ? 'btn-primary' : 'btn-line' ?>" href="?<?= e($keep(['page' => $i])) ?>"><?= number_format($i) ?></a><?php endforeach; ?></div><?php endif; ?>
  <?php endif; ?>
  <form method="post" style="margin-top:14px" data-confirm="Add the India location list and all values members have already typed? Existing values are kept."><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="import"><button class="btn btn-sm btn-line"><?= icon('fa-file-import') ?> Import location list &amp; existing member values</button> <small class="muted"><?= $total ?> <?= e(strtolower($F[$field][0])) ?> values shown with these filters.</small></form>
</div>
<?php render_footer();
