/*전열변수*/
const $cat_id = document.getElementById('cat_id').value;

//배너타입 B 선택 시 배너 탭 숨김
document.querySelectorAll('#bannerSearch input[name="bn_type"]').forEach(radio => {
    radio.addEventListener('change', function () {
        document.querySelector('.hero_bn_tab').style.display = this.value != 'A' ? 'none' : '';
    });
});

//배너 탭 클릭 시
document.querySelectorAll('.hero_bn_tab .tab_list a[data-idx]').forEach(a => {
    a.addEventListener('click', function () {
        document.getElementById('tab').value = this.dataset.idx;
        document.querySelectorAll('.hero_bn_tab .tab_list li').forEach(li => li.classList.remove('is_active', 'bold'));
        this.parentElement.classList.add('is_active', 'bold');
    });
});

//삭제
document.querySelectorAll('.cmBtn_delete').forEach(btn => {
    btn.addEventListener('click', function () {
        let $target_idx = this.dataset.idx;
        let confirm_txt = confirm('삭제하시겠습니까?');

        if (confirm_txt) {
        $.post('/cm/skin/ajax_visual_delete.php', {target: 'banner', type: 'get_delete', stx: $target_idx}, function (res) {
            if (res >= 1) {
                alert('삭제 되었습니다.');
                window.location.reload(true);
            } else if (res == 0) {
                alert('새로 고침 후 다시 시도 해주세요.');
                window.location.reload(true);
            } else {
                alert(res);
            }
        });
        } else {
            return false;
        }
    });
});

//popup
document.querySelectorAll('.btn_popupOpen').forEach(btn => {
    btn.addEventListener('click', function () {
        let target = this.dataset.target; // 오픈할 팝업 id
        const buttonOffset = this.getBoundingClientRect();
        let val = this.value;
        let id = this.id;

        document.querySelectorAll('.admCmpop').forEach(el => el.classList.remove('active'));
        let popup = document.getElementById(target);
        popup.classList.add('active');

        if (target == 'addOptionPop') {
            popup.style.top = buttonOffset.top + window.scrollY + 30 + 'px';
            popup.style.left = buttonOffset.left + window.scrollX + 'px';

            addOptionList(val, id);
        } else {
            popup.style.top = '50%';
            popup.style.left = '50%';
            popup.style.transform = 'translate(-50%, -50%)';

            visualAjax(val, id);
        }
    });
});

//닫기
document.addEventListener('click', (e) => {
    if (e.target.closest('.cmBtn_close')) {
        const popup = e.target.closest('.admCmPop');
        if (popup) {

            popup.remove();
        }
    }
});
//취소
document.querySelectorAll('.cmBtn_cancel').forEach(btn => {
    btn.addEventListener('click', (e) => {
        let $this = e.target.id;

        if (confirm('등록을 취소하시겠습니까?')) {
            if($this == 'banner_search_close'){ 
                //순서지정 종료시 검색 리셋
                if(document.querySelector('input[name="bnTab"]')){
                    let page_tab = document.querySelector('input[name="parent_idx"]').value;
                    let select_reset = document.querySelector(`input[name="bnTab"][value="${page_tab}"]`);
                    let labelText = select_reset.nextElementSibling.textContent.trim();
                    select_reset.checked = true;
                    document.querySelector('.bnTypeSel').textContent = labelText;
                }
            }
            btn.closest('.admCmPop').classList.remove('active');
        } else {
            return false;
        }
    });
});

//순서지정 팝업 검색 시
if(document.getElementById('banner_order_search')){
    document.getElementById('banner_order_search').addEventListener('click',function(){
        if(getOrderBnType() == 'B'){
            setBnListOrd('banner_order', '');
            return;
        }
        const checked = document.querySelector('input[name="bnTab"]:checked');
        if(!checked){
            alert('배너 탭을 선택해 주세요.');
            return;
        }
        setBnListOrd('banner_order' , checked.value);
    });
}

//순서지정 팝업 A/B 선택 → A타입일 때만 탭 선택 노출, 바로 재조회
document.querySelectorAll('input[name="order_bn_type"]').forEach(radio => {
    radio.addEventListener('change', function () {
        document.querySelector('.order_tab_area').style.display = this.value == 'B' ? 'none' : '';
        document.querySelector('.order_b_notice').style.display = this.value == 'B' ? '' : 'none';
        document.querySelector('.banner_order_list').replaceChildren();
        if (this.value == 'B' || document.querySelector('input[name="bnTab"]:checked')) {
            document.getElementById('banner_order_search').click();
        }
    });
});

