'use strict';

const express = require('express');
const router  = express.Router();
const { isAuthenticated } = require('../middleware/auth');
const ctrl    = require('../controllers/scoreboardController');

// GET /scoreboard        — 로그인 필수
router.get('/',     isAuthenticated, ctrl.page);

// GET /scoreboard/data   — Chart.js 타임라인 데이터 (로그인 필수)
router.get('/data', isAuthenticated, ctrl.data);

module.exports = router;
