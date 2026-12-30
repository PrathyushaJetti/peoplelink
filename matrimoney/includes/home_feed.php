<?php
// Approved posts for the public homepage (first/_home_feed.php) and the app (home_feed). Read live, so a new approval shows at once.

/* $cid: PL_ANY_COMMUNITY for visitors, else the member's community */
function pl_home_feed(int $cid, ?int $uid): array {
    pl_ads_daily();
    $on = fn(string $m) => pl_module_enabled($m, $cid > 0 ? $cid : null);
    $leaders = fn(string $k, int $n) => $on('leadership') ? pl_ent_list(pl_entity($k), $cid, [], $uid, 1, $n)['items'] : [];
    return [
        'ads' => $on('ads') ? pl_ads_banner(0, $uid, 20) : [],
        'events' => $on('events') ? pl_ent_list(pl_entity('event'), $cid, [], $uid, 1, 20)['items'] : [],
        'listings' => $on('marketplace') ? pl_home_listings($cid, $uid) : [],
        'leaders' => array_merge($leaders('global_leader', 15), $leaders('community_leader', 30)),
    ];
}

/* the newest listings, at most 10 from one category, so every kind gets a place */
function pl_home_listings(int $cid, ?int $uid): array {
    $E = pl_entity('mp_listing'); $a = []; $n = []; $ids = [];
    $w = pl_ent_where($E, $cid, $a) . ' AND ' . pl_mp_list_where($uid)[0];
    foreach (rows("SELECT t.id, t.category_id FROM mp_listings t WHERE $w ORDER BY t.id DESC LIMIT 500", $a) as $r) {
        $n[$r['category_id']] = ($n[$r['category_id']] ?? 0) + 1;
        if ($n[$r['category_id']] <= 10 && count($ids) < 40) $ids[] = (int)$r['id'];
    }
    return $ids ? pl_ent_list($E, $cid, ['sort' => 'recent'], $uid, 1, 40, 't.id IN (' . implode(',', $ids) . ')')['items'] : [];
}
