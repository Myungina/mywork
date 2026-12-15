<?php
/* 
 ** 메인비주얼 조회 (target : banner | product | promotion) 
 */
include('./_common.php');
include_once("./cm_adm_common.php");
header('Content-Type: application/json; char-set=UTF-8');

$type = $_POST['type'];
$target = $_POST['target'];
$stx = $_POST['stx'];
$cat_id = $_POST['cat_id'];

/* ===== 공통 검색 팝업 ===== */
if ($type == 'couponlist') { // 쿠폰 리스트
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

} else if ($type == 'leclist') { // 무료강의 리스트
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

} else if ($type == 'pdlist') { // 상품카드 연결상품 리스트
    $stx = trim($stx);
    $where = "WHERE it_type != 99 AND (it_id LIKE '%$stx%' OR it_name LIKE '%$stx%')";
    $rows = 10;
    $total_page = max(1, ceil(sql_fetch("SELECT COUNT(*) AS cnt FROM cm_lecture_item $where")['cnt'] / $rows));
    $page = min(max(1, (int)$_POST['page']), $total_page);
    $from = ($page - 1) * $rows;

    $pd_list = [];
    $sql = sql_query("SELECT it_id, it_name FROM cm_lecture_item $where ORDER BY CAST(it_id AS UNSIGNED) DESC LIMIT $from, $rows");
    while ($row = sql_fetch_array($sql)) {
        $pd_list[] = $row;
    }
    echo json_encode(['list' => $pd_list, 'page' => $page, 'total_page' => $total_page], JSON_UNESCAPED_UNICODE);
    exit;

} else if ($type == 'pdinfo') { // 상품카드 글쓰기 연결상품 가격/할인/뱃지 정보
    include_once "./skin_visual_lib.php";
    echo json_encode(skin_visual_item_price($stx), JSON_UNESCAPED_UNICODE);
    exit;

} else if ($type == 'bn_naming_set') { // 배너 탭 목록
    $sql = sql_query("SELECT idx, `order`, subject FROM skin_visual_tab WHERE cat_id = '$cat_id' ORDER BY `order` ASC");
    while ($row = sql_fetch_array($sql)) {
        $bn_tab_list[] = $row;
    }
    echo json_encode($bn_tab_list, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ===== 배너 ===== */
if ($target == 'banner') {
    if ($type == 'preview') { // 미리보기
        $sql = sql_query("SELECT big_title, mid_title, big_title_bk, mid_title_bk, btn_txt, conn_img, bn_type FROM skin_visual_banner WHERE idx = '$stx'");
        while ($row = sql_fetch_array($sql)) {
            $preview[] = $row;
        }
        echo json_encode($preview, JSON_UNESCAPED_UNICODE);
        exit;

    } else if ($type == 'banner_order') { // 순서지정 목록
        $parent_idx = $_POST['parents_idx'];
        $nowDate = date("Y-m-d [H:m]"); // 현재 시각
        // 타입B는 탭 구분 없음, 빈값은 A타입 (main_visual.php 목록 조건과 동일)
        $type_sql = $_POST['bn_type'] == 'B' ? "bn_type = 'B'" : "parent_idx = '$parent_idx' AND IFNULL(bn_type, '') != 'B'";
        $bn_sql = sql_query(
            "SELECT idx, `order`, subject, bn_type,
            DATE_FORMAT(s_date,'%Y-%m-%d [%H:%i]') AS s_date,
            DATE_FORMAT(e_date,'%Y-%m-%d [%H:%i]') AS e_date
            FROM skin_visual_banner
            WHERE $type_sql AND cat_id = '$cat_id'
            AND (
                ((s_date < now() AND e_date > now()) OR (s_date < now() AND e_date IS NULL))  /*진행중*/
                OR ((s_date > now() AND e_date > now()) OR s_date > now() AND e_date IS NULL)   /*예정*/
            )
            ORDER BY `order` ASC");
        while ($row = sql_fetch_array($bn_sql)) {
            if (($row['s_date'] < $nowDate && $row['e_date'] > $nowDate) || ($row['s_date'] < $nowDate && $row['e_date'] == '')) {
                $row['status'] = '진행중';
            } else if (($row['s_date'] > $nowDate && $row['e_date'] > $nowDate) || ($row['s_date'] > $nowDate && $row['e_date'] == '')) {
                $row['status'] = '진행예정';
            } else {
                $row['status'] = '진행종료';
            }
            $bn_list[] = $row;
        }
        echo json_encode($bn_list, JSON_UNESCAPED_UNICODE);
        exit;
    }

/* ===== 상품카드 ===== */
} else if ($target == 'product') {
    if ($type == 'preview') { // 미리보기 : 연결 상품 정보 가져오기
        include_once "./skin_visual_lib.php";
        $idx = (int)$stx;
        $pd = sql_fetch("SELECT pd_type, pd_name, pd_subment, pd_tag, pd_tag_bg, pd_it_id FROM skin_visual_product WHERE idx = $idx");
        if ($pd) {
            $pd['item'] = skin_visual_item_price($pd['pd_it_id']);
        }
        echo json_encode($pd, JSON_UNESCAPED_UNICODE);
        exit;

    } else if ($type == 'banner_order') { // 순서지정 목록 
        $list = [];
        $pd_type = $_POST['pd_type'] == 'cta' ? 'cta' : 'basic'; 
        $sql = sql_query("SELECT idx, pd_order, pd_type, pd_name,
                            CASE WHEN s_date > now() THEN '진행예정' ELSE '진행중' END AS status
                          FROM skin_visual_product
                          WHERE cat_id = '$cat_id' AND pd_type = '$pd_type' AND (e_date IS NULL OR e_date > now())
                          ORDER BY pd_order ASC, idx DESC");
        while ($row = sql_fetch_array($sql)) {
            $list[] = $row;
        }
        echo json_encode($list, JSON_UNESCAPED_UNICODE);
        exit;
    }

/* ===== 프로모션 ===== */
} else if ($target == 'promotion') {
    if ($type == 'preview') { // 미리보기
        $idx = (int)$stx;
        echo json_encode(sql_fetch("SELECT bn_title, conn_img FROM skin_visual_promotion WHERE idx = $idx"), JSON_UNESCAPED_UNICODE);
        exit;

    } else if ($type == 'banner_order') { // 순서지정 목록
        $list = [];
        $bn_site = $_POST['bn_site'] == 'right' ? 'right' : 'left';
        $sql = sql_query(
            "SELECT idx, bn_order, bn_title,
                CASE WHEN s_date > now() THEN '진행예정' ELSE '진행중' END AS status
                FROM skin_visual_promotion
                WHERE cat_id = '$cat_id' AND bn_site = '$bn_site'
                AND (e_date IS NULL OR e_date > now())
                ORDER BY bn_order ASC");
        while ($row = sql_fetch_array($sql)) {
            $list[] = $row;
        }
        echo json_encode($list, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
