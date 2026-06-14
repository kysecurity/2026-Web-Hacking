'use strict';

const express = require('express');
const router  = express.Router();
const { body } = require('express-validator');
const { isGuest, isAuthenticated } = require('../middleware/auth');
const {
  loginLimiter,
  registerLimiter,
  resetPasswordLimiter,
  findUsernameLimiter,
  recoveryCodeLimiter,
  recoveryResetLimiter,
} = require('../middleware/rateLimiters');
const csrf = require('../utils/csrf');
const {
  loginGet, loginPost,
  registerGet, registerPost,
  recoveryCodeGet,
  logout,
  findUsernameGet, findUsernamePost,
  recoveryGet, recoveryPost,
  recoveryResetGet, recoveryResetPost,
  resetPasswordGet, resetPasswordPost,
  checkUsername, checkNickname,
} = require('../controllers/authController');

// ── 회원가입 유효성 규칙 ──────────────────────────────────────
const registerValidation = [
  body('username')
    .notEmpty().withMessage('아이디를 입력해주세요.')
    .isLength({ min: 5, max: 32 }).withMessage('아이디는 5~32자여야 합니다.')
    .matches(/^[A-Za-z0-9_-]+$/).withMessage('아이디는 영문/숫자/_/- 만 사용 가능합니다.'),
  body('nickname')
    .notEmpty().withMessage('닉네임을 입력해주세요.')
    .isLength({ min: 2, max: 20 }).withMessage('닉네임은 2~20자여야 합니다.'),
  body('password')
    .notEmpty().withMessage('비밀번호를 입력해주세요.')
    .isLength({ min: 8, max: 64 }).withMessage('비밀번호는 8~64자여야 합니다.')
    .not().matches(/['"\\\<>`\s]/).withMessage("비밀번호에 사용할 수 없는 문자가 포함되어 있습니다."),
  body('confirmPassword').custom((val, { req }) => {
    if (val !== req.body.password) throw new Error('비밀번호가 일치하지 않습니다.');
    return true;
  }),
];

// ── 로그인 유효성 규칙 ────────────────────────────────────────
const loginValidation = [
  body('username')
    .notEmpty().withMessage('아이디를 입력해주세요.')
    .isLength({ max: 32 }).withMessage('아이디 형식이 올바르지 않습니다.')
    .not().matches(/\s/).withMessage('아이디에 공백을 사용할 수 없습니다.'),
  body('password')
    .notEmpty().withMessage('비밀번호를 입력해주세요.')
    .isLength({ max: 64 }).withMessage('비밀번호 형식이 올바르지 않습니다.'),
];

// ── 라우트 ───────────────────────────────────────────────────
router.get('/login',    isGuest, loginGet);
router.post('/login',   isGuest, loginLimiter, loginValidation, loginPost);

router.get('/register',  isGuest, registerGet);
router.post('/register', isGuest, registerLimiter, registerValidation, registerPost);

// ── 실시간 중복 확인 API ──────────────────────────────────────
router.get('/check-username', checkUsername);
router.get('/check-nickname', checkNickname);

// 복구코드 1회 표시 (회원가입 직후, 로그인 상태 필요)
router.get('/recovery-code', isAuthenticated, recoveryCodeGet);

router.post('/logout', logout);

// ── 아이디 찾기 (전화번호 기반) ──────────────────────────────
router.get('/find-username',  findUsernameGet);
router.post('/find-username', findUsernameLimiter, csrf.middleware, findUsernamePost);

// ── 복구코드로 비밀번호 재설정 (username + phone + recovery_code) ──
router.get('/recovery',  recoveryGet);
router.post('/recovery', recoveryCodeLimiter, csrf.middleware, recoveryPost);
router.get('/recovery/reset',  recoveryResetGet);
router.post('/recovery/reset', recoveryResetLimiter, csrf.middleware, recoveryResetPost);

// ── forgot-password → recovery 리다이렉트 (구 링크 호환) ─────
router.get('/forgot-password', (req, res) => res.redirect('/auth/recovery'));

// ── 어드민 강제 초기화용 reset-password (토큰 방식) ──────────
router.get('/reset-password/:token',  resetPasswordGet);
router.post('/reset-password/:token', resetPasswordLimiter, csrf.middleware, resetPasswordPost);

module.exports = router;
