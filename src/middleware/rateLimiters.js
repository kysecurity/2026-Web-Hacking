'use strict';

/**
 * 중앙화된 속도 제한 미들웨어
 *
 * 설계 원칙:
 *   - Nginx 레이어: IP 기반 연결 수 차단 (스캐너/DDoS 1차 방어)
 *   - Express 레이어: 비즈니스 로직 기반 제한
 *       · 비인증 사용자 → IP 기반 전역 제한
 *       · 인증된 사용자 → 세션 userId 기반 제한 (NAT 뒤 다수 사용자 보호)
 *       · 플래그 제출  → userId + challengeId 조합 (계정 기반 열거 방지)
 *       · 파일 업로드  → userId 기반 (운영진만 접근 가능)
 *
 * ⚠️ NODE_ENV=test 시 모든 rate limiter를 skip — 통합 테스트 반복 실행 지원
 */

const rateLimit = require('express-rate-limit');

// 테스트 환경 감지: NODE_ENV=test 이면 모든 rate limit bypass
const isTest = process.env.NODE_ENV === 'test';

// ── 헬퍼: 윈도우/최대값 환경변수 읽기 ──────────────────────────
const ms  = (envKey, def) => parseInt(process.env[envKey], 10) || def;
const max = (envKey, def) => parseInt(process.env[envKey], 10) || def;

// ── 1. 전역 제한 — 비인증 사용자 전용 ───────────────────────────
// 세션이 있는 사용자는 skip → 인증 후 아래 authedGlobalLimiter 가 적용
// NAT 환경 대응: 600/15min → IP 당 약 40 req/min
// 단일 NAT IP 뒤 20명 × 30 req/15min = 600 → 한계선
// Nginx global_limit (20r/s burst=50) 가 실제 DoS/스캐너 1차 차단
const anonGlobalLimiter = rateLimit({
  windowMs: ms('RATE_LIMIT_WINDOW_MS', 15 * 60 * 1000),
  max:      max('ANON_RATE_LIMIT_MAX', 600),
  skip:     (req) => isTest || !!req.session?.user, // 테스트 환경 또는 로그인 사용자 면제
  standardHeaders: true,
  legacyHeaders:   false,
  message: { error: '너무 많은 요청입니다. 잠시 후 다시 시도해주세요.' },
});

// ── 2. 전역 제한 — 인증된 사용자 ────────────────────────────────
// 세션 탈취된 계정이 봇으로 동작하는 경우 대비
// userId 기반 → NAT 무관하게 계정 단위로 추적
const authedGlobalLimiter = rateLimit({
  windowMs: ms('RATE_LIMIT_WINDOW_MS', 15 * 60 * 1000),
  max:      max('AUTHED_RATE_LIMIT_MAX', 800),
  skip:     (req) => isTest || !req.session?.user,  // 테스트 환경 또는 비로그인 사용자는 anonGlobalLimiter 담당
  keyGenerator: (req) => `authed:${req.session.user.id}`,
  standardHeaders: true,
  legacyHeaders:   false,
  message: { error: '너무 많은 요청입니다. 잠시 후 다시 시도해주세요.' },
});

// ── 3. 로그인 전용 제한 ──────────────────────────────────────────
// IP + username 조합 키: 동일 계정에 대한 크리덴셜 스터핑 방지
// 키 구조상 다른 username 시도는 별도 카운터 → NAT 뒤 여러 사용자 보호
// 기본 20/15min: 실수로 비밀번호를 잘못 입력해도 여유 있음
const loginLimiter = rateLimit({
  windowMs: ms('RATE_LIMIT_WINDOW_MS', 15 * 60 * 1000),
  max:      max('AUTH_RATE_LIMIT_MAX', 20),
  skip:     () => isTest,
  keyGenerator: (req) => {
    const user = (req.body?.username || '').toLowerCase().slice(0, 32);
    return `login:${req.ip}:${user}`;
  },
  skipSuccessfulRequests: true,    // 로그인 성공은 카운터에서 제외
  standardHeaders: true,
  legacyHeaders:   false,
  message: { error: '로그인 시도 횟수를 초과했습니다. 잠시 후 다시 시도해주세요.' },
});

