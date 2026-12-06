<?php
// GET /api/history — Unified saved activity history for the authenticated farmer

require_once __DIR__ . '/helpers.php';

$user   = requireAuth();
$userId = (int)$user['user_id'];
$pdo    = getDB();

$screenings = $pdo->prepare(
    'SELECT r.report_id, r.leaf_image_path, r.ai_diagnosis_bn, r.confidence_score, r.status, r.created_at,
            c.crop_name_bn, c.crop_name_en
     FROM disease_screening_reports r
     LEFT JOIN crops c ON c.crop_id = r.crop_id
     WHERE r.user_id = ?
     ORDER BY r.report_id DESC
     LIMIT 20'
);
$screenings->execute([$userId]);

$chats = $pdo->prepare(
    'SELECT session_id, query_text_bn, ai_response_bn, input_type, created_at
     FROM bengali_chat_sessions
     WHERE user_id = ?
     ORDER BY session_id DESC
     LIMIT 20'
);
$chats->execute([$userId]);

$calcs = $pdo->prepare(
    'SELECT f.calc_id, f.land_area_bigha, f.urea_kg, f.tsp_kg, f.mop_kg, f.created_at,
            c.crop_name_bn, c.crop_name_en
     FROM fertilizer_calculations f
     INNER JOIN crops c ON c.crop_id = f.crop_id
     WHERE f.user_id = ?
     ORDER BY f.calc_id DESC
     LIMIT 20'
);
$calcs->execute([$userId]);

$alerts = $pdo->prepare(
    'SELECT alert_id, district_name, temperature_c, weather_condition, advisory_message_bn, created_at
     FROM weather_alerts
     WHERE user_id = ?
     ORDER BY alert_id DESC
     LIMIT 10'
);
$alerts->execute([$userId]);

sendJson([
    'status'       => 'success',
    'screenings'   => $screenings->fetchAll(),
    'chats'        => $chats->fetchAll(),
    'calculations' => $calcs->fetchAll(),
    'weather'      => $alerts->fetchAll(),
]);
