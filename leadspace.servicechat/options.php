<?php

/**
 * @global CMain $APPLICATION
 * @global CUser $USER
 */

use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;
use Bitrix\Main\HttpRequest;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Text\HtmlFilter;

$request = Application::getInstance()->getContext()->getRequest();
$moduleId = 'leadspace.servicechat';
$module_id = $moduleId;

$moduleRight = $APPLICATION->getGroupRight($moduleId);
$canRead = (is_object($USER) && $USER->IsAdmin()) || $moduleRight >= 'R';
$canWrite = (is_object($USER) && $USER->IsAdmin()) || $moduleRight >= 'W';

if (!$canRead) {
    $APPLICATION->authForm(Loc::getMessage('ACCESS_DENIED'));
    return;
}

Loader::includeModule($moduleId);

$scheme = $request->isHttps() ? 'https' : 'http';
$host = (string) $request->getHttpHost();
$currentSecret = trim((string) Option::get($moduleId, 'b24_outgoing_secret', ''));
$fullWebhookUrl = $scheme . '://' . $host . '/bitrix/services/main/ajax.php?action=leadspace:servicechat.api.Webhook.receive';
if ($currentSecret !== '') {
    $fullWebhookUrl .= '&secret=' . urlencode($currentSecret);
}

$connectedSendUrl = trim((string) Option::get($moduleId, 'b24_connector_send_url', ''));
$connectedDomain = trim((string) Option::get($moduleId, 'b24_connected_domain', ''));
$connectedLineId = (int) Option::get($moduleId, 'b24_connected_line_id', '0');
$connectedAt = trim((string) Option::get($moduleId, 'b24_connected_at', ''));
$isConnected = $connectedSendUrl !== '' && $connectedDomain !== '';

$optionFields = [
    'b24_outgoing_secret' => [
        'label' => 'Токен вебхука сайта (SITE_WEBHOOK_SECRET)',
        'type' => 'text',
        'default' => '',
        'hint' => 'Опционально: должен совпадать с SITE_WEBHOOK_SECRET в приложении Битрикс24.',
    ],
    'poll_interval' => [
        'label' => 'Интервал опроса новых сообщений (сек.)',
        'type' => 'number',
        'default' => '5',
        'hint' => 'Минимальное значение: 2 секунды.',
    ],
    'greeting_message' => [
        'label' => 'Приветственное сообщение в чате',
        'type' => 'textarea',
        'default' => 'Здравствуйте! Чем мы можем вам помочь?',
        'hint' => 'Отображается в окне чата перед историей переписки.',
    ],
];

$uiFields = [
    'ui_primary_color' => [
        'label' => 'Основной цвет (кнопки и сообщения клиента)',
        'type' => 'color',
        'default' => '#2563eb',
    ],
    'ui_header_bg' => [
        'label' => 'Цвет фона шапки чата',
        'type' => 'color',
        'default' => '#ffffff',
    ],
    'ui_header_text' => [
        'label' => 'Цвет текста шапки чата',
        'type' => 'color',
        'default' => '#0f172a',
    ],
    'ui_chat_bg' => [
        'label' => 'Цвет фона области сообщений',
        'type' => 'color',
        'default' => '#eef2f6',
    ],
    'ui_input_bg' => [
        'label' => 'Цвет фона поля ввода',
        'type' => 'color',
        'default' => '#ffffff',
    ],
    'ui_input_text' => [
        'label' => 'Цвет текста поля ввода',
        'type' => 'color',
        'default' => '#0f172a',
    ],
    'ui_widget_position' => [
        'label' => 'Расположение виджета на экране',
        'type' => 'select',
        'default' => 'bottom-right',
        'options' => [
            'bottom-right' => 'Снизу справа',
            'bottom-left' => 'Снизу слева',
            'top-right' => 'Сверху справа',
            'top-left' => 'Сверху слева',
        ],
    ],
];

$tabList = [
    [
        'DIV' => 'edit1',
        'TAB' => 'Настройки',
        'TITLE' => 'Настройки онлайн-чата и подключения',
    ],
    [
        'DIV' => 'edit2',
        'TAB' => 'Оформление и виджет',
        'TITLE' => 'Цвета, фон чата и расположение виджета',
    ],
    [
        'DIV' => 'edit3',
        'TAB' => 'Внешняя интеграция',
        'TITLE' => 'Интеграция с внешней системой через handler URL',
    ],
    [
        'DIV' => 'edit4',
        'TAB' => Loc::getMessage('MAIN_TAB_RIGHTS') ?: 'Доступ',
        'TITLE' => Loc::getMessage('MAIN_TAB_TITLE_RIGHTS') ?: 'Права доступа',
    ],
];

