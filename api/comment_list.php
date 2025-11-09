<?php
require_once __DIR__ . '/../config.php';
require_json();

$postId = isset($_GET['post_id']) ? (int)$_GET['post_id'] : 0;
if ($postId <= 0) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid post_id']);
	exit;
}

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

$stmt = $conn->prepare('SELECT c.id, c.content, c.created_at, u.username FROM `postComment` c JOIN `user` u ON c.user_id = u.id WHERE c.post_id = ? ORDER BY c.created_at DESC');
$stmt->bind_param('i', $postId);
$stmt->execute();
$res = $stmt->get_result();
$comments = [];
while ($row = $res->fetch_assoc()) { $comments[] = $row; }
$stmt->close();

$cntStmt = $conn->prepare('SELECT COUNT(*) FROM `postComment` WHERE post_id = ?');
$cntStmt->bind_param('i', $postId);
$cntStmt->execute();
$cntStmt->bind_result($count);
$cntStmt->fetch();
$cntStmt->close();
$conn->close();

echo json_encode(['comments' => $comments, 'count' => (int)$count]);
?>


