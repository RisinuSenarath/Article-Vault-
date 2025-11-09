<?php
require_once __DIR__ . '/../config.php';
require_json();
require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	echo json_encode(['error' => 'Method not allowed']);
	exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$id = (int) ($input['id'] ?? 0);
$title = trim($input['title'] ?? '');
$content = $input['content'] ?? '';
$excerpt = trim($input['excerpt'] ?? '');

if ($id <= 0 || $title === '' || $content === '') {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid payload']);
	exit;
}

$userId = (int) $_SESSION['user_id'];
$conn = get_db_connection();

// Ensure ownership
$check = $conn->prepare('SELECT user_id FROM `blogPost` WHERE id = ?');
$check->bind_param('i', $id);
$check->execute();
$check->bind_result($ownerId);
if (!$check->fetch()) {
	http_response_code(404);
	echo json_encode(['error' => 'Post not found']);
	$check->close();
	$conn->close();
	exit;
}
$check->close();

if ((int)$ownerId !== $userId) {
	http_response_code(403);
	echo json_encode(['error' => 'Forbidden']);
	$conn->close();
	exit;
}

// Backward compatibility if `excerpt` column is missing
$hasExcerpt = false;
$chk = $conn->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = "blogPost" AND column_name = "excerpt"');
if ($chk) {
    $chk->execute();
    $chk->bind_result($cnt);
    if ($chk->fetch()) { $hasExcerpt = ((int)$cnt) > 0; }
    $chk->close();
}

if ($hasExcerpt) {
    $stmt = $conn->prepare('UPDATE `blogPost` SET title = ?, content = ?, excerpt = ? WHERE id = ?');
    $excerptVal = ($excerpt === '') ? null : $excerpt;
    $stmt->bind_param('sssi', $title, $content, $excerptVal, $id);
} else {
$stmt = $conn->prepare('UPDATE `blogPost` SET title = ?, content = ? WHERE id = ?');
$stmt->bind_param('ssi', $title, $content, $id);
}

if ($stmt->execute()) {
	echo json_encode(['success' => true]);
} else {
	http_response_code(500);
	echo json_encode(['error' => 'Failed to update post']);
}

$stmt->close();
$conn->close();

?>





