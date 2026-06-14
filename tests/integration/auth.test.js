'use strict';

/**
 * 통합 테스트: 인증 엔드포인트 (POST /auth/register, POST /auth/login)
 *
 * 전제 조건:
 *   NODE_ENV=test 로 서버가 실행 중이어야 합니다.
 *   예: cross-env NODE_ENV=test node server.js
 *
 *   rate limiter는 NODE_ENV=test 시 자동으로 bypass됩니다.
 *
 * 실행 방법:
 *   npm test               — 전체 (유닛+통합)
 *   npm run test:integration — 통합 테스트만
 */

const { describe, test, before } = require('node:test');
const assert = require('node:assert/strict');
const { post, get, extractCookies, waitForServer } = require('../helpers/http');

// ── 공통 타임스탬프 (테스트 실행 충돌 방지) ─────────────────────
const TS = Date.now();
const uniq = (suffix) => `tuser${TS}${suffix}`;

// ── 공통 유효 비밀번호 ────────────────────────────────────────────
const VALID_PW = 'TestPass1!';
const VALID_PW2 = 'NewPass2@';

// ── 사전 등록 계정 (로그인 테스트용) ─────────────────────────────
const REG_UN = uniq('a');   // 기본 등록+로그인 테스트 계정
const REG_EMAIL = `${REG_UN}@test.example`;

// ─────────────────────────────────────────────────────────────────
// 서버 가용성 확인
// ─────────────────────────────────────────────────────────────────
before(async () => {
  const ok = await waitForServer(10, 500);
  if (!ok) {
    throw new Error(
      `[통합 테스트] 서버에 연결할 수 없습니다.\n` +
      `NODE_ENV=test node server.js 로 서버를 먼저 시작하세요.\n` +
      `또는 TEST_BASE_URL 환경변수를 설정하세요 (기본값: http://localhost:3000)`
    );
  }
});

