'use strict';

const db          = require('../config/db');
const audit       = require('../services/auditLogger');
const metrics     = require('../services/metrics');
const resetSvc    = require('../services/passwordResetService');
const csrf        = require('../utils/csrf');
const ctfSettings = require('../services/ctfSettings');

function renderErr(res, code, msg, user) {
  return res.status(code).render('error', { code, message: msg, user: user || null });
}

// ── 공통: 사유 필수 검증 ──────────────────────────────────
function requireReason(reason) {
  return typeof reason === 'string' && reason.trim().length >= 2;
}

// ════════════════════════════════════════════════════════════
// GET /admin/users  — 사용자 목록
// ════════════════════════════════════════════════════════════
async function userList(req, res) {
  try {
    audit.log('admin_view_users', {
      userId: req.session.user.id, username: req.session.user.username, req,
    });

    const { q = '', role: roleFilter = '', banned: bannedFilter = '' } = req.query;

    let where = 'WHERE 1=1';
    const params = [];
    let idx = 1;

    if (q.trim()) {
      where += ` AND (u.username ILIKE $${idx} OR u.email ILIKE $${idx})`;
      params.push(`%${q.trim()}%`);
      idx++;
    }
    if (roleFilter) {
      where += ` AND u.role = $${idx}`;
      params.push(roleFilter);
      idx++;
    }
    if (bannedFilter === '1') {
      where += ` AND u.is_banned = TRUE`;
    } else if (bannedFilter === '0') {
      where += ` AND u.is_banned = FALSE`;
    }

    const r = await db.query(
      `SELECT u.id, u.username, u.email, u.role, u.is_banned, u.score, u.created_at,
              (SELECT COUNT(*) FROM submissions s WHERE s.user_id = u.id AND s.is_correct = TRUE) AS solve_count
       FROM users u
       ${where}
       ORDER BY u.created_at DESC
       LIMIT 200`,
      params
    );

    return res.render('admin/users', {
      title:        '사용자 관리',
      user:         req.session.user,
      users:        r.rows,
      q,
      roleFilter,
      bannedFilter,
      flash:        req.query.flash || null,
      flashType:    req.query.flashType || 'success',
      _csrf:        csrf.generate(req),
    });
  } catch (err) {
    console.error('[ADMIN] userList:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ════════════════════════════════════════════════════════════
// POST /admin/users/:id/ban  — 계정 정지
// ════════════════════════════════════════════════════════════
async function banUser(req, res) {
  const targetId = parseInt(req.params.id, 10);
  const reason   = (req.body.reason || '').trim();
  const adminId  = req.session.user.id;

  if (!requireReason(reason)) {
    return res.redirect(`/admin/users?flash=${encodeURIComponent('사유를 입력해주세요.')}&flashType=danger`);
  }

  // 자기 자신 정지 차단
  if (targetId === adminId) {
    return res.redirect(`/admin/users?flash=${encodeURIComponent('자기 자신의 계정을 정지할 수 없습니다.')}&flashType=danger`);
  }

  try {
    const r = await db.query(
      `UPDATE users SET is_banned = TRUE, updated_at = NOW()
       WHERE id = $1 AND is_banned = FALSE
       RETURNING username, role`,
      [targetId]
    );
    if (!r.rowCount) {
      return res.redirect(`/admin/users?flash=${encodeURIComponent('대상 계정을 찾을 수 없거나 이미 정지되어 있습니다.')}&flashType=danger`);
    }

    audit.log('admin_ban_user', {
      userId: adminId, username: req.session.user.username, req,
      targetType: 'user', targetId,
      detail: { target_username: r.rows[0].username, reason },
    });

    metrics.adminActionsTotal.inc({ action: 'ban' });
    return res.redirect(`/admin/users?flash=${encodeURIComponent(`${r.rows[0].username} 계정을 정지했습니다.`)}&flashType=success`);
  } catch (err) {
    console.error('[ADMIN] banUser:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ════════════════════════════════════════════════════════════
// POST /admin/users/:id/unban  — 계정 정지 해제
// ════════════════════════════════════════════════════════════
async function unbanUser(req, res) {
  const targetId = parseInt(req.params.id, 10);
  const reason   = (req.body.reason || '').trim();

  if (!requireReason(reason)) {
    return res.redirect(`/admin/users?flash=${encodeURIComponent('사유를 입력해주세요.')}&flashType=danger`);
  }

  try {
    const r = await db.query(
      `UPDATE users SET is_banned = FALSE, updated_at = NOW()
       WHERE id = $1 AND is_banned = TRUE
       RETURNING username`,
      [targetId]
    );
    if (!r.rowCount) {
      return res.redirect(`/admin/users?flash=${encodeURIComponent('대상 계정을 찾을 수 없거나 이미 활성 상태입니다.')}&flashType=danger`);
    }

    audit.log('admin_unban_user', {
      userId: req.session.user.id, username: req.session.user.username, req,
      targetType: 'user', targetId,
      detail: { target_username: r.rows[0].username, reason },
    });

    metrics.adminActionsTotal.inc({ action: 'unban' });
    return res.redirect(`/admin/users?flash=${encodeURIComponent(`${r.rows[0].username} 계정 정지를 해제했습니다.`)}&flashType=success`);
  } catch (err) {
    console.error('[ADMIN] unbanUser:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ════════════════════════════════════════════════════════════
// POST /admin/users/:id/role  — role 변경
// ════════════════════════════════════════════════════════════
async function changeRole(req, res) {
  const targetId  = parseInt(req.params.id, 10);
  const newRole   = (req.body.role || '').trim();
  const reason    = (req.body.reason || '').trim();
  const adminId   = req.session.user.id;
  const VALID_ROLES = ['player', 'operator', 'admin'];

  if (!VALID_ROLES.includes(newRole)) {
    return res.redirect(`/admin/users?flash=${encodeURIComponent('유효하지 않은 role입니다.')}&flashType=danger`);
  }
  if (!requireReason(reason)) {
    return res.redirect(`/admin/users?flash=${encodeURIComponent('사유를 입력해주세요.')}&flashType=danger`);
  }
  // 자기 자신 role 변경 차단
  if (targetId === adminId) {
    return res.redirect(`/admin/users?flash=${encodeURIComponent('자기 자신의 권한을 변경할 수 없습니다.')}&flashType=danger`);
  }

  try {
    const target = await db.query(
      'SELECT id, username, role FROM users WHERE id = $1',
      [targetId]
    );
    if (!target.rowCount) {
      return res.redirect(`/admin/users?flash=${encodeURIComponent('대상 계정을 찾을 수 없습니다.')}&flashType=danger`);
    }

    // 마지막 admin 강등 보호
    if (target.rows[0].role === 'admin' && newRole !== 'admin') {
      const adminCount = await db.query(
        `SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_banned = FALSE`
      );
      if (parseInt(adminCount.rows[0].count, 10) <= 1) {
        return res.redirect(`/admin/users?flash=${encodeURIComponent('플랫폼에 admin이 최소 1명 이상 있어야 합니다. 다른 admin을 먼저 지정하세요.')}&flashType=danger`);
      }
    }

    await db.query(
      'UPDATE users SET role = $1, updated_at = NOW() WHERE id = $2',
      [newRole, targetId]
    );

    audit.log('admin_change_role', {
      userId: adminId, username: req.session.user.username, req,
      targetType: 'user', targetId,
      detail: {
        target_username: target.rows[0].username,
        old_role: target.rows[0].role,
        new_role: newRole,
        reason,
      },
    });

    metrics.adminActionsTotal.inc({ action: 'role_change' });
    return res.redirect(`/admin/users?flash=${encodeURIComponent(`${target.rows[0].username}의 권한을 ${newRole}로 변경했습니다.`)}&flashType=success`);
  } catch (err) {
    console.error('[ADMIN] changeRole:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ════════════════════════════════════════════════════════════
// POST /admin/users/:id/reset-password  — 비밀번호 강제 초기화
// ════════════════════════════════════════════════════════════
async function forcePasswordReset(req, res) {
  const targetId = parseInt(req.params.id, 10);
  const reason   = (req.body.reason || '').trim();

  if (!requireReason(reason)) {
    return res.redirect(`/admin/users?flash=${encodeURIComponent('사유를 입력해주세요.')}&flashType=danger`);
  }

  try {
    const target = await db.query(
      'SELECT id, username, email FROM users WHERE id = $1 AND is_banned = FALSE',
      [targetId]
    );
    if (!target.rowCount) {
      return res.redirect(`/admin/users?flash=${encodeURIComponent('대상 계정을 찾을 수 없습니다.')}&flashType=danger`);
    }

    const { username } = target.rows[0];

    // userId 기준으로 직접 토큰 발급 (이메일 없는 계정도 지원)
    const { issued, rawToken } = await resetSvc.requestResetById(
      targetId,
      req.ip,
      req.headers['user-agent']
    );

    audit.log('admin_force_password_reset', {
      userId: req.session.user.id, username: req.session.user.username, req,
      targetType: 'user', targetId,
      detail: { target_username: username, reason },
    });

    if (!issued || !rawToken) {
      return res.redirect(`/admin/users?flash=${encodeURIComponent('초기화 토큰 발급에 실패했습니다.')}&flashType=danger`);
    }

    const baseUrl  = `${req.protocol}://${req.get('host')}`;
    const resetUrl = `${baseUrl}/auth/reset-password/${rawToken}`;

    // reset URL을 화면에 표시 (B안)
    return res.render('admin/reset-url', {
      title:       '비밀번호 초기화',
      user:        req.session.user,
      targetUser:  { id: targetId, username },
      resetUrl,
      reason,
    });
  } catch (err) {
    console.error('[ADMIN] forcePasswordReset:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ════════════════════════════════════════════════════════════
// GET /admin/audit  — 감사 로그 열람
// ════════════════════════════════════════════════════════════

// 민감 작업 이벤트 (상단 강조 표시)
const SENSITIVE_EVENTS = new Set([
  'admin_ban_user', 'admin_unban_user', 'admin_change_role',
  'admin_force_password_reset', 'admin_invalidate_submission',
  'admin_delete_challenge', 'admin_adjust_score',
  'login_fail', 'password_reset', 'password_change',
]);

async function auditLogList(req, res) {
  try {
    // 감사 로그 열람 자체도 기록
    audit.log('admin_view_audit', {
      userId: req.session.user.id, username: req.session.user.username, req,
    });

    const { event = '', page: pageStr = '1' } = req.query;
    const PAGE_SIZE = 50;
    const page = Math.max(1, parseInt(pageStr, 10) || 1);
    const offset = (page - 1) * PAGE_SIZE;

    let where = 'WHERE 1=1';
    const params = [];
    let idx = 1;

    if (event.trim()) {
      where += ` AND event_type = $${idx}`;
      params.push(event.trim());
      idx++;
    }

    const [rLogs, rCount, rEventTypes] = await Promise.all([
      db.query(
        `SELECT id, event_type, user_id, username, ip_address, target_type, target_id, detail, created_at
         FROM audit_logs
         ${where}
         ORDER BY created_at DESC
         LIMIT $${idx} OFFSET $${idx + 1}`,
        [...params, PAGE_SIZE, offset]
      ),
      db.query(
        `SELECT COUNT(*) FROM audit_logs ${where}`,
        params
      ),
      db.query(
        `SELECT DISTINCT event_type FROM audit_logs ORDER BY event_type`
      ),
    ]);

    const totalCount = parseInt(rCount.rows[0].count, 10);
    const totalPages = Math.ceil(totalCount / PAGE_SIZE);

    // 민감 이벤트 표시 여부 추가
    const logs = rLogs.rows.map(l => ({
      ...l,
      isSensitive: SENSITIVE_EVENTS.has(l.event_type),
    }));

    return res.render('admin/audit', {
      title:      '감사 로그',
      user:       req.session.user,
      logs,
      eventTypes: rEventTypes.rows.map(r => r.event_type),
      selectedEvent: event,
      page,
      totalPages,
      totalCount,
    });
  } catch (err) {
    console.error('[ADMIN] auditLogList:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ════════════════════════════════════════════════════════════
// GET /admin/settings  — CTF 설정 페이지
// ════════════════════════════════════════════════════════════
async function settingsPage(req, res) {
  try {
    const state = await ctfSettings.getCtfState();
    return res.render('admin/settings', {
      title:    'CTF 설정',
      user:     req.session.user,
      ctfState: state,
      _csrf:    csrf.generate(req),
    });
  } catch (err) {
    console.error('[ADMIN] settingsPage:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ════════════════════════════════════════════════════════════
// POST /admin/settings/start  — CTF 시작
// ════════════════════════════════════════════════════════════
async function startCtf(req, res) {
  try {
    const now = new Date().toISOString();
    await ctfSettings.set('ctf_state', 'running');
    await ctfSettings.set('ctf_start_at', now);
    await ctfSettings.remove('ctf_end_at');

    audit.log('admin_ctf_start', {
      userId: req.session.user.id, username: req.session.user.username, req,
      detail: { started_at: now },
    });

    return res.redirect('/admin/settings?flash=' + encodeURIComponent('CTF를 시작했습니다. 모든 문제가 공개됩니다.') + '&flashType=success');
  } catch (err) {
    console.error('[ADMIN] startCtf:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ════════════════════════════════════════════════════════════
// POST /admin/settings/end  — CTF 종료
// ════════════════════════════════════════════════════════════
async function endCtf(req, res) {
  try {
    const now = new Date().toISOString();
    await ctfSettings.set('ctf_state', 'ended');
    await ctfSettings.set('ctf_end_at', now);

    audit.log('admin_ctf_end', {
      userId: req.session.user.id, username: req.session.user.username, req,
      detail: { ended_at: now },
    });

    return res.redirect('/admin/settings?flash=' + encodeURIComponent('CTF가 종료되었습니다. 플래그 제출이 차단됩니다.') + '&flashType=warning');
  } catch (err) {
    console.error('[ADMIN] endCtf:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ════════════════════════════════════════════════════════════
// POST /admin/settings/reset  — CTF 초기화 (대기 상태로)
// ════════════════════════════════════════════════════════════
async function resetCtf(req, res) {
  try {
    await ctfSettings.set('ctf_state', 'pending');
    await ctfSettings.remove('ctf_start_at');
    await ctfSettings.remove('ctf_end_at');

    audit.log('admin_ctf_reset', {
      userId: req.session.user.id, username: req.session.user.username, req,
    });

    return res.redirect('/admin/settings?flash=' + encodeURIComponent('CTF를 대기 상태로 초기화했습니다.') + '&flashType=info');
  } catch (err) {
    console.error('[ADMIN] resetCtf:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ════════════════════════════════════════════════════════════
// POST /admin/settings/purge-submissions  — 제출기록 전체 삭제
// ════════════════════════════════════════════════════════════
async function purgeSubmissions(req, res) {
  try {
    await db.query('BEGIN');
    await db.query('DELETE FROM solves');
    await db.query('DELETE FROM submissions');
    await db.query('DELETE FROM score_events');
    await db.query('UPDATE users SET score = 0');
    await db.query('UPDATE teams SET score = 0');
    await db.query('UPDATE challenges SET solve_count = 0');
    await db.query('COMMIT');

    audit.log('admin_purge_submissions', {
      userId: req.session.user.id, username: req.session.user.username, req,
    });

    return res.redirect('/admin/settings?flash=' + encodeURIComponent('모든 제출기록이 삭제되고 점수가 초기화되었습니다.') + '&flashType=warning');
  } catch (err) {
    await db.query('ROLLBACK').catch(() => {});
    console.error('[ADMIN] purgeSubmissions:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ════════════════════════════════════════════════════════════
// POST /admin/settings/reset-scores  — 스코어보드만 초기화
// ════════════════════════════════════════════════════════════
async function resetScores(req, res) {
  try {
    await db.query('BEGIN');
    await db.query('DELETE FROM score_events');
    await db.query('UPDATE users SET score = 0');
    await db.query('UPDATE teams SET score = 0');
    await db.query('COMMIT');

    audit.log('admin_reset_scores', {
      userId: req.session.user.id, username: req.session.user.username, req,
    });

    return res.redirect('/admin/settings?flash=' + encodeURIComponent('스코어보드가 초기화되었습니다.') + '&flashType=warning');
  } catch (err) {
    await db.query('ROLLBACK').catch(() => {});
    console.error('[ADMIN] resetScores:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

// ════════════════════════════════════════════════════════════
// POST /admin/settings/purge-teams  — 팀 전체 삭제
// ════════════════════════════════════════════════════════════
async function purgeTeams(req, res) {
  try {
    await db.query('DELETE FROM teams');

    audit.log('admin_purge_teams', {
      userId: req.session.user.id, username: req.session.user.username, req,
    });

    return res.redirect('/admin/settings?flash=' + encodeURIComponent('모든 팀이 삭제되었습니다.') + '&flashType=warning');
  } catch (err) {
    console.error('[ADMIN] purgeTeams:', err.message);
    return renderErr(res, 500, '서버 오류가 발생했습니다.', req.session.user);
  }
}

module.exports = {
  userList,
  banUser,
  unbanUser,
  changeRole,
  forcePasswordReset,
  auditLogList,
  settingsPage,
  startCtf,
  endCtf,
  resetCtf,
  purgeSubmissions,
  resetScores,
  purgeTeams,
};
