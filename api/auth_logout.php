<?php
require_once __DIR__ . '/../config.php';
require_json();
start_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	echo json_encode(['error' => 'Method not allowed']);
	exit;
}

session_unset();
session_destroy();

echo json_encode(['success' => true]);

?>






