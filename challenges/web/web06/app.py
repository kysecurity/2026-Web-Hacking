import pickle, base64, os
from flask import Flask, request, render_template_string, make_response, redirect, url_for

app = Flask(__name__)

FLAG = "FLAG{p1ckl3_d3s3r14l1z4t10n_rc3_0wn3d}"

# 플래그 파일 생성
with open('flag.txt', 'w') as f:
    f.write(FLAG)

DEFAULT_PREFS = {
    'theme': 'light',
    'language': 'ko',
    'notifications': True,
    'username': 'guest'
}

def load_prefs(cookie_val):
    """⚠️ 취약점: 사용자 입력 pickle을 검증 없이 역직렬화"""
    try:
        raw = base64.b64decode(cookie_val)
        return pickle.loads(raw)   # 취약!
    except Exception:
        return dict(DEFAULT_PREFS)

def save_prefs(prefs):
    raw = pickle.dumps(prefs)
    return base64.b64encode(raw).decode()

STYLE = """
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Segoe UI', sans-serif; background: #f1f5f9; }
.navbar { background: #1d4ed8; padding: .85rem 2rem; display: flex; justify-content: space-between; align-items: center; }
.brand { color: #fff; font-weight: 700; font-size: 1.05rem; }
.navbar span { color: rgba(255,255,255,.75); font-size: .85rem; }
.container { max-width: 860px; margin: 2.5rem auto; padding: 0 1.5rem; }
.grid { display: grid; grid-template-columns: 240px 1fr; gap: 1.5rem; }
.sidebar .card { background: #fff; border-radius: 10px; padding: 1.5rem; box-shadow: 0 1px 4px rgba(0,0,0,.06); }
.menu-item { display: flex; align-items: center; gap: .7rem; padding: .55rem .8rem; border-radius: 7px; cursor: pointer; color: #374151; font-size: .9rem; text-decoration: none; margin-bottom: .2rem; }
.menu-item:hover, .menu-item.active { background: #eff6ff; color: #1d4ed8; }
.card { background: #fff; border-radius: 10px; padding: 2rem; box-shadow: 0 1px 4px rgba(0,0,0,.06); margin-bottom: 1.5rem; }
.card h2 { color: #1e293b; margin-bottom: 1.2rem; font-size: 1.1rem; }
.setting-row { display: flex; justify-content: space-between; align-items: center; padding: .9rem 0; border-bottom: 1px solid #f1f5f9; }
.setting-row:last-child { border-bottom: none; }
.setting-label { font-size: .9rem; color: #374151; }
.setting-label small { display: block; color: #9ca3af; font-size: .78rem; margin-top: .1rem; }
select, input[type=text] { padding: .4rem .7rem; border: 1px solid #e5e7eb; border-radius: 6px; font-size: .88rem; color: #374151; }
.toggle { width: 40px; height: 22px; background: #d1d5db; border-radius: 11px; cursor: pointer; position: relative; transition: background .2s; }
.toggle.on { background: #1d4ed8; }
.toggle::after { content: ''; position: absolute; width: 16px; height: 16px; background: #fff; border-radius: 50%; top: 3px; left: 3px; transition: transform .2s; }
.toggle.on::after { transform: translateX(18px); }
.btn { padding: .6rem 1.4rem; background: #1d4ed8; color: #fff; border: none; border-radius: 7px; cursor: pointer; font-size: .9rem; font-weight: 600; }
.btn:hover { background: #1e40af; }
.btn-secondary { background: #f1f5f9; color: #374151; border: 1px solid #e5e7eb; }
.btn-secondary:hover { background: #e5e7eb; }
.debug-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.2rem; font-family: monospace; font-size: .82rem; color: #475569; word-break: break-all; margin-top: 1rem; }
.debug-box strong { color: #1e293b; }
.pref-item { display: flex; justify-content: space-between; padding: .35rem 0; font-size: .88rem; }
.pref-key { color: #6b7280; }
.pref-val { color: #1e293b; font-weight: 500; }
footer { text-align: center; color: #94a3b8; font-size: .78rem; padding: 2rem; }
</style>
"""

