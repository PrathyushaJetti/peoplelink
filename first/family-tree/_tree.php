<?php
// Shared loader for the Family Tree pages. The tree is built from the registered family (Member & Family module):
// every family member's relationship to the family head decides the generation they appear in.
require_once dirname(__DIR__) . '/m-f-registration/_family.php'; // login, community, mf_family(), mf_bundle()

/* ?family=ID shows another family's tree once the family shared it and the admin approved it; the admin can open every tree */
function ft_family(int $uid, int $cid, ?int $id, bool $admin = false): ?array {
    if ($id) {
        $f = rows('SELECT * FROM families WHERE id=? AND community_id=?', [$id, $cid])[0] ?? null;
        if (!$f) return null;
        if ((int)$f['user_id'] !== $uid && !$admin && !pl_ft_public($f)) return null;
        return $f;
    }
    return mf_family($uid, $cid, null);
}

function ft_initials(string $name): string {
    $p = preg_split('/\s+/', trim($name)); $r = '';
    foreach (array_slice($p, 0, 2) as $w) if ($w !== '') $r .= mb_strtoupper(mb_substr($w, 0, 1));
    return $r ?: 'PL';
}

/* tree status in words */
function ft_status(array $fam): string { return ['approved' => 'Approved', 'pending' => 'Under Review', 'rejected' => 'Needs Changes'][$fam['tree_status'] ?? ''] ?? 'Not Submitted'; }
