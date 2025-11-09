<?php
require_once __DIR__ . '/../config.php';
require_json();
start_session();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
	http_response_code(405);
	echo json_encode(['error' => 'Method not allowed']);
	exit;
}

if (!isset($_SESSION['user_id'])) {
	http_response_code(401);
	echo json_encode(['error' => 'Unauthorized']);
	exit;
}

$user = [
	'id' => (int) $_SESSION['user_id'],
	'username' => (string) $_SESSION['username'],
	'role' => isset($_SESSION['role']) ? (string) $_SESSION['role'] : 'user'
];

// Fetch avatar if available
$conn = get_db_connection();

// Check if avatar_url column exists before selecting it (avoids 500 if column is missing)
$hasAvatar = false;
$chk = $conn->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = "user" AND column_name = "avatar_url"');
if ($chk) {
	$chk->execute();
	$chk->bind_result($cnt);
	if ($chk->fetch()) { $hasAvatar = ((int)$cnt) > 0; }
	$chk->close();
}

if ($hasAvatar) {
	$stmt = $conn->prepare('SELECT avatar_url FROM `user` WHERE id = ?');
	if ($stmt) {
		$stmt->bind_param('i', $user['id']);
		$stmt->execute();
		$stmt->bind_result($avatar);
		if ($stmt->fetch()) { if ($avatar) $user['avatar_url'] = $avatar; }
		$stmt->close();
	}
}

$conn->close();

echo json_encode(['user' => $user]);

?>








