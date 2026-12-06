<?php
// GET /api/admin/logs — Admin-only system logs and platform overview counts

require_once dirname(__DIR__) . '/includes/helpers.php';

requireAdmin();
$pdo = getDB();

$logs = $pdo->query(
    'SELECT l.log_id, l.user_id, u.full_name, u.email, l.action, l.details, l.created_at
     FROM admin_logs l
     LEFT JOIN users u ON u.user_id = l.user_id
     ORDER BY l.log_id DESC
     LIMIT 50'
)->fetchAll();

$summary = [
    'total_users'        => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'active_users'       => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn(),
    'total_screenings'   => (int)$pdo->query('SELECT COUNT(*) FROM disease_screening_reports')->fetchColumn(),
    'total_chats'        => (int)$pdo->query('SELECT COUNT(*) FROM bengali_chat_sessions')->fetchColumn(),
    'total_calculations' => (int)$pdo->query('SELECT COUNT(*) FROM fertilizer_calculations')->fetchColumn(),
];

sendJson([
    'status'  => 'success',
    'summary' => $summary,
    'logs'    => $logs,
]);
