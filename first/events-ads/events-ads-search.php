<?php
// The filters are on the results page itself; old links and bookmarks keep their search.
$q = (string)($_SERVER['QUERY_STRING'] ?? '');
header('Location: events-ads-listings.php' . ($q !== '' ? '?' . $q : ''));
exit;
