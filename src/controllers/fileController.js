'use strict';

const path        = require('path');
const fs          = require('fs');
const db          = require('../config/db');
const audit       = require('../services/auditLogger');
const metrics     = require('../services/metrics');
const {
  validateMagicBytes,
  sanitizeOriginalName,
  UPLOAD_DIR,
} = require('../middleware/upload');
const csrf        = require('../utils/csrf');

function renderErr(res, code, msg, user) {
  return res.status(code).render('error', { code, message: msg, user: user || null });
}

// 파일/업로드 작업에 대한 문제 소유권 검증 헬퍼
async function checkChallengeOwnership(challengeId, sessionUser) {
  const r = await db.query('SELECT id, author_id FROM challenges WHERE id = $1', [challengeId]);
  if (!r.rowCount) return { found: false, allowed: false };
  if (sessionUser.role === 'admin') return { found: true, allowed: true };
  return { found: true, allowed: r.rows[0].author_id === sessionUser.id };
}

// ── GET /operator/challenges/:id/files ────────────────────────
// 운영진: 특정 문제의 파일 목록 + 업로드 폼
async function fileListPage(req, res) {
  const challengeId = parseInt(req.params.id, 10);
  if (!challengeId) return renderErr(res, 404, '찾을 수 없습니다.', req.session.user);

  try {
    const own = await checkChallengeOwnership(challengeId, req.session.user);
    if (!own.found) return renderErr(res, 404, '문제를 찾을 수 없습니다.', req.session.user);
    if (!own.allowed) return renderErr(res, 403, '본인이 만든 문제의 파일만 관리할 수 있습니다.', req.session.user);

    const [cResult, fResult] = await Promise.all([
      db.query('SELECT id, title FROM challenges WHERE id = $1', [challengeId]),
      db.query(
        `SELECT cf.id, cf.original_name, cf.stored_name, cf.file_size,
                cf.mime_type, cf.created_at,
                COALESCE(u.nickname, u.username, '(삭제된 계정)') AS uploader
         FROM challenge_files cf
         LEFT JOIN users u ON cf.uploaded_by = u.id
         WHERE cf.challenge_id = $1
         ORDER BY cf.created_at DESC`,
        [challengeId],
      ),
    ]);

    if (!cResult.rowCount) return renderErr(res, 404, '문제를 찾을 수 없습니다.', req.session.user);

    return res.render('operator/challenge_files', {
      title:      `파일 관리 — ${cResult.rows[0].title}`,
      user:       req.session.user,
      challenge:  cResult.rows[0],
      files:      fResult.rows,
      error:      req.query.error || null,
      maxSizeMB:  parseInt(process.env.UPLOAD_MAX_SIZE_MB, 10) || 10,
      csrfToken:  csrf.generate(req),
    });
  } catch (err) {
    console.error('[FILE] fileListPage:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ── POST /operator/challenges/:id/files ───────────────────────
// multer 가 이미 실행된 후 호출됨 (routes 에서 래핑)
// req.file: { path, filename, originalname, mimetype, size }
async function uploadFile(req, res) {
  const challengeId = parseInt(req.params.id, 10);
  if (!challengeId) return renderErr(res, 404, '찾을 수 없습니다.', req.session.user);

  const redirectBase = `/operator/challenges/${challengeId}/files`;

  // 소유권 검증
  const own = await checkChallengeOwnership(challengeId, req.session.user).catch(() => ({ found: false }));
  if (!own.found) return renderErr(res, 404, '문제를 찾을 수 없습니다.', req.session.user);
  if (!own.allowed) {
    if (req.file) await fs.promises.unlink(req.file.path).catch(() => {});
    return renderErr(res, 403, '본인이 만든 문제의 파일만 업로드할 수 있습니다.', req.session.user);
  }

  if (!req.file) {
    return res.redirect(`${redirectBase}?error=${encodeURIComponent('파일을 선택해주세요.')}`);
  }

  const { path: filePath, filename: storedName, originalname, mimetype, size } = req.file;
  const ext = path.extname(originalname).toLowerCase();

  // 매직 바이트 검증 (저장된 실제 파일 기준)
  let magicResult;
  try {
    magicResult = await validateMagicBytes(filePath, ext);
  } catch (e) {
    await fs.promises.unlink(filePath).catch(() => {});
    console.error('[FILE] 매직 바이트 검증 오류:', e.message);
    return res.redirect(`${redirectBase}?error=${encodeURIComponent('파일 검증 중 오류가 발생했습니다.')}`);
  }

  if (!magicResult.valid) {
    // 검증 실패: 즉시 파일 삭제
    await fs.promises.unlink(filePath).catch(() => {});
    return res.redirect(`${redirectBase}?error=${encodeURIComponent(magicResult.reason)}`);
  }

  const safeOriginal = sanitizeOriginalName(originalname);

  try {
    const r = await db.query(
      `INSERT INTO challenge_files
         (challenge_id, original_name, stored_name, file_size, mime_type, uploaded_by)
       VALUES ($1, $2, $3, $4, $5, $6)
       RETURNING id`,
      [challengeId, safeOriginal, storedName, size, mimetype, req.session.user.id],
    );

    audit.log('file_upload', {
      userId:     req.session.user.id,
      username:   req.session.user.username,
      req,
      targetType: 'challenge_file',
      targetId:   r.rows[0].id,
      detail:     { challengeId, originalName: safeOriginal, storedName, size, mimetype },
    });

    metrics.fileUploadsTotal.inc();

    return res.redirect(redirectBase);
  } catch (err) {
    // DB 실패 시 물리 파일 정리
    await fs.promises.unlink(filePath).catch(() => {});
    console.error('[FILE] uploadFile DB 오류:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ── POST /operator/challenges/:id/files/:fileId/delete ────────
async function deleteFile(req, res) {
  const challengeId = parseInt(req.params.id, 10);
  const fileId      = parseInt(req.params.fileId, 10);
  if (!challengeId || !fileId) return renderErr(res, 404, '찾을 수 없습니다.', req.session.user);

  const redirectBase = `/operator/challenges/${challengeId}/files`;

  // 소유권 검증
  const own = await checkChallengeOwnership(challengeId, req.session.user).catch(() => ({ found: false }));
  if (!own.found) return renderErr(res, 404, '문제를 찾을 수 없습니다.', req.session.user);
  if (!own.allowed) return renderErr(res, 403, '본인이 만든 문제의 파일만 삭제할 수 있습니다.', req.session.user);

  try {
    const r = await db.query(
      'SELECT stored_name FROM challenge_files WHERE id = $1 AND challenge_id = $2',
      [fileId, challengeId],
    );
    if (!r.rowCount) return renderErr(res, 404, '파일을 찾을 수 없습니다.', req.session.user);

    const storedName = r.rows[0].stored_name;

    await db.query('DELETE FROM challenge_files WHERE id = $1', [fileId]);

    // 물리 파일 삭제 (DB 레코드 삭제 후 — 이미 접근 불가)
    const filePath = path.join(UPLOAD_DIR, storedName);
    await fs.promises.unlink(filePath).catch((e) => {
      console.error('[FILE] 물리 파일 삭제 실패 (DB는 삭제 완료):', e.message);
    });

    audit.log('file_delete', {
      userId:     req.session.user.id,
      username:   req.session.user.username,
      req,
      targetType: 'challenge_file',
      targetId:   fileId,
      detail:     { challengeId, storedName },
    });

    return res.redirect(redirectBase);
  } catch (err) {
    console.error('[FILE] deleteFile:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ── GET /files/:storedName/download ───────────────────────────
// 인증된 사용자 전용. 파일명 경로 순회 방지를 위해 UUID 패턴 검증.
async function download(req, res) {
  // 저장명 형식: <uuid>.<ext>  (예: a1b2c3d4-...-xxxx.pdf)
  // UUID v4: 8-4-4-4-12 hex + hyphen 형식
  const { storedName } = req.params;
  const UUID_EXT_RE = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.[a-z0-9]{1,10}$/;

  if (!storedName || !UUID_EXT_RE.test(storedName)) {
    return renderErr(res, 404, '파일을 찾을 수 없습니다.', req.session.user);
  }

  try {
    const r = await db.query(
      `SELECT cf.id, cf.original_name, cf.stored_name, cf.mime_type, cf.challenge_id,
              c.is_visible
       FROM challenge_files cf
       JOIN challenges c ON cf.challenge_id = c.id
       WHERE cf.stored_name = $1`,
      [storedName],
    );

    if (!r.rowCount) return renderErr(res, 404, '파일을 찾을 수 없습니다.', req.session.user);

    const file = r.rows[0];
    const user = req.session.user;

    // 플레이어는 공개된 문제의 파일만 다운로드 가능
    if (user.role === 'player' && !file.is_visible) {
      return renderErr(res, 403, '접근 권한이 없습니다.', req.session.user);
    }

    const filePath = path.join(UPLOAD_DIR, file.stored_name);

    // 물리 파일 존재 여부 확인
    try {
      await fs.promises.access(filePath, fs.constants.R_OK);
    } catch {
      return renderErr(res, 404, '파일을 찾을 수 없습니다.', req.session.user);
    }

    audit.log('file_download', {
      userId:     user.id,
      username:   user.username,
      req,
      targetType: 'challenge_file',
      targetId:   file.id,
      detail:     {
        challengeId:  file.challenge_id,
        originalName: file.original_name,
        storedName:   file.stored_name,
      },
    });

    // 안전한 다운로드 헤더
    // - Content-Disposition: attachment → 브라우저 실행 방지
    // - Content-Type: application/octet-stream → MIME 스니핑 방지
    // - X-Content-Type-Options: nosniff → MIME 스니핑 차단 (helmet 과 중복이지만 명시)
    res.setHeader('Content-Disposition',
      `attachment; filename*=UTF-8''${encodeURIComponent(file.original_name)}`);
    res.setHeader('Content-Type', 'application/octet-stream');
    res.setHeader('X-Content-Type-Options', 'nosniff');

    metrics.fileDownloadsTotal.inc();
    // root 옵션으로 경로 순회 방지 (stored_name 은 UUID 패턴으로 이미 검증됨)
    return res.sendFile(file.stored_name, { root: UPLOAD_DIR });

  } catch (err) {
    console.error('[FILE] download:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

module.exports = { fileListPage, uploadFile, deleteFile, download };
