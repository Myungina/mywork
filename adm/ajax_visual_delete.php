<?php
/* 
 ** 메인비주얼 삭제 (target : banner | product | promotion) 
*/

include('./_common.php');
include_once("./cm_adm_common.php");
header('Content-Type: application/json; char-set=UTF-8');

$tables = [
    'banner' => 'skin_visual_banner',
    'product' => 'skin_visual_product',
    'promotion' => 'skin_visual_promotion',
];
$table = $tables[$_POST['target']];
$idx = (int)$_POST['stx'];

if ($_POST['type'] == 'get_delete' && $table && $idx) {
    sql_query("DELETE FROM $table WHERE idx = $idx");
    echo json_encode(sql_affected_rows());
    exit;
}
echo json_encode(0);
