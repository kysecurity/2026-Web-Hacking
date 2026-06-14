import os, time, psycopg2
from flask import Flask, request, render_template_string, session, redirect, url_for

app = Flask(__name__)
app.secret_key = 'dev-web05-secret'

DB = {
    'host': os.getenv('DB_HOST', '127.0.0.1'),
    'port': int(os.getenv('DB_PORT', '5432')),
    'database': os.getenv('DB_NAME', 'ctf_web05'),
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
body { font-family: 'Segoe UI', sans-serif; background: #f8fafc; }
.navbar { background: #7c3aed; padding: .9rem 2rem; display: flex; justify-content: space-between; align-items: center; }
.navbar .brand { color: #fff; font-weight: 800; font-size: 1.15rem; text-decoration: none; }
.navbar .user-area { display: flex; align-items: center; gap: 1rem; }
.navbar a { color: rgba(255,255,255,.85); text-decoration: none; font-size: .88rem; }
.navbar a:hover { color: #fff; }
.container { max-width: 900px; margin: 2rem auto; padding: 0 1.5rem; }
.card { background: #fff; border-radius: 12px; padding: 2rem; margin-bottom: 1.5rem; box-shadow: 0 1px 6px rgba(0,0,0,.07); }
.card h2 { color: #1e1b4b; margin-bottom: 1rem; }
.profile-header { display: flex; align-items: center; gap: 1.2rem; margin-bottom: 1.5rem; }
.avatar { width: 64px; height: 64px; border-radius: 50%; background: linear-gradient(135deg, #7c3aed, #a78bfa); display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.6rem; font-weight: 700; flex-shrink: 0; }
.profile-name { font-size: 1.3rem; font-weight: 700; color: #1e1b4b; }
.profile-username { color: #6b7280; font-size: .88rem; margin-top: .2rem; }
.bio { color: #374151; line-height: 1.7; padding: 1rem; background: #f9fafb; border-radius: 8px; margin-top: .5rem; }
.flag-bio { color: #065f46; background: #ecfdf5; border: 1px solid #6ee7b7; border-radius: 8px; padding: 1rem; font-family: monospace; font-size: .95rem; margin-top: .5rem; }
.private-badge { display: inline-block; background: #fef2f2; color: #991b1b; padding: .2rem .6rem; border-radius: 9999px; font-size: .75rem; font-weight: 600; margin-left: .5rem; }
.user-list { display: grid; gap: .8rem; }
.user-item { display: flex; align-items: center; gap: 1rem; padding: .8rem 1rem; background: #f8fafc; border-radius: 8px; text-decoration: none; color: inherit; border: 1px solid #e5e7eb; transition: border-color .2s; }
.user-item:hover { border-color: #7c3aed; }
.mini-avatar { width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #7c3aed, #a78bfa); display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 700; flex-shrink: 0; }
input[type=text], input[type=password] { width: 100%; padding: .6rem .9rem; border: 1.5px solid #e5e7eb; border-radius: 8px; font-size: .95rem; margin-bottom: 1rem; }
input:focus { outline: none; border-color: #7c3aed; }
.btn { padding: .65rem 1.5rem; background: #7c3aed; color: #fff; border: none; border-radius: 8px; cursor: pointer; font-size: .95rem; font-weight: 600; }
.btn:hover { background: #6d28d9; }
.error { background: #fef2f2; border: 1px solid #fca5a5; color: #b91c1c; padding: .7rem 1rem; border-radius: 8px; margin-bottom: 1rem; font-size: .88rem; }
footer { text-align: center; color: #9ca3af; font-size: .78rem; padding: 2rem; }
</style>
"""

def nav(username=None):
    if username:
        return f"""
<div class="navbar">
  <a class="brand" href="/feed">ConnectU</a>
  <div class="user-area">
    <a href="/profile?id={session.get('user_id', '')}">내 프로필</a>
    <a href="/users">유저 목록</a>
    <a href="/logout">로그아웃</a>
  </div>
</div>"""
    return '<div class="navbar"><a class="brand" href="/">ConnectU</a></div>'

@app.route('/')
def index():
    if 'username' in session:
        return redirect(url_for('feed'))
    return render_template_string(STYLE + nav() + """
<div class="container">
  <div class="card" style="text-align:center;padding:3rem">
    <h2 style="font-size:2rem;color:#7c3aed;margin-bottom:.5rem">ConnectU</h2>
    <p style="color:#6b7280;margin-bottom:2rem">친구들과 소통하는 공간</p>
    <a href="/login" class="btn">로그인</a>
  </div>
</div>
""")

@app.route('/login', methods=['GET', 'POST'])
def login():
    error = None
    if request.method == 'POST':
        username = request.form.get('username', '')
        password = request.form.get('password', '')
        try:
            conn = get_conn()
            cur = conn.cursor()
            cur.execute("SELECT id, username, nickname FROM users WHERE username=%s AND password=%s",
                        (username, password))
            user = cur.fetchone()
            conn.close()
            if user:
                session['user_id'] = user[0]
                session['username'] = user[1]
                session['nickname'] = user[2]
                return redirect(url_for('feed'))
            else:
                error = '아이디 또는 비밀번호가 올바르지 않습니다.'
        except Exception as e:
            error = str(e)
    return render_template_string(STYLE + nav() + """
<div class="container">
  <div class="card" style="max-width:380px;margin:0 auto">
    <h2>로그인</h2>
    {% if error %}<div class="error">{{ error }}</div>{% endif %}
    <form method="POST" style="margin-top:1rem">
      <label style="font-size:.85rem;color:#374151;display:block;margin-bottom:.3rem">아이디</label>
      <input type="text" name="username" placeholder="아이디">
      <label style="font-size:.85rem;color:#374151;display:block;margin-bottom:.3rem">비밀번호</label>
      <input type="password" name="password" placeholder="비밀번호">
      <button class="btn" style="width:100%">로그인</button>
    </form>
    <p style="text-align:center;margin-top:1rem;font-size:.85rem;color:#6b7280">
      테스트 계정: testuser / test1234
    </p>
  </div>
</div>
""", error=error)

@app.route('/feed')
def feed():
    if 'username' not in session:
        return redirect(url_for('login'))
    nickname = session.get('nickname', '')
    return render_template_string(STYLE + nav(session['username']) + f"""
<div class="container">
  <div class="card">
    <h2>안녕하세요, {nickname}님! 👋</h2>
    <p style="color:#6b7280">오늘도 좋은 하루 되세요. 아래에서 다른 유저 프로필을 확인해보세요.</p>
  </div>
  <div class="card">
    <h2>빠른 탐색</h2>
    <p><a href="/users" style="color:#7c3aed">👥 모든 유저 보기</a> &nbsp;|&nbsp;
       <a href="/profile?id={session.get('user_id', 1)}" style="color:#7c3aed">👤 내 프로필</a></p>
  </div>
</div>
""")

@app.route('/users')
def users():
    if 'username' not in session:
        return redirect(url_for('login'))
    try:
        conn = get_conn()
        cur = conn.cursor()
        cur.execute("SELECT id, nickname, username FROM users ORDER BY id")
        rows = cur.fetchall()
        conn.close()
    except Exception as e:
        rows = []
    items = ''.join(
        f'<a class="user-item" href="/profile?id={r[0]}">'
        f'<div class="mini-avatar">{r[1][0] if r[1] else "?"}</div>'
        f'<div><div style="font-weight:600;color:#1e1b4b">{r[1]}</div>'
        f'<div style="font-size:.82rem;color:#6b7280">@{r[2]}</div></div></a>'
        for r in rows
    )
    return render_template_string(STYLE + nav(session['username']) + f"""
<div class="container">
  <div class="card">
    <h2>유저 목록</h2>
    <div class="user-list" style="margin-top:1rem">{items}</div>
  </div>
</div>
""")

@app.route('/profile')
def profile():
    if 'username' not in session:
        return redirect(url_for('login'))

    uid = request.args.get('id', '')
    try:
        uid = int(uid)
    except:
        return "잘못된 ID", 400

    try:
        conn = get_conn()
        cur = conn.cursor()
        # ⚠️ 취약점: 소유자 확인 없음 — 어떤 id든 조회 가능
        cur.execute("SELECT id, username, nickname, bio, is_private FROM users WHERE id=%s", (uid,))
        user = cur.fetchone()
        conn.close()
    except Exception as e:
        return str(e), 500

    if not user:
        return render_template_string(STYLE + nav(session['username']) + """
<div class="container"><div class="card"><h2>유저를 찾을 수 없습니다.</h2></div></div>""")

    uid_db, uname, nickname, bio, is_private = user
    is_private_badge = '<span class="private-badge">🔒 비공개</span>' if is_private else ''
    avatar_char = nickname[0] if nickname else '?'

    return render_template_string(STYLE + nav(session['username']) + f"""
<div class="container">
  <div class="card">
    <div class="profile-header">
      <div class="avatar">{avatar_char}</div>
      <div>
        <div class="profile-name">{nickname}{is_private_badge}</div>
        <div class="profile-username">@{uname} &nbsp;·&nbsp; ID: {uid_db}</div>
      </div>
    </div>
    <div style="font-size:.85rem;color:#6b7280;margin-bottom:.4rem">소개</div>
    <div class="{'flag-bio' if is_private else 'bio'}">{bio or '(소개 없음)'}</div>
  </div>
</div>
""")

@app.route('/logout')
def logout():
    session.clear()
    return redirect(url_for('index'))

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=9005)
