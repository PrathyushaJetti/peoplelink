<?php
// Old static design page: the live job details page is job/job-details.php
header('Location: job/job-details.php' . (isset($_GET['id']) ? '?id=' . (int)$_GET['id'] : ''), true, 301); exit;
