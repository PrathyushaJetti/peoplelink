<?php
// Family Tree: members build and manage their own tree here (relatives, photos, connections, sharing).
// ?family=ID shows another family of the community once it is shared and approved.
require_once __DIR__ . '/_tree.php';
require_once dirname(__DIR__, 2) . '/matrimoney/includes/actions.php';
$ftH = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$ftX = ['user' => $mfUser, 'uid' => $mfUid, 'cid' => $mfCid, 'comm' => $mfComm];
$ftAdmin = pl_admin_can('members', 'view', $mfUser) && (!($ac = pl_admin_communities($mfUser)) || in_array($mfCid, $ac, true));
$ftAsk = isset($_GET['family']) ? (int)$_GET['family'] : null;

/* ---------- save ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = (string)($_POST['action'] ?? '');
    $allowed = ['family_tree_start', 'family_member_add', 'family_member_edit', 'family_member_remove', 'family_save', 'family_tree_share', 'family_tree_private'];
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) $r = ['error' => 'The photo is too large. Please choose a smaller one.'];
    elseif (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) $r = ['error' => 'Your session expired. Please try again.'];
    elseif (!in_array($do, $allowed, true)) $r = ['error' => 'Please try again.'];
    else {
        try { $r = $GLOBALS['PL_ACTIONS'][$do]['fn']($ftX); if (empty($r['error'])) pl_master_learn($_POST, $mfCid, $mfUid); }
        catch (Throwable $e) { error_log('PL family tree: ' . $e->getMessage()); $r = ['error' => 'Something went wrong. Please try again.']; }
    }
    if (!empty($r['error'])) $_SESSION['ft_old'] = ['do' => $do] + array_filter($_POST, 'is_string'); // the form opens again with what was typed
    flash($r['error'] ?? $r['message'], empty($r['error']) ? 'success' : 'error');
    $at = (int)($r['item']['id'] ?? $r['member_id'] ?? 0);
    header('Location: family-tree.php' . ($at ? '#p' . $at : '')); exit;
}

$fam = ft_family($mfUid, $mfCid, $ftAsk, $ftAdmin);
if (!$fam && $ftAsk) { flash('This family tree is private or not available.', 'error'); header('Location: family-tree.php'); exit; }
if (!$fam && ($mfUser['role'] ?? '') === 'admin') mf_no_family($mfUser, $mfComm);
$isOwner = $fam && (int)$fam['user_id'] === $mfUid;
$B = $fam ? pl_ft_build($fam, $isOwner || $ftAdmin) : null;
$C = $B['cards'] ?? []; $T = $B['tree'] ?? [];
$ftStart = !$fam || ($isOwner && !$T['head']);
$old = $_SESSION['ft_old'] ?? null; unset($_SESSION['ft_old']);
$public = $fam && pl_ft_public($fam);
$waiting = $isOwner ? count(array_filter($C, fn($c) => $c['status'] === 'pending')) : 0;
$ftName = $fam ? $fam['family_name'] . (stripos($fam['family_name'], 'family') === false ? ' Family' : '') : '';
$ftCsrf = '<input type="hidden" name="csrf" value="' . $ftH(csrf_token()) . '">';

/* one person */
$card = function (int $i) use (&$C, $ftH, $isOwner, $public): string {
    $c = $C[$i]; $rows = '';
    $labelled = in_array(PL_FT_RELS[$c['relationship']][0] ?? '', ['great', 'grand'], true); // the side is written above them
    foreach ([['fa-link', $labelled ? '' : $c['note']], ['fa-graduation-cap', $c['education']], ['fa-briefcase', $c['work']], ['fa-calendar-days', $c['dob']], ['fa-phone', $c['phone']], ['fa-location-dot', $c['address']]] as [$ic, $v])
        if ($v !== '') $rows .= '<li><i class="fa-solid ' . $ic . '" aria-hidden="true"></i><span>' . $ftH($v) . '</span></li>';
    $name = ($c['late'] ? 'Late ' : '') . $c['name'];
    return '<article class="pft-card k-' . $c['kind'] . '" id="p' . $i . '" data-id="' . $i . '" data-parents="' . implode(',', $c['parents']) . '">'
        . '<span class="pft-badge">' . $ftH($c['badge']) . '</span>'
        . '<button type="button" class="pft-photo" data-view="' . $i . '" aria-label="View ' . $ftH($name) . '">' . ($c['thumb'] !== '' ? '<img src="' . $ftH($c['thumb']) . '" alt="">' : '<span>' . $ftH(ft_initials($c['name'])) . '</span>') . '</button>'
        . '<div class="pft-info"><button type="button" class="pft-name" data-view="' . $i . '">' . $ftH($name) . '</button>' . ($rows ? '<ul>' . $rows . '</ul>' : ($isOwner ? '<button type="button" class="pft-fill" data-edit="' . $i . '">Add details</button>' : ''))
        . ($isOwner && $public && $c['status'] === 'pending' ? '<em class="pft-wait">Waiting for approval</em>' : '') . '</div>'
        . ($isOwner ? '<button type="button" class="pft-edit" data-edit="' . $i . '" aria-label="Edit ' . $ftH($name) . '"><i class="fa-solid fa-pen" aria-hidden="true"></i></button>' : '') . '</article>';
};
$heart = '<i class="fa-solid fa-heart pft-heart" aria-hidden="true"></i>';
$couple = fn(array $ids) => '<div class="pft-couple">' . implode($heart, array_map($card, $ids)) . '</div>';
/* a relative with husband / wife and children */
$branch = function (array $b) use (&$branch, $couple): string {
    return '<div class="pft-branch">' . $couple(array_merge([$b['p']], $b['spouses'])) . ($b['kids'] ? '<div class="pft-kids">' . implode('', array_map($branch, $b['kids'])) . '</div>' : '') . '</div>';
};
$side = fn(array $list, string $cls) => '<div class="pft-side ' . $cls . '">' . implode('', array_map($branch, $list)) . '</div>';
$sides = function (array $g, string $none) use ($couple): string {
    $h = '';
    foreach (['Father' => 'Father’s side', 'Mother' => 'Mother’s side', '' => $none] as $k => $label) if (!empty($g[$k])) $h .= '<div class="pft-line"><span class="pft-label">' . $label . '</span>' . $couple($g[$k]) . '</div>';
    return $h ? '<div class="pft-lines2">' . $h . '</div>' : '';
};
$spouseWord = $fam && $T['head'] && $C[$T['head']]['gender'] === 'Female' ? 'husband' : 'wife';

