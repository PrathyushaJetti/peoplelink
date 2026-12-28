<?php
// Contact Us enquiries (list, reply, status, notes, CSV) and the details shown on the Contact Us page and in the footers.
require __DIR__ . '/_boot.php';
$me = 'contact.php';
$canDetails = pl_admin_can('settings', 'edit');
$scope = pl_admin_communities($user); // community admins only see enquiries from members of their communities
$in = $scope ? ' AND m.community_id IN (' . implode(',', $scope) . ')' : '';
$one = fn(int $id) => rows('SELECT m.*, c.name community, u.name replier FROM contact_messages m LEFT JOIN communities c ON c.id=m.community_id LEFT JOIN users u ON u.id=m.replied_by WHERE m.id=?' . $in, [$id])[0] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['action'] ?? '');
    if ($act === 'save_details') {
        if (!$canDetails) pl_admin_denied('Only an admin who can edit Platform settings can change the contact details.');
        $v = fn($k, $len = 500) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $len); $err = [];
        $save = ['contact_company' => $v('contact_company', 150), 'contact_address' => str_replace("\r\n", "\n", $v('contact_address')), 'contact_hours' => str_replace("\r\n", "\n", $v('contact_hours', 200)),
            'support_mobile' => $v('support_mobile', 30), 'support_email' => $v('support_email', 160), 'contact_notify_email' => $v('contact_notify_email', 160)];
        // the map box also takes the "Embed a map" code copied from Google Maps
        $map = trim((string)($_POST['contact_map'] ?? ''));
        if (preg_match('~https://www\.google\.com/maps/embed\?[^"\'\s<>]+~', $map, $m)) $map = html_entity_decode($m[0]);
        elseif (preg_match('~^https?://|<iframe~i', $map)) { $err[] = 'For the map, type the place name or address, or paste the "Embed a map" code from Google Maps.'; $map = (string)pl_setting('contact_map'); }
        $save['contact_map'] = mb_substr($map, 0, 1500);
        foreach (['support_email' => 'Email', 'contact_notify_email' => 'Send new enquiries to'] as $k => $l) if ($save[$k] !== '' && !filter_var($save[$k], FILTER_VALIDATE_EMAIL)) { $err[] = "$l: enter a valid email address."; unset($save[$k]); }
        if ($save['support_mobile'] !== '' && !preg_match('/^\+?[\d\s-]{8,20}$/', $save['support_mobile'])) { $err[] = 'Mobile number: use digits only, with + and the country code if needed.'; unset($save['support_mobile']); }
        foreach (PL_CONTACT_SOCIAL as $k => [$l]) {
            $u = $v('social_' . $k, 300);
            if ($k === 'whatsapp' && preg_match('/^\+?[\d\s-]{10,20}$/', $u)) { $save['social_' . $k] = $u; continue; }
            if ($u !== '' && !preg_match('~^https?://~i', $u)) $u = 'https://' . $u;
            if ($u !== '' && (!filter_var($u, FILTER_VALIDATE_URL) || !str_contains((string)parse_url($u, PHP_URL_HOST), '.'))) { $err[] = "$l: enter the full address of the page."; continue; }
            $save['social_' . $k] = $u;
        }
        foreach ($save as $k => $x) pl_setting_set($k, $x);
        pl_audit('settings', null, null, 'Contact page details updated');
        $err ? flash('Saved, except: ' . implode(' ', $err), 'error') : flash('Contact details saved');
        pl_go($me . '?tab=details');
    }
    $row = $one((int)($_POST['id'] ?? 0));
    if (!$row) { flash('Enquiry not found.', 'error'); pl_go($me); }
    $id = (int)$row['id'];
    if ($act === 'status' && isset(PL_CONTACT_STATUS[$_POST['value'] ?? ''])) {
        db()->prepare('UPDATE contact_messages SET status=?, updated_at=NOW() WHERE id=?')->execute([$_POST['value'], $id]);
        pl_audit('contact:status', 'contact', $id, null, $row['community_id'] ? (int)$row['community_id'] : null, $row['status'], $_POST['value']);
        flash('Enquiry marked as ' . strtolower(PL_CONTACT_STATUS[$_POST['value']]));
    } elseif ($act === 'notes') {
        db()->prepare('UPDATE contact_messages SET admin_notes=?, updated_at=NOW() WHERE id=?')->execute([mb_substr(trim((string)($_POST['admin_notes'] ?? '')), 0, 3000), $id]);
        flash('Notes saved');
    } elseif ($act === 'reply') {
        $text = trim((string)($_POST['reply'] ?? ''));
        if (mb_strlen($text) < 5) flash('Write your reply first.', 'error');
        else {
            $e = pl_contact_reply($row, mb_substr($text, 0, 5000), $user);
            if ($e === '') { pl_audit('contact:reply', 'contact', $id); flash('Reply sent to ' . $row['email']); }
            else { $_SESSION['ct_reply'] = [$id, $text]; flash('The reply was not sent: ' . $e, 'error'); }
        }
    } elseif ($act === 'delete') {
        db()->prepare('DELETE FROM contact_messages WHERE id=?')->execute([$id]);
        pl_audit('contact:delete', 'contact', $id, $row['name'] . ': ' . $row['subject']);
        flash('Enquiry deleted'); pl_go($me);
    }
    pl_go(pl_ret($me . '?id=' . $id));
}

