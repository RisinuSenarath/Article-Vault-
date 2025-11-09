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
$conn->query('CREATE TABLE IF NOT EXISTS `postLike` (
  `post_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`post_id`,`user_id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

$stmt = $conn->prepare('SELECT COUNT(*) FROM `postLike` WHERE post_id = ?');
$stmt->bind_param('i', $postId);
$stmt->execute();
$stmt->bind_result($count);
$stmt->fetch();
$stmt->close();
$conn->close();

echo json_encode(['likes' => (int)$count]);
?>


