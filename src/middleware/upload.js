'use strict';

const path   = require('path');
const fs     = require('fs');
const multer = require('multer');
const { v4: uuidv4 } = require('uuid');

// ── 업로드 디렉터리: public 외부에 저장 ───────────────────────
const UPLOAD_DIR = path.join(__dirname, '..', '..', 'uploads');
if (!fs.existsSync(UPLOAD_DIR)) {
  fs.mkdirSync(UPLOAD_DIR, { recursive: true });
}

// ── 허용 확장자 (CTF 첨부파일에 필요한 안전한 형식만) ─────────
const ALLOWED_EXTENSIONS = new Set([
  '.pdf',
  '.zip', '.gz', '.tar', '.tgz', '.7z', '.rar',
  '.png', '.jpg', '.jpeg', '.gif',
  '.txt', '.md',
]);

// ── 차단 확장자 (실행 가능/스크립트/서버사이드 코드) ─────────
const DANGEROUS_EXTENSIONS = new Set([
  '.exe', '.bat', '.cmd', '.com', '.scr', '.pif',
  '.ps1', '.psm1', '.psd1', '.ps2',
  '.vbs', '.vbe', '.vb', '.wsf', '.wsh', '.hta',
  '.js',  '.jse', '.ts',
  '.sh',  '.bash', '.zsh', '.fish', '.csh', '.ksh',
  '.php', '.php3', '.php4', '.php5', '.php7', '.phtml', '.phar',
  '.asp', '.aspx', '.ashx', '.asmx',
  '.jsp', '.jspx', '.jspf',
  '.cfm', '.cfml',
  '.pl',  '.py',  '.rb',  '.lua',
  '.elf', '.so',  '.dll', '.dylib', '.bin',
  '.html', '.htm', '.xhtml', '.svg', '.xml',
  '.msi', '.jar', '.war', '.ear',
  '.class',
]);

// ── 매직 바이트 시그니처 ─────────────────────────────────────
// [ 확장자 배열, 시작 바이트 배열 ]
const MAGIC_SIGNATURES = [
  { exts: ['.pdf'],                      sig: [0x25, 0x50, 0x44, 0x46] },          // %PDF
  { exts: ['.zip', '.jar'],              sig: [0x50, 0x4B, 0x03, 0x04] },          // PK..
  { exts: ['.gz', '.tgz'],               sig: [0x1F, 0x8B] },                      // gzip
  { exts: ['.7z'],                       sig: [0x37, 0x7A, 0xBC, 0xAF, 0x27, 0x1C] }, // 7z
  { exts: ['.rar'],                      sig: [0x52, 0x61, 0x72, 0x21, 0x1A] },   // Rar!
  { exts: ['.png'],                      sig: [0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A] }, // .PNG
  { exts: ['.jpg', '.jpeg'],             sig: [0xFF, 0xD8, 0xFF] },               // JPEG SOI
  { exts: ['.gif'],                      sig: [0x47, 0x49, 0x46, 0x38] },         // GIF8
];

// ── 실행 파일 시그니처 (항상 차단) ───────────────────────────
const EXEC_SIGNATURES = [
  [0x4D, 0x5A],                   // MZ — Windows PE (EXE, DLL, COM)
  [0x7F, 0x45, 0x4C, 0x46],       // ELF — Linux 실행 파일
  [0xCA, 0xFE, 0xBA, 0xBE],       // Mach-O fat binary (macOS)
  [0xFE, 0xED, 0xFA, 0xCE],       // Mach-O 32-bit
  [0xFE, 0xED, 0xFA, 0xCF],       // Mach-O 64-bit
  [0xCF, 0xFA, 0xED, 0xFE],       // Mach-O 64-bit LE
];

// ── 선언된 위험 MIME 타입 (depth-in-defense, 스푸핑 가능하므로 단독 신뢰 불가) ──
const DANGEROUS_MIMES = new Set([
  'application/x-executable',
  'application/x-msdownload',
  'application/x-dosexec',
  'application/x-elf',
  'text/html',
  'text/javascript',
  'application/javascript',
  'application/x-javascript',
  'application/x-php',
  'application/x-httpd-php',
  'application/x-sh',
  'application/x-csh',
]);

// ── 이중 확장자 검사 ─────────────────────────────────────────
// e.g. 'file.txt.exe', 'report.pdf.php'
function hasDoubleExtension(filename) {
  const base  = path.basename(filename);
  const parts = base.split('.');
  // 점이 2개 이상 = 중간 확장자가 존재할 가능성
  if (parts.length > 2) {
    // 마지막에서 두 번째 세그먼트를 확장자로 취급
    const penultimate = '.' + parts[parts.length - 2].toLowerCase();
    if (DANGEROUS_EXTENSIONS.has(penultimate)) return true;
  }
  return false;
}

