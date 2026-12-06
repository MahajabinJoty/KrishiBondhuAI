<?php
// POST /api/disease/detect — Run preliminary AI screening on uploaded leaf image

require_once dirname(__DIR__) . '/includes/gemini.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(['status' => 'error', 'message' => 'Method not allowed. Use POST.'], 405);
}

$user   = requireAuth();
$userId = (int)$user['user_id'];
$data   = getJsonBody();

$imageId = (int)($data['image_id'] ?? $data['report_id'] ?? 0);
if ($imageId <= 0) {
    sendJson(['status' => 'error', 'message' => 'Valid image_id is required for screening.'], 400);
}

$pdo = getDB();
$stmt = $pdo->prepare(
    'SELECT r.report_id, r.user_id, r.crop_id, r.leaf_image_path,
            c.crop_name_bn, c.crop_name_en
     FROM disease_screening_reports r
     LEFT JOIN crops c ON c.crop_id = r.crop_id
     WHERE r.report_id = ? AND r.user_id = ?'
);
$stmt->execute([$imageId, $userId]);
$report = $stmt->fetch();

if (!$report) {
    sendJson(['status' => 'error', 'message' => 'Uploaded image record not found.'], 404);
}

if (!empty($data['crop_id']) && (int)$data['crop_id'] !== (int)$report['crop_id']) {
    $cropId = (int)$data['crop_id'];
    $pdo->prepare('UPDATE disease_screening_reports SET crop_id = ? WHERE report_id = ?')
        ->execute([$cropId, $imageId]);
    $cStmt = $pdo->prepare('SELECT crop_name_bn, crop_name_en FROM crops WHERE crop_id = ?');
    $cStmt->execute([$cropId]);
    $crop = $cStmt->fetch();
    $report['crop_id'] = $cropId;
    $report['crop_name_bn'] = $crop['crop_name_bn'] ?? '';
    $report['crop_name_en'] = $crop['crop_name_en'] ?? '';
}

$cropLabel = trim(($report['crop_name_en'] ?? '') . ' ' . ($report['crop_name_bn'] ?? '')) ?: 'Unknown crop';
$fullPath  = dirname(__DIR__, 2) . '/' . $report['leaf_image_path'];

$prompt = <<<PROMPT
You are an agricultural preliminary screening assistant for Bangladeshi farmers.
Analyze this uploaded crop leaf image (selected crop: {$cropLabel}).
Return ONLY a valid JSON object (no markdown fences) with these exact keys:
{
  "disease_name_bn": "Short possible issue or healthy status in Bangla (with English name in brackets)",
  "confidence": 0.78,
  "is_unclear": false,
  "symptoms_bn": "2-3 simple sentences in Bangla describing visible symptoms or healthy signs",
  "prevention_tips_bn": "2-3 safe preventive care tips in simple Bangla",
  "organic_remedy_bn": "Safe general or organic care suggestions in Bangla without prescribing chemical pesticide doses"
}
Rules:
- If the image is blurry, not a plant leaf, or uncertain, set "is_unclear": true, lower "confidence" below 0.50, and ask the farmer in Bangla to upload a clearer close-up photo in good daylight.
- Never claim confirmed laboratory diagnosis.
PROMPT;

$ai = callGemini($prompt, $fullPath);
if (!$ai['ok']) {
    $pdo->prepare('UPDATE disease_screening_reports SET status = "failed" WHERE report_id = ?')
        ->execute([$imageId]);
    sendJson([
        'status'  => 'error',
        'message' => $ai['error'] . ' You can retry screening shortly.',
    ], 503);
}

// Parse JSON returned by Gemini
$rawText = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $ai['text']);
$parsed  = json_decode(trim($rawText), true);

if (!is_array($parsed) || empty($parsed['disease_name_bn'])) {
    $parsed = [
        'disease_name_bn'    => 'প্রাথমিক পর্যবেক্ষণ সম্পন্ন',
        'confidence'         => 0.60,
        'is_unclear'         => false,
        'symptoms_bn'        => $ai['text'],
        'prevention_tips_bn' => 'সুষম সার ও পরিষ্কার জমি বজায় রাখুন।',
        'organic_remedy_bn'  => 'জৈব ব্যবস্থাপনা অনুসরণ করুন এবং প্রয়োজনে কৃষি কর্মকর্তার পরামর্শ নিন।',
    ];
}

$confidence = max(0.0, min(1.0, (float)($parsed['confidence'] ?? 0.65)));
$summaryBn  = $parsed['disease_name_bn'] . "\n\nলক্ষণ: " . ($parsed['symptoms_bn'] ?? '')
            . "\nপ্রতিরোধ: " . ($parsed['prevention_tips_bn'] ?? '')
            . "\nজৈব পরামর্শ: " . ($parsed['organic_remedy_bn'] ?? '');

// Match known disease_id if crop has a matching title
$matchedDiseaseId = null;
if (!empty($report['crop_id'])) {
    $dStmt = $pdo->prepare('SELECT disease_id, disease_name_bn FROM crop_diseases WHERE crop_id = ?');
    $dStmt->execute([$report['crop_id']]);
    foreach ($dStmt->fetchAll() as $row) {
        if (mb_stripos($parsed['disease_name_bn'], mb_substr($row['disease_name_bn'], 0, 6)) !== false) {
            $matchedDiseaseId = (int)$row['disease_id'];
            break;
        }
    }
}

$upd = $pdo->prepare(
    'UPDATE disease_screening_reports
     SET disease_id = ?, ai_diagnosis_bn = ?, confidence_score = ?, status = "analyzed"
     WHERE report_id = ?'
);
$upd->execute([$matchedDiseaseId, $summaryBn, $confidence, $imageId]);

logActivity($pdo, $userId, 'DISEASE_DETECT', "Screened image #$imageId ({$parsed['disease_name_bn']})");

sendJson([
    'status'    => 'success',
    'result_id' => $imageId,
    'result'    => [
        'result_id'          => $imageId,
        'crop_name_bn'       => $report['crop_name_bn'] ?? '',
        'crop_name_en'       => $report['crop_name_en'] ?? '',
        'leaf_image_path'    => $report['leaf_image_path'],
        'disease_name_bn'    => $parsed['disease_name_bn'],
        'confidence_score'   => $confidence,
        'is_unclear'         => !empty($parsed['is_unclear']),
        'symptoms_bn'        => $parsed['symptoms_bn'] ?? '',
        'prevention_tips_bn' => $parsed['prevention_tips_bn'] ?? '',
        'organic_remedy_bn'  => $parsed['organic_remedy_bn'] ?? '',
        'caution_note'       => 'সতর্কতা: এটি প্রাথমিক এআই স্ক্রিনিং মাত্র, নিশ্চিত রোগ নির্ণয় নয়। চূড়ান্ত পরামর্শের জন্য স্থানীয় কৃষি কর্মকর্তার (হটলাইন ৩৩৩১) সাথে যোগাযোগ করুন।',
    ],
]);
