<?php
// Approved posts for the public homepage (first/_home_feed.php) and the app (home_feed). Read live, so a new approval shows at once.

/* $cid: PL_ANY_COMMUNITY for visitors, else the member's community */
function pl_home_feed(int $cid, ?int $uid): array {
    pl_ads_daily();
    $on = fn(string $m) => pl_module_enabled($m, $cid > 0 ? $cid : null);
    return [
        'events' => $on('events') ? pl_ent_list(pl_entity('event'), $cid, [], $uid, 1, 20)['items'] : [],
    ];
}
