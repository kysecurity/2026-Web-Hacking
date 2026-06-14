'use strict';
// Web-05: JWT alg:none 취약점 (400pts)
// 풀이:
//   1. /token 에서 게스트 토큰 발급 (쿠키에 저장)
//   2. JWT 디코딩 → header: {"alg":"HS256"}, payload: {"role":"guest"}
//   3. header 를 {"alg":"none"} 으로 바꾸고 payload 를 {"role":"admin"} 으로 변조
//   4. 서명 없이 (마지막 . 뒤 빈 문자열) 토큰 조합
//   5. 쿠키에 token=변조된JWT 세팅 후 /flag 요청
const http = require('http');
const crypto = require('crypto');
const url    = require('url');
const PORT   = 3005;
const FLAG   = 'FLAG{jwt_4lg_n0n3_byp455_pwn3d}';
const SECRET = 'K0nY4ngCTF_JWT_S3cr3t_2026!';

/* ── JWT 유틸 ── */
function b64url(data) {
  return Buffer.from(data).toString('base64')
    .replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}
function b64urlDec(s) {
  s = s.replace(/-/g, '+').replace(/_/g, '/');
  while (s.length % 4) s += '=';
  return Buffer.from(s, 'base64').toString('utf8');
}
function sign(header, payload) {
  const hp = `${b64url(JSON.stringify(header))}.${b64url(JSON.stringify(payload))}`;
  const sig = crypto.createHmac('sha256', SECRET).update(hp).digest('base64')
    .replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
  return `${hp}.${sig}`;
}
function verify(token) {
  if (!token || typeof token !== 'string') return null;
  const parts = token.split('.');
  if (parts.length < 2) return null;
  try {
    const header  = JSON.parse(b64urlDec(parts[0]));
    const payload = JSON.parse(b64urlDec(parts[1]));

    // ★ 취약점: alg:none 이면 서명 검증 없이 페이로드를 신뢰
    if (header.alg === 'none' || header.alg === 'None' || header.alg === 'NONE') {
      return payload;
    }

    // HS256 정상 검증
    if (header.alg === 'HS256') {
      if (parts.length !== 3) return null;
      const hp  = `${parts[0]}.${parts[1]}`;
      const exp = crypto.createHmac('sha256', SECRET).update(hp).digest('base64')
        .replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
      if (parts[2] !== exp) return null;
      return payload;
    }
  } catch { /* fall through */ }
  return null;
}

/* ── 쿠키 파서 ── */
function parseCookies(h) {
  const out = {};
  if (!h) return out;
  for (const p of h.split(';')) {
    const [k, ...v] = p.trim().split('=');
    if (k) out[k.trim()] = v.join('=').trim();
  }
  return out;
}

const CSS = `
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: monospace; background: #0d1117; color: #c9d1d9; padding: 2rem; }
  .wrap { max-width: 660px; margin: 0 auto; }
  h1  { color: #58a6ff; font-size: 1.3rem; margin-bottom: 1.5rem; }
  .card { background: #161b22; border: 1px solid #30363d; border-radius: 10px; padding: 1.5rem; margin-bottom: 1rem; }
  a.btn { display: inline-block; padding: .42rem 1.1rem; border-radius: 6px; font-weight: 700;
          text-decoration: none; font-size: .88rem; }
  .btn-blue  { background: #58a6ff; color: #0d1117; }
  .btn-green { background: rgba(63,185,80,.2); color: #3fb950; border: 1px solid rgba(63,185,80,.3); }
  .btn-blue:hover, .btn-green:hover { opacity: .85; }
  code { background: #0d1117; padding: .18rem .45rem; border-radius: 4px; color: #e3b341; word-break: break-all; }
  .hint { color: #8b949e; font-size: .8rem; line-height: 1.8; }
  .flag-box { border: 1px solid rgba(63,185,80,.3); background: rgba(63,185,80,.06);
              border-radius: 8px; padding: 1rem 1.5rem; }
  .flag-val { color: #58a6ff; font-size: 1rem; word-break: break-all; margin-top: .4rem; }
  .token-box { background: #0d1117; border: 1px solid #21262d; border-radius: 6px;
               padding: .7rem; font-size: .75rem; word-break: break-all; color: #58a6ff; margin-top: .7rem; }
  .steps { counter-reset: step; list-style: none; }
  .steps li { counter-increment: step; padding: .4rem 0 .4rem 2rem; position: relative; color: #8b949e; font-size: .83rem; }
  .steps li::before { content: counter(step); position: absolute; left: 0; top: .4rem;
                      background: #30363d; color: #c9d1d9; width: 1.3rem; height: 1.3rem;
                      border-radius: 50%; display: flex; align-items: center; justify-content: center;
                      font-size: .72rem; font-weight: 700; }
`;

