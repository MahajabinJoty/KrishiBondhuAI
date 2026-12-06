<?php
// Shared helper functions for JSON APIs, Auth, Validation, and HTTP requests

require_once dirname(__DIR__) . '/config/db.php';

function startUserSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function sendJson(array $payload, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return $_POST;
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $_POST;
}

function requireAuth(): array {
    startUserSession();
    if (empty($_SESSION['user_id'])) {
        sendJson(['status' => 'error', 'message' => 'Please log in first to continue.'], 401);
    }

    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT user_id, full_name, email, role, status FROM users WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'active') {
        session_destroy();
        sendJson(['status' => 'error', 'message' => 'Account is inactive or not found.'], 401);
    }

    return $user;
}

function requireAdmin(): array {
    $user = requireAuth();
    if ($user['role'] !== 'admin') {
        sendJson(['status' => 'error', 'message' => 'Access denied. Administrator role required.'], 403);
    }
    return $user;
}

function logActivity(PDO $pdo, ?int $userId, string $action, string $details = ''): void {
    try {
        $stmt = $pdo->prepare('INSERT INTO admin_logs (user_id, action, details) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $action, $details]);
    } catch (Throwable $e) {
        // Logging should never break the main user request
    }
}

function httpRequestJson(string $url, string $method = 'GET', ?array $body = null, int $timeout = 20): array {
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'PHP cURL extension is not enabled.'];
    }

    $ch = curl_init($url);
    $headers = ['Accept: application/json'];

    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_CONNECTTIMEOUT => 8,
    ];

    if ($method === 'POST') {
        $headers[] = 'Content-Type: application/json';
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = json_encode($body ?? []);
    }

    $opts[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opts);

    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($raw === false || $err) {
        return ['ok' => false, 'error' => 'External service unreachable: ' . ($err ?: 'timeout')];
    }

    $decoded = json_decode($raw, true);
    if ($code >= 400 || !is_array($decoded)) {
        $msg = $decoded['error']['message'] ?? "External API returned HTTP $code";
        return ['ok' => false, 'error' => $msg, 'code' => $code];
    }

    return ['ok' => true, 'data' => $decoded];
}
