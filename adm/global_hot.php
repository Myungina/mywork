<?php
include_once "./_common.php";
include_once "{$g4['path']}/cm/conf/cm_config.php";
include_once "{$g4['admin_path']}/admin.head.php";

// init.
$nowDate = date("Y-m-d [H:i]"); // 현재 시각

// 이벤트 타입
$hotTabType = [1 => 'BEST', 5 => '설명회특가' , 4 => '무료배포' , 2 => '타사환승', 3 => '평생교육'];

// 검색 조건
$device_type = in_array($_GET['device_type'], ['pc', 'mo']) ? $_GET['device_type'] : 'all';
$tab_type = isset($hotTabType[$_GET['tab_type']]) ? (int)$_GET['tab_type'] : 'all';
$viewStatus = in_array($_GET['viewStatus'], ['ing', 'expect', 'end']) ? $_GET['viewStatus'] : '';
$is_visible = in_array($_GET['is_visible'], ['0', '1'], true) ? $_GET['is_visible'] : '';
$stx = trim($_GET['stx']);

$where_sql = " WHERE 1";
if ($device_type != 'all') {
    $where_sql .= " AND device_type IN ('$device_type', 'pc+mo')";
}
if ($tab_type != 'all') {
    $where_sql .= " AND tab_type = $tab_type";
}
if ($viewStatus == 'ing') {
    $where_sql .= " AND start_date <= now() AND (end_date > now() OR end_date IS NULL)";
} else if ($viewStatus == 'expect') {
    $where_sql .= " AND start_date > now()";
} else if ($viewStatus == 'end') {
    $where_sql .= " AND end_date <= now()";
}
if ($is_visible != '') {
    $where_sql .= " AND is_visible = $is_visible";
}
if ($stx != '') {
    $where_sql .= " AND (title LIKE '%$stx%' OR title_m LIKE '%$stx%')";
}

// 페이징 (cm/cmpopup/popup_list.php 참고)
$total_row = sql_fetch("SELECT COUNT(*) AS cnt FROM skin_global_hot $where_sql");
$totalCount = (int)$total_row['cnt'];       // 전체 글수
$pages = $rows = 20;                         // 한페이지당 라인수
$total_page = ceil($totalCount / $rows);     // 전체 페이지 계산
$page = max(1, (int)$_GET['page']);          // 페이지가 없으면 첫 페이지
$fromRecord = ($page - 1) * $rows;           // 시작 열

// 페이지 이동 시 검색조건 유지 
$qstr = "device_type={$device_type}&tab_type={$tab_type}&viewStatus={$viewStatus}&is_visible={$is_visible}&stx=" . urlencode($stx);