http.createServer((req, res) => {
  const { pathname } = url.parse(req.url);
  const cookies = parseCookies(req.headers.cookie);

  /* /token — 게스트 JWT 발급 */
  if (pathname === '/token') {
    const payload = { role: 'guest', iat: Math.floor(Date.now() / 1000) };
    const token   = sign({ alg: 'HS256', typ: 'JWT' }, payload);
    res.writeHead(200, {
      'Content-Type': 'text/html; charset=utf-8',
      'Set-Cookie': `token=${token}; Path=/`,
    });
    res.end(`<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>토큰 발급 | Web-05</title><style>${CSS}</style></head><body><div class="wrap">
<h1>✅ 게스트 토큰 발급됨</h1>
<div class="card">
  <p style="color:#8b949e;font-size:.85rem;">JWT 토큰이 쿠키에 저장되었습니다.</p>
  <div class="token-box">${token}</div>
</div>
<div class="card hint">
  JWT 구조: <code>Header</code> . <code>Payload</code> . <code>Signature</code><br>
  각 파트는 Base64URL 인코딩되어 있습니다.<br>
  <a href="https://jwt.io" target="_blank" style="color:#58a6ff;">jwt.io</a>에서 디코딩해보세요.
</div>
<a href="/" class="btn btn-blue" style="text-decoration:none">← 돌아가기</a>
</div></body></html>`);
    return;
  }

  /* /flag — 관리자 여부 검증 */
  if (pathname === '/flag') {
    const payload = verify(cookies.token);

    if (payload && payload.role === 'admin') {
      res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
      res.end(`<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>FLAG | Web-05</title><style>${CSS}</style></head><body><div class="wrap">
<h1 style="color:#3fb950">🎉 JWT 위조 성공!</h1>
<div class="card">
  <p style="color:#8b949e;margin-bottom:.8rem;">alg:none 취약점으로 서명 없이 관리자 토큰을 위조했습니다.</p>
  <div class="flag-box">
    <div style="font-size:.78rem;color:#8b949e;">FLAG</div>
    <div class="flag-val">${FLAG}</div>
  </div>
</div>
</div></body></html>`);
    } else {
      res.writeHead(403, { 'Content-Type': 'text/html; charset=utf-8' });
      res.end(`<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>접근 거부 | Web-05</title><style>${CSS}</style></head><body><div class="wrap">
<h1 style="color:#f85149">🔒 관리자 전용</h1>
<div class="card">
  <p>현재 역할: <code>${payload ? payload.role : '없음 (유효하지 않은 토큰)'}</code></p>
  <p style="color:#8b949e;margin-top:.5rem;font-size:.85rem;">admin 권한이 필요합니다.</p>
</div>
<a href="/" class="btn btn-blue">← 돌아가기</a>
</div></body></html>`);
    }
    return;
  }

  /* 메인 페이지 */
  res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
  res.end(`<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>JWT 챌린지 | Web-05</title><style>${CSS}</style></head><body><div class="wrap">
<h1>🔑 Web Hacking #05 — JWT 인증</h1>
<div class="card">
  <p style="margin-bottom:1rem;color:#8b949e;">JWT 기반 인증 시스템입니다. 관리자 권한을 획득하여 플래그를 얻으세요.</p>
  <div style="display:flex;gap:.6rem;flex-wrap:wrap;">
    <a href="/token" class="btn btn-blue">게스트 토큰 발급</a>
    <a href="/flag"  class="btn btn-green">플래그 확인 (관리자)</a>
  </div>
</div>
<div class="card hint">
  <strong style="color:#c9d1d9;">풀이 힌트</strong>
  <ol class="steps" style="margin-top:.8rem;">
    <li>게스트 토큰을 발급받아 JWT 구조를 분석하세요.</li>
    <li><a href="https://jwt.io" target="_blank" style="color:#58a6ff;">jwt.io</a>에서 Header/Payload를 디코딩하세요.</li>
    <li>Header의 <code>alg</code> 값에 주목하세요.</li>
    <li>Payload의 <code>role</code>을 <code>admin</code>으로 변조하세요.</li>
    <li>특정 알고리즘을 사용하면 서명 없이도 통과할 수 있습니다.</li>
  </ol>
</div>
</div></body></html>`);
}).listen(PORT, '0.0.0.0', () => {
  console.log(`[Web-05] JWT alg:none → http://localhost:${PORT}`);
});
