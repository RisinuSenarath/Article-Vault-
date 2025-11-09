<?php
require_once __DIR__ . '/../config.php';
require_json();
start_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	echo json_encode(['error' => 'Method not allowed']);
	exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$username = trim($input['username'] ?? '');
$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';

if ($username === '' || $email === '' || $password === '') {
	http_response_code(400);
	echo json_encode(['error' => 'All fields are required']);
	exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid email']);
	exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$conn = get_db_connection();

// Preflight duplicate check to provide clear error and avoid silent redirects
$check = $conn->prepare('SELECT 1 FROM `user` WHERE username = ? OR email = ? LIMIT 1');
if ($check) {
	$check->bind_param('ss', $username, $email);
	$check->execute();
	$check->store_result();
	if ($check->num_rows > 0) {
		http_response_code(409);
		echo json_encode(['error' => 'Username or email already exists']);
		$check->close();
		$conn->close();
		exit;
	}
	$check->close();
}

$stmt = $conn->prepare('INSERT INTO `user` (username, email, password) VALUES (?, ?, ?)');
if (!$stmt) {
	http_response_code(500);
	echo json_encode(['error' => 'Failed to prepare statement']);
	$conn->close();
	exit;
}
$stmt->bind_param('sss', $username, $email, $hash);

if ($stmt->execute()) {
	$_SESSION['user_id'] = $stmt->insert_id;
	$_SESSION['username'] = $username;
	$_SESSION['role'] = 'user';
	echo json_encode(['success' => true]);
} else {
	// Use statement errno to reliably catch duplicate key errors
	$dup = (int)$stmt->errno === 1062 || (int)$conn->errno === 1062;
	if ($dup) {
		http_response_code(409);
		echo json_encode(['error' => 'Username or email already exists']);
	} else {
		http_response_code(500);
		echo json_encode(['error' => 'Registration failed']);
	}
}

$stmt->close();
$conn->close();

?>