// ─────────────────────────────────────────────────────────────────
// POST /auth/register
// ─────────────────────────────────────────────────────────────────
describe('POST /auth/register', () => {

  // ── 정상 등록 ─────────────────────────────────────────────────
  test('유효한 정보로 회원가입 → 302 (/ 로 리다이렉트)', async () => {
    const res = await post('/auth/register', {
      username:        REG_UN,
      email:           REG_EMAIL,
      password:        VALID_PW,
      confirmPassword: VALID_PW,
    });
    assert.strictEqual(res.status, 302, '302 리다이렉트 예상');
    assert.strictEqual(res.headers.get('location'), '/', '/ 로 리다이렉트 예상');
  });

  // ── 중복 계정 ─────────────────────────────────────────────────
  test('중복 username → 400', async () => {
    const res = await post('/auth/register', {
      username:        REG_UN,         // 이미 위에서 등록된 계정
      email:           `dup_${TS}@test.example`,
      password:        VALID_PW,
      confirmPassword: VALID_PW,
    });
    assert.strictEqual(res.status, 400, '중복 username → 400 예상');
  });

  test('중복 email → 400', async () => {
    const res = await post('/auth/register', {
      username:        uniq('dup_email'),
      email:           REG_EMAIL,      // 이미 위에서 등록된 이메일
      password:        VALID_PW,
      confirmPassword: VALID_PW,
    });
    assert.strictEqual(res.status, 400, '중복 email → 400 예상');
  });

  // ── 아이디 정책 위반 ──────────────────────────────────────────
  test('앞에 공백이 있는 username → 400 (trim 우회 차단)', async () => {
    const res = await post('/auth/register', {
      username:        ` ${uniq('sp1')}`,  // 앞 공백
      email:           `sp1_${TS}@test.example`,
      password:        VALID_PW,
      confirmPassword: VALID_PW,
    });
    assert.strictEqual(res.status, 400, '앞 공백 username → 400 예상 (trim 우회 차단)');
  });

  test('뒤에 공백이 있는 username → 400 (trim 우회 차단)', async () => {
    const res = await post('/auth/register', {
      username:        `${uniq('sp2')} `,  // 뒤 공백
      email:           `sp2_${TS}@test.example`,
      password:        VALID_PW,
      confirmPassword: VALID_PW,
    });
    assert.strictEqual(res.status, 400, '뒤 공백 username → 400 예상 (trim 우회 차단)');
  });

  test('4자 username (최소 5자 미만) → 400', async () => {
    const res = await post('/auth/register', {
      username:        'abcd',
      email:           `short_${TS}@test.example`,
      password:        VALID_PW,
      confirmPassword: VALID_PW,
    });
    assert.strictEqual(res.status, 400, '4자 username → 400 예상');
  });

  test('허용되지 않는 특수문자(@) username → 400', async () => {
    const res = await post('/auth/register', {
      username:        `user@${TS}`,
      email:           `at_${TS}@test.example`,
      password:        VALID_PW,
      confirmPassword: VALID_PW,
    });
    assert.strictEqual(res.status, 400, '@ 포함 username → 400 예상');
  });

  test("SQL 인젝션 username (' OR '1'='1) → 400", async () => {
    const res = await post('/auth/register', {
      username:        "' OR '1'='1",
      email:           `sqli_${TS}@test.example`,
      password:        VALID_PW,
      confirmPassword: VALID_PW,
    });
    assert.strictEqual(res.status, 400, 'SQL 인젝션 username → 400 예상');
  });

  // ── 비밀번호 정책 위반 ────────────────────────────────────────
  test('비밀번호 7자 (너무 짧음) → 400', async () => {
    const res = await post('/auth/register', {
      username:        uniq('pw1'),
      email:           `pw1_${TS}@test.example`,
      password:        'Sht1!x',
      confirmPassword: 'Sht1!x',
    });
    assert.strictEqual(res.status, 400, '7자 비밀번호 → 400 예상');
  });

  test('비밀번호에 대문자 없음 → 400', async () => {
    const res = await post('/auth/register', {
      username:        uniq('pw2'),
      email:           `pw2_${TS}@test.example`,
      password:        'nouppercas1!',
      confirmPassword: 'nouppercas1!',
    });
    assert.strictEqual(res.status, 400, '대문자 없는 비밀번호 → 400 예상');
  });

  test('비밀번호에 숫자 없음 → 400', async () => {
    const res = await post('/auth/register', {
      username:        uniq('pw3'),
      email:           `pw3_${TS}@test.example`,
      password:        'NoDigitPass!',
      confirmPassword: 'NoDigitPass!',
    });
    assert.strictEqual(res.status, 400, '숫자 없는 비밀번호 → 400 예상');
  });

  test('비밀번호에 특수문자 없음 → 400', async () => {
    const res = await post('/auth/register', {
      username:        uniq('pw4'),
      email:           `pw4_${TS}@test.example`,
      password:        'NoSpecial12',
      confirmPassword: 'NoSpecial12',
    });
    assert.strictEqual(res.status, 400, '특수문자 없는 비밀번호 → 400 예상');
  });

  test("비밀번호에 금지 문자(') 포함 → 400", async () => {
    const res = await post('/auth/register', {
      username:        uniq('pw5'),
      email:           `pw5_${TS}@test.example`,
      password:        "Valid1!'pass",
      confirmPassword: "Valid1!'pass",
    });
    assert.strictEqual(res.status, 400, "금지 문자(') 포함 비밀번호 → 400 예상");
  });

  test('비밀번호 불일치 → 400', async () => {
    const res = await post('/auth/register', {
      username:        uniq('pw6'),
      email:           `pw6_${TS}@test.example`,
      password:        VALID_PW,
      confirmPassword: VALID_PW + 'X',
    });
    assert.strictEqual(res.status, 400, '비밀번호 불일치 → 400 예상');
  });
});

