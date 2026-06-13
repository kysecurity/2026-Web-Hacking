// 페이지 로드 시 관리자 권한 확인 및 초기 데이터 로드
document.addEventListener('DOMContentLoaded', () => {
    // 기본 권한 체크 (로컬 스토리지의 유저 정보 확인)
    const user = JSON.parse(localStorage.getItem('user'));
    if (!user || !user.isAdmin) {
        alert('관리자 권한이 없습니다.');
        window.location.href = 'login.html';
        return;
    }

    // 초기 상품 목록 로드
    loadProducts();

    // 상품 등록/수정 폼 이벤트 리스너 등록
    const productForm = document.getElementById('productForm');
    if (productForm) {
        productForm.addEventListener('submit', handleProductSubmit);
    }
});

// 관리자 페이지 내 탭 전환 함수 (상품관리, 유저관리, 문의, 로그조회)
function switchTab(tab) {
    // 탭 버튼 활성화 상태 업데이트 (ID 기반으로 찾아 안정적으로 처리)
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    const activeBtn = document.getElementById('tab-' + tab);
    if (activeBtn) activeBtn.classList.add('active');

    // 섹션 표시 업데이트
    document.querySelectorAll('.admin-section').forEach(sec => sec.classList.remove('active'));
    const targetSection = document.getElementById(`${tab}-section`);
    if (targetSection) targetSection.classList.add('active');

    // 해당 탭의 데이터 불러오기
    if (tab === 'products') loadProducts();
    if (tab === 'users') loadUsers();
    if (tab === 'logs') loadLogs();
    // 'inquiries' 탭은 admin.html 인라인 스크립트에서 처리
}

// 인라인 스크립트에서 접근 가능하도록 전역 노출
window.loadAdminUsers = function() { loadUsers(); };
window.loadAdminLogs = function() { loadLogs(); };

async function loadProducts() {
    try {
        const response = await fetch(`${API_BASE_URL}/api/products`);
        const result = await response.json();
        renderProducts(result.data);
    } catch (error) {
        console.error('Error loading products:', error);
    }
}

async function loadUsers() {
    try {
        const response = await fetch(`${API_BASE_URL}/api/admin/users`);
        const result = await response.json();
        renderUsers(result.data);
    } catch (error) {
        console.error('Error loading users:', error);
    }
}

async function loadLogs() {
    try {
        const response = await fetch(`${API_BASE_URL}/api/admin/logs`);
        const result = await response.json();
        renderLogs(result.data);
    } catch (error) {
        console.error('Error loading logs:', error);
    }
}

// 상품 목록을 테이블에 렌더링하는 함수
function renderProducts(products) {
    const listBody = document.getElementById('adminProductList');
    if (!listBody) return;
    listBody.innerHTML = '';
    
    // 수정 기능을 위해 전역 맵에 상품 데이터 저장
    window.adminProductMap = {};
    
    products.forEach(product => {
        window.adminProductMap[product.id] = product;
        
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><img src="${product.image_url}" class="thumbnail" alt=""></td>
            <td style="font-weight: 800; color: #666;">${product.brand || '-'}</td>
            <td style="font-weight: 900;">${product.name}</td>
            <td style="font-size: 0.85rem;">${product.category}</td>
            <td style="font-weight: 900; color: #ff4d4d;">₩${product.price ? product.price.toLocaleString() : '0'}</td>
            <td style="text-decoration: line-through; color: #bbb;">₩${(product.original_price || 0).toLocaleString()}</td>
            <td>${product.stock}</td>
            <td class="action-btns">
                <button class="btn-primary btn-edit" onclick="editProduct(${product.id})">수정</button>
                <button class="btn-primary btn-delete" onclick="deleteProduct(${product.id})">삭제</button>
            </td>
        `;
        listBody.appendChild(tr);
    });
}
window.renderProducts = renderProducts;

function renderUsers(users) {
    const listBody = document.getElementById('adminUserList');
    listBody.innerHTML = '';
    users.forEach(user => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${user.id}</td>
            <td style="font-weight: 900;">${user.username}</td>
            <td>${user.email}</td>
            <td>${user.name}</td>
            <td>${user.is_admin ? 'ADMIN' : 'USER'}</td>
            <td>${new Date(user.created_at).toLocaleDateString()}</td>
        `;
        listBody.appendChild(tr);
    });
}