@app.route('/')
def index():
    cookie_val = request.cookies.get('prefs')
    if cookie_val:
        prefs = load_prefs(cookie_val)
    else:
        prefs = dict(DEFAULT_PREFS)

    username = prefs.get('username', 'guest') if isinstance(prefs, dict) else 'unknown'
    theme    = prefs.get('theme', 'light')    if isinstance(prefs, dict) else 'light'
    lang     = prefs.get('language', 'ko')    if isinstance(prefs, dict) else 'ko'
    notif    = prefs.get('notifications', True) if isinstance(prefs, dict) else True

    # 디버그: 현재 쿠키 값 노출 (의도적 정보 노출)
    debug_cookie = cookie_val or save_prefs(DEFAULT_PREFS)

    return render_template_string(STYLE + f"""
<div class="navbar">
  <span class="brand">⚙️ UserConfig</span>
  <span>환경설정 관리 시스템 | 사용자: {username}</span>
</div>
<div class="container">
  <div class="grid">
    <div class="sidebar">
      <div class="card">
        <a class="menu-item active" href="/">⚙️ 환경설정</a>
        <a class="menu-item" href="/profile">👤 프로필</a>
        <a class="menu-item" href="/help">❓ 도움말</a>
      </div>
    </div>
    <div>
      <form method="POST" action="/save">
        <div class="card">
          <h2>일반 설정</h2>
          <div class="setting-row">
            <div class="setting-label">테마<small>밝기 모드 선택</small></div>
            <select name="theme">
              <option value="light" {'selected' if theme=='light' else ''}>라이트</option>
              <option value="dark"  {'selected' if theme=='dark'  else ''}>다크</option>
            </select>
          </div>
          <div class="setting-row">
            <div class="setting-label">언어<small>인터페이스 언어</small></div>
            <select name="language">
              <option value="ko" {'selected' if lang=='ko' else ''}>한국어</option>
              <option value="en" {'selected' if lang=='en' else ''}>English</option>
            </select>
          </div>
          <div class="setting-row">
            <div class="setting-label">알림<small>이메일 알림 수신</small></div>
            <select name="notifications">
              <option value="1" {'selected' if notif else ''}>사용</option>
              <option value="0" {'selected' if not notif else ''}>사용 안함</option>
            </select>
          </div>
          <div style="margin-top:1.2rem;display:flex;gap:.7rem">
            <button class="btn" type="submit">저장</button>
            <a href="/reset" class="btn btn-secondary" style="text-decoration:none">초기화</a>
          </div>
        </div>
      </form>
      <div class="card">
        <h2>🔧 개발자 디버그</h2>
        <p style="color:#6b7280;font-size:.85rem;margin-bottom:.8rem">현재 환경설정이 쿠키에 직렬화되어 저장됩니다.</p>
        <div class="debug-box">
          <strong>Cookie (prefs):</strong><br>
          {debug_cookie}
        </div>
        <p style="color:#94a3b8;font-size:.78rem;margin-top:.6rem">이 값을 수정해 환경설정을 변경할 수 있습니다.</p>
      </div>
    </div>
  </div>
</div>
<footer>UserConfig System &copy; 2025</footer>
""")

@app.route('/save', methods=['POST'])
def save():
    prefs = {
        'theme':         request.form.get('theme', 'light'),
        'language':      request.form.get('language', 'ko'),
        'notifications': request.form.get('notifications', '1') == '1',
        'username':      'guest'
    }
    resp = make_response(redirect(url_for('index')))
    resp.set_cookie('prefs', save_prefs(prefs), httponly=False)
    return resp

@app.route('/reset')
def reset():
    resp = make_response(redirect(url_for('index')))
    resp.delete_cookie('prefs')
    return resp

@app.route('/profile')
def profile():
    cookie_val = request.cookies.get('prefs')
    prefs = load_prefs(cookie_val) if cookie_val else DEFAULT_PREFS
    result = str(prefs) if not isinstance(prefs, dict) else None
    username = prefs.get('username', 'guest') if isinstance(prefs, dict) else 'guest'
    return render_template_string(STYLE + f"""
<div class="navbar"><span class="brand">⚙️ UserConfig</span><span>사용자: {username}</span></div>
<div class="container">
  <div class="card">
    <h2>👤 프로필</h2>
    {"<div style='background:#ecfdf5;border:1px solid #6ee7b7;border-radius:8px;padding:1rem;font-family:monospace;color:#065f46;margin-top:1rem'>" + str(result) + "</div>" if result else ""}
    <div style="margin-top:1rem">
      {"<br>".join(f'<div class=\"pref-item\"><span class=\"pref-key\">{k}</span><span class=\"pref-val\">{v}</span></div>' for k, v in (prefs.items() if isinstance(prefs, dict) else {}.items()))}
    </div>
  </div>
</div>
""")

@app.route('/help')
def help_page():
    return render_template_string(STYLE + """
<div class="navbar"><span class="brand">⚙️ UserConfig</span></div>
<div class="container">
  <div class="card">
    <h2>❓ 도움말</h2>
    <p style="color:#6b7280;margin-bottom:1rem">환경설정은 <code>prefs</code> 쿠키에 저장됩니다.</p>
    <p style="color:#6b7280">Python pickle 형식으로 직렬화되어 base64 인코딩 후 저장됩니다.</p>
  </div>
</div>
""")

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=9006)
