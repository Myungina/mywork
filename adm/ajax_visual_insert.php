<?php
/* 
 ** 메인비주얼 등록/수정 (target : banner | product | promotion) 
 ** 이미지업로드 
*/
include('./_common.php');
include_once("./cm_adm_common.php");
include_once($_SERVER["DOCUMENT_ROOT"] . "/lib/cdn_upload.class.php");

$target = $_POST['target'];
$write_idx = (int)$write_idx;
$is_modify = $write_type == "modify" && $write_idx;
$s_date = $s_date . ":00";
$e_date = trim($e_date) === '' ? 'NULL' : "'" . $e_date . ":00'";
$link_target = $link_target == '_self' ? '_self' : '_blank';

/* 이미지 업로드 : 업로드된 파일명 반환, 파일 없으면 '' */
function visual_upload_img()
{
    $tmp_file = $_FILES['conn_img']['tmp_name'][0];
    $filename = $_FILES['conn_img']['name'][0];
    if (!$filename) return '';

    $err = $_FILES['conn_img']['error'][0];
    if ($err == 1) {
        alert("'{$filename}' 파일의 용량이 서버에 설정(" . ini_get('upload_max_filesize') . ")된 값보다 크므로 업로드 할 수 없습니다.");
    } else if ($err != 0 || !is_uploaded_file($tmp_file)) {
        alert("'{$filename}' 파일이 정상적으로 업로드 되지 않았습니다.");
    }

    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
        alert("허용되지 않는 파일 형식입니다. (jpg, jpeg, png, gif만 가능)");
    }

    $cdn_dir = $_SERVER['DOCUMENT_ROOT'] . "/data/cm/skin_visual_bn";
    if (!is_dir($cdn_dir)) {
        @mkdir($cdn_dir, 0707);
        @chmod($cdn_dir, 0707);
    }

    $chars_array = array_merge(range(0, 9), range('a', 'z'), range('A', 'Z'));
    shuffle($chars_array);
    $conn_img = date("ymd_his") . '_' . substr(implode("", $chars_array), 0, 8) . "." . $ext;
    $dest_file = "$cdn_dir/$conn_img";

    if (!move_uploaded_file($tmp_file, $dest_file)) {
        alert("파일 업로드 오류");
    }
    chmod($dest_file, 0606);

    $cdn = new CDNUploader();
    $cdn->Connect(true);
    $ret = json_decode($cdn->ForwardCDN($dest_file), true);
    if ($ret["status"] != "pass") {
        alert("CDN 전송 오류");
    }
    return $conn_img;
}

