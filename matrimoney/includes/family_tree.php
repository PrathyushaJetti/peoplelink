<?php
// Family Tree: relationships, how relatives connect to each other, checks, sharing and the tree itself.
// Used by the website (first/family-tree/family-tree.php) and the app API (ext/members_api.php).

/* relationship to the head => [group, gender (null = ask), connected through]
   connected through: 'side' = father's / mother's side, 'spouse:X' = husband or wife of X, 'child:X' = son or daughter of X */
const PL_FT_RELS = [
    'Great-grandfather' => ['great', 'Male', 'side'], 'Great-grandmother' => ['great', 'Female', 'side'],
    'Grandfather' => ['grand', 'Male', 'side'], 'Grandmother' => ['grand', 'Female', 'side'],
    'Father' => ['parents', 'Male', ''], 'Mother' => ['parents', 'Female', ''],
    'Spouse' => ['spouse', null, ''],
    'Son' => ['children', 'Male', ''], 'Daughter' => ['children', 'Female', ''],
    'Daughter-in-law' => ['children', 'Female', 'spouse:Son'], 'Son-in-law' => ['children', 'Male', 'spouse:Daughter'],
    'Grandson' => ['grandchildren', 'Male', 'child:Son,Daughter'], 'Granddaughter' => ['grandchildren', 'Female', 'child:Son,Daughter'],
    'Brother' => ['siblings', 'Male', ''], 'Sister' => ['siblings', 'Female', ''],
    'Sister-in-law' => ['siblings', 'Female', 'spouse:Brother'], 'Brother-in-law' => ['siblings', 'Male', 'spouse:Sister'],
    'Nephew' => ['siblings', 'Male', 'child:Brother,Sister'], 'Niece' => ['siblings', 'Female', 'child:Brother,Sister'],
    'Uncle' => ['uncles', 'Male', 'side,spouse:Aunt'], 'Aunt' => ['uncles', 'Female', 'side,spouse:Uncle'],
    'Cousin' => ['uncles', null, 'child:Uncle,Aunt'],
    'Father-in-law' => ['inlaws', 'Male', ''], 'Mother-in-law' => ['inlaws', 'Female', ''],
    'Other' => ['others', null, ''],
];
const PL_FT_GROUPS = ['Parents & grandparents' => ['Father', 'Mother', 'Grandfather', 'Grandmother', 'Great-grandfather', 'Great-grandmother'],
    'Husband or wife' => ['Spouse'], 'Children & grandchildren' => ['Son', 'Daughter', 'Daughter-in-law', 'Son-in-law', 'Grandson', 'Granddaughter'],
    'Brothers & sisters' => ['Brother', 'Sister', 'Brother-in-law', 'Sister-in-law', 'Nephew', 'Niece'],
    'Other relatives' => ['Uncle', 'Aunt', 'Cousin', 'Father-in-law', 'Mother-in-law', 'Other']];
const PL_FT_MAX = 150; // people in one tree

function pl_ft_rel(array $m): string { return (int)$m['is_head'] === 1 ? 'Self' : (string)$m['relationship']; }
function pl_ft_members(int $famId, bool $own): array {
    $all = rows('SELECT * FROM family_members WHERE family_id=?' . ($own ? '' : " AND ((status='approved' AND is_active=1) OR is_head=1)") . ' ORDER BY is_head DESC, sort_order, dob IS NULL, dob, id', [$famId]);
    // the head keeps the place in the tree while a change waits for approval, without the details
    if (!$own) foreach ($all as &$m) if ($m['status'] !== 'approved' || !$m['is_active'])
        $m = ['full_name' => 'Details being updated', 'photo' => null, 'education' => null, 'occupation' => null, 'work_place' => null, 'phone' => null, 'email' => null, 'address' => null, 'dob' => null, 'life_status' => 'Living'] + $m;
    return $all;
}
function pl_ft_privacy(array $fam): array { return ((json_decode($fam['details'] ?? '', true) ?: [])['privacy'] ?? []) + ['show_mobile' => false, 'show_email' => false, 'show_address' => false, 'show_family_members' => true, 'allow_contact' => true]; }
/* other members of the community may open this tree */
function pl_ft_public(array $fam): bool {
    return $fam['status'] === 'approved' && $fam['is_active'] && $fam['tree_status'] === 'approved' && $fam['tree_active'] && !empty(pl_ft_privacy($fam)['show_family_members']);
}

