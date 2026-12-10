<?php
// Complaints and reports the member has sent, with status, and a form for a new complaint.
require_once __DIR__ . '/_account.php';
$pageTitle = 'My Complaints & Reports';
$mcFlash = $_SESSION['mc_flash'] ?? null; unset($_SESSION['mc_flash']);
$mcError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) $mcError = 'Your session expired. Please try again.';
    else {
        $res = pl_report_submit($acUser, $acCid ?: null, 'complaint', 'general', 0, (string)($_POST['reason'] ?? ''), (string)($_POST['details'] ?? ''), $_FILES['attachment'] ?? null);
        if (!empty($res['error'])) $mcError = $res['error'];
        else { $_SESSION['mc_flash'] = $res['message']; header('Location: my-complaints.php?tab=complaint'); exit; }
    }
}

$mcTab = ($_GET['tab'] ?? '') === 'report' ? 'report' : 'complaint';
$mcView = (int)($_GET['view'] ?? 0);
$mcOne = $mcView ? (rows('SELECT * FROM content_reports WHERE id=? AND user_id=?', [$mcView, $acUid])[0] ?? null) : null;
$mcRows = rows("SELECT * FROM content_reports WHERE user_id=? AND kind=? ORDER BY id DESC LIMIT 100", [$acUid, $mcTab]);
$mcCount = [];
foreach (rows('SELECT kind, COUNT(*) n FROM content_reports WHERE user_id=? GROUP BY kind', [$acUid]) as $r) $mcCount[$r['kind']] = (int)$r['n'];
$mcTypes = pl_report_reasons('complaint');
$mcBadge = ['submitted' => 'blue', 'under_review' => 'amber', 'action_taken' => 'green', 'resolved' => 'green', 'dismissed' => 'grey', 'closed' => 'grey'];

