//상품 카드 등록/수정
const $id = id => document.getElementById(id);
const pad = n => String(n).padStart(2, '0');
const fmtDate = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} 00:00`;
const form = $id('skinBnCre');

// 타입별 입력 제한 [1줄 글자수, 줄수, placeholder, 미리보기 기본문구]
const LIMIT = {
    basic: {
        pd_name: [8, 2, '1줄당 8자 이내로 최대 2줄까지 입력하세요', '상품명을\n입력하세요'],
        pd_subment: [15, 1, '15자 이내로 입력하세요', '대표 혜택을 입력하세요'],
    },
    cta: {
        pd_name: [10, 2, '1줄당 10자 이내로 최대 2줄까지 입력하세요', '상품명을 최대 2줄\n입력하세요'],
        pd_subment: [18, 2, '1줄당 18자 이내로 최대 2줄까지 입력하세요', '대표 혜택을 입력하세요\n최대 2줄 1줄당 18자 이내'],
    },
};
const pdType = () => form.pd_type.value;
const prv = sel => document.querySelector('.pd_card ' + sel);

// 글자수/줄수 제한 
const renderText = function (e) {
    if (e && e.isComposing) return; // 한글 조합 중에는 자르지 않음
    const cfg = LIMIT[pdType()][this.id];
    if (cfg) {
        const [max, line] = cfg;
        const lines = this.value.split('\n');
        const over = lines.length > line || lines.some(l => l.length > max);
        if (over) this.value = lines.slice(0, line).map(l => l.slice(0, max)).join('\n');
        this.parentElement.querySelector('.warning').textContent =
            over ? `1줄당 ${max}자 이내, ${line}줄까지만 입력할 수 있습니다.` : '';
    }
    this.dispatchEvent(new Event('keyup')); 
};
document.querySelectorAll('.limitText').forEach(el => {
    el.addEventListener('input', renderText);
    el.addEventListener('compositionend', renderText);
});

// 태그 배경색 코드 표시
$id('pd_tag_bg').addEventListener('input', () => $id('pd_tag_bg_txt').textContent = $id('pd_tag_bg').value.toUpperCase());

// CTA 상품태그 자동/수동
const isManual = () => $id('pd_tag_manual').checked;
const manualTags = () => [...document.querySelectorAll('.pd_tag_m')].map(el => el.value.trim()).filter(Boolean);
let pdInfo = null;
const renderBadges = () => {
    prv('.pd_prv_badges').innerHTML = isManual() ? pdTagHtml(manualTags()) : pdBadgeHtml(pdInfo); // skin_utile.js
};
document.querySelectorAll('[name=pd_tag_mode]').forEach(el => el.addEventListener('change', () => {
    document.querySelector('.pd_tag_manual_box').style.display = isManual() ? '' : 'none';
    renderBadges();
}));
document.querySelectorAll('.pd_tag_m').forEach(el => el.addEventListener('input', renderBadges));

// 연결상품 가격/뱃지
const renderProduct = info => {
    pdInfo = info;
    renderBadges();
    prv('.pd_prv_dc_label').textContent = info ? info.discount_label : '할인 적용가';
    //prv('.pd_prv_dc_txt').textContent = info ? info.discount_text : ''; // 쿠폰 타입에 따라 10% / 3만원
    prv('.pd_prv_origin').textContent = info ? (info.discount_origin_price ? info.discount_origin_price + '원' : '') : '상품을 등록하세요';
    prv('.pd_prv_origin').classList.toggle('is_price', !!info);
    prv('.pd_prv_price b').textContent = (info ? info.formatted_final_price : '0') + '원';
};
const loadProduct = code => {
    if (!code) return renderProduct(null);
    $.post('/cm/skin/ajax_visual_select.php', {type: 'pdinfo', stx: code}, res => renderProduct(res || null));
};

// 카드 타입 변경 
const renderType = () => {
    const type = pdType();
    form.classList.toggle('is_cta', type == 'cta');
    document.querySelectorAll('.type_basic input, .type_cta input').forEach(el => {
        el.disabled = !el.closest(type == 'cta' ? '.type_cta' : '.type_basic');
    });
    ['pd_name', 'pd_subment'].forEach(id => {
        $id(id).placeholder = LIMIT[type][id][2];
        $id(id).dataset.def = LIMIT[type][id][3]; // preview.js 기본문구
        renderText.call($id(id));
    });
};
document.querySelectorAll('[name=pd_type]').forEach(el => el.addEventListener('change', renderType));

// 기간
try {
    $.datetimepicker.setLocale('ko');
    $('.in_datetime').datetimepicker({format: 'Y-m-d H:00', scrollMonth: false, scrollInput: false});
} catch (e) {
    console.error('datetimepicker', e);
}
if (!$id('it_datetime_s').value) $id('it_datetime_s').value = fmtDate(new Date());

document.querySelectorAll('.inputabled').forEach(input => {
    input.addEventListener('change', function () {
        if (!this.checked) return;
        document.querySelectorAll('.' + this.dataset.type).forEach(el => el.classList.add('disabled'));
        if (this.dataset.target) document.querySelectorAll('.' + this.dataset.target).forEach(el => el.classList.remove('disabled'));

        if (this.value == 'allDay') {
            $id('it_datetime_e').value = '';
        } else {
            const nextMonth = new Date();
            nextMonth.setMonth(nextMonth.getMonth() + 1);
            $id('it_datetime_e').value = fmtDate(nextMonth);
        }
    });
});

// 상품 검색 팝업
const optionPop = $id('addOptionPop');
// 페이징
const renderPaging = (page, totalPage) => {
    const area = optionPop.querySelector('.pagingArea');
    area.style.display = totalPage > 1 ? 'flex' : 'none';
    if (totalPage <= 1) return;
    const start = Math.floor((page - 1) / 10) * 10 + 1;
    const end = Math.min(start + 9, totalPage);
    let html = '';
    for (let n = start; n <= end; n++) {
        html += `<li><a href="javascript:void(0)" class="pagingAreaNumPn ${n === page ? 'active' : ''}" data-num="${n}">${n}</a></li>`;
    }
    area.querySelector('.pageNumber').innerHTML = html;
    $id('page_prev').dataset.num = start > 1 ? start - 1 : '';
    $id('page_next').dataset.num = end < totalPage ? end + 1 : '';
};

const optionSearch = (page = 1) => {
    $.post('/cm/skin/ajax_visual_select.php', {type: 'pdlist', stx: $id('optionStx').value, page}, function (res) {
        const list = optionPop.querySelector('.addOption');
        list.innerHTML = '';
        renderPaging(Number(res.page), Number(res.total_page));
        (res.list || []).forEach(item => {
            const li = document.createElement('li');
            li.className = 'd-flex';
            li.innerHTML = `<p></p><input type="button" class="cmBtn cmBtn_s addListBtn" value="추가">`;
            li.querySelector('p').textContent = `[${item.it_id}] ${item.it_name}`;
            Object.assign(li.querySelector('.addListBtn').dataset, {code: item.it_id, name: item.it_name});
            list.appendChild(li);
        });
        if (!list.children.length) list.innerHTML = `<li class="no_list tc">검색 내역이 없습니다.</li>`;
    });
};
optionPop.querySelector('.pagingArea').addEventListener('click', e => {
    const btn = e.target.closest('.pagingAreaNumPn');
    if (btn && btn.dataset.num) optionSearch(Number(btn.dataset.num));
});

document.querySelector('.btn_optionPop').addEventListener('click', function () {
    $id('optionStx').value = '';
    optionPop.classList.add('active');
    const rect = this.getBoundingClientRect();
    optionPop.style.top = rect.top + window.scrollY + 30 + 'px';
    optionPop.style.left = rect.left + window.scrollX + 'px';
    optionSearch();
});
$id('popup_option_search').addEventListener('click', () => optionSearch());
$id('optionStx').addEventListener('keydown', e => {
    if (e.key == 'Enter') optionSearch();
});
$id('popup_option_close').addEventListener('click', () => optionPop.classList.remove('active'));

// 상품 선택
optionPop.querySelector('.addOption').addEventListener('click', e => {
    if (!e.target.classList.contains('addListBtn')) return;
    const {code, name} = e.target.dataset;
    const item = document.createElement('div');
    item.className = 'add_item';
    item.innerHTML = `<input type="hidden" name="pd_it_id"><span></span> <span class="cmBtn cmBtn_xs choice-delete">x</span>`;
    item.querySelector('input').value = code;
    item.querySelector('span').textContent = `[${code}] ${name}`;
    document.querySelector('.productType_list').replaceChildren(item);
    loadProduct(code);
    optionPop.classList.remove('active');
});

document.addEventListener('click', e => {
    if (!e.target.classList.contains('choice-delete')) return;
    e.target.closest('.add_item').remove();
    renderProduct(null);
});

// 취소/목록
document.querySelectorAll('.back_history').forEach(btn => {
    btn.addEventListener('click', () => {
        if (confirm('취소하시겠습니까?')) history.back();
    });
});

// 등록 유효성
const required = (id, msg) => {
    if ($id(id).value.trim()) return true;
    alert(msg);
    $id(id).focus();
    return false;
};
// LIMIT 줄수만큼 모든 줄 입력 필수 (1줄 칸은 빈값만 체크)
const requiredLines = (id, name) => {
    const line = LIMIT[pdType()][id][1];
    const lines = $id(id).value.split('\n');
    if (line < 2) return required(id, `${name}을(를) 입력하세요.`);
    if (lines.length >= line && lines.slice(0, line).every(l => l.trim())) return true;
    alert(`${name}을(를) ${line}줄로 입력하세요.`);
    $id(id).focus();
    return false;
};

$id('skin_bn_create').addEventListener('click', () => {
    const isCta = pdType() == 'cta';
    if (!requiredLines('pd_name', '상품명')) return;
    if (!requiredLines('pd_subment', '대표혜택')) return;
    if (isCta ? !required('pd_cta', 'CTA 문구를 입력하세요.') : !required('pd_tag', '태그를 입력하세요.')) return;
    if (isCta && isManual() && !manualTags().length) return alert('상품태그를 1개 이상 입력하세요.');
    // CTA타입 저장값: CTA문구||태그1||태그2||태그3 (자동이면 CTA문구만)
    $id('pd_cta_val').value = [$id('pd_cta').value.replace(/\|/g, ''), ...(isManual() ? manualTags().map(t => t.replace(/\|/g, '')) : [])].join('||');
    if (!(isCta && isManual()) && !document.querySelector('.productType_list .add_item')) return alert('연결상품을 등록하세요.');

    if (!required('it_datetime_s', '시작일을 설정하세요.')) return;
    if ($id('bndate_set').checked) {
        if (!required('it_datetime_e', '종료일을 설정하세요.')) return;
        if ($id('it_datetime_s').value > $id('it_datetime_e').value) return alert('시작 날짜는 종료 날짜보다 이전이어야 합니다.');
    }
    if (!required('conn_url', 'URL을 입력하세요.')) return;

    if (confirm($id('skin_bn_create').value + ' 하시겠습니까?')) form.submit();
});

// 초기 렌더 (수정 시 기존 연결상품 가격/뱃지 조회)
renderType();
loadProduct(form.pd_it_id && form.pd_it_id.value);
