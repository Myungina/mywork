<?php
    include_once "./_common.php";
    include_once "{$g4['path']}/cm/conf/cm_config.php";
    include_once "{$g4['admin_path']}/admin.head.php";
    include_once "{$g4['path']}/cm/skin/skin_visual_head.php"; /* 비쥬얼관리 헤더 */

    $where_sql == '';

    if($sca == 'ing'){
        $where_sql = " AND ((s_date < now() AND e_date > now()) OR (s_date < now() AND e_date IS NULL))";
    }else if($sca == 'expect'){
        $where_sql = " AND ((s_date > now() AND e_date > now()) OR (s_date > now() AND e_date IS NULL))";
    }else if($sca == 'end'){
        $where_sql = " AND (e_date < now())";
    }

    if($stx){
        $where_sql .= " AND bn_title LIKE '%$stx%' ";
    }

    $bn_site = in_array($_GET['bn_site'], ['left', 'right']) ? $_GET['bn_site'] : '';
    if($bn_site){
        $where_sql .= " AND bn_site = '$bn_site' ";
    }

    // 페이징
    $rows = 20;
    $page = max(1, (int)$_GET['page']);
    $total_count = sql_fetch("SELECT COUNT(*) AS cnt FROM skin_visual_promotion WHERE cat_id = '$cat_id' $where_sql")['cnt'];
    $total_page = ceil($total_count / $rows);
    $from_record = ($page - 1) * $rows;
    $qstr = "cat_id=$cat_id&tab=$tab&sca=$sca&bn_site=$bn_site&stx=" . urlencode($stx);

    $bn_sql = sql_query(
        "SELECT *,
         DATE_FORMAT(s_date,'%Y-%m-%d [%H:%i]') AS s_date,
         DATE_FORMAT(e_date,'%Y-%m-%d [%H:%i]') AS e_date,
         DATE_FORMAT(create_datetime,'%Y-%m-%d') AS create_datetime,
         DATE_FORMAT(update_datetime,'%Y-%m-%d') AS update_datetime
         FROM skin_visual_promotion
        WHERE cat_id = '$cat_id'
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
    //print_r2($bn_list)
?>

<div class="contentArea">
    <div class="cmResult mgt30">
        <h4 class="contentTit mgb20">프로모션 관리</h4>

        <form method="get" class="bannerSearch" name="bannerSearch" id="bannerSearch">
            <input type="hidden" name="cat_id" id="cat_id" value="<?= $cat_id; ?>">
            <input type="hidden" name="tab" id="tab" value="<?= $tab; ?>">
            <table class="cmTable tableType1 mgb50">
                <tr>
                    <th>타입</th>
                    <td>
                        <input type="radio" name="bn_site" id="bn_site_all" class="cmRadio" value="" <?= $bn_site == '' ? 'checked' : '' ?>>
                        <label for="bn_site_all" class="cmRadioLabel">전체</label>
                        <input type="radio" name="bn_site" id="bn_site_left" class="cmRadio" value="left" <?= $bn_site == 'left' ? 'checked' : '' ?>>
                        <label for="bn_site_left" class="cmRadioLabel">좌측</label>
                        <input type="radio" name="bn_site" id="bn_site_right" class="cmRadio" value="right" <?= $bn_site == 'right' ? 'checked' : '' ?>>
                        <label for="bn_site_right" class="cmRadioLabel">우측</label>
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
                <th>타이틀</th>
                <td class="viewPageType">
                    <input type="text" id="event_name" name="stx" class="w100 cmTextBox" value="<?=$stx?>" placeholder="타이틀을 입력하세요.">
                </td>
            </table>
            <input type="submit" id="search" class="cmBtn cmBtn_l cmBtn_submit" value="검색">
        </form>

        <div class="cmResult">
            <div class="optionSet">
                <input type="button" id="banner_order" class="banner_order btn_orderset" value="순서지정">
                    <a href="/cm/skin/main_visual_promotion_write.php?cat_id=<?= $cat_id; ?>&tab=<?= $tab; ?>" class="btn_create mgl5">추가</a>
            </div>
            <table class="cmTable tableType2" id="resTable">
                <colgroup>
                    <col width="5%">
                    <col width="7%">
                    <col width="30%">
                    <col width="7%">
                    <col width="7%">                    
                    <col width="17%">
                    <col width="17%">
                </colgroup>
                <thead>
                <tr>
                    <th>N0</th>
                    <th>타입</th>
                    <th>제목</th>
                    <th>미리보기</th>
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
                            <td><?= $bn_list[$i]['bn_site'] == 'right' ? '우측' : '좌측' ?></td>
                            <td class="tl"><?= $bn_list[$i]['bn_title'] ?></td>
                            <td>
                                <input type="button" name="bannerPrv" class="cmBtn cmBtn_s wing_pop" value="미리보기"
                                        data-code="<?= $bn_list[$i]['idx'] ?>" data-prv="promotion">
                                <br>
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
                                <a href="/cm/skin/main_visual_promotion_write.php?type=modify&idx=<?= $bn_list[$i]['idx'] ?>&cat_id=<?= $bn_list[$i]['cat_id'] ?>"
                                    class="cmBtn cmBtn_xs cmBtn_modify">수정</a>
                                <input type="button" name="bannerDelete" data-idx="<?= $bn_list[$i]['idx'] ?>"
                                        class="cmBtn cmBtn_xs cmBtn_delete" value="삭제">
                            </td>
                        </tr>
                    <?php } ?>
                <?php } else { ?>
                    <tr>
                        <td colspan="8">검색 결과가 없습니다.</td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
            <div class="pagingArea">
            <?= get_paging(20, $page, $total_page, "?{$qstr}&page=") ?>
            </div>
        </div>
    </div>
</div>

<!--순서지정 popup :S-->
<div class="admCmPop admCmPop_s" id="skin_banner_order_set">
    <div class="admCmPop_inner">
        <div class="areaTit">
            <h1>순서지정</h1>
        </div>
        <div class="mgt20">
            <input type="radio" name="order_bn_site" id="order_bn_site_left" class="cmRadio" value="left" checked>
            <label for="order_bn_site_left" class="cmRadioLabel">좌측</label>
            <input type="radio" name="order_bn_site" id="order_bn_site_right" class="cmRadio" value="right">
            <label for="order_bn_site_right" class="cmRadioLabel">우측</label>
        </div>
        <div class="cmResult mgt0">
            <form method="post" name="saveOrderBannerFrm" id="saveOrderBannerFrm">
                <table class="cmTable tableType2 mgt30" id="bannerOrderRes">
                    <colgroup>
                        <col width="5%">
                        <col width="80%">
                        <col width="10%">
                    </colgroup>
                    <thead>
                    <tr>
                        <th>순서</th>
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
            <input type="button" id="banner_order_close" class="cmBtn cmBtn_m cmBtn_cancel" value="취소">
        </div>
    </div>
</div>
<!--순서지정 popup :E-->
<script src="js/skin_utile.js"></script>
<script src="js/main_visual_promotion.js"></script>