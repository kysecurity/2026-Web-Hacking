'use strict';

const crypto  = require('crypto');
const bcrypt  = require('bcryptjs');
const { validationResult } = require('express-validator');
const db      = require('../config/db');
const audit   = require('../services/auditLogger');
const metrics = require('../services/metrics');
const resetSvc = require('../services/passwordResetService');
const { validatePassword, validateUsername } = require('../utils/passwordPolicy');
const csrf    = require('../utils/csrf');

const BCRYPT_ROUNDS = parseInt(process.env.BCRYPT_ROUNDS, 10) || 12;
const USERNAME_RE   = /^[A-Za-z0-9_-]{5,32}$/;
const NICKNAME_RE   = /^[A-Za-z0-9가-힣_\- ]{2,20}$/;
// 예약 닉네임 (관리자 등 혼동 방지)
const RESERVED_NICKS = new Set(['admin','administrator','관리자','운영진','operator','system','ctf','moderator']);

// 복구코드 생성: 16자 대문자 영숫자, XXXX-XXXX-XXXX-XXXX 포맷
function generateRecoveryCode() {
  const raw = crypto.randomBytes(10).toString('base64url').toUpperCase().slice(0, 16).replace(/[^A-Z0-9]/g, '0').padEnd(16, '0');
  return `${raw.slice(0,4)}-${raw.slice(4,8)}-${raw.slice(8,12)}-${raw.slice(12,16)}`;
}
// 포맷 제거 후 비교용 정규화
function normalizeCode(code) {
  return (code || '').replace(/-/g, '').toUpperCase().trim();
}

// ── 복구 시도 로그 (fire-and-forget) ─────────────────────────
function logRecoveryAttempt(type, { req, userId = null, success = false, inputUsername = null }) {
  db.query(
    `INSERT INTO recovery_attempt_logs (type, ip_address, user_id, success, input_username)
     VALUES ($1, $2, $3, $4, $5)`,
    [type, req.ip, userId, success, inputUsername ? inputUsername.slice(0, 64) : null]
  ).catch(() => {});
}

// ============================================================
// 회원가입 GET
// ============================================================
function registerGet(req, res) {
  return res.render('auth/register', { title: '회원가입', error: null, user: null });
}

