<?
if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();

/*
 * Ïîäêëþ÷àåì api ìîäóëÿ
 * */
use Bitrix\Main\Loader;
use \Bitrix\Main\Localization\Loc;

Loc::loadLanguageFile(__FILE__);

global $USER;

if(Loader::includeModule("soobwa.comments")){
    /*
     * Óäàëèòü
     * */
    if(htmlspecialchars($_REQUEST['DELETE_COMMENT']) == 'Y' and $USER->IsAdmin()){
        $GLOBALS['APPLICATION']->RestartBuffer();

        \Soobwa\Comments\Api::statusDel(htmlspecialchars($_REQUEST['DELETE_COMMENT_ID']), true);
        echo json_encode(array('SEND'=>'Y', 'RESULT' => 'DELETE'));

        die();
    }

    /*
     * Îïðóâèì
     * */
    if(htmlspecialchars($_REQUEST['ACTIVE_COMMENT']) == 'Y' and $USER->IsAdmin()){
        $GLOBALS['APPLICATION']->RestartBuffer();

        \Soobwa\Comments\Api::statusActive(htmlspecialchars($_REQUEST['ACTIVE_COMMENT_ID']), true);
        echo json_encode(array('SEND'=>'Y', 'RESULT' => 'ACTIVE'));

        die();
    }

    /*
     * Ïðîâåðêà íà äîáîâëåíèå êîììåíòàðèÿ
     * */
    if(htmlspecialchars($_REQUEST['ADD_COMMENT']) == 'Y') {
        /*
         * TODO: ñäåëàòü îáðàáîòêó äîáîâëåíèÿ êîììåíòàðèÿ
         * */

        $GLOBALS['APPLICATION']->RestartBuffer();

        /*
         * Îïðåäåëÿåì ACTIVE
         * */
        if(htmlspecialchars($arParams['MODERATION']) == 'Y'){
            $valActive = false;
        }else{
            $valActive = true;
        }

        /*
         * Ôîðìèðîâàíèå ìàññèâ äëÿ äîáîâëåíèÿ êîììåíòàðèÿ
         * */
        $arFields = array(
            'ID_CHAT' => htmlspecialchars($_REQUEST['ID_COMMENTS']),
            'ACTIVE' => $valActive,
            'ID_USER' => htmlspecialchars($_REQUEST['ID_USER']),
            'DATA' => getdate()[0],
            'TEXT' => htmlspecialchars($_REQUEST['TEXT']),
            'DELETE' => false,
        );
        $_REQUEST['addResult'] = \Soobwa\Comments\Api::addElement($arFields);

        if(is_array(htmlspecialchars($_REQUEST['addResult']))){
            echo json_encode(array('SEND'=>'N', 'ERRORS' => htmlspecialchars($_REQUEST['addResult']), 'RESULT' => htmlspecialchars($_REQUEST)));
        }else{
            echo json_encode(array('SEND'=>'Y', 'RESULT' => htmlspecialchars($_REQUEST)));
        }

        die();

    }else{
        /*
         * TODO: ñäåëàòü êåø!
         * */

        /*
         * Ôèëüòð
         * */
        $filterParam =array(
            'ID_CHAT' => $arParams['ID_CHAT'],
            '!DELETE' => '1'
        );

        /*
         * Ïåðåìåííûå
         * */
        $arResult = array();
        $arResult['USERS'] = array();
        $arResult['ITEMS'] = array();

        /*
         * Ïðîâåðêà ÿâëÿåòñÿ ëè ïîëüçîâàòåëü àäìíèñòðàòîðîì
         * */
        if ($USER->IsAdmin()){
            $arResult['USER']['IS_ADMIN'] = 'Y';
        }else{
            $arResult['USER']['IS_ADMIN'] = 'N';
            $filterParam = array_merge($filterParam, array('ACTIVE' => '1'));
        }

        /*
         * Ïðîâåðêà çàðåãèñòðèðîâàí ÷åëîâåê èëè íåò, äîáîâëåíèå ID ïîëüçîâàòåëÿ
         * */
        if($USER->IsAuthorized()){
            $arResult['USER']['IS_AUTHORIZED'] = 'Y';

            /*
             * Ïîëó÷àåì ID ïîëüçîâàòåëÿ
             * */
            $arResult['USER']['ID'] = $USER->GetID();
        }else{
            $arResult['USER']['IS_AUTHORIZED'] = 'N';

            /*
             * Ïðèñâàèâàåì ID ïîëüçîâàòåëÿ
             * */
            $arResult['USER']['ID'] = 0;
        }

        /*
         * ID ãðóïïû ñîîáùåíèé
         * */
        $arResult['ID_COMMENTS'] = $arParams['ID_CHAT'];

        /*
         * Êîëëè÷åñòâî êîìåíòàðèåâ
         * */
        $arResult['COUNT_MASSAGE'] = \Soobwa\Comments\Api::getCount($filterParam);

        /*
         * Êîëëè÷åñòâî ñòðàííèö
         * */
        $arResult['COUNT_PAGES'] = ceil($arResult['COUNT_MASSAGE'] / $arParams['COUNT']);

        /*
         * Ñîáèðàåì âñå êîììåíòàðèè
         * */

        /*
         * Ïàãèíàöèÿ
         * */
        $offset = 0;

        if(htmlspecialchars($_REQUEST['GET_COMMENT']) == 'Y'){
            if(htmlspecialchars($_REQUEST['PAGEN']) > 1){
                $offset = $arParams['COUNT'] * (htmlspecialchars($_REQUEST['PAGEN']) - 1);
            }
        }

        $result = \Soobwa\Comments\Api::getList(array('ID', 'ID_CHAT', 'ACTIVE', 'ID_USER', 'DATA', 'TEXT'), $filterParam, array('ID'=>'DESC'), $arParams['COUNT'], $offset);
        while ($res = $result->fetch()) {
            /*
             * Ïîëó÷àåì äàòó
             * */
            $res['FORMAT_DATA'] = date('d.m.Y', $res['DATA']);
            /*
             * Ïåðåâîäèì àêòèâíîñòü â ïîíÿòíûé âèä (Y/N)
             * */
            if($res['ACTIVE'] == '1'){
                $res['ACTIVE'] = 'Y';
            }else{
                $res['ACTIVE'] = 'N';
            }
            /*
             * Ñáîð ïîëüçîâàòåëåé
             * */
            $arResult['USERS'][$res['ID_USER']]= $res['ID_USER'];

            /*
             * íå ïîêàçûâàåì åñëè íå àäìèí íå àêòèâíûå ýëåìåíòû
             * */
            if($USER->IsAdmin()){
                $arResult['ITEMS'][] = $res;
            }else{
                if($res['ACTIVE'] == 'Y'){
                    $arResult['ITEMS'][] = $res;
                }
            }
            //$arResult['ITEMS'][] = $res;
        }
        /*
         * Ïîëó÷àåì äàííûå î ïîëüçîâàòåëÿõ
         * */
        foreach ($arResult['USERS'] as $keyUser => $valUser){
            $arResult['USERS'][$keyUser] = CUser::GetByID($valUser)->Fetch();
        }
    }
}else{
    echo Loc::getMessage("SOOBWA_COMMENTS_COMPONENT_ERROR_NO_MODULE");
}

$this->IncludeComponentTemplate();
?>
