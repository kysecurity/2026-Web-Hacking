'use strict';

const express = require('express');
const router  = express.Router();
const csrf    = require('../utils/csrf');
const { isAuthenticated } = require('../middleware/auth');
const ctrl    = require('../controllers/teamController');

router.use(isAuthenticated);

router.get('/',              ctrl.index);
router.post('/create',       csrf.middleware, ctrl.createTeam);
router.post('/join',         csrf.middleware, ctrl.joinTeam);
router.get('/manage',        ctrl.manageTeam);
router.post('/invite-code',  csrf.middleware, ctrl.generateInviteCodeAction);
router.post('/invite-code/:codeId(\\d+)/deactivate', csrf.middleware, ctrl.deactivateInviteCode);
router.post('/kick',         csrf.middleware, ctrl.kickMember);
router.post('/leave',        csrf.middleware, ctrl.leaveTeam);
router.post('/dissolve',     csrf.middleware, ctrl.dissolveTeam);

module.exports = router;
