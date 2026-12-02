<?php

use Bitrix\Main\Loader;

global $APPLICATION, $USER;

$moduleId = 'leadspace.servicechat';
if (!Loader::includeModule($moduleId)) {
    return false;
}

if ((!is_object($USER) || !$USER->IsAdmin()) && $APPLICATION->getGroupRight($moduleId) < 'R') {
    return false;
}

return [
    'parent_menu' => 'global_menu_services',
    'section' => 'leadspace_servicechat',
    'sort' => 200,
    'text' => 'Онлайн-чат (Битрикс24)',
    'title' => 'Настройки онлайн-чата leadspace.servicechat',
    'icon' => 'im_menu_icon',
    'page_icon' => 'im_page_icon',
    'module_id' => $moduleId,
    'items_id' => 'leadspace_servicechat_menu',
    'items' => [
        [
            'text' => 'Настройки чата',
            'url' => 'settings.php?mid=leadspace.servicechat&lang=' . LANGUAGE_ID,
            'title' => 'Настройки модуля leadspace.servicechat',
        ],
    ],
];
