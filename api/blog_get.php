<?php
require_once __DIR__ . '/../config.php';
require_json();
require_auth(); // Require authentication to view posts

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid id']);
	exit;
}

$conn = get_db_connection();

// Backward compatible: if `excerpt` column is missing, omit it
$hasExcerpt = false;
$chk = $conn->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = "blogPost" AND column_name = "excerpt"');
if ($chk) {
	$chk->execute();
	$chk->bind_result($cnt);
	if ($chk->fetch()) { $hasExcerpt = ((int)$cnt) > 0; }
	$chk->close();
}

$sql = $hasExcerpt
	? 'SELECT b.id, b.title, b.content, b.excerpt, DATE_FORMAT(b.created_at, "%Y-%m-%dT%H:%i:%sZ") AS created_at, DATE_FORMAT(b.updated_at, "%Y-%m-%dT%H:%i:%sZ") AS updated_at, u.username as author FROM `blogPost` b JOIN `user` u ON b.user_id = u.id WHERE b.id = ?'
	: 'SELECT b.id, b.title, b.content, NULL AS excerpt, DATE_FORMAT(b.created_at, "%Y-%m-%dT%H:%i:%sZ") AS created_at, DATE_FORMAT(b.updated_at, "%Y-%m-%dT%H:%i:%sZ") AS updated_at, u.username as author FROM `blogPost` b JOIN `user` u ON b.user_id = u.id WHERE b.id = ?';
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if ($row) {
	echo json_encode(['post' => $row]);
} else {
	http_response_code(404);
	echo json_encode(['error' => 'Not found']);
}

$stmt->close();
$conn->close();

?>


