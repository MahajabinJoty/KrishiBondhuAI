<?php
// Copy this file to config.php and fill in your local credentials.
// Never commit config.php or real API keys to GitHub.

return [
    'db_host' => getenv('DB_HOST') ?: '127.0.0.1',
    'db_name' => getenv('DB_NAME') ?: 'krishibondhu_ai',
    'db_user' => getenv('DB_USER') ?: 'root',
    'db_pass' => getenv('DB_PASS') ?: '',

    // Google Gemini API Key (keep server-side only)
    'gemini_api_key' => getenv('GEMINI_API_KEY') ?: '',
    'gemini_model'   => getenv('GEMINI_MODEL') ?: 'gemini-2.5-flash',

    // OpenWeatherMap API Key (optional; Open-Meteo works free without a key)
    'weather_api_key' => getenv('WEATHER_API_KEY') ?: '',
];
