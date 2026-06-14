'use strict';

const express    = require('express');
const router     = express.Router();
const { body }   = require('express-validator');
const { isAuthenticated } = require('../middleware/auth');
const { submitLimiter }   = require('../middleware/rateLimiters');
const challengeCtrl  = require('../controllers/challengeController');
const submissionCtrl = require('../controllers/submissionController');

const flagValidation = [
  body('flag')
    .trim().notEmpty().withMessage('플래그를 입력해주세요.')
    .isLength({ max: 512 }).withMessage('플래그가 너무 깁니다.'),
];

// 문제 목록 — 로그인 필수
router.get('/', isAuthenticated, challengeCtrl.list);

// 문제 상세 / 플래그 제출 — 로그인 필수
router.get('/:id(\\d+)',         isAuthenticated, challengeCtrl.show);

// submitLimiter: userId+challengeId 기반, 운영진/관리자는 면제 (rateLimiters.js 참고)
router.post('/:id(\\d+)/submit', isAuthenticated, submitLimiter, flagValidation, submissionCtrl.submit);

module.exports = router;
