'use strict';
// Web-03: SQL 인젝션 (200pts)
// 풀이:
//   - username: admin'--   (패스워드 검사 주석 처리)
//   - 또는 username: ' OR '1'='1  password: anything
// 실행 쿼리: SELECT * FROM users WHERE username='INPUT' AND password='INPUT'
const http = require('http');
const PORT = 3003;
const FLAG = 'FLAG{sql_1nj3ct10n_adm1n_byp4ss_3z}';

const USERS = [
  { username: 'admin',     password: 'CHANGE_ME_admin_pw' },
  { username: 'guest',     password: 'guest1234' },
  { username: 'developer', password: 'devpass!!' },
];

// 의도적으로 취약하게 구현된 인증 함수
// 실제 SQL 엔진 없이 SQL 인젝션 동작을 시뮬레이션
function vulnerableLogin(username, password) {
  // 시뮬레이션: SELECT * FROM users WHERE username='U' AND password='P'
  const query = `username='${username}' AND password='${password}'`;

  if (username.includes("'") || password.includes("'")) {
    // -- 또는 # 주석으로 패스워드 검사 우회
    //   admin'-- → username='admin'--' AND password='...'
    const commentBypass = username.match(/^(\w+)'\s*(-{2}|#|\/\*)/);
    if (commentBypass) {
      const target = USERS.find(u => u.username === commentBypass[1]);
      if (target) return target.username;
    }

    // ' OR '1'='1 → WHERE username='' OR '1'='1' AND password=''
    const orPatterns = [
      /'\s+[Oo][Rr]\s+'1'='1/,
      /'\s+[Oo][Rr]\s+1=1/,
      /'\s+[Oo][Rr]\s+'a'='a/,
    ];
    const inAll = username + password;
    if (orPatterns.some(p => p.test(inAll))) {
      return USERS[0].username; // 첫 번째 레코드(admin) 반환
    }

    return null;
  }

  const user = USERS.find(u => u.username === username && u.password === password);
  return user ? user.username : null;
}

function parseBody(req) {
  return new Promise(resolve => {
    let body = '';
    req.on('data', d => (body += d));
    req.on('end', () => {
      try {
        const p = new URLSearchParams(body);
        resolve({ username: p.get('username') || '', password: p.get('password') || '' });
      } catch {
        resolve({ username: '', password: '' });
      }
    });
  });
}

const CSS = `
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: monospace; background: #0d1117; color: #c9d1d9;
         display: flex; align-items: center; justify-content: center; min-height: 100vh; }
  .box { background: #161b22; border: 1px solid #30363d; border-radius: 12px;
         padding: 2.5rem; width: 100%; max-width: 400px; }
  h1  { font-size: 1.2rem; margin-bottom: 1.5rem; color: #58a6ff; text-align: center; }
  label { display: block; font-size: .78rem; color: #8b949e; margin-bottom: .3rem; margin-top: .9rem; }
  input { width: 100%; background: #0d1117; border: 1px solid #30363d; color: #c9d1d9;
          padding: .52rem .75rem; border-radius: 6px; font-family: monospace; font-size: .9rem; }
  input:focus { outline: none; border-color: #58a6ff; }
  button { width: 100%; margin-top: 1.3rem; padding: .6rem; background: #58a6ff;
           color: #0d1117; border: none; border-radius: 6px; font-weight: 700;
           font-family: monospace; font-size: .95rem; cursor: pointer; }
  button:hover { opacity: .85; }
  .err  { color: #f85149; font-size: .82rem; text-align: center; margin-top: .8rem; }
  .info { background: #0d1117; border: 1px solid #21262d; border-radius: 6px;
          padding: .6rem .8rem; margin-top: 1.2rem; font-size: .72rem; color: #8b949e; }
  .info .query { color: #e3b341; word-break: break-all; margin-top: .3rem; }
  .flag-box { border: 1px solid rgba(63,185,80,.3); background: rgba(63,185,80,.06);
              border-radius: 8px; padding: 1rem 1.5rem; text-align: center; }
  .flag-val { color: #58a6ff; font-size: 1rem; word-break: break-all; margin-top: .4rem; }
`;

http.createServer(async (req, res) => {
  if (req.method === 'POST') {
    const { username, password } = await parseBody(req);
    const loggedIn = vulnerableLogin(username, password);

    res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });

    if (loggedIn === 'admin') {
      res.end(`<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>관리자 | Web-03</title><style>${CSS}</style></head><body>
<div class="box">
  <h1 style="color:#3fb950">✅ 관리자 로그인 성공!</h1>
  <div class="flag-box">
    <div style="font-size:.78rem;color:#8b949e;">FLAG</div>
    <div class="flag-val">${FLAG}</div>
  </div>
  <div class="info">실행된 쿼리:<br>
    <span class="query">SELECT * FROM users WHERE username='${username.replace(/</g,'&lt;')}' AND password='${password.replace(/</g,'&lt;')}'</span>
  </div>
  <div style="text-align:center;margin-top:1rem"><a href="/" style="color:#8b949e;font-size:.8rem">← 다시 시도</a></div>
</div></body></html>`);
    } else if (loggedIn) {
      res.end(`<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>로그인 성공 | Web-03</title><style>${CSS}</style></head><body>
<div class="box">
  <h1 style="color:#e3b341">⚠️ [${loggedIn}] 로그인됨</h1>
  <p style="text-align:center;color:#8b949e;margin-top:.5rem">admin 계정으로 로그인해야 플래그를 획득할 수 있습니다.</p>
  <div style="text-align:center;margin-top:1rem"><a href="/" style="color:#8b949e;font-size:.8rem">← 다시 시도</a></div>
</div></body></html>`);
    } else {
      res.end(`<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>로그인 | Web-03</title><style>${CSS}</style></head><body>
<div class="box">
  <h1>🔒 Web Hacking #03</h1>
  <form method="POST">
    <label>아이디</label>
    <input type="text" name="username" value="${username.replace(/"/g,'&quot;').replace(/</g,'&lt;')}" autocomplete="off">
    <label>비밀번호</label>
    <input type="password" name="password" autocomplete="off">
    <button type="submit">로그인</button>
  </form>
  <p class="err">아이디 또는 비밀번호가 올바르지 않습니다.</p>
  <div class="info">실행 쿼리:<br>
    <span class="query">SELECT * FROM users<br>WHERE username='INPUT' AND password='INPUT'</span>
  </div>
</div></body></html>`);
    }
    return;
  }

  res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
  res.end(`<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>로그인 | Web-03</title><style>${CSS}</style></head><body>
<div class="box">
  <h1>🔒 Web Hacking #03</h1>
  <form method="POST">
    <label>아이디</label>
    <input type="text" name="username" placeholder="admin" autocomplete="off">
    <label>비밀번호</label>
    <input type="password" name="password" placeholder="••••••••" autocomplete="off">
    <button type="submit">로그인</button>
  </form>
  <div class="info">실행 쿼리:<br>
    <span class="query">SELECT * FROM users<br>WHERE username='INPUT' AND password='INPUT'</span>
  </div>
</div></body></html>`);
}).listen(PORT, '0.0.0.0', () => {
  console.log(`[Web-03] SQL 인젝션 → http://localhost:${PORT}`);
});
