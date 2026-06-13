document.addEventListener('DOMContentLoaded', () => {
    const user = JSON.parse(localStorage.getItem('user'));
    if (!user) {
        alert('로그인이 필요합니다.');
        window.location.href = 'login.html';
        return;
    }

    renderUserInfo(user);
    fetchOrderHistory(user.id);
});

function renderUserInfo(user) {
    document.getElementById('profName').textContent = user.name;
    document.getElementById('profUsername').textContent = user.username || 'N/A';
    document.getElementById('profEmail').textContent = user.email || 'N/A';
}

async function fetchOrderHistory(userId) {
    try {
        console.log('Fetching orders for user:', userId);
        const response = await fetch(`${API_BASE_URL}/api/orders/user/${userId}`);
        
        if (!response.ok) {
            const errText = await response.text();
            throw new Error(`Server returned ${response.status}: ${errText}`);
        }

        const result = await response.json();
        console.log('Orders received:', result);
        
        if (result.data) {
            renderOrders(result.data);
        } else {
            renderNoOrders();
        }
    } catch (error) {
        console.error('Failed to fetch orders:', error);
        renderNoOrders(`주문 내역을 불러오는데 실패했습니다. (${error.message})`);
    }
}

function renderOrders(orders) {
    const list = document.getElementById('orderList');
    if (orders.length === 0) {
        renderNoOrders();
        return;
    }

    list.innerHTML = '';
    orders.forEach(order => {
        const orderCard = document.createElement('div');
        orderCard.className = 'order-card';
        
        const date = new Date(order.created_at).toLocaleDateString('ko-KR', {
            year: 'numeric', month: 'long', day: 'numeric', 
            hour: '2-digit', minute: '2-digit'
        });

        let itemsHtml = order.items.map(item => `
            <div class="order-item">
                <img src="${item.image_url}" alt="${item.product_name}">
                <div class="order-item-info">
                    <h4>${item.product_name}</h4>
                    <p>₩${item.price.toLocaleString()} x ${item.quantity}</p>
                </div>
            </div>
        `).join('');

        orderCard.innerHTML = `
            <div class="order-meta">
                <span class="order-id">ORDER #${order.id}</span>
                <span class="order-date">${date}</span>
            </div>
            <div class="order-items-list">
                ${itemsHtml}
            </div>
            <div class="order-summary">
                <span class="order-total-label">총 결제 금액</span>
                <span class="order-total-value">₩${order.total_price.toLocaleString()}</span>
            </div>
        `;
        list.appendChild(orderCard);
    });
}

function renderNoOrders(message = '구매 내역이 없습니다.') {
    document.getElementById('orderList').innerHTML = `<div class="no-orders">${message}</div>`;
}

function logout() {
    localStorage.removeItem('user');
    window.location.href = 'index.html';
}

// ===== 회원탈퇴 =====
function openWithdrawModal() {
    document.getElementById('withdrawConfirmInput').value = '';
    document.getElementById('withdrawModal').classList.add('open');
    setTimeout(() => document.getElementById('withdrawConfirmInput').focus(), 100);
}

function closeWithdrawModal() {
    document.getElementById('withdrawModal').classList.remove('open');
}

// 모달 바깥 클릭 시 닫기
document.getElementById('withdrawModal').addEventListener('click', function(e) {
    if (e.target === this) closeWithdrawModal();
});

async function confirmWithdraw() {
    const user = JSON.parse(localStorage.getItem('user'));
    if (!user) return;

    const input = document.getElementById('withdrawConfirmInput').value.trim();
    if (!input) {
        alert('아이디를 입력해주세요.');
        return;
    }
    if (input !== user.username) {
        alert('아이디가 일치하지 않습니다. 다시 확인해주세요.');
        document.getElementById('withdrawConfirmInput').focus();
        return;
    }

    const btn = document.getElementById('withdrawConfirmBtn');
    btn.disabled = true;
    btn.textContent = '처리 중...';

    try {
        const res = await fetch(`${API_BASE_URL}/api/users/${user.id}`, {
            method: 'DELETE'
        });
        const data = await res.json();

        if (!res.ok) throw new Error(data.error || '탈퇴 처리에 실패했습니다.');

        // 로컬스토리지 정리 후 이동
        localStorage.removeItem('user');
        alert('회원 탈퇴가 완료되었습니다. 이용해주셔서 감사합니다.');
        window.location.href = 'index.html';
    } catch (err) {
        alert(err.message);
        btn.disabled = false;
        btn.textContent = '탈퇴 확인';
    }
}