// ── 4. 회원가입 전용 제한 ────────────────────────────────────────
// 로그인과 분리: 회원가입은 username 이 항상 신규 → IP 기반으로만 제한
// 대회 시작 시 일시적 등록 급증 대비: 60/15min (IP당 4/min 수준)
// 단일 NAT IP 뒤 60명까지 동시 등록 수용
const registerLimiter = rateLimit({
  windowMs: ms('RATE_LIMIT_WINDOW_MS', 15 * 60 * 1000),
  max:      max('REGISTER_RATE_LIMIT_MAX', 60),
  skip:     () => isTest,
  keyGenerator: (req) => `register:${req.ip}`,
  standardHeaders: true,
  legacyHeaders:   false,
  message: { error: '회원가입 요청이 너무 많습니다. 잠시 후 다시 시도해주세요.' },
});

// ── 5. 플래그 제출 전용 제한 ─────────────────────────────────────
// userId + challengeId 조합 키: 특정 문제에 대한 무차별 대입 차단
// 운영진/관리자는 자신이 만든 문제를 테스트할 수 있도록 면제
// 30/10min → 분당 3회: 정상 플레이어에게 충분, 자동화 열거 차단
const submitLimiter = rateLimit({
  windowMs: ms('SUBMIT_RATE_WINDOW_MS', 10 * 60 * 1000),
  max:      max('SUBMIT_RATE_MAX', 30),
  skip: (req) => {
    const role = req.session?.user?.role;
    return role === 'operator' || role === 'admin'; // 운영진은 자신의 문제 테스트 허용
  },
  keyGenerator: (req) => {
    const userId = req.session?.user?.id || req.ip;
    return `submit:${userId}:${req.params.id || '0'}`;
  },
  standardHeaders: true,
  legacyHeaders:   false,
  handler: (req, res) => {
    const user = req.session?.user || null;
    return res.status(429).render('error', {
      code:    429,
      message: '플래그 제출 횟수가 너무 많습니다. 잠시 후 다시 시도해주세요.',
      user,
    });
  },
});

// ── 6. 파일 업로드 제한 (운영진 전용) ───────────────────────────
// 운영진 계정 userId 기반 → NAT 무관, 계정 단위 추적
// 20/10min: 한 운영진이 한 문제에 여러 파일 업로드하기에 충분
const uploadLimiter = rateLimit({
  windowMs: ms('UPLOAD_RATE_WINDOW_MS', 10 * 60 * 1000),
  max:      max('UPLOAD_RATE_MAX', 20),
  keyGenerator: (req) => `upload:${req.session?.user?.id || req.ip}`,
  standardHeaders: true,
  legacyHeaders:   false,
  message: { error: '파일 업로드 요청이 너무 많습니다. 잠시 후 다시 시도해주세요.' },
});

// ── 7. 파일 다운로드 제한 (인증된 플레이어) ─────────────────────
// userId 기반: 문제 파일 대량 다운로드 시도 방지
// 60/10min: 파일 수가 많은 문제도 여유 있게 처리
const downloadLimiter = rateLimit({
  windowMs: ms('DOWNLOAD_RATE_WINDOW_MS', 10 * 60 * 1000),
  max:      max('DOWNLOAD_RATE_MAX', 60),
  keyGenerator: (req) => `download:${req.session?.user?.id || req.ip}`,
  standardHeaders: true,
  legacyHeaders:   false,
  message: { error: '파일 다운로드 요청이 너무 많습니다. 잠시 후 다시 시도해주세요.' },
});


// ── 9. 비밀번호 재설정 처리 제한 ────────────────────────────
// IP 기반 10/15min: 토큰 무차별 대입 방지
const resetPasswordLimiter = rateLimit({
  windowMs: ms('RATE_LIMIT_WINDOW_MS', 15 * 60 * 1000),
  max:      10,
  keyGenerator: (req) => `reset:${req.ip}`,
  standardHeaders: true,
  legacyHeaders:   false,
  message: { error: '재설정 시도 횟수를 초과했습니다. 잠시 후 다시 시도해주세요.' },
});

