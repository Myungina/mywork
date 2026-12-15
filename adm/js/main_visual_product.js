const orderPop = document.getElementById('skin_banner_order_set');
const orderList = orderPop.querySelector('.banner_order_list');

//팝업 닫기
document.addEventListener('click', e => {
    if (e.target.closest('.cmBtn_close')) e.target.closest('.admCmPop')?.remove();
});

// 삭제
document.querySelectorAll('.cmBtn_delete').forEach(btn => {
    btn.addEventListener('click', function () {
        if (!confirm('삭제하시겠습니까?')) return;
        $.post('/cm/skin/ajax_visual_delete.php', {target: 'product', type: 'get_delete', stx: this.dataset.idx}, res => {
            alert(res >= 1 ? '삭제 되었습니다.' : '새로 고침 후 다시 시도 해주세요.');
            location.reload();
        });
    });
});

// 순서지정 팝업
const loadOrderList = () => {
    const pd_type = document.querySelector('[name=order_pd_type]:checked').value;
    $.post('/cm/skin/ajax_visual_select.php', {target: 'product', type: 'banner_order', pd_type, cat_id: document.getElementById('cat_id').value}, res => {
        orderList.innerHTML = '';
        (res || []).forEach((item, i) => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <input type="hidden" name="idx">
                    <input type="text" name="order" class="cmTextBox disabled tc fakeinput">
                </td>
                <td>${item.pd_type == 'cta' ? 'CTA' : '가격'}</td>
                <td class="tl"></td>
                <td>${item.status}</td>`;
            tr.querySelector('[name=idx]').value = item.idx;
            tr.querySelector('[name=order]').value = i + 1;
            tr.querySelector('.tl').textContent = (item.pd_name || '').replace(/\\n/g, ' ');
            orderList.appendChild(tr);
        });
        if (!orderList.children.length) orderList.innerHTML = `<tr><td colspan="4">검색 결과가 없습니다.</td></tr>`;
        orderPop.classList.add('active');
        Object.assign(orderPop.style, {top: '50%', left: '50%', transform: 'translate(-50%, -50%)'});
    });
};
document.getElementById('banner_order').addEventListener('click', loadOrderList);
document.querySelectorAll('[name=order_pd_type]').forEach(el => el.addEventListener('change', loadOrderList));

// 순서지정 취소
document.getElementById('banner_order_close').addEventListener('click', () => {
    if (confirm('등록을 취소하시겠습니까?')) orderPop.classList.remove('active');
});

// 순서 저장
document.getElementById('banner_order_create').addEventListener('click', () => {
    const sendData = [...orderList.querySelectorAll('tr')]
        .filter(tr => tr.querySelector('[name=idx]'))
        .map(tr => ({idx: tr.querySelector('[name=idx]').value, pd_order: tr.querySelector('[name=order]').value}));
    $.post('/cm/skin/ajax_visual_update.php', {target: 'product', type: 'banner_order_create', sendData}, res => {
        if (res.result == 'success') {
            alert('수정되었습니다.');
            location.reload();
        }
    });
});
