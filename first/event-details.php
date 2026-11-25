<?php
// Older event details design page: the live page is /first/events-ads/event-ad-details.php
$id = (int)($_GET['id'] ?? 0);
header('Location: ' . ($id ? 'events-ads/event-ad-details.php?type=event&id=' . $id : 'events-ads/events-ads-listings.php?type=event'), true, 301);
exit;