<?php

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Entity;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

class BitWidgets extends \CBitrixComponent
{
    public static $sortTypes = [
        ["title" => "результат", "set" => true, "sorttype" => "desc", "sortData" => "result"],
        ["title" => "план", "set" => false, "sortData" => "plan"],
        ["title" => "оклад", "set" => false, "sortData" => "oklad"],
        ["title" => "% выполнения", "set" => false, "sortData" => "percent"]
    ];
    public static $showZeroResult = true;
    public static $showZeroResultAvailableIds = [];
    protected static $isRop = [];

    public function executeComponent()
    {
        try {
            $this->arResult['WIDGETS_VISIBILE'] = $this->getWiggetsVisibility();
            $this->fillSaleDepartmentUsers();
            $this->fillTelemarketingUsers();
            $this->fillTenderUsers();
            $this->fillAvailableUsersIds();
            $this->initFilter();
            $this->getWidgetsInfo();
            $this->includeComponentTemplate();
        } catch (\Exception $e) {
            ShowError($e->getMessage());
        }
    }

    //строим список из виджетов изполняем видимость
    function checkVisiblity($id, $title)
    {
        if (count($this->arResult['WIDGETS_VISIBILE']) > 0) {
            $visbilty = !in_array($id, $this->arResult['WIDGETS_VISIBILE']);
        } else $visbilty = true;
        $this->arResult['WIDGETS_VISIBILE_LIST'][$id]["SHOW"] = $visbilty;
        $this->arResult['WIDGETS_VISIBILE_LIST'][$id]["TITLE"] = $title;

        return $visbilty;
    }

    protected function getWiggetsVisibility()
    {
        global $USER;

        if ($USER->IsAuthorized()) {

            $rsUser = \CUser::GetByID($USER->GetID());
            $arUser = $rsUser->Fetch();
            if (trim($arUser['UF_WIDGETS_VISIBILITY'])) return explode(",", $arUser['UF_WIDGETS_VISIBILITY']);
        }
        return [];
    }

    protected function initFilter()
    {
        $this->arResult['FILTER_ID'] = 'widgets_filter';
        $this->arResult['FILTER_FIELDS'] = [];

        $items = [
            'DATE' => 'Период',
            'TASK_NAME' => 'Название задачи',
        ];

        $this->arResult['FILTER_FIELDS']['DATE'] = [
            'name' => 'Период',
            'id' => 'DATE',
            'default' => \Bitrix\Main\UI\Filter\DateType::CURRENT_MONTH,
            'type' => 'date',
        ];

        $this->arResult['FILTER_FIELDS']['TASK_NAME'] = [
            'id' => 'TASK_NAME',
            'name' => 'Название задачи',
            'type' => 'string',
        ];

        $this->arResult['FILTER_FIELDS']['CALL_DURATION'] = [
            'id' => 'CALL_DURATION',
            'name' => 'Длительность звонка от (в секундах)',
            'type' => 'string',
        ];

        $managers = [];
        foreach ($this->arResult['AVAILABLE_USERS_IDS'] as $managerId) {
            if (
                mb_stripos($this->arResult['SALE_DEP_USERS_NAMES'][$managerId], 'test') !== false
                || mb_stripos($this->arResult['SALE_DEP_USERS_NAMES'][$managerId], 'тест') !== false
                || !$this->arResult['SALE_DEP_USERS_ACTIVITY'][$managerId]
            ) {
                continue;
            }
            $managers[$managerId] = $this->arResult['SALE_DEP_USERS_NAMES'][$managerId];
        }
        $this->arResult['FILTER_FIELDS']['ACTIVE_DEALS'] = [
            'name' => 'Менеджеры',
            'id' => 'MANAGERS',
            'type' => 'list',
            'default' => true,
            'items' => $managers,
            'params' => [
                'multiple' => 'Y',
            ],
        ];

        $arDepartment = $this->getDepartmentsFilterData();
        $this->arResult['FILTER_FIELDS']['DEPARTMENT'] = [
            'name' => 'Подразделение',
            'id' => 'DEPARTMENT',
            'type' => 'list',
            'default' => true,
            'params' => array(
                "multiple" => "Y",
            ),
            'items' => $arDepartment,
        ];
    }

