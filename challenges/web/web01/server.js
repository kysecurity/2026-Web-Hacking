'use strict';
// Web-01: 소스 코드 탐색 (50pts)
// 풀이: Ctrl+U 또는 개발자 도구로 HTML 소스 확인 → 주석에 플래그 존재
const http = require('http');
const PORT = 3001;
const FLAG = 'FLAG{h1dd3n_1n_pl41n_s1ght_s0urc3_c0d3}';

const html = `<!DOCTYPE html>
<html lang="ko">
<head>
  <meta charset="UTF-8">
  <title>KonYang 기업 소개 | Web-01</title>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Segoe UI', sans-serif; background: #0d1117; color: #c9d1d9; }
    nav { background: #161b22; border-bottom: 1px solid #30363d; padding: 0 2rem; height: 56px; display: flex; align-items: center; gap: 2rem; }
    nav .brand { font-weight: 700; color: #58a6ff; font-size: 1.1rem; }
    nav a { color: #c9d1d9; text-decoration: none; font-size: .9rem; }
    nav a:hover { color: #58a6ff; }
    .hero { text-align: center; padding: 5rem 2rem 3rem; }
    .hero h1 { font-size: 2.2rem; font-weight: 700; margin-bottom: 1rem; }
    .hero p { color: #8b949e; font-size: 1.05rem; max-width: 500px; margin: 0 auto 2rem; line-height: 1.7; }
    .btn { display: inline-block; padding: .6rem 1.5rem; background: #58a6ff; color: #0d1117; border-radius: 6px; font-weight: 700; text-decoration: none; }
    .cards { display: flex; gap: 1.5rem; justify-content: center; padding: 0 2rem 4rem; flex-wrap: wrap; }
    .card { background: #161b22; border: 1px solid #30363d; border-radius: 10px; padding: 1.5rem; width: 220px; text-align: center; }
    .card .icon { font-size: 2rem; margin-bottom: .75rem; }
    .card h3 { font-size: .95rem; margin-bottom: .4rem; }
    .card p { font-size: .82rem; color: #8b949e; line-height: 1.6; }
    footer { text-align: center; padding: 1.5rem; font-size: .8rem; color: #8b949e; border-top: 1px solid #30363d; }
  </style>
</head>
<body>

<!-- 개발팀 메모: 배포 전에 아래 줄 반드시 삭제할 것!!! -->
<!-- FLAG: ${FLAG} -->

<nav>
  <span class="brand">KonYang Corp</span>
  <a href="#">소개</a>
  <a href="#">서비스</a>
  <a href="#">채용</a>
  <a href="#">문의</a>
</nav>

<div class="hero">
  <h1>🚀 더 나은 미래를 만들어갑니다</h1>
  <p>KonYang Corp은 차세대 보안 기술을 연구하고 개발하는 선도 기업입니다. 우리와 함께 더 안전한 디지털 세상을 만들어가세요.</p>
  <a href="#" class="btn">자세히 알아보기</a>
</div>

<div class="cards">
  <div class="card">
    <div class="icon">🔒</div>
    <h3>보안 솔루션</h3>
    <p>최첨단 암호화 기술로 데이터를 안전하게 보호합니다.</p>
  </div>
  <div class="card">
    <div class="icon">🌐</div>
    <h3>웹 서비스</h3>
    <p>안정적이고 빠른 웹 플랫폼을 설계하고 운영합니다.</p>
  </div>
  <div class="card">
    <div class="icon">🛡️</div>
    <h3>취약점 분석</h3>
    <p>전문 보안 인력이 시스템의 취약점을 발견하고 개선합니다.</p>
  </div>
</div>

<footer>© 2026 KonYang Corp. All rights reserved.</footer>

</body>
</html>`;

http.createServer((req, res) => {
  res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
  res.end(html);
}).listen(PORT, '0.0.0.0', () => {
  console.log(`[Web-01] 소스 코드 탐색 → http://localhost:${PORT}`);
});
