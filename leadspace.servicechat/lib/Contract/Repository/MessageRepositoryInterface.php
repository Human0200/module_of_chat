<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Contract\Repository;

use Leadspace\Servicechat\DTO\MessageDto;

interface MessageRepositoryInterface
{
    /**
     * @return list<MessageDto>
     */
    public function findBySessionId(int $sessionId, int $afterId = 0, int $limit = 100): array;

    public function existsByB24MessageId(int $sessionId, int $b24MessageId): bool;

    public function add(
        int $sessionId,
        string $direction,
        string $authorName,
        string $text,
        ?int $b24MessageId = null,
    ): MessageDto;
}