    public function getDepartmentsFilterData()
    {
        $parentDepId = 4; // Департамент продаж
        $filter = [
            'SECTION_ID' => $parentDepId,
        ];

        $res = \CIBlockSection::GetList(
            ['NAME' => 'ASC'],
            $filter
        );

        $arData = [];
        while ($ar = $res->fetch()) {
            $arData[$ar['ID']] = $ar['NAME'];
        }
        return $arData;
    }

    protected function prepareFilter()
    {
        $arFilter = [];
        if ($this->arResult['FILTER_ID']) {
            $filterOptions = new \Bitrix\Main\UI\Filter\Options($this->arResult['FILTER_ID']);
            $filterFields = $filterOptions->getFilter();
            $preparedFilterFields = $filterOptions->getFilterLogic($this->arResult['FILTER_FIELDS']);

            foreach ($preparedFilterFields as $key => $value) {
                if (!empty($value) || (is_string($value) && strlen($value) > 0)) {
                    //$key = str_replace('>UF', '>=UF', $key);
                    //$key = str_replace('<UF', '<=UF', $key);
                    $arFilter[$key] = $value;
                }
            }
        }

        if (!$arFilter['>=DATE']) {
            $arFilter['>=DATE'] = date('d.m.Y') . ' 00:00:00';
        }

        if (trim($arFilter['TASK_NAME'])) {
            $arFilter['TASK_NAME'] = trim($arFilter['TASK_NAME']);
        }

        if (trim($arFilter['CALL_DURATION'])) {
            $arFilter['>=CALL_DURATION'] = trim($arFilter['CALL_DURATION']);
        }

        $arFilter['CHECK_PERMISSIONS'] = 'Y';

        if ($arFilter['SORT']) {
            $sort = [str_replace('=', '', $arFilter['SORT']) => 'ASC'];
        } else {
            $sort = ['ID' => 'ASC'];
        }
        unset($arFilter['SORT']);

        if ($arFilter["MANAGERS"]) {
            $this->arResult['AVAILABLE_USERS_IDS'] = array_map('intval', $arFilter["MANAGERS"]);
            unset($arFilter["MANAGERS"]);
        }

        if ($arFilter["DEPARTMENT"]) {
            if (is_array($arFilter["DEPARTMENT"])) {
                $departmentUsers = [];
                foreach ($arFilter["DEPARTMENT"] as $departmentId) {
                    $departmentUsersList = $this->getDepartmentUser($departmentId);
                    $departmentUsers = array_merge($departmentUsers, $departmentUsersList);
                }
            } else {
                $departmentUsers = $this->getDepartmentUser(intval($arFilter["DEPARTMENT"]));
            }

            $this->arResult['AVAILABLE_USERS_IDS'] = array_intersect($this->arResult['AVAILABLE_USERS_IDS'], $departmentUsers);
            unset($arFilter["DEPARTMENT"]);
        }

        if (!$this->arResult['AVAILABLE_USERS_IDS']) {
            $this->arResult['AVAILABLE_USERS_IDS'] = [0];
        }

        return [
            'SORT' => $sort,
            'FILTER' => $arFilter,
        ];
    }

    public function getDepartmentUser($depId)
    {
        $by = "last_name";
        $order = "desc";
        $filter = [
            'UF_DEPARTMENT' => $depId,
        ];
        $params = [
            'SELECT' => [
                'ID',
            ],
        ];

        $res = \CUser::GetList(
            $by,
            $order,
            $filter,
            $params
        );
        $arUser = [];
        while ($row = $res->fetch()) {
            $arUser[] = $row['ID'];
        }

        return $arUser;

    }

