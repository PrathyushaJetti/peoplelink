<?php
// The tree and its members are on one page now; old links keep working.
$q = $_SERVER['QUERY_STRING'] ?? '';
header('Location: family-tree.php' . ($q !== '' ? '?' . $q : ''), true, 301);
