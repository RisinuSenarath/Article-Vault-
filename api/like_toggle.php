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
if ($postId <= 0) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid post_id']);
	exit;
}

$userId = (int) $_SESSION['user_id'];
$conn = get_db_connection();

// Ensure table exists
$conn->query('CREATE TABLE IF NOT EXISTS `postLike` (
  `post_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`post_id`,`user_id`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_like_post` FOREIGN KEY (`post_id`) REFERENCES `blogPost`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_like_user` FOREIGN KEY (`user_id`) REFERENCES `user`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

// Toggle
$check = $conn->prepare('SELECT 1 FROM `postLike` WHERE post_id = ? AND user_id = ?');
$check->bind_param('ii', $postId, $userId);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
	$del = $conn->prepare('DELETE FROM `postLike` WHERE post_id = ? AND user_id = ?');
	$del->bind_param('ii', $postId, $userId);
	$del->execute();
	$del->close();
	$liked = false;
} else {
	$ins = $conn->prepare('INSERT INTO `postLike` (post_id, user_id) VALUES (?, ?)');
	$ins->bind_param('ii', $postId, $userId);
	$ins->execute();
	$ins->close();
	$liked = true;
}
$check->close();

$cntRes = $conn->prepare('SELECT COUNT(*) FROM `postLike` WHERE post_id = ?');
$cntRes->bind_param('i', $postId);
$cntRes->execute();
$cntRes->bind_result($count);
$cntRes->fetch();
$cntRes->close();
$conn->close();

echo json_encode(['liked' => $liked, 'likes' => (int)$count]);

?>


