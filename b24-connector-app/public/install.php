<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/**
 * @var array<string, mixed> $config
 * @var \Leadspace\B24Connector\Storage\AppStorage $storage
 * @var \Leadspace\B24Connector\Service\Bitrix24Client $b24Client
 */

$domain = trim((string) ($_REQUEST['DOMAIN'] ?? $_REQUEST['auth']['domain'] ?? ''));
$accessToken = trim((string) ($_REQUEST['AUTH_ID'] ?? $_REQUEST['auth']['access_token'] ?? ''));
$refreshToken = trim((string) ($_REQUEST['REFRESH_ID'] ?? $_REQUEST['auth']['refresh_token'] ?? ''));
$memberId = trim((string) ($_REQUEST['member_id'] ?? $_REQUEST['auth']['member_id'] ?? ''));
$expiresIn = (int) ($_REQUEST['AUTH_EXPIRES'] ?? $_REQUEST['auth']['expires_in'] ?? 3600);

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443
    ? 'https'
    : 'http';
$host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
$dirUri = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$baseUrl = $scheme . '://' . $host . $dirUri;

$installSuccess = false;
$errorMessage = '';

if ($domain !== '' && $accessToken !== '') {
    $storage->savePortalTokens($domain, $accessToken, $refreshToken, time() + $expiresIn, $memberId);

    $regResult = $b24Client->registerConnector($domain, $baseUrl . '/activate.php', $accessToken);
    $b24Client->bindEvent($domain, 'OnImConnectorMessageAdd', $baseUrl . '/webhook.php', $accessToken);
    $b24Client->bindEvent($domain, 'ONAPPUNINSTALL', $baseUrl . '/uninstall.php', $accessToken);

    if (empty($regResult['error'])) {
        $installSuccess = true;
    } else {
        $errorMessage = (string) ($regResult['error_description'] ?? $regResult['error'] ?? 'Connector registration error');
    }
} else {
    $errorMessage = 'Missing DOMAIN or AUTH_ID from Bitrix24.';
}

if (!empty($_REQUEST['event'])) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['status' => $installSuccess ? 'ok' : 'error', 'message' => $errorMessage], JSON_UNESCAPED_UNICODE);
    return;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Установка коннектора Битрикс24</title>
    <script src="//api.bitrix24.com/api/v1/"></script>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f5f7fa;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            color: #1e293b;
        }
        .card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 8px 28px rgba(15, 23, 42, 0.1);
            padding: 32px;
            max-width: 440px;
            text-align: center;
        }
        .icon { font-size: 46px; margin-bottom: 14px; color: <?= $installSuccess ? '#16a34a' : '#dc2626' ?>; }
        .btn {
            background: #1d4ed8;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 12px 24px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 12px;
        }
    </style>
</head>
<body>
<div class="card">
    <?php if ($installSuccess): ?>
        <div class="icon">✓</div>
        <h2>Коннектор установлен</h2>
        <p>Коннектор <b><?= htmlspecialchars((string) $config['bitrix']['connector_name']) ?></b> зарегистрирован в Контакт-центре Битрикс24.</p>
        <button id="finishBtn" class="btn">Завершить установку</button>
        <script>
            BX24.init(function () {
                document.getElementById('finishBtn').addEventListener('click', function () {
                    BX24.installFinish();
                });
            });
        </script>
    <?php else: ?>
        <div class="icon">✗</div>
        <h2>Ошибка установки</h2>
        <p><?= htmlspecialchars($errorMessage) ?></p>
    <?php endif; ?>
</div>
</body>
</html>