function mc_target(array $r): ?array {
    if (!(int)$r['entity_id']) return null;
    try { return pl_report_target((string)$r['module'], (int)$r['entity_id']); } catch (Throwable $e) { return null; }
}
include __DIR__ . '/header.php';
?>
<main class="pl-settings-page">
  <div class="pl-settings-container" style="max-width:960px">
    <a href="<?= $mcOne ? 'my-complaints.php?tab=' . ac_e($mcOne['kind'] ?? 'complaint') : 'my-profile.php' ?>" class="pl-cp-back"><i class="bi bi-arrow-left"></i> <?= $mcOne ? 'Back to the list' : 'Back to My Profile' ?></a>

    <?php if ($mcFlash): ?><div class="pl-mc-alert ok"><?= ac_e($mcFlash) ?></div><?php endif; ?>
    <?php if ($mcError): ?><div class="pl-mc-alert err"><?= ac_e($mcError) ?></div><?php endif; ?>

    <?php if ($mcOne): $o = pl_report_out($mcOne); $t = mc_target($mcOne); ?>
    <section class="pl-settings-card" style="margin-top:16px">
      <div class="pl-section-heading pl-cp-head">
        <div class="pl-section-icon blue"><i class="bi <?= $o['kind'] === 'complaint' ? 'bi-chat-square-text' : 'bi-flag' ?>"></i></div>
        <div><h2><?= $o['kind'] === 'complaint' ? 'Complaint' : 'Report' ?> #<?= (int)$o['id'] ?></h2><p>Sent <?= ac_e(date('d M Y, h:i A', strtotime((string)$o['created_at']))) ?></p></div>
        <span class="pl-mc-badge <?= $mcBadge[$o['status']] ?? 'grey' ?>" style="margin-left:auto"><?= ac_e($o['status_label']) ?></span>
      </div>
      <dl class="pl-mc-dl">
        <dt><?= $o['kind'] === 'complaint' ? 'Type' : 'Reason' ?></dt><dd><?= ac_e($o['reason']) ?></dd>
        <?php if ($o['kind'] === 'report' || $t): ?><dt>About</dt><dd><?= ac_e($o['module_label']) ?><?= $t ? ': ' . ac_e($t['title']) : '' ?></dd><?php endif; ?>
        <?php if (trim((string)$o['description']) !== ''): ?><dt>Details</dt><dd style="white-space:pre-line"><?= ac_e($o['description']) ?></dd><?php endif; ?>
        <?php if ($o['attachment']): ?><dt>Attachment</dt><dd><a href="<?= ac_e($o['attachment']) ?>" target="_blank" rel="noopener">View file</a></dd><?php endif; ?>
        <?php if (!empty($o['resolution'])): ?><dt>Outcome</dt><dd><?= ac_e($o['resolution']) ?><?= $o['resolved_at'] ? ' on ' . ac_e(date('d M Y', strtotime((string)$o['resolved_at']))) : '' ?></dd><?php endif; ?>
        <?php if ($o['updated_at']): ?><dt>Last update</dt><dd><?= ac_e(date('d M Y, h:i A', strtotime((string)$o['updated_at']))) ?></dd><?php endif; ?>
      </dl>
      <?php if (in_array($o['status'], PL_REPORT_OPEN, true)): ?><p class="pl-mc-note">Our team is looking into this. You will get a notification when the status changes.</p><?php endif; ?>
    </section>

    <?php else: ?>
    <section class="pl-settings-card" style="margin-top:16px">
      <div class="pl-section-heading pl-cp-head">
        <div class="pl-section-icon blue"><i class="bi bi-shield-check"></i></div>
        <div><h2>My Complaints &amp; Reports</h2><p>Track what you sent to the PeopleLink team and its status.</p></div>
        <button type="button" class="pl-mc-btn" style="margin-left:auto" onclick="document.getElementById('mcForm').hidden=false;this.hidden=true"><i class="bi bi-plus-lg"></i> New complaint</button>
      </div>

      <form id="mcForm" class="pl-mc-form" action="my-complaints.php" method="POST" enctype="multipart/form-data" <?= $mcError ? '' : 'hidden' ?>>
        <input type="hidden" name="csrf" value="<?= ac_e(csrf_token()) ?>">
        <label>Complaint type
          <select name="reason" required>
            <option value="">Choose a type</option>
            <?php foreach ($mcTypes as $ty): ?><option<?= ($_POST['reason'] ?? '') === $ty ? ' selected' : '' ?>><?= ac_e($ty) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label>Describe the problem
          <textarea name="details" rows="5" maxlength="2000" required placeholder="What happened? Add dates, names or links that help us check it."><?= ac_e($_POST['details'] ?? '') ?></textarea>
        </label>
        <label><span>Screenshot or document <small>(optional, image or PDF)</small></span>
          <input type="file" name="attachment" accept="image/*,.pdf">
        </label>
        <div><button type="submit" class="pl-mc-btn">Send complaint</button></div>
      </form>

      <div class="pl-mc-tabs">
        <a href="?tab=complaint" class="<?= $mcTab === 'complaint' ? 'on' : '' ?>">Complaints <span><?= $mcCount['complaint'] ?? 0 ?></span></a>
        <a href="?tab=report" class="<?= $mcTab === 'report' ? 'on' : '' ?>">Reports <span><?= $mcCount['report'] ?? 0 ?></span></a>
      </div>

      <?php if (!$mcRows): ?>
        <p class="pl-mc-empty"><?= $mcTab === 'complaint' ? 'You have not sent any complaints.' : 'You have not reported anything. Use the Report button on a profile, job, listing or ad if something looks wrong.' ?></p>
      <?php else: ?>
      <div class="pl-mc-list">
        <?php foreach ($mcRows as $r): $o = pl_report_out($r); $t = mc_target($r); ?>
          <a class="pl-mc-item" href="?view=<?= (int)$o['id'] ?>">
            <span class="pl-mc-txt">
              <strong><?= ac_e($o['reason']) ?></strong>
              <small><?= $mcTab === 'report' ? ac_e($o['module_label']) . ($t ? ': ' . ac_e($t['title']) : '') : ac_e(mb_strimwidth((string)$o['description'], 0, 90, '…')) ?></small>
              <small>#<?= (int)$o['id'] ?> · <?= ac_e(date('d M Y', strtotime((string)$o['created_at']))) ?></small>
            </span>
            <span class="pl-mc-badge <?= $mcBadge[$o['status']] ?? 'grey' ?>"><?= ac_e($o['status_label']) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </section>
    <?php endif; ?>
  </div>