    protected function getWidgetsInfo()
    {
        CModule::IncludeModule("crm");
        CModule::IncludeModule("voximplant");

        $arFilter = $this->prepareFilter();
        if (!$arFilter) return false;

        // блоки виджетов для отображения в шаблоне template.php
        $this->arResult['WIDGET_TYPES'] = [
            'GENERAL',// общий блок
            'QUARTER'// квартальная информация
        ];

        self::$showZeroResult = self::isCurDayInFilerRange($arFilter["FILTER"]['>=DATE'], $arFilter["FILTER"]['<=DATE']);

        //задачи
        if ($this->checkVisiblity('TASKS', "Закрытые задачи")) {
            $this->getWidgetInfo_Tasks($arFilter);//Закрытые задачи за период к которым у пользователя есть доступ на чтение
        }

        //звонки
        if ($this->checkVisiblity('OUT_CALLS', "Исходящие звонки")) {
            $this->getWidgetInfo_Calls($arFilter, $this->arResult['SALE_DEP_USERS_IDS']); //Исходящие звонки за указанный период. Сотрудники: ОП1,ОП2,ОП3, Телемаркетинг
        }
        //сделки
        if ($this->checkVisiblity('NEW_DEALS', "Новые сделки")) {
            $this->getWidgetInfo_NewDeals($arFilter);//Созданные сделки. Группировка по создателю. Кол-во
        }
        if ($this->checkVisiblity('FINAL_INVOICE_DEAL_UQT', 'Переход в статус "Согласование КП" (группировка по создателю)')) {//U-создатель,Q-Кол-во,T-Телемаркетинг
            $this->getWidgetInfo_StatusDeals($arFilter, 'CREATED_BY_ID', 'FINAL_INVOICE', 'Согласование КП', $this->arResult['SALE_DEP_USERS_IDS']);//переход в статус "Согласование КП". Группировка по создателю. Кол-во. Сотрудники: ОП1,ОП2,ОП3, Телемаркетинг
        }

        if ($this->checkVisiblity('FINAL_INVOICE_DEAL_UPT', 'Переход в статус "Согласование КП" (группировка по создателю)')) {//U-создатель,P-стоимость,T-Телемаркетинг
            $this->getWidgetInfo_StatusDeals($arFilter, 'CREATED_BY_ID', 'FINAL_INVOICE', 'Согласование КП', $this->arResult['SALE_DEP_USERS_IDS'], true);//переход в статус "Согласование КП". Группировка по создателю. Стоимость. Сотрудники: ОП1,ОП2,ОП3, Телемаркетинг
        }
        if ($this->checkVisiblity('BILL_DEAL_UQT', 'Переход в статус "Счет/договор" (группировка по создателю)')) {//U-создатель,Q-Кол-во,T-Телемаркетинг
            $this->getWidgetInfo_StatusDeals($arFilter, 'CREATED_BY_ID', 'UC_7UG3YJ', 'Счет/договор', $this->arResult['SALE_DEP_USERS_IDS']);//переход в статус "Счет/договор". Группировка по создателю. Кол-во. Сотрудники: ОП1,ОП2,ОП3, Телемаркетинг
        }
        if ($this->checkVisiblity('BILL_DEAL_UPT', 'Переход в статус "Счет/договор" (группировка по создателю)')) {//U-создатель,P-стоимость,T-Телемаркетинг
            $this->getWidgetInfo_StatusDeals($arFilter, 'CREATED_BY_ID', 'UC_7UG3YJ', 'Счет/договор', $this->arResult['SALE_DEP_USERS_IDS'], true);//переход в статус "Счет/договор". Группировка по создателю. Стоимость. Сотрудники: ОП1,ОП2,ОП3, Телемаркетинг
        }
        if ($this->checkVisiblity('FINAL_INVOICE_DEAL_RQT', 'Переход в статус "Согласование КП" (группировка по ответсвенному)')) {//R-создатель,Q-Кол-во,T-Телемаркетинг
            $this->getWidgetInfo_StatusDeals($arFilter, 'ASSIGNED_BY_ID', 'FINAL_INVOICE', 'Согласование КП', array_diff($this->arResult['SALE_DEP_USERS_IDS'], $this->arResult['SALE_TELEMARKETING_USERS_IDS'], $this->arResult['SALE_TENDER_USERS_IDS']));//переход в статус "Согласование КП". Группировка по ответственному. Кол-во. Сотрудники: ОП1,ОП2,ОП3
        }
        if ($this->checkVisiblity('FINAL_INVOICE_DEAL_RQTO', 'Переход в статус "Согласование КП" (группировка по ответсвенному)')) {//R-создатель,Q-Кол-во,T-Телемаркетинг.O-oportunitysum
            $this->getWidgetInfo_StatusDeals($arFilter, 'ASSIGNED_BY_ID', 'FINAL_INVOICE', 'Согласование КП', array_diff($this->arResult['SALE_DEP_USERS_IDS'], $this->arResult['SALE_TELEMARKETING_USERS_IDS'], $this->arResult['SALE_TENDER_USERS_IDS']), true);//переход в статус "Согласование КП". Группировка по ответственному. Кол-во. Сотрудники: ОП1,ОП2,ОП3
        }
        if ($this->checkVisiblity('BILL_DEAL_RQT', 'Переход в статус "Счет/договор" (группировка по ответсвенному)')) {
            $this->getWidgetInfo_StatusDeals($arFilter, 'ASSIGNED_BY_ID', 'UC_7UG3YJ', 'Счет/договор', array_diff($this->arResult['SALE_DEP_USERS_IDS'], $this->arResult['SALE_TELEMARKETING_USERS_IDS'], $this->arResult['SALE_TENDER_USERS_IDS']));
        }
        if ($this->checkVisiblity('BILL_DEAL_RQTO', 'Переход в статус "Счет/договор" (группировка по ответсвенному)')) {
            $this->getWidgetInfo_StatusDeals($arFilter, 'ASSIGNED_BY_ID', 'UC_7UG3YJ', 'Счет/договор', array_diff($this->arResult['SALE_DEP_USERS_IDS'], $this->arResult['SALE_TELEMARKETING_USERS_IDS'], $this->arResult['SALE_TENDER_USERS_IDS']), true);
        }
        //письма
        if ($this->checkVisiblity('INCOMMING_MAIL_M', 'Входящие письма')) {
            $this->getWidgetInfo_Emails($arFilter, 'INCOMING', array_diff($this->arResult['SALE_DEP_USERS_IDS'], $this->arResult['SALE_TELEMARKETING_USERS_IDS'], $this->arResult['SALE_TENDER_USERS_IDS']));//Входящие письма за указанный период. Сотрудники: ОП1,ОП2,ОП3
        }
        if ($this->checkVisiblity('OUTGOUING_MAIL_M', 'Исходящие письма')) {
            $this->getWidgetInfo_Emails($arFilter, 'OUTGOING', array_diff($this->arResult['SALE_DEP_USERS_IDS'], $this->arResult['SALE_TELEMARKETING_USERS_IDS'], $this->arResult['SALE_TENDER_USERS_IDS']));//Исходящие письма за указанный период. Сотрудники: ОП1,ОП2,ОП3
        }

        // квартальная информация. Фин.рез.
        if ($this->checkVisiblity('FINANCE_RESULTS_MOP', 'Административный результат МОП')) {
            $this->getWidgetInfo_FinResMOP($arFilter, array_diff($this->arResult['SALE_DEP_USERS_IDS'], $this->arResult['SALE_TELEMARKETING_USERS_IDS'], $this->arResult['SALE_TENDER_USERS_IDS']));//Административный результат МОП. Сотрудники: ОП1,ОП2,ОП3
        }
        if ($this->checkVisiblity('PROFIT_MOP', 'Прибыль МОП (100/100)')) {
            $this->getWidgetInfo_ProfitMOP($arFilter, array_diff($this->arResult['SALE_DEP_USERS_IDS'], $this->arResult['SALE_TELEMARKETING_USERS_IDS'], $this->arResult['SALE_TENDER_USERS_IDS']));//Прибыль МОП (100/100). Сотрудники: ОП1,ОП2,ОП3
        }
        if ($this->checkVisiblity('ISSUED_INVOICES', 'Выставленные счета')) {
            // 1 виджет - кол-во выставленных счетов
            $this->getWidgetInfo_IssuedInvoices($arFilter, 'QUANTITY', array_diff($this->arResult['SALE_DEP_USERS_IDS'], $this->arResult['SALE_TELEMARKETING_USERS_IDS'], $this->arResult['SALE_TENDER_USERS_IDS']));//Количество выставленных счетов. Сотрудники: ОП1,ОП2,ОП3

            // 2 виджет - сумма выставленных счетов
            $this->getWidgetInfo_IssuedInvoices($arFilter, 'SUM', array_diff($this->arResult['SALE_DEP_USERS_IDS'], $this->arResult['SALE_TELEMARKETING_USERS_IDS'], $this->arResult['SALE_TENDER_USERS_IDS']));//Сумма выставленных счетов. Сотрудники: ОП1,ОП2,ОП3
        }
    }

