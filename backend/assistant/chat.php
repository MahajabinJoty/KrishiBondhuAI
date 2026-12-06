<?php
// POST /api/chat — Bengali AI Farming Assistant

require_once dirname(__DIR__) . '/includes/gemini.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(['status' => 'error', 'message' => 'Method not allowed. Use POST.'], 405);
}

$user   = requireAuth();
$userId = (int)$user['user_id'];
$data   = getJsonBody();

$message   = trim((string)($data['message'] ?? ''));
$inputType = ($data['input_type'] ?? 'text') === 'voice' ? 'voice' : 'text';

if ($message === '') {
    sendJson(['status' => 'error', 'message' => 'Please enter a farming question first.'], 400);
}
if (mb_strlen($message) > 1000) {
    sendJson(['status' => 'error', 'message' => 'Question is too long (maximum 1000 characters).'], 400);
}

$prompt = <<<PROMPT
You are "KrishiBondhu AI" (কৃষিবন্ধু এআই), a helpful farming assistant for farmers in Bangladesh.
Farmer's question: "{$message}"

Instructions:
- Reply in clear, friendly, easy-to-understand Bengali (Bangla). If the farmer wrote in English or Banglish, still answer clearly in simple Bangla (with key terms if helpful).
- Give practical, bullet-pointed guidance (3-5 short points) for crops common in Bangladesh.
- Do not prescribe specific chemical pesticide dosages or claim guaranteed diagnoses.
- End with a brief reminder to consult a local Upazila Agriculture Officer (উপজেলা কৃষি কর্মকর্তা / ৩৩৩১) for serious or unclear crop issues.
PROMPT;

$ai = callGemini($prompt);
if (!$ai['ok']) {
    sendJson([
        'status'  => 'error',
        'message' => $ai['error'] . ' Please try again.',
    ], 503);
}

$reply = $ai['text'];
$pdo   = getDB();

$stmt = $pdo->prepare(
    'INSERT INTO bengali_chat_sessions (user_id, query_text_bn, ai_response_bn, input_type)
     VALUES (?, ?, ?, ?)'
);
$stmt->execute([$userId, $message, $reply, $inputType]);
$sessionId = (int)$pdo->lastInsertId();

logActivity($pdo, $userId, 'AI_CHAT', "Chat #$sessionId ($inputType)");

sendJson([
    'status'     => 'success',
    'session_id' => $sessionId,
    'reply'      => $reply,
]);
