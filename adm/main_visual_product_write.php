<?php
    include_once "./_common.php";
    include_once "{$g4['path']}/cm/conf/cm_config.php";
    include_once "{$g4['admin_path']}/admin.head.php";

    $write_type = $_GET['type']; //등록/수정 구분
    $idx = (int)$_GET['idx'];
    $pd = [];

    if ($write_type == "modify" && $idx) {
        $pd = sql_fetch("SELECT p.*,
                            DATE_FORMAT(p.s_date,'%Y-%m-%d %H:%i') AS s_date,
                            DATE_FORMAT(p.e_date,'%Y-%m-%d %H:%i') AS e_date
                         FROM skin_visual_product p
                         WHERE p.idx = '$idx'");
        $pd_it_name = $pd['pd_it_id'] ? sql_fetch("SELECT it_name FROM cm_lecture_item WHERE it_id = '{$pd['pd_it_id']}'")['it_name'] : ''; // 가격/뱃지는 JS에서 pdinfo API로 조회
    }
    $is_cta = $pd['pd_type'] == 'cta';
    // CTA타입 pd_tag = 'CTA문구||태그1||태그2||태그3' (태그 없으면 자동)
    $cta_parts = $is_cta ? explode('||', $pd['pd_tag']) : [''];
    $cta_txt = array_shift($cta_parts);
    $is_manual = count($cta_parts) > 0;
    $has_edate = $pd['e_date'] && $pd['e_date'] != '0000-00-00 00:00';
    $nl = function ($v) { return htmlspecialchars(str_replace('\n', "\n", $v)); };
?>
<script src="/js/customscroll/jquery.mCustomScrollbar.js"></script>
<script src="../../js/datetimepicker/jquery.datetimepicker.full.min.js"></script>
<link rel="stylesheet" href="/js/customscroll/jquery.mCustomScrollbar.css">
<link rel="stylesheet" href="../../js/datetimepicker/jquery.datetimepicker.min.css">
<link rel="stylesheet" href="../../adm/css/layout/page/skin_visual.css"/>
<div id="container" class="container">
    <div class="contentArea">
        <div class="areaTit d-flex between">
            <h1><?= $write_type == 'modify' ? '상품 수정' : '상품 등록' ?></h1>
            <a href="javascript:void(0)" class="fl cmBtn_xs back_history">목록</a>
        </div>

        <form method="post" class="skinBnCre <?= $is_cta ? 'is_cta' : '' ?>" name="skinBnCre" id="skinBnCre" action="ajax_visual_insert.php">
            <input type="hidden" name="target" value="product">
            <input type="hidden" name="write_type" value="<?= $write_type ?>">
            <input type="hidden" name="cat_id" id="cat_id" value="<?=$cat_id;?>">
            <input type="hidden" name="write_idx" value="<?= $pd['idx'] ?>">
            <table class="cmTable tableType1">
                <tr>
                    <th>카드 타입</th>
                    <td>
                        <input type="radio" name="pd_type" id="pd_type_basic" class="cmRadio" value="basic" <?= $is_cta ? '' : 'checked' ?>>
                        <label for="pd_type_basic" class="cmRadioLabel">가격타입</label>
                        <input type="radio" name="pd_type" id="pd_type_cta" class="cmRadio" value="cta" <?= $is_cta ? 'checked' : '' ?>>
                        <label for="pd_type_cta" class="cmRadioLabel">CTA타입</label>
                    </td>
                </tr>
                <tr>
                    <th>상품명</th>
                    <td>
                        <textarea name="pd_name" id="pd_name" class="cmTextBox w50 limitText" rows="2"><?= $nl($pd['pd_name']) ?></textarea>
                        <p class="warning" style="color: red;"></p>
                    </td>
                </tr>
                <tr>
                    <th>대표혜택</th>
                    <td>
                        <textarea name="pd_subment" id="pd_subment" class="cmTextBox w50 limitText" rows="2"><?= $nl($pd['pd_subment']) ?></textarea>
                        <p class="warning" style="color: red;"></p>
                    </td>
                </tr>
                <tr class="type_basic">
                    <th>태그</th>
                    <td>
                        <input type="text" name="pd_tag" id="pd_tag" class="cmTextBox w50 limitText" maxlength="15" data-def="태그를 입력하세요"
                               placeholder="15자 이내로 입력해주세요" value="<?= $is_cta ? '' : htmlspecialchars($pd['pd_tag']) ?>">
                        <label class="pd_color_box">
                            <input type="color" name="pd_tag_bg" id="pd_tag_bg" value="<?= $pd['pd_tag_bg'] ?: '#6281EF' ?>">
                            <span id="pd_tag_bg_txt"><?= strtoupper($pd['pd_tag_bg'] ?: '#6281EF') ?></span>
                        </label>
                    </td>
                </tr>
                <tr class="type_cta">
                    <th>상품태그</th>
                    <td>
                        <input type="radio" name="pd_tag_mode" id="pd_tag_auto" class="cmRadio" value="auto" <?= $is_manual ? '' : 'checked' ?>>
                        <label for="pd_tag_auto" class="cmRadioLabel">자동 (연결상품 등록 필수)</label>
                        <input type="radio" name="pd_tag_mode" id="pd_tag_manual" class="cmRadio" value="manual" <?= $is_manual ? 'checked' : '' ?>>
                        <label for="pd_tag_manual" class="cmRadioLabel">수동 (직접 입력)</label>
                        <div class="pd_tag_manual_box mgt5" <?= $is_manual ? '' : 'style="display:none"' ?>>
                            <?php for ($i = 0; $i < 3; $i++) { ?>
                                <input type="text" class="cmTextBox pd_tag_m" maxlength="6" placeholder="태그<?= $i + 1 ?>" value="<?= htmlspecialchars($cta_parts[$i]) ?>">
                            <?php } ?>
                        </div>
                    </td>
                </tr>
                <tr class="type_cta">
                    <th>CTA</th>
                    <td>
                        <input type="hidden" name="pd_tag" id="pd_cta_val">
                        <input type="text" id="pd_cta" class="cmTextBox w50 limitText" maxlength="12" data-def="CTA문구를 입력하세요"
                               placeholder="12자 이내로 입력하세요" value="<?= htmlspecialchars($cta_txt) ?>">
                    </td>
                </tr>
                <tr>
                    <th>연결상품</th>
                    <td>
                        <input type="button" class="cmBtn cmBtn_s btn_optionPop" data-type="pdlist" value="상품등록">
                        <div class="addTermsList productType_list">
                            <?php if ($pd['pd_it_id']) { ?>
                                <div class="add_item">
                                    <input type="hidden" name="pd_it_id" value="<?= $pd['pd_it_id'] ?>">
                                    [<?= $pd['pd_it_id'] ?>] <?= htmlspecialchars($pd_it_name) ?>
                                    <span class="cmBtn cmBtn_xs choice-delete">x</span>
                                </div>
                            <?php } ?>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th>기간</th>
                    <td>
                        <input type="radio" name="bnDate" id="bndate_all" class="cmRadio inputabled" value="allDay" data-type="bn_datetime" <?= $has_edate ? '' : 'checked' ?>>
                        <label for="bndate_all" class="cmRadioLabel">상시</label>
                        <input type="radio" name="bnDate" id="bndate_set" class="cmRadio inputabled" value="setdateTime" data-type="bn_datetime" data-target="setday" <?= $has_edate ? 'checked' : '' ?>>
                        <label for="bndate_set" class="cmRadioLabel">기간 설정</label>
                        <input type="text" name="s_date" id="it_datetime_s" value="<?= $pd['s_date'] ?>" class="in_datetime datetimepickerIn" size=10 readonly> ~
                        <input type="text" name="e_date" id="it_datetime_e" value="<?= $has_edate ? $pd['e_date'] : '' ?>"
                               class="in_datetime bn_datetime setday datetimepickerIn <?= $has_edate ? '' : 'disabled' ?>" size=10 readonly>
                    </td>
                </tr>
                <tr>
                    <th>URL</th>
                    <td>
                        <div class="banner_rel">
                            <input type="text" name="conn_url" id="conn_url" value="<?= htmlspecialchars($pd['conn_url']) ?>" class="cmTextBox w50" placeholder="연결 URL을 입력하세요">
                            <div class="select_box_area mgl5">
                                <p class="select_txt linkTargetType"><?= $pd['link_target'] == '_self' ? 'Self(현재창)' : 'Blank(새창)' ?></p>
                                <ul class="clear-after basic_select">
                                    <li>
                                        <input type="radio" name="link_target" id="linkTarget_blank" class="cmRadio" value="_blank" <?= $pd['link_target'] != '_self' ? 'checked' : '' ?>>
                                        <label for="linkTarget_blank" class="cmLabelListType">Blank(새창)</label>
                                    </li>
                                    <li>
                                        <input type="radio" name="link_target" id="linkTarget_self" class="cmRadio" value="_self" <?= $pd['link_target'] == '_self' ? 'checked' : '' ?>>
                                        <label for="linkTarget_self" class="cmLabelListType">Self(현재창)</label>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th>미리보기</th>
                    <td>
                        <div class="pd_prv_wrap">
                            <div class="pd_card_wrap">
                                <div class="pd_card">
                                    <span class="pd_prv_tag type_basic"></span>
                                    <div class="pi-badges pd_prv_badges type_cta"></div>
                                    <h3 class="pd_prv_name"></h3>
                                    <p class="pd_prv_sub"></p>
                                    <div class="pd_prv_price_area type_basic">
                                        <p class="pd_prv_dc"><span class="pd_prv_dc_label"></span> <b class="pd_prv_dc_txt"></b></p>
                                        <p class="pd_prv_origin"></p>
                                        <p class="pd_prv_price"><b>0원</b></p>
                                    </div>
                                    <span class="pd_prv_cta type_cta"></span>
                                </div>
                            </div>
                            <p class="pd_prv_info">
                                ※ 등록된 상품이 3개 이하일경우 다르게 보일 수 있습니다.<br>
                                ※ 가격 / 상품 특징은 연결상품 등록 후 확인이 가능합니다. 
                            </p>
                        </div>
                    </td>
                </tr>
            </table>
            <div class="d-flex order_btn_wrap mgt20">
                <input type="button" id="skin_bn_create" class="cmBtn cmBtn_m cmBtn_create" value="<?= $write_type == 'modify' ? '수정' : '등록' ?>">
                <input type="button" class="cmBtn cmBtn_m cmBtn_cencle back_history" value="취소">
            </div>
        </form>
    </div>

    <!-- 상품 검색 popup -->
    <div class="admCmPop admCmPop_s" id="addOptionPop">
        <div class="admCmPop_inner">
            <div class="search_area">
                <div class="d-flex mgb20">
                    <input type="text" id="optionStx" class="cmTextBox w100 mgr5" placeholder="이름 or 코드를 입력해 주세요">
                    <input type="button" id="popup_option_search" class="cmBtn cmBtn_m cmBtn_submit" value="검색">
                </div>
            </div>
            <ul class="list addOption"><!--add js --></ul>
            <div class="d-flex pagingArea" style="display:none;">
                <a href="javascript:void(0)" class="num-btn prev pagingAreaNumPn" id="page_prev" data-num=""><</a>
                <ul class="pageNumber d-flex"></ul>
                <a href="javascript:void(0)" class="num-btn next pagingAreaNumPn" id="page_next" data-num="">></a>
            </div>
            <div class="d-flex order_btn_wrap mgt10">
                <input type="button" id="popup_option_close" class="cmBtn cmBtn_m cmBtn_create" value="확인">
            </div>
        </div>
    </div>
</div>
<script src="js/skin_utile.js"></script>
<script src="js/preview.js"></script>
<script src="js/main_visual_product_write.js"></script>
