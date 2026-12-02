<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Trait;

use Bitrix\Main\DI\Exception\ServiceNotFoundException;
use Bitrix\Main\DI\ServiceLocator;
use Psr\Log\LoggerInterface;

trait LoggingTrait
{
    /**
     * @throws ServiceNotFoundException
     */
    protected static function getLogger(): LoggerInterface
    {
        return ServiceLocator::getInstance()->get('leadspace.servicechat.logger');
    }
}
