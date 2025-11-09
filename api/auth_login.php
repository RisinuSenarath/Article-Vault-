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
$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';

if ($email === '' || $password === '') {
	http_response_code(400);
	echo json_encode(['error' => 'Email and password are required']);
	exit;
}

$conn = get_db_connection();
$stmt = $conn->prepare('SELECT id, username, password, role FROM `user` WHERE email = ?');
if (!$stmt) {
	http_response_code(500);
	echo json_encode(['error' => 'Failed to prepare statement']);
	$conn->close();
	exit;
}
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->bind_result($id, $username, $hash, $role);

if ($stmt->fetch() && password_verify($password, $hash)) {
	$_SESSION['user_id'] = $id;
	$_SESSION['username'] = $username;
	$_SESSION['role'] = $role;
	echo json_encode(['success' => true, 'user' => ['id' => $id, 'username' => $username, 'role' => $role]]);
} else {
	http_response_code(401);
	echo json_encode(['error' => 'Invalid credentials']);
}

$stmt->close();
$conn->close();

?>



