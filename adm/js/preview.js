// 미리보기 타입별 입력 id → 미리보기 대상
const previewMap = {
    // 배너
    mid_title: {target: '.pre_subTie'},
    big_title: {target: '.pre_Tie', br: true}, // 두줄 <br>태그
    btn_txt: {target: '.prv_btn'},
    // HOT이벤트
    sub_ment: {target: '.prv_pc .event_cate'},
    title: {target: '.prv_pc .event_title'},
    sub_ment_m: {target: '.prv_mo .event_cate'},
    title_m: {target: '.prv_mo .event_title'},
    //프로모션영역
    bn_title: {target: '.promotion_tit', br: true},
    //상품영역
    pd_name: {target: '.pd_card .pd_prv_name', br: true},
    pd_subment: {target: '.pd_card .pd_prv_sub', br: true},
    pd_tag: {target: '.pd_card .pd_prv_tag'},
    pd_cta: {target: '.pd_card .pd_prv_cta'},
    pd_tag_bg: {target: '.pd_card .pd_prv_tag', style: 'backgroundColor'},
};

//비쥬얼 배너 미리보기 (값이 없으면 data-def 기본문구)
Object.keys(previewMap).forEach(id => {
    const el = document.getElementById(id);
    const target = document.querySelector(previewMap[id].target);
    if (!el || !target) return;
    const {br, style} = previewMap[id];

    const render = function () {
        if (style) return target.style[style] = this.value;
        let val = this.maxLength > 0 ? this.value.slice(0, this.maxLength) : this.value; // 한글 조합 중 초과분 제외
        if (!val && this.dataset.def !== undefined) val = this.dataset.def;
        target.textContent = val;
        if (br) target.innerHTML = target.innerHTML.replace(/\n/g, '<br>');
    };
    el.addEventListener('keyup', render);
    el.addEventListener('input', render);
    if (style || el.dataset.def !== undefined) render.call(el); // 초기 렌더
});

//이미지 첨부시 미리보기 삽입
const previewImgFn = (imgsrc, type) => {
    if (type == 'hot') { // HOT이벤트 MO 썸네일
        document.querySelector('.prv_mo img').src = imgsrc;
        return;
    }
    const $target = document.querySelector('.prv_inner');
    $target.style.backgroundImage = `url(${imgsrc})`;
    $target.style.backgroundSize = 'cover';
    $target.style.backgroundRepeat = 'no-repeat';
};

//HOT이벤트 D-day (종료일 기준, 없으면 상시)
const hotEndDate = document.getElementById('it_datetime_e');
if (hotEndDate && document.querySelector('.prv_pc, .prv_mo')) {
    const setDday = () => {
        const end = hotEndDate.value;
        const txt = end
            ? 'D-' + Math.max(0, Math.ceil((new Date(end.replace(' ', 'T')) - new Date()) / 86400000))
            : '상시';
        document.querySelectorAll('.prv_pc .event_dday, .prv_mo .event_dday').forEach(el => el.textContent = txt);
    };
    hotEndDate.addEventListener('change', setDday);
    document.querySelectorAll('input[name="hotDate"]').forEach(el => el.addEventListener('change', setDday));
}
