<?php
/* 
 ** 메인비주얼 순서/탭 수정 (target : banner | product | promotion) 
 */
include('./_common.php');
include_once("./cm_adm_common.php");
header('Content-Type: application/json');

$type = $_POST['type'];
$target = $_POST['target'];

if ($type == 'tab_order_create') { // 배너 탭 순서, 제목
    foreach ((array)$_POST['sendData'] as $row) {
        $idx = (int)$row['idx'];
        $order = (int)$row['order'];
        $subject = $row['subject'];

        if ($idx) {
            $sql = "UPDATE skin_visual_tab SET
                        `order` = $order,
                        `subject` = '$subject',
                        update_id = '{$member['mb_name']}',
                        update_datetime = now()
                    WHERE idx = $idx";
        } else {
            $sql = "INSERT INTO skin_visual_tab SET
                        `order` = $order,
                        `subject` = '$subject',
                        cat_id = '$cat_id',
                        create_id = '{$member['mb_name']}',
                        create_datetime = now()";
        }
        sql_query($sql);
    }
    echo json_encode(['result' => 'success']);
    exit;

} else if ($type == 'banner_order_create' && $target == 'banner') { // 배너 순서 
    $type_sql = $_POST['bn_type'] == 'B' ? "bn_type = 'B'" : "IFNULL(bn_type, '') != 'B'";
    foreach ((array)$_POST['sendData'] as $row) {
        $idx = (int)$row['idx'];
        $order = (int)$row['order'];
        if ($idx) {
            sql_query("UPDATE skin_visual_banner SET `order` = $order WHERE idx = $idx AND $type_sql");
        }
    }
    echo json_encode(['result' => 'success']);
    exit;

} else if ($type == 'banner_order_create' && $target == 'product') { // 상품카드 순서
    foreach ((array)$_POST['sendData'] as $row) {
        $idx = (int)$row['idx'];
        $order = (int)$row['pd_order'];
        if ($idx) {
            sql_query("UPDATE skin_visual_product SET pd_order = $order WHERE idx = $idx");
        }
    }
    echo json_encode(['result' => 'success']);
    exit;

} else if ($type == 'banner_order_create' && $target == 'promotion') { // 프로모션 순서
    foreach ((array)$_POST['sendData'] as $row) {
        $idx = (int)$row['idx'];
        $order = (int)$row['bn_order'];
        if ($idx) {
            sql_query("UPDATE skin_visual_promotion SET bn_order = $order WHERE idx = $idx");
        }
    }
    echo json_encode(['result' => 'success']);
    exit;
}