// ============================================================
// 회원가입 POST
// ============================================================
async function registerPost(req, res) {
  const errors = validationResult(req);
  if (!errors.isEmpty()) {
    return res.status(400).render('auth/register', {
      title: '회원가입', error: errors.array()[0].msg, user: null,
    });
  }

  const { username, nickname, password, phone_number } = req.body;
  const nicknameTrimmed = (nickname || '').trim();
  // 하이픈/공백 제거 후 숫자만 저장 (010-1234-5678 → 01012345678)
  const phoneTrimmed    = (phone_number || '').trim().replace(/[\s\-]/g, '') || null;

  // 전화번호 필수
  if (!phoneTrimmed) {
    return res.status(400).render('auth/register', {
      title: '회원가입', error: '전화번호를 입력해주세요.', user: null,
    });
  }
  // 숫자 10~11자리 형식 검증 (010XXXXXXXX 등)
  if (!/^0\d{9,10}$/.test(phoneTrimmed)) {
    return res.status(400).render('auth/register', {
      title: '회원가입', error: '올바른 전화번호 형식이 아닙니다. (예: 010-1234-5678)', user: null,
    });
  }

  // username 정책
  const unPolicy = validateUsername(username);
  if (!unPolicy.valid) {
    return res.status(400).render('auth/register', {
      title: '회원가입', error: unPolicy.reason, user: null,
    });
  }

  // nickname 검증
  if (!NICKNAME_RE.test(nicknameTrimmed)) {
    return res.status(400).render('auth/register', {
      title: '회원가입', error: '닉네임은 2~20자, 한글/영문/숫자/_/-/띄어쓰기 만 사용 가능합니다.', user: null,
    });
  }
  if (/\s{2,}/.test(nicknameTrimmed)) {
    return res.status(400).render('auth/register', {
      title: '회원가입', error: '닉네임에 연속 공백을 사용할 수 없습니다.', user: null,
    });
  }
  if (RESERVED_NICKS.has(nicknameTrimmed.toLowerCase().trim())) {
    return res.status(400).render('auth/register', {
      title: '회원가입', error: '사용할 수 없는 닉네임입니다.', user: null,
    });
  }

  // 비밀번호 정책
  const pwPolicy = validatePassword(password);
  if (!pwPolicy.valid) {
    return res.status(400).render('auth/register', {
      title: '회원가입', error: pwPolicy.reason, user: null,
    });
  }

  try {
    // 중복 체크 (username / nickname)
    const dupCheck = await db.query(
      `SELECT id FROM users WHERE username = $1 OR (nickname IS NOT NULL AND lower(nickname) = lower($2)) LIMIT 1`,
      [username, nicknameTrimmed]
    );
    if (dupCheck.rowCount > 0) {
      return res.status(400).render('auth/register', {
        title: '회원가입', error: '이미 사용 중인 아이디 또는 닉네임입니다.', user: null,
      });
    }

    // 복구코드 생성
    const plainCode  = generateRecoveryCode();
    const codeNorm   = normalizeCode(plainCode);
    const codeHash   = await bcrypt.hash(codeNorm, BCRYPT_ROUNDS);
    const pwHash     = await bcrypt.hash(password, BCRYPT_ROUNDS);

    const result = await db.query(
      `INSERT INTO users (username, nickname, password_hash, role, phone_number,
                          recovery_code_hash, recovery_code_issued_at)
       VALUES ($1, $2, $3, 'player', $4, $5, NOW())
       RETURNING id, username, nickname, role`,
      [username, nicknameTrimmed, pwHash, phoneTrimmed, codeHash]
    );

    const newUser = result.rows[0];

    req.session.regenerate((err) => {
      if (err) return res.redirect('/auth/login');
      req.session.user = {
        id:       newUser.id,
        username: newUser.username,
        nickname: newUser.nickname,
        role:     newUser.role,
        is_banned: false,
      };
      req.session.recoveryCode = plainCode; // one-time display
      metrics.registerAttemptsTotal.inc({ result: 'success' });
      return res.redirect('/auth/recovery-code');
    });
  } catch (err) {
    if (err.code === '23505') {
      metrics.registerAttemptsTotal.inc({ result: 'fail' });
      return res.status(400).render('auth/register', {
        title: '회원가입', error: '이미 사용 중인 아이디 또는 닉네임입니다.', user: null,
      });
    }
    console.error('[AUTH] registerPost:', err.message);
    metrics.registerAttemptsTotal.inc({ result: 'fail' });
    return res.status(500).render('auth/register', {
      title: '회원가입', error: '서버 오류가 발생했습니다.', user: null,
    });
  }
}

// ============================================================
// 복구코드 표시 (GET /auth/recovery-code) — 1회성
// ============================================================
function recoveryCodeGet(req, res) {
  const code = req.session.recoveryCode;
  if (!code || !req.session.user) return res.redirect('/');
  delete req.session.recoveryCode; // 즉시 세션에서 제거
  return res.render('auth/recovery-code', {
    title: '복구코드 안내',
    user:  req.session.user,
    recoveryCode: code,
  });
}

// ============================================================
// 로그인 GET / POST
// ============================================================
function loginGet(req, res) {
  return res.render('auth/login', {
    title: '로그인', error: null, user: null, query: req.query,
  });
}

