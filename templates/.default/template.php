<? if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die(); ?>


<div id="widget-filter" class="filter-wrap" style="display: none;">
    <? $APPLICATION->IncludeComponent(
        'bitrix:main.ui.filter',
        '',
        [
            'FILTER_ID' => $arResult['FILTER_ID'],
            'GRID_ID' => $arResult['FILTER_ID'],
            'FILTER' => isset($arResult['FILTER_FIELDS']) ? $arResult['FILTER_FIELDS'] : array(),
            'ENABLE_LIVE_SEARCH' => true,
            'ENABLE_LABEL' => true,
        ]
    );
    ?>

<div class="widgetselectbutton">
Выбрать виджеты
</div>

<a href="/crm/start/export/" target="_blank" class="downloadexcel">
    Скачать Excel
</a>

<div class="widgetselect">
<div class="widgetselectdata">
    <?


    foreach ($arResult['WIDGETS_VISIBILE_LIST'] as $id => $widgetVisibiltyItem){
    ?>
	<label><input type="checkbox" class="showwidgetflag" value="<?=$id?>" <?=$widgetVisibiltyItem["SHOW"]?"checked":""?>> <?=$widgetVisibiltyItem["TITLE"]?></label>
  <?}?>
  </div>
  <div class="widgetvisibilitysend"> Применить</div>

</div>
</div>

