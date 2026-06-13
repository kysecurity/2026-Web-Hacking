// 로컬 스토리지에서 장바구니 데이터를 불러오거나 없으면 빈 배열로 초기화 (에러 안전 처리)
let cart = [];
try {
    const storedCart = localStorage.getItem('myClosetCart_v2');
    if (storedCart && storedCart !== 'undefined') {
        cart = JSON.parse(storedCart);
    }
} catch (e) {
    console.error('Failed to parse cart data:', e);
    cart = [];
}

// 페이지 로드 시 초기화 및 드로어 이벤트 설정
document.addEventListener('DOMContentLoaded', () => {
    const cartBtn = document.getElementById('cartBtn'); // 상단 장바구니 버튼
    const closeCart = document.getElementById('closeCart'); // 장바구니 닫기 버튼
    const cartSidebar = document.getElementById('cartSidebar'); // 장바구니 드로어
    const checkoutBtn = document.getElementById('checkoutBtn'); // 결제하기 버튼

    // 이벤트 리스너 설정
    if (cartBtn) cartBtn.addEventListener('click', openCart);
    if (closeCart) closeCart.addEventListener('click', closeCartUI);

    // 결제 버튼 클릭 시 체크
    if (checkoutBtn) {
        checkoutBtn.addEventListener('click', () => {
            if (cart.length === 0) {
                alert('장바구니가 비어 있습니다.');
                return;
            }
            // Require login before checkout
            const user = localStorage.getItem('user');
            if (!user) {
                alert('로그인 후 결제가 가능합니다.');
                window.location.href = 'login.html';
                return;
            }
            window.location.href = 'checkout.html'; // 결제 페이지로 이동
        });
    }

    renderCart(); // 초기 장바구니 렌더링
});

// 상품을 장바구니에 추가하는 함수
function addItemToCart(product) {
    const existing = cart.find(item => item.id === product.id);
    if (existing) {
        existing.quantity += 1; // 이미 있으면 수량 증가
    } else {
        cart.push({ ...product, quantity: 1 }); // 없으면 새로 추가
    }
    
    saveAndRender(); // 저장 및 다시 그리기
    window.openCart(); // 추가 후 장바구니 열기
}

// 특정 상품을 장바구니에서 제거하는 함수
function removeFromCart(id) {
    cart = cart.filter(item => item.id !== id);
    saveAndRender();
}

// 장바구니 데이터를 로컬 스토리지에 저장하고 화면을 갱신하는 함수
function saveAndRender() {
    localStorage.setItem('myClosetCart_v2', JSON.stringify(cart));
    renderCart();
}

// 장바구니 UI를 현재 데이터에 맞춰 그리는 함수
function renderCart() {
    const cartItems = document.getElementById('cartItems');
    const cartCount = document.getElementById('cartCount');
    const cartTotal = document.getElementById('cartTotal');
    
    if (!cartItems) return;

    cartItems.innerHTML = '';
    let total = 0;
    let count = 0;

    cart.forEach(item => {
        total += item.price * item.quantity; // 총 금액 합산
        count += item.quantity; // 총 수량 합산
        
        const div = document.createElement('div');
        div.className = 'cart-item';
        div.innerHTML = `
            <img src="${item.image_url}" alt="${item.name}">
            <div class="cart-item-info">
                <h4>${item.name}</h4>
                <p class="cart-item-price">₩${item.price.toLocaleString()} x ${item.quantity}</p>
                <button class="remove-item" onclick="removeFromCart(${item.id})">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
        `;
        cartItems.appendChild(div);
    });

    // 상단 카운트 및 하단 합계 업데이트
    if (cartCount) cartCount.textContent = count;
    if (cartTotal) cartTotal.textContent = `₩${total.toLocaleString()}`;
}

// 전역에서 호출 가능한 장바구니 열람/닫기 함수
window.openCart = function(e) {
    if(e) e.preventDefault();
    const sidebar = document.getElementById('cartSidebar');
    if (sidebar) sidebar.classList.add('active');
};

window.closeCartUI = function(e) {
    if(e) e.preventDefault();
    const sidebar = document.getElementById('cartSidebar');
    if (sidebar) sidebar.classList.remove('active');
};
