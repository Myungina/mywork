
// 셀렉트 박스 열기
document.querySelectorAll('.select_txt').forEach(el => {
    el.addEventListener('click', e => {
        if (el.classList.contains('no_action')) return;

        const basicSelect = el.parentElement.querySelector('.basic_select');
        if (basicSelect) {
            basicSelect.classList.toggle('on');
        }

        const selectedA = document.querySelector('.select_link.selected');

        if (selectedA) {
            const scrollBox = document.querySelector('.selectBox_scroll ');
            scrollBox.scrollTo({
                top: selectedA.offsetTop - 53,
                left: 0,
                behavior: 'smooth'
            });
        }
        e.stopPropagation(); // html 클릭 이벤트 전파 방지
    });
});

// 특정 영역 제외 클릭 → 닫기
document.addEventListener('click', e => {
    document.querySelectorAll('.basic_select.on').forEach(box => {
        const selectArea = box.closest('.select_box_area');
        let selected_val = '';
        if (!selectArea || !selectArea.contains(e.target)) {
            box.classList.remove('on');
        }

        if (selected_val && $checkedInput.length > 0) {
            $checkedInput.prop('checked', true);
            $('.addOption')[0].scrollTo({
                top: $checkedInput.parent('li').position().top,
                left: 0,
                behavior: 'smooth',
            });
        }
    });
});

// 옵션 클릭 시 선택 및 닫기
document.querySelectorAll('.basic_select li label').forEach(item => {
    item.addEventListener('click', function (e) {
        const parentArea = item.closest('.select_box_area');
        const selectTxt = parentArea.querySelector('.select_txt');

        selectTxt.textContent = item.textContent; // 선택한 텍스트 넣기
        selectTxt.classList.remove('disable');

        // 닫기
        const basicSelect = parentArea.querySelector('.basic_select');
        basicSelect.classList.remove('on');

        e.stopPropagation();

    });
});

//검색조건 초기화
document.getElementById('search_reset')?.addEventListener('click', () => {
    location.href = location.pathname;
});


