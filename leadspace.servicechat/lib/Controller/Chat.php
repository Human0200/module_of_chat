<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Controller;

use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Error;
use Leadspace\Servicechat\Http\Response\ChatResponseMapper;
use Leadspace\Servicechat\Service\Container;

final class Chat extends Controller
{
    public function configureActions(): array
    {
        return [
            'init' => [
                'prefilters' => [
                    new ActionFilter\Authentication(),
                    new ActionFilter\HttpMethod([ActionFilter\HttpMethod::METHOD_POST]),
                    new ActionFilter\Csrf(),
                ],
            ],
            'sendMessage' => [
                'prefilters' => [
                    new ActionFilter\Authentication(),
                    new ActionFilter\HttpMethod([ActionFilter\HttpMethod::METHOD_POST]),
                    new ActionFilter\Csrf(),
                ],
            ],
            'getMessages' => [
                'prefilters' => [
                    new ActionFilter\Authentication(),
                    new ActionFilter\HttpMethod([ActionFilter\HttpMethod::METHOD_POST]),
                    new ActionFilter\Csrf(),
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function initAction(): ?array
    {
        $userId = (int) CurrentUser::get()->getId();
        if ($userId <= 0) {
            $this->addError(new Error('Доступ запрещён: требуется авторизация.', 'UNAUTHORIZED'));

            return null;
        }

        try {
            $chatService = Container::getInstance()->getChatService();
            $userInfo = $chatService->getUserInfo($userId);
            if ($userInfo === null) {
                $this->addError(new Error('Пользователь не найден.', 'USER_NOT_FOUND'));

                return null;
            }

            $session = $chatService->ensureSession($userId);
            $messages = $chatService->getMessages($userId, 0, true);

            return [
                'user' => ChatResponseMapper::mapUserInfo($userInfo),
                'session' => ChatResponseMapper::mapSession($session),
                'messages' => ChatResponseMapper::mapMessageList($messages),
            ];
        } catch (\Throwable $e) {
            $this->addError(new Error($e->getMessage(), 'CHAT_INIT_ERROR'));

            return null;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function sendMessageAction(string $text = ''): ?array
    {
        $userId = (int) CurrentUser::get()->getId();
        if ($userId <= 0) {
            $this->addError(new Error('Доступ запрещён: требуется авторизация.', 'UNAUTHORIZED'));

            return null;
        }

        $attachments = $this->saveUploadedFiles();

        if (trim($text) === '' && $attachments === []) {
            $this->addError(new Error('Введите текст сообщения или прикрепите файл.', 'EMPTY_MESSAGE'));

            return null;
        }

        try {
            $chatService = Container::getInstance()->getChatService();
            $message = $chatService->sendMessage($userId, $text, $attachments);

            return [
                'message' => ChatResponseMapper::mapMessage($message),
            ];
        } catch (\Throwable $e) {
            $this->addError(new Error($e->getMessage(), 'SEND_MESSAGE_ERROR'));

            return null;
        }
    }

    /**
     * @return list<array{url: string, name: string, isImage: bool}>
     */
    private function saveUploadedFiles(): array
    {
        if (empty($_FILES['files']) || !is_array($_FILES['files'])) {
            return [];
        }

        $raw = $_FILES['files'];
        $names = is_array($raw['name'] ?? null) ? $raw['name'] : [$raw['name'] ?? ''];
        $tmpNames = is_array($raw['tmp_name'] ?? null) ? $raw['tmp_name'] : [$raw['tmp_name'] ?? ''];
        $types = is_array($raw['type'] ?? null) ? $raw['type'] : [$raw['type'] ?? ''];
        $errors = is_array($raw['error'] ?? null) ? $raw['error'] : [$raw['error'] ?? UPLOAD_ERR_NO_FILE];
        $sizes = is_array($raw['size'] ?? null) ? $raw['size'] : [$raw['size'] ?? 0];

        $request = $this->getRequest();
        $scheme = $request->isHttps() ? 'https' : 'http';
        $host = (string) $request->getHttpHost();
        $baseUrl = $host !== '' ? ($scheme . '://' . $host) : '';

        $attachments = [];
        foreach ($names as $idx => $name) {
            $err = (int) ($errors[$idx] ?? UPLOAD_ERR_NO_FILE);
            $tmp = (string) ($tmpNames[$idx] ?? '');
            if ($err !== UPLOAD_ERR_OK || $tmp === '' || !is_uploaded_file($tmp)) {
                continue;
            }

            $fileArray = [
                'name' => (string) $name,
                'tmp_name' => $tmp,
                'type' => (string) ($types[$idx] ?? 'application/octet-stream'),
                'size' => (int) ($sizes[$idx] ?? 0),
                'error' => $err,
                'MODULE_ID' => 'leadspace.servicechat',
            ];

            $fileId = (int) \CFile::SaveFile($fileArray, 'leadspace_servicechat');
            if ($fileId <= 0) {
                continue;
            }

            $path = (string) \CFile::GetPath($fileId);
            if ($path === '') {
                continue;
            }

            $mime = (string) ($types[$idx] ?? '');
            $isImage = str_starts_with($mime, 'image/')
                || preg_match('/\.(jpe?g|png|gif|webp|bmp)$/i', (string) $name) === 1;

            $attachments[] = [
                'url' => $baseUrl . $path,
                'name' => (string) $name,
                'isImage' => $isImage,
            ];
        }

        return $attachments;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getMessagesAction(int $afterId = 0): ?array
    {
        $userId = (int) CurrentUser::get()->getId();
        if ($userId <= 0) {
            $this->addError(new Error('Доступ запрещён: требуется авторизация.', 'UNAUTHORIZED'));

            return null;
        }

        try {
            $chatService = Container::getInstance()->getChatService();
            $messages = $chatService->getMessages($userId, $afterId, true);

            return [
                'messages' => ChatResponseMapper::mapMessageList($messages),
            ];
        } catch (\Throwable $e) {
            $this->addError(new Error($e->getMessage(), 'GET_MESSAGES_ERROR'));

            return null;
        }
    }
}
