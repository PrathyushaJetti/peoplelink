<?php
// Member profile: made automatically from the sign-up details, with one name and one photo used on every page.

/* The first page a member opens after sign-up or login makes the profile. It waits for approval like every profile. */
function pl_profile_ensure(int $uid, int $cid): void {
    if (($_SESSION['pl_profile'] ?? 0) === $cid) return;
    try {
        $u = rows('SELECT * FROM users WHERE id=?', [$uid])[0] ?? null;
        if (!$u || $u['role'] !== 'member' || pl_reg_fee_due($u)) return;
        if (!scalar('SELECT GET_LOCK(?, 3)', ["pl_profile_$uid"])) return; // two pages opened together make one profile
        try {
            $m = rows('SELECT id, photo FROM members WHERE user_id=? AND community_id=? ORDER BY id DESC LIMIT 1', [$uid, $cid])[0] ?? null;
            if (!$m) pl_profile_create($u, $cid);
            elseif ($m['photo'] && !$u['photo']) db()->prepare('UPDATE users SET photo=? WHERE id=?')->execute([$m['photo'], $uid]);
        } finally { scalar('SELECT RELEASE_LOCK(?)', ["pl_profile_$uid"]); }
        $_SESSION['pl_profile'] = $cid;
    } catch (Throwable $e) { error_log('profile: ' . $e->getMessage()); }
}

function pl_profile_create(array $u, int $cid): int {
    $p = json_decode($u['prefs'] ?? '', true) ?: [];
    // mobile and email stay hidden until the member chooses to show them
    foreach (['mobile', 'email'] as $k) $p += ["show_$k" => ($p["{$k}_visibility"] ?? 'private') === 'members', "{$k}_visibility" => !empty($p["show_$k"]) ? 'members' : 'private'];
    $details = array_filter(['surname' => $u['surname'], 'sub_community' => $p['sub_community'] ?? '', 'district' => $u['district'], 'auto_profile' => 1]);
    $quiet = $GLOBALS['PL_AN_QUIET'] ?? null; $GLOBALS['PL_AN_QUIET'] = true; // the admin already has the "New user registration" alert
    $id = pl_entity_insert(pl_entity('member'), ['full_name' => $u['name'], 'gender' => $u['gender'], 'dob' => $u['dob'], 'phone' => $u['phone'], 'email' => $u['email'],
        'city' => $u['city'], 'state' => $u['state'], 'country' => $u['country'] ?: 'India', 'photo' => $u['photo'], 'profile_visibility' => $p['profile_visibility'] ?? 'members',
        'contact_visibility' => $p['contact_visibility'] ?? ($p['show_mobile'] || $p['show_email'] ? 'members' : 'private'), 'details' => json_encode($details, JSON_UNESCAPED_UNICODE)],
        ['community_id' => $cid, 'user_id' => (int)$u['id'], 'created_by' => (int)$u['id'], 'status' => 'pending']);
    $GLOBALS['PL_AN_QUIET'] = $quiet;
    db()->prepare('UPDATE users SET prefs=? WHERE id=?')->execute([json_encode($p), (int)$u['id']]);
    pl_audit('auto_create', 'member', $id, $u['name'], $cid);
    return $id;
}

/* Upload, change ($file) or remove (null) the photo of a member: account and profile always show the same one. */
function pl_profile_photo(array $u, ?array $file): array {
    $new = null;
    if ($file) {
        $r = pl_store_upload($file, 'users');
        if (!empty($r['error'])) return $r;
        if ($r['kind'] !== 'image') { pl_delete_file($r['url']); return ['error' => 'Choose a JPG, PNG or WebP photo.']; }
        $new = $r['url'];
    }
    return ['pending' => pl_profile_photo_set((int)$u['id'], $new)] + ['photo' => $new];
}

/* returns true when the photo waits for the admin before other members see it */
function pl_profile_photo_set(int $uid, ?string $url): bool {
    $old = array_unique(array_merge(array_column(rows('SELECT photo FROM users WHERE id=?', [$uid]), 'photo'), array_column(rows('SELECT photo FROM members WHERE user_id=?', [$uid]), 'photo')));
    db()->prepare('UPDATE users SET photo=? WHERE id=?')->execute([$url, $uid]);
    $pending = false;
    foreach (rows('SELECT id, status FROM members WHERE user_id=?', [$uid]) as $m) {
        $set = ['photo' => $url];
        if ($url && in_array($m['status'], ['approved', 'rejected'], true)) $set['status'] = 'pending'; // a new photo needs a fresh approval
        pl_entity_update(pl_entity('member'), (int)$m['id'], $set);
        $pending = $pending || ($url && $m['status'] !== 'suspended');
    }
    foreach ($old as $o) if ($o && $o !== $url) pl_photo_drop($o);
    return $pending;
}

/* delete a photo file only when nothing shows it any more (family members can share the profile photo) */
function pl_photo_drop(?string $url): void {
    if (!$url) return;
    foreach (['users', 'members', 'family_members', 'leaders'] as $t) if (scalar("SELECT COUNT(*) FROM $t WHERE photo=?", [$url])) return;
    pl_delete_file($url);
}

/* round photo, or the initials when there is no photo */
function pl_avatar(?string $photo, ?string $name, string $class = ''): string {
    $w = preg_split('/\s+/u', trim((string)$name), -1, PREG_SPLIT_NO_EMPTY);
    $ini = mb_strtoupper(mb_substr($w[0] ?? 'P', 0, 1) . (count($w) > 1 ? mb_substr(end($w), 0, 1) : ''));
    $src = $photo && function_exists('pl_thumb') && defined('PL_FILES_DIR') && !str_contains($class, 'big') ? pl_thumb($photo) : $photo;
    return '<span class="pl-ava ' . htmlspecialchars($class) . '" aria-hidden="true"><b>' . htmlspecialchars($ini, ENT_QUOTES, 'UTF-8') . '</b>'
        . ($src ? '<img src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '" alt="" onerror="this.remove()">' : '') . '</span>';
}