function getExt(filename) {
  return path.extname(filename).toLowerCase();
}

// ── multer 스토리지: UUID 로 파일명 변경 ─────────────────────
const storage = multer.diskStorage({
  destination: (_req, _file, cb) => cb(null, UPLOAD_DIR),
  filename:    (_req, file, cb) => {
    const ext      = getExt(file.originalname);
    const safeName = `${uuidv4()}${ext}`;
    cb(null, safeName);
  },
});

// ── multer 파일 필터 ─────────────────────────────────────────
function fileFilter(_req, file, cb) {
  // 1. 이중 확장자 차단
  if (hasDoubleExtension(file.originalname)) {
    return cb(Object.assign(new Error('이중 확장자 파일은 업로드할 수 없습니다.'), { code: 'DOUBLE_EXT' }));
  }

  // 2. 확장자 허용 목록 확인
  const ext = getExt(file.originalname);
  if (!ALLOWED_EXTENSIONS.has(ext)) {
    return cb(Object.assign(new Error(`허용되지 않는 파일 형식입니다: ${ext}`), { code: 'EXT_BLOCKED' }));
  }

  // 3. 선언된 MIME 타입이 명백히 위험한 경우 차단
  //    (MIME 은 스푸핑 가능 → 최종 신뢰는 매직 바이트 검증에서)
  if (DANGEROUS_MIMES.has(file.mimetype)) {
    return cb(Object.assign(new Error('허용되지 않는 MIME 타입입니다.'), { code: 'MIME_BLOCKED' }));
  }

  cb(null, true);
}

// ── multer 인스턴스 (문제 첨부파일용) ────────────────────────
const MAX_SIZE = (parseInt(process.env.UPLOAD_MAX_SIZE_MB, 10) || 10) * 1024 * 1024;

const upload = multer({
  storage,
  fileFilter,
  limits: {
    fileSize: MAX_SIZE,
    files:    1,
  },
});

// ── Write-up 전용 multer (300MB × 최대 10개) ─────────────────
const WRITEUP_MAX_SIZE = (parseInt(process.env.WRITEUP_MAX_SIZE_MB, 10) || 300) * 1024 * 1024;

const writeupUpload = multer({
  storage,
  fileFilter,
  limits: {
    fileSize: WRITEUP_MAX_SIZE,
    files:    10,
  },
});

// ── 매직 바이트 검증 (multer 저장 이후 실행) ─────────────────
// filePath: 디스크에 저장된 절대 경로
// originalExt: 원본 파일 확장자 (소문자, '.' 포함)
async function validateMagicBytes(filePath, originalExt) {
  const HEADER_BYTES = 8;
  const buf = Buffer.alloc(HEADER_BYTES);

  const fd = await fs.promises.open(filePath, 'r');
  try {
    await fd.read(buf, 0, HEADER_BYTES, 0);
  } finally {
    await fd.close();
  }

  const bytes = Array.from(buf);

  // 실행 파일 시그니처는 확장자와 무관하게 항상 차단
  for (const sig of EXEC_SIGNATURES) {
    if (sig.every((b, i) => bytes[i] === b)) {
      return { valid: false, reason: '실행 파일은 업로드할 수 없습니다. (매직 바이트 감지)' };
    }
  }

  // 텍스트 파일은 매직 바이트 없음 → 실행 파일 여부만 확인했으면 통과
  if (originalExt === '.txt' || originalExt === '.md' || originalExt === '.tar') {
    return { valid: true };
  }

  // 각 확장자에 대응하는 매직 바이트 확인
  for (const { exts, sig } of MAGIC_SIGNATURES) {
    if (exts.includes(originalExt)) {
      if (sig.every((b, i) => bytes[i] === b)) {
        return { valid: true };
      }
      return {
        valid: false,
        reason: `파일 실제 형식이 확장자(${originalExt})와 일치하지 않습니다.`,
      };
    }
  }

  // 매직 바이트 정의가 없는 확장자는 통과 (실행 파일 검사는 완료됨)
  return { valid: true };
}

// ── 원본 파일명 정제 ─────────────────────────────────────────
// Content-Disposition 헤더나 화면 표시용으로 안전하게 처리
function sanitizeOriginalName(raw) {
  // 경로 구분자 제거
  const base = path.basename(raw);
  // 허용 문자: 영문 대소문자, 숫자, 한글, 점, 하이픈, 언더스코어, 공백
  return base
    .replace(/[^a-zA-Z0-9가-힣._\- ]/g, '_')
    .slice(0, 255)
    .trim() || 'attachment';
}

module.exports = { upload, writeupUpload, validateMagicBytes, sanitizeOriginalName, UPLOAD_DIR };
