<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Internal\Service;

use Bitrix\Main\SystemException;
use Leadspace\Servicechat\Internal\Attribute\AsEventListener;
use Leadspace\Servicechat\Internal\DTO\EventSubscriptionDto;
use Leadspace\Servicechat\Internal\Mapper\EventSubscriptionMapper;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;

final readonly class ServiceEventScanner
{
    public function __construct(private string $moduleId)
    {
    }

    /**
     * @param class-string $class
     *
     * @return list<EventSubscriptionDto>
     * @throws ReflectionException
     * @throws SystemException
     */
    public function scan(string $class): array
    {
        $this->ensureClassExists($class);

        $reflection = new ReflectionClass($class);

        return [
            ...$this->extractFromMethods($reflection),
            ...$this->extractFromClass($reflection),
        ];
    }

    /**
     * @throws SystemException
     */
    private function ensureClassExists(string $class): void
    {
        if (!class_exists($class)) {
            throw new SystemException(
                sprintf(
                    'Event listener class "%s" was not found for module "%s".',
                    $class,
                    $this->moduleId
                )
            );
        }
    }

    /**
     * @return list<EventSubscriptionDto>
     */
    private function extractFromMethods(ReflectionClass $class): array
    {
        $subscriptionList = [];

        foreach ($class->getMethods(ReflectionMethod::IS_STATIC | ReflectionMethod::IS_PUBLIC) as $method) {
            foreach ($method->getAttributes(AsEventListener::class) as $attribute) {
                $subscriptionList[] = EventSubscriptionMapper::fromMethodAttribute(
                    $method,
                    $class,
                    $attribute->newInstance(),
                    $this->moduleId
                );
            }
        }

        return $subscriptionList;
    }

    /**
     * @return list<EventSubscriptionDto>
     */
    private function extractFromClass(ReflectionClass $class): array
    {
        $subscriptionList = [];

        foreach ($class->getAttributes(AsEventListener::class) as $attribute) {
            $instance = $attribute->newInstance();
            if ($instance->handleMethod === '') {
                continue;
            }

            $subscriptionList[] = EventSubscriptionMapper::fromClassAttribute(
                $class,
                $instance,
                $this->moduleId
            );
        }

        return $subscriptionList;
    }
}
