<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Internal\Mapper;

use Leadspace\Servicechat\Internal\Attribute\AsEventListener;
use Leadspace\Servicechat\Internal\DTO\EventSubscriptionDto;
use ReflectionClass;
use ReflectionMethod;

final class EventSubscriptionMapper
{
    public static function fromMethodAttribute(
        ReflectionMethod $method,
        ReflectionClass $class,
        AsEventListener $attribute,
        string $toModule
    ): EventSubscriptionDto {
        return new EventSubscriptionDto(
            fromModuleId: $attribute->module,
            eventName: $attribute->eventName,
            toModuleId: $toModule,
            className: $class->getName(),
            handlerMethod: $method->getName(),
            sort: $attribute->sort
        );
    }

    public static function fromClassAttribute(
        ReflectionClass $class,
        AsEventListener $attribute,
        string $toModule
    ): EventSubscriptionDto {
        return new EventSubscriptionDto(
            fromModuleId: $attribute->module,
            eventName: $attribute->eventName,
            toModuleId: $toModule,
            className: $class->getName(),
            handlerMethod: $attribute->handleMethod,
            sort: $attribute->sort
        );
    }
}
