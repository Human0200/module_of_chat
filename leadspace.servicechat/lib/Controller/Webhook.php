<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Controller;

use Bitrix\Main\Config\Option;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Error;
use Leadspace\Servicechat\Service\Container;

final class Webhook extends Controller
{
    public function configureActions(): array
    {
        return [
            'receive' => [
                'prefilters' => [
                    new ActionFilter\HttpMethod([ActionFilter\HttpMethod::METHOD_POST]),
                ],
                '-prefilters' => [
                    ActionFilter\Authentication::class,
                    ActionFilter\Csrf::class,
                ],
            ],
        ];
    }

    /**
     * Endpoint for Bitrix24 outgoing webhook / event (ONIMMESSAGEADD).
     *
     * @return array<string, mixed>|null
     */
    public function receiveAction(): ?array
    {
        $request = $this->getRequest();
        $settings = Container::getInstance()->getSettingsRepository()->getSettings();

        $authData = $request->getPost('auth');
        $incomingToken = is_array($authData) ? trim((string) ($authData['application_token'] ?? '')) : '';
        if ($incomingToken === '') {
            $incomingToken = trim((string) $request->get('secret'));
        }

        if ($settings->outgoingSecret !== '' && !hash_equals($settings->outgoingSecret, $incomingToken)) {
            $this->addError(new Error('Invalid webhook secret.', 'FORBIDDEN'));

            return null;
        }

        if (strtoupper((string) $request->getPost('event')) === 'CONNECTOR_HANDSHAKE') {
            $sendUrl = trim((string) $request->getPost('send_url'));
            $domain = trim((string) $request->getPost('domain'));
            $lineId = (int) $request->getPost('line_id');

            if ($settings->outgoingSecret === '' && $incomingToken !== '') {
                Option::set('leadspace.servicechat', 'b24_outgoing_secret', $incomingToken);
            }
            if ($sendUrl !== '') {
                Option::set('leadspace.servicechat', 'b24_connector_send_url', $sendUrl);
            }
            if ($domain !== '') {
                Option::set('leadspace.servicechat', 'b24_connected_domain', $domain);
            }
            if ($lineId > 0) {
                Option::set('leadspace.servicechat', 'b24_connected_line_id', (string) $lineId);
            }
            Option::set('leadspace.servicechat', 'b24_connected_at', date('d.m.Y H:i:s'));

            return [
                'status' => 'connected',
                'domain' => $domain,
                'lineId' => $lineId,
            ];
        }

        $data = $request->getPost('data');
        if (!is_array($data)) {
            return ['status' => 'ignored'];
        }

        $params = $data['PARAMS'] ?? [];
        if (!is_array($params)) {
            return ['status' => 'ignored'];
        }

        $chatId = (int) ($params['CHAT_ID'] ?? 0);
        if ($chatId <= 0) {
            $dialogId = (string) ($params['DIALOG_ID'] ?? '');
            if (str_starts_with($dialogId, 'chat')) {
                $chatId = (int) substr($dialogId, 4);
            }
        }

        $messageId = (int) ($params['MESSAGE_ID'] ?? 0);
        $messageText = trim((string) ($params['MESSAGE'] ?? ''));
        $externalChatId = trim((string) ($params['EXTERNAL_CHAT_ID'] ?? ''));
        $rawFiles = is_array($params['FILES'] ?? null) ? $params['FILES'] : [];

        $attachments = [];
        foreach ($rawFiles as $fileItem) {
            if (!is_array($fileItem) || empty($fileItem['url'])) {
                continue;
            }
            $fileName = (string) ($fileItem['name'] ?? 'Файл');
            $fileType = (string) ($fileItem['type'] ?? '');
            $isImage = str_starts_with($fileType, 'image/')
                || preg_match('/\.(jpe?g|png|gif|webp|bmp)$/i', $fileName) === 1;
            $attachments[] = [
                'url' => (string) $fileItem['url'],
                'name' => $fileName,
                'isImage' => $isImage,
            ];
        }

        if (($messageText === '' && $attachments === []) || preg_match('/^\[[^\]]+\]:\s+/u', $messageText) === 1) {
            return ['status' => 'ignored'];
        }

        $userData = $data['USER'] ?? [];
        $authorName = is_array($userData)
            ? trim((string) ($userData['NAME'] ?? 'Оператор'))
            : 'Оператор';

        $chatService = Container::getInstance()->getChatService();
        $saved = false;

        if (str_starts_with($externalChatId, 'site_user_')) {
            $siteUserId = (int) substr($externalChatId, strlen('site_user_'));
            if ($siteUserId > 0) {
                $saved = $chatService->handleConnectorOperatorMessage(
                    $siteUserId,
                    $chatId,
                    $messageId,
                    $authorName,
                    $messageText,
                    $attachments
                );
            }
        } elseif (str_starts_with($externalChatId, 'site_guest_')) {
            $guestUserId = -(int) substr($externalChatId, strlen('site_guest_'));
            if ($guestUserId < 0) {
                $saved = $chatService->handleConnectorOperatorMessage(
                    $guestUserId,
                    $chatId,
                    $messageId,
                    $authorName,
                    $messageText,
                    $attachments
                );
            }
        } elseif ($chatId > 0) {
            $saved = $chatService->handleOutgoingWebhookMessage($chatId, $messageId, $authorName, $messageText);
        }

        return [
            'status' => $saved ? 'ok' : 'not_found',
        ];
    }
}
