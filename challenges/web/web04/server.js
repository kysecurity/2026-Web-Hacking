'use strict';
// Web-04: 경로 탐색 (Path Traversal) (300pts)
// 풀이: /read?file=../secret/flag.txt
//        path.join(BASE_DIR, '../secret/flag.txt') 가 BASE_DIR 바깥 파일을 읽음
const http = require('http');
const fs   = require('fs');
const path = require('path');
const url  = require('url');
const PORT = 3004;
const FLAG = 'FLAG{p4th_trav3rs4l_f1l3_r34d_success}';

const BASE_DIR   = path.join(__dirname, 'files');
const SECRET_DIR = path.join(__dirname, 'secret');

// 공개 파일 생성
fs.mkdirSync(BASE_DIR,   { recursive: true });
fs.mkdirSync(SECRET_DIR, { recursive: true });
fs.writeFileSync(path.join(BASE_DIR, 'readme.txt'),
  '=== KonYang Corp 문서 서버 ===\n\n' +
  '이 서버는 /files/ 디렉터리의 문서만 제공합니다.\n' +
  '파일 목록은 메인 페이지에서 확인하세요.\n');
fs.writeFileSync(path.join(BASE_DIR, 'notice.txt'),
  '시스템 점검 안내\n\n' +
  '일시: 2026년 5월 1일 (목) 02:00 ~ 04:00\n' +
  '영향: 전체 서비스 중단\n' +
  '문의: admin@konyang.ac.kr\n');
fs.writeFileSync(path.join(BASE_DIR, 'employees.txt'),
  '== 직원 명단 (공개) ==\n\n' +
  '홍길동 - 개발팀장\n' +
  '김보안 - 보안연구원\n' +
  '이해킹 - 침투테스트\n');
fs.writeFileSync(path.join(SECRET_DIR, 'flag.txt'),
  `FLAG: ${FLAG}\n\n` +
  '이 파일은 외부에 공개되어서는 안 됩니다.\n');
fs.writeFileSync(path.join(SECRET_DIR, 'db_config.txt'),
  '-- 내부 DB 설정 (절대 공개 금지) --\nHOST=db.internal\nPORT=5432\nUSER=admin\nPASS=s3cr3t!!\n');

const CSS = `
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Segoe UI', monospace; background: #0d1117; color: #c9d1d9; padding: 2rem; }
  .wrap { max-width: 640px; margin: 0 auto; }
  h1  { color: #58a6ff; font-size: 1.3rem; margin-bottom: 1.5rem; }
  .card { background: #161b22; border: 1px solid #30363d; border-radius: 10px; padding: 1.5rem; margin-bottom: 1rem; }
  .file-list { list-style: none; }
  .file-list li { padding: .45rem 0; border-bottom: 1px solid #21262d; }
  .file-list li:last-child { border-bottom: none; }
  .file-list a { color: #58a6ff; text-decoration: none; font-size: .9rem; }
  .file-list a:hover { text-decoration: underline; }
  .hint { color: #8b949e; font-size: .8rem; line-height: 1.7; }
  code { background: #0d1117; padding: .15rem .45rem; border-radius: 4px; color: #e3b341; font-family: monospace; }
  pre  { background: #0d1117; border: 1px solid #21262d; border-radius: 6px; padding: 1rem;
         white-space: pre-wrap; word-break: break-word; font-size: .85rem; color: #c9d1d9; }
`;

http.createServer((req, res) => {
  const parsed = url.parse(req.url, true);

  if (parsed.pathname === '/read' && parsed.query.file) {
    const filename = parsed.query.file;
    // 취약점: path.join 이 '../' 를 정규화하여 BASE_DIR 바깥 파일에 접근 가능
    const filePath = path.join(BASE_DIR, filename);

    try {
      const content = fs.readFileSync(filePath, 'utf8');
      res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
      res.end(`<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>${filename} | Web-04</title><style>${CSS}</style></head><body><div class="wrap">
<h1>📄 ${filename}</h1>
<div class="card"><pre>${content.replace(/</g,'&lt;')}</pre></div>
<a href="/" style="color:#8b949e;font-size:.8rem">← 파일 목록으로</a>
</div></body></html>`);
    } catch {
      res.writeHead(404, { 'Content-Type': 'text/html; charset=utf-8' });
      res.end(`<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>404 | Web-04</title><style>${CSS}</style></head><body><div class="wrap">
<h1>❌ 파일을 찾을 수 없습니다</h1>
<p style="color:#8b949e;margin:.8rem 0">요청한 파일: <code>${filename.replace(/</g,'&lt;')}</code></p>
<a href="/" style="color:#8b949e;font-size:.8rem">← 파일 목록으로</a>
</div></body></html>`);
    }
    return;
  }

  res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
  res.end(`<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8">
<title>문서 서버 | Web-04</title><style>${CSS}</style></head><body><div class="wrap">
<h1>📂 Web Hacking #04 — 문서 서버</h1>
<div class="card">
  <p style="margin-bottom:1rem;color:#8b949e;font-size:.88rem;">공개 문서 목록 (<code>/files/</code>)</p>
  <ul class="file-list">
    <li>📄 <a href="/read?file=readme.txt">readme.txt</a></li>
    <li>📄 <a href="/read?file=notice.txt">notice.txt</a></li>
    <li>📄 <a href="/read?file=employees.txt">employees.txt</a></li>
  </ul>
</div>
<div class="card hint">
  💡 <strong style="color:#c9d1d9;">사용법:</strong>
  <code>/read?file=파일명</code><br><br>
  서버는 <code>/files/</code> 디렉터리의 파일만 제공할 예정이었습니다.<br>
  하지만 파일명을 제대로 검증하지 않습니다...<br><br>
  어딘가에 숨겨진 파일이 있습니다. 찾아보세요.
</div>
</div></body></html>`);
}).listen(PORT, '0.0.0.0', () => {
  console.log(`[Web-04] 경로 탐색 → http://localhost:${PORT}`);
});
