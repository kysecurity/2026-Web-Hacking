document.addEventListener('DOMContentLoaded', () => {
    // 탭 전환 로직
    const tabs = document.querySelectorAll('.tab');
    const tabContents = document.querySelectorAll('.tab-content');

    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            // 활성 탭 변경
            tabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');

            // 활성 콘텐츠 변경
            const targetId = tab.getAttribute('data-target');
            tabContents.forEach(content => {
                content.classList.remove('active');
            });
            document.getElementById(targetId).classList.add('active');
            
            // 에러 및 결과 초기화
            document.getElementById('findIdError').textContent = '';
            document.getElementById('findPwError').textContent = '';
            document.getElementById('findIdResult').style.display = 'none';
            document.getElementById('findPwResult').style.display = 'none';
            document.getElementById('findIdForm').style.display = 'block';
            document.getElementById('findPwForm').style.display = 'block';
            document.getElementById('findIdForm').reset();
            document.getElementById('findPwForm').reset();
        });
    });

    // 아이디 찾기 처리
    const findIdForm = document.getElementById('findIdForm');
    if (findIdForm) {
        findIdForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const name = document.getElementById('findIdName').value;
            const email = document.getElementById('findIdEmail').value;
            const errorDiv = document.getElementById('findIdError');
            const submitBtn = findIdForm.querySelector('button[type="submit"]');

            try {
                errorDiv.textContent = '';
                submitBtn.disabled = true;
                submitBtn.textContent = '확인 중...';

                const response = await fetch(`${API_BASE_URL}/api/auth/find-id`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name, email })
                });

                const data = await response.json();

                if (response.ok) {
                    findIdForm.style.display = 'none';
                    document.getElementById('foundId').textContent = data.username;
                    document.getElementById('findIdResult').style.display = 'block';
                } else {
                    errorDiv.textContent = data.error || '아이디를 찾는 중 오류가 발생했습니다.';
                }
            } catch (err) {
                errorDiv.textContent = '서버와 통신할 수 없습니다.';
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = '아이디 찾기';
            }
        });
    }

    // 비밀번호 찾기 처리
    const findPwForm = document.getElementById('findPwForm');
    if (findPwForm) {
        findPwForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const username = document.getElementById('findPwUsername').value;
            const name = document.getElementById('findPwName').value;
            const email = document.getElementById('findPwEmail').value;
            const errorDiv = document.getElementById('findPwError');
            const submitBtn = findPwForm.querySelector('button[type="submit"]');

            try {
                errorDiv.textContent = '';
                submitBtn.disabled = true;
                submitBtn.textContent = '처리 중...';

                const response = await fetch(`${API_BASE_URL}/api/auth/reset-password`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ username, name, email })
                });

                const data = await response.json();

                if (response.ok) {
                    findPwForm.style.display = 'none';
                    document.getElementById('tempPassword').textContent = data.tempPassword;
                    document.getElementById('findPwResult').style.display = 'block';
                } else {
                    errorDiv.textContent = data.error || '비밀번호를 재설정하는 중 오류가 발생했습니다.';
                }
            } catch (err) {
                errorDiv.textContent = '서버와 통신할 수 없습니다.';
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = '임시 비밀번호 발급';
            }
        });
    }
});
