<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Repository;

use Bitrix\Main\Config\Option;
use Leadspace\Servicechat\DTO\ModuleSettingsDto;

final class SettingsRepository
{
    private const MODULE_ID = 'leadspace.servicechat';

    public function getSettings(): ModuleSettingsDto
    {
        $pollInterval = (int) Option::get(self::MODULE_ID, 'poll_interval', '5');
        if ($pollInterval < 2) {
            $pollInterval = 2;
        }

        $connectorSendUrl = trim((string) Option::get(self::MODULE_ID, 'b24_connector_send_url', ''));
        if ($connectorSendUrl === '') {
            $connectorSendUrl = 'https://app.lead-space.ru/ServiceChat/public/send.php';
        }

        $widgetPosition = trim((string) Option::get(self::MODULE_ID, 'ui_widget_position', 'bottom-right'));
        if (!in_array($widgetPosition, ['bottom-right', 'bottom-left', 'top-right', 'top-left'], true)) {
            $widgetPosition = 'bottom-right';
        }

        return new ModuleSettingsDto(
            connectorSendUrl: $connectorSendUrl,
            connectorSecret: trim((string) Option::get(self::MODULE_ID, 'b24_connector_secret', '')),
            outgoingSecret: trim((string) Option::get(self::MODULE_ID, 'b24_outgoing_secret', '')),
            pollIntervalSeconds: $pollInterval,
            greetingMessage: trim((string) Option::get(self::MODULE_ID, 'greeting_message', 'Здравствуйте! Чем мы можем вам помочь?')),
            uiPrimaryColor: $this->sanitizeColor((string) Option::get(self::MODULE_ID, 'ui_primary_color', '#2563eb'), '#2563eb'),
            uiHeaderBg: $this->sanitizeColor((string) Option::get(self::MODULE_ID, 'ui_header_bg', '#ffffff'), '#ffffff'),
            uiHeaderText: $this->sanitizeColor((string) Option::get(self::MODULE_ID, 'ui_header_text', '#0f172a'), '#0f172a'),
            uiChatBg: $this->sanitizeColor((string) Option::get(self::MODULE_ID, 'ui_chat_bg', '#eef2f6'), '#eef2f6'),
            uiChatBgImage: trim((string) Option::get(self::MODULE_ID, 'ui_chat_bg_image', '')),
            uiInputBg: $this->sanitizeColor((string) Option::get(self::MODULE_ID, 'ui_input_bg', '#ffffff'), '#ffffff'),
            uiInputText: $this->sanitizeColor((string) Option::get(self::MODULE_ID, 'ui_input_text', '#0f172a'), '#0f172a'),
            uiWidgetPosition: $widgetPosition,
            externalIntegrationEnabled: Option::get(self::MODULE_ID, 'external_integration_enabled', 'N') === 'Y',
            externalHandlerUrl: trim((string) Option::get(self::MODULE_ID, 'external_handler_url', '')),
            externalHandlerSecret: trim((string) Option::get(self::MODULE_ID, 'external_handler_secret', '')),
        );
    }

    private function sanitizeColor(string $value, string $fallback): string
    {
        $val = trim($value);
        if (preg_match('/^#[0-9a-fA-F]{3,8}$/', $val) === 1) {
            return $val;
        }

        return $fallback;
    }
}
