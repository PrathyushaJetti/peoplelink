<?php
// Marketplace dynamic fields per category / subcategory (spec 5B sections 38-39). The post form and filters read them from api.php?action=marketplace_category_fields
require __DIR__ . '/_boot.php';
pl_mp_seed_fields();
$cats = pl_categories('marketplace', false);
$names = [];
foreach ($cats as $c) { $names[(int)$c['id']] = $c['name']; foreach ($c['subcategories'] as $s) $names[(int)$s['id']] = $c['name'] . ' › ' . $s['name']; }
$cid = (int)($_GET['c'] ?? 0);
if (!isset($names[$cid])) $cid = (int)($cats[0]['id'] ?? 0);
$self = 'marketplace-fields.php?c=' . $cid;
$core = array_keys(pl_entity('mp_listing')['fields']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    $own = $id ? rows('SELECT * FROM marketplace_category_fields WHERE id=?', [$id])[0] ?? null : null;
    if ($act === 'save') {
        $cat = (int)($_POST['category_id'] ?? $cid);
        $label = mb_substr(trim((string)($_POST['label'] ?? '')), 0, 120);
        $key = trim(preg_replace('/[^a-z0-9]+/', '_', strtolower((string)($_POST['field_key'] ?? '') ?: $label)), '_');
        $key = substr($key, 0, 60);
        if ($own) { $key = $own['field_key']; $cat = (int)$own['category_id']; }
        $type = isset(PL_MP_FIELD_TYPES[$_POST['field_type'] ?? '']) ? $_POST['field_type'] : 'text';
        $opts = implode('|', array_values(array_unique(array_filter(array_map('trim', preg_split('/[|\n]+/', (string)($_POST['options'] ?? '')))))));
        $vals = [$label, $type, $type === 'select' ? $opts : null, mb_substr(trim((string)($_POST['placeholder'] ?? '')), 0, 160) ?: null,
            !empty($_POST['is_required']) ? 1 : 0, !empty($_POST['show_in_filters']) ? 1 : 0, (int)($_POST['sort_order'] ?? 0)];
        $dup = (int)scalar('SELECT COUNT(*) FROM marketplace_category_fields WHERE category_id=? AND field_key=? AND id<>?', [$cat, $key, $id]);
        if ($label === '' || $key === '') flash('Label is required.', 'error');
        elseif (!isset($names[$cat])) flash('Choose a category.', 'error');
        elseif (in_array($key, $core, true) || in_array($key, ['id', 'details', 'status', 'action', 'csrf', 'save_as_draft'], true)) flash("“{$key}” is a built-in listing field. Use another key.", 'error');
        elseif ($dup) flash("This category already has a field with key “{$key}”.", 'error');
        elseif ($type === 'select' && $opts === '') flash('A dropdown needs at least one option.', 'error');
        elseif ($own) {
            // the key is kept on edit so values already saved on listings still match
            db()->prepare('UPDATE marketplace_category_fields SET label=?, field_type=?, options=?, placeholder=?, is_required=?, show_in_filters=?, sort_order=? WHERE id=?')->execute([...$vals, $id]);
            pl_audit('mp_field_update', null, $id, $label); flash('Field saved');
        } else {
            db()->prepare('INSERT INTO marketplace_category_fields (category_id, field_key, label, field_type, options, placeholder, is_required, show_in_filters, sort_order) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$cat, $key, ...$vals]);
            pl_audit('mp_field_create', null, (int)db()->lastInsertId(), $label); flash('Field added');
        }
        $self = 'marketplace-fields.php?c=' . $cat;
    } elseif ($own && $act === 'toggle') {
        db()->prepare('UPDATE marketplace_category_fields SET is_active=? WHERE id=?')->execute([$own['is_active'] ? 0 : 1, $id]);
        flash('Field ' . ($own['is_active'] ? 'hidden from the form' : 'activated'));
    } elseif ($own && $act === 'move') {
        $list = array_column(rows('SELECT id FROM marketplace_category_fields WHERE category_id=? ORDER BY sort_order, id', [$own['category_id']]), 'id');
        $i = array_search($id, $list); $j = $i + (($_POST['dir'] ?? '') === 'up' ? -1 : 1);
        if ($i !== false && isset($list[$j])) { [$list[$i], $list[$j]] = [$list[$j], $list[$i]]; }
        $up = db()->prepare('UPDATE marketplace_category_fields SET sort_order=? WHERE id=?');
        foreach ($list as $n => $fid) $up->execute([$n + 1, $fid]);
    } elseif ($own && $act === 'delete') {
        // listings keep their saved value in details JSON; it just stops showing on the form
        db()->prepare('DELETE FROM marketplace_category_fields WHERE id=?')->execute([$id]);
        pl_audit('mp_field_delete', null, $id, $own['label']); flash('Field deleted');
    }
    header('Location: ' . $self); exit;
}

$fields = $cid ? rows('SELECT * FROM marketplace_category_fields WHERE category_id=? ORDER BY sort_order, id', [$cid]) : [];
$counts = [];
foreach (rows('SELECT category_id, COUNT(*) n FROM marketplace_category_fields GROUP BY category_id') as $r) $counts[(int)$r['category_id']] = (int)$r['n'];
$blank = ['id' => 0, 'category_id' => $cid, 'label' => '', 'field_key' => '', 'field_type' => 'text', 'options' => '', 'placeholder' => '', 'is_required' => '0', 'show_in_filters' => '0', 'sort_order' => count($fields) + 1];
render_header('Marketplace — Category Fields', 'auto', $user, $comm); ?>
<div class="card anim"><div class="card-h"><h3>Choose a category</h3><a class="btn btn-line btn-sm" href="categories.php?m=marketplace"><?= icon('fa-tags') ?> Manage categories</a></div>
  <?php if (!$cats): ?><div class="empty"><?= icon('fa-tags', 'big') ?>Add Marketplace categories first.</div><?php else: ?>
  <form method="get" style="max-width:520px"><select name="c" onchange="this.form.submit()">
    <?php foreach ($cats as $c): ?><optgroup label="<?= e($c['name']) ?>">
      <?php foreach (array_merge([$c], $c['subcategories']) as $o): $k = (int)$o['id']; ?><option value="<?= $k ?>"<?= $k === $cid ? ' selected' : '' ?>><?= $o['parent_id'] ? '— ' . e($o['name']) : e($o['name']) . ' (all subcategories)' ?> · <?= $counts[$k] ?? 0 ?> fields</option><?php endforeach; ?>
    </optgroup><?php endforeach; ?></select><noscript><button class="btn btn-sm btn-line">Show</button></noscript></form><?php endif; ?>
  <p class="muted" style="margin:8px 0 0">Fields of a main category appear for all its subcategories. Fields added to a subcategory appear only for that subcategory.</p></div>
<?php if ($cid): ?>
<div class="card anim"><div class="card-h"><h3><?= e($names[$cid]) ?> — fields</h3><button type="button" class="btn btn-sm btn-primary" data-open="fldDlg" data-title="New field" data-fill="<?= e(json_encode($blank)) ?>"><?= icon('fa-plus') ?> Add field</button></div>
  <?php if (!$fields): ?><div class="empty"><?= icon('fa-sliders', 'big') ?>No fields for this category yet.</div><?php else: ?>
  <div class="tw"><table class="rt"><thead><tr><th>Order</th><th>Label</th><th>Key</th><th>Type</th><th>Options</th><th>Required</th><th>Filter</th><th>Status</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($fields as $i => $f):
      $fill = e(json_encode(['id' => (int)$f['id'], 'category_id' => (int)$f['category_id'], 'label' => $f['label'], 'field_key' => $f['field_key'], 'field_type' => $f['field_type'], 'options' => str_replace('|', "\n", (string)$f['options']),
          'placeholder' => (string)$f['placeholder'], 'is_required' => (string)(int)$f['is_required'], 'show_in_filters' => (string)(int)$f['show_in_filters'], 'sort_order' => (int)$f['sort_order']])); ?>
    <tr><td data-label="Order"><div class="actions">
        <?php foreach (['up' => 'fa-arrow-up', 'down' => 'fa-arrow-down'] as $d => $ic): if (($d === 'up' && !$i) || ($d === 'down' && $i === count($fields) - 1)) continue; ?>
        <form class="inline" method="post"><?= pl_csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="dir" value="<?= $d ?>"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><button class="btn btn-sm btn-line" title="Move <?= $d ?>"><?= icon($ic) ?></button></form>
        <?php endforeach; ?></div></td>
      <td data-label="Label"><b><?= e($f['label']) ?></b><?= $f['placeholder'] ? '<br><small class="muted">' . e($f['placeholder']) . '</small>' : '' ?></td>
      <td data-label="Key"><code><?= e($f['field_key']) ?></code></td>
      <td data-label="Type"><?= e(PL_MP_FIELD_TYPES[$f['field_type']] ?? $f['field_type']) ?></td>
      <td data-label="Options"><small><?= $f['field_type'] === 'yesno' ? 'Yes, No' : (e(str_replace('|', ', ', (string)$f['options'])) ?: '—') ?></small></td>
      <td data-label="Required"><?= $f['is_required'] ? badge('required') : '<span class="muted">Optional</span>' ?></td>
      <td data-label="Filter"><?= $f['show_in_filters'] ? 'Yes' : '<span class="muted">No</span>' ?></td>
      <td data-label="Status"><?= badge($f['is_active'] ? 'active' : 'inactive') ?></td>
      <td data-label="Actions"><div class="actions"><button type="button" class="btn btn-sm btn-line" data-open="fldDlg" data-title="Edit field" data-fill="<?= $fill ?>"><?= icon('fa-pen') ?> Edit</button>
        <form class="inline" method="post"><?= pl_csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><button class="btn btn-sm <?= $f['is_active'] ? 'btn-orange' : 'btn-line' ?>"><?= $f['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
        <form class="inline" method="post" data-confirm="Delete the field “<?= e($f['label']) ?>”? Values already saved on listings are kept but no longer shown on the form."><?= pl_csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><button class="btn btn-sm btn-red"><?= icon('fa-trash') ?></button></form></div></td></tr>
  <?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php endif; ?>
<dialog id="fldDlg"><h3 data-dtitle>Field</h3>
  <form method="post"><?= pl_csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="0" data-keep>
    <label>Category</label><select name="category_id"><?php foreach ($names as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select>
    <div class="row2"><div><label>Label (shown to users)</label><input name="label" required maxlength="120" placeholder="Fuel type"></div>
      <div><label>Key (new fields only; letters, numbers, _)</label><input name="field_key" maxlength="60" pattern="[a-z0-9_]*" placeholder="fuel_type (auto from label)"></div></div>
    <div class="row2"><div><label>Type</label><select name="field_type"><?php foreach (PL_MP_FIELD_TYPES as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div><label>Display order</label><input type="number" name="sort_order" value="0"></div></div>
    <label>Options (for Dropdown — one per line)</label><textarea name="options" rows="4" placeholder="Petrol&#10;Diesel&#10;Electric"></textarea>
    <label>Placeholder / help text (optional)</label><input name="placeholder" maxlength="160">
    <div class="row2"><div><label>Required?</label><select name="is_required"><option value="0">Optional</option><option value="1">Required</option></select></div>
      <div><label>Show in search filters?</label><select name="show_in_filters"><option value="0">No</option><option value="1">Yes</option></select></div></div>
    <div class="dlg-actions"><button type="button" class="btn btn-line" data-close>Cancel</button><button class="btn btn-primary">Save</button></div></form></dialog>
<?php render_footer();
