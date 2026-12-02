<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Internal\DTO;

final readonly class EventSubscriptionDto
{
    public function __construct(
        public string $fromModuleId,
        public string $eventName,
        public string $toModuleId,
        public string $className,
        public string $handlerMethod,
        public int $sort,
    ) {
    }
}
