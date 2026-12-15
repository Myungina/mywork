const $id = id => document.getElementById(id);
const pad = n => String(n).padStart(2, '0');
const fmtDate = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} 00:00`;
const IMG_SIZE = [539, 162];
const TITLE_MAX = 10;  // 1줄 글자수
const TITLE_LINE = 2;  // 최대 줄수

// 기간
try {
    $.datetimepicker.setLocale('ko');
    $('.in_datetime').datetimepicker({format: 'Y-m-d H:00', scrollMonth: false, scrollInput: false});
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

        if ($type == 'inputabled_ty') { // 연결 변경 시 기존 값 초기화
            document.querySelectorAll('.addTermsList').forEach(list => list.innerHTML = '');
            $id('conn_url').value = '';
        }
        $('.admCmPop.active').removeClass('active');
    });
});

// 타이틀 : 1줄당 10자, 2줄 제한
const titleEl = $id('bn_title');
const renderTitle = e => {
    if (e && e.isComposing) return; // 한글 조합 중에는 자르지 않음
    const lines = titleEl.value.split('\n');
    const limited = lines.slice(0, TITLE_LINE).map(line => line.slice(0, TITLE_MAX));
    const over = lines.length > TITLE_LINE || lines.some(line => line.length > TITLE_MAX);
    if (over) titleEl.value = limited.join('\n');
    titleEl.parentElement.querySelector('.warning').textContent =
        over ? `최대 ${TITLE_MAX}글자 이내, ${TITLE_LINE}줄까지만 입력할 수 있습니다.` : '';
    titleEl.dispatchEvent(new Event('keyup'));
};
titleEl.addEventListener('input', renderTitle);
titleEl.addEventListener('compositionend', renderTitle);

// 이미지 + 미리보기
const prvInner = document.querySelector('.promotion_bn');
$id('conn_img').addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    if (!/\.(jpe?g|png|gif)$/i.test(file.name)) {
        alert('허용되지 않는 파일 형식입니다. (jpg, jpeg, png, gif만 가능)');
        this.value = '';
        return;
    }
    const fileInput = this;
    const src = URL.createObjectURL(file);
    const img = new Image();
    img.onload = function () {
        if (this.width > IMG_SIZE[0] || this.height != IMG_SIZE[1]) {
            alert(`${IMG_SIZE[0]}*${IMG_SIZE[1]} 사이즈만 등록 가능합니다.\n(현재 ${this.width}*${this.height})`);
            fileInput.value = '';
            URL.revokeObjectURL(src);
            return;
        }
        $id('file_info').innerHTML = `<div class="list_img"><span style="margin-right:5px">${file.name}</span>`
            + `<button type="button" class="cmBtn cmBtn_xs bg-black" id="uploadedFileDelBtn">X</button></div>`;
        prvInner.style.backgroundImage = `url(${src})`;
    };
    img.src = src;
});

// 이미지 삭제
$id('file_info').addEventListener('click', e => {
    if (e.target.id != 'uploadedFileDelBtn') return;
    e.preventDefault();
    $id('conn_img').value = '';
    $id('file_info').innerHTML = '';
    prvInner.style.backgroundImage = 'none';
});

// 쿠폰/상품 검색 팝업
const optionPop = $id('addOptionPop');
let optionType = '';

const optionSearch = () => {
    $.post('/cm/skin/ajax_visual_select.php', {type: optionType, stx: $id('optionStx').value}, function (res) {
        let addHtml = '';
        if (res && res.length) {
            res.forEach(item => {
                const isCp = optionType == 'couponlist';
                const code = isCp ? item.cp_id : item.it_id;
                const name = isCp ? `${item.cp_name} [${Number(item.cp_price).toLocaleString()}할인]` : item.it_name;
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

// 쿠폰/상품 추가
optionPop.querySelector('.addOption').addEventListener('click', e => {
    if (!e.target.classList.contains('addListBtn')) return;
    const code = e.target.dataset.code;
    const isCp = optionType == 'couponlist';
    const list = document.querySelector(isCp ? '.couponType_list' : '.freelecType_list');
    if (list.querySelector(`.item_${code}`)) return alert('이미 등록되었습니다.');

    list.insertAdjacentHTML('beforeend', `
        <div class="add_item">
            <div class="item_${code}">
                <input type="hidden" name="${isCp ? 'conn_cp[]' : 'conn_lec[]'}" value="${code}">
                ${e.target.previousElementSibling.textContent}
                <span class="cmBtn cmBtn_xs choice-delete">x</span>
            </div>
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

$id('skin_bn_create').addEventListener('click', () => {
    const titleLines = titleEl.value.split('\n');
    if (titleLines.length < 2 || !titleLines[0].trim() || !titleLines[1].trim()) {
        alert('타이틀을 2줄로 입력하세요.');
        titleEl.focus();
        return;
    }
    if (!document.querySelector('#file_info .list_img')) return alert('이미지를 등록하세요.');

    if (!required('it_datetime_s', '시작일을 설정하세요.')) return;
    if ($id('bndate_set').checked) {
        if (!required('it_datetime_e', '종료일을 설정하세요.')) return;
        if ($id('it_datetime_s').value > $id('it_datetime_e').value) return alert('시작 날짜는 종료 날짜보다 이전이어야 합니다.');
    }

    if ($id('bn_link_set').checked && !required('conn_url', 'URL을 입력하세요.')) return;
    if ($id('bn_coupon_set').checked && !document.querySelector('.couponType_list .add_item')) return alert('쿠폰을 선택해 주세요.');
    if ($id('bn_freelec_set').checked && !document.querySelector('.freelecType_list .add_item')) return alert('상품을 선택해 주세요.');

    if (confirm($id('skin_bn_create').value + ' 하시겠습니까?')) $id('skinBnCre').submit();
});
