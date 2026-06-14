'use strict';
// Web-06: SSTI (Server-Side Template Injection) — 750pts
// 카테고리: Web  /  난이도: Hard
//
// 취약점:
//   커스텀 템플릿 엔진이 {{ expr }} 를 new Function + with(data) 로 평가
//   WAF 가 fs/exec 키워드를 차단하지만, 프로토타입 체인을 통해
//   Function 생성자를 재획득하면 process.env 에 접근 가능
//
// 풀이:
//   {{ constructor.constructor('return process.env.WEB06_FLAG')() }}
//   → constructor         : data.constructor  = Object (via with)
//   → Object.constructor  = Function
//   → Function('return process.env.WEB06_FLAG')() → FLAG 반환

const http = require('http');
const url  = require('url');
const PORT = 3006;

// 플래그는 환경변수로 주입 (없으면 기본값 사용)
process.env.WEB06_FLAG = process.env.WEB06_FLAG || 'FLAG{5STI_c0nstr0ct0r_1nj3ct10n_p0wn3d}';

/* ── 간이 템플릿 엔진 (취약) ─────────────────────────────── */
const WAF_PATTERN = /require\s*\(|readFile|writeFile|execSync|spawnSync|child_process|import\s*\(/i;

function renderTemplate(tpl, data) {
  return tpl.replace(/\{\{([\s\S]+?)\}\}/g, (_, expr) => {
    expr = expr.trim();
    if (WAF_PATTERN.test(expr)) {
      return '<span style="color:#f85149">[WAF BLOCKED]</span>';
    }
    try {
      // ★ 취약점: with(data) 안에서 expr 을 Function 으로 실행
      const fn  = new Function('data', 'with(data){ return (' + expr + ') }');
      const val = fn(data);
      return String(val == null ? '' : val);
    } catch (e) {
      return '<span style="color:#f85149">[Error: ' + escHtml(String(e.message)) + ']</span>';
    }
  });
}

/* ── HTML 이스케이프 ── */
function escHtml(s) {
  return String(s)
    .replace(/&/g,'&amp;').replace(/</g,'&lt;')
    .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

/* ── POST body 파서 ── */
function readBody(req) {
  return new Promise((resolve) => {
    let body = '';
    req.on('data', c => { body += c; if (body.length > 4096) body = body.slice(0, 4096); });
    req.on('end',  () => resolve(body));
  });
}
function parseForm(body) {
  const out = {};
  for (const pair of body.split('&')) {
    const [k, ...v] = pair.split('=');
    if (k) out[decodeURIComponent(k.replace(/\+/g,' '))] = decodeURIComponent(v.join('=').replace(/\+/g,' '));
  }
  return out;
}

/* ── 공통 CSS ── */
const CSS = `
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Segoe UI', monospace; background: #0d1117; color: #c9d1d9; padding: 2rem; }
  .wrap { max-width: 720px; margin: 0 auto; }
  h1 { color: #58a6ff; font-size: 1.4rem; margin-bottom: .3rem; }
  .sub { color: #8b949e; font-size: .82rem; margin-bottom: 1.5rem; }
  .card { background: #161b22; border: 1px solid #30363d; border-radius: 10px; padding: 1.5rem; margin-bottom: 1rem; }
  label { display: block; font-size: .82rem; color: #8b949e; margin-bottom: .3rem; }
  input, textarea {
    width: 100%; background: #0d1117; border: 1px solid #30363d; border-radius: 6px;
    color: #c9d1d9; padding: .5rem .75rem; font-size: .88rem; font-family: inherit;
    margin-bottom: .8rem; outline: none;
  }
  input:focus, textarea:focus { border-color: #58a6ff; }
  textarea { height: 80px; resize: vertical; }
  button {
    background: #238636; color: #fff; border: none; border-radius: 6px;
    padding: .55rem 1.4rem; font-size: .9rem; font-weight: 700; cursor: pointer;
  }
  button:hover { background: #2ea043; }
  .biz-card {
    background: linear-gradient(135deg, #1c2333 0%, #0d1117 100%);
    border: 1px solid #388bfd44;
    border-radius: 12px; padding: 1.8rem 2rem; position: relative;
    box-shadow: 0 4px 24px #00000055;
  }
  .biz-name   { font-size: 1.5rem; font-weight: 700; color: #58a6ff; margin-bottom: .2rem; }
  .biz-title  { font-size: .9rem;  color: #3fb950; margin-bottom: 1rem; }
  .biz-dept   { font-size: .85rem; color: #8b949e; margin-bottom: .15rem; }
  .biz-email  { font-size: .85rem; color: #a5d6ff; margin-bottom: .15rem; }
  .biz-motto  { margin-top: 1rem; font-size: .8rem; color: #6e7681;
                border-top: 1px solid #21262d; padding-top: .75rem; font-style: italic; }
  .hint-box { border-left: 3px solid #388bfd; padding: .6rem 1rem;
              background: #1c2333; border-radius: 0 6px 6px 0; }
  code { background: #0d1117; padding: .15rem .45rem; border-radius: 4px;
         color: #e3b341; font-family: monospace; font-size: .82rem; word-break: break-all; }
  .waf-list { list-style: none; padding: 0; }
  .waf-list li { font-size: .78rem; color: #f85149; padding: .15rem 0; }
  .waf-list li::before { content: '✗ '; }
  .ok-list { list-style: none; padding: 0; }
  .ok-list li { font-size: .78rem; color: #3fb950; padding: .15rem 0; }
  .ok-list li::before { content: '✓ '; }
`;

/* ── 메인 폼 페이지 ── */
function pageMain(preview) {
  const cardHtml = preview ? `
<div class="card">
  <p style="font-size:.78rem;color:#8b949e;margin-bottom:.9rem;">📇 미리보기</p>
  <div class="biz-card">${preview}</div>
</div>` : '';

  return `<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>명함 생성기 | Web-06</title><style>${CSS}</style></head><body><div class="wrap">
<h1>🪪 Web Hacking #06 — 명함 생성기</h1>
<p class="sub">내 정보를 입력하면 멋진 명함을 만들어드립니다!</p>

${cardHtml}

<div class="card">
  <form method="POST" action="/preview">
    <label>이름</label>
    <input name="name"  maxlength="60"  placeholder="홍길동" />
    <label>직함</label>
    <input name="title" maxlength="60"  placeholder="보안 연구원" />
    <label>부서</label>
    <input name="dept"  maxlength="60"  placeholder="스마트보안학과" />
    <label>이메일</label>
    <input name="email" maxlength="80"  placeholder="hong@konyang.ac.kr" />
    <label>한마디 (모토)</label>
    <textarea name="motto" maxlength="200" placeholder="보안은 습관입니다."></textarea>
    <button type="submit">명함 생성 →</button>
  </form>
</div>

<div class="card hint-box">
  <p style="color:#c9d1d9;font-size:.83rem;margin-bottom:.6rem;">🛡️ 보안 필터 (WAF)</p>
  <p style="font-size:.78rem;color:#8b949e;margin-bottom:.5rem;">다음 키워드는 차단됩니다:</p>
  <ul class="waf-list">
    <li>require(</li><li>readFile</li><li>writeFile</li>
    <li>execSync</li><li>spawnSync</li><li>child_process</li><li>import(</li>
  </ul>
  <p style="font-size:.78rem;color:#8b949e;margin:.5rem 0;">필드에는 템플릿 문법 <code>{{ 표현식 }}</code>을 사용할 수 있습니다.</p>
  <ul class="ok-list">
    <li>{{ "Hello " + name }}</li>
    <li>{{ 1 + 1 }}</li>
  </ul>
</div>
</div></body></html>`;
}

/* ── 서버 ── */
http.createServer(async (req, res) => {
  const parsed = url.parse(req.url);

  /* POST /preview — 명함 렌더 */
  if (req.method === 'POST' && parsed.pathname === '/preview') {
    const body   = await readBody(req);
    const fields = parseForm(body);

    // 각 필드를 템플릿으로 렌더링 (취약)
    const data = {
      name  : fields.name  || '이름 없음',
      title : fields.title || '직함 없음',
      dept  : fields.dept  || '',
      email : fields.email || '',
      motto : fields.motto || '',
    };

    const rendered = {
      name  : renderTemplate(escHtml(data.name),  data),
      title : renderTemplate(escHtml(data.title), data),
      dept  : renderTemplate(escHtml(data.dept),  data),
      email : renderTemplate(escHtml(data.email), data),
      motto : renderTemplate(escHtml(data.motto), data),
    };

    const card = `
<div class="biz-name">${rendered.name}</div>
<div class="biz-title">${rendered.title}</div>
${rendered.dept  ? `<div class="biz-dept">🏢 ${rendered.dept}</div>` : ''}
${rendered.email ? `<div class="biz-email">✉️ ${rendered.email}</div>` : ''}
${rendered.motto ? `<div class="biz-motto">"${rendered.motto}"</div>` : ''}`;

    res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
    res.end(pageMain(card));
    return;
  }

  /* GET / */
  res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
  res.end(pageMain(null));

}).listen(PORT, '0.0.0.0', () => {
  console.log(`[Web-06] SSTI 명함 생성기 → http://localhost:${PORT}`);
});
