<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Repository;

use Bitrix\Main\UserTable;
use Leadspace\Servicechat\Contract\Repository\UserInfoRepositoryInterface;
use Leadspace\Servicechat\DTO\UserInfoDto;

final class UserInfoRepository implements UserInfoRepositoryInterface
{
    public function findById(int $userId): ?UserInfoDto
    {
        if ($userId <= 0) {
            return null;
        }

        $row = UserTable::getList([
            'select' => [
                'ID',
                'NAME',
                'LAST_NAME',
                'SECOND_NAME',
                'EMAIL',
                'PERSONAL_PHONE',
                'PERSONAL_MOBILE',
                'WORK_PHONE',
                'LOGIN',
            ],
            'filter' => ['=ID' => $userId],
            'limit' => 1,
        ])->fetch();

        if (!is_array($row)) {
            return null;
        }

        $phone = trim((string) ($row['PERSONAL_PHONE'] ?? ''));
        if ($phone === '') {
            $phone = trim((string) ($row['PERSONAL_MOBILE'] ?? ''));
        }
        if ($phone === '') {
            $phone = trim((string) ($row['WORK_PHONE'] ?? ''));
        }

        return new UserInfoDto(
            id: (int) $row['ID'],
            name: trim((string) ($row['NAME'] ?? '')),
            lastName: trim((string) ($row['LAST_NAME'] ?? '')),
            secondName: trim((string) ($row['SECOND_NAME'] ?? '')),
            email: trim((string) ($row['EMAIL'] ?? '')),
            phone: $phone,
            login: trim((string) ($row['LOGIN'] ?? '')),
        );
    }
}