// 탭 , 배너순서지정 팝업 ajax
const visualAjax = (val, id) => {
    $type = id;
    addHtml = '';
    const visualTab = document.querySelector('.visual_tab');

    if (visualTab && visualTab.children.length > 0) {
        visualTab.replaceChildren();
    }
    if($type == 'banner_order'){
        //팝업 열 때 바로 조회 (A타입인데 탭 미선택이면 빈 목록)
        if (getOrderBnType() == 'B' || document.querySelector('input[name="bnTab"]:checked')) {
            document.getElementById('banner_order_search').click();
        } else {
            document.querySelector('.banner_order_list').replaceChildren();
        }
    }else{
        $.post('/cm/skin/ajax_visual_select.php', {type: $type, cat_id: $cat_id}, function (res) {
            if (res) {
                res.forEach(index => {
                    addHtml += `
                <tr>
                    <td>
                        <input type="hidden" name="idx" class="cmTextBox disabled " value="${index.idx}">
                        <input type="text" name="order" class="cmTextBox disabled tc fakeinput" value="${index.order}">
                    </td>
                    <td><input type="text" name="subject" class="cmTextBox w50" value="${index.subject}"></td>
                </tr>
            `;
                });
            } else {
                for (var i = 1; i <= 5; i++) {
                    addHtml += `
                <tr>
                    <td><input type="text" name="order" class="cmTextBox disabled tc fakeinput" value="${i}"></td>
                    <td><input type="text" name="subject" class="cmTextBox" value=""></td>
                </tr>`;
                }
            }
            visualTab.insertAdjacentHTML('beforeend', addHtml);
        });
    }
};

//순서지정 팝업의 배너 타입 (A/B)
const getOrderBnType = () => document.querySelector('input[name="order_bn_type"]:checked')?.value || 'A';

//배너 순서지정 팝업 리스트 출력
const setBnListOrd =  ($type , checkedVal) => {
    let addHtml = '';
    const bannerOrdList = document.querySelector('.banner_order_list');

    if (bannerOrdList && bannerOrdList.children.length > 0) {
        bannerOrdList.replaceChildren();
    }

    $.post('/cm/skin/ajax_visual_select.php', {target: 'banner', type: $type, cat_id: $cat_id , parents_idx : checkedVal, bn_type: getOrderBnType()}, function (res) {
        //console.log(res);
        if (res) {
            res.forEach((item, i) => {
                addHtml += `
                    <tr>
                        <td>
                            <input type="hidden" name="idx" class="cmTextBox disabled" value="${item.idx}" disabled>
                            <input type="text" name="order" class="cmTextBox disabled tc fakeinput" value="${item.order}">
                        </td>
                        <td>${item.bn_type == 'B' ? 'B타입' : 'A타입<br>(기존)'}</td>
                        <td>${item.subject}</td>
                        <td>${item.status}</td>
                    </tr>
                `;
            });
        } else {
            addHtml += `
                <tr>
                    <td colspan="4"> 검색 결과가 업습니다.</td>
                </tr>`;
        }
        bannerOrdList.insertAdjacentHTML('beforeend', addHtml);
    });
};

//순서지정 업데이트하기
document.querySelectorAll('.cmBtn_create').forEach(btn => {
    btn.addEventListener('click',(e) => {
        $this = e.target;
        $type = $this.id;
        const wrap = $this.closest('.admCmPop');
        const tbody = wrap.querySelector('tbody');
        let sendData= [];
        const dateArr = tbody.querySelectorAll('tr');
        if($type == 'tab_order_create'){  //탭 순서, 제목 변경
            dateArr.forEach((tr, idx) => {
                const setDataArr = {};
                if(tr.querySelector('input[name="idx"]')){
                    setDataArr['idx'] = tr.querySelector('input[name="idx"]').value;
                }
                setDataArr['order'] = tr.querySelector('input[name="order"]').value;
                setDataArr['subject'] = tr.querySelector('input[name="subject"]').value;
                sendData[idx] = setDataArr;
            });
            $.post('/cm/skin/ajax_visual_update.php', {type : $type , cat_id :$cat_id , sendData}, function (res) {
                if(res.result == 'success'){
                    alert("수정되었습니다.");
                    parent.location.reload();
                }
            });
        }else if($type == 'banner_order_create'){  //배너 순서
            dateArr.forEach((tr, idx) => {
                const setDataArr = {};
                setDataArr['idx'] = tr.querySelector('input[name="idx"]').value;
                setDataArr['order'] = tr.querySelector('input[name="order"]').value;
                sendData[idx] = setDataArr;
            });
            $.post('/cm/skin/ajax_visual_update.php', {target: 'banner', type : $type  , bn_type: getOrderBnType(), sendData}, function (res) {
                if(res.result == 'success'){
                    alert("수정되었습니다.");
                    parent.location.reload();
                }
            });
        }
    });
});