<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Text\HtmlFilter;
use Bitrix\Main\Web\Json;

/** @var array $arResult */
$uid = HtmlFilter::encode($arResult['UID']);
$title = HtmlFilter::encode($arResult['CHAT_TITLE']);
$userName = HtmlFilter::encode((string) ($arResult['USER_INFO']['fullName'] ?? ''));
$placeholder = HtmlFilter::encode($arResult['PLACEHOLDER_TEXT']);
$greeting = HtmlFilter::encode((string) ($arResult['GREETING_MESSAGE'] ?? ''));
$ui = is_array($arResult['UI'] ?? null) ? $arResult['UI'] : [];
$needsGuestForm = !empty($arResult['NEEDS_GUEST_FORM']);
$primaryColor = HtmlFilter::encode((string) ($ui['primaryColor'] ?? '#2563eb'));
$headerBg = HtmlFilter::encode((string) ($ui['headerBg'] ?? '#ffffff'));
$headerText = HtmlFilter::encode((string) ($ui['headerText'] ?? '#0f172a'));
$chatBg = HtmlFilter::encode((string) ($ui['chatBg'] ?? '#eef2f6'));
$chatBgImage = trim((string) ($ui['chatBgImage'] ?? ''));
$inputBg = HtmlFilter::encode((string) ($ui['inputBg'] ?? '#ffffff'));
$inputText = HtmlFilter::encode((string) ($ui['inputText'] ?? '#0f172a'));
$styleVars = "--ls-sc-primary: {$primaryColor}; --ls-sc-header-bg: {$headerBg}; --ls-sc-header-text: {$headerText}; --ls-sc-chat-bg: {$chatBg}; --ls-sc-input-bg: {$inputBg}; --ls-sc-input-text: {$inputText};";
if ($chatBgImage !== '') {
    $styleVars .= " --ls-sc-chat-bg-image: url('" . HtmlFilter::encode($chatBgImage) . "');";
}
?>
<div class="ls-sc-dialog<?= $chatBgImage !== '' ? ' has-bg-image' : '' ?>" id="<?= $uid ?>" style="<?= $styleVars ?>">
    <div class="ls-sc-dialog__dropzone" data-role="dropzone">
        <div class="ls-sc-dialog__dropzone-box">Отпустите файлы или картинки, чтобы прикрепить</div>
    </div>
    <div class="ls-sc-dialog__header">
        <div class="ls-sc-dialog__title-wrap">
            <span class="ls-sc-dialog__status-dot"></span>
            <div>
                <div class="ls-sc-dialog__title"><?= $title ?></div>
                <div class="ls-sc-dialog__subtitle" data-role="subtitle">
                    <?= $needsGuestForm ? 'Заполните данные для начала диалога' : ('Вы вошли как ' . $userName) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="ls-sc-dialog__messages" data-role="messages">
        <?php if ($needsGuestForm): ?>
            <div class="ls-sc-dialog__guest-card" data-role="guest-card">
                <div class="ls-sc-dialog__guest-title">Представьтесь, чтобы начать диалог</div>
                <form class="ls-sc-dialog__guest-form" data-role="guest-form">
                    <div class="ls-sc-dialog__guest-field">
                        <label>ФИО</label>
                        <input type="text" name="fullName" data-role="guest-name" placeholder="Иван Иванов" required>
                    </div>
                    <div class="ls-sc-dialog__guest-field">
                        <label>Телефон</label>
                        <input type="tel" name="phone" data-role="guest-phone" placeholder="+7 (999) 123-45-67" required>
                    </div>
                    <button type="submit" class="ls-sc-dialog__guest-btn" data-role="guest-submit">Начать чат</button>
                </form>
            </div>
        <?php endif; ?>
        <?php if ($greeting !== ''): ?>
            <div class="ls-sc-msg ls-sc-msg--out">
                <div class="ls-sc-msg__author">Поддержка</div>
                <div class="ls-sc-msg__bubble"><?= $greeting ?></div>
            </div>
        <?php endif; ?>
        <?php foreach ($arResult['MESSAGES'] as $msg): ?>
            <?php
            $isIn = ($msg['direction'] ?? 'in') === 'in';
            $attachments = is_array($msg['attachments'] ?? null) ? $msg['attachments'] : [];
            $msgText = (string) ($msg['text'] ?? '');
            ?>
            <div class="ls-sc-msg <?= $isIn ? 'ls-sc-msg--in' : 'ls-sc-msg--out' ?>" data-msg-id="<?= (int) $msg['id'] ?>">
                <div class="ls-sc-msg__author"><?= HtmlFilter::encode((string) $msg['authorName']) ?></div>
                <div class="ls-sc-msg__bubble">
                    <?php if ($attachments !== []): ?>
                        <div class="ls-sc-msg__attachments">
                            <?php foreach ($attachments as $att): ?>
                                <?php
                                $attUrl = HtmlFilter::encode((string) ($att['url'] ?? ''));
                                $attName = HtmlFilter::encode((string) ($att['name'] ?? 'Файл'));
                                $isImg = !empty($att['isImage']);
                                ?>
                                <?php if ($isImg): ?>
                                    <a href="<?= $attUrl ?>" target="_blank" rel="noopener noreferrer" class="ls-sc-msg__img-link">
                                        <img src="<?= $attUrl ?>" alt="<?= $attName ?>" class="ls-sc-msg__img">
                                    </a>
                                <?php else: ?>
                                    <a href="<?= $attUrl ?>" target="_blank" rel="noopener noreferrer" class="ls-sc-msg__file">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                                        </svg>
                                        <span><?= $attName ?></span>
                                    </a>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($msgText !== ''): ?>
                        <div class="ls-sc-msg__text"><?= nl2br(HtmlFilter::encode($msgText)) ?></div>
                    <?php endif; ?>
                </div>
                <div class="ls-sc-msg__time"><?= HtmlFilter::encode((string) $msg['createdAt']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="ls-sc-dialog__error" data-role="error" style="display: none;"></div>

    <div class="ls-sc-dialog__composer-wrap" data-role="composer-wrap"<?= $needsGuestForm ? ' style="display: none;"' : '' ?>>
        <form class="ls-sc-dialog__composer" data-role="form">
            <div class="ls-sc-dialog__pending" data-role="pending" style="display: none;"></div>

            <textarea
                class="ls-sc-dialog__input"
                data-role="input"
                rows="2"
                placeholder="<?= $placeholder ?>"
            ></textarea>

            <div class="ls-sc-dialog__toolbar">
                <div class="ls-sc-dialog__tools-left">
                    <input
                        type="file"
                        multiple
                        accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip"
                        data-role="file-input"
                        style="display: none;"
                    >
                    <button
                        type="button"
                        class="ls-sc-dialog__icon-btn"
                        data-role="attach"
                        title="Прикрепить файл или картинку"
                        aria-label="Прикрепить файл"
                    >
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                        </svg>
                    </button>
                </div>

                <div class="ls-sc-dialog__tools-right">
                    <span class="ls-sc-dialog__divider"></span>
                    <button
                        type="submit"
                        class="ls-sc-dialog__send-icon"
                        data-role="submit"
                        title="Отправить"
                        aria-label="Отправить"
                    >
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
BX.ready(function () {
    if (window.LeadspaceServiceChatDialog) {
        new window.LeadspaceServiceChatDialog({
            rootId: <?= Json::encode($arResult['UID']) ?>,
            messages: <?= Json::encode($arResult['MESSAGES']) ?>,
            pollIntervalMs: <?= (int) $arResult['POLL_INTERVAL_MS'] ?>,
            needsGuestForm: <?= $needsGuestForm ? 'true' : 'false' ?>
        });
    }
});
</script>
