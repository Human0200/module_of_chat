<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Service;

use Bitrix\Main\Web\HttpClient;
use Bitrix\Main\Web\Json;
use Leadspace\Servicechat\DTO\UserInfoDto;
use Leadspace\Servicechat\Trait\LoggingTrait;

final class Bitrix24WebhookClient
{
    use LoggingTrait;

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>|null
     */
    public function call(string $webhookUrl, string $method, array $params = []): ?array
    {
        if ($webhookUrl === '') {
            return null;
        }

        $url = rtrim($webhookUrl, '/') . '/' . ltrim($method, '/') . '.json';
        $httpClient = new HttpClient([
            'socketTimeout' => 10,
            'streamTimeout' => 10,
        ]);
        $httpClient->setHeader('Content-Type', 'application/json');

        $responseBody = $httpClient->post($url, Json::encode($params));
        if ($responseBody === false) {
            self::getLogger()->error('Bitrix24 webhook HTTP error', [
                'method' => $method,
                'errors' => $httpClient->getError(),
            ]);

            return null;
        }

        try {
            $decoded = Json::decode($responseBody);
        } catch (\Throwable $e) {
            self::getLogger()->error('Bitrix24 webhook JSON decode error', [
                'method' => $method,
                'message' => $e->getMessage(),
            ]);

            return null;
        }

        if (!is_array($decoded) || isset($decoded['error'])) {
            self::getLogger()->warning('Bitrix24 webhook API error', [
                'method' => $method,
                'response' => $decoded,
            ]);

            return null;
        }

        return $decoded;
    }

    public function findContactByOriginId(string $webhookUrl, string $originId): ?int
    {
        return $this->findContactByFilter($webhookUrl, ['ORIGIN_ID' => $originId]);
    }

    public function findContactByEmail(string $webhookUrl, string $email): ?int
    {
        if ($email === '') {
            return null;
        }

        return $this->findContactByFilter($webhookUrl, ['EMAIL' => $email]);
    }

    public function findContactByPhone(string $webhookUrl, string $phone): ?int
    {
        if ($phone === '') {
            return null;
        }

        return $this->findContactByFilter($webhookUrl, ['PHONE' => $phone]);
    }

    public function createContact(string $webhookUrl, UserInfoDto $user): ?int
    {
        $fields = [
            'NAME' => $user->name !== '' ? $user->name : $user->getFullName(),
            'LAST_NAME' => $user->lastName,
            'SECOND_NAME' => $user->secondName,
            'ORIGIN_ID' => $user->getOriginId(),
            'SOURCE_ID' => 'WEB',
            'OPENED' => 'Y',
        ];

        if ($user->email !== '') {
            $fields['EMAIL'] = [
                ['VALUE' => $user->email, 'VALUE_TYPE' => 'WORK'],
            ];
        }

        if ($user->phone !== '') {
            $fields['PHONE'] = [
                ['VALUE' => $user->phone, 'VALUE_TYPE' => 'MOBILE'],
            ];
        }

        $response = $this->call($webhookUrl, 'crm.contact.add', [
            'fields' => $fields,
        ]);

        if (!isset($response['result']) || !is_numeric($response['result'])) {
            return null;
        }

        $contactId = (int) $response['result'];

        return $contactId > 0 ? $contactId : null;
    }

    public function findOpenLineChatId(string $webhookUrl, int $contactId): ?int
    {
        if ($contactId <= 0) {
            return null;
        }

        $lastIdResponse = $this->call($webhookUrl, 'imopenlines.crm.chat.getLastId', [
            'CRM_ENTITY_TYPE' => 'CONTACT',
            'CRM_ENTITY' => $contactId,
        ]);

        if (isset($lastIdResponse['result']) && is_numeric($lastIdResponse['result'])) {
            $chatId = (int) $lastIdResponse['result'];
            if ($chatId > 0) {
                return $chatId;
            }
        }

        $listResponse = $this->call($webhookUrl, 'imopenlines.crm.chat.get', [
            'CRM_ENTITY_TYPE' => 'CONTACT',
            'CRM_ENTITY' => $contactId,
        ]);

        if (isset($listResponse['result']) && is_array($listResponse['result'])) {
            foreach ($listResponse['result'] as $chatItem) {
                if (is_array($chatItem) && isset($chatItem['CHAT_ID']) && is_numeric($chatItem['CHAT_ID'])) {
                    $chatId = (int) $chatItem['CHAT_ID'];
                    if ($chatId > 0) {
                        return $chatId;
                    }
                }
            }
        }

        return null;
    }

    public function createOpenLineChat(string $webhookUrl, UserInfoDto $user, int $contactId, string $lineId): ?int
    {
        $params = [
            'TYPE' => 'OPEN',
            'TITLE' => 'Чат с клиентом: ' . $user->getFullName(),
            'ENTITY_TYPE' => 'CRM',
            'ENTITY_ID' => 'CONTACT|' . $contactId,
        ];

        if ($lineId !== '') {
            $params['LINE_ID'] = $lineId;
        }

        $response = $this->call($webhookUrl, 'im.chat.add', $params);
        if (!isset($response['result']) || !is_numeric($response['result'])) {
            return null;
        }

        $chatId = (int) $response['result'];

        return $chatId > 0 ? $chatId : null;
    }

    public function sendMessage(string $webhookUrl, int $chatId, string $message): ?int
    {
        if ($chatId <= 0 || trim($message) === '') {
            return null;
        }

        $response = $this->call($webhookUrl, 'im.message.add', [
            'DIALOG_ID' => 'chat' . $chatId,
            'MESSAGE' => $message,
        ]);

        if (!isset($response['result']) || !is_numeric($response['result'])) {
            return null;
        }

        $messageId = (int) $response['result'];

        return $messageId > 0 ? $messageId : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getDialogMessages(string $webhookUrl, int $chatId, int $limit = 30): array
    {
        if ($chatId <= 0) {
            return [];
        }

        $response = $this->call($webhookUrl, 'im.dialog.messages.get', [
            'DIALOG_ID' => 'chat' . $chatId,
            'LIMIT' => $limit,
        ]);

        $messages = $response['result']['messages'] ?? null;
        if (!is_array($messages)) {
            return [];
        }

        $users = [];
        if (isset($response['result']['users']) && is_array($response['result']['users'])) {
            foreach ($response['result']['users'] as $userItem) {
                if (is_array($userItem) && isset($userItem['id'])) {
                    $users[(int) $userItem['id']] = (string) ($userItem['name'] ?? 'Оператор');
                }
            }
        }

        $result = [];
        foreach ($messages as $item) {
            if (!is_array($item)) {
                continue;
            }
            $authorId = (int) ($item['author_id'] ?? 0);
            $item['author_name'] = $users[$authorId] ?? 'Оператор';
            $result[] = $item;
        }

        return array_reverse($result);
    }

    /**
     * @param array<string, mixed> $filter
     */
    private function findContactByFilter(string $webhookUrl, array $filter): ?int
    {
        $response = $this->call($webhookUrl, 'crm.contact.list', [
            'filter' => $filter,
            'select' => ['ID'],
            'order' => ['ID' => 'DESC'],
        ]);

        $items = $response['result'] ?? null;
        if (!is_array($items) || $items === []) {
            return null;
        }

        $first = reset($items);
        if (!is_array($first) || !isset($first['ID'])) {
            return null;
        }

        $contactId = (int) $first['ID'];

        return $contactId > 0 ? $contactId : null;
    }
}
