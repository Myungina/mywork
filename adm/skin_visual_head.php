<?php
include_once("./_common.php");
include_once("./admin.head.php");
// init.
$nowDate = date("Y-m-d [H:i]"); // 현재 시각
$tab = $_GET['tab'];
$sca = $_GET['sca'];
$stx = trim($_GET['stx']);
$cat_id = $_GET['cat_id'];

$catgory_sql = sql_query("SELECT 
                    cat_id, cat_name
                FROM 
                    cm_lecture_category
                WHERE 
                    (LENGTH(cat_id) > 3 AND LENGTH(cat_id) <= 6) 
                    AND view_use = '1' AND in_use = '1' AND paid_type = 'Y'
                    AND (cat_id LIKE '001%' OR cat_id LIKE '003%' OR cat_id LIKE '005%') /* 자격증/금융/학위 카테고리만 해당 */
                    ORDER BY cat_name, cat_id");


$cate_name_sql = sql_fetch("SELECT cat_name FROM cm_lecture_category WHERE cat_id = '$cat_id' ");
$cate_name = $cate_name_sql['cat_name'];

$tab_sql = sql_query("SELECT idx,`order`,subject FROM skin_visual_tab WHERE cat_id = '$cat_id' ORDER BY `order` ASC");
while ($row = sql_fetch_array($tab_sql)) {
    $bn_tab_list[] = $row;
}
$tab_name_sql = sql_fetch("SELECT idx , subject FROM skin_visual_tab WHERE cat_id='$cat_id' ORDER BY `order` ASC LIMIT 1 ");
$tab_name = $tab_name_sql['subject'];
$tab_idx = $tab_name_sql['idx'];
if ($tab == '') {
    $tab = $tab_idx;
}
?>

<link rel="stylesheet" href="../../adm/css/layout/page/skin_visual.css"/>
<div class="contentArea">
    <div class="areaTit">
        <h1>카테고리 메인 비쥬얼 관리</h1>
    </div>
    <input type="hidden" name="cat_id" id="cat_id" value="<?= $cat_id; ?>">
    <form method="get" class="catIdSearchArea" name="catIdSearch" id="catIdSearch">
        <input type="hidden" name="parent_idx" class="parent_idx" value="<?= $tab ?>">
        <table class="cmTable tableType1">
            <tr>
                <th>카테고리 선택</th>
                <td>
                    <div class="select_box_area">
                        <p class="select_txt category_selected"><?= $cate_name ? $cate_name : '카테고리 선택'; ?></p>
                        <div class="basic_select">
                        <div class="seacher_wrap">
                            <input type="text" name="sch_cate" id="A_0" class="cmTextBox sch_cate" placeholder="검색어를 입력해주세요.">
                        </div>
                        <ul class="clear-after selectBox_scroll scroll">
                            <?php while ($row = sql_fetch_array($catgory_sql)) { ?>
                                <li>
                                    <a href="/cm/skin/main_visual.php?cat_id=<?= $row['cat_id'] ?>"
                                        class="select_link <?= $row['cat_id'] == $cat_id ? "selected" : '' ?>">
                                        [<?= $row['cat_id'] ?>] <?= $row['cat_name'] ?>
                                    </a>
                                </li>
                            <?php } ?>
                        </ul>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <th>영역 선택</th>
                <td>
                    <a href="<?=$g4['path']?>/cm/skin/main_visual.php?cat_id=<?=$cat_id?>" onclick="if(!document.getElementById('cat_id').value){alert('카테고리를 선택해주세요');return false;}" class="link_btn <?=$filenamepath=='main_visual'?'is_active' : ''?>">비쥬얼 배너관리</a>
                    <a href="<?=$g4['path']?>/cm/skin/main_visual_promotion.php?cat_id=<?=$cat_id?>" onclick="if(!document.getElementById('cat_id').value){alert('카테고리를 선택해주세요');return false;}" class="link_btn <?=$filenamepath=='main_visual_promotion'?'is_active' : ''?>">프로모션관리</a>
                    <a href="<?=$g4['path']?>/cm/skin/main_visual_product.php?cat_id=<?=$cat_id?>" onclick="if(!document.getElementById('cat_id').value){alert('카테고리를 선택해주세요');return false;}" class="link_btn <?=$filenamepath=='main_visual_product'?'is_active' : ''?>">상품영역 관리</a>
                </td>
            </tr>
        </table>
    </form>
</div>