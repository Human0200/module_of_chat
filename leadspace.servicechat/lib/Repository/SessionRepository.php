<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Repository;

use Bitrix\Main\SystemException;
use Bitrix\Main\Type\DateTime;
use Leadspace\Servicechat\Contract\Repository\SessionRepositoryInterface;
use Leadspace\Servicechat\DTO\SessionDto;
use Leadspace\Servicechat\Entity\SessionTable;

final class SessionRepository implements SessionRepositoryInterface
{
    public function findByUserId(int $userId): ?SessionDto
    {
        if ($userId === 0) {
            return null;
        }

        $row = SessionTable::getList([
            'filter' => ['=USER_ID' => $userId],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? $this->mapRow($row) : null;
    }

    public function findByB24ChatId(int $b24ChatId): ?SessionDto
    {
        if ($b24ChatId <= 0) {
            return null;
        }

        $row = SessionTable::getList([
            'filter' => ['=B24_CHAT_ID' => $b24ChatId],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? $this->mapRow($row) : null;
    }

    public function save(int $userId, ?int $b24ContactId, ?int $b24ChatId, string $lineId): SessionDto
    {
        $existing = $this->findByUserId($userId);

        if ($existing !== null) {
            $result = SessionTable::update($existing->id, [
                'B24_CONTACT_ID' => $b24ContactId,
                'B24_CHAT_ID' => $b24ChatId,
                'LINE_ID' => $lineId,
                'DATE_UPDATE' => new DateTime(),
            ]);

            if (!$result->isSuccess()) {
                throw new SystemException(implode('; ', $result->getErrorMessages()));
            }

            return new SessionDto(
                id: $existing->id,
                userId: $userId,
                b24ContactId: $b24ContactId,
                b24ChatId: $b24ChatId,
                lineId: $lineId,
            );
        }

        $result = SessionTable::add([
            'USER_ID' => $userId,
            'B24_CONTACT_ID' => $b24ContactId,
            'B24_CHAT_ID' => $b24ChatId,
            'LINE_ID' => $lineId,
            'DATE_CREATE' => new DateTime(),
            'DATE_UPDATE' => new DateTime(),
        ]);

        if (!$result->isSuccess()) {
            throw new SystemException(implode('; ', $result->getErrorMessages()));
        }

        return new SessionDto(
            id: (int) $result->getId(),
            userId: $userId,
            b24ContactId: $b24ContactId,
            b24ChatId: $b24ChatId,
            lineId: $lineId,
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapRow(array $row): SessionDto
    {
        return new SessionDto(
            id: (int) $row['ID'],
            userId: (int) $row['USER_ID'],
            b24ContactId: isset($row['B24_CONTACT_ID']) && $row['B24_CONTACT_ID'] !== null ? (int) $row['B24_CONTACT_ID'] : null,
            b24ChatId: isset($row['B24_CHAT_ID']) && $row['B24_CHAT_ID'] !== null ? (int) $row['B24_CHAT_ID'] : null,
            lineId: (string) ($row['LINE_ID'] ?? ''),
        );
    }
}