    //Закрытые задачи за период к которым у пользователя есть доступ на чтение
    protected function getWidgetInfo_Tasks($arFilter)
    {
        //только для ознакомления
    }

    private function applyZeroData($dataArrays, $userIds = false)
    {
        self::$showZeroResultAvailableIds = [];
        if (self::$showZeroResult) {
            foreach ($dataArrays as &$dataArray) {
                //находим ключи, которых не хватает
                $userIds = $userIds ? $userIds : $this->arResult['AVAILABLE_USERS_IDS'];
                $activeUserIds = [];
                if ($userIds) {
                    $rsUsers = \CUser::GetList(($by = "LAST_NAME"), ($order = "ASC"), [
                        'ID' => implode('|', $userIds),
                        'ACTIVE' => 'Y',
                    ]);
                    while ($arUser = $rsUsers->fetch()) {
                        if (!self::isRop($arUser['ID'])) {
                            $activeUserIds[] = $arUser['ID'];
                        }
                    }
                }
                self::$showZeroResultAvailableIds = $activeUserIds;

                $dataArray = $dataArray ?? [];
                $keysToAdd = array_diff($activeUserIds, array_keys($dataArray));
                //добавляем в массив по ссылке нулевые значения
                foreach ($keysToAdd as $keyToAdd) {
                    $dataArray[$keyToAdd] = 0;
                }
            }
        }
    }

