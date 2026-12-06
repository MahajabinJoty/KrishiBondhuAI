<?php
// GET /api/chat/history — Retrieve chat history for current user

require_once dirname(__DIR__) . '/includes/helpers.php';

$user   = requireAuth();
$userId = (int)$user['user_id'];
$pdo    = getDB();

$stmt = $pdo->prepare(
    'SELECT session_id, query_text_bn, ai_response_bn, input_type, created_at
     FROM bengali_chat_sessions
     WHERE user_id = ?
     ORDER BY session_id DESC
     LIMIT 30'
);
$stmt->execute([$userId]);
$sessions = array_reverse($stmt->fetchAll());

sendJson([
    'status'   => 'success',
    'sessions' => $sessions,
]);
