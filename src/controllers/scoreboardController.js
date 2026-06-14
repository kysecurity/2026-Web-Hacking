'use strict';

const db      = require('../config/db');
const metrics = require('../services/metrics');

function renderErr(res, code, msg, user) {
  return res.status(code).render('error', { code, message: msg, user: user || null });
}

const COLORS = [
  '#58a6ff','#f78166','#56d364','#e3b341','#bc8cff',
  '#ff7b72','#79c0ff','#7ee787','#ffa657','#d2a8ff',
];

// ── CTF 설정 로드 ─────────────────────────────────────────────
async function loadSettings() {
  const r = await db.query('SELECT key, value FROM ctf_settings').catch(() => ({ rows: [] }));
  const cfg = {};
  for (const row of r.rows) cfg[row.key] = row.value || null;
  return cfg;
}

// ── 팀 랭킹 (freeze 적용 가능) ────────────────────────────────
async function fetchTeamRanking(cutoff) {
  if (cutoff) {
    return db.query(
      `SELECT t.id, t.name AS team_name,
              COALESCE(SUM(se.delta_score) FILTER (WHERE se.event_at <= $1), 0)::INTEGER AS score,
              COUNT(DISTINCT s.challenge_id) FILTER (WHERE s.solved_at <= $1)::INTEGER AS solve_count,
              MIN(s.solved_at) FILTER (WHERE s.solved_at <= $1) AS last_solve
       FROM teams t
       LEFT JOIN score_events se ON se.team_id = t.id
       LEFT JOIN solves s        ON s.team_id  = t.id
       WHERE t.is_active = TRUE
       GROUP BY t.id
       HAVING COALESCE(SUM(se.delta_score) FILTER (WHERE se.event_at <= $1), 0) > 0
       ORDER BY score DESC, last_solve ASC NULLS LAST
       LIMIT 50`,
      [cutoff]
    );
  }
  return db.query(
    `SELECT t.id, t.name AS team_name, t.score,
            COUNT(s.id)::INTEGER AS solve_count,
            MAX(s.solved_at)     AS last_solve
     FROM teams t
     LEFT JOIN solves s ON s.team_id = t.id
     WHERE t.is_active = TRUE AND t.score > 0
     GROUP BY t.id
     ORDER BY t.score DESC, last_solve ASC NULLS LAST
     LIMIT 50`
  );
}

// ── 개인 랭킹 fallback (팀이 없을 때) ────────────────────────
async function fetchIndividualRanking() {
  return db.query(
    `SELECT u.id, u.username, COALESCE(u.nickname, u.username) AS team_name, u.score,
            COUNT(s.id)::INTEGER AS solve_count,
            MAX(s.submitted_at) AS last_solve
     FROM users u
     LEFT JOIN submissions s ON s.user_id = u.id AND s.is_correct = TRUE
     WHERE u.is_banned = FALSE AND u.role = 'player' AND u.score > 0
       AND NOT EXISTS (SELECT 1 FROM team_members tm WHERE tm.user_id = u.id)
     GROUP BY u.id
     ORDER BY u.score DESC, last_solve ASC NULLS LAST
     LIMIT 50`
  );
}

