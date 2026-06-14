'use strict';

const crypto  = require('crypto');
const bcrypt  = require('bcryptjs');
const db      = require('../config/db');
const audit   = require('../services/auditLogger');
const { validatePassword } = require('../utils/passwordPolicy');
const csrf    = require('../utils/csrf');

const BCRYPT_ROUNDS  = parseInt(process.env.BCRYPT_ROUNDS, 10) || 12;
const NICKNAME_RE    = /^[A-Za-z0-9가-힣_\- ]{2,20}$/;
const RESERVED_NICKS = new Set([
  'admin', 'administrator', '관리자', '운영진', 'operator', 'system',
  'ctf', 'moderator', 'root', 'superuser', 'staff', 'support', 'help',
]);

// 복구코드 생성 (authController 와 동일 로직)
function generateRecoveryCode() {
  const raw = crypto.randomBytes(10).toString('base64url').toUpperCase()
    .slice(0, 16).replace(/[^A-Z0-9]/g, '0').padEnd(16, '0');
  return `${raw.slice(0, 4)}-${raw.slice(4, 8)}-${raw.slice(8, 12)}-${raw.slice(12, 16)}`;
}
function normalizeCode(code) {
  return (code || '').replace(/-/g, '').toUpperCase().trim();
}

// ── 공통 마이페이지 렌더 헬퍼 ────────────────────────────────
// 모든 폼 핸들러가 공유 — DB 재조회 후 상태 덮어쓰기 방식
async function renderMypage(req, res, statusCode, overrides = {}) {
  const { id } = req.session.user;
  let profile;
  try {
    const r = await db.query(
      `SELECT id, username, nickname, email, role, affiliation, country, score, created_at,
              phone_number,
              (recovery_code_hash IS NOT NULL) AS has_recovery_code,
              recovery_code_issued_at
       FROM users WHERE id = $1`,
      [id]
    );
    if (!r.rowCount) {
      req.session.destroy(() => {});
      return res.redirect('/auth/login');
    }
    profile = r.rows[0];
  } catch (err) {
    console.error('[MYPAGE] renderMypage DB error:', err.message);
    return res.status(500).render('error', {
      code: 500, message: '서버 오류가 발생했습니다.', user: req.session.user,
    });
  }

  return res.status(statusCode).render('mypage/index', {
    title:          '마이페이지',
    user:           req.session.user,
    profile,
    csrfToken:      csrf.generate(req),
    pwSuccess:      false,
    profileSuccess: false,
    nickSuccess:    false,
    pwError:        null,
    profileError:   null,
    nickError:      null,
    rcError:        null,
    ...overrides,
  });
}

// ────────────────────────────────────────────────────────────
// GET /mypage
// ────────────────────────────────────────────────────────────
async function mypageGet(req, res) {
  try {
    let rcError = null;
    if (req.query.rcerr === 'pw')  rcError = '현재 비밀번호가 올바르지 않습니다.';
    else if (req.query.rcerr === '1') rcError = '복구코드 재발급 중 오류가 발생했습니다.';

    return await renderMypage(req, res, 200, {
      pwSuccess:      req.query.pwok   === '1',
      profileSuccess: req.query.prok   === '1',
      nickSuccess:    req.query.nickok === '1',
      rcError,
    });
  } catch (err) {
    console.error('[MYPAGE] get:', err.message);
    return res.status(500).render('error', {
      code: 500, message: '서버 오류가 발생했습니다.', user: req.session.user,
    });
  }
}

