<?php
// Older Events & Ads design page: the live Events & Ads home is /first/events-ads/events-ads-home.php
header('Location: events-ads/events-ads-home.php' . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : ''), true, 301);
exit;