<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Service;

use Bitrix\Main\SystemException;
use Bitrix\Main\Web\HttpClient;
use Bitrix\Main\Web\Json;
use Leadspace\Servicechat\Contract\Repository\MessageRepositoryInterface;
use Leadspace\Servicechat\Contract\Repository\SessionRepositoryInterface;
use Leadspace\Servicechat\Contract\Repository\UserInfoRepositoryInterface;
use Leadspace\Servicechat\DTO\MessageDto;
use Leadspace\Servicechat\DTO\SessionDto;
use Leadspace\Servicechat\DTO\UserInfoDto;
use Leadspace\Servicechat\Repository\SettingsRepository;

final class ChatService
{
    public function __construct(
        private readonly UserInfoRepositoryInterface $userInfoRepository,
        private readonly SessionRepositoryInterface $sessionRepository,
        private readonly MessageRepositoryInterface $messageRepository,
        private readonly SettingsRepository $settingsRepository,
    ) {
    }

    public function getUserInfo(int $userId, ?UserInfoDto $guestUser = null): ?UserInfoDto
    {
        if ($guestUser !== null && $userId < 0) {
            return $guestUser;
        }

        return $this->userInfoRepository->findById($userId);
    }

    public function ensureSession(int $userId, ?UserInfoDto $guestUser = null): SessionDto
    {
        $user = $this->getUserInfo($userId, $guestUser);
        if ($user === null) {
            throw new SystemException('User not found.');
        }

        $session = $this->sessionRepository->findByUserId($userId);
        if ($session === null) {
            $session = $this->sessionRepository->save($userId, null, null, '');
        }

        return $session;
    }

    /**
     * @return list<MessageDto>
     */
    public function getMessages(int $userId, int $afterId = 0, ?UserInfoDto $guestUser = null): array
    {
        $session = $this->ensureSession($userId, $guestUser);

        return $this->messageRepository->findBySessionId($session->id, $afterId);
    }

    /**
     * @param list<array{url: string, name: string, isImage: bool}> $attachments
     */
    public function sendMessage(int $userId, string $text, array $attachments = [], ?UserInfoDto $guestUser = null): MessageDto
    {
        $cleanText = trim($text);
        if ($cleanText === '' && $attachments === []) {
            throw new SystemException('Message text or file is required.');
        }

        $user = $this->getUserInfo($userId, $guestUser);
        if ($user === null) {
            throw new SystemException('User not found.');
        }

        $session = $this->ensureSession($userId, $guestUser);
        $settings = $this->settingsRepository->getSettings();

        $storedText = $cleanText;
        if ($attachments !== []) {
            $storedText = trim($cleanText . "\n[ls_files]" . Json::encode($attachments) . '[/ls_files]');
        }

        $messageDto = $this->messageRepository->add(
            sessionId: $session->id,
            direction: 'in',
            authorName: $user->getFullName(),
            text: $storedText,
            b24MessageId: null,
        );

        if ($settings->isConnectorConfigured()) {
            $this->sendToConnectorApp(
                $settings->connectorSendUrl,
                $settings->connectorSecret,
                $user,
                $cleanText,
                $messageDto->id,
                $attachments
            );
        }

        if ($settings->isExternalConfigured()) {
            $this->sendToExternalHandler(
                $settings->externalHandlerUrl,
                $settings->outgoingSecret,
                $user,
                $session,
                $messageDto,
                $cleanText,
                $attachments
            );
        }

        return $messageDto;
    }

