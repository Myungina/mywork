import setSlide from '../../../../../js/sideUtility/popupSlide.js';

window.addEventListener('load', () => {
    new setSlide().init();

    document.querySelectorAll('.cmPopupContainer').forEach((popup) => {
        initPopup(popup);
    });

    //무료강의 다운받기
    document.querySelectorAll('.popup_get_product').forEach((btn) => {
        btn.addEventListener('click', () => applyFreeLecture(btn));
    });
});

//팝업 노출 여부 + 닫기/열지않기/빈 링크 처리
const initPopup = (popup) => {
    const cookieName = '#' + popup.id;
    //htm 파일에서 for문이 돌지 않으면 체크를 못해서..여기서함
    const hasSlide = popup.querySelector('.swiper-slide:not(.swiper-slide-duplicate)');

    if (!hasSlide) {
        popup.remove();
        return;
    }
    if (get_cookie(cookieName) === 'done') {
        popup.style.display = 'none';
        return;
    }
    popup.style.display = 'block';

    popup.addEventListener('click', (event) => {
        const link = event.target.closest('a');
        if (link && ['', '#', null].includes(link.getAttribute('href'))) {
            event.preventDefault();
        }

        const cookieBtn = event.target.closest('.cmCookieSave');
        if (cookieBtn) {
            set_cookie(cookieName, 'done', cookieBtn.dataset.type * 24); //1: 오늘하루, 7: 7일간, 30: 30일간
        }
        if (cookieBtn || event.target.closest('.cmPopupClose')) {
            popup.remove();
        }
    });
};

//무료강의 신청 (data-get-code="상품코드,상품코드||카테고리||수강기간")
const applyFreeLecture = async (btn) => {
    if (btn.dataset.loading) return; 

    const [itId, catId, itopt] = (btn.dataset.getCode || '').split('||');
    if (!itId || !catId) {
        alert('오류! 인수에 빈 값이 있습니다(8956)');
        return;
    }

    btn.dataset.loading = '1';
    const mbId = document.getElementById('mb_id')?.value || '';

    const results = await Promise.allSettled(itId.split(',').map((id) =>
        $.post('/popkon/free_list_new.php', { it_id: id, mb_id: mbId, cat_id: catId, mode: 'free', itoptp: itopt, coupon_cpid: '' })
    ));
    const status = results.map((res) => String(res.value ?? '').trim());
    delete btn.dataset.loading;

    if (status.includes('infavorite')) {
        alert('신청한 기록이 있으며,\nID당 1회만 신청이 가능합니다.');
        goFreeLectureList();
    } else if (status.includes('done')) {
        alert('무료수강 처리되었습니다.');
        goFreeLectureList();
    } else if (status.includes('no_member')) {
        alert('회원 로그인후 즐겨찾기를 이용하실수 있습니다.');
        onLoginForm();
    } else {
        alert('신청 처리 중 오류가 발생했습니다.\n잠시 후 다시 시도해 주세요.');
    }
};

const goFreeLectureList = () => {
    location.href = window.m?.mobilehome === '/mobile'
        ? '/mobile/mypage/mypage_mylec.php?mylec_type=free'
        : '/myclass/class_mylec.php?type=free';
};
