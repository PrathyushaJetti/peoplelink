<?php
/* Emergency Help: the short request form's rules on top of the Community Support module ('support' entity).
   - Beneficiary, mobile, emergency type, description, amount, bank account, IFSC, UPI and at least one supporting document are required.
   - Bank and UPI details are 'secret' fields: only the requester and the admin ever see them.
   - The admin approves, rejects or asks for more information; the requester is told each time.
   - When an emergency request is approved, every member of that community is notified once, with a link to the request. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

foreach (['beneficiary_name' => 'VARCHAR(150) NULL', 'bank_holder' => 'VARCHAR(150) NULL', 'bank_account' => 'VARCHAR(30) NULL', 'bank_ifsc' => 'VARCHAR(15) NULL',
    'upi_id' => 'VARCHAR(100) NULL', 'rejection_reason' => 'VARCHAR(500) NULL', 'community_notified_at' => 'DATETIME NULL'] as $__c => $__t) pl_need_column('support_requests', $__c, $__t);
unset($__c, $__t);

const PL_EMG_SLUG = 'emergency-help';
const PL_EMG_TYPES = ['Medical emergency', 'Accident', 'Fire / house damage', 'Natural disaster', 'Loss of earning member', 'Other emergency'];

/* the Emergency Help category id (top level, module 'support') */
function pl_emg_cat_id(): int {
    static $id = null;
    if ($id === null) $id = (int)(rows("SELECT id FROM categories WHERE module='support' AND parent_id IS NULL AND slug=? LIMIT 1", [PL_EMG_SLUG])[0]['id'] ?? 0);
    return $id;
}
function pl_emg_is(array $row): bool { return pl_emg_cat_id() && (int)($row['category_id'] ?? 0) === pl_emg_cat_id(); }

/* emergency types are the category's subcategories (Admin > Categories); missing default types are added once */
function pl_emg_types(): array {
    $cid = pl_emg_cat_id();
    if (!$cid) return [];
    if (!pl_setting('emg_types_v1')) {
        pl_setting_set('emg_types_v1', 1);
        $have = array_map('strtolower', array_column(rows("SELECT name FROM categories WHERE parent_id=?", [$cid]), 'name'));
        foreach (PL_EMG_TYPES as $i => $t) if (!in_array(strtolower($t), $have, true))
            db()->prepare("INSERT INTO categories (module, parent_id, name, slug, sort_order) VALUES ('support',?,?,?,?)")->execute([$cid, $t, pl_slugify($t), $i]);
    }
    return rows("SELECT id, name FROM categories WHERE parent_id=? AND is_active=1 ORDER BY sort_order, name", [$cid]);
}

function pl_emg_clean(array $in): array {
    $s = fn($k) => trim((string)($in[$k] ?? ''));
    return ['beneficiary_name' => $s('beneficiary_name'), 'phone' => preg_replace('/[\s-]/', '', $s('phone')), 'subcategory_id' => $s('subcategory_id'),
        'description' => $s('description'), 'amount_required' => str_replace(',', '', $s('amount_required')),
        'bank_holder' => $s('bank_holder'), 'bank_account' => preg_replace('/\s+/', '', $s('bank_account')),
        'bank_ifsc' => strtoupper(preg_replace('/\s+/', '', $s('bank_ifsc'))), 'upi_id' => strtolower(preg_replace('/\s+/', '', $s('upi_id')))];
}

/* first problem with an emergency request, or null. $docs = supporting documents it will have after saving */
function pl_emg_check(array $c, int $docs): ?string {
    if (($c['beneficiary_name'] ?? '') === '') return 'Beneficiary name is required.';
    if (!preg_match('/^(\+91)?[6-9]\d{9}$/', (string)($c['phone'] ?? ''))) return 'Enter a valid 10-digit mobile number.';
    if (empty($c['subcategory_id'])) return 'Choose the emergency type.';
    if (mb_strlen((string)($c['description'] ?? '')) < 10) return 'Describe the emergency in a few words (at least 10 characters).';
    if (!is_numeric($c['amount_required'] ?? '') || (float)$c['amount_required'] <= 0) return 'Enter the required amount in rupees.';
    if (($c['bank_holder'] ?? '') === '') return 'Bank account holder name is required.';
    if (!preg_match('/^\d{9,18}$/', (string)($c['bank_account'] ?? ''))) return 'Enter a valid bank account number (9 to 18 digits).';
    if (!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', (string)($c['bank_ifsc'] ?? ''))) return 'Enter a valid IFSC code, for example SBIN0001234.';
    if (!preg_match('/^[a-z0-9._-]{2,}@[a-z]{2,}$/', (string)($c['upi_id'] ?? ''))) return 'Enter a valid UPI ID, for example name@okaxis.';
    if ($docs < 1) return 'Attach at least one supporting document (hospital bill, FIR, photo or certificate).';
    return null;
}

/* title shown in lists and notifications */
function pl_emg_title(string $type, string $who): string { return mb_substr(trim($type) . ': help needed for ' . trim($who), 0, 190); }

/* last 4 digits only, for places that must not show the full number */
function pl_emg_mask(?string $acc): string { $acc = (string)$acc; return $acc === '' ? '' : str_repeat('•', max(0, strlen($acc) - 4)) . substr($acc, -4); }

/* approved emergency request: tell every member of the community once (bell + app push), with a link to the request */
function pl_emg_broadcast(array $row): int {
    if (!pl_emg_is($row) || !empty($row['community_notified_at']) || empty($row['community_id'])) return 0;
    $cid = (int)$row['community_id']; $id = (int)$row['id'];
    $title = mb_substr((string)$row['title'], 0, 120);
    $amt = (float)($row['amount_required'] ?? 0);
    $msg = mb_strimwidth(trim(preg_replace('/\s+/', ' ', (string)$row['description'])), 0, 160, '…') . ($amt > 0 ? ' Amount needed: ₹' . number_format($amt) . '.' : '') . ' Tap to view the request.';
    $route = '/peoplelink/first/community/support-request-details.php?id=' . $id;
    // one community-wide row: every member sees it on the bell / in the app (pl_notif_where)
    db()->prepare("INSERT INTO user_notifications (user_id, community_id, title, message, type, module, entity, entity_id, route, delivery_status, created_by) VALUES (NULL,?,?,?,'support','support','support_requests',?,?,'queued',?)")
        ->execute([$cid, mb_substr($title, 0, 160), $msg, $id, $route, $_SESSION['uid'] ?? null]);
    $nid = (int)db()->lastInsertId();
    $uids = array_map('intval', array_column(rows("SELECT id FROM users WHERE community_id=? AND COALESCE(status,'active')='active'", [$cid]), 'id'));
    $sent = 0;
    if ($uids && FCM_SERVICE_ACCOUNT_FILE !== '' && scalar('SELECT COUNT(*) FROM device_tokens WHERE is_active=1 AND user_id IN (' . implode(',', $uids) . ')'))
        try { $sent = pl_push_users($uids, $title, $msg, ['type' => 'support', 'module' => 'support', 'entity' => 'support_requests', 'id' => (string)$id, 'notification_id' => (string)$nid, 'route' => $route]); } catch (Throwable $e) { error_log('PL emergency push: ' . $e->getMessage()); }
    db()->prepare('UPDATE user_notifications SET pushed=?, delivery_status=? WHERE id=?')->execute([$sent, 'sent', $nid]);
    db()->prepare('UPDATE support_requests SET community_notified_at=NOW() WHERE id=?')->execute([$id]);
    pl_audit('emergency:notified', 'support', $id, count($uids) . ' members', $cid);
    return count($uids);
}