// ─────────────────────────────────────────────────────────────────
// POST /auth/login
// ─────────────────────────────────────────────────────────────────
describe('POST /auth/login', () => {

  // ── 정상 로그인 ───────────────────────────────────────────────
  test('올바른 인증정보 → 302 (/ 로 리다이렉트)', async () => {
    // REG_UN 은 register 테스트에서 등록된 계정
    const res = await post('/auth/login', {
      username: REG_UN,
      password: VALID_PW,
    });
    assert.strictEqual(res.status, 302, '302 리다이렉트 예상');
    assert.strictEqual(res.headers.get('location'), '/', '/ 로 리다이렉트 예상');
    // 세션 쿠키가 발급됐는지 확인
    const cookies = extractCookies(res);
    assert.ok(cookies.includes('ctf.sid'), '세션 쿠키(ctf.sid) 발급 예상');
  });

  // ── 잘못된 비밀번호 ───────────────────────────────────────────
  test('틀린 비밀번호 → 401', async () => {
    const res = await post('/auth/login', {
      username: REG_UN,
      password: 'WrongPass1!',
    });
    assert.strictEqual(res.status, 401, '잘못된 비밀번호 → 401 예상');
  });

  // ── 존재하지 않는 계정 ────────────────────────────────────────
  test('없는 username → 401 (계정 열거 방지: 동일 오류)', async () => {
    const res = await post('/auth/login', {
      username: 'nosuchuser99999',
      password: VALID_PW,
    });
    assert.strictEqual(res.status, 401, '없는 username → 401 예상');
  });

  // ── 입력값 누락 ───────────────────────────────────────────────
  test('username 누락 → 400', async () => {
    const res = await post('/auth/login', {
      username: '',
      password: VALID_PW,
    });
    assert.strictEqual(res.status, 400, 'username 누락 → 400 예상');
  });

  test('password 누락 → 400', async () => {
    const res = await post('/auth/login', {
      username: REG_UN,
      password: '',
    });
    assert.strictEqual(res.status, 400, 'password 누락 → 400 예상');
  });

  // ── 세션 격리 확인 ────────────────────────────────────────────
  test('로그인 없이 /mypage 접근 → 302 (로그인 페이지로 리다이렉트)', async () => {
    const res = await get('/mypage');
    // isAuthenticated 미들웨어가 미인증 사용자를 /auth/login 으로 리다이렉트
    assert.strictEqual(res.status, 302, '/mypage → 302 예상');
    const loc = res.headers.get('location') || '';
    assert.ok(
      loc.includes('/auth/login') || loc.includes('login'),
      `/mypage → 로그인 페이지 리다이렉트 예상, 실제 location: ${loc}`
    );
  });

  // ── login 공백 차단 확인 ──────────────────────────────────────
  // loginValidation에서 trim() 미적용: 공백 포함 username → 400 에러
  test('앞 공백 username으로 로그인 시도 → 400 (trim 우회 차단)', async () => {
    const res = await post('/auth/login', {
      username: ` ${REG_UN}`,  // 앞 공백 → 차단 예상
      password: VALID_PW,
    });
    assert.strictEqual(res.status, 400, '앞 공백 username 로그인 → 400 예상');
  });

  test('뒤 공백 username으로 로그인 시도 → 400 (trim 우회 차단)', async () => {
    const res = await post('/auth/login', {
      username: `${REG_UN} `,  // 뒤 공백 → 차단 예상
      password: VALID_PW,
    });
    assert.strictEqual(res.status, 400, '뒤 공백 username 로그인 → 400 예상');
  });
});

// ─────────────────────────────────────────────────────────────────
// isGuest 미들웨어 확인
// ─────────────────────────────────────────────────────────────────
describe('isGuest 미들웨어', () => {
  // before()에서 로그인 한 번 → 세션 쿠키를 공유
  let sessionCookie = '';

  before(async () => {
    const loginRes = await post('/auth/login', {
      username: REG_UN,
      password: VALID_PW,
    });
    assert.strictEqual(loginRes.status, 302, '[isGuest setup] 로그인이 302여야 함');
    sessionCookie = extractCookies(loginRes);
    assert.ok(sessionCookie.includes('ctf.sid'), '[isGuest setup] 세션 쿠키 필수');
  });

  test('비로그인 상태에서 GET /auth/login → 200', async () => {
    const res = await get('/auth/login');
    assert.strictEqual(res.status, 200);
  });

  test('로그인 상태에서 GET /auth/login → 302 (/ 로 리다이렉트)', async () => {
    const res = await get('/auth/login', { cookieHeader: sessionCookie });
    assert.strictEqual(res.status, 302, '로그인 상태에서 /auth/login → 302 예상');
    assert.strictEqual(res.headers.get('location'), '/', 'isGuest는 / 로 리다이렉트해야 함');
  });

  test('로그인 상태에서 GET /auth/register → 302 (/ 로 리다이렉트)', async () => {
    const res = await get('/auth/register', { cookieHeader: sessionCookie });
    assert.strictEqual(res.status, 302, '로그인 상태에서 /auth/register → 302 예상');
    assert.strictEqual(res.headers.get('location'), '/', 'isGuest는 / 로 리다이렉트해야 함');
  });

  test('세션 유지 — 보호 경로(/mypage) 접근 가능', async () => {
    // before()에서 얻은 sessionCookie로 보호 경로 접근 → 200 예상
    const res = await get('/mypage', { cookieHeader: sessionCookie });
    assert.strictEqual(res.status, 200, '인증된 세션으로 /mypage → 200 예상');
  });
});
