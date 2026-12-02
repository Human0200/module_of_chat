<?php

declare(strict_types=1);

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

final class LeadspaceTestWigetComponent extends CBitrixComponent
{
    public function onPrepareComponentParams($arParams): array
    {
        $arParams['WIDGET_URL'] = trim((string) ($arParams['WIDGET_URL'] ?? ''))
            ?: 'https://cdn-ru.bitrix24.ru/b39696240/crm/site_button/loader_2_foy1h5.js';
        $arParams['HASH_SALT'] = trim((string) ($arParams['HASH_SALT'] ?? ''))
            ?: 'leadspace_livechat_salt';
        $arParams['ONLY_AUTHORIZED'] = ($arParams['ONLY_AUTHORIZED'] ?? 'Y') === 'N' ? 'N' : 'Y';

        return $arParams;
    }

    public function executeComponent(): void
    {
        global $USER;

        $isAuthorized = is_object($USER) && $USER->IsAuthorized();
        if ($this->arParams['ONLY_AUTHORIZED'] === 'Y' && !$isAuthorized) {
            return;
        }

        $userData = null;
        if ($isAuthorized) {
            $userId = (int) $USER->GetID();
            $rsUser = CUser::GetByID($userId);
            $arUser = $rsUser ? ($rsUser->Fetch() ?: []) : [];

            $avatarUrl = '';
            if (!empty($arUser['PERSONAL_PHOTO'])) {
                $filePath = CFile::GetPath((int) $arUser['PERSONAL_PHOTO']);
                if ($filePath) {
                    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                    $avatarUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? '') . $filePath;
                }
            }

            $userData = [
                'hash' => md5($userId . '|' . ($_SERVER['HTTP_HOST'] ?? '') . '|' . $this->arParams['HASH_SALT']),
                'name' => (string) ($arUser['NAME'] ?? $USER->GetFirstName() ?: $USER->GetLogin()),
                'lastName' => (string) ($arUser['LAST_NAME'] ?? $USER->GetLastName() ?: ''),
                'email' => (string) ($arUser['EMAIL'] ?? $USER->GetEmail() ?: ''),
                'avatar' => $avatarUrl,
                'gender' => (string) ($arUser['PERSONAL_GENDER'] ?? ''),
                'position' => (string) ($arUser['WORK_POSITION'] ?? ''),
            ];
        }

        $this->arResult = [
            'WIDGET_URL' => $this->arParams['WIDGET_URL'],
            'USER_DATA' => $userData,
        ];

        $this->includeComponentTemplate();
    }
}
