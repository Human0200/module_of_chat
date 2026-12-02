<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Contract\Repository;

use Leadspace\Servicechat\DTO\UserInfoDto;

interface UserInfoRepositoryInterface
{
    public function findById(int $userId): ?UserInfoDto;
}