async function loginPost(req, res) {
  const errors = validationResult(req);
  if (!errors.isEmpty()) {
    return res.status(400).render('auth/login', {
      title: '로그인', error: errors.array()[0].msg, user: null,
    });
  }

  const { username, password } = req.body;

  try {
    const result = await db.query(
      `SELECT id, username, nickname, password_hash, role, is_banned
       FROM users WHERE username = $1 LIMIT 1`,
      [username]
    );

    const genericError = '아이디 또는 비밀번호가 올바르지 않습니다.';

    if (result.rowCount === 0) {
      await bcrypt.compare(password, '$2a$12$abcdefghijklmnopqrstu.AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA');
      audit.log('login_fail', { username, req, detail: { reason: 'user_not_found' } });
      metrics.loginAttemptsTotal.inc({ result: 'fail' });
      return res.status(401).render('auth/login', { title: '로그인', error: genericError, user: null });
    }

    const dbUser = result.rows[0];
    const match  = await bcrypt.compare(password, dbUser.password_hash);

    if (!match) {
      audit.log('login_fail', { userId: dbUser.id, username, req, detail: { reason: 'wrong_password' } });
      metrics.loginAttemptsTotal.inc({ result: 'fail' });
      return res.status(401).render('auth/login', { title: '로그인', error: genericError, user: null });
    }

    if (dbUser.is_banned) {
      audit.log('login_fail', { userId: dbUser.id, username, req, detail: { reason: 'banned' } });
      metrics.loginAttemptsTotal.inc({ result: 'fail' });
      return res.status(403).render('auth/login', {
        title: '로그인', error: '계정이 정지되었습니다. 운영진에게 문의하세요.', user: null,
      });
    }

    // 팀 정보 조회
    const teamRow = await db.query(
      `SELECT t.name FROM team_members tm JOIN teams t ON t.id = tm.team_id WHERE tm.user_id = $1 LIMIT 1`,
      [dbUser.id]
    ).catch(() => ({ rowCount: 0, rows: [] }));

    const raw     = req.session.returnTo;
    const returnTo = (typeof raw === 'string' && /^\/(?!\/)/.test(raw)) ? raw : '/';

    req.session.regenerate((err) => {
      if (err) return res.status(500).render('auth/login', { title: '로그인', error: '서버 오류가 발생했습니다.', user: null });
      req.session.user = {
        id:        dbUser.id,
        username:  dbUser.username,
        nickname:  dbUser.nickname || dbUser.username,
        role:      dbUser.role,
        is_banned: dbUser.is_banned,
        teamName:  teamRow.rowCount > 0 ? teamRow.rows[0].name : null,
      };
      audit.log('login_success', { userId: dbUser.id, username: dbUser.username, req });
      metrics.loginAttemptsTotal.inc({ result: 'success' });
      return res.redirect(returnTo);
    });
  } catch (err) {
    console.error('[AUTH] loginPost:', err.message);
    return res.status(500).render('auth/login', { title: '로그인', error: '서버 오류가 발생했습니다.', user: null });
  }
}

// ============================================================
// 로그아웃
// ============================================================
function logout(req, res) {
  const user = req.session?.user;
  audit.log('logout', { userId: user?.id, username: user?.username, req });
  req.session.destroy((err) => {
    if (err) console.error('[AUTH] logout error:', err);
    res.clearCookie('ctf.sid');
    return res.redirect('/auth/login');
  });
}

// ============================================================
// 아이디 찾기 (phone_number 기반)
// ============================================================
function findUsernameGet(req, res) {
  return res.render('auth/find-username', {
    title: '아이디 찾기', user: req.session?.user || null,
    csrfToken: csrf.generate(req), result: null, error: null,
  });
}

async function findUsernamePost(req, res) {
  const render = (result, error) =>
    res.render('auth/find-username', {
      title: '아이디 찾기', user: req.session?.user || null,
      csrfToken: csrf.generate(req), result, error,
    });

  // 하이픈/공백 제거 — 010-1234-5678, 01012345678 모두 허용
  const phone = (req.body.phone_number || '').trim().replace(/[\s\-]/g, '');
  if (!phone) return render(null, '전화번호를 입력해주세요.');

  logRecoveryAttempt('username_find', { req });

  try {
    // DB 값도 하이픈 포함일 수 있으므로 양쪽 정규화 후 비교
    const r = await db.query(
      `SELECT username FROM users
       WHERE regexp_replace(phone_number, '[^0-9]', '', 'g') = $1
         AND is_banned = FALSE LIMIT 1`,
      [phone]
    );

    if (r.rowCount === 0) {
      return render({ masked: null, found: false }, null);
    }

    const username = r.rows[0].username;
    let masked;
    if (username.length <= 3) {
      masked = '*'.repeat(username.length);
    } else {
      masked = username.slice(0, 2) + '*'.repeat(Math.max(1, username.length - 3)) + username.slice(-1);
    }

    logRecoveryAttempt('username_find', { req, success: true });
    return render({ masked, found: true }, null);
  } catch (err) {
    console.error('[AUTH] findUsername:', err.message);
    return render(null, '서버 오류가 발생했습니다.');
  }
}

