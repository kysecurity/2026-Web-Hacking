'use strict';

const path  = require('path');
const fs    = require('fs');
const { validationResult } = require('express-validator');
const db          = require('../config/db');
const audit       = require('../services/auditLogger');
const metrics     = require('../services/metrics');
const ctfSettings = require('../services/ctfSettings');
const { UPLOAD_DIR } = require('../middleware/upload');
const { calcCurrentPoints } = require('../utils/scoring');
const csrf    = require('../utils/csrf');

function renderErr(res, code, msg, user) {
  return res.status(code).render('error', { code, message: msg, user: user || null });
}

// ── GET /challenges  (player — visible only) ──────────────
async function list(req, res) {
  try {
    // CTF 상태 확인 — operator/admin은 항상 접근 가능
    const role = req.session.user?.role;
    if (role !== 'operator' && role !== 'admin') {
      const { state } = await ctfSettings.getCtfState();
      if (state === 'pending') {
        return res.render('challenges/index', {
          title:      '문제',
          user:       req.session.user || null,
          categories: {},
          ctfPending: true,
        });
      }
    }

    const userId = req.session.user?.id || null;

    let rows;
    if (userId) {
      const r = await db.query(
        `SELECT c.id, c.title, c.category, c.points, c.min_points, c.decay_per_minute,
                c.release_at, c.solve_count,
                (
                  -- 개인 제출 정답
                  EXISTS(
                    SELECT 1 FROM submissions s
                    WHERE s.challenge_id = c.id
                      AND s.user_id = $1
                      AND s.is_correct = TRUE
                  )
                  OR
                  -- 팀원 누군가의 정답 (팀 solve 테이블)
                  EXISTS(
                    SELECT 1 FROM solves sv
                    JOIN team_members tm ON tm.team_id = sv.team_id
                    WHERE sv.challenge_id = c.id
                      AND tm.user_id = $1
                  )
                ) AS solved
         FROM challenges c
         WHERE c.is_visible = TRUE
         ORDER BY c.category, c.points, c.title`,
        [userId]
      );
      rows = r.rows;
    } else {
      const r = await db.query(
        `SELECT id, title, category, points, min_points, decay_per_minute,
                release_at, solve_count, FALSE AS solved
         FROM challenges
         WHERE is_visible = TRUE
         ORDER BY category, points, title`,
        []
      );
      rows = r.rows;
    }

    // Group by category — add current_points for dynamic scoring display
    const categories = {};
    for (const row of rows) {
      row.current_points = calcCurrentPoints(row);
      const cat = row.category || 'misc';
      if (!categories[cat]) categories[cat] = [];
      categories[cat].push(row);
    }

    return res.render('challenges/index', {
      title:      '문제',
      user:       req.session.user || null,
      categories,
    });
  } catch (err) {
    console.error('[CHALLENGE] list:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ── GET /challenges/:id  (player — must be authenticated) ─
async function show(req, res) {
  const id = parseInt(req.params.id, 10);
  if (!id) return renderErr(res, 404, '찾을 수 없습니다.', req.session.user);
  try {
    // CTF 상태 확인 — operator/admin은 항상 접근 가능
    const role = req.session.user?.role;
    if (role !== 'operator' && role !== 'admin') {
      const { state } = await ctfSettings.getCtfState();
      if (state === 'pending') {
        return renderErr(res, 403, '대회가 아직 시작되지 않았습니다.', req.session.user);
      }
    }
    const [rChallenge, rSolve, rFiles, rTeamSolve] = await Promise.all([
      db.query(
        `SELECT c.id, c.title, c.description, c.category, c.points,
                c.min_points, c.decay_per_minute, c.release_at,
                c.solve_count, c.created_at,
                COALESCE(u.nickname, u.username, '(삭제된 계정)') AS author_name
         FROM challenges c
         LEFT JOIN users u ON c.author_id = u.id
         WHERE c.id = $1 AND c.is_visible = TRUE`,
        [id]
      ),
      db.query(
        `SELECT COUNT(*)                                                AS attempts,
                COALESCE(SUM(CASE WHEN is_correct THEN 1 ELSE 0 END), 0) AS correct
         FROM submissions WHERE user_id = $1 AND challenge_id = $2`,
        [req.session.user.id, id]
      ),
      db.query(
        `SELECT id, original_name, stored_name, file_size
         FROM challenge_files
         WHERE challenge_id = $1
         ORDER BY created_at ASC`,
        [id]
      ),
      // 팀 solve 확인 (solves 테이블)
      db.query(
        `SELECT 1 FROM solves sv
         JOIN team_members tm ON tm.team_id = sv.team_id
         WHERE sv.challenge_id = $1 AND tm.user_id = $2
         LIMIT 1`,
        [id, req.session.user.id]
      ).catch(() => ({ rowCount: 0 })),
    ]);

    // NOTE: flag is intentionally excluded from this query — never expose to player
    if (!rChallenge.rowCount) return renderErr(res, 404, '문제를 찾을 수 없습니다.', req.session.user);

    const ch = rChallenge.rows[0];
    ch.current_points = calcCurrentPoints(ch);

    const userSolved = parseInt(rSolve.rows[0].correct, 10) > 0;
    const teamSolved = rTeamSolve.rowCount > 0;

    metrics.challengeViewsTotal.inc({ challenge_id: String(ch.id) });
    return res.render('challenges/show', {
      title:        ch.title,
      user:         req.session.user,
      challenge:    ch,
      solved:       userSolved || teamSolved,
      teamSolved:   teamSolved && !userSolved,  // 팀원이 푼 경우 (본인은 아님)
      attemptCount: parseInt(rSolve.rows[0].attempts, 10),
      files:        rFiles.rows,
      error:        null,
      success:      null,
    });
  } catch (err) {
    console.error('[CHALLENGE] show:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ── 소유권 검증 헬퍼 ─────────────────────────────────────
// operator: 본인 문제만 / admin: 전체 접근
function assertOwnership(challenge, sessionUser) {
  if (sessionUser.role === 'admin') return true;
  return challenge.author_id === sessionUser.id;
}

// ── GET /operator/challenges ──────────────────────────────
async function operatorList(req, res) {
  try {
    const r = await db.query(
      `SELECT c.id, c.title, c.category, c.points, c.is_visible,
              c.solve_count, c.created_at, c.author_id,
              COALESCE(u.nickname, u.username, '(삭제된 계정)') AS author_name
       FROM challenges c
       LEFT JOIN users u ON c.author_id = u.id
       ORDER BY c.created_at DESC`,
      []
    );
    // 각 문제에 편집 가능 여부 표시 (뷰에서 버튼 표시/숨김에 사용)
    const { id: uid, role } = req.session.user;
    const challenges = r.rows.map(c => ({
      ...c,
      canEdit: role === 'admin' || c.author_id === uid,
    }));
    return res.render('operator/challenges', {
      title:      '문제 관리',
      user:       req.session.user,
      challenges,
      csrfToken:  csrf.generate(req),
    });
  } catch (err) {
    console.error('[CHALLENGE] operatorList:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ── GET /operator/challenges/new ──────────────────────────
function newForm(req, res) {
  return res.render('challenges/form', {
    title:      '문제 추가',
    user:       req.session.user,
    challenge:  null,
    files:      [],
    error:      null,
    csrfToken:  csrf.generate(req),
  });
}

// ── POST /operator/challenges ─────────────────────────────
async function create(req, res) {
  const errors = validationResult(req);
  if (!errors.isEmpty()) {
    return res.status(400).render('challenges/form', {
      title:     '문제 추가',
      user:      req.session.user,
      challenge: req.body,
      files:     [],
      error:     errors.array()[0].msg,
      csrfToken: csrf.generate(req),
    });
  }
  const { title, description, category, points, flag, is_visible,
          min_points, decay_per_minute, release_at } = req.body;
  try {
    const r = await db.query(
      `INSERT INTO challenges
         (title, description, category, points, flag, is_visible, author_id,
          min_points, decay_per_minute, release_at)
       VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, $10)
       RETURNING id`,
      [
        title.trim(),
        description.trim(),
        (category || 'misc').trim().toLowerCase(),
        parseInt(points, 10),
        flag.trim(),
        is_visible === 'on',
        req.session.user.id,
        parseInt(min_points || '0', 10),
        parseFloat(decay_per_minute || '0'),
        release_at ? new Date(release_at) : new Date(),
      ]
    );

    audit.log('challenge_create', {
      userId:     req.session.user.id,
      username:   req.session.user.username,
      req,
      targetType: 'challenge',
      targetId:   r.rows[0].id,
      detail:     { title: title.trim(), category, points },
    });

    return res.redirect('/operator/challenges');
  } catch (err) {
    console.error('[CHALLENGE] create:', err.message);
    return res.status(500).render('challenges/form', {
      title:     '문제 추가',
      user:      req.session.user,
      challenge: req.body,
      files:     [],
      error:     '서버 오류가 발생했습니다.',
      csrfToken: csrf.generate(req),
    });
  }
}

// ── GET /operator/challenges/:id/edit ─────────────────────
async function editForm(req, res) {
  const id = parseInt(req.params.id, 10);
  if (!id) return renderErr(res, 404, '찾을 수 없습니다.', req.session.user);
  try {
    const [rChallenge, rFiles] = await Promise.all([
      db.query('SELECT * FROM challenges WHERE id = $1', [id]),

      db.query(
        `SELECT cf.id, cf.original_name, cf.stored_name, cf.file_size, cf.created_at,
                COALESCE(u.nickname, u.username, '(삭제된 계정)') AS uploader
         FROM challenge_files cf
         LEFT JOIN users u ON cf.uploaded_by = u.id
         WHERE cf.challenge_id = $1
         ORDER BY cf.created_at DESC`,
        [id]
      ),
    ]);

    if (!rChallenge.rowCount) return renderErr(res, 404, '문제를 찾을 수 없습니다.', req.session.user);

    const ch = rChallenge.rows[0];
    if (!assertOwnership(ch, req.session.user)) {
      return renderErr(res, 403, '본인이 만든 문제만 수정할 수 있습니다.', req.session.user);
    }

    return res.render('challenges/form', {
      title:     '문제 수정',
      user:      req.session.user,
      challenge: ch,
      files:     rFiles.rows,
      error:     null,
      csrfToken: csrf.generate(req),
    });
  } catch (err) {
    console.error('[CHALLENGE] editForm:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ── POST /operator/challenges/:id ────────────────────────
async function update(req, res) {
  const id = parseInt(req.params.id, 10);
  if (!id) return renderErr(res, 404, '찾을 수 없습니다.', req.session.user);
  const errors = validationResult(req);
  if (!errors.isEmpty()) {
    return res.status(400).render('challenges/form', {
      title:     '문제 수정',
      user:      req.session.user,
      challenge: { ...req.body, id },
      files:     [],
      error:     errors.array()[0].msg,
      csrfToken: csrf.generate(req),
    });
  }
  const { title, description, category, points, flag, is_visible,
          min_points, decay_per_minute, release_at } = req.body;
  try {
    // 소유권 검증
    const own = await db.query('SELECT author_id FROM challenges WHERE id = $1', [id]);
    if (!own.rowCount) return renderErr(res, 404, '찾을 수 없습니다.', req.session.user);
    if (!assertOwnership(own.rows[0], req.session.user)) {
      return renderErr(res, 403, '본인이 만든 문제만 수정할 수 있습니다.', req.session.user);
    }

    const r = await db.query(
      `UPDATE challenges
       SET title=$1, description=$2, category=$3, points=$4, flag=$5, is_visible=$6,
           min_points=$7, decay_per_minute=$8, release_at=$9
       WHERE id=$10 RETURNING id`,
      [
        title.trim(),
        description.trim(),
        (category || 'misc').trim().toLowerCase(),
        parseInt(points, 10),
        flag.trim(),
        is_visible === 'on',
        parseInt(min_points || '0', 10),
        parseFloat(decay_per_minute || '0'),
        release_at ? new Date(release_at) : new Date(),
        id,
      ]
    );
    if (!r.rowCount) return renderErr(res, 404, '찾을 수 없습니다.', req.session.user);

    audit.log('challenge_update', {
      userId:     req.session.user.id,
      username:   req.session.user.username,
      req,
      targetType: 'challenge',
      targetId:   id,
      detail:     { title: title.trim(), category, points },
    });

    return res.redirect('/operator/challenges');
  } catch (err) {
    console.error('[CHALLENGE] update:', err.message);
    return res.status(500).render('challenges/form', {
      title:     '문제 수정',
      user:      req.session.user,
      challenge: { ...req.body, id },
      files:     [],
      error:     '서버 오류가 발생했습니다.',
      csrfToken: csrf.generate(req),
    });
  }
}

// ── POST /operator/challenges/:id/delete ─────────────────
async function destroy(req, res) {
  const id = parseInt(req.params.id, 10);
  if (!id) return renderErr(res, 404, '찾을 수 없습니다.', req.session.user);
  try {
    // 소유권 검증
    const own = await db.query('SELECT author_id FROM challenges WHERE id = $1', [id]);
    if (!own.rowCount) return renderErr(res, 404, '찾을 수 없습니다.', req.session.user);
    if (!assertOwnership(own.rows[0], req.session.user)) {
      return renderErr(res, 403, '본인이 만든 문제만 삭제할 수 있습니다.', req.session.user);
    }

    // 삭제 전에 첨부 파일 목록 수집 (CASCADE 로 DB 레코드가 삭제되기 전)
    const fResult = await db.query(
      'SELECT stored_name FROM challenge_files WHERE challenge_id = $1',
      [id]
    );

    // submissions 은 ON DELETE CASCADE 로 자동 삭제
    // challenge_files 도 ON DELETE CASCADE 로 DB 레코드 자동 삭제
    const cResult = await db.query(
      'DELETE FROM challenges WHERE id = $1 RETURNING title',
      [id]
    );
    if (!cResult.rowCount) return renderErr(res, 404, '찾을 수 없습니다.', req.session.user);

    audit.log('challenge_delete', {
      userId:     req.session.user.id,
      username:   req.session.user.username,
      req,
      targetType: 'challenge',
      targetId:   id,
      detail:     { title: cResult.rows[0].title, fileCount: fResult.rowCount },
    });

    // 물리 파일 삭제 (DB 삭제 후 처리 — 오류가 발생해도 진행)
    for (const { stored_name } of fResult.rows) {
      const filePath = path.join(UPLOAD_DIR, stored_name);
      await fs.promises.unlink(filePath).catch((e) => {
        console.error('[CHALLENGE] 첨부 파일 물리 삭제 실패:', e.message);
      });
    }

    return res.redirect('/operator/challenges');
  } catch (err) {
    console.error('[CHALLENGE] destroy:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

module.exports = {
  list, show,
  operatorList, newForm, create, editForm, update, destroy,
};
