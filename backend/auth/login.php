<?php
// POST /api/login — Authenticate farmer or admin account

require_once dirname(__DIR__) . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(['status' => 'error', 'message' => 'Method not allowed. Use POST.'], 405);
}

$data       = getJsonBody();
$identifier = trim($data['email'] ?? $data['identifier'] ?? $data['username'] ?? '');
$password   = (string)($data['password'] ?? '');
$loginAs    = trim($data['login_as'] ?? ''); // Optional: 'admin' for separate admin route

if ($identifier === '' || $password === '') {
    sendJson(['status' => 'error', 'message' => 'Please enter both email/phone and password.'], 400);
}

$pdo = getDB();
$stmt = $pdo->prepare(
    'SELECT user_id, full_name, email, phone_number, password_hash, role, status
     FROM users
     WHERE email = ? OR phone_number = ?
     LIMIT 1'
);
$stmt->execute([strtolower($identifier), $identifier]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    sendJson(['status' => 'error', 'message' => 'Invalid email/phone or password.'], 401);
}

if ($user['status'] !== 'active') {
    sendJson(['status' => 'error', 'message' => 'Your account is deactivated. Please contact admin.'], 403);
}

if ($loginAs === 'admin' && $user['role'] !== 'admin') {
    sendJson(['status' => 'error', 'message' => 'This login is restricted to administrators only.'], 403);
}

startUserSession();
session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['user_id'];
$_SESSION['role']    = $user['role'];

logActivity($pdo, (int)$user['user_id'], 'USER_LOGIN', "Logged in as {$user['role']}");

sendJson([
    'status'  => 'success',
    'message' => 'Login successful.',
    'user'    => [
        'user_id'   => (int)$user['user_id'],
        'full_name' => $user['full_name'],
        'email'     => $user['email'],
        'role'      => $user['role'],
    ],
]);
