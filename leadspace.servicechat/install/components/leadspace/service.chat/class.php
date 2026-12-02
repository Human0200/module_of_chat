<?php

declare(strict_types=1);

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Loader;
use Leadspace\Servicechat\Http\Response\ChatResponseMapper;
use Leadspace\Servicechat\Service\Container;

final class LeadspaceServiceChatComponent extends CBitrixComponent
{
    public function onPrepareComponentParams($arParams): array
    {
        $arParams['CHAT_TITLE'] = trim((string) ($arParams['CHAT_TITLE'] ?? '')) ?: 'Онлайн-поддержка';
        $arParams['PLACEHOLDER_TEXT'] = trim((string) ($arParams['PLACEHOLDER_TEXT'] ?? '')) ?: 'Введите сообщение...';

        return $arParams;
    }

    public function executeComponent(): void
    {
        global $USER;

        if (!Loader::includeModule('leadspace.servicechat')) {
            return;
        }

        \CJSCore::Init(['ajax']);

        $container = Container::getInstance();
        $chatService = $container->getChatService();
        $settings = $container->getSettingsRepository()->getSettings();

        $isAuthorized = is_object($USER) && $USER->IsAuthorized();
        $userId = $isAuthorized ? (int) CurrentUser::get()->getId() : 0;
        $guestUser = (!$isAuthorized || $userId <= 0)
            ? $container->getGuestSessionService()->getGuestUser()
            : null;

        $needsGuestForm = false;
        $userInfo = null;
        $session = null;
        $messages = [];

        if ($userId > 0) {
            $userInfo = $chatService->getUserInfo($userId);
            if ($userInfo === null) {
                return;
            }
            $session = $chatService->ensureSession($userId);
            $messages = $chatService->getMessages($userId, 0);
        } elseif ($guestUser !== null) {
            $userInfo = $guestUser;
            $session = $chatService->ensureSession($guestUser->id, $guestUser);
            $messages = $chatService->getMessages($guestUser->id, 0, $guestUser);
        } else {
            $needsGuestForm = true;
        }

        $uidSeed = $this->GetName() . $this->GetTemplateName() . ($userId > 0 ? $userId : ($guestUser?->id ?? 'guest'));

        $this->arResult = [
            'UID' => 'ls-sc-' . substr(md5($uidSeed), 0, 8),
            'CHAT_TITLE' => $this->arParams['CHAT_TITLE'],
            'PLACEHOLDER_TEXT' => $this->arParams['PLACEHOLDER_TEXT'],
            'IS_AUTHORIZED' => $userId > 0,
            'NEEDS_GUEST_FORM' => $needsGuestForm,
            'USER_INFO' => $userInfo !== null ? ChatResponseMapper::mapUserInfo($userInfo) : ['fullName' => 'Гость'],
            'SESSION' => $session !== null ? ChatResponseMapper::mapSession($session) : null,
            'MESSAGES' => ChatResponseMapper::mapMessageList($messages),
            'POLL_INTERVAL_MS' => $settings->pollIntervalSeconds * 1000,
            'GREETING_MESSAGE' => $settings->greetingMessage,
            'IS_CONFIGURED' => $settings->isConnectorConfigured(),
            'UI' => [
                'primaryColor' => $settings->uiPrimaryColor,
                'headerBg' => $settings->uiHeaderBg,
                'headerText' => $settings->uiHeaderText,
                'chatBg' => $settings->uiChatBg,
                'chatBgImage' => $settings->uiChatBgImage,
                'inputBg' => $settings->uiInputBg,
                'inputText' => $settings->uiInputText,
                'widgetPosition' => $settings->uiWidgetPosition,
            ],
        ];

        $this->includeComponentTemplate();
    }
}