// ============================================================
// 복구코드로 비밀번호 재설정 — Step 1: 3-factor 인증 폼 (GET)
// ============================================================
function recoveryGet(req, res) {
  // 이미 인증이 완료된 세션이 있고 유효하면 reset 단계로 안내
  const pending = req.session.recoveryPending;
  if (pending && pending.expiresAt > Date.now()) {
    return res.redirect('/auth/recovery/reset');
  }
  // 만료된 pending이 있으면 제거
  if (pending) delete req.session.recoveryPending;

  const expiredMsg = req.query.expired === '1'
    ? '인증 세션이 만료되었습니다. 다시 시도해주세요.' : null;

  return res.render('auth/reset-with-recovery', {
    title:     '복구코드로 비밀번호 재설정',
    user:      req.session?.user || null,
    csrfToken: csrf.generate(req),
    step:      'verify',
    error:     expiredMsg,
    username:  req.query.username || '',
  });
}

// ============================================================
// 복구코드로 비밀번호 재설정 — Step 1: 3-factor 인증 (POST)
// username + phone_number + recovery_code 세 가지 모두 일치해야 통과
// 통과 시 session.recoveryPending 발급 (10분 만료)
// ============================================================
async function recoveryPost(req, res) {
  const DUMMY_HASH = '$2a$12$abcdefghijklmnopqrstu.AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA';
  const GENERIC_ERR = '입력한 정보가 올바르지 않습니다.';

  const username     = (req.body.username      || '').trim();
  const phone        = (req.body.phone_number  || '').trim().replace(/[\s-]/g, '');
  const recoveryCode = (req.body.recovery_code || '').trim();

  const render = (error) => res.render('auth/reset-with-recovery', {
    title:     '복구코드로 비밀번호 재설정',
    user:      req.session?.user || null,
    csrfToken: csrf.generate(req),
    step:      'verify',
    error,
    username,
  });

  if (!username || !phone || !recoveryCode) {
    return render('모든 항목을 입력해주세요.');
  }

  try {
    const r = await db.query(
      `SELECT id, phone_number, recovery_code_hash
       FROM users WHERE username = $1 AND is_banned = FALSE LIMIT 1`,
      [username]
    );

    if (r.rowCount === 0) {
      // 사용자 없음 — 타이밍 공격 방지를 위해 dummy bcrypt 2회
      await bcrypt.compare('dummy', DUMMY_HASH);
      await bcrypt.compare('dummy', DUMMY_HASH);
      logRecoveryAttempt('recovery_code', { req, success: false, inputUsername: username });
      return render(GENERIC_ERR);
    }

    const dbUser = r.rows[0];

    // ── 전화번호 확인 (항상 실행, 단락 평가 방지) ────────────
    let phoneMatch = false;
    if (dbUser.phone_number && phone) {
      const dbPhone = dbUser.phone_number.replace(/[\s\-]/g, '');
      const inPhone = phone;
      if (dbPhone.length === inPhone.length) {
        try {
          phoneMatch = crypto.timingSafeEqual(
            Buffer.from(dbPhone, 'utf8'),
            Buffer.from(inPhone, 'utf8')
          );
        } catch { phoneMatch = false; }
      }
    }

    // ── 복구코드 확인 (항상 bcrypt 실행) ─────────────────────
    const codeNorm   = normalizeCode(recoveryCode);
    const codeTarget = dbUser.recovery_code_hash || DUMMY_HASH;
    const codeMatch  = await bcrypt.compare(codeNorm, codeTarget);

    if (!phoneMatch || !codeMatch || !dbUser.recovery_code_hash) {
      logRecoveryAttempt('recovery_code', { req, userId: dbUser.id, success: false, inputUsername: username });
      return render(GENERIC_ERR);
    }

    // ── 3-factor 모두 일치 → 10분 만료 세션 토큰 발급 ────────
    logRecoveryAttempt('recovery_code', { req, userId: dbUser.id, success: true, inputUsername: username });

    req.session.recoveryPending = {
      userId:    dbUser.id,
      expiresAt: Date.now() + 10 * 60 * 1000,
    };

    return res.redirect('/auth/recovery/reset');
  } catch (err) {
    console.error('[AUTH] recoveryPost:', err.message);
    return render('서버 오류가 발생했습니다.');
  }
}

