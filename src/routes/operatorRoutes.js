'use strict';

const fs       = require('fs');
const express  = require('express');
const router   = express.Router();
const { body } = require('express-validator');
const multer   = require('multer');
const { isOperator }    = require('../middleware/auth');
const { upload }        = require('../middleware/upload');
const { uploadLimiter } = require('../middleware/rateLimiters');
const csrf     = require('../utils/csrf');
const ctrl     = require('../controllers/challengeController');
const fileCtrl = require('../controllers/fileController');

// 이 라우터의 모든 경로에 isOperator 적용
router.use(isOperator);

const challengeValidation = [
  body('title')
    .trim().notEmpty().withMessage('제목을 입력해주세요.')
    .isLength({ max: 256 }).withMessage('제목은 256자 이내여야 합니다.'),
  body('description')
    .trim().notEmpty().withMessage('문제 설명을 입력해주세요.'),
  body('category')
    .trim().notEmpty().withMessage('카테고리를 입력해주세요.')
    .isLength({ max: 64 }).withMessage('카테고리는 64자 이내여야 합니다.')
    .matches(/^[a-z0-9_-]+$/i).withMessage('카테고리는 영문/숫자/-/_ 만 허용됩니다.'),
  body('points')
    .isInt({ min: 0, max: 10000 }).withMessage('점수는 0~10000 사이의 정수여야 합니다.'),
  body('flag')
    .trim().notEmpty().withMessage('플래그를 입력해주세요.')
    .isLength({ max: 1024 }).withMessage('플래그는 1024자 이내여야 합니다.'),
  body('min_points')
    .optional({ checkFalsy: true })
    .isInt({ min: 0, max: 10000 }).withMessage('최소 점수는 0~10000 사이의 정수여야 합니다.'),
  body('decay_per_minute')
    .optional({ checkFalsy: true })
    .isFloat({ min: 0, max: 10000 }).withMessage('분당 감소량은 0 이상이어야 합니다.'),
  body('release_at')
    .optional({ checkFalsy: true })
    .isISO8601().withMessage('공개 시각 형식이 올바르지 않습니다.'),
];

router.get('/',                         (req, res) => res.redirect('/operator/challenges'));
router.get('/challenges',               ctrl.operatorList);
// 주의: /new 는 /:id(\\d+) 보다 먼저 선언해야 충돌 없음
router.get('/challenges/new',           ctrl.newForm);
router.post('/challenges',              csrf.middleware, challengeValidation, ctrl.create);
router.get('/challenges/:id(\\d+)/edit', ctrl.editForm);
router.post('/challenges/:id(\\d+)',    csrf.middleware, challengeValidation, ctrl.update);
router.post('/challenges/:id(\\d+)/delete', csrf.middleware, ctrl.destroy);

// ── 파일 관리 ──────────────────────────────────────────────────
router.get('/challenges/:id(\\d+)/files', fileCtrl.fileListPage);

// multer 에러를 사용자 친화적으로 처리하는 래퍼
// uploadLimiter: 운영진 userId 기반 20/10min (NAT 무관, 계정 단위 추적)
router.post('/challenges/:id(\\d+)/files', uploadLimiter,
  (req, res, next) => {
    upload.single('attachment')(req, res, async (err) => {
      const redirectBase = `/operator/challenges/${req.params.id}/files`;
      if (err instanceof multer.MulterError) {
        const msg = err.code === 'LIMIT_FILE_SIZE'
          ? `파일 크기가 너무 큽니다. (최대 ${process.env.UPLOAD_MAX_SIZE_MB || 10}MB)`
          : err.message;
        return res.redirect(`${redirectBase}?error=${encodeURIComponent(msg)}`);
      }
      if (err) {
        return res.redirect(`${redirectBase}?error=${encodeURIComponent(err.message)}`);
      }
      // CSRF 검증 (multer 이후 — req.body._csrf 파싱 완료 시점)
      if (!csrf.verify(req)) {
        if (req.file) await fs.promises.unlink(req.file.path).catch(() => {});
        return res.status(403).render('error', {
          code:    403,
          message: '보안 토큰이 유효하지 않습니다. 페이지를 새로고침 후 다시 시도해주세요.',
          user:    req.session?.user || null,
        });
      }
      next();
    });
  },
  fileCtrl.uploadFile,
);

router.post('/challenges/:id(\\d+)/files/:fileId(\\d+)/delete', csrf.middleware, fileCtrl.deleteFile);

module.exports = router;
