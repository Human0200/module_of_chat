<?php

declare(strict_types=1);

use Leadspace\Servicechat\Contract\Repository\MessageRepositoryInterface;
use Leadspace\Servicechat\Contract\Repository\SessionRepositoryInterface;
use Leadspace\Servicechat\Contract\Repository\UserInfoRepositoryInterface;
use Leadspace\Servicechat\Repository\MessageRepository;
use Leadspace\Servicechat\Repository\SessionRepository;
use Leadspace\Servicechat\Repository\SettingsRepository;
use Leadspace\Servicechat\Repository\UserInfoRepository;
use Leadspace\Servicechat\Service\Bitrix24WebhookClient;
use Leadspace\Servicechat\Service\ChatService;
use Leadspace\Servicechat\Service\Container;
use Leadspace\Servicechat\Service\GuestSessionService;
use Psr\Log\NullLogger;

return [
    'controllers' => [
        'value' => [
            'defaultNamespace' => 'Leadspace\\Servicechat\\Controller\\',
            'namespaces' => [
                'Leadspace\\Servicechat\\Controller' => 'api',
            ],
        ],
        'readonly' => true,
    ],
    'module_config' => [
        'value' => [
            'events' => [],
            'options' => [
                'validates' => [],
            ],
        ],
        'readonly' => true,
    ],
    'services' => [
        'value' => [
            'leadspace.servicechat.service.container' => [
                'className' => Container::class,
            ],
            'leadspace.servicechat.logger' => [
                'constructor' => static function (): NullLogger {
                    return new NullLogger();
                },
            ],
            'leadspace.servicechat.repository.userinfo' => [
                'className' => UserInfoRepository::class,
            ],
            'leadspace.servicechat.repository.session' => [
                'className' => SessionRepository::class,
            ],
            'leadspace.servicechat.repository.message' => [
                'className' => MessageRepository::class,
            ],
            'leadspace.servicechat.repository.settings' => [
                'className' => SettingsRepository::class,
            ],
            'leadspace.servicechat.service.b24_client' => [
                'className' => Bitrix24WebhookClient::class,
            ],
            'leadspace.servicechat.service.guest_session' => [
                'className' => GuestSessionService::class,
            ],
            'leadspace.servicechat.service.chat' => [
                'constructor' => static function (): ChatService {
                    $locator = \Bitrix\Main\DI\ServiceLocator::getInstance();

                    /** @var UserInfoRepositoryInterface $userRepo */
                    $userRepo = $locator->get('leadspace.servicechat.repository.userinfo');
                    /** @var SessionRepositoryInterface $sessionRepo */
                    $sessionRepo = $locator->get('leadspace.servicechat.repository.session');
                    /** @var MessageRepositoryInterface $messageRepo */
                    $messageRepo = $locator->get('leadspace.servicechat.repository.message');
                    /** @var SettingsRepository $settingsRepo */
                    $settingsRepo = $locator->get('leadspace.servicechat.repository.settings');

                    return new ChatService(
                        $userRepo,
                        $sessionRepo,
                        $messageRepo,
                        $settingsRepo,
                    );
                },
            ],
        ],
        'readonly' => true,
    ],
];
