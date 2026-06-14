'use strict';

/**
 * 감사 로그 서비스
 *
 * 설계 원칙:
 * - 비동기 fire-and-forget: 감사 로그 실패가 요청 처리를 차단하지 않음
 * - DB 삽입 실패 시 stderr 에만 기록 (요청 흐름 보호)
 * - ip_address: PostgreSQL INET 타입 → IPv4/IPv6 모두 지원
 *
 * 이벤트 타입:
 *   login_success, login_fail
 *   logout
 *   challenge_create, challenge_update, challenge_delete
 *   notice_create, notice_update, notice_delete
 *   file_upload, file_download, file_delete
 *   flag_submit_correct, flag_submit_incorrect
 */

const db = require('../config/db');

/**
 * @param {string}  eventType  - 이벤트 식별자
 * @param {object}  opts
 * @param {number}  [opts.userId]     - 세션 사용자 ID
 * @param {string}  [opts.username]   - 세션 사용자명 (user 삭제 후 기록 보존용)
 * @param {object}  [opts.req]        - Express Request (IP, UA 추출)
 * @param {string}  [opts.targetType] - 대상 리소스 종류
 * @param {number}  [opts.targetId]   - 대상 리소스 ID
 * @param {object}  [opts.detail]     - 추가 컨텍스트 (JSONB 저장)
 */
function log(eventType, {
  userId     = null,
  username   = null,
  req        = null,
  targetType = null,
  targetId   = null,
  detail     = null,
} = {}) {
  const ip = req?.ip || null;
  const ua = req?.headers?.['user-agent']?.slice(0, 512) || null;

  // Fire and forget — 절대로 await 하지 않음
  db.query(
    `INSERT INTO audit_logs
       (event_type, user_id, username, ip_address, user_agent, target_type, target_id, detail)
     VALUES ($1, $2, $3, $4::inet, $5, $6, $7, $8)`,
    [
      eventType,
      userId   || null,
      username || null,
      ip,
      ua,
      targetType || null,
      targetId   || null,
      detail ? JSON.stringify(detail) : null,
    ],
  ).catch((err) => {
    // 감사 로그 실패를 stderr 에만 기록 — 요청 처리에 영향 없음
    console.error('[AUDIT] 로그 기록 실패:', err.message, '| event:', eventType);
  });
}

module.exports = { log };