/* the ways a relative can be connected: ['side:Father' => "Father's side", 'm:12' => 'Wife of Ravi'] */
function pl_ft_connections(string $rel, array $members, int $skipId = 0): array {
    $out = [];
    foreach (explode(',', preg_replace('/,(?=[A-Z])/', '|', PL_FT_RELS[$rel][2] ?? '')) as $way) {
        if ($way === 'side') { $out += ['side:Father' => 'Father’s side', 'side:Mother' => 'Mother’s side']; continue; }
        if (!str_contains($way, ':')) continue;
        [$how, $list] = explode(':', $way); $list = explode('|', $list);
        $sex = PL_FT_RELS[$rel][1];
        $word = $how === 'spouse' ? ($sex === 'Male' ? 'Husband of ' : 'Wife of ') : ($sex === 'Male' ? 'Son of ' : ($sex === 'Female' ? 'Daughter of ' : 'Son or daughter of '));
        foreach ($members as $m) if ((int)$m['id'] !== $skipId && in_array(pl_ft_rel($m), $list, true) && ($how === 'child' || empty($m['link_member_id']))) $out['m:' . $m['id']] = $word . $m['full_name'];
    }
    return $out;
}

/* relationship rules on top of the normal field checks; returns an error or null and completes $cols */
function pl_ft_check(array $fam, array &$cols, ?array $old, array $in): ?string {
    $all = pl_ft_members((int)$fam['id'], true); $id = (int)($old['id'] ?? 0);
    $head = null; foreach ($all as $m) if ((int)$m['is_head'] === 1) $head = $m;
    if (!$old && count($all) >= PL_FT_MAX) return 'A family tree can have up to ' . PL_FT_MAX . ' people.';
    $isHead = $old ? (int)$old['is_head'] === 1 : ($cols['relationship'] ?? '') === 'Self';
    if ($isHead) {
        if (!$old && $head) return 'The head of the family is already added.';
        $cols['relationship'] = 'Self'; $cols['is_head'] = 1; $cols['link_member_id'] = null; $cols['family_side'] = null;
    } else {
        $rel = $cols['relationship'] ?? (string)($old['relationship'] ?? '');
        if (!isset(PL_FT_RELS[$rel])) return 'Choose the relationship.';
        $cols['is_head'] = 0;
        if (PL_FT_RELS[$rel][1]) $cols['gender'] = PL_FT_RELS[$rel][1];
        elseif (empty($cols['gender']) && empty($old['gender']) && $rel === 'Spouse' && $head) $cols['gender'] = $head['gender'] === 'Female' ? 'Male' : 'Female';
        // connection: "connect" from the form, or link_member_id / family_side from the app
        $opts = pl_ft_connections($rel, $all, $id);
        $sent = array_key_exists('connect', $in) || array_key_exists('link_member_id', $in) || array_key_exists('family_side', $in);
        $keep = $old && $rel === $old['relationship'] && !$sent;
        $c = $keep ? (!empty($old['link_member_id']) ? 'm:' . $old['link_member_id'] : (!empty($old['family_side']) ? 'side:' . $old['family_side'] : ''))
            : (string)($in['connect'] ?? (!empty($in['link_member_id']) ? 'm:' . (int)$in['link_member_id'] : (!empty($in['family_side']) ? 'side:' . $in['family_side'] : '')));
        if ($c !== '' && !isset($opts[$c])) { if ($sent) return 'Choose how ' . ($cols['full_name'] ?? $old['full_name'] ?? 'this person') . ' is connected to the family.'; $c = ''; }
        if ($c === '' && count($opts) === 1) $c = array_key_first($opts);
        if ($c === '' && isset($in['connect']) && isset($opts['side:Father'])) return 'Choose father’s side or mother’s side.';
        $cols['link_member_id'] = str_starts_with($c, 'm:') ? (int)substr($c, 2) : null;
        $cols['family_side'] = str_starts_with($c, 'side:') ? substr($c, 5) : null;
        // one father, one mother, one grandfather on each side ...
        if (in_array($rel, ['Father', 'Mother', 'Father-in-law', 'Mother-in-law', 'Grandfather', 'Grandmother'], true))
            foreach ($all as $m) if ((int)$m['id'] !== $id && $m['relationship'] === $rel && (!str_starts_with($rel, 'Grand') || (string)$m['family_side'] === (string)$cols['family_side']))
                return $rel . ($cols['family_side'] ? ' (' . strtolower($opts['side:' . $cols['family_side']]) . ')' : '') . ' is already added: ' . $m['full_name'] . '. Edit that person instead.';
    }
    $dob = array_key_exists('dob', $cols) ? $cols['dob'] : ($old['dob'] ?? null);
    if ($dob && ($dob > date('Y-m-d') || $dob < '1800-01-01')) return 'Check the date of birth.';
    $rel = $cols['relationship'] ?? $old['relationship']; $g = $isHead ? '' : PL_FT_RELS[$rel][0];
    if ($dob && $head && !empty($head['dob']) && !$isHead) {
        if (in_array($g, ['parents', 'grand', 'great'], true) && $dob >= $head['dob']) return $rel . '’s date of birth must be before ' . $head['full_name'] . '’s.';
        if (in_array($rel, ['Son', 'Daughter', 'Grandson', 'Granddaughter'], true) && $dob <= $head['dob']) return $rel . '’s date of birth must be after ' . $head['full_name'] . '’s.';
    }
    if ($dob && $isHead) foreach ($all as $m) {
        if (!$m['dob'] || (int)$m['id'] === $id) continue;
        if (in_array($m['relationship'], ['Father', 'Mother', 'Grandfather', 'Grandmother'], true) && $m['dob'] >= $dob) return 'Check the date of birth: ' . $m['full_name'] . ' (' . strtolower($m['relationship']) . ') is younger.';
        if (in_array($m['relationship'], ['Son', 'Daughter', 'Grandson', 'Granddaughter'], true) && $m['dob'] <= $dob) return 'Check the date of birth: ' . $m['full_name'] . ' (' . strtolower($m['relationship']) . ') is older.';
    }
    return null;
}