    protected function getWidgetInfo_StatusDeals($arFilter, $groupBYField, $statusId, $statusName, $usersIds, $byOpportunitySum = false)
    {
        //только для ознакомления
    }

    //Исходящие звонки за указанный период
    protected function getWidgetInfo_Calls($arFilter, $usersIds)
    {
        //только для ознакомления
    }

    //Входящие/исходящие письма за указанный период
    protected function getWidgetInfo_Emails($arFilter, $direction, $usersIds)
    {
        //только для ознакомления
    }

    protected function getWidgetInfo_NewDeals($arFilter)
    {
        //только для ознакомления
    }


    protected static function isYearPeriod($arFilter)
    {
        return (substr(trim($arFilter['FILTER']['>=DATE']), 0, 5) === '01.01')
            && (substr(trim($arFilter['FILTER']['<=DATE']), 0, 5) === '31.12');
    }

    protected function getWidgetInfo_FinResMOP($arFilter, $usersIds, $order = []): void
    {
        //только для ознакомления
    }

    public static function sortBy($item1, $item2)
    {
        $sortType = $_SESSION["WIDGETS_SORT"]["FIN_RES_MOP"]["SORTTYPE"] === "asc" ? 1 : -1;
        $sortField = strtoupper($_SESSION["WIDGETS_SORT"]["FIN_RES_MOP"]["SORTBY"]) . "_FLOAT";
        if ($item1[$sortField] == $item2[$sortField]) {
            return 0;
        }

        return ($item1[$sortField] < $item2[$sortField]) ? -1 * $sortType : $sortType;
    }

    public static function prepareSort()
    {
        foreach (self::$sortTypes as &$sortType) {
            if ($sortType["sortData"] === $_SESSION["WIDGETS_SORT"]["FIN_RES_MOP"]["SORTBY"]) {
                $sortType["sorttype"] = $_SESSION["WIDGETS_SORT"]["FIN_RES_MOP"]["SORTTYPE"];
                $sortType["set"] = true;
            } else {
                unset($sortType["sorttype"]);
                unset($sortType["set"]);
            }
        }
    }

    protected function getWidgetInfo_ProfitMOP($arFilter, $usersIds): void
    {
        //только для ознакомления
    }

    protected function getWidgetInfo_IssuedInvoices($arFilter, $widgetType, $usersIds)
    {
        //только для ознакомления
    }

