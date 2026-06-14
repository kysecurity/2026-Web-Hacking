-- ============================================================
-- 건양대학교 CTF 플랫폼 — Phase 7 Migration
-- Mypage 닉네임 변경, 복구코드 재발급, 3-factor 비밀번호 재설정 보안 강화
-- Apply (postgres 슈퍼유저):
--   "/c/Program Files/PostgreSQL/18/bin/psql.exe" -U postgres -h 127.0.0.1 -d ctf_platform -f db/migrations/phase7.sql
-- ============================================================

-- ── users.email NOT NULL 제거 ───────────────────────────────
-- Phase 6 에서 회원가입 폼의 email 필드가 제거되었으므로 nullable 로 변경
ALTER TABLE users ALTER COLUMN email DROP NOT NULL;
ALTER TABLE users ALTER COLUMN email SET DEFAULT NULL;

-- ── recovery_attempt_logs 에 input_username 추가 ──────────────
-- 복구 시도 시 입력된 username을 기록 (계정이 없는 경우에도 시도 추적 가능)
ALTER TABLE recovery_attempt_logs
  ADD COLUMN IF NOT EXISTS input_username VARCHAR(64);

-- username별 시도 패턴 분석 인덱스
CREATE INDEX IF NOT EXISTS idx_ral_input_username
  ON recovery_attempt_logs (input_username)
  WHERE input_username IS NOT NULL;

-- ── Grants ────────────────────────────────────────────────────
DO $$
BEGIN
  IF EXISTS (SELECT FROM pg_roles WHERE rolname = 'ctf_user') THEN
    GRANT ALL PRIVILEGES ON TABLE recovery_attempt_logs TO ctf_user;
  END IF;
END $$;
