<?php
// The public homepage in the app: everything approved and active, without a login (see includes/home_feed.php).
pl_action('home_feed', function ($x) {
    $f = pl_home_feed($x['cid'] ?: pl_view_cid($x['user'], 0), $x['uid']);
    $f['listings'] = pl_mp_items(['items' => $f['listings']])['items'];
    return $f;
}, true, false);
pl_action_nocomm('home_feed');
