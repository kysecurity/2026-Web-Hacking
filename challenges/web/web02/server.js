'use strict';
// Web-02: 쿠키 조작 (100pts)
// 풀이: 서버가 role=guest 쿠키를 발급함 → 개발자도구에서 role=admin 으로 변경 후 새로고침
const http = require('http');
const PORT = 3002;
const FLAG = 'FLAG{c00k13_m0n5t3r_4dm1n_4cc355}';

function parseCookies(header) {
  const out = {};
  if (!header) return out;
  for (const part of header.split(';')) {
    const [k, ...v] = part.trim().split('=');
    if (k) out[k.trim()] = v.join('=').trim();
  }
  return out;
}

const CSS = `
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Segoe UI', monospace; background: #0d1117; color: #c9d1d9;
         display: flex; align-items: center; justify-content: center; min-height: 100vh; }
  .box { background: #161b22; border: 1px solid #30363d; border-radius: 12px;
         padding: 2.5rem 3rem; text-align: center; max-width: 480px; width: 90%; }
  h1 { font-size: 1.4rem; margin-bottom: .5rem; }
  p  { color: #8b949e; font-size: .9rem; line-height: 1.7; margin-top: .6rem; }
  code { background: #0d1117; padding: .2rem .5rem; border-radius: 4px;
         color: #e3b341; font-family: monospace; }
  .flag-box { background: rgba(63,185,80,.08); border: 1px solid rgba(63,185,80,.3);
              border-radius: 8px; padding: 1rem 1.5rem; margin-top: 1.5rem; }
  .flag-val { color: #58a6ff; font-size: 1.1rem; font-family: monospace; font-weight: 700;
              word-break: break-all; margin-top: .4rem; }
  .badge { display: inline-block; padding: .25rem .8rem; border-radius: 20px;
           font-size: .82rem; font-weight: 700; margin-top: .8rem; }
  .badge-guest { background: rgba(139,148,158,.15); color: #8b949e; border: 1px solid #30363d; }
  .badge-admin { background: rgba(63,185,80,.15); color: #3fb950; border: 1px solid rgba(63,185,80,.3); }
  .hint { margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid #30363d;
          font-size: .78rem; color: #8b949e; }
`;

http.createServer((req, res) => {
  const cookies = parseCookies(req.headers.cookie);
  const role = cookies.role;

  /* 처음 방문 시 role=guest 발급 */
  if (!role) {
    res.writeHead(302, {
      'Set-Cookie': 'role=guest; Path=/',
      'Location': '/',
    });
    res.end();
    return;
  }

  if (role === 'admin') {
    res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
    res.end(`<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>관리자 페이지 | Web-02</title><style>${CSS}</style></head><body>
<div class="box">
  <h1>🎉 관리자 페이지</h1>
  <span class="badge badge-admin">role = admin</span>
  <p>쿠키 조작으로 관리자 권한을 획득했습니다!</p>
  <div class="flag-box">
    <div style="font-size:.78rem;color:#8b949e;">FLAG</div>
    <div class="flag-val">${FLAG}</div>
  </div>
</div>
</body></html>`);
  } else {
    res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
    res.end(`<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>내 페이지 | Web-02</title><style>${CSS}</style></head><body>
<div class="box">
  <h1>🔒 Web Hacking #02</h1>
  <span class="badge badge-guest">role = ${role}</span>
  <p>관리자만 플래그를 볼 수 있습니다.<br>현재 역할: <code>${role}</code></p>
  <div class="hint">
    💡 Hint: 브라우저 개발자 도구 → Application → Cookies<br>
    현재 쿠키 값을 확인해보세요.
  </div>
</div>
</body></html>`);
  }
}).listen(PORT, '0.0.0.0', () => {
  console.log(`[Web-02] 쿠키 조작 → http://localhost:${PORT}`);
});