<? if ($arResult['WIDGETS']) {
    function drawWidget($arWidget, $visibleLimit, $type,$widgetId=false, $sortOptions=[])
    {
        if (!$arWidget['TITLE']) {
            return;
        }
        switch ($type) {
            case 'FIN_RES_MOP':
                ?>
                <div class="widget-tile">
                <div class="widget-title"><?=$arWidget['TITLE']?></div>
                <div class="widget-title-container">
                    <div class="widget-sum-value"><?=$arWidget['SUM_VALUE']?></div>
                    <?if ($arWidget["QUARTER_SUM"]) {
                        ?>
                        <div class="quarter-container">
                        <?
                        foreach ($arWidget["QUARTER_SUM"] as $quarter=>$quartersum){
                        ?>
                    <div class="quarter-info"><div><?="$quarter квартал" ?></div><div> <?=CurrencyFormat($quartersum,"RUB");?></div></div>
                    <?}?>
                      </div>
                    <?}
                    ?>

                    </div>
                    <?

                    $sortType="";
                    if ($sortOptions && $arWidget["ITEMS"]){?>
                    <div class="sort-panel"><?foreach ($sortOptions as $sortoption) {?>
                        <span class="sort-option <?=$sortoption["set"]?"selected ".($sortoption["sorttype"]==="desc"?"down":"up"):"";?>  " data-sort="<?=$sortoption["sortData"];?>" data-id="<?=$widgetId?>"><?=$sortoption["title"]?></span>

                        <?
                    if ($sortoption["set"]) $sortType=$sortoption["sorttype"];
                    }?>
                        </div>
                        <?}?>

                    <div class="widget-list" id="widget_data_<?=$widgetId?>" data-sort-type="<?=$sortType?>">
                        <?
                        $itemsCount = 0;
                        foreach ($arWidget['ITEMS'] as $listItem) {
                            $dataAttr='data-result="'.floatval(str_replace("&nbsp;","",$listItem['VALUE_FLOAT'])).'" data-plan="'.floatval(str_replace("&nbsp;","",$listItem['PLAN_FLOAT'])).'" data-oklad="'.floatval(str_replace("&nbsp;","",$listItem['OKLAD_FLOAT'])).'" data-percent="'.floatval(str_replace("&nbsp;","",$listItem['PERCENT_FLOAT'])).'"';
                            if ($itemsCount >= $visibleLimit) {
                                ?><div class="widget-list-item wli-plan-oklad slide-toggle" style="display:none;" <?=$dataAttr?>><?
                            } else {
                                ?>
                                <div class="widget-list-item wli-plan-oklad" <?=$dataAttr?>>
                                <?
                            }
                            ?>
                                <div class="wli-row">
                                    <div class="wli-name"><?=$listItem['NAME']?></div>
                                    <div class="wli-value"><?=$listItem['VALUE']?></div>
                                </div>
                                <div class="wli-line">
                                    <div class="wli-filled" style="width:<?=$listItem['PERCENT_VALUE']?>%;"></div>
                                </div>
                                <?
                                if ($listItem['PLAN'] || $listItem['OKLAD']) {
                                    ?>
                                    <div class="wli-row wli-plan-oklad-shell">
                                        <?
                                        if ($listItem['PLAN']) {
                                            ?>
                                            <div class="wli-plan-oklad-item">
                                                <span class="wli-plan-oklad-name">План:</span>
                                                <span class="wli-plan-oklad-value"><?=$listItem['PLAN']?></span>
                                            </div>
                                            <?
                                        }
                                        if ($listItem['OKLAD']) {
                                            ?>
                                            <div class="wli-plan-oklad-item oklad">
                                                <span class="wli-plan-oklad-name">Оклад:</span>
                                                <span class="wli-plan-oklad-value"><?=$listItem['OKLAD']?></span>
                                            </div>
                                            <?
                                        }
                                        ?>
                                    </div>
                                    <?
                                }
                                ?>
                            </div>
                            <?
                            $itemsCount++;
                        }
                        ?>
                    </div>
                    <?
                    if ($itemsCount > $visibleLimit) {
                        ?><div class="widgets-list-show-btn" data-shown="N">Показать все</div><?
                    }
                    ?>
                </div>
                <?
                break;
            case 'INVOICES_MOP':
                ?>
                <div class="widget-tile">
                    <div class="widget-title"><?=$arWidget['TITLE']?></div>
                    <div class="widget-sum-value"><?=$arWidget['SUM_VALUE']?></div>
                    <div class="widget-list">
                        <?
                        $itemsCount = 0;
                        foreach ($arWidget['ITEMS'] as $listItem) {
                            if ($itemsCount >= $visibleLimit) {
                                ?><div class="widget-list-item slide-toggle" style="display:none;"><?
                            } else {
                                ?>
                                <div class="widget-list-item">
                                <?
                            }
                            ?>
                                <div class="wli-row">
                                    <div class="wli-name"><?=$listItem['NAME']?></div>
                                    <div class="wli-value"><?=$listItem['VALUE']?></div>
                                </div>
                                <div class="wli-line">
                                    <div class="wli-filled" style="width:<?=$listItem['PERCENT_VALUE']?>%;"></div>
                                </div>
                            </div>
                            <?
                            $itemsCount++;
                        }
                        ?>
                    </div>
                    <div class="widget-average">
                        <span>Среднее значение</span>
                        <span class="widget-average-value"><?=$arWidget['AVERAGE_VALUE']?></span>
                    </div>
                    <?
                    if ($itemsCount > $visibleLimit) {
                        ?><div class="widgets-list-show-btn" data-shown="N">Показать все</div><?
                    }
                    ?>
                </div>
                <?
                break;
            default:
                ?>
                <div class="widget-tile">
                    <div class="widget-title"><?=$arWidget['TITLE']?></div>
                    <div class="widget-title-container">
                    <div class="widget-sum-value"><?=$arWidget['SUM_VALUE']?></div>
                    <?if ($arWidget["QUARTER_SUM"]) {
                        ?>
                        <div class="quarter-container">
                        <?
                        foreach ($arWidget["QUARTER_SUM"] as $quarter=>$quartersum){
                        ?>
                    <div class="quarter-info"><div><?="$quarter квартал";?></div><div> <?=CurrencyFormat($quartersum,"RUB");?></div></div>
                    <?}?>
                     </div>
                    <?}?>
                   </div>
                    <div class="widget-list">
                        <?
                        $itemsCount = 0;
                        foreach ($arWidget['ITEMS'] as $listItem) {
                            if ($itemsCount >= $visibleLimit) {
                                ?><div class="widget-list-item slide-toggle" style="display:none;"><?
                            } else {
                                ?>
                                <div class="widget-list-item">
                                <?
                            }
                            ?>
                                <div class="wli-row">
                                    <div class="wli-name"><?=$listItem['NAME']?></div>
                                    <div class="wli-value"><?=$listItem['VALUE']?></div>
                                </div>
                                <div class="wli-line">
                                    <div class="wli-filled" style="width:<?=$listItem['PERCENT_VALUE']?>%;"></div>
                                </div>
                            </div>
                            <?
                            $itemsCount++;
                        }
                        ?>
                    </div>
                    <?
                    if ($itemsCount > $visibleLimit) {
                        ?><div class="widgets-list-show-btn" data-shown="N">Показать все</div><?
                    }
                    ?>
                </div>
                <?
                break;
        }
    }
    $visibleLimit = 12;
    $widGetId=0;
    foreach ($arResult['WIDGET_TYPES'] as $widgetType) {
        if (empty($arResult['WIDGETS'][$widgetType]))
            continue;

        switch ($widgetType) {
            case 'GENERAL':
                // общий блок виджетов
                ?>
                <div class="widgets-grid">
                    <?
                    foreach ($arResult['WIDGETS'][$widgetType] as $arWidget) {
                        $widGetId++;
                        drawWidget($arWidget, $visibleLimit, 'DEFAULT');
                    }
                    ?>
                </div>
                <?
                break;
            case 'QUARTER':
                // блок квартальных виджетов
                ?>
                <div class="widgets-grid">
                    <?
                    foreach ($arResult['WIDGETS'][$widgetType] as $arWidget) {
                        $widGetId++;
                        switch ($arWidget['CODE']) {
                            case 'FIN_RES_MOP':
                                drawWidget($arWidget, $visibleLimit, 'FIN_RES_MOP',$arWidget["ID"],$arWidget["SORTYPES"]??false);
                                break;
                            case 'INVOICES_QUANTITY_MOP':
                                drawWidget($arWidget, $visibleLimit, 'INVOICES_MOP');
                                break;
                            case 'INVOICES_SUM_MOP':
                                drawWidget($arWidget, $visibleLimit, 'INVOICES_MOP');
                                break;
                            default:
                                drawWidget($arWidget, $visibleLimit, 'DEFAULT');
                                break;
                        }
                    }
                    ?>
                </div>
                <?
                break;
            default:
                ?>
                <div class="widgets-grid">
                    <?
                    foreach ($arResult['WIDGETS'][$widgetType] as $arWidget) {
                        drawWidget($arWidget, $visibleLimit, 'DEFAULT');
                    }
                    ?>
                </div>
                <?
                break;
        }
    }
} else {
    ?>
    <div class="widgets-no-result">По указанному запросу результатов не найдено</div>
    <?
}?>