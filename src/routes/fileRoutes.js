'use strict';

const express  = require('express');
const router   = express.Router();
const { isAuthenticated } = require('../middleware/auth');
const { downloadLimiter } = require('../middleware/rateLimiters');
const fileCtrl = require('../controllers/fileController');

// GET /files/:storedName/download
// downloadLimiter: userId 기반 60/10min — 다운로드 폭탄 방지
// 인증된 사용자만 접근 가능 (player: 공개 문제 파일만, operator/admin: 모두)
router.get('/:storedName/download', isAuthenticated, downloadLimiter, fileCtrl.download);

module.exports = router;
