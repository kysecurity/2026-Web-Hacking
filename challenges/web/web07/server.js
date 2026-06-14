'use strict';
// Web-07: Prototype Pollution — 900pts
// 카테고리: Web  /  난이도: Hard
//
// 취약점:
//   커스텀 deepMerge() 가 "__proto__" 키를 필터링하지 않음
//   JSON.parse 결과물에서 "__proto__" 는 일반 own-property 로 포함됨
//   → deepMerge(profile, {__proto__: {isAdmin:true}})
//     → profile["__proto__"] == Object.prototype
//     → Object.prototype.isAdmin = true
//   → 이후 모든 빈 객체 {} 에서 .isAdmin === true
//
// 풀이:
//   POST /api/profile   body: {"__proto__":{"isAdmin":true}}
//   GET  /admin         → const ctx = {}; ctx.isAdmin → true → FLAG 출력
//
// 힌트:
//   - /api/profile 은 부분 업데이트(Partial Update)를 지원
//   - 서버가 JSON 을 "깊게" 병합할 때 어떤 키를 허용하는지 생각해보세요
//   - JavaScript 모든 객체는 어떤 객체를 암묵적으로 참조하고 있나요?

const http = require('http');
const url  = require('url');
const PORT = 3007;

process.env.WEB07_FLAG = process.env.WEB07_FLAG || 'FLAG{pr0t0typ3_p0llut10n_0wn3d_n0d3js}';

/* ─────────────────────────────────────────────
   ★ 취약한 deepMerge
   Object.keys() 는 JSON.parse 결과의 "__proto__" 를
   일반 own-key 로 포함시킴 → prototype 오염 가능
───────────────────────────────────────────── */
function deepMerge(dst, src) {
  for (const key of Object.keys(src)) {
    const val = src[key];
    if (val !== null && typeof val === 'object' && !Array.isArray(val)) {
      // dst["__proto__"] 는 Object.prototype 을 직접 참조!
      if (!dst[key] || typeof dst[key] !== 'object') dst[key] = {};
      deepMerge(dst[key], val);
    } else {
      dst[key] = val;
    }
  }
  return dst;
}

/* ── 직원 프로필 기본값 ── */
const profile = {
  username  : 'guest',
  bio       : '',
  theme     : 'dark',
  language  : 'ko',
  notify    : false,
};

