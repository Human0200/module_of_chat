<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'WIDGET_URL' => [
            'PARENT' => 'BASE',
            'NAME' => 'URL скрипта виджета Битрикс24',
            'TYPE' => 'STRING',
            'DEFAULT' => 'https://cdn-ru.bitrix24.ru/b39696240/crm/site_button/loader_2_foy1h5.js',
        ],
        'HASH_SALT' => [
            'PARENT' => 'BASE',
            'NAME' => 'Соль для генерации MD5-хэша пользователя',
            'TYPE' => 'STRING',
            'DEFAULT' => 'leadspace_livechat_salt',
        ],
        'ONLY_AUTHORIZED' => [
            'PARENT' => 'BASE',
            'NAME' => 'Показывать только авторизованным пользователям',
            'TYPE' => 'CHECKBOX',
            'DEFAULT' => 'Y',
        ],
    ],
];
