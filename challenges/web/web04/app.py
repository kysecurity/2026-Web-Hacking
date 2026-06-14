import os, time
import psycopg2
from flask import Flask, request, render_template_string, session, redirect, url_for

app = Flask(__name__)
app.secret_key = 'dev-secret-not-important'

FLAG = "FLAG{sql_1nj3ct10n_4uth_byp4ss_4dm1n_l0g1n}"

DB = {
    'host': os.getenv('DB_HOST', '127.0.0.1'),
    'port': int(os.getenv('DB_PORT', '5432')),
    'database': os.getenv('DB_NAME', 'ctf_web04'),
    'user': os.getenv('DB_USER', 'postgres'),
    'password': os.getenv('DB_PASS', 'ctfpass'),
}

def get_conn():
    for _ in range(10):
        try:
            return psycopg2.connect(**DB)
        except Exception:
            time.sleep(2)
    raise RuntimeError("DB 연결 실패")

STYLE = """
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Segoe UI', sans-serif; background: #f0f4f8; display: flex; flex-direction: column; min-height: 100vh; }
.topbar { background: #1a365d; color: #fff; padding: .7rem 2rem; font-size: .82rem; display: flex; justify-content: space-between; }
.navbar { background: #2a4a7f; padding: .8rem 2rem; display: flex; justify-content: space-between; align-items: center; }
.navbar .brand { color: #fff; font-weight: 700; font-size: 1.05rem; }
.center { flex: 1; display: flex; align-items: center; justify-content: center; padding: 3rem 1rem; }
.login-card { background: #fff; border-radius: 12px; padding: 2.5rem; width: 100%; max-width: 420px; box-shadow: 0 4px 20px rgba(0,0,0,.1); }
.login-card h2 { text-align: center; margin-bottom: .4rem; color: #1a365d; font-size: 1.4rem; }
.login-card .subtitle { text-align: center; color: #718096; font-size: .85rem; margin-bottom: 2rem; }
label { display: block; font-size: .85rem; color: #4a5568; margin-bottom: .35rem; font-weight: 500; }
input[type=text], input[type=password] { width: 100%; padding: .65rem .9rem; border: 1.5px solid #e2e8f0; border-radius: 8px; font-size: .95rem; margin-bottom: 1.2rem; transition: border-color .2s; }
input:focus { outline: none; border-color: #2a4a7f; }
.btn { width: 100%; padding: .75rem; background: #2a4a7f; color: #fff; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: background .2s; }
.btn:hover { background: #1a365d; }
.error { background: #fff5f5; border: 1px solid #fed7d7; color: #c53030; padding: .75rem 1rem; border-radius: 8px; font-size: .88rem; margin-bottom: 1.2rem; }
.welcome { background: #fff; border-radius: 12px; padding: 2.5rem; max-width: 600px; width: 100%; box-shadow: 0 4px 20px rgba(0,0,0,.1); text-align: center; }
.welcome h2 { color: #1a365d; margin-bottom: .5rem; }
.welcome p { color: #718096; margin-bottom: 1rem; }
.flag-box { background: #f0fff4; border: 2px solid #68d391; border-radius: 8px; padding: 1.2rem; font-family: monospace; font-size: 1rem; color: #276749; margin-top: 1rem; word-break: break-all; }
footer { background: #1a365d; color: #a0aec0; text-align: center; padding: 1rem; font-size: .78rem; margin-top: auto; }
</style>
"""

@app.route('/', methods=['GET', 'POST'])
def login():
    error = None
    if request.method == 'POST':
        username = request.form.get('username', '')
        password = request.form.get('password', '')
        try:
            conn = get_conn()
            cur = conn.cursor()
            # ⚠️ 취약점: SQL 인젝션 — 입력값을 그대로 쿼리에 삽입
            query = f"SELECT id, username, role FROM users WHERE username='{username}' AND password='{password}'"
            cur.execute(query)
            user = cur.fetchone()
            conn.close()
            if user:
                session['user_id'] = user[0]
                session['username'] = user[1]
                session['role'] = user[2]
                return redirect(url_for('dashboard'))
            else:
                error = '아이디 또는 비밀번호가 올바르지 않습니다.'
        except Exception as e:
            error = f'오류가 발생했습니다: {e}'

    return render_template_string(STYLE + """
<div class="topbar">
  <span>🏦 KoreaBank 인터넷뱅킹</span>
  <span>고객센터: 1588-0000</span>
</div>
<div class="navbar"><span class="brand">🏦 KoreaBank</span></div>
<div class="center">
  <div class="login-card">
    <h2>로그인</h2>
    <p class="subtitle">인터넷뱅킹 서비스 이용을 위해 로그인하세요</p>
    {% if error %}
    <div class="error">{{ error }}</div>
    {% endif %}
    <form method="POST">
      <label>아이디</label>
      <input type="text" name="username" placeholder="아이디 입력" autocomplete="off">
      <label>비밀번호</label>
      <input type="password" name="password" placeholder="비밀번호 입력">
      <button class="btn" type="submit">로그인</button>
    </form>
  </div>
</div>
<footer>&copy; 2025 KoreaBank. All rights reserved.</footer>
""", error=error)

@app.route('/dashboard')
def dashboard():
    if 'username' not in session:
        return redirect(url_for('login'))
    username = session.get('username', '')
    role = session.get('role', 'user')
    show_flag = (role == 'admin')
    return render_template_string(STYLE + """
<div class="topbar"><span>🏦 KoreaBank 인터넷뱅킹</span><span>고객센터: 1588-0000</span></div>
<div class="navbar"><span class="brand">🏦 KoreaBank</span></div>
<div class="center">
  <div class="welcome">
    <h2>환영합니다, {{ username }}님!</h2>
    <p>로그인에 성공했습니다. 역할: <strong>{{ role }}</strong></p>
    {% if show_flag %}
    <p style="color:#2f855a;margin-top:.5rem">관리자 계정으로 로그인하셨습니다.</p>
    <div class="flag-box">{{ flag }}</div>
    {% else %}
    <p style="color:#718096;margin-top:.5rem">일반 사용자 계정입니다. 관리자 계정으로 로그인하면 플래그를 획득할 수 있습니다.</p>
    {% endif %}
    <br>
    <a href="/logout" style="color:#2a4a7f;font-size:.9rem">로그아웃</a>
  </div>
</div>
<footer>&copy; 2025 KoreaBank. All rights reserved.</footer>
""", username=username, role=role, show_flag=show_flag, flag=FLAG if show_flag else '')

@app.route('/logout')
def logout():
    session.clear()
    return redirect(url_for('login'))

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=9004)
