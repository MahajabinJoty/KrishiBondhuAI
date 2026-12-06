<?php
// Server-side Google Gemini API helper

require_once __DIR__ . '/helpers.php';

function callGemini(string $prompt, ?string $imagePath = null): array {
    $cfg    = loadAppConfig();
    $apiKey = trim((string)($cfg['gemini_api_key'] ?? ''));
    $model  = trim((string)($cfg['gemini_model'] ?? 'gemini-2.5-flash'));

    if ($apiKey === '') {
        return [
            'ok'    => false,
            'error' => 'AI service is not configured yet. Please set GEMINI_API_KEY in backend/config/config.php or .env.',
        ];
    }

    $parts = [['text' => $prompt]];

    if ($imagePath !== null) {
        if (!is_file($imagePath)) {
            return ['ok' => false, 'error' => 'Uploaded leaf image file could not be found on server.'];
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $imagePath);
        finfo_close($finfo);

        $bytes = file_get_contents($imagePath);
        if ($bytes === false) {
            return ['ok' => false, 'error' => 'Could not read image file for AI screening.'];
        }

        $parts[] = [
            'inline_data' => [
                'mime_type' => $mime ?: 'image/jpeg',
                'data'      => base64_encode($bytes),
            ],
        ];
    }

    $url = "https://generativelanguage.googleapis.com/v1beta/models/" . urlencode($model) . ":generateContent?key=" . urlencode($apiKey);
    $res = httpRequestJson($url, 'POST', [
        'contents' => [['parts' => $parts]],
        'generationConfig' => [
            'temperature' => 0.3,
        ],
    ], 30);

    if (!$res['ok']) {
        return ['ok' => false, 'error' => $res['error'] ?? 'AI service is currently unavailable. Please try again.'];
    }

    $text = $res['data']['candidates'][0]['content']['parts'][0]['text'] ?? '';
    if (trim($text) === '') {
        return ['ok' => false, 'error' => 'AI service returned an empty response. Please try again.'];
    }

    return ['ok' => true, 'text' => trim($text)];
}
