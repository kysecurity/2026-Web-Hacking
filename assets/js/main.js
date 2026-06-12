/* ============================================================
   M1Nu kit 밀키트몰 - 메인 JavaScript
   ============================================================ */

'use strict';

// ---- 알림 자동 닫기 ----
document.addEventListener('DOMContentLoaded', function () {
    const alerts = document.querySelectorAll('.alert.alert-dismissible');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 5000);
    });

    // ---- 폼 이중 제출 방지 ----
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function () {
            const submitBtn = form.querySelector('[type="submit"]');
            if (submitBtn) {
                setTimeout(() => {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>처리 중...';
                }, 10);
            }
        });
    });

    // ---- 로그인 폼 엔터키 ----
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('keypress', function (e) {
            if (e.key === 'Enter') loginForm.submit();
        });
    }

    // ---- XSS 방어: 검색 입력에서 스크립트 태그 제거 ----
    document.querySelectorAll('input[type="text"], input[type="search"]').forEach(input => {
        input.addEventListener('input', function () {
            // 스크립트 태그 실시간 제거
            if (/<script/i.test(this.value)) {
                this.value = this.value.replace(/<script[^>]*>.*?<\/script>/gi, '');
                showToast('스크립트 태그는 허용되지 않습니다.', 'warning');
            }
        });
    });

    // ---- 이미지 지연 로딩 ----
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                        imageObserver.unobserve(img);
                    }
                }
            });
        });
        document.querySelectorAll('img[data-src]').forEach(img => imageObserver.observe(img));
    }

    // ---- 스크롤 맨 위로 버튼 ----
    const scrollTopBtn = document.createElement('button');
    scrollTopBtn.innerHTML = '<i class="fas fa-arrow-up"></i>';
    scrollTopBtn.className = 'btn btn-success btn-sm scroll-top-btn';
    scrollTopBtn.style.cssText = 'position:fixed;bottom:30px;right:30px;display:none;z-index:9999;border-radius:50%;width:42px;height:42px;';
    document.body.appendChild(scrollTopBtn);

    window.addEventListener('scroll', () => {
        scrollTopBtn.style.display = window.scrollY > 300 ? 'flex' : 'none';
        scrollTopBtn.style.alignItems = 'center';
        scrollTopBtn.style.justifyContent = 'center';
    });
    scrollTopBtn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
});

// ---- 토스트 알림 ----
function showToast(message, type = 'info') {
    const colors = { info: '#0dcaf0', success: '#198754', warning: '#ffc107', danger: '#dc3545' };
    const toast = document.createElement('div');
    toast.style.cssText = `
        position:fixed;top:80px;right:20px;
        background:${colors[type] || colors.info};color:white;
        padding:12px 20px;border-radius:8px;z-index:10000;
        font-size:0.875rem;box-shadow:0 4px 12px rgba(0,0,0,0.15);
        transition:opacity .3s;max-width:300px;
    `;
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => { toast.style.opacity = '0'; setTimeout(() => toast.remove(), 300); }, 3000);
}

// ---- 파일 업로드 드래그앤드롭 ----
document.addEventListener('DOMContentLoaded', function () {
    const fileInputs = document.querySelectorAll('input[type="file"]');
    fileInputs.forEach(input => {
        const wrapper = document.createElement('div');
        wrapper.className = 'file-drop-zone';
        wrapper.style.cssText = 'border:2px dashed #dee2e6;border-radius:8px;padding:16px;text-align:center;cursor:pointer;transition:border-color .2s;';
        wrapper.innerHTML = '<i class="fas fa-cloud-upload-alt text-muted me-2"></i><span class="text-muted small">파일을 드래그하거나 클릭하여 선택</span>';

        wrapper.addEventListener('dragover', e => {
            e.preventDefault();
            wrapper.style.borderColor = '#198754';
        });
        wrapper.addEventListener('dragleave', () => {
            wrapper.style.borderColor = '#dee2e6';
        });
        wrapper.addEventListener('drop', e => {
            e.preventDefault();
            wrapper.style.borderColor = '#dee2e6';
            if (e.dataTransfer.files.length > 0) {
                input.files = e.dataTransfer.files;
                wrapper.querySelector('span').textContent = e.dataTransfer.files[0].name;
            }
        });
        wrapper.addEventListener('click', () => input.click());
        input.addEventListener('change', () => {
            if (input.files[0]) {
                wrapper.querySelector('span').textContent = input.files[0].name;
            }
        });

        if (input.parentNode) {
            input.style.display = 'none';
            input.parentNode.insertBefore(wrapper, input.nextSibling);
        }
    });
});

// ---- 상품 장바구니 ----
const Cart = {
    items: JSON.parse(localStorage.getItem('cart') || '[]'),

    add(productId, name, price, qty = 1) {
        const existing = this.items.find(i => i.id === productId);
        if (existing) {
            existing.qty = Math.min(10, existing.qty + qty);
        } else {
            this.items.push({ id: productId, name, price, qty });
        }
        this.save();
        this.updateBadge();
        showToast(`장바구니에 담겼습니다.`, 'success');
    },

    save() {
        localStorage.setItem('cart', JSON.stringify(this.items));
    },

    count() {
        return this.items.reduce((sum, i) => sum + i.qty, 0);
    },

    updateBadge() {
        const badge = document.querySelector('.cart-badge');
        if (badge) badge.textContent = this.count();
    }
};

// 초기 장바구니 뱃지 업데이트
document.addEventListener('DOMContentLoaded', () => Cart.updateBadge());
