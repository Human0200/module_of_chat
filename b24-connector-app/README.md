# Bitrix24 Connector App (`b24-connector-app`)

Отдельное PHP-приложение для Битрикс24 (по архитектуре `connector_with_max_marketplace`), которое:
- регистрирует коннектор `imconnector.register` в Контакт-центре Битрикс24;
- привязывает событие `OnImConnectorMessageAdd`;
- активирует выбранную Открытую линию через placement `SETTING_CONNECTOR` (`activate.php`);
- пересылает сообщения операторов на сайт 1С-Битрикс (`webhook.php` → модуль `leadspace.servicechat`);
- принимает сообщения от сайта (`send.php`) и отправляет их в Открытую линию (`imconnector.send.messages`).

## Быстрый старт

1. Скопируйте `.env.example` в `.env` и заполните `B24_CLIENT_ID`, `B24_CLIENT_SECRET`, `SITE_WEBHOOK_URL`, `SITE_WEBHOOK_SECRET`, `APP_API_SECRET`.
2. Опубликуйте папку `public/` по HTTPS.
3. В Битрикс24 создайте **Локальное приложение** с правами `imopenlines`, `imconnector`, `im`, `crm`:
   - URL обработчика: `https://your-app-domain/install.php`
   - URL первоначальной установки: `https://your-app-domain/install.php`
4. Установите приложение в Битрикс24 и выберите Открытую линию в Контакт-центре.
