<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Storage/AppStorage.php';
require_once dirname(__DIR__) . '/src/Service/Bitrix24Client.php';

use Leadspace\B24Connector\Service\Bitrix24Client;
use Leadspace\B24Connector\Storage\AppStorage;

$config = require dirname(__DIR__) . '/config/config.php';
$storage = new AppStorage($config['storage']['sqlite_path']);
$b24Client = new Bitrix24Client($storage, $config['bitrix']);
