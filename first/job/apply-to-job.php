<?php
// Old address: people apply on the job page now
$id = (int)($_GET['job'] ?? $_GET['jobId'] ?? $_GET['id'] ?? 0);
header('Location: ' . ($id ? 'job-details.php?id=' . $id . '#apply' : 'job-search-results.php'));
