<?php
    include_once "./_common.php";
    include_once "{$g4['path']}/cm/conf/cm_config.php";
    include_once "{$g4['admin_path']}/admin.head.php";
    include_once "{$g4['path']}/cm/skin/skin_visual_head.php"; /* 비쥬얼관리 헤더 */

    $pd_type = in_array($_GET['pd_type'], ['basic', 'cta']) ? $_GET['pd_type'] : '';
    $where_sql = '';

    if ($pd_type) {
        $where_sql .= " AND pd_type = '$pd_type'";
    }
    if ($sca == 'ing') {
        $where_sql .= " AND s_date <= now() AND (e_date IS NULL OR e_date > now())";
    } else if ($sca == 'expect') {
        $where_sql .= " AND s_date > now()";
    } else if ($sca == 'end') {
        $where_sql .= " AND e_date <= now()";
    }
    if ($stx) {
        $where_sql .= " AND pd_name LIKE '%$stx%'";
    }

    // 페이징
    $rows = 20;
    $page = max(1, (int)$_GET['page']);
    $total_count = sql_fetch("SELECT COUNT(*) AS cnt FROM skin_visual_product WHERE cat_id = '$cat_id' $where_sql")['cnt'];
    $total_page = ceil($total_count / $rows);
    $from_record = ($page - 1) * $rows;

    $pd_list = [];
    $pd_sql = sql_query("SELECT p.*,
            (SELECT it_name FROM cm_lecture_item WHERE it_id = p.pd_it_id) AS it_name,
            DATE_FORMAT(p.create_datetime,'%Y-%m-%d') AS create_date,
            DATE_FORMAT(p.update_datetime,'%Y-%m-%d') AS update_date,
            CASE WHEN p.e_date IS NOT NULL AND p.e_date <= now() THEN '진행종료'
                 WHEN p.s_date > now() THEN '진행예정'
                 ELSE '진행중' END AS status
        FROM skin_visual_product p
        WHERE cat_id = '$cat_id' $where_sql
        ORDER BY p.idx DESC
        LIMIT $from_record, $rows");

        
    while ($row = sql_fetch_array($pd_sql)) {
        $pd_list[] = $row;
    }
    $qstr = "cat_id=$cat_id&tab=$tab&pd_type=$pd_type&sca=$sca&stx=" . urlencode($stx);
?>

<div class="contentArea">
    <div class="cmResult mgt30">
        <h4 class="contentTit mgb20">상품 관리</h4>

        <form method="get" class="bannerSearch" name="bannerSearch" id="bannerSearch">
            <input type="hidden" name="cat_id" value="<?= $cat_id; ?>">
            <input type="hidden" name="tab" id="tab" value="<?= $tab; ?>">
            <table class="cmTable tableType1 mgb50">
                <tr>
                    <th>카드 타입</th>
                    <td>
                        <input type="radio" name="pd_type" id="pd_type_all" class="cmRadio" value="" <?= $pd_type == '' ? 'checked' : '' ?>>
                        <label for="pd_type_all" class="cmRadioLabel">전체</label>
                        <input type="radio" name="pd_type" id="pd_type_basic" class="cmRadio" value="basic" <?= $pd_type == 'basic' ? 'checked' : '' ?>>
                        <label for="pd_type_basic" class="cmRadioLabel">가격타입</label>
                        <input type="radio" name="pd_type" id="pd_type_cta" class="cmRadio" value="cta" <?= $pd_type == 'cta' ? 'checked' : '' ?>>
                        <label for="pd_type_cta" class="cmRadioLabel">CTA타입</label>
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
                <tr>
                    <th>상품명</th>
                    <td class="viewPageType">
                        <input type="text" name="stx" class="w100 cmTextBox" value="<?= htmlspecialchars($stx) ?>" placeholder="상품명을 입력하세요.">
                    </td>
                </tr>
            </table>
            <input type="submit" id="search" class="cmBtn cmBtn_l cmBtn_submit" value="검색">
        </form>

        <div class="cmResult">
            <div class="optionSet">
                <input type="button" id="banner_order" class="banner_order btn_orderset" value="순서지정">
                <a href="/cm/skin/main_visual_product_write.php?cat_id=<?= $cat_id; ?>&tab=<?= $tab; ?>" class="btn_create mgl5">추가</a>
            </div>
            <table class="cmTable tableType2" id="resTable">
                <colgroup>
                    <col width="5%">
                    <col width="6%">
                    <col width="22%">
                    <col width="16%">
                    <col width="9%">
                    <col width="7%">
                    <col width="14%">
                    <col width="14%">
                    <col width="7%">
                </colgroup>
                <thead>
                <tr>
                    <th>No</th>
                    <th>타입</th>
                    <th>상품명</th>
                    <th>상품코드</th>
                    <th>연결</th>
                    <th>상태</th>
                    <th>기간</th>
                    <th>등록/수정</th>
                    <th>관리</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($pd_list) { ?>
                    <?php foreach ($pd_list as $i => $row) { ?>
                        <tr>
                            <td><?= $total_count - $from_record - $i ?></td>
                            <td><?= $row['pd_type'] == 'cta' ? 'CTA' : '가격' ?></td>
                            <td class="tl"><?= htmlspecialchars(str_replace('\n', ' ', $row['pd_name'])) ?></td>
                            <td><?= htmlspecialchars($row['it_name']) ?><br>[<?= $row['pd_it_id'] ?>]</td>
                            <td>
                                <input type="button" name="bannerPrv" class="cmBtn cmBtn_s wing_pop" value="미리보기" data-prv="product" data-code="<?= $row['idx'] ?>">
                                <br>
                                <input type="button" name="bannerUrlChk" class="cmBtn cmBtn_s wing_pop mgt5" value="URL확인" data-code="<?= htmlspecialchars($row['conn_url']) ?>">
                            </td>
                            <td><?= $row['status'] ?></td>
                            <td>
                                <?= $row['s_date'] ?>~<br>
                                <?= $row['e_date'] && $row['e_date'] != '0000-00-00 00:00:00' ? $row['e_date'] : '상시' ?>
                            </td>
                            <td>
                                <?= $row['create_date'] ?>[<?= $row['create_id'] ?>]<br>
                                <?php if ($row['update_date']) { ?>
                                    <?= $row['update_date'] ?>[<?= $row['update_id'] ?>]
                                <?php } ?>
                            </td>
                            <td>
                                <a href="/cm/skin/main_visual_product_write.php?type=modify&idx=<?= $row['idx'] ?>&cat_id=<?= $cat_id ?>" class="cmBtn cmBtn_xs cmBtn_modify">수정</a>
                                <input type="button" data-idx="<?= $row['idx'] ?>" class="cmBtn cmBtn_xs cmBtn_delete" value="삭제">
                            </td>
                        </tr>
                    <?php } ?>
                <?php } else { ?>
                    <tr>
                        <td colspan="9">검색 결과가 없습니다.</td>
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
            <input type="radio" name="order_pd_type" id="order_pd_type_basic" class="cmRadio" value="basic" <?= $pd_type != 'cta' ? 'checked' : '' ?>>
            <label for="order_pd_type_basic" class="cmRadioLabel">가격타입</label>
            <input type="radio" name="order_pd_type" id="order_pd_type_cta" class="cmRadio" value="cta" <?= $pd_type == 'cta' ? 'checked' : '' ?>>
            <label for="order_pd_type_cta" class="cmRadioLabel">CTA타입</label>
        </div>
        <div class="cmResult mgt0">
            <table class="cmTable tableType2 mgt30">
                <colgroup>
                    <col width="10%">
                    <col width="10%">
                    <col width="65%">
                    <col width="15%">
                </colgroup>
                <thead>
                <tr>
                    <th>순서</th>
                    <th>타입</th>
                    <th>상품명</th>
                    <th>상태</th>
                </tr>
                </thead>
                <tbody class="sortOrder banner_order_list"><!--add js--></tbody>
            </table>
        </div>
        <div class="d-flex order_btn_wrap mgt20">
            <input type="button" id="banner_order_create" class="cmBtn cmBtn_m cmBtn_create" value="등록">
            <input type="button" id="banner_order_close" class="cmBtn cmBtn_m cmBtn_cancel" value="취소">
        </div>
    </div>
</div>
<!--순서지정 popup :E-->
<script src="js/skin_utile.js"></script>
<script src="js/main_visual_product.js"></script>
