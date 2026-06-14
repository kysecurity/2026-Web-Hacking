'use strict';

const crypto = require('crypto');
const db     = require('../config/db');
const csrf   = require('../utils/csrf');

function renderErr(res, code, msg, user) {
  return res.status(code).render('error', { code, message: msg, user: user || null });
}

// 초대코드 생성: 20자 대문자 영숫자
function generateInviteCode() {
  return crypto.randomBytes(15).toString('base64url').toUpperCase().slice(0, 20).replace(/[^A-Z0-9]/g, '0').padEnd(20, '0');
}

// 팀명 검증
const TEAM_NAME_RE = /^[A-Za-z0-9가-힣 _\-\.]{2,50}$/;

// ── GET /teams ─────────────────────────────────────────────────
async function index(req, res) {
  const userId = req.session.user.id;
  try {
    // 현재 팀 확인
    const myTeamRow = await db.query(
      `SELECT t.id, t.name, t.description, t.score, t.max_members, t.owner_id, tm.role,
              (SELECT COUNT(*) FROM team_members WHERE team_id = t.id) AS member_count
       FROM team_members tm
       JOIN teams t ON t.id = tm.team_id
       WHERE tm.user_id = $1 AND t.is_active = TRUE`,
      [userId]
    );

    return res.render('teams/index', {
      title:     '팀',
      user:      req.session.user,
      csrfToken: csrf.generate(req),
      myTeam:    myTeamRow.rows[0] || null,
      error:     req.query.error  || null,
      success:   req.query.success || null,
    });
  } catch (err) {
    console.error('[TEAM] index:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ── POST /teams/create ─────────────────────────────────────────
async function createTeam(req, res) {
  const userId = req.session.user.id;
  const name   = (req.body.team_name || '').trim();
  const desc   = (req.body.description || '').trim().slice(0, 200);
  const maxMem = Math.min(20, Math.max(1, parseInt(req.body.max_members, 10) || 4));

  if (!TEAM_NAME_RE.test(name)) {
    return res.redirect('/teams?error=' + encodeURIComponent('팀명은 2~50자, 한글/영문/숫자/공백/_/-/. 만 가능합니다.'));
  }

  try {
    // 이미 팀 있는지 확인
    const existing = await db.query(
      `SELECT id FROM team_members WHERE user_id = $1 LIMIT 1`, [userId]
    );
    if (existing.rowCount > 0) {
      return res.redirect('/teams?error=' + encodeURIComponent('이미 팀에 소속되어 있습니다.'));
    }

    await db.withTransaction(async (client) => {
      const teamRes = await client.query(
        `INSERT INTO teams (name, owner_id, max_members, description)
         VALUES ($1, $2, $3, $4) RETURNING id`,
        [name, userId, maxMem, desc || null]
      );
      const teamId = teamRes.rows[0].id;
      await client.query(
        `INSERT INTO team_members (team_id, user_id, role) VALUES ($1, $2, 'owner')`,
        [teamId, userId]
      );
    });

    // 세션 팀명 업데이트
    req.session.user.teamName = name;
    return res.redirect('/teams/manage?success=' + encodeURIComponent('팀이 생성되었습니다.'));
  } catch (err) {
    if (err.code === '23505') {
      return res.redirect('/teams?error=' + encodeURIComponent('이미 사용 중인 팀명입니다.'));
    }
    console.error('[TEAM] createTeam:', err.message);
    return res.redirect('/teams?error=' + encodeURIComponent('팀 생성 중 오류가 발생했습니다.'));
  }
}

// ── POST /teams/join ───────────────────────────────────────────
async function joinTeam(req, res) {
  const userId = req.session.user.id;
  const code   = (req.body.invite_code || '').trim().toUpperCase();

  if (!code) {
    return res.redirect('/teams?error=' + encodeURIComponent('초대코드를 입력해주세요.'));
  }

  try {
    // 이미 팀 있는지 확인
    const existing = await db.query(
      `SELECT id FROM team_members WHERE user_id = $1 LIMIT 1`, [userId]
    );
    if (existing.rowCount > 0) {
      return res.redirect('/teams?error=' + encodeURIComponent('이미 팀에 소속되어 있습니다.'));
    }

    // 코드 유효성 조회
    const codeRow = await db.query(
      `SELECT tic.id, tic.team_id, tic.max_uses, tic.used_count, tic.expires_at,
              t.name AS team_name, t.max_members,
              (SELECT COUNT(*) FROM team_members WHERE team_id = t.id) AS member_count
       FROM team_invite_codes tic
       JOIN teams t ON t.id = tic.team_id
       WHERE tic.code_plain = $1 AND tic.is_active = TRUE AND t.is_active = TRUE`,
      [code]
    );

    if (!codeRow.rowCount) {
      return res.redirect('/teams?error=' + encodeURIComponent('유효하지 않은 초대코드입니다.'));
    }

    const inv = codeRow.rows[0];

    if (inv.expires_at && new Date(inv.expires_at) < new Date()) {
      return res.redirect('/teams?error=' + encodeURIComponent('만료된 초대코드입니다.'));
    }
    if (inv.max_uses !== null && inv.used_count >= inv.max_uses) {
      return res.redirect('/teams?error=' + encodeURIComponent('더 이상 사용할 수 없는 초대코드입니다.'));
    }
    if (parseInt(inv.member_count) >= inv.max_members) {
      return res.redirect('/teams?error=' + encodeURIComponent('팀 정원이 가득 찼습니다.'));
    }

    await db.withTransaction(async (client) => {
      await client.query(
        `INSERT INTO team_members (team_id, user_id, role) VALUES ($1, $2, 'member')`,
        [inv.team_id, userId]
      );
      await client.query(
        `UPDATE team_invite_codes SET used_count = used_count + 1 WHERE id = $1`,
        [inv.id]
      );
    });

    req.session.user.teamName = inv.team_name;
    return res.redirect('/teams/manage?success=' + encodeURIComponent(`"${inv.team_name}" 팀에 가입했습니다.`));
  } catch (err) {
    if (err.code === '23505') {
      return res.redirect('/teams?error=' + encodeURIComponent('이미 팀에 소속되어 있습니다.'));
    }
    console.error('[TEAM] joinTeam:', err.message);
    return res.redirect('/teams?error=' + encodeURIComponent('팀 가입 중 오류가 발생했습니다.'));
  }
}

// ── GET /teams/manage ──────────────────────────────────────────
async function manageTeam(req, res) {
  const userId = req.session.user.id;
  try {
    const teamRow = await db.query(
      `SELECT t.id, t.name, t.description, t.score, t.max_members, t.owner_id, t.created_at,
              tm.role,
              (SELECT COUNT(*) FROM team_members WHERE team_id = t.id) AS member_count
       FROM team_members tm
       JOIN teams t ON t.id = tm.team_id
       WHERE tm.user_id = $1 AND t.is_active = TRUE`,
      [userId]
    );

    if (!teamRow.rowCount) {
      return res.redirect('/teams');
    }

    const team = teamRow.rows[0];
    const isOwner = team.role === 'owner';

    const [membersRes, codesRes, solvesRes] = await Promise.all([
      db.query(
        `SELECT u.id, u.username, u.nickname, tm.role, tm.joined_at
         FROM team_members tm
         JOIN users u ON u.id = tm.user_id
         WHERE tm.team_id = $1
         ORDER BY tm.role DESC, tm.joined_at ASC`,
        [team.id]
      ),
      isOwner ? db.query(
        `SELECT id, code_plain, is_active, max_uses, used_count, expires_at, created_at
         FROM team_invite_codes WHERE team_id = $1 ORDER BY created_at DESC LIMIT 10`,
        [team.id]
      ) : { rows: [] },
      db.query(
        `SELECT c.title, c.category, s.awarded_score, s.solved_at,
                u.username AS solver_username, u.nickname AS solver_nickname
         FROM solves s
         JOIN challenges c ON c.id = s.challenge_id
         LEFT JOIN users u ON u.id = s.solver_id
         WHERE s.team_id = $1
         ORDER BY s.solved_at DESC`,
        [team.id]
      ),
    ]);

    return res.render('teams/manage', {
      title:     `팀: ${team.name}`,
      user:      req.session.user,
      csrfToken: csrf.generate(req),
      team,
      isOwner,
      members:   membersRes.rows,
      inviteCodes: codesRes.rows || [],
      solves:    solvesRes.rows,
      error:     req.query.error   || null,
      success:   req.query.success || null,
    });
  } catch (err) {
    console.error('[TEAM] manageTeam:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ── POST /teams/invite-code ────────────────────────────────────
async function generateInviteCodeAction(req, res) {
  const userId  = req.session.user.id;
  const maxUses = req.body.max_uses ? parseInt(req.body.max_uses, 10) || null : null;
  const expiresHours = req.body.expires_hours ? parseInt(req.body.expires_hours, 10) : null;

  try {
    const ownerCheck = await db.query(
      `SELECT team_id FROM team_members WHERE user_id = $1 AND role = 'owner' LIMIT 1`, [userId]
    );
    if (!ownerCheck.rowCount) {
      return res.redirect('/teams/manage?error=' + encodeURIComponent('팀장만 초대코드를 생성할 수 있습니다.'));
    }

    const teamId   = ownerCheck.rows[0].team_id;
    const code     = generateInviteCode();
    const expiresAt = expiresHours ? new Date(Date.now() + expiresHours * 3600000) : null;

    await db.query(
      `INSERT INTO team_invite_codes (team_id, code_plain, max_uses, expires_at, created_by)
       VALUES ($1, $2, $3, $4, $5)`,
      [teamId, code, maxUses, expiresAt, userId]
    );

    return res.redirect('/teams/manage?success=' + encodeURIComponent('초대코드가 생성되었습니다: ' + code));
  } catch (err) {
    console.error('[TEAM] generateCode:', err.message);
    return res.redirect('/teams/manage?error=' + encodeURIComponent('초대코드 생성 중 오류가 발생했습니다.'));
  }
}

// ── POST /teams/invite-code/:codeId/deactivate ─────────────────
async function deactivateInviteCode(req, res) {
  const userId = req.session.user.id;
  const codeId = parseInt(req.params.codeId, 10);

  try {
    const r = await db.query(
      `UPDATE team_invite_codes tic
       SET is_active = FALSE
       FROM team_members tm
       WHERE tic.id = $1 AND tic.team_id = tm.team_id AND tm.user_id = $2 AND tm.role = 'owner'
       RETURNING tic.id`,
      [codeId, userId]
    );
    if (!r.rowCount) {
      return res.redirect('/teams/manage?error=' + encodeURIComponent('코드를 비활성화할 권한이 없습니다.'));
    }
    return res.redirect('/teams/manage?success=' + encodeURIComponent('초대코드가 비활성화되었습니다.'));
  } catch (err) {
    console.error('[TEAM] deactivateCode:', err.message);
    return res.redirect('/teams/manage?error=' + encodeURIComponent('오류가 발생했습니다.'));
  }
}

// ── POST /teams/kick ───────────────────────────────────────────
async function kickMember(req, res) {
  const ownerId  = req.session.user.id;
  const targetId = parseInt(req.body.target_user_id, 10);

  if (!targetId || targetId === ownerId) {
    return res.redirect('/teams/manage?error=' + encodeURIComponent('잘못된 요청입니다.'));
  }

  try {
    const r = await db.query(
      `DELETE FROM team_members tm
       USING team_members owner_tm
       WHERE tm.user_id = $1
         AND tm.team_id = owner_tm.team_id
         AND owner_tm.user_id = $2
         AND owner_tm.role = 'owner'
         AND tm.role = 'member'
       RETURNING tm.user_id`,
      [targetId, ownerId]
    );
    if (!r.rowCount) {
      return res.redirect('/teams/manage?error=' + encodeURIComponent('추방할 수 없습니다.'));
    }
    return res.redirect('/teams/manage?success=' + encodeURIComponent('팀원이 추방되었습니다.'));
  } catch (err) {
    console.error('[TEAM] kick:', err.message);
    return res.redirect('/teams/manage?error=' + encodeURIComponent('오류가 발생했습니다.'));
  }
}

// ── POST /teams/leave ──────────────────────────────────────────
async function leaveTeam(req, res) {
  const userId = req.session.user.id;

  try {
    const myRow = await db.query(
      `SELECT tm.team_id, tm.role FROM team_members tm WHERE tm.user_id = $1 LIMIT 1`, [userId]
    );
    if (!myRow.rowCount) return res.redirect('/teams');

    const { team_id: teamId, role } = myRow.rows[0];

    if (role === 'owner') {
      // 팀장: 다른 멤버 있으면 이전, 없으면 해체
      const others = await db.query(
        `SELECT user_id FROM team_members WHERE team_id = $1 AND user_id != $2 AND role = 'member' ORDER BY joined_at ASC LIMIT 1`,
        [teamId, userId]
      );

      await db.withTransaction(async (client) => {
        if (others.rowCount > 0) {
          const newOwnerId = others.rows[0].user_id;
          await client.query(
            `UPDATE team_members SET role = 'owner' WHERE team_id = $1 AND user_id = $2`,
            [teamId, newOwnerId]
          );
          await client.query(
            `UPDATE teams SET owner_id = $1 WHERE id = $2`, [newOwnerId, teamId]
          );
        } else {
          // 마지막 멤버 → 팀 해체
          await client.query(`DELETE FROM team_members WHERE team_id = $1`, [teamId]);
          await client.query(`UPDATE teams SET is_active = FALSE WHERE id = $1`, [teamId]);
        }
        await client.query(`DELETE FROM team_members WHERE user_id = $1`, [userId]);
      });
    } else {
      await db.query(`DELETE FROM team_members WHERE user_id = $1`, [userId]);
    }

    req.session.user.teamName = null;
    return res.redirect('/teams?success=' + encodeURIComponent('팀에서 탈퇴했습니다.'));
  } catch (err) {
    console.error('[TEAM] leave:', err.message);
    return res.redirect('/teams/manage?error=' + encodeURIComponent('오류가 발생했습니다.'));
  }
}

// ── POST /teams/dissolve ───────────────────────────────────────
async function dissolveTeam(req, res) {
  const userId = req.session.user.id;

  try {
    const ownerCheck = await db.query(
      `SELECT team_id FROM team_members WHERE user_id = $1 AND role = 'owner' LIMIT 1`, [userId]
    );
    if (!ownerCheck.rowCount) return res.redirect('/teams');

    const teamId = ownerCheck.rows[0].team_id;

    await db.withTransaction(async (client) => {
      await client.query(`DELETE FROM team_members WHERE team_id = $1`, [teamId]);
      await client.query(`UPDATE teams SET is_active = FALSE WHERE id = $1`, [teamId]);
    });

    req.session.user.teamName = null;
    return res.redirect('/teams?success=' + encodeURIComponent('팀이 해체되었습니다.'));
  } catch (err) {
    console.error('[TEAM] dissolve:', err.message);
    return res.redirect('/teams/manage?error=' + encodeURIComponent('팀 해체 중 오류가 발생했습니다.'));
  }
}

module.exports = {
  index,
  createTeam,
  joinTeam,
  manageTeam,
  generateInviteCodeAction,
  deactivateInviteCode,
  kickMember,
  leaveTeam,
  dissolveTeam,
};
