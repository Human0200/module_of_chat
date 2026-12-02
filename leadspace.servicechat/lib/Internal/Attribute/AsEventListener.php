<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Internal\Attribute;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_CLASS)]
final readonly class AsEventListener
{
    public function __construct(
        public string $module,
        public string $eventName,
        public string $handleMethod = '',
        public int $sort = 100
    ) {
    }
}
