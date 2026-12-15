// 노출여부 변경
$(document).on('change', '.hot_visible', function () {
    const $sel = $(this);
    $.post('/cm/skin/ajax_globalhot_insert.php', {type: 'hot_visible', idx: $sel.data('idx'), is_visible: $sel.val()}, function (res) {
        if (res.result == 'success') alert("수정되었습니다.");
    });
});

// 삭제
$(document).on('click', 'input[name="bannerDelete"]', function () {
    if (!confirm('삭제하시겠습니까?')) return;
    $.post('/cm/skin/ajax_globalhot_insert.php', {type: 'hot_delete', idx: $(this).data('idx')}, function (res) {
        if (res.result == 'success') {
            alert("삭제되었습니다.");
            location.reload();
        }
    }); 
});

// 연결 URL확인 , 쿠폰확인 , 상품확인 (main_visual.js 참고)
document.querySelectorAll('.wing_pop').forEach(btn => {
    btn.addEventListener('click', function (e) {
        const $this = e.target;
        const idx = $this.dataset.code;
        const type = this.name;
        let pop_title = '연결 URL확인';
        let ajax_type = '';

        if (type == 'itemPrv') {
            pop_title = '미리보기';
            ajax_type = 'preview';
        } else if (type == 'itemCouChk') {
            pop_title = '쿠폰 확인';
            ajax_type = 'couponlist';
        } else if (type == 'itemLecChk') {
            pop_title = '상품 확인';
            ajax_type = 'leclist';
        }

        document.getElementById('itemDetailInfo')?.remove();

        let addHtml = `<div class="admCmPop admCmPop_xs active" id="itemDetailInfo">
            <div class="admCmPop_inner">
                <input type="button" class="cmBtn cmBtn_s cmBtn_close" value="X">
                <h3>${pop_title}</h3>
                <div>`;

        const render = () => {
            addHtml += `</div></div></div>`;
            $this.closest('td').insertAdjacentHTML("afterbegin", addHtml);
            const $pop = document.getElementById('itemDetailInfo');
            if(ajax_type == 'preview'){                
                $pop.classList.add('preview');
                $pop.style.top = 10 + 'px';
                $pop.style.left = '100%';
                $pop.style.transform = 'translateX(-50%)';
            }else{
                $pop.style.top = '30px';
                $pop.style.left = '50%';
            }
        };

        // 클릭할 때마다 idx로 최신 데이터 조회
        $.post('/cm/skin/ajax_globalhot_select.php', {type: 'preview', stx: idx}, function (res) {
            const row = res && res[0];
            if (!row) {
                addHtml += `<p class="mgb5 text-left">데이터가 없습니다.</p>`;
                return render();
            }
            

            if (type == 'itemPrv') {
                addHtml += `
                <div class="privew_area">
                    <div>
                        <p class="text-left">PC</p>
                        <a href="javascript:void(0)" class="hot_event_item_pc ${row.is_active == 1 ? 'point' : ''}">
                            <span class="event_cate">${row.sub_ment}</span>
                            <h4 class="event_title">${row.title}</h4>
                            <span class="event_dday">D-15</span>
                        </a>
                    </div>
                    <div>
                        <p class="text-left">MO</p>
                        <a href="javascript:void(0)" class="hot_event_item_mo is_active">
                            <img src="/data/cm/skin_global_hot/${row.mobile_thum}" alt="">
                            <div class="event_info">
                                <span class="event_cate">${row.sub_ment_m}</span>
                                <h4 class="event_title">${row.title_m}</h4>
                                <span class="event_dday">D-15</span>
                            </div>
                        </a>
                    </div>
                </div>`;
                render();
            } else if (type == 'itemUrlChk') {
                if (row.conn_link) addHtml += `<a href="${row.conn_link}" class="mgb5 text-left" target="_blank">ㆍ PC : ${row.conn_link}</a><br>`;
                if (row.conn_link_m) addHtml += `<a href="${row.conn_link_m}" class="mgb5 text-left" target="_blank">ㆍ MO : ${row.conn_link_m}</a>`;
                render();
            } else {
                const code = type == 'itemCouChk' ? row.conn_cp : row.conn_lec;
                const stxArr = (code || '').split(',').map(el => el.trim());
                $.post('/cm/skin/ajax_globalhot_select.php', {type: ajax_type, stx: stxArr}, function (list) {
                    (list || []).forEach(item => {
                        addHtml += type == 'itemCouChk'
                            ? `<p class="mgb5 text-left">ㆍ [${item.cp_id}] ${item.cp_name} [${item.cp_doc}]</p>`
                            : `<p class="mgb5 text-left">ㆍ [${item.it_id}] ${item.it_name}</p>`;
                    });
                    render();
                });
            }
        });
    });
});

