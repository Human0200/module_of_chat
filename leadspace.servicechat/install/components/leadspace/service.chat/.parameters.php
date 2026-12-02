<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentParameters = [
    'PARAMETERS' => [
        'CHAT_TITLE' => [
            'PARENT' => 'BASE',
            'NAME' => 'Заголовок чата',
            'TYPE' => 'STRING',
            'DEFAULT' => 'Онлайн-поддержка',
        ],
        'PLACEHOLDER_TEXT' => [
            'PARENT' => 'BASE',
            'NAME' => 'Подсказка в поле ввода',
            'TYPE' => 'STRING',
            'DEFAULT' => 'Введите сообщение...',
        ],
    ],
];