    /**
     * @param list<array{url: string, name: string, isImage: bool}> $attachments
     */
    private function sendToExternalHandler(
        string $handlerUrl,
        string $secret,
        UserInfoDto $user,
        SessionDto $session,
        MessageDto $message,
        string $cleanText,
        array $attachments = [],
    ): void {
        $httpClient = new HttpClient(['socketTimeout' => 10, 'streamTimeout' => 10]);
        $httpClient->setHeader('Content-Type', 'application/json');
        if ($secret !== '') {
            $httpClient->setHeader('X-Webhook-Secret', $secret);
        }

        $httpClient->post($handlerUrl, Json::encode([
            'event' => 'message.new',
            'secret' => $secret,
            'message' => [
                'id' => $message->id,
                'text' => $cleanText,
                'createdAt' => $message->createdAt,
            ],
            'files' => $attachments,
            'user' => [
                'id' => $user->id,
                'origin_id' => $user->getOriginId(),
                'name' => $user->name,
                'lastName' => $user->lastName,
                'secondName' => $user->secondName,
                'fullName' => $user->getFullName(),
                'email' => $user->email,
                'phone' => $user->phone,
                'login' => $user->login,
            ],
            'session' => [
                'id' => $session->id,
                'userId' => $session->userId,
            ],
        ]));
    }

    /**
     * @param list<array{url: string, name: string, isImage: bool}> $attachments
     */
    private function sendToConnectorApp(
        string $sendUrl,
        string $secret,
        UserInfoDto $user,
        string $text,
        int $messageId,
        array $attachments = [],
    ): void {
        $httpClient = new HttpClient(['socketTimeout' => 10, 'streamTimeout' => 10]);
        $httpClient->setHeader('Content-Type', 'application/json');
        if ($secret !== '') {
            $httpClient->setHeader('X-App-Secret', $secret);
        }

        $files = [];
        foreach ($attachments as $file) {
            $files[] = [
                'url' => $file['url'],
                'name' => $file['name'],
            ];
        }

        $httpClient->post($sendUrl, Json::encode([
            'secret' => $secret,
            'text' => $text,
            'files' => $files,
            'message_id' => (string) $messageId,
            'user' => [
                'id' => $user->id,
                'origin_id' => $user->getOriginId(),
                'name' => $user->getFullName(),
                'email' => $user->email,
                'phone' => $user->phone,
            ],
        ]));
    }

    public function handleOutgoingWebhookMessage(int $b24ChatId, int $b24MessageId, string $authorName, string $text): bool
    {
        $cleanText = trim($text);
        if ($b24ChatId <= 0 || $cleanText === '') {
            return false;
        }

        $session = $this->sessionRepository->findByB24ChatId($b24ChatId);
        if ($session === null) {
            return false;
        }

        if ($b24MessageId > 0 && $this->messageRepository->existsByB24MessageId($session->id, $b24MessageId)) {
            return true;
        }

        $this->messageRepository->add(
            sessionId: $session->id,
            direction: 'out',
            authorName: $authorName !== '' ? $authorName : 'Оператор',
            text: $cleanText,
            b24MessageId: $b24MessageId > 0 ? $b24MessageId : null,
        );

        return true;
    }

    /**
     * @param list<array{url: string, name: string, isImage: bool}> $attachments
     */
    public function handleConnectorOperatorMessage(
        int $siteUserId,
        int $b24ChatId,
        int $b24MessageId,
        string $authorName,
        string $text,
        array $attachments = [],
    ): bool {
        $cleanText = trim($text);
        if ($siteUserId === 0 || ($cleanText === '' && $attachments === [])) {
            return false;
        }

        $session = $this->sessionRepository->findByUserId($siteUserId);
        if ($session === null) {
            $session = $this->sessionRepository->save(
                $siteUserId,
                null,
                $b24ChatId > 0 ? $b24ChatId : null,
                ''
            );
        } elseif ($b24ChatId > 0 && $session->b24ChatId !== $b24ChatId) {
            $session = $this->sessionRepository->save(
                $siteUserId,
                $session->b24ContactId,
                $b24ChatId,
                $session->lineId
            );
        }

        if ($b24MessageId > 0 && $this->messageRepository->existsByB24MessageId($session->id, $b24MessageId)) {
            return true;
        }

        $storedText = $cleanText;
        if ($attachments !== []) {
            $storedText = trim($cleanText . "\n[ls_files]" . Json::encode($attachments) . '[/ls_files]');
        }

        $this->messageRepository->add(
            sessionId: $session->id,
            direction: 'out',
            authorName: $authorName !== '' ? $authorName : 'Оператор',
            text: $storedText,
            b24MessageId: $b24MessageId > 0 ? $b24MessageId : null,
        );

        return true;
    }
}