// 팝업 닫기
document.addEventListener('click', e => {
    if (e.target.closest('.cmBtn_close')) e.target.closest('.admCmPop')?.remove();
});

//순서지정
const hotOrdPop = document.getElementById('hot_order_set');
const hotOrdList = hotOrdPop.querySelector('.hot_order_list');
const getOrdDevice = () => hotOrdPop.querySelector('input[name="ord_device"]:checked').value;
const getOrdTab = () => hotOrdPop.querySelector('input[name="ord_tab"]:checked').value;

// 리스트 출력
const setHotListOrd = () => {
    const isMo = getOrdDevice() == 'mobile';
    document.getElementById('ord_type_th').style.display = isMo ? '' : 'none';
    $.post('/cm/skin/ajax_globalhot_select.php', {type: 'hot_order', device: getOrdDevice(), tab: getOrdTab()}, function (res) {
        let addHtml = '';
        if (res && res.length) {
            res.forEach((item, i) => {
                addHtml += `
                    <tr>
                        <td>
                            <input type="hidden" name="idx" value="${item.idx}">
                            <input type="text" name="order" class="cmTextBox disabled tc fakeinput" style="width:100%;min-width:0;box-sizing:border-box" value="${i + 1}" readonly>
                        </td>
                        ${isMo ? `<td>${hotOrdPop.querySelector(`label[for="ord_tab_${item.tab_type}"]`)?.textContent || '-'}</td>` : ''}
                        <td class="tl">${isMo ? item.title_m : item.title}</td>
                        <td>${item.is_visible == 1 ? '노출' : '미노출'}</td>
                        <td>${item.status}</td>
                    </tr>`;
            });
        } else {
            addHtml = `<tr><td colspan="${isMo ? 5 : 4}">검색 결과가 없습니다.</td></tr>`;
        }
        hotOrdList.innerHTML = addHtml;
    });
};

// 팝업 열기
document.getElementById('banner_order').addEventListener('click', () => {
    hotOrdPop.querySelector('#ord_pc').checked = true;
    hotOrdPop.querySelector('#ord_tab_1').checked = true;
    document.getElementById('ord_device_txt').textContent = 'PC';
    document.getElementById('ord_tab_txt').textContent = hotOrdPop.querySelector('label[for="ord_tab_1"]').textContent;
    document.getElementById('ord_tab_area').style.display = 'none';
    hotOrdPop.classList.add('active');
    hotOrdPop.style.top = '50%';
    hotOrdPop.style.left = '50%';
    hotOrdPop.style.transform = 'translate(-50%, -50%)';
    setHotListOrd();
});

//순서지정 뎁스 클릭 → 해당 데이터 조회
hotOrdPop.querySelectorAll('.basic_select label').forEach(label => {
    label.addEventListener('click', () => {
        document.getElementById(label.htmlFor).checked = true;
        document.getElementById('ord_tab_area').style.display = getOrdDevice() == 'mobile' ? '' : 'none';
        setHotListOrd();
    });
});

// 드래그 정렬
$(hotOrdList).sortable({
    items: 'tr',
    stop: function () {
        $(this).find('tr').each(function (i) {
            $(this).find('input[name="order"]').val(i + 1);
        });
    },
    helper: function (e, tr) {
        const $originals = tr.children();
        const $helper = tr.clone();
        $helper.children().each(function (index) {
            $(this).width($originals.eq(index).outerWidth());
        });
        return $helper;
    }
});

// 등록
document.getElementById('hot_order_create').addEventListener('click', () => {
    const sendData = [...hotOrdList.querySelectorAll('tr')]
        .filter(tr => tr.querySelector('input[name="idx"]'))
        .map(tr => ({
            idx: tr.querySelector('input[name="idx"]').value,
            order: tr.querySelector('input[name="order"]').value,
        }));
    if (!sendData.length) return;

    $.post('/cm/skin/ajax_globalhot_insert.php', {type: 'hot_order_create', device: getOrdDevice(), sendData}, function (res) {
        if (res.result == 'success') {
            alert("수정되었습니다.");
            location.reload();
        }
    });
});

// 취소
document.getElementById('hot_order_close').addEventListener('click', () => {
    if (confirm('등록을 취소하시겠습니까?')) hotOrdPop.classList.remove('active');
});
