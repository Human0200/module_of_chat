<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\DTO;

final readonly class MessageDto
{
    public function __construct(
        public int $id,
        public int $sessionId,
        public string $direction,
        public string $authorName,
        public string $text,
        public ?int $b24MessageId,
        public string $createdAt,
    ) {
    }
}
