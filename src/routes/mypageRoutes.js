'use strict';

const express = require('express');
const router  = express.Router();
const { isAuthenticated } = require('../middleware/auth');
const { changePasswordLimiter, regenCodeLimiter } = require('../middleware/rateLimiters');
const csrf = require('../utils/csrf');
const {
  mypageGet,
  changePassword,
  updateProfile,
  changeNickname,
  regenRecoveryCode,
} = require('../controllers/mypageController');

// 모든 마이페이지 라우트: 로그인 필수
router.use(isAuthenticated);

// 마이페이지 메인
router.get('/', mypageGet);

// 비밀번호 변경 (rate limit + CSRF)
router.post('/password', changePasswordLimiter, csrf.middleware, changePassword);

// 프로필 수정 (소속/국가)
router.post('/profile', csrf.middleware, updateProfile);

// 닉네임 변경
router.post('/nickname', csrf.middleware, changeNickname);

// 복구코드 재발급 (rate limit + CSRF + 현재 비밀번호 확인)
router.post('/recovery-code', regenCodeLimiter, csrf.middleware, regenRecoveryCode);

module.exports = router;
