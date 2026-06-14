'use strict';

const path    = require('path');
const fs      = require('fs');
const express = require('express');
const router  = express.Router();

const ctrl   = require('../controllers/writeupController');
const { isAuthenticated } = require('../middleware/auth');
const { writeupUpload, UPLOAD_DIR } = require('../middleware/upload');
const { uploadLimiter, downloadLimiter } = require('../middleware/rateLimiters');
const csrf   = require('../utils/csrf');

// ── 모든 라이트업 라우트: 로그인 필수 ────────────────────────
router.use(isAuthenticated);

// 목록
router.get('/', ctrl.list);

// 작성 폼
router.get('/new', ctrl.newForm);

// 생성 (첨부파일 최대 10개)
router.post(
  '/',
  uploadLimiter,
  (req, res, next) => {
    writeupUpload.array('attachments', 10)(req, res, (err) => {
      if (err) {
        req.multerError = err.code === 'LIMIT_FILE_SIZE'
          ? `파일 크기가 너무 큽니다. (각 최대 ${process.env.WRITEUP_MAX_SIZE_MB || 300}MB)`
          : err.code === 'LIMIT_FILE_COUNT'
          ? '파일은 최대 10개까지 첨부할 수 있습니다.'
          : err.message;
        return next();
      }
      if (!csrf.verify(req)) {
        for (const f of (req.files || [])) fs.unlink(path.join(UPLOAD_DIR, f.filename), () => {});
        return res.status(403).render('error', {
          code:    403,
          message: '보안 토큰이 유효하지 않습니다. 페이지를 새로고침 후 다시 시도해주세요.',
          user:    req.session?.user || null,
        });
      }
      next();
    });
  },
  ctrl.create
);

// 상세 보기 — /writeups/new 보다 아래 있어야 숫자 ID와 충돌 없음
router.get('/:id', ctrl.show);

// 편집 폼
router.get('/:id/edit', ctrl.editForm);

// 수정 처리 (첨부파일 최대 10개 추가)
router.post(
  '/:id/edit',
  uploadLimiter,
  (req, res, next) => {
    writeupUpload.array('attachments', 10)(req, res, (err) => {
      if (err) {
        req.multerError = err.code === 'LIMIT_FILE_SIZE'
          ? `파일 크기가 너무 큽니다. (각 최대 ${process.env.WRITEUP_MAX_SIZE_MB || 300}MB)`
          : err.code === 'LIMIT_FILE_COUNT'
          ? '파일은 최대 10개까지 첨부할 수 있습니다.'
          : err.message;
        return next();
      }
      if (!csrf.verify(req)) {
        for (const f of (req.files || [])) fs.unlink(path.join(UPLOAD_DIR, f.filename), () => {});
        return res.status(403).render('error', {
          code:    403,
          message: '보안 토큰이 유효하지 않습니다. 페이지를 새로고침 후 다시 시도해주세요.',
          user:    req.session?.user || null,
        });
      }
      next();
    });
  },
  ctrl.edit
);

// 삭제
router.post('/:id/delete', csrf.middleware, ctrl.destroy);

// 첨부파일 다운로드
router.get('/:id/files/:fid/download', downloadLimiter, ctrl.downloadFile);

module.exports = router;
