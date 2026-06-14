'use strict';

const { validationResult } = require('express-validator');
const db    = require('../config/db');
const audit = require('../services/auditLogger');
const csrf  = require('../utils/csrf');

// ── 공통 에러 렌더 헬퍼 ────────────────────────────────────
function renderErr(res, code, msg, user) {
  return res.status(code).render('error', { code, message: msg, user: user || null });
}

// ── GET /notices ───────────────────────────────────────────
async function list(req, res) {
  try {
    const result = await db.query(
      `SELECT n.id, n.title, n.is_pinned, n.created_at,
              COALESCE(u.nickname, u.username, '(삭제된 계정)') AS author
       FROM   notices n
       LEFT JOIN users u ON n.author_id = u.id
       ORDER  BY n.is_pinned DESC, n.created_at DESC`,
      []
    );
    return res.render('notices/index', {
      title:     '공지사항',
      user:      req.session.user || null,
      notices:   result.rows,
      csrfToken: csrf.generate(req),
    });
  } catch (err) {
    console.error('[NOTICE] list:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ── GET /notices/new ──────────────────────────────────────
function newForm(req, res) {
  return res.render('notices/form', {
    title:     '공지사항 작성',
    user:      req.session.user,
    notice:    null,
    error:     null,
    csrfToken: csrf.generate(req),
  });
}

// ── POST /notices ─────────────────────────────────────────
async function create(req, res) {
  const errors = validationResult(req);
  if (!errors.isEmpty()) {
    return res.status(400).render('notices/form', {
      title:     '공지사항 작성',
      user:      req.session.user,
      notice:    req.body,
      error:     errors.array()[0].msg,
      csrfToken: csrf.generate(req),
    });
  }
  const { title, content, is_pinned } = req.body;
  try {
    const r = await db.query(
      `INSERT INTO notices (title, content, author_id, is_pinned)
       VALUES ($1, $2, $3, $4) RETURNING id`,
      [title.trim(), content.trim(), req.session.user.id, is_pinned === 'on']
    );
    audit.log('notice_create', {
      userId: req.session.user.id, username: req.session.user.username, req,
      targetType: 'notice', targetId: r.rows[0].id,
      detail: { title: title.trim() },
    });
    return res.redirect('/notices/' + r.rows[0].id);
  } catch (err) {
    console.error('[NOTICE] create:', err.message);
    return res.status(500).render('notices/form', {
      title:     '공지사항 작성',
      user:      req.session.user,
      notice:    req.body,
      error:     '서버 오류가 발생했습니다.',
      csrfToken: csrf.generate(req),
    });
  }
}

// ── GET /notices/:id ──────────────────────────────────────
async function show(req, res) {
  const id = parseInt(req.params.id, 10);
  if (!id) return renderErr(res, 404, '찾을 수 없습니다.', req.session.user);
  try {
    const r = await db.query(
      `SELECT n.*, COALESCE(u.nickname, u.username, '(삭제된 계정)') AS author
       FROM notices n LEFT JOIN users u ON n.author_id = u.id
       WHERE n.id = $1`,
      [id]
    );
    if (!r.rowCount) return renderErr(res, 404, '공지사항을 찾을 수 없습니다.', req.session.user);
    return res.render('notices/show', {
      title:     r.rows[0].title,
      user:      req.session.user || null,
      notice:    r.rows[0],
      csrfToken: csrf.generate(req),
    });
  } catch (err) {
    console.error('[NOTICE] show:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ── GET /notices/:id/edit ─────────────────────────────────
async function editForm(req, res) {
  const id = parseInt(req.params.id, 10);
  if (!id) return renderErr(res, 404, '찾을 수 없습니다.', req.session.user);
  try {
    const r = await db.query('SELECT * FROM notices WHERE id = $1', [id]);
    if (!r.rowCount) return renderErr(res, 404, '공지사항을 찾을 수 없습니다.', req.session.user);
    return res.render('notices/form', {
      title:     '공지사항 수정',
      user:      req.session.user,
      notice:    r.rows[0],
      error:     null,
      csrfToken: csrf.generate(req),
    });
  } catch (err) {
    console.error('[NOTICE] editForm:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ── POST /notices/:id ─────────────────────────────────────
async function update(req, res) {
  const id = parseInt(req.params.id, 10);
  if (!id) return renderErr(res, 404, '찾을 수 없습니다.', req.session.user);
  const errors = validationResult(req);
  if (!errors.isEmpty()) {
    return res.status(400).render('notices/form', {
      title:     '공지사항 수정',
      user:      req.session.user,
      notice:    { ...req.body, id },
      error:     errors.array()[0].msg,
      csrfToken: csrf.generate(req),
    });
  }
  const { title, content, is_pinned } = req.body;
  try {
    const r = await db.query(
      `UPDATE notices SET title=$1, content=$2, is_pinned=$3 WHERE id=$4 RETURNING id`,
      [title.trim(), content.trim(), is_pinned === 'on', id]
    );
    if (!r.rowCount) return renderErr(res, 404, '찾을 수 없습니다.', req.session.user);
    audit.log('notice_update', {
      userId: req.session.user.id, username: req.session.user.username, req,
      targetType: 'notice', targetId: id,
      detail: { title: title.trim() },
    });
    return res.redirect('/notices/' + id);
  } catch (err) {
    console.error('[NOTICE] update:', err.message);
    return res.status(500).render('notices/form', {
      title:     '공지사항 수정',
      user:      req.session.user,
      notice:    { ...req.body, id },
      error:     '서버 오류가 발생했습니다.',
      csrfToken: csrf.generate(req),
    });
  }
}

// ── POST /notices/:id/delete ──────────────────────────────
async function destroy(req, res) {
  const id = parseInt(req.params.id, 10);
  if (!id) return renderErr(res, 404, '찾을 수 없습니다.', req.session.user);
  try {
    const r = await db.query('DELETE FROM notices WHERE id = $1 RETURNING title', [id]);
    audit.log('notice_delete', {
      userId: req.session.user.id, username: req.session.user.username, req,
      targetType: 'notice', targetId: id,
      detail: { title: r.rows[0]?.title },
    });
    return res.redirect('/notices');
  } catch (err) {
    console.error('[NOTICE] destroy:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

module.exports = { list, newForm, create, show, editForm, update, destroy };