include 'header.php';
?>
<link rel="stylesheet" href="tree.css?v=1">
<?php if ($f = flash()): ?><div class="pft-flash<?= $f[1] === 'error' ? ' is-error' : '' ?>" role="status"><i class="fa-solid <?= $f[1] === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check' ?>" aria-hidden="true"></i><?= $ftH($f[0]) ?></div><?php endif; ?>

<main class="pft">
<?php if ($ftStart):
    $m = pl_my_member($mfUid, $mfCid) ?? [];
    $sv = fn($k) => $ftH($old[$k] ?? ($m[$k] ?? ''));
    $words = preg_split('/\s+/', trim((string)$mfUser['name'])); ?>
    <section class="pft-start">
        <div class="pft-start-head">
            <h1><i class="fa-solid fa-leaf" aria-hidden="true"></i> Start your family tree</h1>
            <p>Begin with yourself. Next you can add your parents, husband or wife, children, brothers, sisters and other relatives, each with a photo. Only you can see the tree until you share it.</p>
        </div>
        <form method="post" action="family-tree.php" enctype="multipart/form-data" class="pft-form" data-photo-form>
            <?= $ftCsrf ?><input type="hidden" name="action" value="family_tree_start">
            <div class="pft-pick"><label class="pft-pic"><img alt="" hidden><span><i class="fa-solid fa-camera" aria-hidden="true"></i></span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label><div><b>Your photo</b><small>JPG, PNG or WEBP</small></div></div>
            <div class="pft-grid">
                <label>Full name <b>*</b><input name="full_name" required maxlength="120" value="<?= $ftH($old['full_name'] ?? $m['full_name'] ?? $mfUser['name']) ?>"></label>
                <label>Family name / surname <b>*</b><input name="family_name" required maxlength="120" value="<?= $ftH($old['family_name'] ?? $fam['family_name'] ?? (count($words) > 1 ? end($words) : '')) ?>"></label>
                <label>Gender <b>*</b><select name="gender" required><option value="">Choose</option><?php foreach (PL_GENDERS as $g): ?><option<?= ($old['gender'] ?? $m['gender'] ?? '') === $g ? ' selected' : '' ?>><?= $g ?></option><?php endforeach; ?></select></label>
                <label>Date of birth<input type="date" name="dob" max="<?= date('Y-m-d') ?>" value="<?= $sv('dob') ?>"></label>
                <label>Education<input name="education" maxlength="255" value="<?= $sv('education') ?>" placeholder="M.Tech"></label>
                <label>Occupation<input name="occupation" maxlength="255" value="<?= $sv('occupation') ?>" placeholder="Software Engineer"></label>
                <label>Company / work place<input name="work_place" maxlength="255" value="<?= $ftH($old['work_place'] ?? '') ?>" placeholder="Hyderabad"></label>
                <label>Mobile number<input type="tel" name="phone" maxlength="16" value="<?= $ftH($old['phone'] ?? $m['phone'] ?? $mfUser['phone'] ?? '') ?>"></label>
                <label>Native place<input name="native_place" maxlength="120" value="<?= $ftH($old['native_place'] ?? $fam['native_place'] ?? '') ?>"></label>
                <label>City<input name="city" maxlength="120" value="<?= $ftH($old['city'] ?? $fam['city'] ?? $m['city'] ?? '') ?>"></label>
                <label class="is-wide">Address<input name="address" maxlength="300" value="<?= $sv('address') ?>"></label>
            </div>
            <div class="pft-foot"><button class="pft-btn">Create my family tree</button></div>
        </form>
    </section>