// ────────────────────────────────────────────────────────────
// POST /mypage/password  — 비밀번호 변경
// ────────────────────────────────────────────────────────────
async function changePassword(req, res) {
  // 세션 재생성 후 복원을 위해 미리 캡처
  const { id, username, nickname, role, teamName } = req.session.user;

  try {
    const { currentPassword, newPassword, confirmPassword } = req.body;

    if (!currentPassword || !newPassword || !confirmPassword) {
      return await renderMypage(req, res, 400, { pwError: '모든 비밀번호 필드를 입력해주세요.' });
    }
    if (newPassword !== confirmPassword) {
      return await renderMypage(req, res, 400, { pwError: '새 비밀번호와 확인 비밀번호가 일치하지 않습니다.' });
    }

    const policy = validatePassword(newPassword);
    if (!policy.valid) return await renderMypage(req, res, 400, { pwError: policy.reason });

    const r = await db.query('SELECT password_hash FROM users WHERE id = $1', [id]);
    if (!r.rowCount) return await renderMypage(req, res, 400, { pwError: '사용자 정보를 찾을 수 없습니다.' });

    const match = await bcrypt.compare(currentPassword, r.rows[0].password_hash);
    if (!match) return await renderMypage(req, res, 400, { pwError: '현재 비밀번호가 올바르지 않습니다.' });

    const same = await bcrypt.compare(newPassword, r.rows[0].password_hash);
    if (same) return await renderMypage(req, res, 400, { pwError: '현재 비밀번호와 동일한 비밀번호로 변경할 수 없습니다.' });

    const newHash = await bcrypt.hash(newPassword, BCRYPT_ROUNDS);
    await db.query('UPDATE users SET password_hash = $1, updated_at = NOW() WHERE id = $2', [newHash, id]);

    audit.log('password_change', {
      userId: id, username, req,
      targetType: 'user', targetId: id,
      detail: { method: 'mypage' },
    });

    // 비밀번호 변경 후 세션 재생성 (세션 고정 방지)
    req.session.regenerate((err) => {
      if (err) {
        console.error('[MYPAGE] 세션 재생성 오류:', err);
        return res.redirect('/mypage?pwok=1');
      }
      req.session.user = {
        id,
        username,
        nickname:  nickname  || null,
        role:      role      || 'player',
        is_banned: false,
        teamName:  teamName  || null,
      };
      req.session.save(() => res.redirect('/mypage?pwok=1'));
    });
  } catch (err) {
    console.error('[MYPAGE] changePassword:', err.message);
    return await renderMypage(req, res, 500, { pwError: '서버 오류가 발생했습니다.' });
  }
}

// 전화번호 정규화: 숫자와 + 만 남김
function normalizePhone(raw) {
  return (raw || '').replace(/[^\d+]/g, '').slice(0, 20);
}

// ────────────────────────────────────────────────────────────
// POST /mypage/profile  — 프로필 수정 (소속, 국가, 전화번호)
// ────────────────────────────────────────────────────────────
async function updateProfile(req, res) {
  const { id, username } = req.session.user;

  try {
    const affiliation = (req.body.affiliation || '').trim().slice(0, 100);
    const country     = (req.body.country     || '').trim().slice(0, 60);
    const phoneRaw    = (req.body.phone_number || '').trim();

    // 전화번호 유효성: 입력된 경우 최소 7자리 숫자 필요
    let phone = null;
    if (phoneRaw) {
      const normalized = normalizePhone(phoneRaw);
      const digitsOnly = normalized.replace(/\D/g, '');
      if (digitsOnly.length < 7) {
        return await renderMypage(req, res, 400, {
          profileError: '전화번호 형식이 올바르지 않습니다. (최소 7자리 숫자)',
        });
      }
      phone = phoneRaw.trim().slice(0, 20); // 원본 형식 유지 (하이픈 포함)
    }

    await db.query(
      'UPDATE users SET affiliation = $1, country = $2, phone_number = $3, updated_at = NOW() WHERE id = $4',
      [affiliation || null, country || null, phone, id]
    );

    audit.log('profile_update', {
      userId: id, username, req,
      targetType: 'user', targetId: id,
      detail: { affiliation, country, phone_changed: !!phone },
    });

    return res.redirect('/mypage?prok=1');
  } catch (err) {
    console.error('[MYPAGE] updateProfile:', err.message);
    return await renderMypage(req, res, 500, { profileError: '서버 오류가 발생했습니다.' });
  }
}

