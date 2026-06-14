'use strict';

const express = require('express');
const router  = express.Router();
const { isAuthenticated } = require('../middleware/auth');
const db = require('../config/db');

// ── GET / ─────────────────────────────────────────────────
router.get('/', async (req, res) => {
  let stats = null;
  try {
    const r = await db.query(
      `SELECT
         (SELECT COUNT(*)::int FROM challenges WHERE is_visible = TRUE)                 AS challenges,
         (SELECT COUNT(*)::int FROM users WHERE role = 'player' AND is_banned = FALSE) AS players,
         (SELECT COUNT(*)::int FROM solves)                                             AS solves,
         (SELECT COUNT(*)::int FROM teams)                                              AS teams`
    );
    stats = r.rows[0];
  } catch (err) {
    console.error('[INDEX] stats 쿼리 실패:', err.message);
  }

  return res.render('index', {
    title: '건양대학교 CTF',
    user:  req.session.user || null,
    stats,
  });
});

// ── GET /dashboard ────────────────────────────────────────
router.get('/dashboard', isAuthenticated, async (req, res) => {
  const { id: userId, role } = req.session.user;

  try {
    if (role === 'player') {
      // ── 플레이어 대시보드 ──────────────────────────────
      const [statsR, totalR, solveR, rankR] = await Promise.all([
        // 개인 점수 + 제출 수
        db.query(
          `SELECT u.score,
                  COUNT(DISTINCT s.id)                                      AS total_subs,
                  COUNT(DISTINCT s.challenge_id) FILTER (WHERE s.is_correct) AS solved
           FROM users u
           LEFT JOIN submissions s ON s.user_id = u.id
           WHERE u.id = $1
           GROUP BY u.id`,
          [userId]
        ),
        // 전체 공개 문제 수
        db.query('SELECT COUNT(*) AS cnt FROM challenges WHERE is_visible = TRUE', []),
        // 최근 5개 정답
        db.query(
          `SELECT c.title, c.points, c.category, s.submitted_at
           FROM submissions s
           JOIN challenges c ON s.challenge_id = c.id
           WHERE s.user_id = $1 AND s.is_correct = TRUE
           ORDER BY s.submitted_at DESC LIMIT 5`,
          [userId]
        ),
        // 내 순위 (player 중 나보다 점수 높은 수 + 1)
        db.query(
          `SELECT COUNT(*) + 1 AS rank
           FROM users
           WHERE score > (SELECT score FROM users WHERE id = $1)
             AND role = 'player' AND is_banned = FALSE`,
          [userId]
        ),
      ]);

      const stats = statsR.rows[0] || {};
      return res.render('dashboard', {
        title: '대시보드',
        user:  req.session.user,
        isOperator: false,
        playerStats: {
          score:   parseInt(stats.score || 0, 10),
          solved:  parseInt(stats.solved || 0, 10),
          total:   parseInt(totalR.rows[0].cnt, 10),
          subs:    parseInt(stats.total_subs || 0, 10),
          rank:    parseInt(rankR.rows[0].rank, 10),
        },
        recentSolves: solveR.rows,
        systemStats:  null,
        recentActivity: [],
      });

    } else {
      // ── 운영진/관리자 대시보드 ─────────────────────────
      const [sysR, activityR] = await Promise.all([
        db.query(
          `SELECT
             (SELECT COUNT(*) FROM users WHERE role = 'player' AND is_banned = FALSE) AS players,
             (SELECT COUNT(*) FROM challenges WHERE is_visible = TRUE)                AS visible_challenges,
             (SELECT COUNT(*) FROM challenges)                                        AS total_challenges,
             (SELECT COUNT(*) FROM submissions WHERE is_correct = TRUE)               AS total_solves,
             (SELECT COUNT(*) FROM submissions)                                       AS total_subs`,
          []
        ),
        db.query(
          `SELECT u.username, c.title, c.points, c.category, s.submitted_at
           FROM submissions s
           JOIN users u ON s.user_id = u.id
           JOIN challenges c ON s.challenge_id = c.id
           WHERE s.is_correct = TRUE
           ORDER BY s.submitted_at DESC LIMIT 10`,
          []
        ),
      ]);

      return res.render('dashboard', {
        title: '운영자 대시보드',
        user:  req.session.user,
        isOperator: true,
        playerStats:    null,
        recentSolves:   [],
        systemStats:    sysR.rows[0],
        recentActivity: activityR.rows,
      });
    }
  } catch (err) {
    console.error('[DASHBOARD] error:', err.message);
    return res.status(500).render('error', {
      code:    500,
      message: '서버 오류가 발생했습니다.',
      user:    req.session.user,
    });
  }
});

module.exports = router;
