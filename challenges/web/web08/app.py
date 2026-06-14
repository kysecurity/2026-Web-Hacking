import re
from flask import Flask, request, render_template_string

app = Flask(__name__)

FLAG = "FLAG{sst1_j1nj42_w4f_byp4ss_rc3_r00t_0wn3d}"

# WAF: 차단 패턴
WAF_PATTERNS = [
    r'_',           # 언더스코어 (직접 입력 차단)
    r'os\b',        # os 키워드
    r'\bimport\b',  # import 키워드
    r"'",           # 작은따옴표
    r'popen',       # popen
    r'system',      # system
    r'eval',        # eval
    r'exec\b',      # exec
    r'subprocess',  # subprocess
]

def waf_check(s):
    for pat in WAF_PATTERNS:
        if re.search(pat, s, re.IGNORECASE):
            return True, pat
    return False, None

STYLE = """
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Segoe UI', sans-serif; background: #fff9f0; min-height: 100vh; }
.header { background: linear-gradient(135deg, #ff6b35, #f7931e); color: #fff; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; }
.brand { font-weight: 800; font-size: 1.2rem; }
.container { max-width: 700px; margin: 3rem auto; padding: 0 1.5rem; }
.greeting-card { background: #fff; border-radius: 16px; padding: 3rem; box-shadow: 0 4px 24px rgba(255,107,53,.15); text-align: center; }
.greeting-card h1 { color: #ff6b35; font-size: 2rem; margin-bottom: .5rem; }
.greeting-card p { color: #888; margin-bottom: 2rem; }
.form-wrap { max-width: 420px; margin: 0 auto; }
.input-group { position: relative; margin-bottom: 1.2rem; }
.input-group input { width: 100%; padding: .8rem 1rem; border: 2px solid #ffe0cc; border-radius: 10px; font-size: 1rem; transition: border-color .2s; }
.input-group input:focus { outline: none; border-color: #ff6b35; }
.btn { width: 100%; padding: .85rem; background: linear-gradient(135deg, #ff6b35, #f7931e); color: #fff; border: none; border-radius: 10px; font-size: 1rem; font-weight: 700; cursor: pointer; transition: opacity .2s; }
.btn:hover { opacity: .9; }
.result { margin-top: 2rem; padding: 1.5rem; background: linear-gradient(135deg, #fff9f0, #ffe8d6); border-radius: 12px; border: 2px solid #ffd0b0; font-size: 1.2rem; color: #c0392b; }
.waf-block { background: #fff5f5; border: 2px solid #fc8181; border-radius: 12px; padding: 1.2rem; margin-top: 1.5rem; }
.waf-block h3 { color: #c53030; margin-bottom: .4rem; font-size: .95rem; }
.waf-block p { color: #744210; font-size: .85rem; font-family: monospace; }
.info-card { background: #fff; border-radius: 12px; padding: 1.5rem; margin-top: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
.info-card h3 { color: #444; font-size: .95rem; margin-bottom: .8rem; }
.info-card code { background: #f5f5f5; padding: .2rem .5rem; border-radius: 4px; font-size: .82rem; color: #c0392b; }
footer { text-align: center; color: #ccc; font-size: .78rem; padding: 2rem; }
</style>
"""

@app.route('/', methods=['GET', 'POST'])
def index():
    result = None
    waf_blocked = None
    name_val = ''

    if request.method == 'POST':
        name = request.form.get('name', '')
        name_val = name

        blocked, pattern = waf_check(name)
        if blocked:
            waf_blocked = f"차단된 패턴: {pattern}"
        else:
            try:
                # ⚠️ 취약점: 사용자 입력이 render_template_string에 직접 삽입됨
                # Flask 컨텍스트(request, config 등) 포함 → 강력한 SSTI
                rendered = render_template_string(f"안녕하세요, {name}님! 🎉")
                result = rendered
            except Exception as e:
                result = f"[오류] {e}"

    return render_template_string(STYLE + """
<div class="header">
  <span class="brand">🎉 GreetMe</span>
  <span style="font-size:.85rem;opacity:.85">이름을 입력하면 특별한 인사말을 드려요!</span>
</div>
<div class="container">
  <div class="greeting-card">
    <h1>반가워요!</h1>
    <p>이름을 입력하면 맞춤 인사말을 만들어드립니다.</p>
    <div class="form-wrap">
      <form method="POST">
        <div class="input-group">
          <input type="text" name="name" placeholder="이름을 입력하세요..."
                 value="{{ name_val }}" autocomplete="off">
        </div>
        <button class="btn" type="submit">인사말 생성 ✨</button>
      </form>
    </div>
    {% if waf_blocked %}
    <div class="waf-block">
      <h3>🚫 WAF 차단</h3>
      <p>{{ waf_blocked }}</p>
    </div>
    {% endif %}
    {% if result %}
    <div class="result">{{ result }}</div>
    {% endif %}
  </div>
  <div class="info-card">
    <h3>ℹ️ 서버 정보</h3>
    <p>템플릿 엔진: <code>Jinja2</code> &nbsp;|&nbsp; 언어: <code>Python 3.11</code> &nbsp;|&nbsp; 프레임워크: <code>Flask 3.x</code></p>
    <p style="margin-top:.5rem;color:#888;font-size:.82rem">WAF가 일부 위험한 패턴을 차단합니다.</p>
  </div>
</div>
<footer>GreetMe &copy; 2025</footer>
""", result=result, waf_blocked=waf_blocked, name_val=name_val)

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=9008)
