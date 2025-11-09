<?php
require_once __DIR__ . '/../config.php';
require_json();
require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	echo json_encode(['error' => 'Method not allowed']);
	exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$postId = (int)($input['post_id'] ?? 0);
$content = trim($input['content'] ?? '');
if ($postId <= 0 || $content === '') {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid payload']);
	exit;
}

$userId = (int) $_SESSION['user_id'];
$conn = get_db_connection();
$conn->query('CREATE TABLE IF NOT EXISTS `postComment` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `post_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `content` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_post` (`post_id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

$stmt = $conn->prepare('INSERT INTO `postComment` (post_id, user_id, content) VALUES (?, ?, ?)');
$stmt->bind_param('iis', $postId, $userId, $content);
if (!$stmt->execute()) {
	http_response_code(500);
	echo json_encode(['error' => 'Failed to add comment']);
	$stmt->close();
	$conn->close();
	exit;
}
$commentId = $stmt->insert_id;
$stmt->close();

$one = $conn->prepare('SELECT c.id, c.content, c.created_at, u.username FROM `postComment` c JOIN `user` u ON c.user_id = u.id WHERE c.id = ?');
$one->bind_param('i', $commentId);
$one->execute();
$res = $one->get_result();
$comment = $res->fetch_assoc();
$one->close();

$cntStmt = $conn->prepare('SELECT COUNT(*) FROM `postComment` WHERE post_id = ?');
$cntStmt->bind_param('i', $postId);
$cntStmt->execute();
$cntStmt->bind_result($count);
$cntStmt->fetch();
$cntStmt->close();
$conn->close();

echo json_encode(['comment' => $comment, 'count' => (int)$count]);
?>


