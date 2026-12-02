<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\DTO;

final readonly class ModuleSettingsDto
{
    public function __construct(
        public string $connectorSendUrl,
        public string $connectorSecret,
        public string $outgoingSecret,
        public int $pollIntervalSeconds,
        public string $greetingMessage,
        public string $uiPrimaryColor = '#2563eb',
        public string $uiHeaderBg = '#ffffff',
        public string $uiHeaderText = '#0f172a',
        public string $uiChatBg = '#eef2f6',
        public string $uiChatBgImage = '',
        public string $uiInputBg = '#ffffff',
        public string $uiInputText = '#0f172a',
        public string $uiWidgetPosition = 'bottom-right',
        public bool $externalIntegrationEnabled = false,
        public string $externalHandlerUrl = '',
        public string $externalHandlerSecret = '',
    ) {
    }

    public function isExternalConfigured(): bool
    {
        return $this->externalIntegrationEnabled && $this->externalHandlerUrl !== '';
    }

    public function isConnectorConfigured(): bool
    {
        return $this->connectorSendUrl !== '';
    }
}
