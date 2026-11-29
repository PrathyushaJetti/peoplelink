<?php
// Master data suggestions for every form (see includes/master_data.php).
// GET field=district&parent=Telangana&q=ran  ->  {"values": ["Rangareddy", ...]}
pl_action('master_values', function ($x) {
    $field = (string)($_GET['field'] ?? '');
    if (!isset(PL_MASTER_FIELDS[$field])) return ['error' => 'Unknown field.', 'code' => 'VALIDATION_ERROR'];
    // sub-communities: the member's own community; on the sign-up page (not logged in yet) the community being chosen
    $cid = (int)$x['cid'];
    if (PL_MASTER_FIELDS[$field][1] === 'community' && (!$x['user'] || ($x['user']['role'] ?? '') === 'admin') && ctype_digit((string)($_GET['community_id'] ?? ''))) $cid = (int)$_GET['community_id'];
    return ['field' => $field, 'values' => pl_master_values($field, trim((string)($_GET['parent'] ?? '')), $cid, trim((string)($_GET['q'] ?? '')), (int)($_GET['limit'] ?? 50))];
}, true, false);
pl_action_nocomm('master_values');
pl_action('master_fields', fn($x) => ['fields' => array_map(fn($k, $f) => ['key' => $k, 'label' => $f[0], 'parent' => $f[1]], array_keys(PL_MASTER_FIELDS), PL_MASTER_FIELDS),
    'aliases' => PL_MASTER_ALIASES], true, false);
pl_action_nocomm('master_fields');
