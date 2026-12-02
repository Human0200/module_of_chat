<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Application;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Text\HtmlFilter;

$request = Application::getInstance()->getContext()->getRequest();
?>
<form action="<?= HtmlFilter::encode($request->getRequestUri()) ?>">
    <?= bitrix_sessid_post() ?>
    <input type="hidden" name="lang" value="<?= LANGUAGE_ID ?>">
    <input type="hidden" name="id" value="leadspace.servicechat">
    <input type="hidden" name="uninstall" value="Y">
    <input type="hidden" name="step" value="2">
    <?php
    CAdminMessage::showMessage(Loc::getMessage('MOD_UNINST_WARN'))
    ?>
    <p><?= Loc::getMessage('MOD_UNINST_SAVE') ?></p>
    <p>
        <input type="checkbox" name="save_data_sql" id="save_data_sql" value="Y">
        <label for="save_data_sql">
            <?= Loc::getMessage('LEADSPACE_SERVICECHAT_SAVE_SQL_DATA') ?>
        </label>
    </p>
    <p>
        <input type="checkbox" name="save_options" id="save_options" value="Y">
        <label for="save_options">
            <?= Loc::getMessage('LEADSPACE_SERVICECHAT_SAVE_OPTIONS') ?>
        </label>
    </p>
    <input type="submit" name="inst" value="<?= Loc::getMessage('MOD_UNINST_DEL') ?>">
</form>

