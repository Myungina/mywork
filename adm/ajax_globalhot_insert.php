<?php
include('./_common.php');
include_once("./cm_adm_common.php");
include_once($_SERVER["DOCUMENT_ROOT"] . "/lib/cdn_upload.class.php");
header('Content-Type: application/json; charset=UTF-8');

$g4 = $GLOBALS['g4'];
$type = $_POST['type'];

if ($type == 'hot_visible') { // 노출여부 변경
    $idx = (int)$_POST['idx'];
    $is_visible = $_POST['is_visible'] == 1 ? 1 : 0;
    sql_query("
        UPDATE skin_global_hot
        SET is_visible = $is_visible
            , update_id = '{$member['mb_name']}'
            , update_datetime = now()
        WHERE idx = $idx
    ");
    echo json_encode(['result' => 'success']);
    exit;

} else if ($type == 'hot_order_create') { // 순서지정 저장
    $ord_col = $_POST['device'] == 'mobile' ? 'mo_order' : 'pc_order';
    foreach ((array)$_POST['sendData'] as $row) {
        $idx = (int)$row['idx'];
        $order = (int)$row['order'];
        sql_query("UPDATE skin_global_hot SET `$ord_col` = $order WHERE idx = $idx");
    }
    echo json_encode(['result' => 'success']);
    exit;

} else if ($type == 'hot_delete') { // 삭제
    $idx = (int)$_POST['idx'];
    sql_query("DELETE FROM skin_global_hot WHERE idx = $idx");
    echo json_encode(['result' => 'success']);
    exit; 

} else if ($type == 'hot_save') { // 등록/수정
    header('Content-Type: text/html; charset=UTF-8');
    ini_set('display_errors', 1);
    error_reporting(E_ALL & ~E_NOTICE);

    $device_type = in_array($_POST['device_type'], ['all', 'pc', 'mo']) ? $_POST['device_type'] : 'all';
    $is_pc = $device_type != 'mo';
    $is_mo = $device_type != 'pc';
    $conn_type = $_POST['conn_type'];
    $tgt = ['_blank', '_self'];

    $tab_type = $is_mo ? (int)$_POST['tab_type'] : 'NULL';
    $start_date = $_POST['start_date'] . ':00';
    $end_date = $_POST['hotDate'] == 'setdateTime' && trim($_POST['end_date']) ? "'{$_POST['end_date']}:00'" : 'NULL';
    $conn_link = $conn_type == 'url' && $is_pc ? $_POST['conn_link'] : '';
    $conn_link_m = $conn_type == 'url' && $is_mo ? $_POST['conn_link_m'] : '';
    $link_target = in_array($_POST['link_target'], $tgt) ? $_POST['link_target'] : '_blank';
    $link_target_m = in_array($_POST['link_target_m'], $tgt) ? $_POST['link_target_m'] : '_blank';
    $conn_cp = $conn_type == 'cp' ? implode(',', (array)$_POST['conn_cp']) : '';
    $conn_lec = $conn_type == 'lec' ? implode(',', (array)$_POST['conn_lec']) : '';

    $set_data = "device_type = '$device_type'
        , tab_type = $tab_type
        , title = '" . ($is_pc ? $_POST['title'] : '') . "'
        , sub_ment = '" . ($is_pc ? $_POST['sub_ment'] : '') . "'
        , title_m = '" . ($is_mo ? $_POST['title_m'] : '') . "'
        , sub_ment_m = '" . ($is_mo ? $_POST['sub_ment_m'] : '') . "'
        , is_active = " . ($_POST['is_active'] == 'true' ? 'TRUE' : 'FALSE') . "
        , start_date = '$start_date'
        , end_date = $end_date
        , conn_link = '$conn_link'
        , conn_link_m = '$conn_link_m'
        , link_target = '$link_target'
        , link_target_m = '$link_target_m'
        , conn_cp = '$conn_cp'
        , conn_lec = '$conn_lec'";

    // MO 썸네일
    $file_upload_msg = "";
    $retArr = [];
    $upload = [];
    $chars_array = array_merge(range(0, 9), range('a', 'z'), range('A', 'Z'));

    $cdn = new CDNUploader();
    $cdn->Connect(true);
    $upload_max_filesize = ini_get('upload_max_filesize');
    $thum = [];
    foreach ((array)$_FILES['mobile_thum'] as $k => $v) {
        $thum[$k] = is_array($v) ? $v[0] : $v;
    }
    $tmp_file = $thum['tmp_name'];
    $filename = $is_mo ? $thum['name'] : '';

    if ($filename) {
        if ($thum['error'] == 1) {
            $file_upload_msg = "'{$filename}' 파일의 용량이 서버에 설정($upload_max_filesize)된 값보다 크므로 업로드 할 수 없습니다.";
        } else if ($thum['error'] != 0) {
            $file_upload_msg = "'{$filename}' 파일이 정상적으로 업로드 되지 않았습니다.";
        }
        if ($file_upload_msg) {
            echo "<script>alert(" . json_encode($file_upload_msg) . ");history.back();</script>";
            exit;
        }
        // 아래의 문자열이 들어간 파일은 -x 를 붙여서 웹경로를 알더라도 실행을 하지 못하도록 함
        $filename = preg_replace("/\.(php|phtm|htm|cgi|pl|exe|jsp|asp|inc|js)/i", "$0-x", $filename);
        $filesize = $thum['size'];
        $ext_filea = pathinfo($filename, PATHINFO_EXTENSION);
        $cdn_dir = $_SERVER['DOCUMENT_ROOT'] . "/data/cm/skin_global_hot";
        $upload[0]['image'] = @getimagesize($tmp_file);
        $upload[0]['source'] = $filename;
        $upload[0]['filesize'] = $filesize;
        $upload[0]['filePath'] = $cdn_dir . "/";

        shuffle($chars_array);
        $shuffle = implode("", $chars_array);
        $upload[0]['file'] = date("ymd") . '_' . date("his") . '_' . substr($shuffle, 0, 8) . "." . $ext_filea;
    }

    if ($filename) {
        $set_data .= ", mobile_thum = '{$upload[0]['file']}'";
    } else if (!$is_mo) {
        $set_data .= ", mobile_thum = ''";
    }

    if ($filename && is_uploaded_file($tmp_file)) {
        $dest_file = $cdn_dir . "/" . $upload[0]['file']; // 업로드 저장 디렉토리
        // 디렉토리 생성
        if (!file_exists($g4['path'] . $cdn_dir)) {
            @mkdir($g4['path'] . $cdn_dir, 0707);
            @chmod($g4['path'] . $cdn_dir, 0707);
        }
        if (!file_exists($g4['path'] . $cdn_dir . "/")) {
            @mkdir($g4['path'] . $cdn_dir . "/", 0707);
            @chmod($g4['path'] . $cdn_dir . "/", 0707);
        }

        if (move_uploaded_file($tmp_file, $dest_file)) {
            $ret = json_decode($cdn->ForwardCDN($dest_file), true);
            if ($ret["status"] != "pass") {
                $reason = $ret ? json_encode($ret, JSON_UNESCAPED_UNICODE) : '응답 없음(연결 실패)';
                echo "<script>alert(" . json_encode("CDN 전송 오류\n" . $reason) . ");history.back();</script>";
                exit;
            }
        } else {
            echo "<script>alert('썸네일 파일 저장에 실패했습니다.');history.back();</script>";
            exit;
        }

        chmod($dest_file, 0606);
    }

    if ($_POST['write_type'] == 'modify') {
        $write_idx = (int)$_POST['write_idx'];
        sql_query("UPDATE skin_global_hot SET $set_data
            , update_id = '{$member['mb_name']}'
            , update_datetime = now()
            WHERE idx = $write_idx");
    } else {
        // 순서지정 마지막 순서로 등록
        $pc_ord = sql_fetch("SELECT COALESCE(MAX(pc_order), 0) + 1 AS ord FROM skin_global_hot WHERE device_type IN ('pc','all')");
        $mo_ord = $is_mo ? sql_fetch("SELECT COALESCE(MAX(mo_order), 0) + 1 AS ord FROM skin_global_hot WHERE device_type IN ('mo','all') AND tab_type = $tab_type") : ['ord' => 1];
        sql_query("INSERT INTO skin_global_hot SET $set_data
            , is_visible = 1
            , pc_order = " . (int)$pc_ord['ord'] . "
            , mo_order = " . (int)$mo_ord['ord'] . "
            , create_id = '{$member['mb_name']}'
            , create_datetime = now()");
    }
    goto_url("/cm/skin/global_hot.php");
}