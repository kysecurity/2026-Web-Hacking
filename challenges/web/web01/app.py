from flask import Flask, Response, render_template_string

app = Flask(__name__)

FLAG = "FLAG{r0b0ts_txt_d1s4ll0w_s3cr3t_p4th}"

STYLE = """
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Segoe UI', sans-serif; background: #f5f6fa; }
.navbar { background: #2c3e50; padding: .9rem 2rem; display: flex; justify-content: space-between; align-items: center; }
.navbar .brand { color: #fff; font-weight: 700; font-size: 1.1rem; text-decoration: none; }
.navbar nav a { color: #bdc3c7; text-decoration: none; margin-left: 1.5rem; font-size: .9rem; transition: color .2s; }
.navbar nav a:hover { color: #fff; }
.hero { background: linear-gradient(135deg, #2c3e50, #3498db); color: #fff; padding: 5rem 2rem; text-align: center; }
.hero h1 { font-size: 2.6rem; margin-bottom: .8rem; }
.hero p { font-size: 1.1rem; opacity: .85; }
.container { max-width: 1000px; margin: 3rem auto; padding: 0 1.5rem; }
.grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem; }
.card { background: #fff; border-radius: 10px; padding: 2rem; box-shadow: 0 2px 8px rgba(0,0,0,.07); }
.card h3 { margin-bottom: .6rem; color: #2c3e50; }
.card p { color: #666; line-height: 1.6; font-size: .95rem; }
.btn { display: inline-block; margin-top: 1rem; padding: .5rem 1.2rem; background: #3498db; color: #fff; border-radius: 6px; text-decoration: none; font-size: .9rem; }
footer { background: #2c3e50; color: #7f8c8d; text-align: center; padding: 1.5rem; font-size: .82rem; margin-top: 4rem; }
.flag-box { background: #eafaf1; border: 1px solid #a9dfbf; border-radius: 8px; padding: 1.5rem; margin-top: 1.5rem; }
.flag-box h2 { color: #1e8449; margin-bottom: .5rem; }
.flag-box code { font-size: 1.1rem; color: #145a32; background: #d5f5e3; padding: .4rem .8rem; border-radius: 4px; display: inline-block; }
</style>
"""

@app.route('/')
def index():
    return render_template_string(STYLE + """
<div class="navbar">
  <a class="brand" href="/">AcmeTech Corp</a>
  <nav>
    <a href="/">홈</a>
    <a href="/about">회사 소개</a>
    <a href="/products">제품</a>
    <a href="/contact">문의</a>
  </nav>
</div>
<div class="hero">
  <h1>더 나은 기술, 더 나은 미래</h1>
  <p>AcmeTech는 기업용 소프트웨어 솔루션을 선도합니다.</p>
  <a class="btn" href="/products" style="background:#fff;color:#2c3e50;margin-top:1.5rem">제품 보기</a>
</div>
<div class="container">
  <div class="grid">
    <div class="card">
      <h3>🚀 클라우드 솔루션</h3>
      <p>확장 가능한 클라우드 인프라로 비즈니스를 가속화하세요.</p>
      <a class="btn" href="#">자세히</a>
    </div>
    <div class="card">
      <h3>🔒 보안 플랫폼</h3>
      <p>엔터프라이즈급 보안으로 비즈니스 자산을 보호합니다.</p>
      <a class="btn" href="#">자세히</a>
    </div>
    <div class="card">
      <h3>📊 데이터 분석</h3>
      <p>실시간 데이터 분석으로 더 나은 의사결정을 지원합니다.</p>
      <a class="btn" href="#">자세히</a>
    </div>
  </div>
</div>
<footer>&copy; 2025 AcmeTech Corp. All rights reserved.</footer>
""")

@app.route('/robots.txt')
def robots():
    return Response(
        "User-agent: *\n"
        "Disallow: /admin-secret-b3lk7/\n"
        "Disallow: /backup-2024/\n"
        "Disallow: /internal-tools/\n"
        "Disallow: /staging/\n",
        mimetype='text/plain'
    )

@app.route('/admin-secret-b3lk7/')
@app.route('/admin-secret-b3lk7')
def admin_panel():
    return render_template_string(STYLE + f"""
<div class="navbar">
  <a class="brand" href="/">AcmeTech Corp</a>
  <nav><a href="/">홈</a></nav>
</div>
<div class="container">
  <div class="card">
    <h2>🔐 내부 관리자 패널</h2>
    <p>검색엔진 크롤러만 접근할 수 있는 숨겨진 페이지를 찾으셨군요!</p>
    <div class="flag-box">
      <h2>🎉 플래그 획득!</h2>
      <p>robots.txt의 Disallow 경로를 직접 방문해 내부 패널을 발견했습니다.</p>
      <br>
      <code>{FLAG}</code>
    </div>
  </div>
</div>
<footer>&copy; 2025 AcmeTech Corp. All rights reserved.</footer>
""")

@app.route('/about')
def about():
    return render_template_string(STYLE + """
<div class="navbar">
  <a class="brand" href="/">AcmeTech Corp</a>
  <nav><a href="/">홈</a><a href="/about">회사 소개</a><a href="/products">제품</a><a href="/contact">문의</a></nav>
</div>
<div class="container">
  <div class="card"><h2>회사 소개</h2><p>AcmeTech는 2010년 설립 이후 글로벌 기업 300사에 소프트웨어 솔루션을 공급하고 있습니다.</p></div>
</div>
<footer>&copy; 2025 AcmeTech Corp.</footer>
""")

@app.route('/products')
def products():
    return render_template_string(STYLE + """
<div class="navbar">
  <a class="brand" href="/">AcmeTech Corp</a>
  <nav><a href="/">홈</a><a href="/about">회사 소개</a><a href="/products">제품</a><a href="/contact">문의</a></nav>
</div>
<div class="container">
  <div class="card"><h2>제품 목록</h2><p>현재 3가지 엔터프라이즈 제품을 제공합니다.</p></div>
</div>
<footer>&copy; 2025 AcmeTech Corp.</footer>
""")

@app.route('/contact')
def contact():
    return render_template_string(STYLE + """
<div class="navbar">
  <a class="brand" href="/">AcmeTech Corp</a>
  <nav><a href="/">홈</a><a href="/about">회사 소개</a><a href="/products">제품</a><a href="/contact">문의</a></nav>
</div>
<div class="container">
  <div class="card"><h2>문의하기</h2><p>이메일: contact@acmetech.example<br>전화: 02-1234-5678</p></div>
</div>
<footer>&copy; 2025 AcmeTech Corp.</footer>
""")

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=9001)
