<?php
// Optional router for running locally with: php -S localhost:8000 router.php

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (str_starts_with($uri, '/api/')) {
    require __DIR__ . '/api/index.php';
    return true;
}

if ($uri === '/' || $uri === '') {
    header('Location: /KrishiBondhu%20AI/index.html');
    return true;
}

return false;
