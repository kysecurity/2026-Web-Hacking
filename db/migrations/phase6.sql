-- ============================================================
-- 건양대학교 CTF 플랫폼 — Phase 6 Migration
-- 팀 시스템, 닉네임, 복구코드, CTF 설정
-- Apply: psql -U postgres -d ctf_platform -f db/migrations/phase6.sql
-- ============================================================

-- ── submissions에 points_earned 추가 (Phase 5에서 없는 경우 대비) ─
ALTER TABLE submissions ADD COLUMN IF NOT EXISTS points_earned INTEGER NOT NULL DEFAULT 0;

-- ── users 테이블 확장 ─────────────────────────────────────────
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS nickname                VARCHAR(30),
  ADD COLUMN IF NOT EXISTS phone_number            VARCHAR(20),
  ADD COLUMN IF NOT EXISTS recovery_code_hash      TEXT,
  ADD COLUMN IF NOT EXISTS recovery_code_issued_at TIMESTAMPTZ;

CREATE UNIQUE INDEX IF NOT EXISTS idx_users_nickname ON users (nickname) WHERE nickname IS NOT NULL;
CREATE INDEX        IF NOT EXISTS idx_users_phone    ON users (phone_number) WHERE phone_number IS NOT NULL;

-- ── teams ─────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS teams (
  id          SERIAL       PRIMARY KEY,
  name        VARCHAR(64)  NOT NULL,
  owner_id    INTEGER      NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
  score       INTEGER      NOT NULL DEFAULT 0 CHECK (score >= 0),
  max_members INTEGER      NOT NULL DEFAULT 4 CHECK (max_members BETWEEN 1 AND 20),
  description TEXT,
  is_active   BOOLEAN      NOT NULL DEFAULT TRUE,
  created_at  TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
  updated_at  TIMESTAMPTZ  NOT NULL DEFAULT NOW()
);

CREATE UNIQUE INDEX IF NOT EXISTS idx_teams_name_active
  ON teams (lower(name)) WHERE is_active = TRUE;

CREATE OR REPLACE TRIGGER trg_teams_updated_at
  BEFORE UPDATE ON teams
  FOR EACH ROW EXECUTE FUNCTION update_updated_at();

CREATE INDEX IF NOT EXISTS idx_teams_owner  ON teams (owner_id);
CREATE INDEX IF NOT EXISTS idx_teams_score  ON teams (score DESC) WHERE is_active = TRUE;

-- ── team_members (UNIQUE(user_id) = 1유저 1팀 강제) ───────────
CREATE TABLE IF NOT EXISTS team_members (
  id        SERIAL      PRIMARY KEY,
  team_id   INTEGER     NOT NULL REFERENCES teams(id) ON DELETE CASCADE,
  user_id   INTEGER     NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  role      VARCHAR(10) NOT NULL DEFAULT 'member' CHECK (role IN ('owner', 'member')),
  joined_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  UNIQUE (user_id)
);

CREATE INDEX IF NOT EXISTS idx_tm_team ON team_members (team_id);
CREATE INDEX IF NOT EXISTS idx_tm_user ON team_members (user_id);

