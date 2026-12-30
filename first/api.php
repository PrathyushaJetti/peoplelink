<?php
// Closed. The website and the app use matrimoney/api.php, which checks the login.
http_response_code(410);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['ok' => false, 'status' => 'error', 'message' => 'This address is no longer used.']);