/* ── 유틸 ── */
function escHtml(s) {
  return String(s ?? '')
    .replace(/&/g,'&amp;').replace(/</g,'&lt;')
    .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function readBody(req) {
  return new Promise(resolve => {
    let b = '';
    req.on('data', c => { b += c; if (b.length > 8192) b = b.slice(0,8192); });
    req.on('end',  () => resolve(b));
  });
}

/* ── 공통 CSS ── */
const CSS = `
  *, *::before, *::after { box-sizing: border-box; margin:0; padding:0; }
  body { font-family: 'Segoe UI', monospace; background:#0d1117; color:#c9d1d9; padding:2rem; }
  .wrap { max-width:700px; margin:0 auto; }
  h1   { color:#58a6ff; font-size:1.35rem; margin-bottom:.3rem; }
  .sub { color:#8b949e; font-size:.82rem; margin-bottom:1.5rem; }
  .card{ background:#161b22; border:1px solid #30363d; border-radius:10px; padding:1.5rem; margin-bottom:1rem; }
  .nav { display:flex; gap:.6rem; flex-wrap:wrap; margin-bottom:1.5rem; }
  .nav a{ display:inline-block; padding:.38rem 1rem; border-radius:6px; font-size:.83rem;
          font-weight:700; text-decoration:none; border:1px solid #30363d; color:#c9d1d9; }
  .nav a:hover{ border-color:#58a6ff; color:#58a6ff; }
  .nav a.active{ background:#388bfd22; border-color:#388bfd; color:#58a6ff; }
  code{ background:#0d1117; padding:.15rem .45rem; border-radius:4px;
        color:#e3b341; font-family:monospace; font-size:.82rem; word-break:break-all; }
  pre { background:#0d1117; border:1px solid #21262d; border-radius:6px;
        padding:1rem; white-space:pre-wrap; word-break:break-word;
        font-size:.82rem; color:#c9d1d9; }
  table{ width:100%; border-collapse:collapse; font-size:.85rem; }
  td, th{ padding:.5rem .75rem; text-align:left; border-bottom:1px solid #21262d; }
  th{ color:#8b949e; font-weight:normal; width:140px; }
  td{ color:#c9d1d9; }
  .badge-guest{ background:#30363d; color:#8b949e; padding:.15rem .55rem;
                border-radius:12px; font-size:.72rem; }
  .badge-admin{ background:rgba(63,185,80,.18); color:#3fb950; padding:.15rem .55rem;
                border-radius:12px; font-size:.72rem; border:1px solid rgba(63,185,80,.3); }
  .flag-box{ border:1px solid rgba(63,185,80,.3); background:rgba(63,185,80,.06);
             border-radius:8px; padding:1rem 1.5rem; margin-top:.6rem; }
  .flag-val{ color:#58a6ff; font-size:1rem; word-break:break-all; margin-top:.4rem; }
  .hint-strip{ border-left:3px solid #388bfd; padding:.6rem 1rem;
               background:#1c2333; border-radius:0 6px 6px 0; font-size:.8rem; color:#8b949e; line-height:1.8; }
  .method{ display:inline-block; padding:.1rem .45rem; border-radius:4px;
           font-size:.75rem; font-weight:700; background:#388bfd22; color:#58a6ff;
           border:1px solid #388bfd44; margin-right:.4rem; }
  .endpoint{ font-weight:700; font-size:.88rem; color:#c9d1d9; }
  .row-sep{ border-top:1px solid #21262d; padding-top:.9rem; margin-top:.9rem; }
`;

/* ─────────────────────────────────────────────
   HTTP 서버
───────────────────────────────────────────── */
http.createServer(async (req, res) => {
  const { pathname } = url.parse(req.url);
  res.setHeader('Content-Type', 'text/html; charset=utf-8');

  /* ── POST /api/profile ── */
  if (req.method === 'POST' && pathname === '/api/profile') {
    const body = await readBody(req);
    let parsed;
    try {
      parsed = JSON.parse(body);
    } catch {
      res.writeHead(400);
      res.end(JSON.stringify({ error: 'Invalid JSON' }));
      return;
    }
    // ★ 취약한 deepMerge 호출
    deepMerge(profile, parsed);

    res.setHeader('Content-Type', 'application/json; charset=utf-8');
    res.writeHead(200);
    res.end(JSON.stringify({ ok: true, message: '프로필이 업데이트되었습니다.' }));
    return;
  }

  /* ── GET /profile ── */
  if (pathname === '/profile') {
    const safe = {
      username : escHtml(profile.username),
      bio      : escHtml(profile.bio),
      theme    : escHtml(profile.theme),
      language : escHtml(profile.language),
      notify   : profile.notify ? 'true' : 'false',
    };
    res.writeHead(200);
    res.end(`<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>프로필 | Web-07</title><style>${CSS}</style></head><body><div class="wrap">
<h1>👤 직원 포털 — 프로필</h1>
<p class="sub">현재 저장된 프로필 설정</p>
<nav class="nav"><a href="/">홈</a><a href="/profile" class="active">프로필</a><a href="/api-docs">API</a><a href="/admin">관리자 패널</a></nav>
<div class="card">
<table>
<tr><th>username</th><td>${safe.username}</td></tr>
<tr><th>bio</th><td>${safe.bio || '<span style="color:#6e7681">없음</span>'}</td></tr>
<tr><th>theme</th><td>${safe.theme}</td></tr>
<tr><th>language</th><td>${safe.language}</td></tr>
<tr><th>notify</th><td>${safe.notify}</td></tr>
</table>
</div>
<div class="card hint-strip">
  <code>POST /api/profile</code>에 JSON을 보내면 이 프로필이 갱신됩니다.<br>
  부분 업데이트(Partial Update)를 지원하므로 원하는 필드만 보내도 됩니다.
</div>
</div></body></html>`);
    return;
  }

  /* ── GET /api-docs ── */
  if (pathname === '/api-docs') {
    res.writeHead(200);
    res.end(`<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>API 문서 | Web-07</title><style>${CSS}</style></head><body><div class="wrap">
<h1>📄 API 문서</h1>
<p class="sub">직원 포털 프로필 API v1.0</p>
<nav class="nav"><a href="/">홈</a><a href="/profile">프로필</a><a href="/api-docs" class="active">API</a><a href="/admin">관리자 패널</a></nav>

<div class="card">
  <div><span class="method">GET</span><span class="endpoint">/profile</span></div>
  <p style="color:#8b949e;font-size:.83rem;margin-top:.5rem;">현재 프로필 설정 조회</p>
</div>

<div class="card">
  <div><span class="method">POST</span><span class="endpoint">/api/profile</span></div>
  <p style="color:#8b949e;font-size:.83rem;margin:.5rem 0;">프로필 설정 업데이트 (부분 업데이트 지원)</p>
  <p style="font-size:.78rem;color:#6e7681;margin-bottom:.6rem;">Content-Type: application/json</p>
  <p style="font-size:.78rem;color:#8b949e;margin-bottom:.3rem;">요청 예시:</p>
  <pre>POST /api/profile HTTP/1.1
Content-Type: application/json

{
  "bio": "보안이 좋아요",
  "theme": "light"
}</pre>
  <p style="font-size:.78rem;color:#8b949e;margin:.6rem 0 .3rem;">응답 예시:</p>
  <pre>{ "ok": true, "message": "프로필이 업데이트되었습니다." }</pre>

  <div class="row-sep hint-strip">
    업데이트 가능한 필드: <code>username</code>, <code>bio</code>, <code>theme</code>, <code>language</code>, <code>notify</code><br>
    중첩 객체도 지원합니다. 예: <code>{"preferences": {"color": "blue"}}</code>
  </div>
</div>

<div class="card">
  <div><span class="method">GET</span><span class="endpoint">/admin</span></div>
  <p style="color:#8b949e;font-size:.83rem;margin-top:.5rem;">관리자 전용 패널 — 특별한 권한이 필요합니다.</p>
</div>
</div></body></html>`);
    return;
  }

  /* ── GET /admin ── */
  if (pathname === '/admin') {
    // ★ 매 요청마다 새 빈 객체로 권한 확인
    //   프로토타입 오염 후: {}.isAdmin === true (Object.prototype 에서 상속)
    const ctx = {};

    if (ctx.isAdmin === true) {
      res.writeHead(200);
      res.end(`<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>관리자 패널 | Web-07</title><style>${CSS}</style></head><body><div class="wrap">
<h1 style="color:#3fb950">🎉 Prototype Pollution 성공!</h1>
<p class="sub">Object.prototype 을 오염시켜 관리자 권한을 획득했습니다.</p>
<nav class="nav"><a href="/">홈</a><a href="/profile">프로필</a><a href="/api-docs">API</a><a href="/admin" class="active">관리자 패널</a></nav>
<div class="card">
  <p style="color:#8b949e;font-size:.83rem;margin-bottom:.8rem;">
    <code>__proto__</code> 키를 통해 <code>Object.prototype</code>을 오염시키면<br>
    새로 생성된 모든 빈 객체 <code>{}</code>가 오염된 속성을 상속받습니다.
  </p>
  <div class="flag-box">
    <div style="font-size:.78rem;color:#8b949e;">FLAG</div>
    <div class="flag-val">${process.env.WEB07_FLAG}</div>
  </div>
</div>
<div class="card hint-strip">
  취약한 코드: <code>dst[key] = {}; deepMerge(dst[key], val)</code><br>
  key = <code>"__proto__"</code> 일 때 → <code>dst["__proto__"]</code> = <code>Object.prototype</code>
</div>
</div></body></html>`);
    } else {
      res.writeHead(403);
      res.end(`<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>접근 거부 | Web-07</title><style>${CSS}</style></head><body><div class="wrap">
<h1 style="color:#f85149">🔒 관리자 전용</h1>
<p class="sub">이 페이지는 관리자만 접근할 수 있습니다.</p>
<nav class="nav"><a href="/">홈</a><a href="/profile">프로필</a><a href="/api-docs">API</a><a href="/admin" class="active">관리자 패널</a></nav>
<div class="card">
  <p style="color:#8b949e;font-size:.88rem;">일반 직원은 이 패널에 접근할 수 없습니다.</p>
  <p style="color:#6e7681;font-size:.8rem;margin-top:.5rem;">현재 역할: <span class="badge-guest">guest</span></p>
</div>
</div></body></html>`);
    }
    return;
  }

  /* ── GET / (메인) ── */
  res.writeHead(200);
  res.end(`<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>직원 포털 | Web-07</title><style>${CSS}</style></head><body><div class="wrap">
<h1>🏢 Web Hacking #07 — KonYang 직원 포털</h1>
<p class="sub">사내 직원 프로필 설정 시스템입니다. 관리자 권한을 획득하여 플래그를 얻으세요.</p>
<nav class="nav"><a href="/" class="active">홈</a><a href="/profile">프로필</a><a href="/api-docs">API</a><a href="/admin">관리자 패널</a></nav>

<div class="card">
  <p style="color:#8b949e;font-size:.88rem;margin-bottom:1rem;">
    이 포털은 직원이 자신의 프로필을 JSON API 로 관리할 수 있습니다.<br>
    <strong style="color:#c9d1d9;">관리자 패널</strong>에는 특별한 권한이 필요합니다.
  </p>
  <div style="display:flex;gap:.6rem;flex-wrap:wrap;">
    <a href="/profile" style="display:inline-block;padding:.4rem 1rem;background:#388bfd22;
       border:1px solid #388bfd55;border-radius:6px;color:#58a6ff;text-decoration:none;font-size:.85rem;">
      프로필 보기 →
    </a>
    <a href="/api-docs" style="display:inline-block;padding:.4rem 1rem;background:#21262d;
       border:1px solid #30363d;border-radius:6px;color:#c9d1d9;text-decoration:none;font-size:.85rem;">
      API 문서 →
    </a>
  </div>
</div>

<div class="card hint-strip">
  <strong style="color:#c9d1d9;">풀이 힌트</strong><br><br>
  1. <code>POST /api/profile</code> API 를 이용해 설정을 업데이트할 수 있습니다.<br>
  2. 서버는 <strong>중첩 객체</strong>의 깊은 병합(deep merge)을 지원합니다.<br>
  3. JavaScript 에서 모든 객체가 공유하는 숨겨진 속성은 무엇일까요?<br>
  4. JSON 키 중 특별한 의미를 갖는 것이 있지는 않을까요?
</div>
</div></body></html>`);

}).listen(PORT, '0.0.0.0', () => {
  console.log(`[Web-07] Prototype Pollution → http://localhost:${PORT}`);
});
