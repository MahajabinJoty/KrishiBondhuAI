<?php
// POST /api/register — Create a new farmer account

require_once dirname(__DIR__) . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(['status' => 'error', 'message' => 'Method not allowed. Use POST.'], 405);
}

$data = getJsonBody();
$fullName = trim($data['full_name'] ?? $data['name'] ?? '');
$email    = strtolower(trim($data['email'] ?? ''));
$phone    = trim($data['phone_number'] ?? $data['phone'] ?? '');
$password = (string)($data['password'] ?? '');
$district = trim($data['district'] ?? 'Dhaka');
$upazila  = trim($data['upazila'] ?? '');
$landArea = (float)($data['land_area_bigha'] ?? 1.0);

if ($fullName === '' || $email === '' || $password === '') {
    sendJson(['status' => 'error', 'message' => 'Full name, email, and password are required.'], 400);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJson(['status' => 'error', 'message' => 'Please enter a valid email address.'], 400);
}
if (strlen($password) < 6) {
    sendJson(['status' => 'error', 'message' => 'Password must be at least 6 characters long.'], 400);
}

$pdo = getDB();

// Check duplicate email or phone number
$check = $pdo->prepare('SELECT user_id FROM users WHERE email = ? OR (? <> "" AND phone_number = ?)');
$check->execute([$email, $phone, $phone]);
if ($check->fetch()) {
    sendJson(['status' => 'error', 'message' => 'An account with this email or phone number already exists.'], 409);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$phoneValue = $phone !== '' ? $phone : null;
$landArea = $landArea > 0 ? $landArea : 1.00;

try {
    $pdo->beginTransaction();

    $insUser = $pdo->prepare(
        'INSERT INTO users (full_name, phone_number, email, password_hash, role, status)
         VALUES (?, ?, ?, ?, "farmer", "active")'
    );
    $insUser->execute([$fullName, $phoneValue, $email, $hash]);
    $userId = (int)$pdo->lastInsertId();

    $insProfile = $pdo->prepare(
        'INSERT INTO farmer_profiles (user_id, district, upazila, land_area_bigha)
         VALUES (?, ?, ?, ?)'
    );
    $insProfile->execute([$userId, $district ?: 'Dhaka', $upazila, $landArea]);

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    sendJson(['status' => 'error', 'message' => 'Could not create account. Please try again.'], 500);
}

startUserSession();
session_regenerate_id(true);
$_SESSION['user_id'] = $userId;
$_SESSION['role'] = 'farmer';

logActivity($pdo, $userId, 'USER_REGISTER', "Registered farmer account ($email)");

sendJson([
    'status'  => 'success',
    'message' => 'Registration successful! Welcome to KrishiBondhu AI.',
    'user'    => [
        'user_id'   => $userId,
        'full_name' => $fullName,
        'email'     => $email,
        'role'      => 'farmer',
    ],
], 201);
