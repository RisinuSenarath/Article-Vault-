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
$title = trim($input['title'] ?? '');
$content = $input['content'] ?? '';
$excerpt = trim($input['excerpt'] ?? '');

if ($title === '' || $content === '') {
	http_response_code(400);
	echo json_encode(['error' => 'Title and content are required']);
	exit;
}

$userId = (int) $_SESSION['user_id'];
$conn = get_db_connection();
// Backward compatibility: handle deployments without `excerpt` column
$hasExcerpt = false;
$chk = $conn->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = "blogPost" AND column_name = "excerpt"');
if ($chk) {
    $chk->execute();
    $chk->bind_result($cnt);
    if ($chk->fetch()) { $hasExcerpt = ((int)$cnt) > 0; }
    $chk->close();
}

if ($hasExcerpt) {
    $stmt = $conn->prepare('INSERT INTO `blogPost` (user_id, title, content, excerpt) VALUES (?, ?, ?, ?)');
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to prepare statement']);
        $conn->close();
        exit;
    }
    $excerptVal = ($excerpt === '') ? null : $excerpt;
    $stmt->bind_param('isss', $userId, $title, $content, $excerptVal);
} else {
$stmt = $conn->prepare('INSERT INTO `blogPost` (user_id, title, content) VALUES (?, ?, ?)');
if (!$stmt) {
	http_response_code(500);
	echo json_encode(['error' => 'Failed to prepare statement']);
	$conn->close();
	exit;
}
$stmt->bind_param('iss', $userId, $title, $content);
}

if ($stmt->execute()) {
	echo json_encode(['success' => true, 'id' => $stmt->insert_id]);
} else {
	http_response_code(500);
	echo json_encode(['error' => 'Failed to create blog post']);
}

$stmt->close();
$conn->close();

?>