// ============================================================
// 복구코드로 비밀번호 재설정 — Step 2: 새 비밀번호 폼 (GET)
// session.recoveryPending 유효 여부 확인 필수
// ============================================================
function recoveryResetGet(req, res) {
  const pending = req.session.recoveryPending;

  if (!pending || pending.expiresAt <= Date.now()) {
    delete req.session.recoveryPending;
    return res.redirect('/auth/recovery?expired=1');
  }

  return res.render('auth/reset-with-recovery', {
    title:     '복구코드로 비밀번호 재설정',
    user:      req.session?.user || null,
    csrfToken: csrf.generate(req),
    step:      'reset',
    error:     null,
    username:  '',
    expiresAt: pending.expiresAt,
  });
}

// ============================================================
// 복구코드로 비밀번호 재설정 — Step 2: 새 비밀번호 제출 (POST)
// session.recoveryPending 재확인 → 비밀번호 변경 → recovery_code 폐기
// ============================================================
async function recoveryResetPost(req, res) {
  const pending = req.session.recoveryPending;

  const renderReset = (error) => res.render('auth/reset-with-recovery', {
    title:     '복구코드로 비밀번호 재설정',
    user:      req.session?.user || null,
    csrfToken: csrf.generate(req),
    step:      'reset',
    error,
    username:  '',
    expiresAt: pending ? pending.expiresAt : null,
  });

  // 세션 토큰 재검증 (만료/위조 방어)
  if (!pending || pending.expiresAt <= Date.now()) {
    delete req.session.recoveryPending;
    return res.redirect('/auth/recovery?expired=1');
  }

  const { new_password, confirm_password } = req.body;

  if (!new_password || !confirm_password) return renderReset('비밀번호를 입력해주세요.');
  if (new_password !== confirm_password)   return renderReset('비밀번호가 일치하지 않습니다.');

  const policy = validatePassword(new_password);
  if (!policy.valid) return renderReset(policy.reason);

  try {
    const r = await db.query(
      'SELECT username, password_hash FROM users WHERE id = $1 AND is_banned = FALSE LIMIT 1',
      [pending.userId]
    );

    if (!r.rowCount) {
      delete req.session.recoveryPending;
      return res.redirect('/auth/recovery');
    }

    const dbUser = r.rows[0];

    // 현재 비밀번호와 동일 여부 차단
    const same = await bcrypt.compare(new_password, dbUser.password_hash);
    if (same) return renderReset('현재 비밀번호와 동일한 비밀번호로 변경할 수 없습니다.');

    const newHash = await bcrypt.hash(new_password, BCRYPT_ROUNDS);

    // 비밀번호 변경 + recovery_code 즉시 폐기 (재사용 불가)
    await db.query(
      `UPDATE users
         SET password_hash            = $1,
             recovery_code_hash       = NULL,
             recovery_code_issued_at  = NULL,
             updated_at               = NOW()
       WHERE id = $2`,
      [newHash, pending.userId]
    );

    // 세션 토큰 제거
    delete req.session.recoveryPending;

    logRecoveryAttempt('password_reset', {
      req, userId: pending.userId, success: true, inputUsername: dbUser.username,
    });
    audit.log('password_reset', {
      userId: pending.userId, username: dbUser.username, req,
      targetType: 'user', targetId: pending.userId,
      detail: { method: 'recovery_code_3factor' },
    });

    return res.redirect('/auth/login?reset=1');
  } catch (err) {
    console.error('[AUTH] recoveryResetPost:', err.message);
    return renderReset('서버 오류가 발생했습니다.');
  }
}

