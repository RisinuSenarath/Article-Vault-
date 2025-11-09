<?php
require_once __DIR__ . '/../config.php';
require_json();
require_auth(); // Require authentication to view posts

$conn = get_db_connection();

// Backward compatible: if `excerpt` column is missing, select NULL as excerpt
$hasExcerpt = false;
$chk = $conn->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = "blogPost" AND column_name = "excerpt"');
if ($chk) {
	$chk->execute();
	$chk->bind_result($cnt);
	if ($chk->fetch()) { $hasExcerpt = ((int)$cnt) > 0; }
	$chk->close();
}

// Detect optional avatar_url column
$hasAvatar = false;
$chk2 = $conn->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = "user" AND column_name = "avatar_url"');
if ($chk2) {
	$chk2->execute();
	$chk2->bind_result($cnt2);
	if ($chk2->fetch()) { $hasAvatar = ((int)$cnt2) > 0; }
	$chk2->close();
}

if ($hasExcerpt && $hasAvatar) {
	$sql = 'SELECT b.id, b.title, b.excerpt, DATE_FORMAT(b.created_at, "%Y-%m-%dT%H:%i:%sZ") AS created_at, u.username as author, u.avatar_url as avatar_url FROM `blogPost` b JOIN `user` u ON b.user_id = u.id ORDER BY b.created_at DESC';
} elseif ($hasExcerpt && !$hasAvatar) {
	$sql = 'SELECT b.id, b.title, b.excerpt, DATE_FORMAT(b.created_at, "%Y-%m-%dT%H:%i:%sZ") AS created_at, u.username as author, NULL as avatar_url FROM `blogPost` b JOIN `user` u ON b.user_id = u.id ORDER BY b.created_at DESC';
} elseif (!$hasExcerpt && $hasAvatar) {
	$sql = 'SELECT b.id, b.title, NULL AS excerpt, DATE_FORMAT(b.created_at, "%Y-%m-%dT%H:%i:%sZ") AS created_at, u.username as author, u.avatar_url as avatar_url FROM `blogPost` b JOIN `user` u ON b.user_id = u.id ORDER BY b.created_at DESC';
} else {
	$sql = 'SELECT b.id, b.title, NULL AS excerpt, DATE_FORMAT(b.created_at, "%Y-%m-%dT%H:%i:%sZ") AS created_at, u.username as author, NULL as avatar_url FROM `blogPost` b JOIN `user` u ON b.user_id = u.id ORDER BY b.created_at DESC';
}
$result = $conn->query($sql);

$posts = [];
while ($row = $result->fetch_assoc()) {
	$posts[] = $row;
}

echo json_encode(['posts' => $posts]);

$conn->close();

?>


