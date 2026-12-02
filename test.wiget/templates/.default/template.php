<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Web\Json;

/** @var array $arResult */
$widgetUrl = (string) ($arResult['WIDGET_URL'] ?? '');
if ($widgetUrl === '') {
    return;
}
?>
<?php if (!empty($arResult['USER_DATA'])): ?>
<script>
    window.addEventListener('onBitrixLiveChat', function (event) {
        var widget = event.detail.widget;
        widget.setUserRegisterData(<?= Json::encode($arResult['USER_DATA']) ?>);
    });
</script>
<?php endif; ?>
<script>
    (function(w,d,u){
        var s=d.createElement('script');s.async=true;s.src=u+'?'+(Date.now()/60000|0);
        var h=d.getElementsByTagName('script')[0];h.parentNode.insertBefore(s,h);
    })(window,document,<?= Json::encode($widgetUrl) ?>);
</script>