/* after a change: drop connections that no longer make sense and keep the family record in step with the head */
function pl_ft_tidy(int $famId): void {
    $all = pl_ft_members($famId, true); $byId = array_column($all, null, 'id');
    foreach ($all as $m) {
        if ((int)$m['is_head'] === 1) { db()->prepare('UPDATE families SET head_name=? WHERE id=? AND head_name<>?')->execute([$m['full_name'], $famId, $m['full_name']]); continue; }
        if (empty($m['link_member_id'])) continue;
        $to = $byId[$m['link_member_id']] ?? null;
        if (!$to || !preg_match('/(spouse|child):[A-Za-z,]*\b' . preg_quote(pl_ft_rel($to), '/') . '\b/', PL_FT_RELS[$m['relationship']][2] ?? '')) db()->prepare('UPDATE family_members SET link_member_id=NULL WHERE id=?')->execute([$m['id']]);
    }
}

/* starts a tree: the member becomes the head of the family. The tree stays private until the member shares it. */
function pl_ft_start(array $x, array $in, array $files): array {
    $fam = pl_my_family($x['uid'], $x['cid']);
    if ($fam && scalar('SELECT COUNT(*) FROM family_members WHERE family_id=? AND is_head=1', [$fam['id']])) return ['error' => 'You already have a family tree.', 'code' => 'CONFLICT'];
    $FE = pl_entity('family'); $ME = pl_entity('family_member');
    foreach (['full_name' => 'Enter your full name.', 'family_name' => 'Enter your family name or surname.', 'gender' => 'Choose your gender.'] as $k => $msg) if (trim((string)($in[$k] ?? '')) === '') return ['error' => $msg, 'code' => 'VALIDATION_ERROR'];
    $m = array_intersect_key($in, array_flip(['full_name', 'gender', 'dob', 'education', 'occupation', 'work_place', 'phone', 'address'])) + ['family_id' => $fam['id'] ?? 0, 'relationship' => 'Self', 'is_head' => 1];
    if ($e = pl_ft_phone($m)) return ['error' => $e, 'code' => 'VALIDATION_ERROR'];
    [$mc, $err] = pl_entity_input($ME, $m, array_intersect_key($files, ['photo' => 1]), false);
    if (!$err && !empty($mc['dob']) && ($mc['dob'] > date('Y-m-d') || $mc['dob'] < '1900-01-01')) $err = 'Check your date of birth.';
    $f = ['family_name' => $in['family_name'], 'head_name' => $in['full_name']] + array_intersect_key($in, array_flip(['native_place', 'address', 'city', 'state']));
    [$fc, $err2] = $err ? [null, $err] : pl_entity_input($FE, $f, [], false, $fam, !$fam);
    if ($err2) { pl_delete_file($mc['photo'] ?? null); return ['error' => $err2, 'code' => 'VALIDATION_ERROR']; }
    $meta = ['community_id' => $x['cid'], 'user_id' => $x['uid'], 'created_by' => $x['uid'], 'status' => 'pending'];
    $GLOBALS['PL_AN_QUIET'] = true; // private until it is shared
    if ($fam) { pl_entity_update($FE, (int)$fam['id'], $fc); $fid = (int)$fam['id']; }
    else $fid = pl_entity_insert($FE, $fc + ['details' => json_encode(['privacy' => ['show_family_members' => false]])], $meta + ['tree_status' => 'none']);
    $mid = pl_entity_insert($ME, ['family_id' => $fid] + $mc, $meta);
    $GLOBALS['PL_AN_QUIET'] = false;
    pl_audit('app_create', 'family', $fid, $fc['family_name'] ?? '', $x['cid']);
    return ['message' => 'Your family tree is ready. Now add your family.', 'family_id' => $fid, 'member_id' => $mid];
}
function pl_ft_phone(array &$in): ?string {
    if (!isset($in['phone']) || trim((string)$in['phone']) === '') return null;
    $in['phone'] = preg_replace('/[^\d+]/', '', (string)$in['phone']);
    return preg_match('/^\+?\d{10,15}$/', $in['phone']) ? null : 'Enter a valid mobile number (10 digits).';
}

