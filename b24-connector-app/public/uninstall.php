<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/**
 * @var \Leadspace\B24Connector\Storage\AppStorage $storage
 * @var \Leadspace\B24Connector\Service\Bitrix24Client $b24Client
 */

header('Content-Type: application/json; charset=UTF-8');

$domain = trim((string) ($_REQUEST['auth']['domain'] ?? $_REQUEST['DOMAIN'] ?? ''));
if ($domain !== '') {
    $b24Client->unregisterConnector($domain);
    $storage->deletePortal($domain);
}

echo json_encode(['status' => 'uninstalled']);
