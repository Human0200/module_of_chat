<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\DTO;

final readonly class SessionDto
{
    public function __construct(
        public int $id,
        public int $userId,
        public ?int $b24ContactId,
        public ?int $b24ChatId,
        public string $lineId,
    ) {
    }
}
