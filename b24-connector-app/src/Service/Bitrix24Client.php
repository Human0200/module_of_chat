<?php

declare(strict_types=1);

namespace Leadspace\B24Connector\Service;

use Leadspace\B24Connector\Storage\AppStorage;

final class Bitrix24Client
{
    /**
     * @param array<string, mixed> $bitrixConfig
     */
    public function __construct(
        private readonly AppStorage $storage,
        private readonly array $bitrixConfig,
    ) {
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function call(
        string $domain,
        string $method,
        array $params = [],
        ?string $overrideAccessToken = null,
    ): array {
        $portal = $this->storage->getPortal($domain);
        $accessToken = $overrideAccessToken ?? (string) ($portal['access_token'] ?? '');

        if ($domain === '' || $accessToken === '') {
            return ['error' => 'missing_auth', 'error_description' => 'Portal auth tokens not found.'];
        }

        $expiresAt = (int) ($portal['expires_at'] ?? 0);
        if ($overrideAccessToken === null && $expiresAt > 0 && time() >= ($expiresAt - 60)) {
            $refreshed = $this->refreshToken($domain);
            if ($refreshed !== null) {
                $accessToken = $refreshed;
            }
        }

        $response = $this->postJson(
            $this->buildRestUrl($domain, $method, $accessToken),
            $params
        );

        if (($response['error'] ?? '') === 'expired_token' && $overrideAccessToken === null) {
            $refreshed = $this->refreshToken($domain);
            if ($refreshed !== null) {
                $response = $this->postJson(
                    $this->buildRestUrl($domain, $method, $refreshed),
                    $params
                );
            }
        }

        return $response;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getOpenLines(string $domain): array
    {
        $response = $this->call($domain, 'imopenlines.config.list.get');

        return is_array($response['result'] ?? null) ? $response['result'] : [];
    }

    private function buildRestUrl(string $domain, string $method, string $accessToken): string
    {
        $customBase = trim((string) ($this->bitrixConfig['rest_base_url'] ?? ''));
        $base = $customBase !== '' ? rtrim($customBase, '/') . '/' : sprintf('https://%s/rest/', $domain);

        return sprintf('%s%s.json?auth=%s', $base, ltrim($method, '/'), urlencode($accessToken));
    }

    /**
     * @return array<string, mixed>
     */
    public function registerConnector(string $domain, string $placementHandlerUrl, ?string $accessToken = null): array
    {
        $connectorId = (string) ($this->bitrixConfig['connector_id'] ?? 'leadspace_site_chat');
        $connectorName = (string) ($this->bitrixConfig['connector_name'] ?? 'Онлайн-чат сайта (Leadspace)');
        $iconSvg = 'data:image/svg+xml;charset=US-ASCII,' . rawurlencode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#1d4ed8">'
            . '<path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/>'
            . '</svg>'
        );

        return $this->call(
            $domain,
            'imconnector.register',
            [
                'ID' => $connectorId,
                'NAME' => $connectorName,
                'ICON' => [
                    'DATA_IMAGE' => $iconSvg,
                    'COLOR' => '#1d4ed8',
                    'SIZE' => '100%',
                    'POSITION' => 'center',
                ],
                'PLACEMENT_HANDLER' => $placementHandlerUrl,
            ],
            $accessToken
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function activateConnector(string $domain, int $lineId, bool $active, ?string $accessToken = null): array
    {
        $connectorId = (string) ($this->bitrixConfig['connector_id'] ?? 'leadspace_site_chat');

        return $this->call(
            $domain,
            'imconnector.activate',
            [
                'CONNECTOR' => $connectorId,
                'LINE' => $lineId,
                'ACTIVE' => $active ? 1 : 0,
            ],
            $accessToken
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function unregisterConnector(string $domain): array
    {
        $connectorId = (string) ($this->bitrixConfig['connector_id'] ?? 'leadspace_site_chat');

        return $this->call($domain, 'imconnector.unregister', ['ID' => $connectorId]);
    }

    /**
     * @return array<string, mixed>
     */
    public function bindEvent(string $domain, string $event, string $handlerUrl, ?string $accessToken = null): array
    {
        return $this->call(
            $domain,
            'event.bind',
            [
                'event' => $event,
                'handler' => $handlerUrl,
            ],
            $accessToken
        );
    }

    /**
     * @param array<string, mixed> $user
     * @param list<array<string, mixed>> $files
     * @return array<string, mixed>
     */
    public function sendConnectorMessage(string $domain, int $lineId, array $user, string $text, string $messageId, array $files = []): array
    {
        $connectorId = (string) ($this->bitrixConfig['connector_id'] ?? 'leadspace_site_chat');
        $chatId = (string) ($user['origin_id'] ?? ('site_user_' . ($user['id'] ?? '0')));

        $messageData = [
            'id' => $messageId,
            'date' => time(),
            'text' => $text,
        ];
        if ($files !== []) {
            $messageData['files'] = $files;
        }

        return $this->call($domain, 'imconnector.send.messages', [
            'CONNECTOR' => $connectorId,
            'LINE' => $lineId,
            'MESSAGES' => [
                [
                    'user' => [
                        'id' => $chatId,
                        'name' => (string) ($user['name'] ?? 'Клиент сайта'),
                        'email' => (string) ($user['email'] ?? ''),
                        'phone' => (string) ($user['phone'] ?? ''),
                    ],
                    'message' => $messageData,
                    'chat' => [
                        'id' => $chatId,
                        'name' => (string) ($user['name'] ?? 'Клиент сайта'),
                    ],
                ],
            ],
        ]);
    }

    /**
     * @param array<int, array<string, mixed>> $messages
     */
    public function sendDeliveryStatus(string $domain, int $lineId, array $messages): void
    {
        if ($lineId <= 0 || $messages === []) {
            return;
        }

        $connectorId = (string) ($this->bitrixConfig['connector_id'] ?? 'leadspace_site_chat');
        $this->call($domain, 'imconnector.send.status.delivery', [
            'CONNECTOR' => $connectorId,
            'LINE' => $lineId,
            'MESSAGES' => $messages,
        ]);
    }

    private function refreshToken(string $domain): ?string
    {
        $portal = $this->storage->getPortal($domain);
        $refreshToken = (string) ($portal['refresh_token'] ?? '');
        $clientId = (string) ($this->bitrixConfig['client_id'] ?? '');
        $clientSecret = (string) ($this->bitrixConfig['client_secret'] ?? '');

        if ($refreshToken === '' || $clientId === '' || $clientSecret === '') {
            return null;
        }

        $url = 'https://oauth.bitrix.info/oauth/token/?' . http_build_query([
            'grant_type' => 'refresh_token',
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'refresh_token' => $refreshToken,
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);

        if (!is_string($raw) || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || empty($decoded['access_token'])) {
            return null;
        }

        $newAccess = (string) $decoded['access_token'];
        $newRefresh = (string) ($decoded['refresh_token'] ?? $refreshToken);
        $expiresIn = (int) ($decoded['expires_in'] ?? 3600);

        $this->storage->savePortalTokens($domain, $newAccess, $newRefresh, time() + $expiresIn);

        return $newAccess;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function postJson(string $url, array $payload): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if (!is_string($raw) || $raw === '') {
            return ['error' => 'http_error', 'error_description' => $err ?: 'Empty response from Bitrix24'];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : ['error' => 'invalid_json'];
    }
}
