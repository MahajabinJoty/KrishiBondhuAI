<?php
// GET /api/disease/result?id={result_id} — Retrieve an authorized saved screening result

require_once dirname(__DIR__) . '/includes/helpers.php';

$user   = requireAuth();
$userId = (int)$user['user_id'];
$id     = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    sendJson(['status' => 'error', 'message' => 'Valid result id is required.'], 400);
}

$pdo = getDB();
if ($user['role'] === 'admin') {
    $stmt = $pdo->prepare(
        'SELECT r.*, c.crop_name_bn, c.crop_name_en, d.disease_name_bn AS ref_disease_name
         FROM disease_screening_reports r
         LEFT JOIN crops c ON c.crop_id = r.crop_id
         LEFT JOIN crop_diseases d ON d.disease_id = r.disease_id
         WHERE r.report_id = ?'
    );
    $stmt->execute([$id]);
} else {
    $stmt = $pdo->prepare(
        'SELECT r.*, c.crop_name_bn, c.crop_name_en, d.disease_name_bn AS ref_disease_name
         FROM disease_screening_reports r
         LEFT JOIN crops c ON c.crop_id = r.crop_id
         LEFT JOIN crop_diseases d ON d.disease_id = r.disease_id
         WHERE r.report_id = ? AND r.user_id = ?'
    );
    $stmt->execute([$id, $userId]);
}

$row = $stmt->fetch();
if (!$row) {
    sendJson(['status' => 'error', 'message' => 'Screening result not found or access denied.'], 404);
}

$row['caution_note'] = 'সতর্কতা: এটি প্রাথমিক এআই স্ক্রিনিং। নিশ্চিত সিদ্ধান্তের আগে কৃষি কর্মকর্তার পরামর্শ নিন।';

sendJson([
    'status' => 'success',
    'result' => $row,
]);