    //возвращает id и ФИО сотрудников отделов: ОП1, ОП2, ОП3, Телемаркетинг
    protected function fillSaleDepartmentUsers()
    {
        \CModule::IncludeModule('iblock');

        $arSection = \CIBlockSection::GetByID(\SB\Defines::MAIN_SALE_DEPARTMENT_ID)->fetch();
        $obSections = \CIBlockSection::GetList(
            ['LEFT_MARGIN' => 'ASC'],
            [
                'IBLOCK_ID' => \SB\Defines::IBLOCK_ID__DEPARTMENT,
                '>=LEFT_MARGIN' => $arSection['LEFT_MARGIN'],
                '<=RIGHT_MARGIN' => $arSection['RIGHT_MARGIN'],
            ],
            false,
            ['ID', 'NAME']
        );
        $departmentsIds = [];
        $departmentsNames = [];
        while ($elSections = $obSections->Fetch()) {
            $departmentsIds[] = $elSections['ID'];
            $departmentsNames[$elSections['ID']] = $elSections['NAME'];
        }
        $this->arResult['SALE_DEP_NAMES'] = $departmentsNames;

        $rsUsers = \CUser::GetList(
            ($by = "ID"),
            ($order = "ASC"),
            [
                //'ACTIVE' => 'Y',
                'UF_DEPARTMENT' => $departmentsIds
            ],
            [
                "SELECT" => ['UF_DEPARTMENT']
            ]
        );
        $this->arResult['SALE_DEP_USERS_IDS'] = [];
        $this->arResult['SALE_DEP_USERS_ACTIVITY'] = [];
        $this->arResult['SALE_DEP_USERS_DEPARTMENT_ID'] = [];
        while ($arUser = $rsUsers->fetch()) {
            $this->arResult['SALE_DEP_USERS_IDS'][] = $arUser['ID'];
            $this->arResult['SALE_DEP_USERS_NAMES'][$arUser['ID']] = ($arUser['LAST_NAME'] ? $arUser['LAST_NAME'] . ' ' : '') . $arUser['NAME'] . ($arUser['SECOND_NAME'] ? ' ' . $arUser['SECOND_NAME'] : '');
            $this->arResult['SALE_DEP_USERS_ACTIVITY'][$arUser['ID']] = $arUser['ACTIVE'] == 'Y';
            $this->arResult['SALE_DEP_DEPARTMENT_ID'][$arUser['ID']] = $arUser['UF_DEPARTMENT'];
        }
    }

    //возвращает id и ФИО сотрудников отделов: ОП1, ОП2, ОП3, Телемаркетинг
    protected function fillAvailableUsersIds()
    {
        global $USER;
        \CModule::IncludeModule('iblock');
        $this->arResult['AVAILABLE_USERS_IDS'] = [];

        $departmentId = \SB\Defines::MAIN_SALE_DEPARTMENT_ID;
        if (!$USER->IsAdmin() && !\SB\Users::isFromExtendedWidgetRightsGroup()) {
            if (\SB\Users::isDepartmentHead($USER->GetID())) {
                $obSections = \CIBlockSection::GetList(
                    ['DEPTH_LEVEL' => 'ASC', 'LEFT_MARGIN' => 'ASC'],
                    [
                        'IBLOCK_ID' => \SB\Defines::IBLOCK_ID__DEPARTMENT,
                        '=UF_HEAD' => $USER->GetID(),
                    ],
                    false,
                    ['ID', 'NAME', 'UF_HEAD']
                );
                if ($elSections = $obSections->Fetch()) {
                    $departmentId = $elSections['ID'];
                }
            } else {
                $this->arResult['AVAILABLE_USERS_IDS'][] = $USER->GetID();
                return;
            }
        }

        $arSection = \CIBlockSection::GetByID($departmentId)->fetch();
        $obSections = \CIBlockSection::GetList(
            ['LEFT_MARGIN' => 'ASC'],
            [
                'IBLOCK_ID' => \SB\Defines::IBLOCK_ID__DEPARTMENT,
                '>=LEFT_MARGIN' => $arSection['LEFT_MARGIN'],
                '<=RIGHT_MARGIN' => $arSection['RIGHT_MARGIN'],
            ],
            false,
            ['ID', 'NAME']
        );
        $departmentsIds = [];
        while ($elSections = $obSections->Fetch()) {
            $departmentsIds[] = $elSections['ID'];
        }

        $rsUsers = \CUser::GetList(($by = "LAST_NAME"), ($order = "ASC"), [
            //'ACTIVE' => 'Y',
            'UF_DEPARTMENT' => $departmentsIds
        ]);

        while ($arUser = $rsUsers->fetch()) {
            $this->arResult['AVAILABLE_USERS_IDS'][] = $arUser['ID'];
        }
    }

