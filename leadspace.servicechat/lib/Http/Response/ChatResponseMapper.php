<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Http\Response;

use Bitrix\Main\Web\Json;
use Leadspace\Servicechat\DTO\MessageDto;
use Leadspace\Servicechat\DTO\SessionDto;
use Leadspace\Servicechat\DTO\UserInfoDto;

final class ChatResponseMapper
{
    /**
     * @return array<string, mixed>
     */
    public static function mapUserInfo(UserInfoDto $user): array
    {
        return [
            'id' => $user->id,
            'fullName' => $user->getFullName(),
            'email' => $user->email,
            'phone' => $user->phone,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function mapSession(SessionDto $session): array
    {
        return [
            'id' => $session->id,
            'userId' => $session->userId,
            'b24ContactId' => $session->b24ContactId,
            'b24ChatId' => $session->b24ChatId,
            'lineId' => $session->lineId,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function mapMessage(MessageDto $message): array
    {
        [$cleanText, $attachments] = self::extractAttachments($message->text);

        return [
            'id' => $message->id,
            'direction' => $message->direction,
            'authorName' => $message->authorName,
            'text' => $cleanText,
            'attachments' => $attachments,
            'createdAt' => $message->createdAt,
        ];
    }

    /**
     * @param list<MessageDto> $messages
     * @return list<array<string, mixed>>
     */
    public static function mapMessageList(array $messages): array
    {
        return array_map(
            static fn (MessageDto $message): array => self::mapMessage($message),
            $messages
        );
    }

    /**
     * @return array{0: string, 1: list<array<string, mixed>>}
     */
    private static function extractAttachments(string $rawText): array
    {
        if (preg_match('/\[ls_files\](.*?)\[\/ls_files\]/s', $rawText, $matches) !== 1) {
            return [$rawText, []];
        }

        $cleanText = trim(str_replace($matches[0], '', $rawText));
        $attachments = [];
        try {
            $decoded = Json::decode($matches[1]);
            if (is_array($decoded)) {
                foreach ($decoded as $item) {
                    if (is_array($item) && !empty($item['url'])) {
                        $attachments[] = [
                            'url' => (string) $item['url'],
                            'name' => (string) ($item['name'] ?? 'Файл'),
                            'isImage' => (bool) ($item['isImage'] ?? false),
                        ];
                    }
                }
            }
        } catch (\Throwable) {
            $attachments = [];
        }

        return [$cleanText, $attachments];
    }
}
