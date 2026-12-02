<?php

declare(strict_types=1);

namespace PHPSTORM_META;

registerArgumentsSet(
    'leadspace_servicechat_serviceLocator_codes',
    'leadspace.servicechat.logger',
    'leadspace.servicechat.service.container',
);

expectedArguments(
    \Bitrix\Main\DI\ServiceLocator::get(),
    0,
    argumentsSet('leadspace_servicechat_serviceLocator_codes')
);

override(\Bitrix\Main\DI\ServiceLocator::get(0), map([
    'leadspace.servicechat.logger' => \Psr\Log\LoggerInterface::class,
    'leadspace.servicechat.service.container' => \Leadspace\Servicechat\Service\Container::class,
]));

override(\Leadspace\Servicechat\Service\Container::get(0), map([
    'leadspace.servicechat.logger' => \Psr\Log\LoggerInterface::class,
    'leadspace.servicechat.service.container' => \Leadspace\Servicechat\Service\Container::class,
]));