$hot_list = [];
$hot_sql = sql_query("
    SELECT *,
        CASE WHEN start_date > now() THEN '진행예정'
             WHEN end_date <= now() THEN '진행종료'
             ELSE '진행중' END AS status
    FROM skin_global_hot $where_sql ORDER BY idx DESC LIMIT $fromRecord, $rows");

while ($row = sql_fetch_array($hot_sql)) {
    $hot_list[] = $row;
}

?>
<link rel="stylesheet" href="../../adm/css/layout/page/global_hot.css"/>
<div id="container" class="container">
    <div class="contentArea">
        <div class="areaTit">
            <h1>HOT이벤트 관리</h1>
        </div>
        <!--SEARCH :S-->
        <form method="get" class="bannerSearchArea" name="bannerSearch" id="bannerSearch">
            <table class="cmTable tableType1">
                <tbody>
                    <tr>
                        <th>구분</th>
                        <td>
                            <input type="radio" name="device_type" id="device_all" class="cmRadio cmRadioBtnType"
                                value="all" <?= $device_type == 'all' ? 'checked' : '' ?>>
                            <label for="device_all" class="cmLabelBtnType">전체</label>
                            <input type="radio" name="device_type" id="device_pc" class="cmRadio cmRadioBtnType"
                                value="pc" <?= $device_type == 'pc' ? 'checked' : '' ?>>
                            <label for="device_pc" class="cmLabelBtnType mgl-3">PC</label>
                            <input type="radio" name="device_type" id="device_mo" class="cmRadio cmRadioBtnType"
                                value="mo" <?= $device_type == 'mo' ? 'checked' : '' ?>>
                            <label for="device_mo" class="cmLabelBtnType mgl-3">MO</label>
                        </td>
                    </tr>
                    <tr>
                        <th>이벤트타입</th>
                        <td>
                            <input type="radio" name="tab_type" id="type_all" class="cmRadio cmRadioBtnType" value="all"
                                <?= $tab_type == 'all' ? 'checked' : '' ?>>
                            <label for="type_all" class="cmLabelBtnType">전체</label>
                            <?php foreach ($hotTabType as $k => $v) { ?>
                                <input type="radio" name="tab_type" id="type_<?= $k ?>" class="cmRadio cmRadioBtnType" value="<?= $k ?>" <?= $tab_type === $k ? 'checked' : '' ?>>
                                <label for="type_<?= $k ?>" class="cmLabelBtnType mgl-3"><?= $v ?></label>
                            <?php } ?>
                        </td>
                    </tr>
                    <tr>
                        <th>상태</th>
                        <td>
                            <input type="radio" name="viewStatus" id="status_all" class="cmRadio" value="" <?= $viewStatus == '' ? 'checked' : '' ?>>
                            <label for="status_all" class="cmRadioLabel">전체</label>
                            <input type="radio" name="viewStatus" id="view_ing" class="cmRadio" value="ing" <?= $viewStatus == 'ing' ? 'checked' : '' ?>>
                            <label for="view_ing" class="cmRadioLabel">진행중</label>
                            <input type="radio" name="viewStatus" id="view_expect" class="cmRadio" value="expect" <?= $viewStatus == 'expect' ? 'checked' : '' ?>>
                            <label for="view_expect" class="cmRadioLabel">진행예정</label>
                            <input type="radio" name="viewStatus" id="view_end" class="cmRadio" value="end" <?= $viewStatus == 'end' ? 'checked' : '' ?>>
                            <label for="view_end" class="cmRadioLabel">진행종료</label>
                        </td>
                    </tr>
                    <tr>
                        <th>노출</th>
                        <td>
                            <input type="radio" name="is_visible" id="is_visible_all" class="cmRadio" value="" <?= $is_visible == '' ? 'checked' : '' ?>>
                            <label for="is_visible_all" class="cmRadioLabel">전체</label>
                            <input type="radio" name="is_visible" id="is_visible_1" class="cmRadio" value="1" <?= $is_visible === '1' ? 'checked' : '' ?>>
                            <label for="is_visible_1" class="cmRadioLabel">노출</label>
                            <input type="radio" name="is_visible" id="is_visible_0" class="cmRadio" value="0" <?= $is_visible === '0' ? 'checked' : '' ?>>
                            <label for="is_visible_0" class="cmRadioLabel">미노출</label>
                        </td>
                    </tr>
                    <tr>
                        <th>검색</th>
                        <td>
                            <input type="text" name="stx" id="stx" class="w100 cmTextBox"
                                placeholder="  이벤트 타이틀 검색" value="<?= htmlspecialchars(stripslashes($stx)) ?>">
                        </td>
                    </tr>
                </tbody>
            </table>
            <div class="search_btn_area" style="display: flex; align-items: center; justify-content: center; gap: 20px">
                <input type="submit" value=" 검 색 " class="cmBtn cmBtn_l cmBtn_submit">
                <input type="button" id="search_reset" class="cmBtn cmBtn_l cmBtn_reset" value="검색조건 초기화">
            </div>
        </form>
        <!--SEARCH :E-->

        <!--RESULT :S-->
        <div class="cmResult">
            <div class="optionSet">
                <input type="button" name="banner_order" id="banner_order"
                    class="banner_order btn_orderset" value="순서지정">
                <a href="/cm/skin/global_hot_write.php" class="btn_create mgl5">추가</a>
            </div>
            <!-- default : PC/main/main_top_bn/status_all -->
            <table class="cmTable tableType2" id="resTable">
                <colgroup>
                    <col width="5%">
                    <col width="5%"> 
                    <col width="7%">
                    <col width="27%">
                    <col width="7%">
                    <col width="7%">
                    <col width="13%">
                    <col width="5%"> 
                    <col width="17%">
                    <col width="7%">
                </colgroup>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>구분</th>
                        <th>타입</th>
                        <th>제목</th>
                        <th>연결확인</th>
                        <th>상태</th>
                        <th>기간</th>
                        <th>노출여부</th>
                        <th>등록/수정</th>
                        <th>관리</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($hot_list) { ?>
                        <?php foreach ($hot_list as $i => $row) { ?>
                            <tr>
                                <td><?= $totalCount - $fromRecord - $i ?></td>
                                <td><?= $row['device_type'] == 'all' ? '전체' : strtoupper($row['device_type']) ?></td>
                                <td><?= isset($hotTabType[$row['tab_type']]) ? $hotTabType[$row['tab_type']] : '-' ?></td>
                                <td class="tl"><?= $row['title'] ?> / <?= $row['title_m'] ?></td>
                                <td>
                                    <input type="button" name="itemPrv" class="cmBtn cmBtn_s wing_pop" value="미리보기"
                                           data-code="<?= $row['idx'] ?>">
                                    <br>
                                    <?php if ($row['conn_link'] != '' || $row['conn_link_m'] != '') { ?>
                                        <input type="button" name="itemUrlChk" class="cmBtn cmBtn_s wing_pop"
                                               value="URL확인" data-code="<?= $row['idx'] ?>">
                                    <?php } else if ($row['conn_cp'] != '') { ?>
                                        <input type="button" name="itemCouChk" class="cmBtn cmBtn_s wing_pop"
                                               value="쿠폰확인" data-code="<?= $row['idx'] ?>">
                                    <?php } else if ($row['conn_lec'] != '') { ?>
                                        <input type="button" name="itemLecChk" class="cmBtn cmBtn_s wing_pop"
                                               value="상품확인" data-code="<?= $row['idx'] ?>">
                                    <?php } else { ?>
                                        연결 없음
                                    <?php } ?>
                                </td>
                                <td><?= $row['status'] ?></td>
                                <td><?= $row['start_date'] ?> ~<br><?= $row['end_date'] ? $row['end_date'] : '상시' ?></td>
                                <td>
                                    <select name="is_visible" class="hot_visible" data-idx="<?= $row['idx'] ?>">
                                        <option value="0" <?= $row['is_visible'] == 1 ? '' : 'selected' ?>>미노출</option>
                                        <option value="1" <?= $row['is_visible'] == 1 ? 'selected' : '' ?>>노출</option>
                                    </select>
                                </td>
                                <td>
                                    작성일: <?= $row['create_datetime'] ?> [<?= $row['create_id'] ?>]<br>
                                    <?php if ($row['update_datetime']) { ?>
                                        수정일: <?= $row['update_datetime'] ?> [<?= $row['update_id'] ?>]
                                    <?php } ?>
                                </td>
                                <td>
                                    <a href="/cm/skin/global_hot_write.php?type=modify&idx=<?= $row['idx'] ?>"
                                       class="cmBtn cmBtn_xs cmBtn_modify">수정</a>
                                    <input type="button" name="bannerDelete" data-idx="<?= $row['idx'] ?>"
                                           class="cmBtn cmBtn_xs cmBtn_delete" value="삭제">
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr><td colspan="10">등록된 데이터가 없습니다.</td></tr>
                    <?php } ?>
                </tbody>
            </table>

            <?php if ($total_page > 1) { ?>
                <div class="pagingArea">
                    <?= get_paging_new($config['cf_write_pages'], $page, $total_page, "{$_SERVER['PHP_SELF']}?$qstr&page="); ?>
                </div>
            <? } ?>
        </div>

        <!--RESULT :E-->
    </div>
</div>

<!--순서지정 popup :S-->
<div class="admCmPop admCmPop_s" id="hot_order_set">
    <div class="admCmPop_inner">
        <div class="areaTit">
            <h1>순서지정</h1>
        </div>
        <div class="cmSearch text-center">
            <div class="d-flex mgb20" style="gap:10px">
                <div class="select_box_area w100">
                    <p class="select_txt w100" id="ord_device_txt">PC</p>
                    <ul class="clear-after basic_select">
                        <li>
                            <input type="radio" name="ord_device" id="ord_pc" class="cmRadio" value="pc" checked>
                            <label for="ord_pc" class="cmLabelListType">PC</label>
                        </li>
                        <li>
                            <input type="radio" name="ord_device" id="ord_mo" class="cmRadio" value="mobile">
                            <label for="ord_mo" class="cmLabelListType">MO</label>
                        </li>
                    </ul>
                </div>
                <div class="select_box_area w100" id="ord_tab_area" style="display:none">
                    <p class="select_txt w100" id="ord_tab_txt"><?= $hotTabType[1] ?></p>
                    <ul class="clear-after basic_select">
                        <?php foreach ($hotTabType as $k => $v) { ?>
                            <li>
                                <input type="radio" name="ord_tab" id="ord_tab_<?= $k ?>" class="cmRadio" value="<?= $k ?>" <?= $k == 1 ? 'checked' : '' ?>>
                                <label for="ord_tab_<?= $k ?>" class="cmLabelListType"><?= $v ?></label>
                            </li>
                        <?php } ?>
                    </ul>
                </div>
            </div>
        </div>
        <div class="cmResult mgt0">
            <table class="cmTable tableType2 mgt30" style="table-layout:fixed">
                <thead>
                <tr>
                    <th style="width:10%">순서</th>
                    <th style="width:15%;display:none" id="ord_type_th">타입</th>
                    <th>제목</th>
                    <th style="width:15%">노출</th>
                    <th style="width:15%">상태</th>
                </tr>
                </thead>
                <tbody class="sortOrder hot_order_list"><!--add js--></tbody>
            </table>
        </div>
        <div class="d-flex order_btn_wrap mgt20">
            <input type="button" id="hot_order_create" class="cmBtn cmBtn_m cmBtn_create" value="등록">
            <input type="button" id="hot_order_close" class="cmBtn cmBtn_m cmBtn_cancel" value="취소">
        </div>
    </div>
</div>
<!--순서지정 popup :E-->
<script src="js/skin_utile.js"></script>
<script src="js/global_hot.js"></script>