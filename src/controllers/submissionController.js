'use strict';

const crypto      = require('crypto');
const { validationResult } = require('express-validator');
const db          = require('../config/db');
const audit       = require('../services/auditLogger');
const metrics     = require('../services/metrics');
const ctfSettings = require('../services/ctfSettings');
const { calcEarnedPoints, calcCurrentPoints } = require('../utils/scoring');

function renderErr(res, code, msg, user) {
  return res.status(code).render('error', { code, message: msg, user: user || null });
}

// ── POST /challenges/:id/submit ───────────────────────────────
async function submit(req, res) {
  const challengeId = parseInt(req.params.id, 10);
  if (!challengeId) return renderErr(res, 404, '찾을 수 없습니다.', req.session.user);

  const errors = validationResult(req);
  if (!errors.isEmpty()) {
    return renderChallengeView(req, res, challengeId, errors.array()[0].msg, null);
  }

  const { role } = req.session.user;
  if (role === 'operator' || role === 'admin') {
    return renderChallengeView(req, res, challengeId,
      '운영 계정은 플래그를 제출할 수 없습니다. 테스트는 별도 player 계정을 사용하세요.', null);
  }

  // CTF 종료 확인
  const { state: ctfState } = await ctfSettings.getCtfState();
  if (ctfState === 'ended') {
    return renderChallengeView(req, res, challengeId,
      '대회가 종료되었습니다. 더 이상 플래그를 제출할 수 없습니다.', null);
  }

  const userId        = req.session.user.id;
  const submittedFlag = req.body.flag.trim();

  try {
    // 1. 문제 조회
    const cResult = await db.query(
      `SELECT id, flag, points, min_points, decay_per_minute, release_at
       FROM challenges WHERE id = $1 AND is_visible = TRUE`,
      [challengeId]
    );
    if (!cResult.rowCount) return renderErr(res, 404, '문제를 찾을 수 없습니다.', req.session.user);
    const challenge = cResult.rows[0];

    // 2. 개인 중복 제출 확인 (항상)
    const userSolve = await db.query(
      `SELECT id FROM submissions WHERE user_id = $1 AND challenge_id = $2 AND is_correct = TRUE`,
      [userId, challengeId]
    );
    if (userSolve.rowCount > 0) {
      return renderChallengeView(req, res, challengeId, '이미 해결한 문제입니다.', null);
    }

    // 3. 팀 정보 조회
    const teamRow = await db.query(
      `SELECT tm.team_id FROM team_members tm WHERE tm.user_id = $1 LIMIT 1`,
      [userId]
    ).catch(() => ({ rowCount: 0, rows: [] }));
    const teamId = teamRow.rowCount > 0 ? teamRow.rows[0].team_id : null;

    // 4. 팀 중복 solve 확인
    if (teamId) {
      const teamSolve = await db.query(
        `SELECT id FROM solves WHERE team_id = $1 AND challenge_id = $2`,
        [teamId, challengeId]
      );
      if (teamSolve.rowCount > 0) {
        return renderChallengeView(req, res, challengeId, '팀에서 이미 해결한 문제입니다.', null);
      }
    }

    // 5. 정답 비교 (constant-time)
    const trimmedFlag = challenge.flag.trim();
    const isCorrect   = submittedFlag.length === trimmedFlag.length &&
      crypto.timingSafeEqual(Buffer.from(submittedFlag), Buffer.from(trimmedFlag));

    // 6. 동적 점수 계산
    const submittedAt  = new Date();
    const earnedPoints = isCorrect ? calcEarnedPoints(challenge, submittedAt) : 0;

    // 7. 트랜잭션
    await db.withTransaction(async (client) => {
      // 개인 제출 기록 (항상)
      await client.query(
        `INSERT INTO submissions (user_id, challenge_id, submitted_flag, is_correct, points_earned)
         VALUES ($1, $2, $3, $4, $5)`,
        [userId, challengeId, submittedFlag, isCorrect, earnedPoints]
      );

      if (isCorrect) {
        if (teamId) {
          // 팀 solve 기록
          await client.query(
            `INSERT INTO solves (team_id, challenge_id, solver_id, awarded_score)
             VALUES ($1, $2, $3, $4)`,
            [teamId, challengeId, userId, earnedPoints]
          );
          // 팀 점수 업데이트 (RETURNING으로 새 score 획득)
          const teamUpdate = await client.query(
            `UPDATE teams SET score = score + $1, updated_at = NOW() WHERE id = $2 RETURNING score`,
            [earnedPoints, teamId]
          );
          const newTeamScore = teamUpdate.rows[0].score;
          // 그래프용 score_events 기록
          await client.query(
            `INSERT INTO score_events (team_id, challenge_id, delta_score, total_score)
             VALUES ($1, $2, $3, $4)`,
            [teamId, challengeId, earnedPoints, newTeamScore]
          );
        } else {
          // 팀 없는 개인 점수 업데이트
          await client.query(
            `UPDATE users SET score = score + $1 WHERE id = $2`,
            [earnedPoints, userId]
          );
        }
        // 문제 solve_count 증가
        await client.query(
          `UPDATE challenges SET solve_count = solve_count + 1 WHERE id = $1`,
          [challengeId]
        );
      }
    });

    const eventType = isCorrect ? 'flag_submit_correct' : 'flag_submit_incorrect';
    audit.log(eventType, {
      userId, username: req.session.user.username, req,
      targetType: 'challenge', targetId: challengeId,
      detail: { points: isCorrect ? earnedPoints : undefined, teamId },
    });
    metrics.flagSubmissionsTotal.inc({ result: isCorrect ? 'correct' : 'incorrect' });

    return renderChallengeView(
      req, res, challengeId,
      isCorrect ? null : '틀렸습니다. 다시 시도해 보세요.',
      isCorrect ? `정답입니다! +${earnedPoints}점 획득` : null
    );

  } catch (err) {
    if (err.code === '23505') {
      return renderChallengeView(req, res, challengeId, '이미 해결한 문제입니다.', null);
    }
    console.error('[SUBMIT] submit:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ── GET /submissions ──────────────────────────────────────────
async function history(req, res) {
  try {
    const r = await db.query(
      `SELECT s.id, s.is_correct, s.submitted_at, s.points_earned,
              c.title AS challenge_title, c.points, c.category
       FROM submissions s
       JOIN challenges c ON s.challenge_id = c.id
       WHERE s.user_id = $1
       ORDER BY s.submitted_at DESC
       LIMIT 200`,
      [req.session.user.id]
    );
    return res.render('submissions/history', {
      title:       '제출 기록',
      user:        req.session.user,
      submissions: r.rows,
    });
  } catch (err) {
    console.error('[SUBMIT] history:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ── 내부 헬퍼 ─────────────────────────────────────────────────
async function renderChallengeView(req, res, challengeId, error, success) {
  try {
    const userId = req.session.user.id;
    const [r, solveInfo, rFiles, rTeamSolve] = await Promise.all([
      db.query(
        `SELECT c.id, c.title, c.description, c.category, c.points,
                c.min_points, c.decay_per_minute, c.release_at,
                c.solve_count, c.created_at,
                COALESCE(u.nickname, u.username, '(삭제된 계정)') AS author_name
         FROM challenges c
         LEFT JOIN users u ON c.author_id = u.id
         WHERE c.id = $1 AND c.is_visible = TRUE`,
        [challengeId]
      ),
      db.query(
        `SELECT COUNT(*) AS attempts,
                COALESCE(SUM(CASE WHEN is_correct THEN 1 ELSE 0 END), 0) AS correct
         FROM submissions WHERE user_id = $1 AND challenge_id = $2`,
        [userId, challengeId]
      ),
      db.query(
        `SELECT id, original_name, stored_name, file_size
         FROM challenge_files WHERE challenge_id = $1 ORDER BY created_at ASC`,
        [challengeId]
      ),
      // 팀 solve 확인 (팀원이 풀었는지)
      db.query(
        `SELECT 1 FROM solves sv
         JOIN team_members tm ON tm.team_id = sv.team_id
         WHERE sv.challenge_id = $1 AND tm.user_id = $2
         LIMIT 1`,
        [challengeId, userId]
      ).catch(() => ({ rowCount: 0 })),
    ]);
    if (!r.rowCount) return renderErr(res, 404, '문제를 찾을 수 없습니다.', req.session.user);

    const ch = r.rows[0];
    ch.current_points = calcCurrentPoints(ch);

    const userSolved = parseInt(solveInfo.rows[0].correct, 10) > 0;
    const teamSolved = rTeamSolve.rowCount > 0;

    return res.status(error && !success ? 400 : 200).render('challenges/show', {
      title:        ch.title,
      user:         req.session.user,
      challenge:    ch,
      files:        rFiles.rows,
      solved:       userSolved || teamSolved,
      teamSolved:   teamSolved && !userSolved,
      attemptCount: parseInt(solveInfo.rows[0].attempts, 10),
      error,
      success,
    });
  } catch (err) {
    console.error('[SUBMIT] renderChallengeView:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

module.exports = { submit, history };
