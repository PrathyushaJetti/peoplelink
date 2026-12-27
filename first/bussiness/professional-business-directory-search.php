<?php
// The filters are on the results page itself; old links and bookmarks keep their search.
$q = (string)($_SERVER['QUERY_STRING'] ?? '');
header('Location: professional-and-business-directory-search-results.php' . ($q !== '' ? '?' . $q : ''));
exit;