/* sharing: the admin approves the tree before the community can open it */
function pl_ft_share(array $x, bool $on): array {
    $f = pl_my_family($x['uid'], $x['cid']);
    if (!$f) return ['error' => 'Start your family tree first.', 'code' => 'PROFILE_REQUIRED'];
    if ($on && pl_ft_public($f)) return ['error' => 'Your family tree is already shared.', 'code' => 'CONFLICT'];
    if ($on && !scalar('SELECT COUNT(*) FROM family_members WHERE family_id=? AND is_head=0', [$f['id']])) return ['error' => 'Add at least one family member before sharing.', 'code' => 'VALIDATION_ERROR'];
    $d = json_decode($f['details'] ?? '', true) ?: [];
    $d['privacy'] = ['show_family_members' => $on] + pl_ft_privacy($f);
    if ($on) $d['tree_submitted_at'] = date('c');
    db()->prepare('UPDATE families SET details=?, tree_status=?, status=IF(status=\'rejected\' AND ?=1, \'pending\', status) WHERE id=?')->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $on ? 'pending' : 'none', (int)$on, $f['id']]);
    db()->prepare('UPDATE members SET family_visibility=? WHERE user_id=? AND community_id=?')->execute([$on ? 'members' : 'private', $x['uid'], $x['cid']]);
    pl_audit($on ? 'app_tree_submit' : 'app_tree_private', 'family_tree', (int)$f['id'], $f['family_name'], $x['cid']);
    if ($on && function_exists('admin_notify')) admin_notify('member', 'New family tree waiting for approval', $f['head_name'] . ' wants to share the “' . $f['family_name'] . '” family tree with the community.', 'admin/manage.php?e=family_tree&view=' . (int)$f['id'], $x['cid'], 'family_tree', (int)$f['id']);
    return ['message' => $on ? 'Sent to the admin. Your community can see the tree once it is approved.' : 'Your family tree is private again.', 'tree_status' => $on ? 'pending' : 'none'];
}
/* a person was added or changed in a tree the community can already see */
function pl_ft_review(array $fam, string $name, bool $new): void {
    if (pl_ft_public($fam) && function_exists('admin_notify')) admin_notify('member', 'Family tree change waiting for approval', $fam['head_name'] . ' ' . ($new ? 'added' : 'updated') . ' “' . $name . '” in the “' . $fam['family_name'] . '” family tree.',
        'admin/manage.php?e=family_member&status=pending', (int)$fam['community_id'], 'family_tree', (int)$fam['id'], 1800);
}

/* ---------- the tree ---------- */

