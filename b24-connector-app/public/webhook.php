<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/**
 * @var array<string, mixed> $config
 * @var \Leadspace\B24Connector\Storage\AppStorage $storage
 * @var \Leadspace\B24Connector\Service\Bitrix24Client $b24Client
 */

header('Content-Type: application/json; charset=UTF-8');

$raw = file_get_contents('php://input');
$jsonBody = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
$payload = is_array($jsonBody) ? array_merge($_POST, $jsonBody) : $_POST;

$event = strtoupper((string) ($payload['event'] ?? ''));
if ($event !== 'ONIMCONNECTORMESSAGEADD') {
    echo json_encode(['status' => 'ignored']);
    return;
}

$domain = trim((string) ($payload['auth']['domain'] ?? ''));
$portal = $storage->getPortal($domain !== '' ? $domain : null);

$data = $payload['data'] ?? [];
$messages = is_array($data['MESSAGES'] ?? null) ? $data['MESSAGES'] : [];
$lineId = (int) ($data['LINE'] ?? ($portal['line_id'] ?? 0));

$siteWebhookUrl = (string) (($portal['site_webhook_url'] ?? '') !== '' ? $portal['site_webhook_url'] : ($config['site']['webhook_url'] ?? ''));
$siteSecret = (string) (($portal['site_webhook_secret'] ?? '') !== '' ? $portal['site_webhook_secret'] : ($config['site']['webhook_secret'] ?? ''));

$deliveryStatuses = [];

foreach ($messages as $item) {
    if (!is_array($item)) {
        continue;
    }

    $chatExternalId = (string) ($item['chat']['id'] ?? '');
    $text = trim((string) ($item['message']['text'] ?? ''));
    $rawFiles = is_array($item['message']['files'] ?? null) ? $item['message']['files'] : [];
    $b24MessageId = (int) ($item['im']['message_id'] ?? $item['message']['id'] ?? 0);
    $b24ChatId = (int) ($item['im']['chat_id'] ?? 0);

    $cleanText = preg_replace('/\[\/?(?:b|i|u|s|url(?:=[^\]]+)?|br)\]/i', '', $text) ?? $text;
    $cleanText = trim($cleanText);

    $operatorName = 'Оператор';
    if (preg_match('/^([^\r\n:]{2,80}):\s*(.*)$/us', $cleanText, $matches) === 1) {
        $operatorName = trim($matches[1]);
        $cleanText = trim($matches[2]);
    }

    $forwardedFiles = [];
    foreach ($rawFiles as $f) {
        if (!is_array($f)) {
            continue;
        }
        $fileUrl = (string) ($f['link'] ?? $f['url'] ?? '');
        if ($fileUrl === '') {
            continue;
        }
        $forwardedFiles[] = [
            'url' => $fileUrl,
            'name' => (string) ($f['name'] ?? 'Файл'),
            'type' => (string) ($f['type'] ?? ''),
        ];
    }

    if (($cleanText === '' && $forwardedFiles === []) || $siteWebhookUrl === '') {
        continue;
    }

    $forwardPayload = http_build_query([
        'secret' => $siteSecret,
        'data' => [
            'PARAMS' => [
                'CHAT_ID' => $b24ChatId,
                'MESSAGE_ID' => $b24MessageId,
                'MESSAGE' => $cleanText,
                'EXTERNAL_CHAT_ID' => $chatExternalId,
                'FILES' => $forwardedFiles,
            ],
            'USER' => [
                'NAME' => $operatorName,
            ],
        ],
    ]);

    $ch = curl_init($siteWebhookUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $forwardPayload,
        CURLOPT_TIMEOUT => 10,
    ]);
    curl_exec($ch);
    curl_close($ch);

    if (!empty($item['im'])) {
        $deliveryStatuses[] = [
            'im' => $item['im'],
            'message' => ['id' => [$b24MessageId]],
            'chat' => ['id' => $chatExternalId],
        ];
    }
}

if ($domain !== '' && $lineId > 0 && $deliveryStatuses !== []) {
    $b24Client->sendDeliveryStatus($domain, $lineId, $deliveryStatuses);
}

echo json_encode(['status' => 'ok']);
