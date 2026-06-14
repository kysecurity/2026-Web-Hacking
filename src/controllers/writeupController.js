'use strict';

const path       = require('path');
const fs         = require('fs');
const db         = require('../config/db');
const audit      = require('../services/auditLogger');
const metrics    = require('../services/metrics');
const { validateMagicBytes, sanitizeOriginalName, UPLOAD_DIR } = require('../middleware/upload');
const csrf       = require('../utils/csrf');

// ────────────────────────────────────────────────────────────
// 헬퍼
// ────────────────────────────────────────────────────────────

function renderErr(res, code, msg, user) {
  return res.status(code).render('error', { code, message: msg, user: user || null });
}

/** 세션 사용자가 해당 Write-up에 접근할 수 있는지 확인
 *  player: 본인 글만 / operator|admin: 전체 */
function canView(sessionUser, writeup) {
  if (sessionUser.role === 'operator' || sessionUser.role === 'admin') return true;
  return writeup.user_id === sessionUser.id;
}

/** 수정·삭제 권한: 본인 또는 admin */
function canEdit(sessionUser, writeup) {
  if (sessionUser.role === 'admin') return true;
  return writeup.user_id === sessionUser.id;
}

// ────────────────────────────────────────────────────────────
// GET /writeups  — 목록
// ────────────────────────────────────────────────────────────
async function list(req, res) {
  try {
    const { id: userId, role } = req.session.user;
    const isPrivileged = role === 'operator' || role === 'admin';

    // operator/admin: 전체 목록 / player: 본인 글만
    const q = isPrivileged
      ? `SELECT w.id, w.title, w.created_at, w.updated_at,
                COALESCE(u.nickname, u.username) AS author,
                c.title    AS challenge_title
         FROM writeups w
         JOIN users      u ON u.id = w.user_id
         LEFT JOIN challenges c ON c.id = w.challenge_id
         ORDER BY w.created_at DESC
         LIMIT 200`
      : `SELECT w.id, w.title, w.created_at, w.updated_at,
                COALESCE(u.nickname, u.username) AS author,
                c.title    AS challenge_title
         FROM writeups w
         JOIN users      u ON u.id = w.user_id
         LEFT JOIN challenges c ON c.id = w.challenge_id
         WHERE w.user_id = $1
         ORDER BY w.created_at DESC
         LIMIT 200`;

    const r = isPrivileged
      ? await db.query(q)
      : await db.query(q, [userId]);

    return res.render('writeups/index', {
      title:        'Write-up',
      user:         req.session.user,
      writeups:     r.rows,
      isPrivileged,
    });
  } catch (err) {
    console.error('[WRITEUP] list:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ────────────────────────────────────────────────────────────
// GET /writeups/new  — 작성 폼
// ────────────────────────────────────────────────────────────
async function newForm(req, res) {
  try {
    // 연결 가능한 문제 목록 (is_visible 여부 무관 — 본인이 푼 문제만 연결하도록)
    const solvedRows = await db.query(
      `SELECT DISTINCT c.id, c.title
       FROM submissions s
       JOIN challenges c ON c.id = s.challenge_id
       WHERE s.user_id = $1 AND s.is_correct = TRUE
       ORDER BY c.title ASC`,
      [req.session.user.id]
    );

    return res.render('writeups/form', {
      title:      'Write-up 작성',
      user:       req.session.user,
      writeup:    null,        // 신규 작성 → null
      challenges: solvedRows.rows,
      errors:     [],
      csrfToken:  csrf.generate(req),
    });
  } catch (err) {
    console.error('[WRITEUP] newForm:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ────────────────────────────────────────────────────────────
// POST /writeups  — 생성
// ────────────────────────────────────────────────────────────
// 업로드된 파일 전체 삭제 헬퍼
function cleanupFiles(files) {
  for (const f of (files || [])) {
    fs.unlink(path.join(UPLOAD_DIR, f.filename), () => {});
  }
}

async function create(req, res) {
  const userId = req.session.user.id;
  const uploadedFiles = req.files || [];

  try {
    // ── multer 에러 처리 ─────────────────────────────────────
    if (req.multerError) {
      cleanupFiles(uploadedFiles);
      const solved = await db.query(
        `SELECT DISTINCT c.id, c.title FROM submissions s JOIN challenges c ON c.id = s.challenge_id
         WHERE s.user_id = $1 AND s.is_correct = TRUE ORDER BY c.title`,
        [userId]
      );
      return res.status(400).render('writeups/form', {
        title: 'Write-up 작성', user: req.session.user,
        writeup: null, challenges: solved.rows,
        errors: [req.multerError],
        csrfToken: csrf.generate(req),
      });
    }

    const { title, content, challenge_id } = req.body;

    // ── 유효성 검사 ──────────────────────────────────────────
    const errors = [];
    if (!title || title.trim().length < 1)     errors.push('제목을 입력해 주세요.');
    if (title && title.trim().length > 200)    errors.push('제목은 200자 이내여야 합니다.');
    if (!content || content.trim().length < 1) errors.push('내용을 입력해 주세요.');

    if (errors.length > 0) {
      cleanupFiles(uploadedFiles);
      const solved = await db.query(
        `SELECT DISTINCT c.id, c.title FROM submissions s JOIN challenges c ON c.id = s.challenge_id
         WHERE s.user_id = $1 AND s.is_correct = TRUE ORDER BY c.title`,
        [userId]
      );
      return res.status(400).render('writeups/form', {
        title: 'Write-up 작성', user: req.session.user,
        writeup: null, challenges: solved.rows, errors,
        csrfToken: csrf.generate(req),
      });
    }

    // ── 파일 매직 바이트 검증 ────────────────────────────────
    const fileRows = [];
    for (const f of uploadedFiles) {
      const fp  = path.join(UPLOAD_DIR, f.filename);
      const ext = path.extname(f.originalname).toLowerCase();
      const magic = await validateMagicBytes(fp, ext);
      if (!magic.valid) {
        cleanupFiles(uploadedFiles);
        const solved = await db.query(
          `SELECT DISTINCT c.id, c.title FROM submissions s JOIN challenges c ON c.id = s.challenge_id
           WHERE s.user_id = $1 AND s.is_correct = TRUE ORDER BY c.title`,
          [userId]
        );
        return res.status(400).render('writeups/form', {
          title: 'Write-up 작성', user: req.session.user,
          writeup: null, challenges: solved.rows,
          errors: [`${f.originalname}: ${magic.reason}`],
          csrfToken: csrf.generate(req),
        });
      }
      fileRows.push({
        original_name: sanitizeOriginalName(f.originalname),
        stored_name:   f.filename,
        file_size:     f.size,
        mime_type:     f.mimetype,
      });
    }

    // ── challenge_id 소유권 확인 ──────────────────────────────
    let safeChallenge = null;
    if (challenge_id) {
      const cid = parseInt(challenge_id, 10);
      if (!isNaN(cid)) {
        const cr = await db.query(
          `SELECT 1 FROM submissions WHERE user_id = $1 AND challenge_id = $2 AND is_correct = TRUE LIMIT 1`,
          [userId, cid]
        );
        const { role } = req.session.user;
        if (cr.rowCount > 0 || role === 'operator' || role === 'admin') {
          safeChallenge = cid;
        }
      }
    }

    // ── 트랜잭션: writeup 삽입 + 파일 삽입 ──────────────────
    let newId;
    await db.withTransaction(async (client) => {
      const wr = await client.query(
        `INSERT INTO writeups (user_id, challenge_id, title, content)
         VALUES ($1, $2, $3, $4) RETURNING id`,
        [userId, safeChallenge, title.trim(), content.trim()]
      );
      newId = wr.rows[0].id;

      for (const fr of fileRows) {
        await client.query(
          `INSERT INTO writeup_files
             (writeup_id, original_name, stored_name, file_size, mime_type, uploaded_by)
           VALUES ($1, $2, $3, $4, $5, $6)`,
          [newId, fr.original_name, fr.stored_name, fr.file_size, fr.mime_type, userId]
        );
      }
    });

    audit.log('writeup_create', {
      userId, username: req.session.user.username, req,
      targetType: 'writeup', targetId: newId,
      detail: { title: title.trim(), file_count: fileRows.length },
    });

    return res.redirect(`/writeups/${newId}`);
  } catch (err) {
    cleanupFiles(uploadedFiles);
    console.error('[WRITEUP] create:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ────────────────────────────────────────────────────────────
// GET /writeups/:id  — 상세
// ────────────────────────────────────────────────────────────
async function show(req, res) {
  try {
    const id = parseInt(req.params.id, 10);
    if (isNaN(id)) return renderErr(res, 404, 'Write-up을 찾을 수 없습니다.', req.session.user);

    const wr = await db.query(
      `SELECT w.*, COALESCE(u.nickname, u.username) AS author, c.title AS challenge_title
       FROM writeups w
       JOIN users u ON u.id = w.user_id
       LEFT JOIN challenges c ON c.id = w.challenge_id
       WHERE w.id = $1`,
      [id]
    );
    if (!wr.rowCount) return renderErr(res, 404, 'Write-up을 찾을 수 없습니다.', req.session.user);

    const writeup = wr.rows[0];
    if (!canView(req.session.user, writeup)) {
      return renderErr(res, 403, '이 Write-up에 접근할 권한이 없습니다.', req.session.user);
    }

    const files = await db.query(
      `SELECT id, original_name, file_size, mime_type, created_at
       FROM writeup_files WHERE writeup_id = $1 ORDER BY created_at ASC`,
      [id]
    );

    metrics.writeupViewsTotal.inc();
    return res.render('writeups/show', {
      title:     writeup.title,
      user:      req.session.user,
      writeup,
      files:     files.rows,
      canEdit:   canEdit(req.session.user, writeup),
      csrfToken: csrf.generate(req),
    });
  } catch (err) {
    console.error('[WRITEUP] show:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ────────────────────────────────────────────────────────────
// GET /writeups/:id/edit  — 편집 폼
// ────────────────────────────────────────────────────────────
async function editForm(req, res) {
  try {
    const id = parseInt(req.params.id, 10);
    if (isNaN(id)) return renderErr(res, 404, 'Write-up을 찾을 수 없습니다.', req.session.user);

    const wr = await db.query('SELECT * FROM writeups WHERE id = $1', [id]);
    if (!wr.rowCount) return renderErr(res, 404, 'Write-up을 찾을 수 없습니다.', req.session.user);

    const writeup = wr.rows[0];
    if (!canEdit(req.session.user, writeup)) {
      return renderErr(res, 403, '수정 권한이 없습니다.', req.session.user);
    }

    const solved = await db.query(
      `SELECT DISTINCT c.id, c.title FROM submissions s
       JOIN challenges c ON c.id = s.challenge_id
       WHERE s.user_id = $1 AND s.is_correct = TRUE ORDER BY c.title`,
      [req.session.user.id]
    );

    const files = await db.query(
      'SELECT id, original_name, file_size FROM writeup_files WHERE writeup_id = $1 ORDER BY created_at ASC',
      [id]
    );

    return res.render('writeups/form', {
      title:      'Write-up 수정',
      user:       req.session.user,
      writeup:    { ...writeup, files: files.rows },
      challenges: solved.rows,
      errors:     [],
      csrfToken:  csrf.generate(req),
    });
  } catch (err) {
    console.error('[WRITEUP] editForm:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ────────────────────────────────────────────────────────────
// POST /writeups/:id/edit  — 수정 처리
// ────────────────────────────────────────────────────────────
async function edit(req, res) {
  const userId = req.session.user.id;
  const uploadedFiles = req.files || [];

  try {
    const id = parseInt(req.params.id, 10);
    if (isNaN(id)) return renderErr(res, 404, 'Write-up을 찾을 수 없습니다.', req.session.user);

    const wr = await db.query('SELECT * FROM writeups WHERE id = $1', [id]);
    if (!wr.rowCount) return renderErr(res, 404, 'Write-up을 찾을 수 없습니다.', req.session.user);

    const writeup = wr.rows[0];

    // ── multer 에러 처리 ─────────────────────────────────────
    if (req.multerError) {
      cleanupFiles(uploadedFiles);
      const [solved, files] = await Promise.all([
        db.query(
          `SELECT DISTINCT c.id, c.title FROM submissions s JOIN challenges c ON c.id = s.challenge_id
           WHERE s.user_id = $1 AND s.is_correct = TRUE ORDER BY c.title`, [userId]
        ),
        db.query('SELECT id, original_name, file_size FROM writeup_files WHERE writeup_id = $1', [id]),
      ]);
      return res.status(400).render('writeups/form', {
        title: 'Write-up 수정', user: req.session.user,
        writeup: { ...writeup, files: files.rows }, challenges: solved.rows,
        errors: [req.multerError],
        csrfToken: csrf.generate(req),
      });
    }

    if (!canEdit(req.session.user, writeup)) {
      cleanupFiles(uploadedFiles);
      return renderErr(res, 403, '수정 권한이 없습니다.', req.session.user);
    }

    const { title, content, challenge_id } = req.body;

    // ── 유효성 검사 ──────────────────────────────────────────
    const errors = [];
    if (!title || title.trim().length < 1)     errors.push('제목을 입력해 주세요.');
    if (title && title.trim().length > 200)    errors.push('제목은 200자 이내여야 합니다.');
    if (!content || content.trim().length < 1) errors.push('내용을 입력해 주세요.');

    if (errors.length > 0) {
      cleanupFiles(uploadedFiles);
      const [solved, files] = await Promise.all([
        db.query(
          `SELECT DISTINCT c.id, c.title FROM submissions s JOIN challenges c ON c.id = s.challenge_id
           WHERE s.user_id = $1 AND s.is_correct = TRUE ORDER BY c.title`, [userId]
        ),
        db.query('SELECT id, original_name, file_size FROM writeup_files WHERE writeup_id = $1', [id]),
      ]);
      return res.status(400).render('writeups/form', {
        title: 'Write-up 수정', user: req.session.user,
        writeup: { ...writeup, files: files.rows }, challenges: solved.rows, errors,
        csrfToken: csrf.generate(req),
      });
    }

    // ── 파일 매직 바이트 검증 ────────────────────────────────
    const fileRows = [];
    for (const f of uploadedFiles) {
      const fp  = path.join(UPLOAD_DIR, f.filename);
      const ext = path.extname(f.originalname).toLowerCase();
      const magic = await validateMagicBytes(fp, ext);
      if (!magic.valid) {
        cleanupFiles(uploadedFiles);
        const [solved, files] = await Promise.all([
          db.query(
            `SELECT DISTINCT c.id, c.title FROM submissions s JOIN challenges c ON c.id = s.challenge_id
             WHERE s.user_id = $1 AND s.is_correct = TRUE ORDER BY c.title`, [userId]
          ),
          db.query('SELECT id, original_name, file_size FROM writeup_files WHERE writeup_id = $1', [id]),
        ]);
        return res.status(400).render('writeups/form', {
          title: 'Write-up 수정', user: req.session.user,
          writeup: { ...writeup, files: files.rows }, challenges: solved.rows,
          errors: [`${f.originalname}: ${magic.reason}`],
          csrfToken: csrf.generate(req),
        });
      }
      fileRows.push({
        original_name: sanitizeOriginalName(f.originalname),
        stored_name:   f.filename,
        file_size:     f.size,
        mime_type:     f.mimetype,
      });
    }

    // challenge_id 검증
    let safeChallenge = null;
    if (challenge_id) {
      const cid = parseInt(challenge_id, 10);
      if (!isNaN(cid)) {
        const cr = await db.query(
          `SELECT 1 FROM submissions WHERE user_id = $1 AND challenge_id = $2 AND is_correct = TRUE LIMIT 1`,
          [userId, cid]
        );
        const { role } = req.session.user;
        if (cr.rowCount > 0 || role === 'operator' || role === 'admin') {
          safeChallenge = cid;
        }
      }
    }

    await db.withTransaction(async (client) => {
      await client.query(
        `UPDATE writeups SET title = $1, content = $2, challenge_id = $3 WHERE id = $4`,
        [title.trim(), content.trim(), safeChallenge, id]
      );
      for (const fr of fileRows) {
        await client.query(
          `INSERT INTO writeup_files
             (writeup_id, original_name, stored_name, file_size, mime_type, uploaded_by)
           VALUES ($1, $2, $3, $4, $5, $6)`,
          [id, fr.original_name, fr.stored_name, fr.file_size, fr.mime_type, userId]
        );
      }
    });

    audit.log('writeup_update', {
      userId, username: req.session.user.username, req,
      targetType: 'writeup', targetId: id,
      detail: { title: title.trim(), added_files: fileRows.length },
    });

    return res.redirect(`/writeups/${id}`);
  } catch (err) {
    cleanupFiles(uploadedFiles);
    console.error('[WRITEUP] edit:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ────────────────────────────────────────────────────────────
// POST /writeups/:id/delete  — 삭제
// ────────────────────────────────────────────────────────────
async function destroy(req, res) {
  try {
    const id = parseInt(req.params.id, 10);
    if (isNaN(id)) return renderErr(res, 404, 'Write-up을 찾을 수 없습니다.', req.session.user);

    const wr = await db.query('SELECT * FROM writeups WHERE id = $1', [id]);
    if (!wr.rowCount) return renderErr(res, 404, 'Write-up을 찾을 수 없습니다.', req.session.user);

    const writeup = wr.rows[0];
    if (!canEdit(req.session.user, writeup)) {
      return renderErr(res, 403, '삭제 권한이 없습니다.', req.session.user);
    }

    // 연결된 파일 목록 가져오기 (DB 삭제 전에 파일 경로 확보)
    const files = await db.query(
      'SELECT stored_name FROM writeup_files WHERE writeup_id = $1',
      [id]
    );

    // DB 삭제 (writeup_files는 CASCADE 삭제됨)
    await db.query('DELETE FROM writeups WHERE id = $1', [id]);

    // 디스크 파일 삭제 (비동기 fire-and-forget)
    for (const f of files.rows) {
      const fp = path.join(UPLOAD_DIR, f.stored_name);
      fs.unlink(fp, (err) => {
        if (err && err.code !== 'ENOENT') console.error('[WRITEUP] 파일 삭제 실패:', fp, err.message);
      });
    }

    audit.log('writeup_delete', {
      userId: req.session.user.id, username: req.session.user.username, req,
      targetType: 'writeup', targetId: id,
      detail: { title: writeup.title },
    });

    return res.redirect('/writeups');
  } catch (err) {
    console.error('[WRITEUP] destroy:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ────────────────────────────────────────────────────────────
// GET /writeups/:id/files/:fid/download  — 첨부파일 다운로드
// ────────────────────────────────────────────────────────────
async function downloadFile(req, res) {
  try {
    const wid = parseInt(req.params.id,  10);
    const fid = parseInt(req.params.fid, 10);
    if (isNaN(wid) || isNaN(fid)) return renderErr(res, 404, '파일을 찾을 수 없습니다.', req.session.user);

    // Write-up 접근 권한 확인 먼저
    const wr = await db.query('SELECT user_id FROM writeups WHERE id = $1', [wid]);
    if (!wr.rowCount) return renderErr(res, 404, 'Write-up을 찾을 수 없습니다.', req.session.user);

    if (!canView(req.session.user, wr.rows[0])) {
      return renderErr(res, 403, '접근 권한이 없습니다.', req.session.user);
    }

    // 파일 레코드 조회
    const fr = await db.query(
      'SELECT * FROM writeup_files WHERE id = $1 AND writeup_id = $2',
      [fid, wid]
    );
    if (!fr.rowCount) return renderErr(res, 404, '파일을 찾을 수 없습니다.', req.session.user);

    const f = fr.rows[0];

    // 경로 순회 방지: UUID 패턴 검증 (fileController 와 동일 기준)
    const UUID_EXT_RE = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.[a-z0-9]{1,10}$/;
    if (!UUID_EXT_RE.test(f.stored_name)) {
      return renderErr(res, 400, '잘못된 파일명입니다.', req.session.user);
    }

    audit.log('writeup_file_download', {
      userId: req.session.user.id, username: req.session.user.username, req,
      targetType: 'writeup_file', targetId: fid,
      detail: { writeup_id: wid, filename: f.original_name },
    });

    return res.sendFile(f.stored_name, {
      root: UPLOAD_DIR,
      headers: {
        'Content-Disposition': `attachment; filename*=UTF-8''${encodeURIComponent(f.original_name)}`,
        'Content-Type': 'application/octet-stream',
        'X-Content-Type-Options': 'nosniff',
      },
    });
  } catch (err) {
    console.error('[WRITEUP] downloadFile:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

module.exports = { list, newForm, create, show, editForm, edit, destroy, downloadFile };