/* one person as shown on a card */
function pl_ft_card(array $m, array $ctx): array {
    $rel = pl_ft_rel($m); $own = $ctx['own']; $p = $ctx['priv'];
    $female = ($m['gender'] ?? '') === 'Female';
    $badge = $rel === 'Self' ? 'Head' : ($rel === 'Spouse' ? ($female ? 'Wife' : 'Husband') : ($rel === 'Other' ? 'Relative' : $rel));
    $g = PL_FT_RELS[$rel][0] ?? 'head';
    $kind = $rel === 'Self' ? 'head' : ($rel === 'Spouse' ? ($female ? 'wife' : 'husband') : ($rel === 'Son' || $rel === 'Grandson' ? 'son' : ($rel === 'Daughter' || $rel === 'Granddaughter' ? 'daughter'
        : (in_array($g, ['great', 'grand', 'parents'], true) ? 'elder' : ($rel === 'Brother' || $rel === 'Sister' ? 'sibling' : 'relative')))));
    $note = '';
    if (!empty($m['link_member_id']) && isset($ctx['names'][$m['link_member_id']])) $note = pl_ft_connections($rel, $ctx['rows'], (int)$m['id'])['m:' . $m['link_member_id']] ?? '';
    elseif (!empty($m['family_side'])) $note = $m['family_side'] === 'Mother' ? 'Mother’s side' : 'Father’s side';
    $job = trim((string)$m['occupation']); $place = trim((string)($m['work_place'] ?? ''));
    return ['id' => (int)$m['id'], 'relationship' => $rel, 'badge' => $badge, 'kind' => $kind, 'name' => $m['full_name'], 'gender' => (string)$m['gender'], 'note' => $note,
        'late' => ($m['life_status'] ?? '') === 'Deceased', 'education' => (string)$m['education'], 'work' => $job . ($place !== '' ? ($job !== '' ? ' (' . $place . ')' : $place) : ''),
        'dob' => $own && $m['dob'] ? date('d-m-Y', strtotime($m['dob'])) : '', 'phone' => $own || !empty($p['show_mobile']) ? (string)$m['phone'] : '', 'address' => $own || !empty($p['show_address']) ? (string)($m['address'] ?? '') : '',
        'photo' => (string)$m['photo'], 'thumb' => (string)pl_thumb($m['photo']), 'status' => $m['status'], 'parents' => [],
        'raw' => $own ? array_intersect_key($m, array_flip(['id', 'full_name', 'gender', 'dob', 'education', 'occupation', 'work_place', 'phone', 'address', 'life_status'])) + ['relationship' => $rel,
            'connect' => !empty($m['link_member_id']) ? 'm:' . $m['link_member_id'] : (!empty($m['family_side']) ? 'side:' . $m['family_side'] : '')] : null];
}

