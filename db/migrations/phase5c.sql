-- ============================================================
-- Phase 5-C: 비밀번호 재설정 토큰 테이블
-- 적용: psql -U ctf_user -d ctf_platform -f db/migrations/phase5c.sql
-- ============================================================

CREATE TABLE IF NOT EXISTS password_reset_tokens (
  id          SERIAL      PRIMARY KEY,
  user_id     INTEGER     NOT NULL REFERENCES users(id) ON DELETE CASCADE,

  -- raw token 은 절대 저장하지 않음 — SHA-256(raw) hex 만 보관
  token_hash  CHAR(64)    NOT NULL UNIQUE,

  expires_at  TIMESTAMPTZ NOT NULL,          -- 발급 시각 + 30분
  used_at     TIMESTAMPTZ,                   -- NULL = 미사용 / NOT NULL = 소비됨(1회용)

  -- 감사용 메타데이터
  request_ip  INET,
  user_agent  VARCHAR(512),

  created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_prt_token_hash ON password_reset_tokens(token_hash);
CREATE INDEX IF NOT EXISTS idx_prt_user_id    ON password_reset_tokens(user_id);

-- 만료된 토큰은 주기적으로 삭제 가능 (옵션)
-- DELETE FROM password_reset_tokens WHERE expires_at < NOW() - INTERVAL '7 days';