    //возвращает id и ФИО сотрудников отдела "Телемаркетинг"
    protected function fillTelemarketingUsers()
    {
        \CModule::IncludeModule('iblock');

        $arSection = \CIBlockSection::GetByID(\SB\Defines::TELEMARKETING_SALE_DEPARTMENT_ID)->fetch();
        $obSections = \CIBlockSection::GetList(
            ['LEFT_MARGIN' => 'ASC'],
            [
                'IBLOCK_ID' => \SB\Defines::IBLOCK_ID__DEPARTMENT,
                '>=LEFT_MARGIN' => $arSection['LEFT_MARGIN'],
                '<=RIGHT_MARGIN' => $arSection['RIGHT_MARGIN'],
            ],
            false,
            ['ID', 'NAME']
        );
        $departmentsIds = [\SB\Defines::MAIN_SALE_DEPARTMENT_ID];
        while ($elSections = $obSections->Fetch()) {
            $departmentsIds[] = $elSections['ID'];
        }

        $rsUsers = \CUser::GetList(($by = "ID"), ($order = "ASC"), [
            //'ACTIVE' => 'Y',
            'UF_DEPARTMENT' => $departmentsIds
        ]);
        $this->arResult['SALE_TELEMARKETING_USERS_IDS'] = [];
        while ($arUser = $rsUsers->fetch()) {
            $this->arResult['SALE_TELEMARKETING_USERS_IDS'][] = $arUser['ID'];
            $this->arResult['SALE_DEP_USERS_NAMES'][$arUser['ID']] = ($arUser['LAST_NAME'] ? $arUser['LAST_NAME'] . ' ' : '') . $arUser['NAME'] . ($arUser['SECOND_NAME'] ? ' ' . $arUser['SECOND_NAME'] : '');
            $this->arResult['SALE_DEP_USERS_ACTIVITY'][$arUser['ID']] = $arUser['ACTIVE'] == 'Y';
        }
    }

    //возвращает id и ФИО сотрудников отдела "ендрный отдел"
    protected function fillTenderUsers()
    {
        \CModule::IncludeModule('iblock');

        $arSection = \CIBlockSection::GetByID(\SB\Defines::TENDER_SALE_DEPARTMENT_ID)->fetch();
        $obSections = \CIBlockSection::GetList(
            ['LEFT_MARGIN' => 'ASC'],
            [
                'IBLOCK_ID' => \SB\Defines::IBLOCK_ID__DEPARTMENT,
                '>=LEFT_MARGIN' => $arSection['LEFT_MARGIN'],
                '<=RIGHT_MARGIN' => $arSection['RIGHT_MARGIN'],
            ],
            false,
            ['ID', 'NAME']
        );
        $departmentsIds = [\SB\Defines::MAIN_SALE_DEPARTMENT_ID];
        while ($elSections = $obSections->Fetch()) {
            $departmentsIds[] = $elSections['ID'];
        }

        $rsUsers = \CUser::GetList(($by = "ID"), ($order = "ASC"), [
            //'ACTIVE' => 'Y',
            'UF_DEPARTMENT' => $departmentsIds
        ]);
        $this->arResult['SALE_TENDER_USERS_IDS'] = [];
        while ($arUser = $rsUsers->fetch()) {
            $this->arResult['SALE_TENDER_USERS_IDS'][] = $arUser['ID'];
            $this->arResult['SALE_DEP_USERS_NAMES'][$arUser['ID']] = ($arUser['LAST_NAME'] ? $arUser['LAST_NAME'] . ' ' : '') . $arUser['NAME'] . ($arUser['SECOND_NAME'] ? ' ' . $arUser['SECOND_NAME'] : '');
            $this->arResult['SALE_DEP_USERS_ACTIVITY'][$arUser['ID']] = $arUser['ACTIVE'] == 'Y';
        }
    }

    protected function getLeadsIdsToUsers($dateFrom, $dateTo, $usersIds)
    {
        $leadsFilter = [];
        if ($dateFrom) $leadsFilter['>=DATE_CREATE'] = $dateFrom;
        if ($dateTo) $leadsFilter['<=DATE_CREATE'] = $dateTo;
        $leadsFilter['CREATED_BY_ID'] = $usersIds;
        $leadsFilter['CHECK_PERMISSIONS'] = 'N';

        $leadsIds = [];
        $dbres = \CCrmLead::GetList(
            ['ID' => 'ASC'],
            $leadsFilter,
            [
                'ID',
                'CREATED_BY',
            ]
        );
        while ($arLead = $dbres->Fetch()) {
            $leadsIds[$arLead['ID']] = $arLead['CREATED_BY'];
        }

        return $leadsIds;
    }