/* every person placed in the tree; a branch is ['p' => card, 'spouses' => cards, 'kids' => branches] */
function pl_ft_build(array $fam, bool $own): array {
    $all = pl_ft_members((int)$fam['id'], $own);
    $ctx = ['own' => $own, 'priv' => pl_ft_privacy($fam), 'rows' => $all, 'names' => array_column($all, 'full_name', 'id')];
    $C = []; $rel = []; $link = []; $side = [];
    foreach ($all as $m) { $id = (int)$m['id']; $C[$id] = pl_ft_card($m, $ctx); $rel[$id] = pl_ft_rel($m); $link[$id] = (int)($m['link_member_id'] ?? 0); $side[$id] = (string)($m['family_side'] ?? ''); }
    $of = fn(array $rels, ?string $sd = null) => array_values(array_filter(array_keys($C), fn($i) => in_array($rel[$i], $rels, true) && ($sd === null || $side[$i] === $sd)));
    $isSpouseRel = fn(int $i) => str_contains(PL_FT_RELS[$rel[$i]][2] ?? '', 'spouse:');
    $placed = [];
    $branch = function (int $i, array $parents) use (&$branch, &$C, &$placed, $link, $isSpouseRel): array {
        $placed[$i] = 1; $C[$i]['parents'] = $parents;
        $sp = array_values(array_filter(array_keys($C), fn($k) => $link[$k] === $i && $isSpouseRel($k) && !isset($placed[$k])));
        foreach ($sp as $k) $placed[$k] = 1;
        $kids = array_values(array_filter(array_keys($C), fn($k) => $link[$k] && in_array($link[$k], array_merge([$i], $sp), true) && !$isSpouseRel($k) && !isset($placed[$k])));
        $par = count($sp) === 1 ? [$i, $sp[0]] : [$i];
        $kids = array_map(fn($k) => $branch($k, count($sp) === 1 ? $par : [$link[$k]]), $kids);
        return ['p' => $i, 'spouses' => $sp, 'kids' => $kids];
    };
    $T = ['head' => $of(['Self'])[0] ?? null, 'spouses' => $of(['Spouse'])];
    foreach (['great' => ['Great-grandfather', 'Great-grandmother'], 'grand' => ['Grandfather', 'Grandmother']] as $g => $rels) foreach (['Father', 'Mother', ''] as $sd) $T[$g][$sd] = $of($rels, $sd);
    $T['parents'] = array_merge($of(['Father']), $of(['Mother']));
    foreach (array_merge([$T['head']], $T['spouses'], $T['parents'], ...array_values($T['great']), ...array_values($T['grand'])) as $i) if ($i) $placed[$i] = 1;
    foreach (['Father', 'Mother'] as $sd) {
        $gf = array_values(array_filter($T['grand'][$sd], fn($i) => $rel[$i] === 'Grandfather'))[0] ?? ($T['grand'][$sd][0] ?? null);
        if ($gf) $C[$gf]['parents'] = $T['great'][$sd];
        foreach ($T['parents'] as $i) if ($rel[$i] === $sd) $C[$i]['parents'] = $T['grand'][$sd];
        $T['uncles'][$sd] = [];
        foreach ($of(['Uncle', 'Aunt'], $sd) as $i) if (!isset($placed[$i])) $T['uncles'][$sd][] = $branch($i, $T['grand'][$sd]);
    }
    if ($T['head']) $C[$T['head']]['parents'] = $T['parents'];
    $T['siblings'] = array_map(fn($i) => $branch($i, $T['parents']), $of(['Brother', 'Sister']));
    $hp = $T['head'] ? (count($T['spouses']) === 1 ? [$T['head'], $T['spouses'][0]] : [$T['head']]) : [];
    $T['children'] = array_map(fn($i) => $branch($i, $hp), $of(['Son', 'Daughter']));
    $T['inlaws'] = $of(['Father-in-law', 'Mother-in-law']); foreach ($T['inlaws'] as $i) $placed[$i] = 1;
    $T['others'] = array_values(array_filter(array_keys($C), fn($i) => !isset($placed[$i])));
    $anc = array_merge($T['parents'], ...array_values($T['great']), ...array_values($T['grand']));
    return ['cards' => $C, 'tree' => $T, 'rows' => $all, 'summary' => ['total' => count($C), 'male' => count(array_filter($C, fn($c) => $c['gender'] === 'Male')),
        'female' => count(array_filter($C, fn($c) => $c['gender'] === 'Female')), 'ancestors' => count($anc)]];
}

/* the same tree for the app: one flat list with the generation, parents and husband / wife of every person */
function pl_ft_nodes(array $fam, bool $own): array {
    $B = pl_ft_build($fam, $own); $T = $B['tree'];
    $gen = ['great' => -3, 'grand' => -2, 'parents' => -1, 'uncles' => -1, 'inlaws' => -1, 'spouse' => 0, 'siblings' => 0, 'children' => 1, 'grandchildren' => 2, 'others' => null];
    $sp = []; $couple = function (array $ids) use (&$sp) { foreach ($ids as $a) foreach ($ids as $b) if ($a !== $b) $sp[$a][] = $b; };
    if ($T['head']) foreach ($T['spouses'] as $s) $couple([$T['head'], $s]);
    foreach (array_merge([$T['parents'], $T['inlaws']], array_values($T['great']), array_values($T['grand'])) as $ids) if (count($ids) === 2) $couple($ids);
    $walk = function (array $bs) use (&$walk, $couple) { foreach ($bs as $b) { foreach ($b['spouses'] as $s) $couple([$b['p'], $s]); $walk($b['kids']); } };
    $walk(array_merge($T['uncles']['Father'], $T['uncles']['Mother'], $T['siblings'], $T['children']));
    $nodes = [];
    foreach ($B['cards'] as $id => $c) {
        $g = $gen[PL_FT_RELS[$c['relationship']][0] ?? 'spouse'];
        if (in_array($c['relationship'], ['Nephew', 'Niece'], true)) $g = 1; elseif ($c['relationship'] === 'Cousin') $g = 0;
        $nodes[] = ['generation' => $g, 'parent_ids' => $c['parents'], 'spouse_ids' => $sp[$id] ?? [], 'connected_to' => $c['note']]
            + array_diff_key($c, ['raw' => 1, 'parents' => 1, 'note' => 1, 'kind' => 1] + ($own ? [] : ['status' => 1]));
    }
    return ['nodes' => $nodes, 'summary' => $B['summary']];
}