// ── 차트 데이터 빌드 (CTFd 스타일 — 실제 시간 비례) ─────────
// · {x: timestamp_ms, y: score} 형식 사용
// · 각 팀의 선은 마지막 solve 시점에서 정확히 끊어짐
// · x축이 실제 시간 기반이므로 공백 구간이 비례하게 표현됨
async function buildChartData(topTeams, cutoff) {
  if (!topTeams.length) return { datasets: [], rankDatasets: [] };

  const topIds = topTeams.map(t => t.id);

  const evQ = cutoff
    ? `SELECT team_id, event_at, total_score FROM score_events
       WHERE team_id = ANY($1) AND event_at <= $2 ORDER BY event_at ASC`
    : `SELECT team_id, event_at, total_score FROM score_events
       WHERE team_id = ANY($1) ORDER BY event_at ASC`;
  const evRows = await db.query(evQ, cutoff ? [topIds, cutoff] : [topIds]);

  if (!evRows.rowCount) return { datasets: [], rankDatasets: [] };

  // 팀별 이벤트 (ms 오름차순 정렬)
  const evByTeam = {};
  for (const id of topIds) evByTeam[id] = [];
  for (const ev of evRows.rows) {
    if (evByTeam[ev.team_id] !== undefined) {
      evByTeam[ev.team_id].push({
        ms: new Date(ev.event_at).getTime(),
        y:  Number(ev.total_score),
      });
    }
  }

  const allMs    = [...new Set(evRows.rows.map(e => new Date(e.event_at).getTime()))].sort((a, b) => a - b);
  const originMs = allMs[0] - 60_000;  // 첫 이벤트 1분 전

  const teamNameMap = {};
  for (const t of topTeams) teamNameMap[t.id] = t.team_name;

  // ── Score datasets ────────────────────────────────────────
  // · 시작점 (originMs, 0) + 각 solve 이벤트만 포함
  // · 마지막 solve에서 선 끊어짐 → 팀이 멈춰있는 게 시각적으로 명확
  const datasets = topIds.map((id, i) => {
    const evs  = evByTeam[id];
    const data = [
      { x: originMs, y: 0 },
      ...evs.map(e => ({ x: e.ms, y: e.y })),
    ];
    const pointRadii = data.map((_, idx) => idx === 0 ? 0 : 4);
    return {
      label:                teamNameMap[id] || `Team ${id}`,
      data,
      borderColor:          COLORS[i % COLORS.length],
      backgroundColor:      COLORS[i % COLORS.length] + '18',
      tension:              0,
      borderWidth:          2.5,
      pointRadius:          pointRadii,
      pointHoverRadius:     6,
      pointBackgroundColor: COLORS[i % COLORS.length],
      fill:                 false,
    };
  });

  // ── Rank datasets ─────────────────────────────────────────
  // · 각 팀의 solve 시점마다 해당 시점 기준 순위 계산
  const rankDatasets = topIds.map((id, i) => {
    const evs  = evByTeam[id];
    const data = [];

    for (const ev of evs) {
      // 이 시점 각 팀의 누적 점수
      const snap = topIds.map(tid => {
        let sc = 0;
        for (const e of evByTeam[tid]) {
          if (e.ms <= ev.ms) sc = e.y;
          else break;
        }
        return { tid, sc };
      }).sort((a, b) => b.sc - a.sc);

      let rank = 1;
      for (let j = 0; j < snap.length; j++) {
        if (j > 0 && snap[j].sc < snap[j - 1].sc) rank = j + 1;
        if (snap[j].tid === id) {
          data.push({ x: ev.ms, y: ev.y > 0 ? rank : null });
          break;
        }
      }
    }

    return {
      label:       teamNameMap[id] || `Team ${id}`,
      data:        [{ x: originMs, y: null }, ...data],
      borderColor: COLORS[i % COLORS.length],
      tension:     0,
      borderWidth: 2,
      pointRadius: [0, ...data.map(() => 3)],
      fill:        false,
      spanGaps:    true,
    };
  });

  return { datasets, rankDatasets };
}

