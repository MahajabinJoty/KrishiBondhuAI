<?php
// REST API Router mapping /api/* paths to backend PHP modules

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '';
$pos  = strpos($path, '/api/');
$route = $pos !== false ? substr($path, $pos + 4) : '';
$route = '/' . trim($route, '/');

$routes = [
    '/register'             => '/backend/auth/register.php',
    '/login'                => '/backend/auth/login.php',
    '/logout'               => '/backend/auth/logout.php',
    '/profile'              => '/backend/profile/profile.php',
    '/crop/upload'          => '/backend/disease/upload.php',
    '/disease/detect'       => '/backend/disease/detect.php',
    '/disease/result'       => '/backend/disease/result.php',
    '/chat'                 => '/backend/assistant/chat.php',
    '/chat/history'         => '/backend/assistant/history.php',
    '/fertilizer/calculate' => '/backend/fertilizer/calculate.php',
    '/weather'              => '/backend/weather/weather.php',
    '/history'              => '/backend/includes/history.php',
    '/admin/users'          => '/backend/admin/users.php',
    '/admin/users/update'   => '/backend/admin/update_user.php',
    '/admin/logs'           => '/backend/admin/logs.php',
];

if (!isset($routes[$route])) {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'API endpoint not found.']);
    exit;
}

require dirname(__DIR__) . $routes[$route];
