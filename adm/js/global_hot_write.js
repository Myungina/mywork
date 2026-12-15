// 전역 변수
const $id = id => document.getElementById(id);
const pad = n => String(n).padStart(2, '0');
const fmtDate = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} 16:00`;

// 한글 조합 중 maxlength 초과 입력 잘라내기
['sub_ment', 'title', 'sub_ment_m', 'title_m'].forEach(id => {
    const el = $id(id);
    const cut = e => {
        if (e.isComposing || el.value.length <= el.maxLength) return;
        el.value = el.value.slice(0, el.maxLength);
        el.dispatchEvent(new Event('keyup')); // preview.js 갱신
    };
    el.addEventListener('input', cut);
    el.addEventListener('compositionend', cut);
});

// 미리보기 D-day (PHP 계산식과 동일)
const updateDday = () => {
    const end = $id('it_datetime_e').value;
    const txt = !$id('hotdate_set').checked || !end ? '상시'
        : 'D-' + Math.max(0, Math.ceil((new Date(end.replace(' ', 'T')) - Date.now()) / 86400000));
    document.querySelectorAll('.privew_area .event_dday').forEach(el => el.textContent = txt);
};

// 기간
try {
    $.datetimepicker.setLocale('ko');
    $('.in_datetime').datetimepicker({format: 'Y-m-d H:00', scrollMonth: false, scrollInput: false, onChangeDateTime: updateDday});
} catch (e) {
    console.error('datetimepicker', e);
}
if (!$id('it_datetime_s').value) $id('it_datetime_s').value = fmtDate(new Date());

// input 활성 비활성 
document.querySelectorAll('.inputabled').forEach(input => {
    input.addEventListener('change', function () {
        if (!this.checked) return;
        const $type = this.dataset.type;
        const $target = this.dataset.target;

        document.querySelectorAll('.' + $type).forEach(el => el.classList.add('disabled'));
        if ($target) document.querySelectorAll('.' + $target).forEach(el => el.classList.remove('disabled'));

        if (this.value == 'allDay') {
            $id('it_datetime_e').value = '';
        } else if (this.value == 'setdateTime') {
            const nextMonth = new Date();
            nextMonth.setMonth(nextMonth.getMonth() + 1);
            $id('it_datetime_e').value = fmtDate(nextMonth);
        }
        if ($type == 'hot_datetime') updateDday();

        if ($type == 'inputabled_ty') { // 연결 변경 시 기존 값 초기화
            document.querySelectorAll('.addTermsList').forEach(list => list.innerHTML = '');
            document.querySelectorAll('input.setLink').forEach(el => el.value = '');
        }
        $('.admCmPop.active').removeClass('active');
    });
});

// 구분에 따른 테이블 show/hide
const getDevice = () => document.querySelector('input[name="device_type"]:checked').value;
const setDevice = () => {
    const device = getDevice();
    document.querySelectorAll('.pc_only').forEach(el => el.style.display = device == 'mo' ? 'none' : '');
    document.querySelectorAll('.mo_only').forEach(el => el.style.display = device == 'pc' ? 'none' : '');
};
document.querySelectorAll('input[name="device_type"]').forEach(el => el.addEventListener('change', setDevice));
setDevice();

// 배경 노란색 미리보기
$id('is_active_chk').addEventListener('change', function () {
    document.querySelector('.prv_pc').classList.toggle('point', this.checked);
});
 
const getConn =() => document.querySelector('input[name="conn_type"]:checked').value;

// 썸네일
$id('mobile_thum').addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    if (!/\.(jpe?g|png|gif)$/i.test(file.name)) {
        alert('허용되지 않는 파일 형식입니다. (jpg, jpeg, png, gif만 가능)');
        this.value = '';
        return;
    }
    // 사이즈 체크 (write.js 참고) - 282*156만 가능
    const thumSize = [282, 156];
    const fileInput = this;
    const src = URL.createObjectURL(file);
    const img = new Image();
    img.onload = function () {
        if (this.width != thumSize[0] || this.height != thumSize[1]) {
            alert(`${thumSize[0]}*${thumSize[1]} 사이즈만 등록 가능합니다.\n(현재 ${this.width}*${this.height})`);
            fileInput.value = '';
            URL.revokeObjectURL(src);
            return;
        }
        $id('file_info').innerHTML = `<div class="list_img"><span style="margin-right:5px">${file.name}</span></div>`;
        previewImgFn(src, 'hot'); // preview.js
    };
    img.src = src;
});

// 쿠폰/상품 검색 팝업
const optionPop = $id('addOptionPop');
let optionType = '';

const optionSearch = () => {
    $.post('/cm/skin/ajax_visual_select.php', {type: optionType, stx: $id('optionStx').value}, function (res) {
        let addHtml = '';
        if (res && res.length) {
            res.forEach(item => {
                const code = optionType == 'couponlist' ? item.cp_id : item.it_id;
                const name = optionType == 'couponlist' ? item.cp_name : item.it_name;
                addHtml += `
                    <li class="d-flex">
                        <p>[${code}] ${name}</p>
                        <input type="button" class="cmBtn cmBtn_s addListBtn" data-code="${code}" value="추가">
                    </li>`;
            });
        } else {
            addHtml = `<li class="no_list tc">검색 내역이 없습니다.</li>`;
        }
        const optionList = optionPop.querySelector('.addOption');
        optionList.innerHTML = addHtml;
        optionList.classList.toggle('scroll', !!(res && res.length)); 
    });
};

document.querySelectorAll('.btn_optionPop').forEach(btn => {
    btn.addEventListener('click', function () {
        optionType = this.dataset.type;
        $id('optionStx').value = '';
        optionPop.classList.add('active');

        const rect = this.getBoundingClientRect();
        optionPop.style.top = rect.top + window.scrollY + 30 + 'px';
        optionPop.style.left = rect.left + window.scrollX + 'px';
        optionSearch();
    });
});
$id('popup_option_search').addEventListener('click', optionSearch);
$id('optionStx').addEventListener('keydown', e => {
    if (e.key == 'Enter') optionSearch();
});
$id('popup_option_close').addEventListener('click', () => optionPop.classList.remove('active'));

// 등록
optionPop.querySelector('.addOption').addEventListener('click', e => {
    if (!e.target.classList.contains('addListBtn')) return;
    const code = e.target.dataset.code;
    const isCp = optionType == 'couponlist';
    const list = document.querySelector(isCp ? '.couponType_list' : '.freelecType_list');
    if (list.querySelector(`.item_${code}`)) return alert('이미 등록되었습니다.');

    list.insertAdjacentHTML('beforeend', `
        <div class="add_item item_${code}">
            <input type="hidden" name="${isCp ? 'conn_cp[]' : 'conn_lec[]'}" value="${code}">
            ${e.target.previousElementSibling.textContent}
            <span class="cmBtn cmBtn_xs choice-delete">x</span>
        </div>`);
});

// 삭제
document.addEventListener('click', e => {
    if (e.target.classList.contains('choice-delete')) e.target.closest('.add_item').remove();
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

$id('hot_save').addEventListener('click', () => {
    const device = getDevice();
    const conn = getConn();
    const isPc = device != 'mo';
    const isMo = device != 'pc';

    if (!required('it_datetime_s', '시작일을 설정하세요.')) return;
    if ($id('hotdate_set').checked) {
        if (!required('it_datetime_e', '종료일을 설정하세요.')) return;
        if ($id('it_datetime_s').value > $id('it_datetime_e').value) return alert('시작 날짜는 종료 날짜보다 이전이어야 합니다.');
    }
    if (isPc && !required('title', 'PC 타이틀을 입력하세요.')) return;
    if (isMo && !required('title_m', 'MO 타이틀을 입력하세요.')) return;
    if (isMo && !document.querySelector('#file_info .list_img')) return alert('MO 썸네일을 등록하세요.');

    if (conn == 'url') {
        if (isPc && !required('conn_link', 'PC URL을 입력하세요.')) return;
        if (isMo && !required('conn_link_m', 'MO URL을 입력하세요.')) return;
    }
    if (conn == 'cp' && !document.querySelector('.couponType_list .add_item')) return alert('쿠폰을 선택해 주세요.');
    if (conn == 'lec' && !document.querySelector('.freelecType_list .add_item')) return alert('상품을 선택해 주세요.');

    if (confirm($id('hot_save').value + ' 하시겠습니까?')) $id('hotWriteFrm').submit();
});