// ── GET /scoreboard ───────────────────────────────────────────
async function page(req, res) {
  try {
    const isAdmin = req.session?.user?.role === 'admin';
    const cfg     = await loadSettings();

    const freezeAt = cfg.scoreboard_freeze_at ? new Date(cfg.scoreboard_freeze_at) : null;
    const cutoff   = (!isAdmin && freezeAt && freezeAt < new Date()) ? freezeAt : null;
    const isFrozen = !!cutoff;

    let rankResult = await fetchTeamRanking(cutoff);
    let ranking    = rankResult.rows;
    let isTeamMode = true;

    if (!ranking.length) {
      const indRes = await fetchIndividualRanking();
      ranking    = indRes.rows;
      isTeamMode = false;
    }

    // 팀 멤버 목록 (expand 기능용) — 팀전일 때만
    if (isTeamMode && ranking.length > 0) {
      const teamIds = ranking.map(r => r.id).filter(Boolean);
      const memRes  = await db.query(
        `SELECT tm.team_id, COALESCE(u.nickname, u.username) AS display_name
         FROM team_members tm
         JOIN users u ON u.id = tm.user_id
         WHERE tm.team_id = ANY($1)
         ORDER BY tm.team_id`,
        [teamIds]
      ).catch(() => ({ rows: [] }));
      const membersByTeam = {};
      for (const row of memRes.rows) {
        if (!membersByTeam[row.team_id]) membersByTeam[row.team_id] = [];
        membersByTeam[row.team_id].push(row.display_name);
      }
      ranking = ranking.map(r => ({ ...r, members: membersByTeam[r.id] || [] }));
    }

    // 최근 solve 피드 (solver 닉네임 포함)
    const recentQ = cutoff
      ? `SELECT s.solved_at, t.name AS team_name, c.title AS challenge_title,
                c.category, s.awarded_score,
                COALESCE(solver.nickname, solver.username) AS solver_name
         FROM solves s
         JOIN teams t      ON t.id = s.team_id
         JOIN challenges c ON c.id = s.challenge_id
         LEFT JOIN LATERAL (
           SELECT u2.nickname, u2.username
           FROM submissions sub
           JOIN users u2 ON u2.id = sub.user_id
           WHERE sub.challenge_id = s.challenge_id
             AND sub.is_correct = TRUE
             AND EXISTS (
               SELECT 1 FROM team_members tm2
               WHERE tm2.user_id = sub.user_id AND tm2.team_id = s.team_id
             )
           ORDER BY sub.submitted_at ASC LIMIT 1
         ) solver ON true
         WHERE s.solved_at <= $1
         ORDER BY s.solved_at DESC LIMIT 20`
      : `SELECT s.solved_at, t.name AS team_name, c.title AS challenge_title,
                c.category, s.awarded_score,
                COALESCE(solver.nickname, solver.username) AS solver_name
         FROM solves s
         JOIN teams t      ON t.id = s.team_id
         JOIN challenges c ON c.id = s.challenge_id
         LEFT JOIN LATERAL (
           SELECT u2.nickname, u2.username
           FROM submissions sub
           JOIN users u2 ON u2.id = sub.user_id
           WHERE sub.challenge_id = s.challenge_id
             AND sub.is_correct = TRUE
             AND EXISTS (
               SELECT 1 FROM team_members tm2
               WHERE tm2.user_id = sub.user_id AND tm2.team_id = s.team_id
             )
           ORDER BY sub.submitted_at ASC LIMIT 1
         ) solver ON true
         ORDER BY s.solved_at DESC LIMIT 20`;
    const recentSolves = await db.query(recentQ, cutoff ? [cutoff] : []).catch(() => ({ rows: [] }));

    metrics.scoreboardViewsTotal.inc();
    return res.render('scoreboard', {
      title:        '스코어보드',
      user:         req.session?.user || null,
      ranking,
      isTeamMode,
      isFrozen,
      freezeAt:     isFrozen ? freezeAt.toISOString() : null,
      recentSolves: recentSolves.rows,
      ctfStart:     cfg.ctf_start_at || null,
      ctfEnd:       cfg.ctf_end_at   || null,
    });
  } catch (err) {
    console.error('[SCOREBOARD] page:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session?.user);
  }
}

// ── GET /scoreboard/data (JSON) ───────────────────────────────
async function data(req, res) {
  try {
    const isAdmin  = req.session?.user?.role === 'admin';
    const cfg      = await loadSettings();
    const freezeAt = cfg.scoreboard_freeze_at ? new Date(cfg.scoreboard_freeze_at) : null;
    const cutoff   = (!isAdmin && freezeAt && freezeAt < new Date()) ? freezeAt : null;

    const rankResult = await fetchTeamRanking(cutoff);
    const chartData  = await buildChartData(rankResult.rows.slice(0, 10), cutoff);

    return res.json({
      ...chartData,
      meta: {
        frozen:   !!cutoff,
        freezeAt: freezeAt?.toISOString() || null,
        ctfStart: cfg.ctf_start_at || null,
        ctfEnd:   cfg.ctf_end_at   || null,
      },
    });
  } catch (err) {
    console.error('[SCOREBOARD] data:', err.message);
    return res.status(500).json({ error: 'server error' });
  }
}

module.exports = { page, data };