$tab = ($_GET['tab'] ?? '') === 'details' && $canDetails ? 'details' : 'list';
$status = isset(PL_CONTACT_STATUS[$_GET['status'] ?? '']) ? $_GET['status'] : '';
$q = trim((string)($_GET['q'] ?? ''));
$w = '1=1' . $in; $a = [];
if ($q !== '') { $w .= ' AND (m.name LIKE ? OR m.phone LIKE ? OR m.email LIKE ? OR m.subject LIKE ? OR m.message LIKE ? OR m.id=?)'; $l = '%' . addcslashes($q, '%_\\') . '%'; array_push($a, $l, $l, $l, $l, $l, (int)preg_replace('/^PLC-0*/i', '', $q)); }
$counts = array_column(rows("SELECT m.status, COUNT(*) c FROM contact_messages m WHERE $w GROUP BY m.status", $a), 'c', 'status');
if ($status) { $w .= ' AND m.status=?'; $a[] = $status; }

if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="contact-enquiries-' . date('Ymd') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Reference', 'Received', 'Name', 'Mobile', 'Email', 'Subject', 'Message', 'Community', 'Status', 'Notes', 'Reply', 'Replied on']);
    // text typed by visitors must not run as a formula in Excel
    $safe = fn($v) => preg_match('/^[=@+\-\t\r]/', (string)$v) && !preg_match('/^\+?\d+$/', (string)$v) ? "'" . $v : $v;
    foreach (rows("SELECT m.*, c.name community FROM contact_messages m LEFT JOIN communities c ON c.id=m.community_id WHERE $w ORDER BY m.id DESC", $a) as $r)
        fputcsv($o, array_map($safe, [pl_contact_ref((int)$r['id']), $r['created_at'], $r['name'], $r['phone'], $r['email'], $r['subject'], $r['message'], $r['community'], PL_CONTACT_STATUS[$r['status']] ?? $r['status'], $r['admin_notes'], $r['reply'], $r['replied_at']]));
    exit;
}
$stBadge = fn($s) => badge(['new' => 'pending', 'in_progress' => 'inactive', 'replied' => 'approved', 'closed' => 'closed'][$s] ?? 'pending', PL_CONTACT_STATUS[$s] ?? $s);
$view = isset($_GET['id']) ? $one((int)$_GET['id']) : null;
if (isset($_GET['id']) && !$view) flash('Enquiry not found.', 'error');

render_header($tab === 'details' ? 'Contact page details' : 'Contact enquiries', 'auto', $user, $comm);
if ($canDetails): ?><div class="tabs anim"><a class="<?= $tab === 'list' ? 'on' : '' ?>" href="contact.php">Enquiries</a><a class="<?= $tab === 'details' ? 'on' : '' ?>" href="?tab=details">Contact page details</a></div><?php endif;

if ($tab === 'details'):
    $f = function (string $k, string $label, string $help = '', string $type = 'text', string $ph = '') {
        $v = pl_setting($k);
        return '<div class="mt"><label for="f-' . e($k) . '">' . e($label) . '</label>' . ($type === 'area' ? '<textarea id="f-' . e($k) . '" name="' . e($k) . '" rows="3" placeholder="' . e($ph) . '">' . e($v) . '</textarea>'
            : '<input id="f-' . e($k) . '" type="' . $type . '" name="' . e($k) . '" value="' . e($v) . '" placeholder="' . e($ph) . '">') . ($help ? '<small class="muted">' . e($help) . '</small>' : '') . '</div>';
    }; ?>