if ($target == 'banner') {
    $table = 'skin_visual_banner';
    $order_col = '`order`';
    $return_url = "/cm/skin/main_visual.php?cat_id=$cat_id";

    $big_title = str_replace("\r\n", "\\n", $big_title);
    $bn_type = $bn_type == 'B' ? 'B' : 'A';
    $parent_idx = $bn_type == 'B' ? 999 : (int)$parent_idx;
    $big_title_bk = $bn_type == 'B' && $big_title_bk == '1' ? 1 : 0;
    $mid_title_bk = $bn_type == 'B' && $mid_title_bk == '1' ? 1 : 0;
    $cp_str = implode(",", (array)$_POST['conn_cp']);
    $lec_str = implode(",", (array)$_POST['conn_lec']);
    $conn_img = visual_upload_img();
    // 순서지정 목록 조건 (ajax_visual_select.php banner_order)
    $order_where = ($bn_type == 'B' ? "bn_type = 'B'" : "parent_idx = '$parent_idx' AND IFNULL(bn_type, '') != 'B'")
                 . " AND cat_id = '$cat_id' AND (e_date IS NULL OR e_date > now())";

    $set_data = "parent_idx = $parent_idx,
                bn_type = '$bn_type',
                cat_id = '$cat_id',
                `subject` = '$subject',
                s_date = '$s_date',
                e_date = $e_date,
                big_title = '$big_title',
                mid_title = '$mid_title',
                big_title_bk = $big_title_bk,
                mid_title_bk = $mid_title_bk,
                small_title = '',
                btn_txt = '$btn_txt',
                link_target = '$link_target',
                conn_url = '$conn_url',
                conn_cp = '$cp_str',
                conn_lec = '$lec_str'";
    if ($conn_img) {
        $set_data .= ", conn_img = '$conn_img'";
    }

} else if ($target == 'product') {
    $table = 'skin_visual_product';
    $order_col = 'pd_order';
    $return_url = "/cm/skin/main_visual_product.php?cat_id=$cat_id";

    $pd_type = $pd_type == 'cta' ? 'cta' : 'basic';
    $pd_name = str_replace("\r\n", "\\n", $pd_name);
    $pd_subment = str_replace("\r\n", "\\n", $pd_subment);
    $pd_tag_bg = ($pd_type == 'basic' && preg_match('/^#[0-9a-fA-F]{6}$/', $pd_tag_bg)) ? "'$pd_tag_bg'" : 'NULL'; // CTA 타입은 배경색 없음
    $pd_it_id = preg_replace('/[^0-9a-zA-Z_]/', '', is_array($pd_it_id) ? reset($pd_it_id) : $pd_it_id); // 연결상품 1개만

    $pd_tag_manual = $pd_type == 'cta' && strpos($pd_tag, '||') !== false; // CTA 수동태그면 연결상품 선택
    if (!$pd_name || !$pd_subment || !$pd_tag || (!$pd_it_id && !$pd_tag_manual) ||!$conn_url || $s_date == ':00') {
        alert('필수 항목을 입력하세요.');
    }

    $order_where = "cat_id = '$cat_id' AND pd_type = '$pd_type' AND (e_date IS NULL OR e_date > now())";

    $set_data = "pd_type = '$pd_type',
                cat_id = '$cat_id',
                pd_name = '$pd_name',
                pd_subment = '$pd_subment',
                pd_tag = '$pd_tag',
                pd_tag_bg = $pd_tag_bg,
                pd_it_id = '$pd_it_id',
                s_date = '$s_date',
                e_date = $e_date,
                conn_url = '$conn_url',
                link_target = '$link_target'";
    if (!$is_modify) {
        $set_data .= ", update_id = ''";
    }

} else if ($target == 'promotion') {
    $table = 'skin_visual_promotion';
    $order_col = 'bn_order';
    $return_url = "/cm/skin/main_visual_promotion.php?cat_id=$cat_id";

    $bn_site = $bn_site == 'right' ? 'right' : 'left';
    $bn_title = str_replace("\r\n", "\\n", $bn_title);
    $cp_str = implode(",", (array)$_POST['conn_cp']);
    $lec_str = implode(",", (array)$_POST['conn_lec']);
    $conn_img = visual_upload_img();
    $order_where = "cat_id = '$cat_id' AND bn_site = '$bn_site' AND (e_date IS NULL OR e_date > now())";

    $set_data = "cat_id = '$cat_id',
                bn_site = '$bn_site',
                bn_title = '$bn_title',
                s_date = '$s_date',
                e_date = $e_date,
                link_target = '$link_target',
                conn_url = '$conn_url',
                conn_cp = '$cp_str',
                conn_lec = '$lec_str'";
    if ($conn_img) {
        $set_data .= ", conn_img = '$conn_img'";
    }

} else {
    alert('잘못된 접근입니다.');
}

if ($is_modify) {
    sql_query("UPDATE $table SET
                $set_data,
                update_id = '{$member['mb_name']}',
                update_datetime = now()
              WHERE idx = $write_idx");
} else {
    // 순서지정 목록의 마지막 순번
    $last = sql_fetch("SELECT IFNULL(MAX($order_col), 0) + 1 AS next_order FROM $table WHERE $order_where");
    $next_order = (int)$last['next_order'];
    sql_query("INSERT INTO $table SET
                $order_col = $next_order,
                $set_data,
                create_id = '{$member['mb_name']}',
                create_datetime = now()");
}

goto_url($return_url);
