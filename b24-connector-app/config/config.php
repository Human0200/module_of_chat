<?php

declare(strict_types=1);

$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $line, 2);
        $key = trim($key);
        $val = trim($val, " \t\n\r\0\x0B\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $val);
            $_ENV[$key] = $val;
        }
    }
}

return [
    'bitrix' => [
        'client_id' => (string) (getenv('B24_CLIENT_ID') ?: ''),
        'client_secret' => (string) (getenv('B24_CLIENT_SECRET') ?: ''),
        'connector_id' => (string) (getenv('B24_CONNECTOR_ID') ?: 'leadspace_site_chat'),
        'connector_name' => (string) (getenv('B24_CONNECTOR_NAME') ?: 'Онлайн-чат сайта (Leadspace)'),
        'rest_base_url' => (string) (getenv('B24_REST_BASE_URL') ?: ''),
    ],
    'site' => [
        'webhook_url' => (string) (getenv('SITE_WEBHOOK_URL') ?: ''),
        'webhook_secret' => (string) (getenv('SITE_WEBHOOK_SECRET') ?: ''),
        'app_api_secret' => (string) (getenv('APP_API_SECRET') ?: ''),
    ],
    'storage' => [
        'sqlite_path' => dirname(__DIR__) . '/storage/app.sqlite',
    ],
];