<form method="post"><?= pl_csrf_field() ?><input type="hidden" name="action" value="save_details">
<div class="grid2 even anim">
  <div class="card"><div class="card-h"><h3>Company details</h3><a class="btn btn-sm btn-line" href="../../first/contact.php" target="_blank" rel="noopener"><?= icon('fa-arrow-up-right-from-square') ?> View page</a></div>
    <?= $f('contact_company', 'Company name') ?>
    <?= $f('contact_address', 'Office address', 'Shown on the Contact Us page and in every footer. Left empty, the site shows "India".', 'area') ?>
    <?= $f('support_mobile', 'Mobile number', 'Left empty, no phone number is shown.', 'tel', '+91 98765 43210') ?>
    <?= $f('support_email', 'Email', 'Left empty, the site shows ' . pl_contact_email() . '.', 'email') ?>
    <?= $f('contact_hours', 'Working hours', '', 'area', "Monday to Saturday, 10 am to 6 pm") ?>
  </div>
  <div class="card"><div class="card-h"><h3>Alerts, map and social links</h3></div>
    <?= $f('contact_notify_email', 'Send new enquiries to', 'Every new enquiry is emailed here. Left empty, it goes to the company email.', 'email') ?>
    <?= $f('contact_map', 'Place shown on the map', 'Type the place name or address as you would in Google Maps, or paste its "Embed a map" code. Left empty, the office address is used.') ?>
    <?php foreach (PL_CONTACT_SOCIAL as $k => [$l]) echo $f('social_' . $k, $l, $k === 'whatsapp' ? 'WhatsApp number or link.' : ''); ?>
    <p class="muted mt">A social icon appears on the site only when its link is filled in.</p>
  </div>
</div>
<button class="btn btn-primary"><?= icon('fa-floppy-disk') ?> Save contact details</button></form>

<?php elseif ($view): $draft = ($_SESSION['ct_reply'][0] ?? 0) === (int)$view['id'] ? $_SESSION['ct_reply'][1] : ''; unset($_SESSION['ct_reply']); ?>
<p class="anim"><a class="btn btn-sm btn-line" href="contact.php"><?= icon('fa-arrow-left') ?> All enquiries</a></p>
<div class="grid2 anim">
  <div class="card"><div class="card-h"><h3><?= e($view['subject']) ?></h3><?= $stBadge($view['status']) ?></div>
    <p style="line-height:1.7;overflow-wrap:anywhere"><?= nl2br(e($view['message'])) ?></p>
    <?php if ($view['reply']): ?><div class="card" style="background:#f3f8fd;box-shadow:none;margin:16px 0 0"><small class="muted">Reply sent <?= dshort($view['replied_at']) ?><?= $view['replier'] ? ' by ' . e($view['replier']) : '' ?></small><p style="line-height:1.7;margin-top:6px"><?= nl2br(e($view['reply'])) ?></p></div><?php endif; ?>
    <?php if (pl_admin_can('moderation', 'edit')): ?>
    <form method="post" class="mt"><?= pl_csrf_field() ?><input type="hidden" name="action" value="reply"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>">
      <label for="ct-reply"><?= $view['reply'] ? 'Send another reply' : 'Reply by email' ?></label><textarea id="ct-reply" name="reply" rows="6" maxlength="5000" required><?= e($draft) ?></textarea>
      <button class="btn btn-primary mt"><?= icon('fa-paper-plane') ?> Send reply</button></form><?php endif; ?>
  </div>
  <div>
    <div class="card"><div class="card-h"><h3>Details</h3></div><div class="kv one">
      <div><span>Reference</span><b><?= e(pl_contact_ref((int)$view['id'])) ?></b></div>
      <div><span>Name</span><b><?= e($view['name']) ?><?= $view['user_id'] ? ' <small class="muted">(member)</small>' : '' ?></b></div>
      <div><span>Mobile</span><b><a class="lnk" href="tel:<?= e($view['phone']) ?>"><?= e($view['phone']) ?></a></b></div>
      <div><span>Email</span><b><a class="lnk" href="mailto:<?= e($view['email']) ?>"><?= e($view['email']) ?></a></b></div>
      <?php if ($view['community']): ?><div><span>Community</span><b><?= e($view['community']) ?></b></div><?php endif; ?>
      <div><span>Received</span><b><?= e(date('d M Y, g:i A', strtotime($view['created_at']))) ?></b></div>
      <div><span>Email alert</span><b><?= $view['mail_status'] === 'sent' ? badge('approved', 'sent') : ($view['mail_status'] === 'failed' ? badge('rejected', 'failed') . ' <small class="muted">' . e($view['mail_error']) . '</small>' : badge('pending', 'waiting')) ?></b></div>
    </div></div>
    <div class="card mt"><form method="post"><?= pl_csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>">
      <label for="ct-status">Status</label><select id="ct-status" name="value" onchange="this.form.submit()"><?php foreach (PL_CONTACT_STATUS as $s => $l): ?><option value="<?= $s ?>"<?= $view['status'] === $s ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></form>
      <form method="post" class="mt"><?= pl_csrf_field() ?><input type="hidden" name="action" value="notes"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>">
      <label for="ct-notes">Internal notes</label><textarea id="ct-notes" name="admin_notes" rows="3" maxlength="3000"><?= e($view['admin_notes']) ?></textarea><button class="btn btn-sm btn-line mt"><?= icon('fa-floppy-disk') ?> Save notes</button></form>
      <?php if (pl_admin_can('moderation', 'delete')): ?><form method="post" class="mt" onsubmit="return confirm('Delete this enquiry? This cannot be undone.')"><?= pl_csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><button class="btn btn-sm btn-red"><?= icon('fa-trash') ?> Delete enquiry</button></form><?php endif; ?></div>
  </div>