</main>
<style>
.pl-cp-back{display:inline-flex;align-items:center;gap:8px;color:#1261a8;font-weight:600;text-decoration:none}.pl-cp-back:hover{text-decoration:underline}
.pl-cp-head{display:flex !important;align-items:center;gap:14px;text-align:left !important;justify-content:flex-start !important;flex-wrap:wrap}.pl-cp-head>div:nth-child(2){text-align:left}
.pl-mc-alert{margin-top:14px;padding:12px 16px;border-radius:12px;font-weight:600}.pl-mc-alert.ok{background:#e9f7ee;color:#1b7a3d}.pl-mc-alert.err{background:#fdecec;color:#b42318}
.pl-mc-btn{display:inline-flex;align-items:center;gap:6px;border:0;border-radius:10px;background:#1261a8;color:#fff;font-weight:700;padding:10px 16px;cursor:pointer}.pl-mc-btn:hover{background:#0d4f8a}
.pl-mc-form{display:grid;gap:14px;margin-top:18px;padding:16px;border:1px solid #e4e8ee;border-radius:14px;background:#f8fafc}
.pl-mc-form[hidden]{display:none}
.pl-mc-form label{display:grid;gap:6px;font-weight:600;color:#1d2939}.pl-mc-form small{color:#667085;font-weight:400}
.pl-mc-form select,.pl-mc-form textarea,.pl-mc-form input[type=file]{width:100%;border:1px solid #d0d5dd;border-radius:10px;padding:10px 12px;font:inherit;font-weight:400;background:#fff}
.pl-mc-tabs{display:flex;gap:8px;margin:22px 0 12px;border-bottom:1px solid #e4e8ee}
.pl-mc-tabs a{padding:10px 14px;color:#475467;font-weight:600;text-decoration:none;border-bottom:3px solid transparent;margin-bottom:-1px}
.pl-mc-tabs a.on{color:#1261a8;border-color:#1261a8}.pl-mc-tabs a span{background:#eef4fb;color:#1261a8;border-radius:20px;padding:1px 8px;font-size:12px;margin-left:4px}
.pl-mc-list{display:grid;gap:10px}
.pl-mc-item{display:flex;align-items:center;gap:12px;justify-content:space-between;border:1px solid #e4e8ee;border-radius:14px;padding:12px 14px;text-decoration:none;color:inherit}.pl-mc-item:hover{border-color:#1261a8}
.pl-mc-txt{display:grid;gap:3px;min-width:0}.pl-mc-txt strong{color:#1d2939}.pl-mc-txt small{color:#667085;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pl-mc-badge{flex:none;border-radius:20px;padding:4px 12px;font-size:12.5px;font-weight:700;white-space:nowrap}
.pl-mc-badge.blue{background:#eef4fb;color:#1261a8}.pl-mc-badge.amber{background:#fff4e0;color:#b54708}.pl-mc-badge.green{background:#e9f7ee;color:#1b7a3d}.pl-mc-badge.grey{background:#f2f4f7;color:#475467}
.pl-mc-empty{color:#667085;margin:14px 0 4px}
.pl-mc-dl{display:grid;grid-template-columns:140px 1fr;gap:10px 16px;margin:18px 0 0}.pl-mc-dl dt{color:#667085;font-weight:600}.pl-mc-dl dd{margin:0;color:#1d2939}
.pl-mc-note{margin-top:16px;color:#475467;background:#f8fafc;border-radius:10px;padding:10px 14px}
@media (max-width:600px){.pl-mc-dl{grid-template-columns:1fr;gap:2px}.pl-mc-dl dd{margin-bottom:10px}.pl-mc-item{align-items:flex-start;flex-direction:column}}
</style>
<?php include __DIR__ . '/footer.php'; ?>