$tabControl = new CAdminTabControl('tabControl', $tabList);

if ($request->isPost() && check_bitrix_sessid() && $canWrite) {
    /** @var HttpRequest $request */
    if ($request->getPost('RestoreDefaults') !== null) {
        Option::delete($moduleId);
    } elseif ($request->getPost('RestoreUiDefaults') !== null) {
        foreach (array_keys($uiFields) as $uiCode) {
            Option::delete($moduleId, ['name' => $uiCode]);
        }
        Option::delete($moduleId, ['name' => 'ui_chat_bg_image']);
    } elseif (
        $request->getPost('save') !== null
        || $request->getPost('apply') !== null
        || $request->getPost('Update') !== null
        || $request->getPost('Apply') !== null
    ) {
        foreach ($optionFields as $code => $meta) {
            if ($meta['type'] === 'checkbox') {
                $value = $request->getPost($code) === 'Y' ? 'Y' : 'N';
            } else {
                $value = (string) $request->getPost($code);
                if ($code === 'poll_interval') {
                    $value = (string) max(2, (int) $value);
                }
            }
            Option::set($moduleId, $code, trim($value));
        }

        foreach ($uiFields as $code => $meta) {
            $value = trim((string) $request->getPost($code));
            if ($value !== '') {
                Option::set($moduleId, $code, $value);
            }
        }

        if ($request->getPost('ui_chat_bg_image_del') === 'Y') {
            Option::set($moduleId, 'ui_chat_bg_image', '');
        } else {
            $bgImageUrl = trim((string) $request->getPost('ui_chat_bg_image'));
            if (!empty($_FILES['ui_chat_bg_image_file']['tmp_name']) && (int) ($_FILES['ui_chat_bg_image_file']['error'] ?? 1) === UPLOAD_ERR_OK) {
                $fileArray = $_FILES['ui_chat_bg_image_file'];
                $fileArray['MODULE_ID'] = $moduleId;
                $fileId = (int) \CFile::SaveFile($fileArray, 'leadspace_servicechat');
                if ($fileId > 0) {
                    $savedPath = (string) \CFile::GetPath($fileId);
                    if ($savedPath !== '') {
                        $bgImageUrl = $savedPath;
                    }
                }
            }
            Option::set($moduleId, 'ui_chat_bg_image', $bgImageUrl);
        }

        Option::set(
            $moduleId,
            'external_integration_enabled',
            $request->getPost('external_integration_enabled') === 'Y' ? 'Y' : 'N'
        );
        Option::set($moduleId, 'external_handler_url', trim((string) $request->getPost('external_handler_url')));
    }

    if (($request->getPost('save') !== null || $request->getPost('Update') !== null) && (string) $request->get('back_url_settings') !== '') {
        LocalRedirect((string) $request->get('back_url_settings'));
    }

    LocalRedirect(
        $APPLICATION->GetCurPageParam(
            'mid=' . urlencode($moduleId) . '&lang=' . LANGUAGE_ID . '&ok=Y&' . $tabControl->ActiveTabParam(),
            ['mid', 'lang', 'ok', 'tabControl_active_tab']
        )
    );
}

if ($request->get('ok') === 'Y') {
    CAdminMessage::ShowNote('Настройки сохранены.');
}

$tabControl->Begin();
?>

