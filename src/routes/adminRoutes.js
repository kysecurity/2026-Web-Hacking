'use strict';

const express = require('express');
const router  = express.Router();
const { isAdmin } = require('../middleware/auth');
const csrf    = require('../utils/csrf');
const ctrl    = require('../controllers/adminController');

// 이 라우터의 모든 경로에 isAdmin 적용
router.use(isAdmin);

// ── 사용자 관리 ───────────────────────────────────────────────
router.get('/users',                          ctrl.userList);
router.post('/users/:id(\\d+)/ban',           csrf.middleware, ctrl.banUser);
router.post('/users/:id(\\d+)/unban',         csrf.middleware, ctrl.unbanUser);
router.post('/users/:id(\\d+)/role',          csrf.middleware, ctrl.changeRole);
router.post('/users/:id(\\d+)/reset-password', csrf.middleware, ctrl.forcePasswordReset);

// ── 감사 로그 ─────────────────────────────────────────────────
router.get('/audit', ctrl.auditLogList);

// ── CTF 설정 ──────────────────────────────────────────────────
router.get('/settings',                      ctrl.settingsPage);
router.post('/settings/start',               csrf.middleware, ctrl.startCtf);
router.post('/settings/end',                 csrf.middleware, ctrl.endCtf);
router.post('/settings/reset',               csrf.middleware, ctrl.resetCtf);
router.post('/settings/purge-submissions',   csrf.middleware, ctrl.purgeSubmissions);
router.post('/settings/reset-scores',        csrf.middleware, ctrl.resetScores);
router.post('/settings/purge-teams',         csrf.middleware, ctrl.purgeTeams);

module.exports = router;
