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
$input = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
if (!is_array($input)) {
    $input = $_POST;
}

$portal = $storage->getPortal((string) ($input['domain'] ?? ''));
if ($portal === null) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'No connected Bitrix24 portal']);
    return;
}

$lineId = (int) ($input['line_id'] ?? $portal['line_id'] ?? 0);
$text = trim((string) ($input['text'] ?? ''));
$files = is_array($input['files'] ?? null) ? $input['files'] : [];
$user = is_array($input['user'] ?? null) ? $input['user'] : [];
$messageId = (string) ($input['message_id'] ?? uniqid('msg_', true));

if ($lineId <= 0 || ($text === '' && $files === [])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'line_id and text or files are required']);
    return;
}

$result = $b24Client->sendConnectorMessage((string) $portal['domain'], $lineId, $user, $text, $messageId, $files);
echo json_encode($result, JSON_UNESCAPED_UNICODE);
