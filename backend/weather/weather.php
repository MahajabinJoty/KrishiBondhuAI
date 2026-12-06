<?php
// GET /api/weather?location={location} — Weather information & localized farming advisory

require_once dirname(__DIR__) . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJson(['status' => 'error', 'message' => 'Method not allowed. Use GET.'], 405);
}

$user   = requireAuth();
$userId = (int)$user['user_id'];
$pdo    = getDB();

$location = trim((string)($_GET['location'] ?? ''));
if ($location === '') {
    $pStmt = $pdo->prepare('SELECT district FROM farmer_profiles WHERE user_id = ?');
    $pStmt->execute([$userId]);
    $location = trim((string)($pStmt->fetchColumn() ?: 'Dhaka'));
}

// 1. Geocode location via Open-Meteo Geocoding API (no key required)
$geoUrl = 'https://geocoding-api.open-meteo.com/v1/search?name=' . urlencode($location) . '&count=1&language=en&format=json';
$geoRes = httpRequestJson($geoUrl, 'GET', null, 12);

if (!$geoRes['ok']) {
    sendJson([
        'status'  => 'error',
        'message' => 'Weather service is currently unreachable. Please try again later.',
    ], 503);
}

$place = $geoRes['data']['results'][0] ?? null;
if (!$place) {
    sendJson([
        'status'  => 'error',
        'message' => "Could not find location '{$location}'. Try a district name like Dhaka, Khulna, Rajshahi, or Sylhet.",
    ], 404);
}

$lat = $place['latitude'];
$lon = $place['longitude'];
$resolvedName = $place['name'] . (!empty($place['country']) ? ', ' . $place['country'] : '');

// 2. Fetch current weather + 5-day forecast from Open-Meteo
$wxUrl = "https://api.open-meteo.com/v1/forecast?latitude={$lat}&longitude={$lon}"
       . "&current=temperature_2m,relative_humidity_2m,wind_speed_10m,weather_code"
       . "&daily=weather_code,temperature_2m_max,temperature_2m_min&timezone=auto&forecast_days=5";

$wxRes = httpRequestJson($wxUrl, 'GET', null, 12);
if (!$wxRes['ok'] || empty($wxRes['data']['current'])) {
    sendJson([
        'status'  => 'error',
        'message' => 'Failed to retrieve forecast data from the weather API. Please retry.',
    ], 503);
}

$cur  = $wxRes['data']['current'];
$temp = round((float)$cur['temperature_2m'], 1);
$hum  = (int)($cur['relative_humidity_2m'] ?? 0);
$wind = round((float)($cur['wind_speed_10m'] ?? 0), 1);
$code = (int)($cur['weather_code'] ?? 0);

function describeWeatherCode(int $code): array {
    return match (true) {
        $code === 0                 => ['Clear Sky', 'পরিষ্কার আকাশ'],
        in_array($code, [1, 2], true) => ['Partly Cloudy', 'আংশিক মেঘলা'],
        $code === 3                 => ['Overcast', 'মেঘাচ্ছন্ন'],
        in_array($code, [45, 48], true) => ['Foggy', 'কুয়াশাচ্ছন্ন'],
        $code >= 51 && $code <= 67  => ['Rainy', 'বৃষ্টিপাত'],
        $code >= 80 && $code <= 82  => ['Rain Showers', 'দমকা বৃষ্টি'],
        $code >= 95                 => ['Thunderstorm', 'বজ্রসহ বৃষ্টি'],
        default                     => ['Fair Weather', 'স্বাভাবিক আবহাওয়া'],
    };
}

[$condEn, $condBn] = describeWeatherCode($code);

// Build practical Bangla farming advisory
if ($code >= 51) {
    $advisoryBn = "আজ {$place['name']} এলাকায় {$condBn} ({$temp}°C) থাকতে পারে। জমিতে অতিরিক্ত পানি জমে থাকলে নিষ্কাশনের ব্যবস্থা রাখুন এবং বৃষ্টির সময় সার বা স্প্রে দেওয়া থেকে বিরত থাকুন।";
} elseif ($temp >= 34) {
    $advisoryBn = "তাপমাত্রা তুলনামূলক বেশি ({$temp}°C)। সকাল বা বিকেলে হালকা সেচ দিন যাতে ফসলের পানির ঘাটতি না হয়।";
} elseif ($hum >= 82) {
    $advisoryBn = "আর্দ্রতা বেশি ({$hum}%) থাকায় ছত্রাকজনিত রোগের ঝুঁকি বাড়তে পারে। ফসলের পাতা নিয়মিত পর্যবেক্ষণ করুন।";
} else {
    $advisoryBn = "আবহাওয়া মোটামুটি অনুকূল ({$condBn}, {$temp}°C)। নিয়মিত মাঠ পরিদর্শন করুন; যেকোনো স্প্রে করার আগে বাতাসের গতি ({$wind} km/h) ও স্থানীয় কৃষি পরামর্শ যাচাই করুন।";
}

// Build 5-day forecast strip
$forecast = [];
$daily = $wxRes['data']['daily'] ?? [];
$dates = $daily['time'] ?? [];
foreach ($dates as $i => $dateStr) {
    $dCode = (int)($daily['weather_code'][$i] ?? 0);
    [$dEn, $dBn] = describeWeatherCode($dCode);
    $forecast[] = [
        'date'         => $dateStr,
        'day_label'    => date('D', strtotime($dateStr)),
        'temp_max'     => round((float)($daily['temperature_2m_max'][$i] ?? $temp), 1),
        'temp_min'     => round((float)($daily['temperature_2m_min'][$i] ?? $temp), 1),
        'condition_en' => $dEn,
        'condition_bn' => $dBn,
    ];
}

// Save weather alert snapshot
$ins = $pdo->prepare(
    'INSERT INTO weather_alerts (user_id, district_name, temperature_c, weather_condition, advisory_message_bn)
     VALUES (?, ?, ?, ?, ?)'
);
$ins->execute([$userId, $place['name'], $temp, $condEn, $advisoryBn]);

sendJson([
    'status'  => 'success',
    'weather' => [
        'location'            => $resolvedName,
        'district'            => $place['name'],
        'temperature_c'       => $temp,
        'humidity'            => $hum,
        'wind_kmh'            => $wind,
        'condition_en'        => $condEn,
        'condition_bn'        => $condBn,
        'advisory_message_bn' => $advisoryBn,
        'spray_caution'       => 'সতর্কতা: শুধুমাত্র আবহাওয়ার তথ্যের ওপর নির্ভর করে কীটনাশক স্প্রে করবেন না; প্রয়োজনে কৃষি কর্মকর্তার পরামর্শ নিন।',
        'forecast'            => $forecast,
    ],
]);