-- ── team_invite_codes ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS team_invite_codes (
  id          SERIAL       PRIMARY KEY,
  team_id     INTEGER      NOT NULL REFERENCES teams(id) ON DELETE CASCADE,
  code_plain  VARCHAR(20)  NOT NULL UNIQUE,
  is_active   BOOLEAN      NOT NULL DEFAULT TRUE,
  max_uses    INTEGER      CHECK (max_uses IS NULL OR max_uses > 0),
  used_count  INTEGER      NOT NULL DEFAULT 0 CHECK (used_count >= 0),
  expires_at  TIMESTAMPTZ,
  created_by  INTEGER      REFERENCES users(id) ON DELETE SET NULL,
  created_at  TIMESTAMPTZ  NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_tic_team   ON team_invite_codes (team_id);
CREATE INDEX IF NOT EXISTS idx_tic_code   ON team_invite_codes (code_plain);
CREATE INDEX IF NOT EXISTS idx_tic_active ON team_invite_codes (is_active) WHERE is_active = TRUE;

-- ── solves (팀 기준 중복 방지) ────────────────────────────────
CREATE TABLE IF NOT EXISTS solves (
  id            SERIAL      PRIMARY KEY,
  team_id       INTEGER     NOT NULL REFERENCES teams(id) ON DELETE CASCADE,
  challenge_id  INTEGER     NOT NULL REFERENCES challenges(id) ON DELETE CASCADE,
  solver_id     INTEGER     REFERENCES users(id) ON DELETE SET NULL,
  awarded_score INTEGER     NOT NULL DEFAULT 0 CHECK (awarded_score >= 0),
  solved_at     TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  UNIQUE (team_id, challenge_id)
);

CREATE INDEX IF NOT EXISTS idx_solves_team      ON solves (team_id);
CREATE INDEX IF NOT EXISTS idx_solves_challenge ON solves (challenge_id);
CREATE INDEX IF NOT EXISTS idx_solves_solved_at ON solves (solved_at DESC);

-- ── score_events (팀 점수 타임라인 — 그래프용) ────────────────
CREATE TABLE IF NOT EXISTS score_events (
  id            BIGSERIAL   PRIMARY KEY,
  team_id       INTEGER     NOT NULL REFERENCES teams(id) ON DELETE CASCADE,
  challenge_id  INTEGER     REFERENCES challenges(id) ON DELETE SET NULL,
  delta_score   INTEGER     NOT NULL,
  total_score   INTEGER     NOT NULL CHECK (total_score >= 0),
  event_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_se_team     ON score_events (team_id);
CREATE INDEX IF NOT EXISTS idx_se_event_at ON score_events (event_at DESC);

-- ── ctf_settings (대회 시간 / freeze 설정) ────────────────────
CREATE TABLE IF NOT EXISTS ctf_settings (
  key   VARCHAR(64) PRIMARY KEY,
  value TEXT        NOT NULL DEFAULT ''
);

INSERT INTO ctf_settings (key, value) VALUES
  ('ctf_start_at',         ''),
  ('ctf_end_at',           ''),
  ('scoreboard_freeze_at', '')
ON CONFLICT (key) DO NOTHING;

-- ── recovery_attempt_logs ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS recovery_attempt_logs (
  id         BIGSERIAL   PRIMARY KEY,
  type       VARCHAR(20) NOT NULL CHECK (type IN ('username_find', 'recovery_code', 'password_reset')),
  ip_address INET,
  user_id    INTEGER     REFERENCES users(id) ON DELETE SET NULL,
  success    BOOLEAN     NOT NULL DEFAULT FALSE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_ral_ip         ON recovery_attempt_logs (ip_address);
CREATE INDEX IF NOT EXISTS idx_ral_created_at ON recovery_attempt_logs (created_at DESC);

-- ── Grants ────────────────────────────────────────────────────
DO $$
BEGIN
  IF EXISTS (SELECT FROM pg_roles WHERE rolname = 'ctf_user') THEN
    GRANT ALL PRIVILEGES ON TABLE teams                 TO ctf_user;
    GRANT ALL PRIVILEGES ON TABLE team_members          TO ctf_user;
    GRANT ALL PRIVILEGES ON TABLE team_invite_codes     TO ctf_user;
    GRANT ALL PRIVILEGES ON TABLE solves                TO ctf_user;
    GRANT ALL PRIVILEGES ON TABLE score_events          TO ctf_user;
    GRANT ALL PRIVILEGES ON TABLE ctf_settings          TO ctf_user;
    GRANT ALL PRIVILEGES ON TABLE recovery_attempt_logs TO ctf_user;
    GRANT ALL PRIVILEGES ON SEQUENCE teams_id_seq                    TO ctf_user;
    GRANT ALL PRIVILEGES ON SEQUENCE team_members_id_seq             TO ctf_user;
    GRANT ALL PRIVILEGES ON SEQUENCE team_invite_codes_id_seq        TO ctf_user;
    GRANT ALL PRIVILEGES ON SEQUENCE solves_id_seq                   TO ctf_user;
    GRANT ALL PRIVILEGES ON SEQUENCE score_events_id_seq             TO ctf_user;
    GRANT ALL PRIVILEGES ON SEQUENCE recovery_attempt_logs_id_seq    TO ctf_user;
  END IF;
END $$;
