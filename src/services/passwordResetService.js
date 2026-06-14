'use strict';

/**
 * 비밀번호 재설정 서비스 (어드민 강제 초기화 전용)
 * - requestResetById: userId로 직접 토큰 발급
 * - validateToken / consumeToken: 토큰 검증 및 소비
 */

const crypto = require('crypto');
const db     = require('../config/db');

const TOKEN_EXPIRE_MS = 30 * 60 * 1000;   // 30분

// ── raw token → SHA-256 hex ───────────────────────────────
function hashToken(raw) {
  return crypto.createHash('sha256').update(raw, 'utf8').digest('hex');
}

// ────────────────────────────────────────────────────────────
// validateToken(rawToken)
//   - 토큰 유효성 조회 (만료·사용됨 제외)
//   - 유효하면 { tokenId, userId, username, email } 반환
//   - 무효하면 null 반환
// ────────────────────────────────────────────────────────────
async function validateToken(rawToken) {
  if (!rawToken || typeof rawToken !== 'string') return null;
  const hash = hashToken(rawToken);

  const r = await db.query(
    `SELECT t.id AS token_id, t.user_id, u.username, u.email
     FROM   password_reset_tokens t
     JOIN   users u ON u.id = t.user_id
     WHERE  t.token_hash = $1
       AND  t.expires_at  > NOW()
       AND  t.used_at    IS NULL
       AND  u.is_banned  = FALSE
     LIMIT 1`,
    [hash]
  );

  return r.rowCount > 0 ? r.rows[0] : null;
}

// ────────────────────────────────────────────────────────────
// consumeToken(rawToken, newPasswordHash)
//   - SELECT ... FOR UPDATE 로 race condition 방지
//   - 토큰 소비(used_at) + 비밀번호 변경을 하나의 트랜잭션으로 처리
//   - 성공 시 userId 반환 / 실패 시 예외 throw
// ────────────────────────────────────────────────────────────
async function consumeToken(rawToken, newPasswordHash) {
  const hash = hashToken(rawToken);
  let userId;

  await db.withTransaction(async (client) => {
    const r = await client.query(
      `SELECT t.id AS token_id, t.user_id
       FROM   password_reset_tokens t
       WHERE  t.token_hash = $1
         AND  t.expires_at  > NOW()
         AND  t.used_at    IS NULL
       LIMIT 1
       FOR UPDATE`,
      [hash]
    );

    if (!r.rowCount) throw new Error('INVALID_TOKEN');

    const { token_id: tokenId, user_id: uid } = r.rows[0];
    userId = uid;

    // 1회용: 즉시 소비 처리
    await client.query(
      'UPDATE password_reset_tokens SET used_at = NOW() WHERE id = $1',
      [tokenId]
    );

    // 비밀번호 변경
    await client.query(
      'UPDATE users SET password_hash = $1, updated_at = NOW() WHERE id = $2',
      [newPasswordHash, uid]
    );
  });

  return userId;
}

// ────────────────────────────────────────────────────────────
// requestResetById(userId, ip, ua)
//   - 관리자용: userId로 직접 토큰 발급 (이메일 불필요)
// ────────────────────────────────────────────────────────────
async function requestResetById(userId, ip, ua) {
  const raw  = crypto.randomBytes(32).toString('hex');
  const hash = hashToken(raw);
  const expiresAt = new Date(Date.now() + TOKEN_EXPIRE_MS);

  // 기존 미사용 토큰 무효화
  await db.query(
    `UPDATE password_reset_tokens SET used_at = NOW()
     WHERE user_id = $1 AND used_at IS NULL`,
    [userId]
  );

  // 새 토큰 저장
  await db.query(
    `INSERT INTO password_reset_tokens
       (user_id, token_hash, expires_at, request_ip, user_agent)
     VALUES ($1, $2, $3, $4::inet, $5)`,
    [userId, hash, expiresAt, ip || null, (ua || '').slice(0, 512)]
  );

  return { issued: true, rawToken: raw };
}

module.exports = { requestResetById, validateToken, consumeToken };