function renderLogs(logs) {
    const listBody = document.getElementById('adminLogList');
    listBody.innerHTML = '';
    logs.forEach(log => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td style="font-size: 0.8rem;">${new Date(log.created_at).toLocaleString()}</td>
            <td style="font-weight: 900;">${log.username || '-'}</td>
            <td><span style="background: #000; color: #fff; padding: 2px 8px; font-size: 0.7rem;">${log.action}</span></td>
            <td style="font-size: 0.8rem;">${log.details}</td>
        `;
        listBody.appendChild(tr);
    });
}

// 상품 등록 또는 수정 제출 처리 함수
async function handleProductSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('productId').value; // 수정 시 ID가 존재함
    
    // 요소 존재 여부 확인 후 값 가져오기
    const brandEl = document.getElementById('brand');
    const nameEl = document.getElementById('name');
    const categoryEl = document.getElementById('category');
    const originalPriceEl = document.getElementById('original_price');
    const priceEl = document.getElementById('price');
    const stockEl = document.getElementById('stock');
    const imageUrlEl = document.getElementById('image_url');
    const descriptionEl = document.getElementById('description');

    const productData = {
        brand: brandEl ? brandEl.value : '',
        name: nameEl ? nameEl.value : '',
        category: categoryEl ? categoryEl.value : '',
        original_price: (originalPriceEl && originalPriceEl.value) ? parseInt(originalPriceEl.value) : null,
        price: priceEl ? parseInt(priceEl.value) : 0,
        stock: stockEl ? parseInt(stockEl.value) : 0,
        image_url: imageUrlEl ? imageUrlEl.value : '',
        description: descriptionEl ? descriptionEl.value : ''
    };

    // ID 유무에 따라 PUT(수정) 또는 POST(등록) 요청 결정
    const url = id ? `${API_BASE_URL}/api/admin/products/${id}` : `${API_BASE_URL}/api/admin/products`;
    const method = id ? 'PUT' : 'POST';

    try {
        const response = await fetch(url, {
            method: method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(productData)
        });

        if (response.ok) {
            alert(id ? '상품이 수정되었습니다.' : '상품이 등록되었습니다.');
            resetForm(); // 폼 초기화
            loadProducts(); // 목록 새로고침
        } else {
            const error = await response.json();
            alert('오류가 발생했습니다: ' + (error.error || '알 수 없는 오류'));
        }
    } catch (error) {
        console.error('상품 저장 실패:', error);
        alert('서버 저장 중 오류가 발생했습니다.');
    }
}

// 수정 버튼 클릭 시 폼에 해당 상품 정보를 채워주는 함수
function editProduct(productId) {
    const product = window.adminProductMap[productId];
    if (!product) {
        console.error('Product not found in map for ID:', productId);
        return;
    }

    const titleEl = document.getElementById('formTitle');
    const idEl = document.getElementById('productId');
    const brandEl = document.getElementById('brand');
    const nameEl = document.getElementById('name');
    const categoryEl = document.getElementById('category');
    const originalPriceEl = document.getElementById('original_price');
    const priceEl = document.getElementById('price');
    const stockEl = document.getElementById('stock');
    const imageUrlEl = document.getElementById('image_url');
    const descriptionEl = document.getElementById('description');
    const submitBtnEl = document.getElementById('submitBtn');

    if (titleEl) titleEl.innerText = '상품 정보 수정';
    if (idEl) idEl.value = product.id;
    if (brandEl) brandEl.value = product.brand || '';
    if (nameEl) nameEl.value = product.name || '';
    if (categoryEl) categoryEl.value = product.category || '';
    if (originalPriceEl) originalPriceEl.value = product.original_price || '';
    if (priceEl) priceEl.value = product.price || 0;
    if (stockEl) stockEl.value = product.stock || 0;
    if (imageUrlEl) imageUrlEl.value = product.image_url || '';
    if (descriptionEl) descriptionEl.value = product.description || '';
    if (submitBtnEl) submitBtnEl.innerText = '수정 완료';
    
    window.scrollTo({ top: 0, behavior: 'smooth' }); // 화면 상단으로 이동
}
window.editProduct = editProduct;

// 상품 삭제 처리 함수
async function deleteProduct(id) {
    if (!confirm('정말 삭제하시겠습니까?')) return;
    try {
        const response = await fetch(`${API_BASE_URL}/api/admin/products/${id}`, { method: 'DELETE' });
        if (response.ok) {
            alert('삭제되었습니다.');
            loadProducts();
        }
    } catch (error) {
        console.error('상품 삭제 실패:', error);
    }
}
window.deleteProduct = deleteProduct;

function resetForm() {
    document.getElementById('productForm').reset();
    document.getElementById('productId').value = '';
    document.getElementById('formTitle').innerText = '새 상품 등록';
    document.getElementById('submitBtn').innerText = '상품 저장';
}

function logoutAdmin() {
    localStorage.removeItem('user');
    window.location.href = 'index.html';
}
