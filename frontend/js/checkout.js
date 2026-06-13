// 페이지 로드 시 주문 데이터 및 사용자 정보 로드
document.addEventListener('DOMContentLoaded', () => {
    loadCheckoutData();
    loadUser();
});

// 장바구니 데이터를 불러옴
let checkoutCart = JSON.parse(localStorage.getItem('myClosetCart_v2')) || [];

// 화면에 주문할 상품 목록과 총 금액을 표시하는 함수
function loadCheckoutData() {
    const itemsContainer = document.getElementById('checkoutItems');
    const subtotalEl = document.getElementById('subtotal');
    const totalAmountEl = document.getElementById('totalAmount');

    // 로그인 확인
    const user = localStorage.getItem('user');
    if (!user) {
        alert('로그인 후 결제가 가능합니다.');
        window.location.href = 'login.html';
        return;
    }

    // 장바구니가 비어 있으면 메인 페이지로 튕겨냄
    if (checkoutCart.length === 0) {
        window.location.href = 'index.html';
        return;
    }

    itemsContainer.innerHTML = '';
    let total = 0;

    checkoutCart.forEach(item => {
        total += item.price * item.quantity;
        
        const div = document.createElement('div');
        div.className = 'checkout-item';
        div.innerHTML = `
            <img src="${item.image_url}" alt="${item.name}">
            <div class="checkout-item-details">
                <h4 style="font-weight: 800; font-size: 1.1rem; margin-bottom: 0.3rem;">${item.name}</h4>
                <p style="color: #666; font-size: 0.9rem;">수량: ${item.quantity}</p>
            </div>
            <div style="font-weight: 900; font-size: 1.1rem;">
                ₩${(item.price * item.quantity).toLocaleString()}
            </div>
        `;
        itemsContainer.appendChild(div);
    });

    subtotalEl.textContent = `₩${total.toLocaleString()}`;
    totalAmountEl.textContent = `₩${total.toLocaleString()}`;
}

// 로그인한 사용자 이름을 상단에 표시하고, 이전 배송지 정보를 불러와 채움
async function loadUser() {
    const user = JSON.parse(localStorage.getItem('user'));
    const userMenu = document.getElementById('userMenu');
    
    if (user) {
        if (userMenu) {
            userMenu.innerHTML = `<span style="font-weight: 900; font-size: 0.9rem;">${user.name} 님 주문 진행 중</span>`;
        }

        // 수령인 이름 기본값 채우기
        const nameInput = document.getElementById('orderName');
        if (nameInput && user.name) nameInput.value = user.name;

        // DB에서 최신 연락처 및 주소 정보 불러오기
        try {
            const response = await fetch(`${API_BASE_URL}/api/users/${user.id}`);
            if (response.ok) {
                const userData = await response.json();
                
                const phoneInput = document.getElementById('orderPhone');
                const addressInput = document.getElementById('orderAddress');
                
                if (phoneInput && userData.phone) phoneInput.value = userData.phone;
                if (addressInput && userData.address) {
                    // 저장된 주소가 있으면 '기본 주소' 칸에 모두 기입
                    addressInput.value = userData.address;
                }
            }
        } catch (err) {
            console.error('Failed to load user details:', err);
        }
    }
}

// 결제 수단 선택 시 테두리 강조 처리 함수
function selectPayment(el) {
    document.querySelectorAll('.payment-method').forEach(m => m.classList.remove('active'));
    el.classList.add('active');
}

// 배송지 정보 검증 후 주문 요청을 보내는 함수
async function processPayment() {
    const user = JSON.parse(localStorage.getItem('user'));
    const btn = document.getElementById('payButton');
    
    // 배송지 입력값 가져오기
    const name = document.getElementById('orderName').value;
    const phone = document.getElementById('orderPhone').value;
    const address = document.getElementById('orderAddress').value;
    const addressDetail = document.getElementById('orderAddressDetail').value;

    // 필수 입력값(이름, 번호, 주소) 확인
    if (!name || !phone || !address) {
        alert('배송지 정보(수령인, 연락처, 주소)를 모두 입력해주세요.');
        return;
    }

    // 총 결제 금액 계산
    let total = 0;
    checkoutCart.forEach(item => {
        total += item.price * item.quantity;
    });

    // 주문 데이터 객체 생성
    const orderData = {
        user_id: user ? user.id : null,
        shipping_name: name,
        shipping_phone: phone,
        shipping_address: `${address} ${addressDetail}`,
        items: checkoutCart.map(item => ({
            id: item.id,
            quantity: item.quantity,
            price: item.price
        })),
        total_price: total
    };

    // 버튼 비활성화 (중복 클릭 방지)
    btn.disabled = true;
    btn.textContent = '처리 중...';
    btn.style.opacity = '0.5';

    try {
        const response = await fetch(`${API_BASE_URL}/api/orders`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(orderData)
        });

        if (response.ok) {
            // 주문 성공 시 장바구니 비움
            localStorage.removeItem('myClosetCart_v2');
            
            // 성공 모달 띄우기 (CSS에서 이미 처리됨)
            const successModal = document.getElementById('successModal');
            if (successModal) successModal.style.display = 'flex';
        } else {
            const error = await response.json();
            alert('주문 처리 중 오류가 발생했습니다: ' + (error.error || '알 수 없는 오류'));
            btn.disabled = false;
            btn.textContent = '결제하기';
            btn.style.opacity = '1';
        }
    } catch (error) {
        console.error('결제 오류:', error);
        alert('서버 연결 중 오류가 발생했습니다.');
        btn.disabled = false;
        btn.textContent = '결제하기';
        btn.style.opacity = '1';
    }
}
