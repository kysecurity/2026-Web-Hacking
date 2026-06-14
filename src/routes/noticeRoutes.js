'use strict';

const express = require('express');
const router  = express.Router();
const { body } = require('express-validator');
const { isAuthenticated, isOperator } = require('../middleware/auth');
const csrf = require('../utils/csrf');
const ctrl = require('../controllers/noticeController');

const noticeValidation = [
  body('title')
    .trim().notEmpty().withMessage('제목을 입력해주세요.')
    .isLength({ max: 256 }).withMessage('제목은 256자 이내여야 합니다.'),
  body('content')
    .trim().notEmpty().withMessage('내용을 입력해주세요.'),
];

// 로그인 필수
router.get('/',               isAuthenticated, ctrl.list);
router.get('/:id(\\d+)',      isAuthenticated, ctrl.show);

// Operator writes
router.get('/new',                    isOperator, ctrl.newForm);
router.post('/',                      isOperator, csrf.middleware, noticeValidation, ctrl.create);
router.get('/:id(\\d+)/edit',         isOperator, ctrl.editForm);
router.post('/:id(\\d+)',             isOperator, csrf.middleware, noticeValidation, ctrl.update);
router.post('/:id(\\d+)/delete',      isOperator, csrf.middleware, ctrl.destroy);

module.exports = router;
