<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Application;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Text\HtmlFilter;

CAdminMessage::showNote(Loc::getMessage('MOD_INST_OK'));
$request = Application::getInstance()->getContext()->getRequest();
?>
<form action="<?= HtmlFilter::encode($request->getRequestUri()) ?>">
    <?= bitrix_sessid_post() ?>
    <div>
        <input type="hidden" name="lang" value="<?= LANGUAGE_ID ?>">
        <input type="submit" name="" value="<?= Loc::getMessage('MOD_BACK') ?>">
    </div>
</form>
