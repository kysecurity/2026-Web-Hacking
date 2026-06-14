'use strict';

/**
 * 세션 기반 동기화 CSRF 토큰 (Synchronizer Token Pattern)
 *
 * 적용 범위: 민감한 POST 폼 (비밀번호 변경/재설정, 아이디 찾기)
 * 기존 라우트(로그인, 회원가입)는 sameSite:lax 세션 쿠키가 기본 방어를 담당.
 *
 * 사용법:
 *   GET 핸들러:  const csrfToken = csrf.generate(req);  → 뷰에 전달
 *   POST 핸들러: 미들웨어로 csrf.middleware 삽입  →  자동 검증
 *   EJS 폼:     <input type="hidden" name="_csrf" value="<%= csrfToken %>">
 */

const crypto = require('crypto');

const SESSION_KEY = 'csrfToken';

/** GET 요청 시 토큰 생성/재사용 */
function generate(req) {
  if (!req.session[SESSION_KEY]) {
    req.session[SESSION_KEY] = crypto.randomBytes(24).toString('hex');
  }
  return req.session[SESSION_KEY];
}

/** POST 요청 시 토큰 검증 */
function verify(req) {
  const sessionToken = req.session?.[SESSION_KEY];
  const bodyToken    = req.body?._csrf;
  if (!sessionToken || !bodyToken) return false;
  // 길이 다르면 timingSafeEqual 예외 방지
  if (sessionToken.length !== bodyToken.length) return false;
  try {
    return crypto.timingSafeEqual(
      Buffer.from(sessionToken, 'utf8'),
      Buffer.from(bodyToken,    'utf8')
    );
  } catch {
    return false;
  }
}

/** POST 라우트에 삽입하는 CSRF 검증 미들웨어 */
function middleware(req, res, next) {
  if (req.method !== 'POST') return next();
  if (!verify(req)) {
    return res.status(403).render('error', {
      code:    403,
      message: '보안 토큰이 유효하지 않습니다. 페이지를 새로고침 후 다시 시도해주세요.',
      user:    req.session?.user || null,
    });
  }
  next();
}

module.exports = { generate, verify, middleware };
