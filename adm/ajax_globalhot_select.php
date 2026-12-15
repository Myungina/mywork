<?php
include('./_common.php');
include_once("./cm_adm_common.php");
include_once($_SERVER["DOCUMENT_ROOT"] . "/lib/cdn_upload.class.php");
header('Content-Type: application/json; charset=UTF-8');

$g4 = $GLOBALS['g4'];
$type = $_POST['type'];
$cp_id = $_POST['cp_id'];
$stx = $_POST['stx'];
$parent_idx = $_POST['parents_idx'];
$cat_id = $_POST['cat_id'];
$nowDate = date("Y-m-d [H:m]"); // 현재 시각

if ($type == 'couponlist') { // 쿠폰
    //쿠폰 리스트
    $sql = "SELECT * FROM cm_shop_coupon";
    if ($stx) {
        if (is_array($stx)) {
            $in = "'" . implode("','", array_map('trim', $stx)) . "'";
            $sql .= " WHERE cp_id IN ($in) OR cp_name IN ($in)";
        } else {
            $stx = trim($stx);
            $sql .= " WHERE cp_name LIKE '%$stx%' OR cp_id = '$stx'";
        }
    }
    $sql .= " ORDER BY cp_id DESC";

    $sql = sql_query($sql);

    while ($row = sql_fetch_array($sql)) {
        if ($row['cp_price_type'] == 0) {
            $row['cp_price'] = number_format($row['cp_price']) . '원';
        } else {
            $row['cp_price'] = number_format($row['cp_price']) . '%';
        }
        $coupon_list[] = $row;
    }

    echo json_encode($coupon_list, JSON_UNESCAPED_UNICODE);
    exit;

}
//무료 상품   
 if ($type == 'leclist') { 

    $sql = "SELECT it_id, it_name FROM cm_lecture_item WHERE it_type = 99 ";
    if (is_array($stx)) {
        $in = "'" . implode("','", array_map('trim', $stx)) . "'";
        $sql .= " AND (it_id IN ($in) OR it_name IN ($in))";
    } else {
        $stx = trim($stx);
        $sql .= " AND (it_id LIKE '%$stx%' OR it_name LIKE '%$stx%')";
    }
    $sql .= " ORDER BY CAST(it_id AS UNSIGNED) DESC;"; 
    $sql = sql_query($sql);

    while ($row = sql_fetch_array($sql)) {
        $gift_list[] = $row;
    }
    echo json_encode($gift_list, JSON_UNESCAPED_UNICODE);
    exit;
}
// 미리보기
if ($type == 'preview') { 
    $idx = (int)$stx;
    $preview = [];
    $sql = sql_query("SELECT * FROM skin_global_hot WHERE idx = $idx");
    while ($row = sql_fetch_array($sql)) {
        $preview[] = $row;
    }
    echo json_encode($preview, JSON_UNESCAPED_UNICODE);
    exit;
}

// 순서지정 리스트 (진행중/진행예정만)
if ($type == 'hot_order') { 
    if ($_POST['device'] == 'mobile') {
        $tab = (int)$_POST['tab'];
        $where = "device_type IN ('mo','all') AND tab_type = $tab";
        $ord_col = 'mo_order';
    } else {
        $where = "device_type IN ('pc','all')";
        $ord_col = 'pc_order';
    }
    $hot_sql = sql_query("
        SELECT idx, title, title_m, tab_type, start_date, end_date, is_visible, `$ord_col` AS `order`,
            IF(start_date > now(), '진행예정', '진행중') AS status
        FROM skin_global_hot
        WHERE $where AND (end_date > now() OR end_date IS NULL)
        ORDER BY `$ord_col` ASC, create_datetime ASC, idx ASC");
    $hot_list = [];
    while ($row = sql_fetch_array($hot_sql)) {
        $hot_list[] = $row;
    }
    echo json_encode($hot_list, JSON_UNESCAPED_UNICODE);
    exit;
}