// ────────────────────────────────────────────────────────────
// POST /mypage/nickname  — 닉네임 변경
// ────────────────────────────────────────────────────────────
async function changeNickname(req, res) {
  const { id, username } = req.session.user;

  try {
    const nickname = (req.body.nickname || '').trim();

    if (!NICKNAME_RE.test(nickname)) {
      return await renderMypage(req, res, 400, {
        nickError: '닉네임은 2~20자, 한글/영문/숫자/_/-/띄어쓰기 만 사용 가능합니다.',
      });
    }
    // 연속 공백 방지
    if (/\s{2,}/.test(nickname)) {
      return await renderMypage(req, res, 400, { nickError: '닉네임에 연속 공백을 사용할 수 없습니다.' });
    }
    if (RESERVED_NICKS.has(nickname.toLowerCase().trim())) {
      return await renderMypage(req, res, 400, { nickError: '사용할 수 없는 닉네임입니다.' });
    }

    // 현재 닉네임과 동일 여부 + 타 사용자 중복 — 한 쿼리로 처리
    const dupCheck = await db.query(
      `SELECT id FROM users WHERE lower(nickname) = lower($1) LIMIT 1`,
      [nickname]
    );
    if (dupCheck.rowCount > 0 && dupCheck.rows[0].id !== id) {
      return await renderMypage(req, res, 400, { nickError: '이미 사용 중인 닉네임입니다.' });
    }
    if (dupCheck.rowCount > 0 && dupCheck.rows[0].id === id) {
      return await renderMypage(req, res, 400, { nickError: '현재 닉네임과 동일합니다.' });
    }

    await db.query(
      'UPDATE users SET nickname = $1, updated_at = NOW() WHERE id = $2',
      [nickname, id]
    );

    // 세션 닉네임 갱신
    req.session.user.nickname = nickname;

    audit.log('profile_update', {
      userId: id, username, req,
      targetType: 'user', targetId: id,
      detail: { field: 'nickname' },
    });

    return res.redirect('/mypage?nickok=1');
  } catch (err) {
    if (err.code === '23505') {
      return await renderMypage(req, res, 400, { nickError: '이미 사용 중인 닉네임입니다.' });
    }
    console.error('[MYPAGE] changeNickname:', err.message);
    return await renderMypage(req, res, 500, { nickError: '서버 오류가 발생했습니다.' });
  }
}

// ────────────────────────────────────────────────────────────
// POST /mypage/recovery-code  — 복구코드 재발급
// 현재 비밀번호 확인 필수 / 기존 코드 즉시 무효화 / 1회 표시
// ────────────────────────────────────────────────────────────
async function regenRecoveryCode(req, res) {
  const { id, username } = req.session.user;

  try {
    const { currentPassword } = req.body;

    if (!currentPassword) {
      return await renderMypage(req, res, 400, { rcError: '현재 비밀번호를 입력해주세요.' });
    }

    const r = await db.query(
      'SELECT password_hash FROM users WHERE id = $1 AND is_banned = FALSE LIMIT 1',
      [id]
    );
    if (!r.rowCount) {
      req.session.destroy(() => {});
      return res.redirect('/auth/login');
    }

    const match = await bcrypt.compare(currentPassword, r.rows[0].password_hash);
    if (!match) {
      return await renderMypage(req, res, 400, { rcError: '현재 비밀번호가 올바르지 않습니다.' });
    }

    // 새 복구코드 생성 및 기존 코드 교체
    const plainCode = generateRecoveryCode();
    const codeNorm  = normalizeCode(plainCode);
    const codeHash  = await bcrypt.hash(codeNorm, BCRYPT_ROUNDS);

    await db.query(
      `UPDATE users
         SET recovery_code_hash = $1, recovery_code_issued_at = NOW(), updated_at = NOW()
       WHERE id = $2`,
      [codeHash, id]
    );

    audit.log('profile_update', {
      userId: id, username, req,
      targetType: 'user', targetId: id,
      detail: { field: 'recovery_code_regenerated' },
    });

    // 1회 표시를 위해 세션에 저장 → 기존 recovery-code 뷰 재사용
    req.session.recoveryCode = plainCode;
    return res.redirect('/auth/recovery-code');
  } catch (err) {
    console.error('[MYPAGE] regenRecoveryCode:', err.message);
    return await renderMypage(req, res, 500, { rcError: '서버 오류가 발생했습니다.' });
  }
}

module.exports = {
  mypageGet,
  changePassword,
  updateProfile,
  changeNickname,
  regenRecoveryCode,
};
