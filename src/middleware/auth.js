'use strict';

/**
 * isAuthenticated
 * 로그인된 사용자만 통과. 미인증 시 로그인 페이지로 리다이렉트.
 */
function isAuthenticated(req, res, next) {
  if (req.session && req.session.user) {
    return next();
  }
  // AJAX 요청인 경우 JSON 응답
  if (req.xhr || req.headers.accept?.includes('application/json')) {
    return res.status(401).json({ error: '로그인이 필요합니다.' });
  }
  req.session.returnTo = req.originalUrl;
  return res.redirect('/auth/login');
}

/**
 * isGuest
 * 이미 로그인한 사용자는 인덱스로 리다이렉트 (로그인/회원가입 페이지 접근 방지).
 */
function isGuest(req, res, next) {
  if (req.session && req.session.user) {
    return res.redirect('/');
  }
  return next();
}

/**
 * isOperator
 * role 이 'operator' 또는 'admin' 인 사용자만 통과.
 */
function isOperator(req, res, next) {
  if (!req.session || !req.session.user) {
    if (req.xhr || req.headers.accept?.includes('application/json')) {
      return res.status(401).json({ error: '로그인이 필요합니다.' });
    }
    return res.redirect('/auth/login');
  }
  const { role } = req.session.user;
  if (role === 'operator' || role === 'admin') {
    return next();
  }
  // 권한 없음 - 상세 이유 노출 금지
  if (req.xhr || req.headers.accept?.includes('application/json')) {
    return res.status(403).json({ error: '접근 권한이 없습니다.' });
  }
  return res.status(403).render('error', {
    code: 403,
    message: '접근 권한이 없습니다.',
    user: req.session.user || null,
  });
}

/**
 * isAdmin
 * role 이 'admin' 인 사용자만 통과.
 */
function isAdmin(req, res, next) {
  if (!req.session || !req.session.user) {
    if (req.xhr || req.headers.accept?.includes('application/json')) {
      return res.status(401).json({ error: '로그인이 필요합니다.' });
    }
    return res.redirect('/auth/login');
  }
  if (req.session.user.role === 'admin') {
    return next();
  }
  if (req.xhr || req.headers.accept?.includes('application/json')) {
    return res.status(403).json({ error: '접근 권한이 없습니다.' });
  }
  return res.status(403).render('error', {
    code: 403,
    message: '접근 권한이 없습니다.',
    user: req.session.user || null,
  });
}

/**
 * isBanned 차단 확인 (세션 최신화는 컨트롤러 레벨에서 처리)
 */
function isNotBanned(req, res, next) {
  if (req.session?.user?.is_banned) {
    req.session.destroy(() => {});
    if (req.xhr || req.headers.accept?.includes('application/json')) {
      return res.status(403).json({ error: '계정이 정지되었습니다.' });
    }
    return res.redirect('/auth/login?banned=1');
  }
  return next();
}

module.exports = { isAuthenticated, isGuest, isOperator, isAdmin, isNotBanned };
