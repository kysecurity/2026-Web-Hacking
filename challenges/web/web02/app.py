from flask import Flask, render_template_string, send_from_directory
import os

app = Flask(__name__, static_folder='static')

FLAG = "FLAG{html_s0urc3_c0mm3nt_d3v_l3ft_s3cr3t}"

# static/app.js 생성
os.makedirs('static', exist_ok=True)
with open('static/app.js', 'w') as f:
    f.write("""// Blog utility functions
// TODO: cleanup before production deploy
// dev_secret = "not the flag here"
function toggleDark() {
  document.body.classList.toggle('dark');
  localStorage.setItem('dark', document.body.classList.contains('dark'));
}
function initTheme() {
  if (localStorage.getItem('dark') === 'true') document.body.classList.add('dark');
}
// staging_api_key = "sk-dev-PLACEHOLDER"  <-- rotate before deploy
initTheme();
""")

STYLE = """
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: Georgia, serif; background: #fafafa; color: #333; }
.header { border-bottom: 2px solid #333; padding: 1.5rem 2rem; display: flex; justify-content: space-between; align-items: baseline; }
.header h1 { font-size: 1.6rem; }
.header nav a { color: #555; text-decoration: none; margin-left: 1.2rem; font-size: .9rem; }
.header nav a:hover { color: #000; text-decoration: underline; }
.container { max-width: 760px; margin: 2.5rem auto; padding: 0 1.5rem; }
.post { margin-bottom: 3rem; padding-bottom: 3rem; border-bottom: 1px solid #eee; }
.post h2 { font-size: 1.5rem; margin-bottom: .4rem; }
.post .meta { color: #888; font-size: .82rem; margin-bottom: 1rem; }
.post p { line-height: 1.8; color: #444; }
.post a { color: #2563eb; }
.tag { display: inline-block; background: #f0f0f0; padding: .15rem .5rem; border-radius: 3px; font-size: .78rem; margin-right: .3rem; }
footer { text-align: center; color: #aaa; font-size: .8rem; padding: 2rem; border-top: 1px solid #eee; margin-top: 2rem; }
</style>
"""

@app.route('/')
def index():
    return render_template_string(STYLE + f"""
<!-- 개발 메모: 배포 전 삭제할 것 -->
<!-- backup_path: /old-backup-2023/ -->
<!-- FLAG: {FLAG} -->
<!-- TODO: API 키 환경변수로 이동 -->
<div class="header">
  <h1>Dev.log</h1>
  <nav>
    <a href="/">홈</a>
    <a href="/about">소개</a>
    <a href="/archive">아카이브</a>
  </nav>
</div>
<div class="container">
  <article class="post">
    <h2><a href="/post/3">CTF 대회 후기 — 웹 해킹 입문기</a></h2>
    <div class="meta">2025-04-15 · <span class="tag">ctf</span><span class="tag">web</span></div>
    <p>지난 주말 참가한 CTF 대회에서 웹 카테고리 3문제를 풀었습니다. 생각보다 기초적인 취약점들이 많았고, 개발자의 실수가 얼마나 치명적인지 다시금 깨달았습니다...</p>
  </article>
  <article class="post">
    <h2><a href="/post/2">Flask 애플리케이션 보안 체크리스트</a></h2>
    <div class="meta">2025-03-28 · <span class="tag">flask</span><span class="tag">security</span></div>
    <p>Flask로 웹 서비스를 만들 때 놓치기 쉬운 보안 설정들을 정리했습니다. CSRF, XSS, SQL 인젝션 방어 방법을 단계별로 설명합니다...</p>
  </article>
  <article class="post">
    <h2><a href="/post/1">PostgreSQL 성능 튜닝 실전 가이드</a></h2>
    <div class="meta">2025-03-10 · <span class="tag">postgresql</span><span class="tag">performance</span></div>
    <p>운영 환경에서 PostgreSQL 쿼리 성능이 저하될 때 단계적으로 원인을 찾고 해결하는 방법을 공유합니다...</p>
  </article>
</div>
<footer>Dev.log &mdash; 개발자의 일상 기록</footer>
<script src="/static/app.js"></script>
""")

@app.route('/post/<int:post_id>')
def post(post_id):
    return render_template_string(STYLE + """
<div class="header"><h1>Dev.log</h1><nav><a href="/">홈</a></nav></div>
<div class="container"><div class="post"><h2>포스트를 불러오는 중...</h2><p>잠시 후 다시 시도해주세요.</p></div></div>
<footer>Dev.log</footer>
""")

@app.route('/about')
def about():
    return render_template_string(STYLE + """
<div class="header"><h1>Dev.log</h1><nav><a href="/">홈</a><a href="/about">소개</a></nav></div>
<div class="container">
  <div class="post">
    <h2>소개</h2>
    <p>백엔드 개발자입니다. Python, PostgreSQL, 보안을 좋아합니다.</p>
  </div>
</div>
<footer>Dev.log</footer>
""")

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=9002)