async function resetPasswordGet(req, res) {
  const { token } = req.params;
  const info = await resetSvc.validateToken(token).catch(() => null);
  return res.render('auth/reset-password', {
    title: '비밀번호 재설정', user: null,
    csrfToken: info ? csrf.generate(req) : null,
    token: info ? token : null, valid: !!info, done: false, error: null,
  });
}

async function resetPasswordPost(req, res) {
  const { token } = req.params;

  const renderInvalid = () => res.render('auth/reset-password', {
    title: '비밀번호 재설정', user: null, csrfToken: null,
    token: null, valid: false, done: false, error: null,
  });
  const renderForm = (error) => res.render('auth/reset-password', {
    title: '비밀번호 재설정', user: null, csrfToken: csrf.generate(req),
    token, valid: true, done: false, error,
  });

  try {
    const info = await resetSvc.validateToken(token);
    if (!info) return renderInvalid();

    const { password, confirmPassword } = req.body;
    if (!password || !confirmPassword) return renderForm('비밀번호를 입력해주세요.');
    if (password !== confirmPassword) return renderForm('비밀번호가 일치하지 않습니다.');

    const policy = validatePassword(password);
    if (!policy.valid) return renderForm(policy.reason);

    const curUser = await db.query('SELECT password_hash FROM users WHERE id = $1', [info.user_id]);
    if (curUser.rowCount > 0) {
      const same = await bcrypt.compare(password, curUser.rows[0].password_hash);
      if (same) return renderForm('현재 비밀번호와 동일한 비밀번호로 변경할 수 없습니다.');
    }

    const newHash = await bcrypt.hash(password, BCRYPT_ROUNDS);
    await resetSvc.consumeToken(token, newHash);

    audit.log('password_reset', {
      userId: info.user_id, username: info.username, req,
      targetType: 'user', targetId: info.user_id,
      detail: { method: 'reset_token' },
    });

    return res.render('auth/reset-password', {
      title: '비밀번호 재설정', user: null, csrfToken: null,
      token: null, valid: true, done: true, error: null,
    });
  } catch (err) {
    if (err.message === 'INVALID_TOKEN') return renderInvalid();
    console.error('[AUTH] resetPassword:', err.message);
    return renderForm('서버 오류가 발생했습니다.');
  }
}

// ============================================================
// GET /auth/check-username?username=xxx  — 아이디 중복 확인 API
// 회원가입 폼 실시간 중복 체크용 (인증 불필요, 결과만 JSON)
// ============================================================
async function checkUsername(req, res) {
  const username = (req.query.username || '').trim();
  if (!username || username.length < 5 || username.length > 32) {
    return res.json({ available: false });
  }
  try {
    const r = await db.query('SELECT id FROM users WHERE username = $1 LIMIT 1', [username]);
    return res.json({ available: r.rowCount === 0 });
  } catch {
    return res.json({ available: false });
  }
}

// ============================================================
// GET /auth/check-nickname?nickname=xxx  — 닉네임 중복 확인 API
// ============================================================
async function checkNickname(req, res) {
  const nickname = (req.query.nickname || '').trim();
  if (!nickname || nickname.length < 2 || nickname.length > 20) {
    return res.json({ available: false });
  }
  try {
    const r = await db.query(
      'SELECT id FROM users WHERE lower(nickname) = lower($1) LIMIT 1',
      [nickname]
    );
    return res.json({ available: r.rowCount === 0 });
  } catch {
    return res.json({ available: false });
  }
}

module.exports = {
  registerGet, registerPost,
  recoveryCodeGet,
  loginGet, loginPost,
  logout,
  findUsernameGet, findUsernamePost,
  recoveryGet, recoveryPost,
  recoveryResetGet, recoveryResetPost,
  resetPasswordGet, resetPasswordPost,
  checkUsername, checkNickname,
};
