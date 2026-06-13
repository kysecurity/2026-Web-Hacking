// 페이지 로드 시 초기화 함수 실행
document.addEventListener('DOMContentLoaded', () => {
    fetchProducts(); // 상품 목록 불러오기
    updateUserUI(); // 로그인 상태에 따른 UI 업데이트
    setupEventListeners(); // 이벤트 리스너 설정 (검색, 카테고리 등)
});

let allProducts = []; // 전체 상품 데이터를 저장할 변수

// 서버에서 상품 목록을 가져오는 비동기 함수
async function fetchProducts() {
    const productGrid = document.getElementById('productGrid');
    if (productGrid) productGrid.innerHTML = '<div class="loading">상품을 불러오는 중...</div>';
    
    // 현재 로그인한 유저 정보 가져오기 (찜 상태 확인용)
    const user = JSON.parse(localStorage.getItem('user'));
    const userId = user ? user.id : '';

    try {
        const response = await fetch(`${API_BASE_URL}/api/products?userId=${userId}`);
        const result = await response.json();
        
        if (result.data) {
            allProducts = result.data;
            renderProducts(allProducts); // 가져온 데이터로 화면 렌더링
        }
    } catch (error) {
        console.error('상품 불러오기 실패:', error);
        if (productGrid) productGrid.innerHTML = '상품을 불러오는데 실패했습니다.';
    }
}

// 화면에 상품 카드를 그리는 함수
function renderProducts(products) {
    const productGrid = document.getElementById('productGrid');
    if (!productGrid) return;
    productGrid.innerHTML = '';
    products.forEach(product => {
        const card = createProductCard(product);
        productGrid.appendChild(card);
    });
}

// 개별 상품 카드 HTML 구조 생성 함수
function createProductCard(product) {
    const card = document.createElement('div');
    card.className = 'product-card';
    
    // 전역 productMap에 저장하여 나중에 참조 가능하게 함 (장바구니 담기 등)
    if (!window.productMap) window.productMap = {};
    window.productMap[product.id] = product;

    // 할인율 계산 (정가 대비 판매가)
    const hasDiscount = product.original_price && product.original_price > product.price;
    const discountRate = hasDiscount ? Math.round((1 - (product.price / product.original_price)) * 100) : 0;

    card.innerHTML = `
        <div class="product-image">
            <img src="${product.image_url}" alt="${product.name}" loading="lazy">
        </div>
        <div class="product-info">
            <div onclick="addItemToCart(window.productMap[${product.id}])" style="cursor:pointer">
                <p class="brand-name">${product.brand || 'No Brand'}</p>
                <p class="product-name">${product.name}</p>
                <div class="price-row">
                    ${hasDiscount ? `<span class="discount-badge">${discountRate}%</span>` : ''}
                    <span class="product-price">₩${product.price.toLocaleString()}</span>
                    ${hasDiscount ? `<span class="original-price">₩${product.original_price.toLocaleString()}</span>` : ''}
                </div>
            </div>
        </div>
    `;
    return card;
}

// 찜하기 버튼 클릭 처리 함수 (현재 UI에서는 제거되었으나 로직은 유지 가능)
async function toggleLike(productId, element) {
    const user = JSON.parse(localStorage.getItem('user'));
    if (!user) {
        alert('찜하기는 로그인이 필요합니다.');
        window.location.href = 'login.html';
        return;
    }

    try {
        const response = await fetch(`${API_BASE_URL}/api/products/${productId}/toggle-like`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ userId: user.id })
        });
        
        const result = await response.json();
        if (response.ok) {
            const countSpan = element.querySelector('.like-count');
            let count = parseInt(countSpan.textContent);
            
            if (result.is_liked) {
                element.classList.add('liked');
                countSpan.textContent = count + 1;
            } else {
                element.classList.remove('liked');
                countSpan.textContent = Math.max(0, count - 1);
            }
        } else {
            alert(result.error || '오류가 발생했습니다.');
        }
    } catch (error) {
        console.error('찜하기 처리 실패:', error);
    }
}

// 각종 이벤트 리스너 설정 함수
function setupEventListeners() {
    // 상품 검색 필터링
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            const term = e.target.value.toLowerCase();
            const filtered = allProducts.filter(p => 
                p.name.toLowerCase().includes(term) || 
                (p.brand && p.brand.toLowerCase().includes(term)) ||
                p.category.toLowerCase().includes(term)
            );
            renderProducts(filtered);
        });
    }

    // 카테고리 클릭 필터링
    const categoryLinks = document.querySelectorAll('.category-list a');
    categoryLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const category = link.getAttribute('data-category');
            
            // UI 활성화 상태 표시
            document.querySelectorAll('.category-list li').forEach(li => li.classList.remove('active'));
            link.parentElement.classList.add('active');

            if (category === 'all') {
                renderProducts(allProducts);
            } else {
                const filtered = allProducts.filter(p => p.category === category);
                renderProducts(filtered);
            }
        });
    });
}

// 로그인 로그아웃 상태에 따른 상단 메뉴 UI 업데이트
function updateUserUI() {
    const user = JSON.parse(localStorage.getItem('user'));
    const userMenu = document.getElementById('userMenu');
    const adminBtn = document.getElementById('adminBtn');
    
    if (user && userMenu) {
        // 관리자 계정일 경우 어드민 버튼 노출
        if (user.isAdmin && adminBtn) {
            adminBtn.style.display = 'inline-block';
        }

        userMenu.innerHTML = `
            <span style="font-size: 0.8rem; margin-right: 1rem; font-weight: 700;">${user.name} 님</span>
            <a href="profile.html" class="btn-outline" style="padding: 0.4rem 0.8rem; font-size: 0.7rem; border-radius: 5px; cursor: pointer; text-decoration: none; margin-right: 5px;">프로필</a>
            <button onclick="logout()" class="btn-outline" style="padding: 0.4rem 0.8rem; font-size: 0.7rem; border-radius: 5px; cursor: pointer;">로그아웃</button>
        `;
    }
}

// 로그아웃 처리 함수
function logout() {
    localStorage.removeItem('user');
    localStorage.removeItem('myClosetCart_v2'); // 로그아웃 시 장바구니 비움 (보안/데이터 정합성 선택 사항)
    window.location.reload();
}
