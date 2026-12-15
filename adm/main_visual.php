<?php
    include_once "./_common.php";
    include_once "{$g4['path']}/cm/conf/cm_config.php";
    include_once "{$g4['admin_path']}/admin.head.php";
    include_once "{$g4['path']}/cm/skin/skin_visual_head.php"; /* 비쥬얼관리 헤더 */

    $where_sql == '';
    $bn_type = in_array($_GET['bn_type'], ['A', 'B']) ? $_GET['bn_type'] : 'all';
    if ($bn_type == 'all') $type_sql = "1";
    else $type_sql = $bn_type == 'B' ? "bn_type = 'B'" : "parent_idx = '$tab' AND IFNULL(bn_type, '') != 'B'";

    if($sca == 'ing'){
        $where_sql = " AND ((s_date < now() AND e_date > now()) OR (s_date < now() AND e_date IS NULL))";
    }else if($sca == 'expect'){
        $where_sql = " AND ((s_date > now() AND e_date > now()) OR (s_date > now() AND e_date IS NULL))";
    }else if($sca == 'end'){
        $where_sql = " AND (e_date < now())";
    }

    if($stx){
        $where_sql .= " AND subject LIKE '%$stx%' ";
    }

    // 페이징
    $rows = 20;
    $page = max(1, (int)$_GET['page']);
    $total_count = sql_fetch("SELECT COUNT(*) AS cnt FROM skin_visual_banner WHERE $type_sql AND cat_id = '$cat_id' $where_sql")['cnt'];
    $total_page = ceil($total_count / $rows);
    $from_record = ($page - 1) * $rows;
    $qstr = "cat_id=$cat_id&tab=$tab&bn_type=$bn_type&sca=$sca&stx=" . urlencode($stx);

    $bn_sql = sql_query(
        "SELECT *,
         DATE_FORMAT(s_date,'%Y-%m-%d [%H:%i]') AS s_date,
         DATE_FORMAT(e_date,'%Y-%m-%d [%H:%i]') AS e_date,
         DATE_FORMAT(create_datetime,'%Y-%m-%d') AS create_datetime,
         DATE_FORMAT(update_datetime,'%Y-%m-%d') AS update_datetime
         FROM skin_visual_banner
        WHERE $type_sql AND cat_id = '$cat_id'
        $where_sql
        ORDER BY idx DESC
        LIMIT $from_record, $rows");
    while ($row = sql_fetch_array($bn_sql)) {
        if(($row['s_date'] < $nowDate && $row['e_date'] > $nowDate) || ($row['s_date'] < $nowDate && $row['e_date'] == '')){
            $row['status'] = '진행중';
        }else if(($row['s_date'] > $nowDate && $row['e_date'] > $nowDate) || ($row['s_date'] >= $nowDate && $row['e_date'] == '')) {
            $row['status'] = '진행예정';
        }else{
            $row['status'] = '진행종료';
        }
        $bn_list[] = $row;
    }
    $tab_names = $bn_tab_list ? array_column($bn_tab_list, 'subject', 'idx') : [];
    //print_r2($bn_list)
?>

<div class="contentArea">
    <div class="cmResult mgt30">
        <h4 class="contentTit mgb20">비쥬얼 배너관리</h4>
        <?php if($cat_id){?>

        <form method="get" class="bannerSearch" name="bannerSearch" id="bannerSearch">
            <input type="hidden" name="cat_id" id="cat_id" value="<?= $cat_id; ?>">
            <input type="hidden" name="tab" id="tab" value="<?= $tab; ?>">
            <table class="cmTable tableType1 mgb50">
                <tr>
                    <th>배너타입</th>
                    <td>
                        <input type="radio" name="bn_type" id="bn_type_all" class="cmRadio" value="all" <?= $bn_type == 'all' ? 'checked' : '' ?>>
                        <label for="bn_type_all" class="cmRadioLabel">전체</label>
                        <input type="radio" name="bn_type" id="bn_type_A" class="cmRadio" value="A" <?= $bn_type == 'A' ? 'checked' : '' ?>>
                        <label for="bn_type_A" class="cmRadioLabel">A타입(탭 타입)</label>
                        <input type="radio" name="bn_type" id="bn_type_B" class="cmRadio" value="B" <?= $bn_type == 'B' ? 'checked' : '' ?>>
                        <label for="bn_type_B" class="cmRadioLabel">B타입(풀배너 타입)</label>
                        <div class="hero_bn_tab mgt10" <?= $bn_type != 'A' ? 'style="display:none"' : '' ?>>
                            <ul class="tab_list">
                                <?php if ($bn_tab_list) { ?>
                                    <?php for ($i = 0; $i < count($bn_tab_list); $i++) { ?>
                                    <li class="<?= $tab == $bn_tab_list[$i]['idx'] ? "is_active bold" : ''; ?>">
                                        <a href="javascript:void(0)" data-idx="<?= $bn_tab_list[$i]['idx'] ?>"><?= $bn_tab_list[$i]['subject'] ?></a>
                                    </li>
                                    <? } ?>
                                <?php } else { ?>
                                    <li>생성된 탭이 없습니다.</li>
                                <?php } ?>
                            </ul>
                            <?php if ($bn_tab_list) { ?>
                                <input type="button" name="bn_naming_set" id="bn_naming_set" class="btn_popupOpen btn_modify"
                                        data-target="heroBn_setting_popup" value="배너 탭 수정/순서지정">
                            <?php } else { ?>
                                <input type="button" name="bn_naming_set" id="bn_naming_set" class="btn_popupOpen btn_modify"
                                        data-target="heroBn_setting_popup" value="배너 탭 생성/순서지정">
                            <?php } ?>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th>상태</th>
                    <td>
                        <input type="radio" name="sca" id="view_all" class="cmRadio" value="all" <?php if($sca == '' || $sca == 'all'){echo "checked";}?>>
                        <label for="view_all" class="cmRadioLabel">전체</label>
                        <input type="radio" name="sca" id="view_ing" class="cmRadio" value="ing" <?php if($sca == 'ing'){echo "checked";}?>>
                        <label for="view_ing" class="cmRadioLabel">진행중</label>
                        <input type="radio" name="sca" id="view_expect" class="cmRadio" value="expect" <?php if($sca == 'expect'){echo "checked";}?>>
                        <label for="view_expect" class="cmRadioLabel">진행예정</label>
                        <input type="radio" name="sca" id="view_end" class="cmRadio" value="end" <?php if($sca == 'end'){echo "checked";}?>>
                        <label for="view_end" class="cmRadioLabel">진행종료</label>
                    </td>
                </tr>
                <th>배너 명</th>
                <td class="viewPageType">
                    <input type="text" id="event_name" name="stx" class="w100 cmTextBox" value="<?=$stx?>" placeholder="배너명을 입력하세요.">
                </td>
            </table>
            <input type="submit" id="search" class="cmBtn cmBtn_l cmBtn_submit" value="검색">
        </form>

        <div class="cmResult">
            <div class="optionSet">
                <input type="button" name="banner_order" id="banner_order"
                        class="banner_order btn_orderset btn_popupOpen" data-target="skin_banner_order_set"
                        value="순서지정">
                <a href="/cm/skin/main_visual_write.php?cat_id=<?= $cat_id; ?>&tab=<?= $tab; ?>"
                    class="btn_create mgl5">추가</a>
            </div>
            <table class="cmTable tableType2" id="resTable">
                <colgroup>
                    <col width="5%">
                    <col width="10%">  
                    <col width="30%">
                    <col width="6%">
                    <col width="6%">
                    <col width="6%">
                    <col width="10%">
                    <col width="17%">
                </colgroup>
                <thead>
                <tr>
                    <th>N0</th>
                    <th>타입</th>
                    <th>제목</th>
                    <th>미리보기</th>
                    <th>연결</th>
                    <th>상태</th>
                    <th>기간</th>
                    <th>등록/수정</th>
                    <th>관리</th>
                </tr>
                </thead>
                <tbody>
                <? if ($bn_list) { ?>
                    <?php for ($i = 0; $i < count($bn_list); $i++) { ?>
                        <tr>
                            <td class=""><?= $total_count - $from_record - $i; ?></td>
                            <td><?= $bn_list[$i]['bn_type'] == 'B' ? 'B타입' : 'A타입<br>(' . ($tab_names[$bn_list[$i]['parent_idx']] ?? '-').")"?></td>
                            <td class="tl"><?= $bn_list[$i]['subject'] ?></td>
                            <td>
                                <input type="button" name="bannerPrv" class="cmBtn cmBtn_s wing_pop" value="미리보기"
                                        data-code="<?= $bn_list[$i]['idx'] ?>">
                            </td>
                            <td>
                                <?php if ($bn_list[$i]['conn_url'] != '') { ?>
                                    <input type="button" name="bannerUrlChk" class="cmBtn cmBtn_s wing_pop"
                                            value="URL확인" data-code="<?= $bn_list[$i]['conn_url'] ?>">
                                <?php } else if ($bn_list[$i]['conn_cp'] != '') { ?>
                                    <input type="button" name="bannerCouChk" class="cmBtn cmBtn_s wing_pop"
                                            value="쿠폰확인" data-code="<?= $bn_list[$i]['conn_cp'] ?>">
                                <?php } else if ($bn_list[$i]['conn_lec'] != '') { ?>
                                    <input type="button" name="bannerLecChk" class="cmBtn cmBtn_s wing_pop"
                                            value="상품확인" data-code="<?= $bn_list[$i]['conn_lec'] ?>">
                                <?php } else { ?>
                                    연결 없음
                                <?php } ?>
                            </td>
                            <td>
                                <?=$bn_list[$i]['status']?>
                            </td>
                            <td>
                                <?php if ($bn_list[$i]['e_date'] && $bn_list[$i]['e_date'] != '0000-00-00 [00:00]') { ?>
                                    <?= $bn_list[$i]['s_date'] ?> ~<br>
                                    <?= $bn_list[$i]['e_date'] ?>
                                <?php } else { ?>
                                    상시<br>
                                    <?= $bn_list[$i]['s_date'] ?>
                                <?php } ?>
                            </td>
                            <td>
                                작성일: <?= $bn_list[$i]['create_datetime'] ?> [<?= $bn_list[$i]['create_id'] ?>]<br>
                                <?php if ($bn_list[$i]['update_datetime']) { ?>
                                    수정일: <?= $bn_list[$i]['update_datetime'] ?> [<?= $bn_list[$i]['update_id'] ?>]
                                <?php } ?>
                            </td>
                            <td>
                                <a href="/cm/skin/main_visual_write.php?type=modify&idx=<?= $bn_list[$i]['idx'] ?>&cat_id=<?= $bn_list[$i]['cat_id'] ?>"
                                    class="cmBtn cmBtn_xs cmBtn_modify">수정</a>
                                <input type="button" name="bannerDelete" data-idx="<?= $bn_list[$i]['idx'] ?>"
                                        class="cmBtn cmBtn_xs cmBtn_delete" value="삭제">
                            </td>
                        </tr>
                    <?php } ?>
                <?php } else { ?>
                    <tr>
                        <td colspan="10">검색 결과가 없습니다.</td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
            <div class="pagingArea">
            <?= get_paging(20, $page, $total_page, "?{$qstr}&page=") ?>
            </div>
        </div>

        <?}else{?>
            <div class="cmResult mgt30">
                <p class="no-list tc ft_18 bold mgt50">카테고리를 선택해 주세요.
            </div>
        <?}?>
    </div>
</div>

<!--배너 탭 수정 popup :S-->
<div class="admCmPop admCmPop_s" id="heroBn_setting_popup">
    <div class="admCmPop_inner">
        <div class="areaTit">
            <h1>배너 탭 수정</h1>
        </div>
        <div class="mgt30">
            <form method="post" name="heroBnNaming" id="heroBnNaming" action="./skin_visual_tab.php">
                <table class="cmTable tableType2 mgt30" id="bn_naming">
                    <colgroup>
                        <col width="20%">
                    </colgroup>
                    <thead>
                    <tr>
                        <th>순서</th>
                        <th>탭 명</th>
                    </tr>
                    </thead>
                    <tbody class="visual_tab sortOrder"></tbody>
                </table>
            </form>
        </div>
        <div class="d-flex order_btn_wrap mgt20">
            <input type="button" id="tab_order_create" class="cmBtn cmBtn_m cmBtn_create" value="등록">
            <input type="button" id="banner_search_close" class="cmBtn cmBtn_m cmBtn_cancel" value="취소">
        </div>
    </div>
</div>
<!--배너 탭 수정 popup :E-->

<!--순서지정 popup :S-->
<div class="admCmPop admCmPop_s" id="skin_banner_order_set">
    <div class="admCmPop_inner">
        <div class="areaTit">
            <h1>순서지정</h1>
        </div>
        <div class="cmSearch text-center">
            <form class="bannerOrderSearchArea" name="bannerOrderSearch" id="bannerOrderSearch">
                <div class="d-flex mgb10">
                    <input type="radio" name="order_bn_type" id="order_bn_type_A" class="cmRadio" value="A" <?= $bn_type != 'B' ? 'checked' : '' ?>>
                    <label for="order_bn_type_A" class="cmRadioLabel">A타입(탭 타입)</label>
                    <input type="radio" name="order_bn_type" id="order_bn_type_B" class="cmRadio" value="B" <?= $bn_type == 'B' ? 'checked' : '' ?>>
                    <label for="order_bn_type_B" class="cmRadioLabel">B타입(풀배너 타입)</label>
                </div>
                <p class="order_b_notice danger_notice" style="<?= $bn_type != 'B' ? 'display:none' : '' ?>">풀배너 타입은 최대 5개 만 노출됩니다.</p>
                <div class="d-flex mgb20 order_tab_area" <?= $bn_type == 'B' ? 'style="display:none"' : '' ?>>
                    <div class="select_box_area w100">
                        <p class="select_txt w100 bnTypeSel"><?= $tab_name ? $tab_name : '배너타입' ?></p>
                        <ul class="clear-after basic_select"><!--add js-->
                            <?php if ($bn_tab_list) { ?>
                                <?php for ($i = 0; $i < count($bn_tab_list); $i++) { ?>
                                    <li>
                                        <input type="hidden" name="idx" value="<?= $bn_tab_list[$i]['idx'] ?>">
                                        <input type="radio" name="bnTab" id="bnTab_<?= $bn_tab_list[$i]['idx'] ?>"
                                               class="cmRadio"
                                               value="<?= $bn_tab_list[$i]['idx'] ?>" <?= $tab == $bn_tab_list[$i]['idx'] ? "checked" : ''; ?>>
                                        <label for="bnTab_<?= $bn_tab_list[$i]['idx'] ?>"
                                               class="cmLabelListType"><?= $bn_tab_list[$i]['subject'] ?></label>
                                    </li>
                                <?php } ?>
                            <?php } else { ?>
                                <li>생성된 탭이 없습니다.</li>
                            <?php } ?>
                        </ul>
                    </div>
                </div>
            </form>
            <input type="button" id="banner_order_search" class="cmBtn cmBtn_s cmBtn_submit" value="검색">
        </div>
        <div class="cmResult mgt0">
            <form method="post" name="saveOrderBannerFrm" id="saveOrderBannerFrm">
                <table class="cmTable tableType2 mgt30" id="bannerOrderRes">
                    <colgroup>
                        <col width="5%">
                        <col width="15%">
                        <col width="65%">
                        <col width="10%">
                    </colgroup>
                    <thead>
                    <tr>
                        <th>순서</th>
                        <th>타입</th>
                        <th>내용</th>
                        <th>상태</th>
                    </tr>
                    </thead>
                    <tbody id="addResult" class="sortOrder banner_order_list"><!--add js--></tbody>
                </table>
            </form>
        </div>
        <div class="d-flex order_btn_wrap mgt20">
            <input type="button" id="banner_order_create" class="cmBtn cmBtn_m cmBtn_create" value="등록">
            <input type="button" id="banner_search_close" class="cmBtn cmBtn_m cmBtn_cancel" value="취소">
        </div>
    </div>
</div>
<!--순서지정 popup :E-->
<script src="js/skin_utile.js"></script>
<script src="js/main_visual.js"></script>