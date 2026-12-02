<?php

declare(strict_types=1);

namespace Leadspace\B24Connector\Storage;

use PDO;

final class AppStorage
{
    private PDO $pdo;

    public function __construct(string $sqlitePath)
    {
        $dir = dirname($sqlitePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $this->pdo = new PDO('sqlite:' . $sqlitePath);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->initSchema();
    }

    public function savePortalTokens(
        string $domain,
        string $accessToken,
        string $refreshToken,
        int $expiresAt,
        string $memberId = '',
    ): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO b24_portals (domain, member_id, access_token, refresh_token, expires_at, updated_at)
             VALUES (:domain, :member_id, :access_token, :refresh_token, :expires_at, CURRENT_TIMESTAMP)
             ON CONFLICT(domain) DO UPDATE SET
                member_id = COALESCE(NULLIF(excluded.member_id, ""), b24_portals.member_id),
                access_token = excluded.access_token,
                refresh_token = COALESCE(NULLIF(excluded.refresh_token, ""), b24_portals.refresh_token),
                expires_at = excluded.expires_at,
                updated_at = CURRENT_TIMESTAMP'
        );

        $stmt->execute([
            ':domain' => $domain,
            ':member_id' => $memberId,
            ':access_token' => $accessToken,
            ':refresh_token' => $refreshToken,
            ':expires_at' => $expiresAt,
        ]);
    }

    public function setOpenLine(string $domain, int $lineId, bool $active): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE b24_portals SET line_id = :line_id, active = :active, updated_at = CURRENT_TIMESTAMP WHERE domain = :domain'
        );
        $stmt->execute([
            ':line_id' => $lineId,
            ':active' => $active ? 1 : 0,
            ':domain' => $domain,
        ]);
    }

    public function saveSiteSettings(
        string $domain,
        string $siteWebhookUrl,
        string $siteWebhookSecret,
        string $appApiSecret,
    ): void {
        $stmt = $this->pdo->prepare(
            'UPDATE b24_portals
             SET site_webhook_url = :site_webhook_url,
                 site_webhook_secret = :site_webhook_secret,
                 app_api_secret = :app_api_secret,
                 updated_at = CURRENT_TIMESTAMP
             WHERE domain = :domain'
        );
        $stmt->execute([
            ':site_webhook_url' => trim($siteWebhookUrl),
            ':site_webhook_secret' => trim($siteWebhookSecret),
            ':app_api_secret' => trim($appApiSecret),
            ':domain' => $domain,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getPortal(?string $domain = null): ?array
    {
        if ($domain !== null && $domain !== '') {
            $stmt = $this->pdo->prepare('SELECT * FROM b24_portals WHERE domain = :domain LIMIT 1');
            $stmt->execute([':domain' => $domain]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            return is_array($row) ? $row : null;
        }

        $stmt = $this->pdo->query('SELECT * FROM b24_portals ORDER BY updated_at DESC LIMIT 1');
        $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;

        return is_array($row) ? $row : null;
    }

    public function deletePortal(string $domain): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM b24_portals WHERE domain = :domain');
        $stmt->execute([':domain' => $domain]);
    }

    private function initSchema(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS b24_portals (
                domain TEXT PRIMARY KEY,
                member_id TEXT NOT NULL DEFAULT "",
                access_token TEXT NOT NULL,
                refresh_token TEXT NOT NULL DEFAULT "",
                expires_at INTEGER NOT NULL DEFAULT 0,
                line_id INTEGER NOT NULL DEFAULT 0,
                active INTEGER NOT NULL DEFAULT 0,
                site_webhook_url TEXT NOT NULL DEFAULT "",
                site_webhook_secret TEXT NOT NULL DEFAULT "",
                app_api_secret TEXT NOT NULL DEFAULT "",
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $columns = $this->pdo->query('PRAGMA table_info(b24_portals)')->fetchAll(PDO::FETCH_COLUMN, 1);
        foreach (['site_webhook_url', 'site_webhook_secret', 'app_api_secret'] as $col) {
            if (!in_array($col, $columns, true)) {
                $this->pdo->exec("ALTER TABLE b24_portals ADD COLUMN {$col} TEXT NOT NULL DEFAULT \"\"");
            }
        }
    }
}
