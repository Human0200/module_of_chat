<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Contract\Repository;

use Leadspace\Servicechat\DTO\SessionDto;

interface SessionRepositoryInterface
{
    public function findByUserId(int $userId): ?SessionDto;

    public function findByB24ChatId(int $b24ChatId): ?SessionDto;

    public function save(int $userId, ?int $b24ContactId, ?int $b24ChatId, string $lineId): SessionDto;
}
