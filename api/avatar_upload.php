<?php
require_once __DIR__ . '/../config.php';
require_json();
require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	echo json_encode(['error' => 'Method not allowed']);
	exit;
}

if (!isset($_FILES['avatar'])) {
	http_response_code(400);
	echo json_encode(['error' => 'No file uploaded']);
	exit;
}

$file = $_FILES['avatar'];
if ($file['error'] !== UPLOAD_ERR_OK) {
	http_response_code(400);
	echo json_encode(['error' => 'Upload failed']);
	exit;
}

$allowedMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);
if (!isset($allowedMime[$mime])) {
	http_response_code(400);
	echo json_encode(['error' => 'Unsupported file type']);
	exit;
}
if ($file['size'] > 2 * 1024 * 1024) {
	http_response_code(400);
	echo json_encode(['error' => 'File too large']);
	exit;
}

$baseDir = realpath(__DIR__ . '/../assets');
if ($baseDir === false) { $baseDir = realpath(__DIR__ . '/../'); }
$dir = $baseDir . DIRECTORY_SEPARATOR . 'avatars';
if (!is_dir($dir)) { @mkdir($dir, 0755, true); }

$ext = $allowedMime[$mime];
$name = bin2hex(random_bytes(8)) . '.' . $ext;
$dest = $dir . DIRECTORY_SEPARATOR . $name;
if (!move_uploaded_file($file['tmp_name'], $dest)) {
	http_response_code(500);
	echo json_encode(['error' => 'Failed to save file']);
	exit;
}
$url = '/assets/avatars/' . $name;

$conn = get_db_connection();

// Ensure avatar_url column exists (and handle hosts without ALTER privilege)
$hasAvatar = false;
$chk = $conn->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = "user" AND column_name = "avatar_url"');
if ($chk) {
	$chk->execute();
	$chk->bind_result($cnt);
	if ($chk->fetch()) { $hasAvatar = ((int)$cnt) > 0; }
	$chk->close();
}
if (!$hasAvatar) {
	// Try to add the column once
	@$conn->query('ALTER TABLE `user` ADD COLUMN `avatar_url` VARCHAR(255) NULL AFTER `role`');
	$chk2 = $conn->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = "user" AND column_name = "avatar_url"');
	if ($chk2) {
		$chk2->execute();
		$chk2->bind_result($cnt2);
		if ($chk2->fetch()) { $hasAvatar = ((int)$cnt2) > 0; }
		$chk2->close();
	}
}

if (!$hasAvatar) {
	// Cannot store avatar URL; return a clear error
	http_response_code(409);
	echo json_encode(['error' => 'Avatar feature not enabled on this DB. Please run: ALTER TABLE `user` ADD COLUMN `avatar_url` VARCHAR(255) NULL AFTER `role`;']);
	$conn->close();
	exit;
}

$userId = (int) $_SESSION['user_id'];
$stmt = $conn->prepare('UPDATE `user` SET avatar_url = ? WHERE id = ?');
$stmt->bind_param('si', $url, $userId);
$stmt->execute();
$stmt->close();
$conn->close();

echo json_encode(['success' => true, 'url' => $url]);
?>

