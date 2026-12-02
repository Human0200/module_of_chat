<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/**
 * @var array<string, mixed> $config
 * @var \Leadspace\B24Connector\Storage\AppStorage $storage
 * @var \Leadspace\B24Connector\Service\Bitrix24Client $b24Client
 */

$placement = (string) ($_REQUEST['PLACEMENT'] ?? '');
$options = json_decode((string) ($_REQUEST['PLACEMENT_OPTIONS'] ?? '{}'), true);
if (!is_array($options)) {
    $options = [];
}

$domain = trim((string) ($_REQUEST['DOMAIN'] ?? $_REQUEST['auth']['domain'] ?? $_POST['domain'] ?? ''));
$accessToken = trim((string) ($_REQUEST['AUTH_ID'] ?? $_REQUEST['auth']['access_token'] ?? ''));
$refreshToken = trim((string) ($_REQUEST['REFRESH_ID'] ?? $_REQUEST['auth']['refresh_token'] ?? ''));
$expiresIn = (int) ($_REQUEST['AUTH_EXPIRES'] ?? $_REQUEST['auth']['expires_in'] ?? 3600);

if ($domain !== '' && $accessToken !== '') {
    $storage->savePortalTokens($domain, $accessToken, $refreshToken, time() + $expiresIn);
}

$portal = $storage->getPortal($domain !== '' ? $domain : null);
if ($domain === '' && $portal !== null) {
    $domain = (string) $portal['domain'];
}

$activated = false;
$activationMessage = '';
$lineId = (int) ($options['LINE'] ?? ($portal['line_id'] ?? 0));
$activeStatus = isset($options['ACTIVE_STATUS']) ? (bool) $options['ACTIVE_STATUS'] : true;

if ($placement === 'SETTING_CONNECTOR' && $lineId > 0 && $domain !== '') {
    $result = $b24Client->activateConnector($domain, $lineId, $activeStatus, $accessToken !== '' ? $accessToken : null);
    if (!empty($result['result'])) {
        $storage->setOpenLine($domain, $lineId, $activeStatus);
        $activated = true;
        $activationMessage = "Открытая линия #{$lineId} подключена.";
        $portal = $storage->getPortal($domain);
    } else {
        $activationMessage = 'Ошибка активации: ' . (string) ($result['error_description'] ?? $result['error'] ?? 'Unknown error');
    }
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443
    ? 'https'
    : 'http';
$host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
$dirUri = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$sendEndpointUrl = $scheme . '://' . $host . $dirUri . '/send.php';

$settingsSaved = false;
$handshakeStatus = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_site_settings']) && $domain !== '') {
    $postedWebhookUrl = trim((string) ($_POST['site_webhook_url'] ?? ''));
    $postedWebhookSecret = trim((string) ($_POST['site_webhook_secret'] ?? ''));
    $postedLineId = (int) ($_POST['line_id'] ?? $lineId);

    if ($postedLineId > 0) {
        $b24Client->registerConnector($domain, $scheme . '://' . $host . $dirUri . '/activate.php');
        $b24Client->bindEvent($domain, 'OnImConnectorMessageAdd', $scheme . '://' . $host . $dirUri . '/webhook.php');
        $actRes = $b24Client->activateConnector($domain, $postedLineId, true);
        if (!empty($actRes['result'])) {
            $storage->setOpenLine($domain, $postedLineId, true);
            $lineId = $postedLineId;
        }
    }

    $storage->saveSiteSettings(
        $domain,
        $postedWebhookUrl,
        $postedWebhookSecret,
        ''
    );
    $settingsSaved = true;
    $portal = $storage->getPortal($domain);

    if ($postedWebhookUrl !== '') {
        $ch = curl_init($postedWebhookUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'event' => 'CONNECTOR_HANDSHAKE',
                'secret' => $postedWebhookSecret,
                'send_url' => $sendEndpointUrl,
                'domain' => $domain,
                'line_id' => $lineId,
                'active' => $activeStatus ? 1 : 0,
            ]),
            CURLOPT_TIMEOUT => 8,
        ]);
        $resp = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decodedResp = is_string($resp) ? json_decode($resp, true) : null;
        if ($httpCode >= 200 && $httpCode < 300 && is_array($decodedResp) && ($decodedResp['data']['status'] ?? '') === 'connected') {
            $handshakeStatus = 'Сайт подтвердил подключение.';
        } else {
            $handshakeStatus = 'Настройки сохранены в приложении, но сайт не подтвердил подключение (HTTP ' . $httpCode . ').';
        }
    }
}

