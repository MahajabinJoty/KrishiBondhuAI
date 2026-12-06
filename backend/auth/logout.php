<?php
// POST /api/logout — End active session

require_once dirname(__DIR__) . '/includes/helpers.php';

startUserSession();
$userId = $_SESSION['user_id'] ?? null;

if ($userId) {
    logActivity(getDB(), (int)$userId, 'USER_LOGOUT', 'User logged out');
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

sendJson([
    'status'  => 'success',
    'message' => 'Logged out successfully.',
]);
