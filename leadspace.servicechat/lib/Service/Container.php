<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Service;

use Bitrix\Main\DI\Exception\ServiceNotFoundException;
use Bitrix\Main\DI\ServiceLocator;
use Leadspace\Servicechat\Repository\SettingsRepository;

final class Container
{
    private static ?self $instance = null;

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function get(string $serviceName): mixed
    {
        $normalizedServiceName = $this->normalizeServiceName($serviceName);
        $locator = ServiceLocator::getInstance();
        if ($locator->has($normalizedServiceName) === false) {
            throw new ServiceNotFoundException('Service not found in container.');
        }

        return $locator->get($normalizedServiceName);
    }

    public function getChatService(): ChatService
    {
        return $this->get('service.chat');
    }

    public function getSettingsRepository(): SettingsRepository
    {
        return $this->get('repository.settings');
    }

    public function getGuestSessionService(): GuestSessionService
    {
        return $this->get('service.guest_session');
    }

    private function normalizeServiceName(string $serviceName): string
    {
        if (str_starts_with($serviceName, 'leadspace.servicechat.')) {
            return $serviceName;
        }

        return 'leadspace.servicechat.' . $serviceName;
    }
}
