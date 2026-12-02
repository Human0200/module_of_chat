<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Repository;

use Bitrix\Main\SystemException;
use Bitrix\Main\Type\DateTime;
use Leadspace\Servicechat\Contract\Repository\MessageRepositoryInterface;
use Leadspace\Servicechat\DTO\MessageDto;
use Leadspace\Servicechat\Entity\MessageTable;

final class MessageRepository implements MessageRepositoryInterface
{
    public function findBySessionId(int $sessionId, int $afterId = 0, int $limit = 100): array
    {
        $filter = ['=SESSION_ID' => $sessionId];
        if ($afterId > 0) {
            $filter['>ID'] = $afterId;
        }

        $rows = MessageTable::getList([
            'filter' => $filter,
            'order' => ['ID' => 'ASC'],
            'limit' => $limit,
        ])->fetchAll();

        $messages = [];
        foreach ($rows as $row) {
            $messages[] = $this->mapRow($row);
        }

        return $messages;
    }

    public function existsByB24MessageId(int $sessionId, int $b24MessageId): bool
    {
        if ($b24MessageId <= 0) {
            return false;
        }

        $row = MessageTable::getList([
            'select' => ['ID'],
            'filter' => [
                '=SESSION_ID' => $sessionId,
                '=B24_MESSAGE_ID' => $b24MessageId,
            ],
            'limit' => 1,
        ])->fetch();

        return is_array($row);
    }

    public function add(
        int $sessionId,
        string $direction,
        string $authorName,
        string $text,
        ?int $b24MessageId = null,
    ): MessageDto {
        $now = new DateTime();

        $result = MessageTable::add([
            'SESSION_ID' => $sessionId,
            'DIRECTION' => $direction,
            'AUTHOR_NAME' => $authorName,
            'MESSAGE_TEXT' => $text,
            'B24_MESSAGE_ID' => $b24MessageId,
            'DATE_CREATE' => $now,
        ]);

        if (!$result->isSuccess()) {
            throw new SystemException(implode('; ', $result->getErrorMessages()));
        }

        return new MessageDto(
            id: (int) $result->getId(),
            sessionId: $sessionId,
            direction: $direction,
            authorName: $authorName,
            text: $text,
            b24MessageId: $b24MessageId,
            createdAt: $now->format('d.m.Y H:i'),
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapRow(array $row): MessageDto
    {
        $date = $row['DATE_CREATE'] ?? null;
        $createdAt = $date instanceof DateTime ? $date->format('d.m.Y H:i') : (string) $date;

        return new MessageDto(
            id: (int) $row['ID'],
            sessionId: (int) $row['SESSION_ID'],
            direction: (string) ($row['DIRECTION'] ?? 'in'),
            authorName: (string) ($row['AUTHOR_NAME'] ?? ''),
            text: (string) ($row['MESSAGE_TEXT'] ?? ''),
            b24MessageId: isset($row['B24_MESSAGE_ID']) && $row['B24_MESSAGE_ID'] !== null ? (int) $row['B24_MESSAGE_ID'] : null,
            createdAt: $createdAt,
        );
    }
}
