from flask import Flask, request, make_response, render_template_string, redirect, url_for

app = Flask(__name__)

FLAG = "FLAG{c00k13_r0l3_4dm1n_cl13nt_s1d3_4uth}"

STYLE = """
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Segoe UI', sans-serif; background: #0f172a; color: #e2e8f0; min-height: 100vh; }
.navbar { background: #1e293b; border-bottom: 1px solid #334155; padding: .9rem 2rem; display: flex; justify-content: space-between; align-items: center; }
.navbar .brand { color: #7dd3fc; font-weight: 700; font-size: 1rem; }
.navbar .user-info { font-size: .85rem; color: #94a3b8; }
.container { max-width: 900px; margin: 2.5rem auto; padding: 0 1.5rem; }
.card { background: #1e293b; border: 1px solid #334155; border-radius: 10px; padding: 2rem; margin-bottom: 1.5rem; }
.card h2 { color: #f1f5f9; margin-bottom: 1rem; font-size: 1.2rem; }
.card p { color: #94a3b8; line-height: 1.6; margin-bottom: .6rem; }
.badge { display: inline-block; padding: .2rem .7rem; border-radius: 9999px; font-size: .78rem; font-weight: 600; }
.badge-guest { background: rgba(148,163,184,.15); color: #94a3b8; }
.badge-admin { background: rgba(239,68,68,.15); color: #f87171; }
.alert { padding: 1rem 1.2rem; border-radius: 8px; margin-bottom: 1.5rem; font-size: .9rem; }
.alert-warn { background: rgba(234,179,8,.1); border: 1px solid rgba(234,179,8,.3); color: #fde047; }
.alert-success { background: rgba(34,197,94,.1); border: 1px solid rgba(34,197,94,.3); color: #4ade80; }
.flag-box { font-family: monospace; font-size: 1.05rem; background: rgba(34,197,94,.08); border: 1px solid rgba(34,197,94,.25); padding: 1rem 1.5rem; border-radius: 8px; color: #4ade80; margin-top: 1rem; letter-spacing: .02em; }
.sidebar { display: grid; grid-template-columns: 220px 1fr; gap: 1.5rem; }
.menu { background: #1e293b; border: 1px solid #334155; border-radius: 10px; padding: 1rem; height: fit-content; }
.menu a { display: block; color: #94a3b8; text-decoration: none; padding: .5rem .8rem; border-radius: 6px; font-size: .9rem; margin-bottom: .2rem; }
.menu a:hover { background: #334155; color: #e2e8f0; }
.menu a.active { background: #334155; color: #7dd3fc; }
footer { text-align: center; color: #475569; font-size: .78rem; padding: 2rem; border-top: 1px solid #1e293b; margin-top: 3rem; }
</style>
"""

@app.route('/')
def index():
    role = request.cookies.get('role', 'guest')
    resp = make_response(render_template_string(STYLE + f"""
<div class="navbar">
  <span class="brand">⚙️ InternalHub</span>
  <span class="user-info">접속 권한: <span class="badge badge-{'admin' if role == 'admin' else 'guest'}">{role}</span></span>
</div>
<div class="container">
  <div class="sidebar">
    <div class="menu">
      <a href="/" class="active">📊 대시보드</a>
      <a href="/reports">📋 보고서</a>
      <a href="/settings">⚙️ 설정</a>
      <a href="/admin">🔐 관리자</a>
    </div>
    <div>
      <div class="card">
        <h2>대시보드</h2>
        <p>현재 역할: <span class="badge badge-{'admin' if role == 'admin' else 'guest'}">{role}</span></p>
        <p style="margin-top:.8rem">일반 사용자로 로그인되어 있습니다. 관리자 패널에 접근하려면 권한이 필요합니다.</p>
      </div>
      <div class="card">
        <h2>시스템 공지</h2>
        <p>현재 서버 상태: 정상 운영 중</p>
        <p>마지막 업데이트: 2025-04-26</p>
      </div>
    </div>
  </div>
</div>
<footer>InternalHub &mdash; 내부 업무 시스템</footer>
"""))
    if 'role' not in request.cookies:
        resp.set_cookie('role', 'guest', httponly=False)  # httponly=False: 쿠키 조작 가능
    return resp

@app.route('/admin')
def admin():
    role = request.cookies.get('role', 'guest')
    if role == 'admin':
        return render_template_string(STYLE + f"""
<div class="navbar">
  <span class="brand">⚙️ InternalHub</span>
  <span class="user-info">접속 권한: <span class="badge badge-admin">admin</span></span>
</div>
<div class="container">
  <div class="alert alert-success">✅ 관리자 인증 성공 — 쿠키 값이 확인되었습니다.</div>
  <div class="card">
    <h2>🔐 관리자 패널</h2>
    <p>서버 쿠키 검증 결과: <strong style="color:#4ade80">PASS</strong></p>
    <p>role 쿠키 값: <code style="background:#0f172a;padding:.2rem .5rem;border-radius:4px">admin</code></p>
    <div class="flag-box">{FLAG}</div>
  </div>
</div>
<footer>InternalHub &mdash; 내부 업무 시스템</footer>
""")
    else:
        return render_template_string(STYLE + f"""
<div class="navbar">
  <span class="brand">⚙️ InternalHub</span>
  <span class="user-info">접속 권한: <span class="badge badge-guest">{role}</span></span>
</div>
<div class="container">
  <div class="alert alert-warn">⚠️ 관리자 권한이 필요합니다. 현재 role: <strong>{role}</strong></div>
  <div class="card">
    <h2>🔐 관리자 패널</h2>
    <p>이 페이지는 관리자만 접근할 수 있습니다.</p>
    <p style="margin-top:.8rem">접근 거부됨 — <a href="/" style="color:#7dd3fc">돌아가기</a></p>
  </div>
</div>
<footer>InternalHub &mdash; 내부 업무 시스템</footer>
"""), 403

@app.route('/reports')
def reports():
    return render_template_string(STYLE + """
<div class="navbar"><span class="brand">⚙️ InternalHub</span></div>
<div class="container"><div class="card"><h2>보고서</h2><p>이번 달 보고서가 없습니다.</p></div></div>
""")

@app.route('/settings')
def settings():
    return render_template_string(STYLE + """
<div class="navbar"><span class="brand">⚙️ InternalHub</span></div>
<div class="container"><div class="card"><h2>설정</h2><p>권한이 없습니다.</p></div></div>
""")

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=9003)