<form method="POST" enctype="multipart/form-data" action="<?= HtmlFilter::encode($APPLICATION->GetCurPageParam('mid=' . urlencode($moduleId), ['mid', 'lang', 'ok'])) ?>">
    <?= bitrix_sessid_post() ?>
    <?php
    $tabControl->BeginNextTab();
    ?>
    <tr>
        <td colspan="2" style="padding: 12px 10px;">
            <div style="background: #f8fafc; border: 1px solid #d9e1ea; border-radius: 6px; padding: 14px; line-height: 1.55;">
                <div style="margin-bottom: 10px;">
                    <b>Статус подключения:</b>
                    <?php if ($isConnected): ?>
                        <span style="color: #16a34a; font-weight: 600;">
                            Подключено к порталу <?= HtmlFilter::encode($connectedDomain) ?>
                            <?= $connectedLineId > 0 ? '(Открытая линия #' . $connectedLineId . ')' : '' ?>
                        </span>
                        <?php if ($connectedAt !== ''): ?>
                            <span style="color: #64748b; font-size: 12px;"> — обновлено <?= HtmlFilter::encode($connectedAt) ?></span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span style="color: #b45309; font-weight: 600;">Не подключено (сохраните настройки в приложении Битрикс24)</span>
                    <?php endif; ?>
                </div>
                <div style="font-weight: 600; margin-bottom: 6px;">Ссылка для вставки в приложение-коннектор Битрикс24 (<code>SITE_WEBHOOK_URL</code>):</div>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <input
                        type="text"
                        id="ls_sc_full_webhook_url"
                        value="<?= HtmlFilter::encode($fullWebhookUrl) ?>"
                        readonly
                        style="flex: 1; padding: 6px 10px; font-family: monospace; font-size: 12px;"
                        onclick="this.select();"
                    >
                    <button
                        type="button"
                        class="adm-btn"
                        onclick="var el = document.getElementById('ls_sc_full_webhook_url'); el.select(); navigator.clipboard && navigator.clipboard.writeText(el.value);"
                    >Копировать</button>
                </div>
            </div>
        </td>
    </tr>
    <?php
    foreach ($optionFields as $code => $meta):
        $value = (string) Option::get($moduleId, $code, $meta['default']);
        ?>
        <tr>
            <td width="40%" class="adm-detail-content-cell-l" valign="top">
                <label for="<?= HtmlFilter::encode($code) ?>"><?= HtmlFilter::encode($meta['label']) ?>:</label>
            </td>
            <td width="60%" class="adm-detail-content-cell-r">
                <?php if ($meta['type'] === 'textarea'): ?>
                    <textarea
                        id="<?= HtmlFilter::encode($code) ?>"
                        name="<?= HtmlFilter::encode($code) ?>"
                        rows="3"
                        cols="55"
                    ><?= HtmlFilter::encode($value) ?></textarea>
                <?php elseif ($meta['type'] === 'number'): ?>
                    <input
                        type="number"
                        min="2"
                        id="<?= HtmlFilter::encode($code) ?>"
                        name="<?= HtmlFilter::encode($code) ?>"
                        value="<?= HtmlFilter::encode($value) ?>"
                        size="10"
                    >
                <?php else: ?>
                    <input
                        type="text"
                        id="<?= HtmlFilter::encode($code) ?>"
                        name="<?= HtmlFilter::encode($code) ?>"
                        value="<?= HtmlFilter::encode($value) ?>"
                        size="60"
                    >
                <?php endif; ?>
                <?php if (!empty($meta['hint'])): ?>
                    <div style="margin-top: 4px; color: #666; font-size: 12px;">
                        <?= HtmlFilter::encode($meta['hint']) ?>
                    </div>
                <?php endif; ?>
            </td>
        </tr>
        <?php
    endforeach;

    $tabControl->BeginNextTab();
    foreach ($uiFields as $code => $meta):
        $value = (string) Option::get($moduleId, $code, $meta['default']);
        ?>
        <tr>
            <td width="40%" class="adm-detail-content-cell-l" valign="top">
                <label for="<?= HtmlFilter::encode($code) ?>"><?= HtmlFilter::encode($meta['label']) ?>:</label>
            </td>
            <td width="60%" class="adm-detail-content-cell-r">
                <?php if ($meta['type'] === 'color'): ?>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <input
                            type="color"
                            id="<?= HtmlFilter::encode($code) ?>"
                            name="<?= HtmlFilter::encode($code) ?>"
                            value="<?= HtmlFilter::encode($value) ?>"
                            oninput="this.nextElementSibling.textContent = this.value"
                        >
                        <code style="font-size: 12px; color: #334155;"><?= HtmlFilter::encode($value) ?></code>
                    </div>
                <?php elseif ($meta['type'] === 'select'): ?>
                    <select id="<?= HtmlFilter::encode($code) ?>" name="<?= HtmlFilter::encode($code) ?>">
                        <?php foreach ($meta['options'] as $optVal => $optLabel): ?>
                            <option value="<?= HtmlFilter::encode((string) $optVal) ?>" <?= $value === (string) $optVal ? 'selected' : '' ?>>
                                <?= HtmlFilter::encode((string) $optLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </td>
        </tr>
        <?php
    endforeach;

    $bgImageValue = trim((string) Option::get($moduleId, 'ui_chat_bg_image', ''));
    ?>
    <tr>
        <td width="40%" class="adm-detail-content-cell-l" valign="top">
            <label for="ui_chat_bg_image">Задний фон чата (картинка, опционально):</label>
        </td>
        <td width="60%" class="adm-detail-content-cell-r">
            <div style="margin-bottom: 6px;">
                <input
                    type="text"
                    id="ui_chat_bg_image"
                    name="ui_chat_bg_image"
                    value="<?= HtmlFilter::encode($bgImageValue) ?>"
                    size="55"
                    placeholder="URL картинки или загрузите файл ниже"
                >
            </div>
            <div>
                <input type="file" name="ui_chat_bg_image_file" accept="image/*">
            </div>
            <?php if ($bgImageValue !== ''): ?>
                <div style="margin-top: 8px; display: flex; align-items: center; gap: 12px;">
                    <img src="<?= HtmlFilter::encode($bgImageValue) ?>" alt="" style="max-width: 140px; max-height: 70px; border-radius: 6px; border: 1px solid #cbd5e1; object-fit: cover;">
                    <label style="font-size: 12px; color: #b91c1c; cursor: pointer;">
                        <input type="checkbox" name="ui_chat_bg_image_del" value="Y"> Удалить картинку
                    </label>
                </div>
            <?php endif; ?>
        </td>
    </tr>
    <?php

    $tabControl->BeginNextTab();
    $extEnabled = Option::get($moduleId, 'external_integration_enabled', 'N') === 'Y';
    $extHandlerUrl = (string) Option::get($moduleId, 'external_handler_url', '');
    ?>
    <tr>
        <td colspan="2" style="padding: 12px 10px;">
            <div style="background: #f8fafc; border: 1px solid #d9e1ea; border-radius: 6px; padding: 14px; line-height: 1.55; font-size: 13px;">
                <div style="font-weight: 600; margin-bottom: 6px;">Передача данных во внешнюю систему (не только Битрикс24)</div>
                <div style="color: #475569;">
                    При отправке сообщения пользователем модуль отправит <code>POST</code> JSON на указанный <b>Handler URL</b> с полями:
                    <code>event</code>, <code>message</code> (<code>id</code>, <code>text</code>, <code>createdAt</code>),
                    <code>files</code> (<code>url</code>, <code>name</code>, <code>isImage</code>),
                    <code>user</code> (<code>id</code>, <code>origin_id</code>, <code>name</code>, <code>lastName</code>, <code>secondName</code>, <code>fullName</code>, <code>email</code>, <code>phone</code>, <code>login</code>),
                    <code>session</code> (<code>id</code>, <code>userId</code>).
                </div>
                <div style="color: #475569; margin-top: 6px;">
                    Чтобы вернуть ответ оператора обратно в чат на сайте, отправьте <code>POST</code> на:<br>
                    <code><?= HtmlFilter::encode($fullWebhookUrl) ?></code><br>
                    с параметрами <code>data[PARAMS][EXTERNAL_CHAT_ID]=site_user_&lt;ID&gt;</code>, <code>data[PARAMS][MESSAGE]=текст</code>, <code>data[USER][NAME]=Имя</code>.
                </div>
            </div>
        </td>
    </tr>
    <tr>
        <td width="40%" class="adm-detail-content-cell-l" valign="top">
            <label for="external_integration_enabled">Включить внешнюю интеграцию:</label>
        </td>
        <td width="60%" class="adm-detail-content-cell-r">
            <input
                type="checkbox"
                id="external_integration_enabled"
                name="external_integration_enabled"
                value="Y"
                <?= $extEnabled ? 'checked' : '' ?>
            >
        </td>
    </tr>
    <tr>
        <td width="40%" class="adm-detail-content-cell-l" valign="top">
            <label for="external_handler_url">URL handler внешней системы:</label>
        </td>
        <td width="60%" class="adm-detail-content-cell-r">
            <input
                type="text"
                id="external_handler_url"
                name="external_handler_url"
                value="<?= HtmlFilter::encode($extHandlerUrl) ?>"
                size="60"
                placeholder="https://your-service.ru/api/chat/handler"
            >
            <div style="margin-top: 4px; color: #666; font-size: 12px;">
                Адрес обработчика, куда будут передаваться все данные о пользователе, сессии, сообщении и файлах.
            </div>
        </td>
    </tr>
    <?php

    $tabControl->BeginNextTab();
    $Update = $request->getPost('save') ?? $request->getPost('Update');
    $Apply = $request->getPost('apply') ?? $request->getPost('Apply');
    require_once Application::getDocumentRoot() . '/bitrix/modules/main/admin/group_rights.php';

    $tabControl->Buttons([
        'disabled' => !$canWrite,
        'back_url' => (string) $request->get('back_url_settings'),
    ]);
    ?>
    <input
        type="submit"
        name="RestoreUiDefaults"
        value="Сбросить оформление"
        title="Сбросить цвета, фон и расположение виджета по умолчанию"
        onclick="return confirm('Сбросить настройки оформления и расположения виджета по умолчанию?');"
        <?= !$canWrite ? 'disabled' : '' ?>
        class="adm-btn"
    >
    <?php
    $tabControl->End();
    ?>
</form>