// 카테고리 검색 (skin_visual_head.php .sch_cate) : 검색어 포함 항목만 표시 + 하이라이트
document.querySelectorAll('.sch_cate').forEach(el => {
    el.addEventListener('keyup', () => {
        const searchTxt = el.value;
        const regex = new RegExp(`(${searchTxt.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi'); // 특수문자 이스케이프
        el.closest('.select_box_area').querySelectorAll('.basic_select ul li').forEach(li => {
            const label = li.querySelector('a');
            if (!label) return;
            const text = label.textContent;
            if (searchTxt === '') {
                li.style.display = 'block';
                label.innerHTML = text;
            } else if (text.includes(searchTxt)) {
                li.style.display = '';
                label.innerHTML = text.replace(regex, `<span style="color:#405ee1; font-family:'noto6';">$1</span>`);
            } else {
                li.style.display = 'none';
                label.innerHTML = text;
            }
        });
    });
});

// 목록 미리보기용 이스케이프 (DB '\n' 문자열 / 실제 줄바꿈 → <br>)
const prvEsc = v => { const d = document.createElement('div'); d.textContent = v || ''; return d.innerHTML; };
const prvNl = v => prvEsc(String(v || '').replace(/\\n/g, '\n')).replace(/\n/g, '<br>');

// 상품 뱃지 (목록 미리보기 / 글쓰기 연결상품 공용)
const pdBadgeHtml = info => !info ? '' : [
    info.it_info_type == '1' && ['refund', '환급'],
    info.trigger_event !== '연장없음' && ['extend', '연장'],
    info.it_book_set == 'Y' ? ['book', '교재포함'] : ['book-buy pi-badge-book_x', '교재별도'],
].filter(Boolean).map(([cls, txt]) => `<span class="pi-badge pi-badge-${cls}">${txt}</span>`).join('');
// 수동 상품태그 (입력 순서대로 자동 뱃지 스타일 적용)
const PD_TAG_CLS = ['refund', 'extend', 'book']; 
const pdTagHtml = tags => tags.map((t, i) => `<span class="pi-badge pi-badge-${PD_TAG_CLS[i]}">${prvEsc(t)}</span>`).join('');

//미리보기 , 연결 URL확인 , 쿠폰확인 , 상품확인
document.querySelectorAll('.wing_pop[name^="banner"]').forEach(btn => {
    btn.addEventListener('click', function (e) {
        let $this = e.target;
        let stx = $this.dataset.code;
        let stxArr = [];
        let type = this.name;  //타입확인 (미리보기/ 연결확인)
        let addHtml = '';
        let ajax_type = 'preview';
        let pop_title = '미리보기';
        const buttonOffset = $this.getBoundingClientRect();

        if (type == 'bannerUrlChk') {
            pop_title = '연결 URL확인';
        } else if (type == 'bannerCouChk') {
            pop_title = '쿠폰 확인';
            ajax_type = 'couponlist';
        } else if (type == 'bannerLecChk') {
            pop_title = '상품 확인';
            ajax_type = 'leclist';
        }

        //쿠폰, 상품은 n개 일 수 있음.
        if (stx.includes(',')) {
            stxArr = stx.split(',').map(el => el.trim());
        } else {
            stxArr = [stx];
        }

        //이미 생성되 있는 html삭제
        if (document.getElementById('popupDetailInfo')) {
            document.getElementById('popupDetailInfo').remove();
        }

        addHtml += `<div class="admCmPop admCmPop_xs active" id="popupDetailInfo">`;
        addHtml += ` <div class="admCmPop_inner">`;
        addHtml += `    <input type="button" class="cmBtn cmBtn_s cmBtn_close" value="X">`;
        addHtml += `    <h3>${pop_title}</h3>`;
        addHtml += `    <div>`;

        if (type == 'bannerPrv' && $this.dataset.prv == 'product') { // 상품카드 미리보기
            $.post('/cm/skin/ajax_visual_select.php', {target: 'product', type: ajax_type, stx: stx}, function (res) {
                if (!res) return alert('상품 정보가 없습니다.');
                const it = res.item || {};
                if (res.pd_type == 'cta') { // CTA타입 : 뱃지 + CTA버튼 (pd_tag = CTA문구||수동태그...)
                    const [ctaTxt, ...tags] = String(res.pd_tag || '').split('||');
                    addHtml += `
                    <div class="pd_card_wrap is_cta">
                        <div class="pd_card">
                            <div class="pi-badges pd_prv_badges">${tags.length ? pdTagHtml(tags) : pdBadgeHtml(res.item)}</div>
                            <h3 class="pd_prv_name">${prvNl(res.pd_name)}</h3>
                            <p class="pd_prv_sub">${prvNl(res.pd_subment)}</p>
                            <span class="pd_prv_cta">${prvEsc(ctaTxt)}</span>
                        </div>
                    </div>`;
                } else { // 가격타입 : 태그 + 가격
                    addHtml += `
                    <div class="pd_card_wrap">
                        <div class="pd_card">
                            <span class="pd_prv_tag" style="background-color:${prvEsc(res.pd_tag_bg)}">${prvEsc(res.pd_tag)}</span>
                            <h3 class="pd_prv_name">${prvNl(res.pd_name)}</h3>
                            <p class="pd_prv_sub">${prvNl(res.pd_subment)}</p>
                            <div class="pd_prv_price_area">
                                <p class="pd_prv_dc">
                                    <span class="pd_prv_dc_label">${prvEsc(it.discount_label)}</span>                                     
                                </p>
                                <p class="pd_prv_origin is_price">${it.discount_origin_price ? prvEsc(it.discount_origin_price) + '원' : ''}</p>
                                <p class="pd_prv_price"><b>${prvEsc(it.formatted_final_price || '0')}원</b></p>
                            </div>
                        </div>
                    </div>`;
                }
                addHtml += `</div></div></div>`;
                $this.closest('td').insertAdjacentHTML("afterbegin", addHtml);

                let $this_pop = document.getElementById('popupDetailInfo');
                $this_pop.classList.add('preview');
                $this_pop.style.top = 10 + 'px';
                $this_pop.style.left = '50%';
                $this_pop.style.transform = 'translateX(-50%)';
            });
        } else if (type == 'bannerPrv' && $this.dataset.prv == 'promotion') { // 프로모션 미리보기
            $.post('/cm/skin/ajax_visual_select.php', {target: 'promotion', type: ajax_type, stx: stx}, function (res) {
                if (res) {
                    const bg = res.conn_img ? `url('/data/cm/skin_visual_bn/${encodeURI(res.conn_img)}')` : 'none';
                    addHtml += `
                    <div class="privew_area promotion_prv">
                        <div class="prv_inner promotion_bn" style="background: ${bg} no-repeat center/cover;">
                            <div class="text_area">
                                <h3 class="promotion_tit">${prvNl(res.bn_title)}</h3>
                            </div>
                        </div>
                    </div>`;
                }
                $this.closest('td').insertAdjacentHTML("afterbegin", addHtml);

                let $this_pop = document.getElementById('popupDetailInfo');
                $this_pop.classList.add('preview');
                $this_pop.style.top = 10 + 'px';
                $this_pop.style.left = '100%';
                $this_pop.style.transform = 'translateX(-50%)';
            });
        } else if (type == 'bannerPrv') {
            $.post('/cm/skin/ajax_visual_select.php', {target: 'banner', type: ajax_type, stx: stx}, function (res) {
                console.log(res);
                if(res){
                    $big_title = res[0].big_title.replace(/\n/g, '<br>');
                    addHtml +=`
                    <div class="privew_area ${res[0].bn_type == 'B' ? 'is_typeB' : ''}">
                        <div class="prv_inner" style="background: url('/data/cm/skin_visual_bn/${res[0].conn_img}') no-repeat center/cover;">
                            <div class="text_area">
                                <p class="pre_subTie ${res[0].mid_title_bk == 1 ? 'is_bk' : ''}">${res[0].mid_title}</p>
                                <h4 class="pre_Tie ${res[0].big_title_bk == 1 ? 'is_bk' : ''}">${$big_title}</h4>
                                <a href="javascript:void(0)" class="prv_btn type_a_only">${res[0].btn_txt}</a>
                            </div>
                        </div>
                    </div>
                    `;
                }
                $this.closest('td').insertAdjacentHTML("afterbegin", addHtml);

                let $this_pop = document.getElementById('popupDetailInfo');
                $this_pop.classList.add('preview');
                $this_pop.style.top = 10 + 'px';
                $this_pop.style.left = '100%';
                $this_pop.style.transform = 'translateX(-50%)';
            });
        } else if (type == 'bannerUrlChk') {
            addHtml += ` <a href="${stx}" class="mgb5 text-left" target="_blank">ㆍ ${stx}</a>
                    </div>
                </div>
            </div>`;
            $this.closest('td').insertAdjacentHTML("afterbegin", addHtml);

            let $this_pop = document.getElementById('popupDetailInfo');
            $this_pop.style.top = 30 + 'px';
            $this_pop.style.left = '50%';
        } else {
            $.post('/cm/skin/ajax_visual_select.php', {type: ajax_type, stx: stxArr}, function (res) {
            console.log(res)
                res.forEach(index => {
                    if (type == 'bannerCouChk') {
                        addHtml += `<p class="mgb5 text-left">ㆍ [${index.cp_id}] ${index.cp_name} [${index.cp_doc}]</p>`;
                    } else {
                        addHtml += `<p class="mgb5 text-left">ㆍ [${index.it_id}] ${index.it_name}</p>`;
                    }
                });
                addHtml += `
                        </div>
                    </div>
                </div>`;
                $this.closest('td').insertAdjacentHTML("afterbegin", addHtml);

                let $this_pop = document.getElementById('popupDetailInfo');
                $this_pop.style.top = 30 + 'px';
                $this_pop.style.left = '50%';
            });
        }
    });
});

//순서지정 드래그 방식
$('.sortOrder').each(function () {
    $(this).sortable({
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
                // td의 width를 원본에서 복사
                // 드래그 시 tr이 옹졸해지는 것 방지
                $(this).width($originals.eq(index).outerWidth());
            });
            return $helper;
        }
    });
});