$siteWebhookUrl = (string) (($portal['site_webhook_url'] ?? '') !== '' ? $portal['site_webhook_url'] : ($config['site']['webhook_url'] ?? ''));
$siteWebhookSecret = (string) (($portal['site_webhook_secret'] ?? '') !== '' ? $portal['site_webhook_secret'] : ($config['site']['webhook_secret'] ?? ''));
$openLines = $domain !== '' ? $b24Client->getOpenLines($domain) : [];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Настройка коннектора Leadspace</title>
    <script src="//api.bitrix24.com/api/v1/"></script>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f8fafc; padding: 24px; color: #1e293b; }
        .card { background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 24px; max-width: 620px; margin: 0 auto 16px; }
        h2 { margin: 0 0 14px; font-size: 19px; }
        .alert { padding: 10px 14px; border-radius: 8px; margin-bottom: 14px; font-size: 14px; }
        .alert--ok { background: #dcfce7; color: #166534; }
        .alert--err { background: #fee2e2; color: #991b1b; }
        .field { margin-bottom: 14px; }
        .field label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px; }
        .field input { width: 100%; box-sizing: border-box; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; }
        .hint { font-size: 12px; color: #64748b; margin-top: 4px; }
        .btn { background: #1d4ed8; color: #fff; border: none; border-radius: 8px; padding: 10px 20px; font-size: 14px; font-weight: 600; cursor: pointer; }
        code { background: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-size: 12px; word-break: break-all; }
    </style>
</head>
<body>
<div class="card">
    <h2>Коннектор «Онлайн-чат сайта»</h2>

    <?php if ($activationMessage !== ''): ?>
        <div class="alert <?= $activated ? 'alert--ok' : 'alert--err' ?>"><?= htmlspecialchars($activationMessage) ?></div>
    <?php endif; ?>

    <?php if ($settingsSaved): ?>
        <div class="alert alert--ok">
            Настройки сохранены.<?= $handshakeStatus !== '' ? ' ' . htmlspecialchars($handshakeStatus) : '' ?>
        </div>
    <?php endif; ?>

    <p style="font-size: 13px; color: #475569; margin-bottom: 16px;">
        Портал: <b><?= htmlspecialchars($domain ?: 'не определён') ?></b> |
        Открытая линия: <b><?= $lineId > 0 ? '#' . $lineId : 'не выбрана' ?></b><br>
    </p>

    <form method="POST">
        <input type="hidden" name="domain" value="<?= htmlspecialchars($domain) ?>">
        <input type="hidden" name="save_site_settings" value="1">

        <?php if ($openLines !== []): ?>
            <div class="field">
                <label for="line_id">Открытая линия Битрикс24</label>
                <select id="line_id" name="line_id" style="width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px;">
                    <?php foreach ($openLines as $ol): ?>
                        <?php $olId = (int) ($ol['ID'] ?? 0); ?>
                        <option value="<?= $olId ?>" <?= $olId === $lineId ? 'selected' : '' ?>>
                            #<?= $olId ?> — <?= htmlspecialchars((string) ($ol['LINE_NAME'] ?? 'Открытая линия')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <div class="field">
            <label for="site_webhook_url">URL из модуля на сайте 1С-Битрикс</label>
            <input type="url" id="site_webhook_url" name="site_webhook_url" value="<?= htmlspecialchars($siteWebhookUrl) ?>" placeholder="https://site.ru/bitrix/services/main/ajax.php?action=leadspace:servicechat.api.Webhook.receive" required>
            <div class="hint">Скопируйте полную ссылку из настроек модуля <code>leadspace.servicechat</code> на сайте.</div>
        </div>

        <div class="field">
            <label for="site_webhook_secret">Секретный токен сайта</label>
            <input type="text" id="site_webhook_secret" name="site_webhook_secret" value="<?= htmlspecialchars($siteWebhookSecret) ?>" placeholder="Придумайте секретный токен и укажите его в настройках модуля на сайте" required>
        </div>

        <button type="submit" class="btn">Сохранить настройки</button>
    </form>
</div>
</body>
</html>