// ── 10. 아이디 찾기 제한 ─────────────────────────────────────
// IP 기반 10/15min: 이메일로 아이디 열거 방지
const findUsernameLimiter = rateLimit({
  windowMs: ms('RATE_LIMIT_WINDOW_MS', 15 * 60 * 1000),
  max:      10,
  keyGenerator: (req) => `finduser:${req.ip}`,
  standardHeaders: true,
  legacyHeaders:   false,
  message: { error: '요청 횟수를 초과했습니다. 잠시 후 다시 시도해주세요.' },
});

// ── 11. 마이페이지 비밀번호 변경 제한 ───────────────────────
// userId 기반 5/15min: 현재 비밀번호 무차별 대입 방지
const changePasswordLimiter = rateLimit({
  windowMs: ms('RATE_LIMIT_WINDOW_MS', 15 * 60 * 1000),
  max:      5,
  keyGenerator: (req) => `changepw:${req.session?.user?.id || req.ip}`,
  standardHeaders: true,
  legacyHeaders:   false,
  message: { error: '비밀번호 변경 시도 횟수를 초과했습니다. 잠시 후 다시 시도해주세요.' },
});

// ── 12. 복구코드 입력 제한 ───────────────────────────────────
// IP + username 조합 5/15min: 3-factor 복구 verify 무차별 대입 방지
// username이 틀려도 동일 IP에서 같은 username을 반복 시도하는 경우 차단
const recoveryCodeLimiter = rateLimit({
  windowMs: ms('RATE_LIMIT_WINDOW_MS', 15 * 60 * 1000),
  max:      5,
  skip:     () => isTest,
  keyGenerator: (req) => {
    const user = (req.body?.username || '').toLowerCase().slice(0, 32);
    return `recovery:${req.ip}:${user}`;
  },
  standardHeaders: true,
  legacyHeaders:   false,
  message: { error: '복구 시도 횟수를 초과했습니다. 15분 후 다시 시도해주세요.' },
});

// ── 13. 복구 비밀번호 재설정 제한 ────────────────────────────
// IP 기반 10/15min: verify 성공 후 reset 단계에서 비밀번호 정책 오류 반복 방지
// verify가 통과된 이후이므로 느슨하게, 단 IP별로 제한
const recoveryResetLimiter = rateLimit({
  windowMs: ms('RATE_LIMIT_WINDOW_MS', 15 * 60 * 1000),
  max:      10,
  skip:     () => isTest,
  keyGenerator: (req) => `recovery_reset:${req.ip}`,
  standardHeaders: true,
  legacyHeaders:   false,
  message: { error: '재설정 시도 횟수를 초과했습니다. 15분 후 다시 시도해주세요.' },
});

// ── 14. 마이페이지 복구코드 재발급 제한 ──────────────────────
// userId 기반 3/15min: 잦은 재발급을 통한 코드 추측 시도 방지
// 현재 비밀번호 검증 통과 후에만 발급되므로 느슨하게 설정
const regenCodeLimiter = rateLimit({
  windowMs: ms('RATE_LIMIT_WINDOW_MS', 15 * 60 * 1000),
  max:      3,
  skip:     () => isTest,
  keyGenerator: (req) => `regencode:${req.session?.user?.id || req.ip}`,
  standardHeaders: true,
  legacyHeaders:   false,
  message: { error: '복구코드 재발급 횟수를 초과했습니다. 15분 후 다시 시도해주세요.' },
});

module.exports = {
  anonGlobalLimiter,
  authedGlobalLimiter,
  loginLimiter,
  registerLimiter,
  submitLimiter,
  uploadLimiter,
  downloadLimiter,
  resetPasswordLimiter,
  findUsernameLimiter,
  changePasswordLimiter,
  recoveryCodeLimiter,
  recoveryResetLimiter,
  regenCodeLimiter,
};
