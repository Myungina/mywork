<?php
include_once "./_common.php";
include_once "{$g4['path']}/cm/conf/cm_config.php";
include_once "{$g4['admin_path']}/admin.head.php";

// init.
$nowDate = date("Y-m-d [H:i]"); // 현재 시각

// 이벤트 타입
$hotTabType = [1 => 'BEST', 5 => '설명회특가' , 4 => '무료배포' , 2 => '타사환승', 3 => '평생교육'];

$write_type = $_GET['type'] == 'modify' ? 'modify' : ''; // 등록/수정 구분
$idx = (int)$_GET['idx'];
$hot = [];

if ($write_type == 'modify') {
    $hot = sql_fetch("SELECT *,
                        DATE_FORMAT(start_date,'%Y-%m-%d %H:%i') AS start_date,
                        DATE_FORMAT(end_date,'%Y-%m-%d %H:%i') AS end_date
                      FROM skin_global_hot WHERE idx = $idx");

    if ($hot['conn_cp']) { // 연결 쿠폰
        $in = "'" . implode("','", array_map('trim', explode(',', $hot['conn_cp']))) . "'";
        $cp_sql = sql_query("SELECT cp_id, cp_name FROM cm_shop_coupon WHERE cp_id IN ($in) ORDER BY cp_id DESC");
        while ($cp_row = sql_fetch_array($cp_sql)) {
            $hot['conn_cp_list'][] = $cp_row;
        }
    }
    if ($hot['conn_lec']) { // 연결 상품
        $in = "'" . implode("','", array_map('trim', explode(',', $hot['conn_lec']))) . "'";
        $lec_sql = sql_query("SELECT it_id, it_name FROM cm_lecture_item WHERE it_id IN ($in) ORDER BY CAST(it_id AS UNSIGNED) DESC");
        while ($lec_row = sql_fetch_array($lec_sql)) {
            $hot['conn_lec_list'][] = $lec_row;
        }
    }
} 
 
$device = $hot['device_type'] ? $hot['device_type'] : 'all';
$tab = $hot['tab_type'] ? $hot['tab_type'] : 1;
$is_allday = !$hot['end_date'] || $hot['end_date'] == '0000-00-00 00:00';
// 연결 구분 (url / cp / lec / none)
if ($hot['conn_cp']) $conn = 'cp';
else if ($hot['conn_lec']) $conn = 'lec';
else if ($write_type == 'modify' && !$hot['conn_link'] && !$hot['conn_link_m']) $conn = 'none';
else $conn = 'url';

$targetTxt = ['_blank' => 'Blank(새창)', '_self' => 'Self(현재창)'];
$link_target = $hot['link_target'] ? $hot['link_target'] : '_blank';
$link_target_m = $hot['link_target_m'] ? $hot['link_target_m'] : '_blank';
?>

<script src="/js/customscroll/jquery.mCustomScrollbar.js"></script>
<script src="../../js/datetimepicker/jquery.datetimepicker.full.min.js"></script>
<link rel="stylesheet" href="/js/customscroll/jquery.mCustomScrollbar.css">
<link rel="stylesheet" href="../../js/datetimepicker/jquery.datetimepicker.min.css">
<link rel="stylesheet" href="../../adm/css/layout/page/global_hot.css"/>
<div id="container" class="container">
    <div class="contentArea">
        <div class="areaTit d-flex between">
            <h1><?= $write_type == 'modify' ? 'HOT이벤트 수정' : 'HOT이벤트 등록' ?></h1>
            <a href="javascript:void(0)" class="fl cmBtn_xs back_history">목록</a>
        </div>

        <form method="post" name="hotWriteFrm" id="hotWriteFrm" action="ajax_globalhot_insert.php" enctype="multipart/form-data">
            <input type="hidden" name="type" value="hot_save">
            <input type="hidden" name="write_type" value="<?= $write_type ?>">
            <input type="hidden" name="write_idx" value="<?= $hot['idx'] ?>">
            <table class="cmTable tableType1">
                <tr>
                    <th>구분</th>
                    <td>
                        <?php foreach (['all' => '전체', 'pc' => 'PC', 'mo' => 'MO'] as $k => $v) { ?>
                            <input type="radio" name="device_type" id="device_<?= $k == 'all' ? 'all' : $k ?>" class="cmRadio cmRadioBtnType"
                                   value="<?= $k ?>" <?= $device == $k ? 'checked' : '' ?>>
                            <label for="device_<?= $k == 'all' ? 'all' : $k ?>" class="cmLabelBtnType mgl-3"><?= $v ?></label>
                        <?php } ?>
                    </td>
                </tr>
                <tr class="mo_only">
                    <th>이벤트타입</th>
                    <td>
                        <?php foreach ($hotTabType as $k => $v) { ?>
                            <input type="radio" name="tab_type" id="tab_type_<?= $k ?>" class="cmRadio cmRadioBtnType"
                                   value="<?= $k ?>" <?= $tab == $k ? 'checked' : '' ?>>
                            <label for="tab_type_<?= $k ?>" class="cmLabelBtnType mgl-3"><?= $v ?></label>
                        <?php } ?>
                    </td>
                </tr>                
                <tr class="pc_only">
                    <th>서브문구 (PC)</th>
                    <td>
                         <input type="text" name="sub_ment" id="sub_ment" class="cmTextBox w50" maxlength="10"
                            value="<?= $hot['sub_ment'] ?>" placeholder="PC 서브문구를 입력하세요 (공백 포함 10자 이내)">
                        <input type="hidden" name="is_active" value="false">
                        <input type="checkbox" name="is_active" id="is_active_chk" class="cmChkbox" value="true"<?= $hot['is_active'] ? 'checked' : '' ?>>
                        <label for="is_active_chk" class="cmChkboxLabel mgl10">배경 노란색</label>
                    </td>
                </tr>
                <tr class="pc_only">
                    <th>타이틀(PC)</th>
                    <td>
                        <input type="text" name="title" id="title" class="cmTextBox w50" maxlength="10"
                            value="<?= $hot['title'] ?>" placeholder="PC 타이틀을 입력하세요 (공백 포함 10자 이내)">
                    </td>
                </tr>
                <tr class="mo_only">
                    <th>메인문구 (MO) </th>
                    <td>                        
                        <input type="text" name="title_m" id="title_m" class="cmTextBox w50" maxlength="13"
                            value="<?= $hot['title_m'] ?>" placeholder="MO 메인 문구를 입력하세요 (공백 포함 13자 이내)">
                    </td>
                </tr>
                <tr>
                    <th>서브문구 (MO) </th>
                    <td>                    
                        <input type="text" name="sub_ment_m" id="sub_ment_m" class="cmTextBox w50" maxlength="13"
                            value="<?= $hot['sub_ment_m'] ?>" placeholder="MO 서브 문구를 입력하세요 (공백 포함 13자 이내)">
                    </td>
                </tr>
                <tr>
                    <th>기&nbsp;간</th>
                    <td>
                        <input type="radio" name="hotDate" id="hotdate_all" class="cmRadio inputabled" value="allDay"
                               data-type="hot_datetime" <?= $is_allday ? 'checked' : '' ?>>
                        <label for="hotdate_all" class="cmRadioLabel">상시</label>
                        <input type="radio" name="hotDate" id="hotdate_set" class="cmRadio inputabled" value="setdateTime"
                               data-type="hot_datetime" data-target="setday" <?= $is_allday ? '' : 'checked' ?>>
                        <label for="hotdate_set" class="cmRadioLabel">기간 설정</label>
                        <input autocomplete="off" type="text" name="start_date" id="it_datetime_s" value="<?= $hot['start_date'] ?>"
                               class="in_datetime datetimepickerIn" size="10" readonly> ~
                        <input autocomplete="off" type="text" name="end_date" id="it_datetime_e" value="<?= $is_allday ? '' : $hot['end_date'] ?>"
                               class="in_datetime hot_datetime setday datetimepickerIn <?= $is_allday ? 'disabled' : '' ?>" size="10" readonly>
                    </td>
                </tr>
                
                <tr class="mo_only">
                    <th>MO 썸네일</th>
                    <td>
                        282 x 156
                        <input type="file" id="mobile_thum" name="mobile_thum[]" class="cmFile" accept=".jpg,.jpeg,.png,.gif">
                        <label for="mobile_thum" class="cmfileLabel">파일 선택</label>
                        <div id="file_info">
                            <?php if ($hot['mobile_thum']) { ?>
                                <div class="list_img">
                                    <span style="margin-right: 10px; font-weight: bold;"><?= $hot['mobile_thum'] ?></span>
                                </div>
                            <?php } ?>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th>연결</th>
                    <td>
                        <div class="item_rel w100">
                            <input type="radio" name="conn_type" id="conn_url" class="cmRadio inputabled" value="url"
                                    data-type="inputabled_ty" data-target="setLink" <?= $conn == 'url' ? 'checked' : '' ?>>
                            <label for="conn_url" class="cmRadioLabel">URL</label>
                            <div>
                                <?php foreach (['' => 'PC', '_m' => 'MO'] as $sfx => $lb) {
                                    $cur = $sfx ? $link_target_m : $link_target; ?>
                                    <div class="d-flex mgb5 <?= $sfx ? 'mo_only' : 'pc_only' ?>">
                                        <p class="content_th mgr5"><?= $lb ?></p>
                                        <input type="text" name="conn_link<?= $sfx ?>" id="conn_link<?= $sfx ?>" class="cmTextBox w50 inputabled_ty setLink <?= $conn == 'url' ? '' : 'disabled' ?>"
                                                value="<?= $hot['conn_link' . $sfx] ?>" placeholder="<?= $lb ?> URL을 입력하세요">
                                        <div class="select_box_area mgl5 inputabled_ty setLink <?= $conn == 'url' ? '' : 'disabled' ?>">
                                            <p class="select_txt"><?= $targetTxt[$cur] ?></p>
                                            <ul class="clear-after basic_select">
                                                <?php foreach ($targetTxt as $tv => $tt) { ?>
                                                    <li>
                                                        <input type="radio" name="link_target<?= $sfx ?>" id="link_target<?= $sfx . $tv ?>" class="cmRadio"
                                                                value="<?= $tv ?>" <?= $cur == $tv ? 'checked' : '' ?>>
                                                        <label for="link_target<?= $sfx . $tv ?>" class="cmLabelListType"><?= $tt ?></label>
                                                    </li>
                                                <?php } ?>
                                            </ul>
                                        </div>
                                    </div>
                                <?php } ?>
                            </div>
                        </div>
                        <div class="item_rel mgt10">
                            <input type="radio" name="conn_type" id="conn_cp" class="cmRadio inputabled" value="cp"
                                    data-type="inputabled_ty" data-target="user_coupon" <?= $conn == 'cp' ? 'checked' : '' ?>>
                            <label for="conn_cp" class="cmRadioLabel mgl0 mgt15">쿠폰</label>
                            <div class="">
                                <input type="button" class="cmBtn cmBtn_s btn_optionPop inputabled_ty user_coupon <?= $conn == 'cp' ? '' : 'disabled' ?>" data-type="couponlist" value="쿠폰등록">
                                <div class="addTermsList couponType_list">
                                    <?php foreach ((array)$hot['conn_cp_list'] as $val) { ?>
                                        <div class="add_item item_<?= $val['cp_id'] ?>">
                                            <input type="hidden" name="conn_cp[]" value="<?= $val['cp_id'] ?>">
                                            [<?= $val['cp_id'] ?>] <?= $val['cp_name'] ?>
                                            <span class="cmBtn cmBtn_xs choice-delete">x</span>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                        <div class="item_rel mgt10">
                            <input type="radio" name="conn_type" id="conn_lec" class="cmRadio inputabled" value="lec"
                                    data-type="inputabled_ty" data-target="user_freelec" <?= $conn == 'lec' ? 'checked' : '' ?>>
                            <label for="conn_lec" class="cmRadioLabel mgl0 mgt15">상품</label>
                            <div class="">
                                <input type="button" class="cmBtn cmBtn_s btn_optionPop inputabled_ty user_freelec <?= $conn == 'lec' ? '' : 'disabled' ?>" data-type="leclist" value="상품등록">
                                <div class="addTermsList freelecType_list">
                                    <?php foreach ((array)$hot['conn_lec_list'] as $val) { ?>
                                        <div class="add_item item_<?= $val['it_id'] ?>">
                                            <input type="hidden" name="conn_lec[]" value="<?= $val['it_id'] ?>">
                                            [<?= $val['it_id'] ?>] <?= $val['it_name'] ?>
                                            <span class="cmBtn cmBtn_xs choice-delete">x</span>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th>미리보기</th>
                    <td>
                        <?php
                        $dday = $is_allday ? '상시' : 'D-' . max(0, ceil((strtotime($hot['end_date']) - time()) / 86400));
                        ?>
                        <div class="privew_area">
                            <div class="pc_only">
                                <p class="text-left">PC</p>
                                <a href="javascript:void(0)" class="hot_event_item_pc prv_pc <?= $hot['is_active'] ? 'point' : '' ?>">
                                    <span class="event_cate"><?= $hot['sub_ment'] ? $hot['sub_ment'] : '서브문구' ?></span>
                                    <h4 class="event_title"><?= $hot['title'] ? $hot['title'] : '타이틀' ?></h4>
                                    <span class="event_dday"><?= $dday ?></span>
                                </a>
                            </div>
                            <div class="mo_only">
                                <p class="text-left">MO</p>
                                <a href="javascript:void(0)" class="hot_event_item_mo is_active prv_mo">
                                    <img src="<?= $hot['mobile_thum'] ? '/data/cm/skin_global_hot/' . $hot['mobile_thum'] : '' ?>" alt="">
                                    <div class="event_info">
                                        <span class="event_cate"><?= $hot['sub_ment_m'] ? $hot['sub_ment_m'] : '서브문구' ?></span>
                                        <h4 class="event_title"><?= $hot['title_m'] ? $hot['title_m'] : '메인문구' ?></h4>
                                        <span class="event_dday"><?= $dday ?></span>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </td>
                </tr>
            </table>
            <div class="d-flex order_btn_wrap mgt20">
                <input type="button" id="hot_save" class="cmBtn cmBtn_m cmBtn_create" value="<?= $write_type == 'modify' ? '수정' : '등록' ?>">
                <input type="button" class="cmBtn cmBtn_m cmBtn_cencle back_history" value="취소">
            </div>
        </form>
    </div>

    <!-- 쿠폰/상품 검색 popup -->
    <div class="admCmPop admCmPop_s" id="addOptionPop">
        <div class="admCmPop_inner">
            <div class="search_area">
                <div class="d-flex mgb20">
                    <input type="text" id="optionStx" class="cmTextBox w100 mgr5" placeholder="이름 or 코드를 입력해 주세요">
                    <input type="button" id="popup_option_search" class="cmBtn cmBtn_m cmBtn_submit" value="검색">
                </div>
            </div>
            <ul class="list addOption"><!--add js --></ul>
            <div class="d-flex order_btn_wrap mgt10">
                <input type="button" id="popup_option_close" class="cmBtn cmBtn_m cmBtn_create" value="확인">
            </div>
        </div>
    </div>
</div>
<script src="js/skin_utile.js"></script>
<script src="js/global_hot_write.js"></script>
<script src="js/preview.js"></script>
