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

        if (!is_object($USER) || !$USER->IsAuthorized()) {
            return;
        }

        $userId = (int) CurrentUser::get()->getId();
        if ($userId <= 0) {
            return;
        }

        if (!Loader::includeModule('leadspace.servicechat')) {
            return;
        }

        \CJSCore::Init(['ajax']);

        $container = Container::getInstance();
        $chatService = $container->getChatService();
        $settings = $container->getSettingsRepository()->getSettings();

        $userInfo = $chatService->getUserInfo($userId);
        if ($userInfo === null) {
            return;
        }

        $session = $chatService->ensureSession($userId);
        $messages = $chatService->getMessages($userId, 0, true);

        $this->arResult = [
            'UID' => 'ls-sc-' . substr(md5($this->GetName() . $this->GetTemplateName() . $userId), 0, 8),
            'CHAT_TITLE' => $this->arParams['CHAT_TITLE'],
            'PLACEHOLDER_TEXT' => $this->arParams['PLACEHOLDER_TEXT'],
            'USER_INFO' => ChatResponseMapper::mapUserInfo($userInfo),
            'SESSION' => ChatResponseMapper::mapSession($session),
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
