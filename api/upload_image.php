<?php
require_once __DIR__ . '/../config.php';
require_json();
require_auth();

// Only accept POST with multipart/form-data
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	echo json_encode(['error' => 'Method not allowed']);
	exit;
}

if (!isset($_FILES['image'])) {
	http_response_code(400);
	echo json_encode(['error' => 'No file uploaded']);
	exit;
}

$file = $_FILES['image'];
if ($file['error'] !== UPLOAD_ERR_OK) {
	http_response_code(400);
	echo json_encode(['error' => 'Upload failed']);
	exit;
}

// Validate type and size
$allowedMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);
if (!isset($allowedMime[$mime])) {
	http_response_code(400);
	echo json_encode(['error' => 'Unsupported file type']);
	exit;
}

// Limit size to ~5MB
if ($file['size'] > 5 * 1024 * 1024) {
	http_response_code(400);
	echo json_encode(['error' => 'File too large']);
	exit;
}

// Ensure uploads directory exists under assets/uploads
$uploadsDir = realpath(__DIR__ . '/../assets');
if ($uploadsDir === false) {
	// assets may not exist in some deployments
	$uploadsDir = realpath(__DIR__ . '/../');
}
$uploadsDir = $uploadsDir . DIRECTORY_SEPARATOR . 'uploads';
if (!is_dir($uploadsDir)) {
	@mkdir($uploadsDir, 0755, true);
}

// Generate safe unique filename
$ext = $allowedMime[$mime];
$base = bin2hex(random_bytes(8));
$filename = $base . '.' . $ext;
$dest = $uploadsDir . DIRECTORY_SEPARATOR . $filename;

if (!move_uploaded_file($file['tmp_name'], $dest)) {
	http_response_code(500);
	echo json_encode(['error' => 'Failed to save file']);
	exit;
}

// Public URL path
$publicPath = '/assets/uploads/' . $filename;

echo json_encode(['success' => true, 'url' => $publicPath]);

?>

