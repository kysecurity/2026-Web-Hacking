'use strict';

const express = require('express');
const router  = express.Router();
const { isAuthenticated } = require('../middleware/auth');
const ctrl = require('../controllers/submissionController');

router.get('/', isAuthenticated, ctrl.history);

module.exports = router;