<?php else: $S = $B['summary']; ?>
    <section class="pft-panel">
        <div class="pft-fam">
            <h1><?= $ftH($ftName) ?></h1>
            <p><span><i class="fa-solid fa-users" aria-hidden="true"></i><?= $ftH($mfComm['name']) ?></span><?php if ($fam['native_place'] ?: $fam['city']): ?><span><i class="fa-solid fa-location-dot" aria-hidden="true"></i><?= $ftH($fam['native_place'] ?: $fam['city']) ?></span><?php endif; ?></p>
        </div>
        <?php if ($isOwner): ?>
        <div class="pft-acts">
            <button type="button" class="pft-btn" data-add=""><i class="fa-solid fa-plus" aria-hidden="true"></i>Add family member</button>
            <button type="button" class="pft-btn is-line" data-open="pftFamily">Edit family details</button>
        </div>
        <?php $st = !$fam['tree_active'] ? ['is-no', 'fa-eye-slash', 'The admin has hidden this tree. Only you can see it.', null]
            : ($public ? ['is-on', 'fa-users', 'Shared with ' . $mfComm['name'] . ' members.' . ($waiting ? ' ' . $waiting . ($waiting === 1 ? ' change is' : ' changes are') . ' waiting for approval.' : ''), ['family_tree_private', 'Make it private']]
            : ($fam['tree_status'] === 'pending' ? ['is-wait', 'fa-clock', 'Waiting for the admin’s approval. Only you can see the tree now.', ['family_tree_private', 'Keep it private']]
            : ($fam['tree_status'] === 'rejected' ? ['is-no', 'fa-circle-exclamation', 'The admin did not approve sharing this tree. Check the details and send it again.', ['family_tree_share', 'Send again']]
            : ['', 'fa-lock', 'Only you can see this tree.', $S['total'] > 1 ? ['family_tree_share', 'Share with my community'] : null]))); ?>
        <div class="pft-share <?= $st[0] ?>">
            <p><i class="fa-solid <?= $st[1] ?>" aria-hidden="true"></i><?= $ftH($st[2]) ?></p>
            <?php if ($st[3]): ?><form method="post" action="family-tree.php"><?= $ftCsrf ?><input type="hidden" name="action" value="<?= $st[3][0] ?>"><button<?= $st[3][0] === 'family_tree_share' ? ' data-confirm="Share this family tree with ' . $ftH($mfComm['name']) . ' members? They will see names, photos, education and work. Full dates of birth stay hidden."' : '' ?>><?= $st[3][1] ?></button></form><?php endif; ?>
            <?php if ($public || $fam['tree_status'] === 'pending'): ?><a href="../m-f-registration/family-profile.php#familyPrivacyForm">Mobile and address privacy</a><?php endif; ?>
        </div>
        <?php elseif ($ftAdmin): ?><div class="pft-share"><p><i class="fa-solid fa-user-shield" aria-hidden="true"></i>Admin view. Family tree status: <?= $ftH(ft_status($fam)) ?>.</p></div><?php endif; ?>
    </section>

    <section class="pft-tree" id="pftTree" aria-label="Family tree">
        <svg class="pft-svg" aria-hidden="true"></svg>
        <h2 class="pft-title"><i class="fa-solid fa-leaf" aria-hidden="true"></i> <?= $isOwner ? 'My Family Tree' : 'Family Tree' ?> <i class="fa-solid fa-leaf is-flip" aria-hidden="true"></i></h2>

        <?= $sides($T['great'], 'Great-grandparents') ?>
        <?= $sides($T['grand'], 'Grandparents') ?>
        <?php if ($S['ancestors'] === 0): ?><p class="pft-none">No ancestors recorded yet.<?php if ($isOwner): ?> <button type="button" data-add="Father">Add your ancestors</button> to see them here.<?php endif; ?></p><?php endif; ?>
        <?php if ($T['parents'] || $T['uncles']['Father'] || $T['uncles']['Mother']): ?>
        <div class="pft-row">
            <?= $side($T['uncles']['Father'], 'is-left') ?>
            <div class="pft-mid"><?php if ($T['parents']): ?><span class="pft-label">Parents</span><?= $couple($T['parents']) ?><?php endif; ?>
                <?php if ($isOwner && count($T['parents']) === 1): $miss = $C[$T['parents'][0]]['relationship'] === 'Father' ? 'Mother' : 'Father'; ?><button type="button" class="pft-add" data-add="<?= $miss ?>"><i class="fa-solid fa-plus" aria-hidden="true"></i>Add <?= strtolower($miss) ?></button><?php endif; ?></div>
            <?= $side($T['uncles']['Mother'], 'is-right') ?>
        </div>
        <?php endif; ?>

        <?php $half = (int)ceil(count($T['siblings']) / 2); ?>
        <div class="pft-row is-main">
            <?= $side(array_slice($T['siblings'], 0, $half), 'is-left') ?>
            <div class="pft-mid">
                <?php if ($T['head']): ?><span class="pft-pill" data-top="<?= $T['head'] ?>">Head of the family</span><?php endif; ?>
                <div class="pft-couple is-stack"><?= implode($heart, array_map($card, array_merge($T['head'] ? [$T['head']] : [], $T['spouses']))) ?></div>
                <?php if ($isOwner && !$T['spouses']): ?><button type="button" class="pft-add" data-add="Spouse"><i class="fa-solid fa-plus" aria-hidden="true"></i>Add <?= $spouseWord ?></button><?php endif; ?>
            </div>
            <?= $side(array_slice($T['siblings'], $half), 'is-right') ?>
        </div>

        <?php if ($T['children'] || $isOwner): ?>
        <div class="pft-down<?= $T['children'] ? '' : ' is-empty' ?>">
            <?php if ($T['children']): ?><span class="pft-label">Children</span><div class="pft-children"><?= implode('', array_map($branch, $T['children'])) ?></div><?php endif; ?>
            <?php if ($isOwner): ?><button type="button" class="pft-add" data-add="Son"><i class="fa-solid fa-plus" aria-hidden="true"></i>Add <?= $T['children'] ? 'another child' : 'a child' ?></button><?php endif; ?>
        </div>
        <?php endif; ?>

        <?php foreach (['inlaws' => ucfirst($spouseWord) . '’s parents', 'others' => 'Other relatives'] as $k => $label): if (!$T[$k]) continue; ?>
        <div class="pft-extra"><h3><?= $label ?></h3><div class="pft-children"><?= implode('', array_map($card, $T[$k])) ?></div></div>
        <?php endforeach; ?>

        <?php $kinds = array_unique(array_column($C, 'kind')); ?>
        <ul class="pft-legend" aria-label="Legend"><li class="is-h">Legend</li>
            <?php foreach (['elder' => 'Parents & grandparents', 'head' => 'Head', 'wife' => 'Wife', 'husband' => 'Husband', 'sibling' => 'Brother / sister', 'daughter' => 'Daughter', 'son' => 'Son', 'relative' => 'Other relative'] as $k => $l) if (in_array($k, $kinds, true)): ?><li><i class="dot k-<?= $k ?>"></i><?= $l ?></li><?php endif; ?>
            <li><i class="fa-solid fa-heart" aria-hidden="true"></i>Married couple</li><li><i class="fa-solid fa-arrow-down" aria-hidden="true"></i>Parent to child</li></ul>
    </section>

    <section class="pft-sum" aria-label="Family summary">
        <h2>Family summary</h2>
        <dl><?php foreach ([['fa-users', $S['total'], 'Total members', 'c1'], ['fa-person', $S['male'], 'Male members', 'c2'], ['fa-person-dress', $S['female'], 'Female members', 'c3'], ['fa-scroll', $S['ancestors'], 'Ancestors', 'c4']] as [$ic, $n, $l, $k]): ?>
            <div><i class="fa-solid <?= $ic ?> <?= $k ?>" aria-hidden="true"></i><dd><?= $n ?></dd><dt><?= $l ?></dt></div><?php endforeach; ?></dl>
    </section>

    <dialog class="pft-dlg" id="pftView" aria-labelledby="pvName"><button type="button" class="pft-x" data-close aria-label="Close">×</button>
        <div class="pv-pic"></div><p class="pv-rel"></p><h2 id="pvName"></h2><ul class="pv-rows"></ul>
        <?php if ($isOwner): ?><div class="pv-more"></div><div class="pft-foot"><button type="button" class="pft-btn" id="pvEdit">Edit details</button>
            <form method="post" action="family-tree.php" id="pvDel"><?= $ftCsrf ?><input type="hidden" name="action" value="family_member_remove"><input type="hidden" name="id"><button class="pft-btn is-red">Remove</button></form></div><?php endif; ?></dialog>

    <?php if ($isOwner): ?>
    <dialog class="pft-dlg is-form" id="pftForm" aria-labelledby="pfTitle"><button type="button" class="pft-x" data-close aria-label="Close">×</button>
        <h2 id="pfTitle">Add family member</h2>
        <form method="post" action="family-tree.php" enctype="multipart/form-data" class="pft-form" data-photo-form>
            <?= $ftCsrf ?><input type="hidden" name="action" value="family_member_add"><input type="hidden" name="id">
            <div class="pft-pick"><label class="pft-pic"><img alt="" hidden><span><i class="fa-solid fa-camera" aria-hidden="true"></i></span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label><div><b>Photo</b><small>JPG, PNG or WEBP</small><label class="pft-tick" id="pfNoPhoto" hidden><input type="checkbox" name="remove_photo" value="1">Remove this photo</label></div></div>
            <div class="pft-grid">
                <label id="pfRelBox">Relationship to <?= $ftH($C[$T['head']]['name']) ?> <b>*</b><select name="relationship" required><option value="">Choose</option>
                    <?php foreach (PL_FT_GROUPS as $g => $list): ?><optgroup label="<?= $ftH($g) ?>"><?php foreach ($list as $r): ?><option value="<?= $ftH($r) ?>"><?= $ftH($r === 'Spouse' ? ucfirst($spouseWord) : ($r === 'Other' ? 'Other relative' : $r)) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></label>
                <label id="pfConBox" hidden>Connected as<select name="connect"></select></label>
                <label>Full name <b>*</b><input name="full_name" required maxlength="120"></label>
                <label id="pfSexBox" hidden>Gender <b>*</b><select name="gender"><option value="">Choose</option><?php foreach (PL_GENDERS as $g): ?><option><?= $g ?></option><?php endforeach; ?></select></label>
                <label>Date of birth<input type="date" name="dob" max="<?= date('Y-m-d') ?>"></label>
                <label>Education<input name="education" maxlength="255" placeholder="B.Tech"></label>
                <label>Occupation<input name="occupation" maxlength="255" placeholder="Student"></label>
                <label>Company, college or place<input name="work_place" maxlength="255" placeholder="Hyderabad"></label>
                <label>Mobile number<input type="tel" name="phone" maxlength="16"></label>
                <label class="is-wide">Address<input name="address" maxlength="300"></label>
                <?php $home = $C[$T['head']]['address'] ?: trim((string)$fam['address']); if ($home !== ''): ?><button type="button" class="pft-same is-wide" data-same="<?= $ftH($home) ?>">Use the family address</button><?php endif; ?>
                <input type="hidden" name="life_status" value="Living"><label class="pft-tick is-wide" id="pfLate"><input type="checkbox" name="life_status" value="Deceased">This person has passed away</label>
            </div>
            <div class="pft-foot"><button class="pft-btn">Save</button><button type="button" class="pft-btn is-line" data-close>Cancel</button></div>
        </form></dialog>

    <dialog class="pft-dlg is-form" id="pftFamily" aria-labelledby="pfmTitle"><button type="button" class="pft-x" data-close aria-label="Close">×</button>
        <h2 id="pfmTitle">Family details</h2>
        <form method="post" action="family-tree.php" class="pft-form"><?= $ftCsrf ?><input type="hidden" name="action" value="family_save">
            <div class="pft-grid"><?php foreach (['family_name' => ['Family name / surname', 1], 'native_place' => ['Native place', 0], 'city' => ['City', 0], 'state' => ['State', 0]] as $k => [$l, $req]): ?>
                <label><?= $l ?><?= $req ? ' <b>*</b>' : '' ?><input name="<?= $k ?>" maxlength="120"<?= $req ? ' required' : '' ?> value="<?= $ftH($fam[$k]) ?>"></label><?php endforeach; ?>
                <label class="is-wide">Address<input name="address" maxlength="300" value="<?= $ftH($fam['address']) ?>"></label></div>
            <div class="pft-foot"><button class="pft-btn">Save</button><button type="button" class="pft-btn is-line" data-close>Cancel</button></div>
        </form></dialog>
    <?php endif; ?>

    <script type="application/json" id="pftData"><?php
        $con = []; if ($isOwner) foreach (array_keys(PL_FT_RELS) as $r) if ($o = pl_ft_connections($r, $B['rows'])) $con[$r] = $o;
        echo json_encode(['people' => (object)$C, 'connect' => (object)$con, 'sex' => array_map(fn($r) => $r[1], PL_FT_RELS), 'old' => $old], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?></script>
<?php endif; ?>
</main>
<script src="tree.js?v=1" defer></script>
<?php include 'footer.php'; ?>
