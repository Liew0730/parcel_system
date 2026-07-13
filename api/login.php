<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Invalid request method.', [], 405);
}

if (!csrf_verify()) {
    json_response(false, 'Invalid security token. Please refresh the page and try again.', [], 419);
}

$email    = clean_input($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    json_response(false, 'Please enter both email and password.');
}

$stmt = $db->prepare('SELECT id, full_name, email, password_hash, role, status FROM users WHERE email = :email LIMIT 1');
$stmt->execute([':email' => $email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    json_response(false, 'Invalid email or password.');
}

if ($user['status'] !== 'active') {
    json_response(false, 'Your account has been disabled. Please contact the administrator.');
}

// Regenerate session id on privilege change to prevent session fixation
session_regenerate_id(true);

$_SESSION['user_id']   = (int) $user['id'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['email']     = $user['email'];
$_SESSION['role']      = $user['role'];

// If rider, also cache their riders.id for quick lookups
if ($user['role'] === 'rider') {
    $riderStmt = $db->prepare('SELECT id FROM riders WHERE user_id = :uid LIMIT 1');
    $riderStmt->execute([':uid' => $user['id']]);
    $rider = $riderStmt->fetch();
    $_SESSION['rider_id'] = $rider['id'] ?? null;
}

log_activity($db, (int) $user['id'], 'login', 'User logged in');

$redirect = $user['role'] === 'admin' ? BASE_URL . '/admin/index.php' : BASE_URL . '/rider/index.php';

json_response(true, 'Login successful.', ['redirect' => $redirect]);
