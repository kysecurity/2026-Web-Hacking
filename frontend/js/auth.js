// auth.js - Authentication logic for MyCloset

document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('login');
    const signupForm = document.getElementById('signup');

    const loginError = document.getElementById('authError');

    if (loginForm) {
        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const username = document.getElementById('loginUsername').value;
            const password = document.getElementById('loginPassword').value;

            // Clear previous errors
            if (loginError) {
                loginError.textContent = '';
                loginError.style.display = 'none';
            }

            try {
                const response = await fetch(`${API_BASE_URL}/api/auth/login`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ username, password })
                });

                const result = await response.json();
                if (response.ok) {
                    alert('로그인에 성공하였습니다!');
                    localStorage.setItem('user', JSON.stringify(result.user));
                    
                    if (result.user.isAdmin) {
                        window.location.href = 'admin.html';
                    } else {
                        window.location.href = 'index.html';
                    }
                } else {
                    if (loginError) {
                        loginError.textContent = result.error || '로그인에 실패하였습니다.';
                        loginError.style.display = 'block';
                    } else {
                        alert(result.error || '로그인에 실패하였습니다.');
                    }
                }
            } catch (error) {
                console.error('Login error:', error);
                if (loginError) {
                    loginError.textContent = '서버 연결 중 오류가 발생했습니다.';
                    loginError.style.display = 'block';
                }
            }
        });
    }

    if (signupForm) {
        signupForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const username = document.getElementById('signupUsername').value;
            const name = document.getElementById('signupName').value;
            const email = document.getElementById('signupEmail').value;
            const password = document.getElementById('signupPassword').value;

            const signupError = document.getElementById('authError');
            if (signupError) {
                signupError.textContent = '';
                signupError.style.display = 'none';
            }

            try {
                const response = await fetch(`${API_BASE_URL}/api/auth/register`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ username, name, email, password })
                });

                const result = await response.json();
                if (response.ok) {
                    alert('회원가입이 완료되었습니다! 로그인해 주세요.');
                    window.location.href = 'login.html';
                } else {
                    if (signupError) {
                        signupError.textContent = result.error || '회원가입 중 오류가 발생했습니다.';
                        signupError.style.display = 'block';
                    } else {
                        alert(result.error || '회원가입 중 오류가 발생했습니다.');
                    }
                }
            } catch (error) {
                console.error('Signup error:', error);
                if (signupError) {
                    signupError.textContent = '서버 연결 중 오류가 발생했습니다.';
                    signupError.style.display = 'block';
                }
            }
        });
    }
});
