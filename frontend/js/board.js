document.addEventListener('DOMContentLoaded', () => {
    const postList = document.getElementById('postList');
    const postFormContainer = document.getElementById('postFormContainer');
    const loginPrompt = document.getElementById('loginPrompt');
    const postForm = document.getElementById('postForm');
    
    // 유저 상태 확인
    const userStr = localStorage.getItem('user');
    let currentUser = null;
    
    if (userStr) {
        try {
            currentUser = JSON.parse(userStr);
            // 로그인 했으면 글쓰기 폼 표시, 로그인 안내 숨김
            loginPrompt.style.display = 'none';
            postFormContainer.style.display = 'block';
        } catch (e) {
            console.error('Invalid user data');
        }
    }

    // 게시글 불러오기
    async function loadPosts() {
        try {
            const response = await fetch(`${API_BASE_URL}/api/posts`);
            if (!response.ok) throw new Error('API Error');
            const data = await response.json();
            
            renderPosts(data.data);
        } catch (err) {
            postList.innerHTML = `<p style="text-align:center; color:red;">게시글을 불러오는데 실패했습니다: ${err.message}</p>`;
        }
    }

    function renderPosts(posts) {
        if (!posts || posts.length === 0) {
            postList.innerHTML = '<p style="text-align:center; padding: 20px; color:#888;">아직 작성된 게시글이 없습니다. 첫 게시글을 작성해보세요!</p>';
            return;
        }

        postList.innerHTML = '';
        posts.forEach(post => {
            const date = new Date(post.created_at).toLocaleString('ko-KR', { 
                year: 'numeric', month: '2-digit', day: '2-digit', 
                hour: '2-digit', minute: '2-digit' 
            });

            // 관리자면 삭제 버튼 표시
            const isAdmin = currentUser && currentUser.isAdmin;
            const deleteBtnHtml = isAdmin ? `<button class="delete-btn" onclick="deletePost(${post.id})">삭제</button>` : '';

            const postEl = document.createElement('div');
            postEl.className = 'post-item';
            postEl.innerHTML = `
                ${deleteBtnHtml}
                <div class="post-title">${escapeHTML(post.title)}</div>
                <div class="post-meta">
                    <span>작성자: ${escapeHTML(post.username)}</span>
                    <span>작성일: ${date}</span>
                </div>
                <div class="post-content">${escapeHTML(post.content)}</div>
            `;
            postList.appendChild(postEl);
        });
    }

    // 새 글 작성
    if (postForm) {
        postForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            if (!currentUser) {
                alert('로그인이 필요합니다.');
                return;
            }

            const title = document.getElementById('postTitle').value;
            const content = document.getElementById('postContent').value;

            try {
                const response = await fetch(`${API_BASE_URL}/api/posts`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        user_id: currentUser.id,
                        username: currentUser.username || currentUser.name,
                        title: title,
                        content: content
                    })
                });

                const result = await response.json();
                
                if (response.ok) {
                    alert('게시글이 등록되었습니다.');
                    postForm.reset();
                    loadPosts(); // 목록 새로고침
                } else {
                    alert(result.error || '등록 실패');
                }
            } catch (err) {
                alert('서버와 통신 중 오류가 발생했습니다.');
            }
        });
    }

    // XSS 방지 유틸리티
    function escapeHTML(str) {
        if (!str) return '';
        return str.replace(/[&<>'"]/g, 
            tag => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                "'": '&#39;',
                '"': '&quot;'
            }[tag] || tag)
        );
    }

    // 전역 스코프에 삭제 함수 노출 (인라인 onclick용)
    window.deletePost = async function(id) {
        if (!confirm('정말로 이 게시글을 삭제하시겠습니까? (어드민 권한)')) return;
        
        try {
            const response = await fetch(`${API_BASE_URL}/api/admin/posts/${id}`, {
                method: 'DELETE'
            });
            const result = await response.json();
            
            if (response.ok) {
                alert('삭제되었습니다.');
                loadPosts(); // 목록 새로고침
            } else {
                alert(result.error || '삭제 실패');
            }
        } catch (err) {
            alert('서버와 통신 중 오류가 발생했습니다.');
        }
    };

    // 초기 로드
    loadPosts();
});