    protected function getLeadsUsersIds($leadsIds)
    {
        $leadsFilter = [];
        $leadsFilter['ID'] = $leadsIds;
        $leadsFilter['CHECK_PERMISSIONS'] = 'N';

        $leadsIds = [];
        $dbres = \CCrmLead::GetList(
            ['ID' => 'ASC'],
            $leadsFilter,
            [
                'ID',
                'CREATED_BY',
            ]
        );
        while ($arLead = $dbres->Fetch()) {
            $leadsIds[$arLead['ID']] = $arLead['CREATED_BY'];
        }

        return $leadsIds;
    }

    protected function secToStr($secs)
    {
        $res = '';

        $hours = floor($secs / 3600);
        $secs = $secs % 3600;

        $minutes = ceil($secs / 60);
        if ($minutes == 60) {
            $hours++;
            $minutes = 0;
        }

        if ($hours) $res .= $hours . 'ч ';
        if ($minutes) {
            $res .= ($hours ? ' ' : '') . $minutes . 'мин ';
        }

        if (!$res) {
            $res = '0 мин ';
        }

        return trim($res);
    }

    protected function getQuarterDates($dateFrom = null)
    {
        if (!$dateFrom) $dateFrom = time();
        if (is_numeric($dateFrom)) {
            $dateFrom_timestamp = $dateFrom;
        } else {
            $dateFrom_timestamp = strtotime($dateFrom);
        }

        // определяем квартал и начальный и конечный месяц квартала
        $month = date('n', $dateFrom_timestamp);
        $year = date('Y', $dateFrom_timestamp);
        $quarter_num = 0;
        if ($month <= 3) {
            $quarter_num = 1;
            $monthName_start = 'january';
            $monthName_end = 'march';
        } elseif ($month <= 6) {
            $quarter_num = 2;
            $monthName_start = 'april';
            $monthName_end = 'june';
        } elseif ($month <= 9) {
            $quarter_num = 3;
            $monthName_start = 'july';
            $monthName_end = 'september';
        } else {
            $quarter_num = 4;
            $monthName_start = 'october';
            $monthName_end = 'december';
        }

        $wordsMap = [
            'january' => 'Январь',
            'march' => 'Март',
            'april' => 'Апрель',
            'june' => 'Июнь',
            'july' => 'Июль',
            'september' => 'Сентябрь',
            'october' => 'Октябрь',
            'december' => 'Декабрь',
        ];

        $ibQuartersInfo = $this->getIBlockQuarterInfo();
        $QUARTER_NAME = $wordsMap[$monthName_start] . ' - ' . $wordsMap[$monthName_end];
        return [
            'DATE_FROM' => date('d.m.Y', strtotime('first day of ' . $monthName_start . ' ' . $year)),
            'DATE_TO' => date('d.m.Y', strtotime('last day of ' . $monthName_end . ' ' . $year)),
            'QUARTER_NAME' => $QUARTER_NAME,
            'QUARTER_NUMBER' => $quarter_num,
            'YEAR' => $year,
            'IBLOCK_QUARTER_ID' => array_search($QUARTER_NAME, $ibQuartersInfo),
        ];
    }

    protected function getIBlockQuarterInfo(): array
    {
        Loader::includeModule('iblock');

        $ibRes = \CIBlockElement::GetList(['ID' => 'ASC'], ['IBLOCK_ID' => \SB\Defines::IBLOCK_ID_QUARTERS], false, false, ['IBLOCK_ID', 'ID', 'NAME']);
        $items = [];
        while ($item = $ibRes->fetch()) {
            $items[$item['ID']] = $item['NAME'];
        }
        return $items;
    }

    protected static function getQuarterNum($date)
    {
        return ceil(intval(date("m", strtotime($date))) / 3);
    }

    protected static function isCurDayInFilerRange($startPeriod, $endPeriod)
    {
        return
            (!$startPeriod || strtotime($startPeriod) < time())
            && (!$endPeriod || strtotime($endPeriod) > time());
    }

    protected static function isRop($userId)
    {
        $userId = intval($userId);
        if (!array_key_exists($userId, self::$isRop)) {
            self::$isRop[$userId] = \SB\Users::isDepartmentHead($userId);
        }
        return self::$isRop[$userId];
    }
}
