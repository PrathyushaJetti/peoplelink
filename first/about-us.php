<?php
// The About page now lives at about.php (the old version of this page is in git history).
header('Location: about.php' . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING']), true, 301);
exit;
