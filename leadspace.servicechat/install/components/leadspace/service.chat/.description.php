<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentDescription = [
    'NAME' => 'Онлайн-чат (Открытая линия Битрикс24)',
    'DESCRIPTION' => 'Онлайн-чат для авторизованных пользователей с привязкой к открытой линии Битрикс24',
    'SORT' => 100,
    'PATH' => [
        'ID' => 'leadspace',
        'NAME' => 'Leadspace',
        'CHILD' => [
            'ID' => 'servicechat',
            'NAME' => 'Сервисный чат',
        ],
    ],
];
