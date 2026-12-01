<?

namespace Soobwa\Comments;

use \Soobwa\Comments\CommentsTable;

class Api
{
    /*
     * Äîáîâëåíèå ýëåìåíòà
     *
     * @arParams - ïðèíèìàåò ìàññèâ ñ ïàðàìåòðàìè êîììåíòàðèÿ
     *
     * @return
     * */
    public static function addElement($arParams){
        $result = CommentsTable::add($arParams);
        if($result->isSuccess()){
            $id = $result->getId();
            return $id;
        }else{
            $error = $result->getErrorMessages();
            return $error;
        }
    }
    /*
     * Êîëëè÷åñòâî ýëåìåíòîâ â òàáëèöå
     *
     * @param array $filter - ïàðàìåòðû ôèëüòðà
     * @param array $order - ïàðàìåòðû ñîðòèðîâêè
     * @param array $limit - ëèìèò
     * @param array $offset - ñìåùåíèå
     *
     * @return int - êîëëè÷åñòâî ñòðîê â âûáîðêå
     * */
    public static function getCount($filter = array(), $order = array('ID'=>'ASC'), $limit = 0, $offset = 0){
        $arList = array();
        $select = array('ID');
        $result = CommentsTable::getList(
            array(
                'select' => $select,
                'filter' => $filter,
                'order' => $order,
                'limit' => $limit,
                'offset' => $offset
            )
        );
        while ($res = $result->fetch()) {
            $arList[] = $res;
        }

        return count($arList);
    }
    /*
     * Îáíîâëåíèå ýëåìåíòà
     *
     * @param int $id - id ñîîáùåíèÿ
     * @param array $arParams - ìàññèâ ñ òåì ÷òî íóæíî èçìåíèòü
     *
     * @return
     * */
    public static function updElement($id, $arParams){
        $result = CommentsTable::update($id, $arParams);

        return $result;
    }
    /*
     * Óäàëåíèå ýëåìåíòà
     *
     * @param int $arParams - id çàïèñè êîòîðóþ íóæíî óäàëèòü
     *
     * */
    public static function delElement($arParams){
        $result = CommentsTable::delete($arParams);
        return  $result;
    }
    /*
     * Âîçâðàøàåò ñïèñîê ýëåìåíòîâ â òàáëèöå
     *
     * @param array $filter - ïàðàìåòðû ôèëüòðà
     * @param array $order - ïàðàìåòðû ñîðòèðîâêè
     * @param array $limit - ëèìèò
     * @param array $offset - ñìåùåíèå
     *
     *
     * @return array() - âûáîðêà
     * */
    public static function getList($select = array(), $filter = array(), $order = array('ID'=>'ASC'), $limit = 0, $offset = 0){
        $result = CommentsTable::getList(
            array(
                'select' => $select,
                'filter' => $filter,
                'order' => $order,
                'limit' => $limit,
                'offset' => $offset
            )
        );
        return $result;
    }

    /*
     * Èçìåíèòü ñòàòóñ óäàëåííî äëÿ ñîîáùåíèÿ
     *
     * @param int $id - èä êîììåíòàðèÿ
     * @param bool $valParams - ïàðàìåòðû (true/false)
     *
     * @return array()
     * */
    public static function statusDel($id, $valParams){
        $arFieldsUPD = array(
            'DELETE' => $valParams,
        );
        $result = self::updElement($id, $arFieldsUPD);

        return  $result;
    }

    /*
     * Èçìåíèòü ñòàòóñ àêòèâíîñòè äëÿ ñîîáùåíèÿ
     * @param int $id - èä êîììåíòàðèÿ
     * @param bool $valParams - ïàðàìåòðû (true/false)
     *
     * @return array()
     * */
    public static function statusActive($id, $valParams){
        $arFieldsUPD = array(
            'ACTIVE' => $valParams,
        );
        $result = self::updElement($id, $arFieldsUPD);

        return  $result;
    }

}
?>