</div>

<?php else:
    $page = max(1, (int)($_GET['page'] ?? 1)); $total = scalar("SELECT COUNT(*) FROM contact_messages m WHERE $w", $a);
    $list = rows("SELECT m.*, c.name community FROM contact_messages m LEFT JOIN communities c ON c.id=m.community_id WHERE $w ORDER BY m.id DESC LIMIT 25 OFFSET " . (($page - 1) * 25), $a); ?>
<div class="tabs anim"><?php foreach (['' => 'All'] + PL_CONTACT_STATUS as $s => $l): ?><a class="<?= $status === $s ? 'on' : '' ?>" href="<?= e(pl_url(['status' => $s, 'q' => $q], $me)) ?>"><?= e($l) ?> (<?= $s === '' ? array_sum($counts) : (int)($counts[$s] ?? 0) ?>)</a><?php endforeach; ?></div>
<div class="card anim">
  <form class="toolbar" method="get"><?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?><input class="grow" name="q" value="<?= e($q) ?>" placeholder="Search name, mobile, email, subject or reference" aria-label="Search enquiries"><button class="btn btn-primary"><?= icon('fa-magnifying-glass') ?> Search</button>
    <?php if ($list && pl_admin_can('moderation', 'export')): ?><a class="btn btn-line" href="<?= e(pl_url(['status' => $status, 'q' => $q, 'csv' => 1], $me)) ?>"><?= icon('fa-file-csv') ?> Download CSV</a><?php endif; ?></form>
  <?php if (!$list): ?><div class="empty"><?= icon('fa-inbox', 'big') ?><?= $q !== '' || $status ? 'No enquiries match.' : 'No enquiries yet. Messages sent from the Contact Us page appear here.' ?></div><?php else: ?>
  <div class="tw"><table class="rt"><thead><tr><th>Reference</th><th>From</th><th>Subject</th><th>Received</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $r): ?><tr>
    <td data-label="Reference"><?= e(pl_contact_ref((int)$r['id'])) ?></td>
    <td data-label="From"><b><?= e($r['name']) ?></b><br><small><?= e($r['phone']) ?><br><?= e($r['email']) ?></small></td>
    <td data-label="Subject"><b><?= e($r['subject']) ?></b><br><small><?= e(mb_strimwidth($r['message'], 0, 120, '…')) ?></small></td>
    <td data-label="Received"><?= dshort($r['created_at']) ?></td><td data-label="Status"><?= $stBadge($r['status']) ?></td>
    <td><a class="btn btn-sm btn-line" href="?id=<?= (int)$r['id'] ?>"><?= icon('fa-eye') ?> Open</a></td></tr>
  <?php endforeach; ?></tbody></table></div><?= pl_pager($page, (int)ceil($total / 25)) ?><?php endif; ?>
</div>
<?php endif; render_footer();
