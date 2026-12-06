<?php
// GET/POST /api/fertilizer/calculate — Reference-based fertilizer calculator

require_once dirname(__DIR__) . '/includes/helpers.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo    = getDB();

// GET returns supported crops & verified reference guidelines
if ($method === 'GET') {
    $rows = $pdo->query(
        'SELECT c.crop_id, c.crop_name_bn, c.crop_name_en, c.season, c.optimal_temp,
                g.guideline_id, g.urea_rate_bigha, g.tsp_rate_bigha, g.mop_rate_bigha, g.application_stage
         FROM crops c
         INNER JOIN fertilizer_guidelines g ON g.crop_id = c.crop_id
         ORDER BY c.crop_id ASC'
    )->fetchAll();

    sendJson(['status' => 'success', 'crops' => $rows]);
}

if ($method !== 'POST') {
    sendJson(['status' => 'error', 'message' => 'Method not allowed.'], 405);
}

$user   = requireAuth();
$userId = (int)$user['user_id'];
$data   = getJsonBody();

$cropId = (int)($data['crop_id'] ?? 0);
$area   = (float)($data['land_area_bigha'] ?? $data['area'] ?? 0);
$unit   = strtolower(trim((string)($data['unit'] ?? 'bigha')));

if ($cropId <= 0 || $area <= 0) {
    sendJson(['status' => 'error', 'message' => 'Please select a crop and enter a valid positive land area.'], 400);
}

// Convert supported units to Bigha (1 Bigha = 33 decimals, 1 Acre = 100 decimals)
$areaBigha = match ($unit) {
    'decimal', 'shotok' => $area / 33.0,
    'acre'              => ($area * 100.0) / 33.0,
    default             => $area,
};
$areaBigha = round($areaBigha, 2);

$stmt = $pdo->prepare(
    'SELECT c.crop_name_bn, c.crop_name_en,
            g.urea_rate_bigha, g.tsp_rate_bigha, g.mop_rate_bigha, g.application_stage
     FROM crops c
     INNER JOIN fertilizer_guidelines g ON g.crop_id = c.crop_id
     WHERE c.crop_id = ?'
);
$stmt->execute([$cropId]);
$guide = $stmt->fetch();

if (!$guide) {
    sendJson(['status' => 'error', 'message' => 'No verified fertilizer guideline found for this crop.'], 404);
}

$ureaKg = round($areaBigha * (float)$guide['urea_rate_bigha'], 2);
$tspKg  = round($areaBigha * (float)$guide['tsp_rate_bigha'], 2);
$mopKg  = round($areaBigha * (float)$guide['mop_rate_bigha'], 2);

$ins = $pdo->prepare(
    'INSERT INTO fertilizer_calculations (user_id, crop_id, land_area_bigha, urea_kg, tsp_kg, mop_kg)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$ins->execute([$userId, $cropId, $areaBigha, $ureaKg, $tspKg, $mopKg]);
$calcId = (int)$pdo->lastInsertId();

logActivity($pdo, $userId, 'FERTILIZER_CALC', "Calculated for {$guide['crop_name_en']} ({$areaBigha} bigha)");

sendJson([
    'status'  => 'success',
    'calc_id' => $calcId,
    'result'  => [
        'crop_id'           => $cropId,
        'crop_name_bn'      => $guide['crop_name_bn'],
        'crop_name_en'      => $guide['crop_name_en'],
        'land_area_bigha'   => $areaBigha,
        'urea_kg'           => $ureaKg,
        'tsp_kg'            => $tspKg,
        'mop_kg'            => $mopKg,
        'unit'              => 'kg',
        'application_stage' => $guide['application_stage'],
        'reference_note'    => 'নোট: এই হিসাবটি নির্ধারিত রেফারেন্স তথ্য ও আপনার প্রদত্ত জমির পরিমাণের উপর ভিত্তি করে তৈরি। মাটির উর্বরতা অনুযায়ী প্রয়োগের আগে স্থানীয় কৃষি কর্মকর্তার পরামর্শ নিন।',
    ],
]);
