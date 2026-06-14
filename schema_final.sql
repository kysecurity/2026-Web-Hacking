-- ============================================================
-- 건양대학교 CTF 플랫폼 — 최종 통합 스키마 (Phase 1 + Phase 2 + Phase 3)
-- PostgreSQL 14+
-- 적용: psql -U postgres -h 127.0.0.1 -d ctf_platform -f schema_final.sql
-- ============================================================

-- ── 확장 ──────────────────────────────────────────────────
CREATE EXTENSION IF NOT EXISTS "pgcrypto";

-- ============================================================
-- 역할(role) ENUM
-- ============================================================
DO $$ BEGIN
    CREATE TYPE user_role AS ENUM ('player', 'operator', 'admin');
EXCEPTION
    WHEN duplicate_object THEN NULL;
END $$;

-- ============================================================
-- updated_at 자동 갱신 트리거 함수 (모든 테이블 공유)
-- ============================================================
CREATE OR REPLACE FUNCTION update_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- ============================================================
-- users
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id            SERIAL       PRIMARY KEY,
    username      VARCHAR(32)  NOT NULL UNIQUE,
    email         VARCHAR(255) NOT NULL UNIQUE,
    password_hash TEXT         NOT NULL,
    role          user_role    NOT NULL DEFAULT 'player',
    score         INTEGER      NOT NULL DEFAULT 0 CHECK (score >= 0),
    country       VARCHAR(64),
    affiliation   VARCHAR(128),
    is_banned     BOOLEAN      NOT NULL DEFAULT FALSE,
    created_at    TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
    updated_at    TIMESTAMPTZ  NOT NULL DEFAULT NOW()
);

CREATE OR REPLACE TRIGGER trg_users_updated_at
    BEFORE UPDATE ON users
    FOR EACH ROW EXECUTE FUNCTION update_updated_at();

CREATE INDEX IF NOT EXISTS idx_users_username ON users (username);
CREATE INDEX IF NOT EXISTS idx_users_email    ON users (email);
CREATE INDEX IF NOT EXISTS idx_users_role     ON users (role);

-- ============================================================
-- connect-pg-simple 세션 스토어
-- server.js createTableIfMissing: true 가 있으나,
-- ctf_user가 CREATE TABLE 권한이 없는 환경을 위해 명시
-- ============================================================
CREATE TABLE IF NOT EXISTS "session" (
    "sid"    VARCHAR      NOT NULL COLLATE "default",
    "sess"   JSON         NOT NULL,
    "expire" TIMESTAMP(6) NOT NULL,
    CONSTRAINT "session_pkey" PRIMARY KEY ("sid") NOT DEFERRABLE INITIALLY IMMEDIATE
) WITH (OIDS=FALSE);

CREATE INDEX IF NOT EXISTS "IDX_session_expire" ON "session" ("expire");

-- ============================================================
-- notices (공지사항)
-- ============================================================
CREATE TABLE IF NOT EXISTS notices (
    id         SERIAL       PRIMARY KEY,
    title      VARCHAR(256) NOT NULL,
    content    TEXT         NOT NULL,
    author_id  INTEGER      REFERENCES users(id) ON DELETE SET NULL,
    is_pinned  BOOLEAN      NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ  NOT NULL DEFAULT NOW()
);

CREATE OR REPLACE TRIGGER trg_notices_updated_at
    BEFORE UPDATE ON notices
    FOR EACH ROW EXECUTE FUNCTION update_updated_at();

CREATE INDEX IF NOT EXISTS idx_notices_pinned ON notices (is_pinned, created_at DESC);

-- ============================================================
-- challenges (문제)
-- ============================================================
CREATE TABLE IF NOT EXISTS challenges (
    id          SERIAL       PRIMARY KEY,
    title       VARCHAR(256) NOT NULL,
    description TEXT         NOT NULL,
    category    VARCHAR(64)  NOT NULL DEFAULT 'misc',
    points      INTEGER      NOT NULL DEFAULT 100 CHECK (points >= 0),
    flag        TEXT         NOT NULL,          -- 평문 저장 (CTF 운영 목적)
    is_visible  BOOLEAN      NOT NULL DEFAULT FALSE,
    author_id   INTEGER      REFERENCES users(id) ON DELETE SET NULL,
    solve_count INTEGER      NOT NULL DEFAULT 0 CHECK (solve_count >= 0),
    created_at  TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
    updated_at  TIMESTAMPTZ  NOT NULL DEFAULT NOW()
);

CREATE OR REPLACE TRIGGER trg_challenges_updated_at
    BEFORE UPDATE ON challenges
    FOR EACH ROW EXECUTE FUNCTION update_updated_at();

CREATE INDEX IF NOT EXISTS idx_challenges_visible  ON challenges (is_visible);
CREATE INDEX IF NOT EXISTS idx_challenges_category ON challenges (category);

-- ============================================================
-- submissions (제출 기록)
-- ============================================================
CREATE TABLE IF NOT EXISTS submissions (
    id             SERIAL       PRIMARY KEY,
    user_id        INTEGER      NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    challenge_id   INTEGER      NOT NULL REFERENCES challenges(id) ON DELETE CASCADE,
    submitted_flag TEXT         NOT NULL,
    is_correct     BOOLEAN      NOT NULL,
    submitted_at   TIMESTAMPTZ  NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_sub_user      ON submissions (user_id);
CREATE INDEX IF NOT EXISTS idx_sub_challenge ON submissions (challenge_id);
CREATE INDEX IF NOT EXISTS idx_sub_user_ch   ON submissions (user_id, challenge_id);

-- 유저당 문제당 정답 제출 1회 제한 (partial unique index)
CREATE UNIQUE INDEX IF NOT EXISTS idx_sub_unique_solve
    ON submissions (user_id, challenge_id)
    WHERE is_correct = TRUE;

-- ============================================================
-- 권한 부여 (ctf_user)
-- ============================================================
GRANT ALL PRIVILEGES ON TABLE users       TO ctf_user;
GRANT ALL PRIVILEGES ON TABLE "session"   TO ctf_user;
GRANT ALL PRIVILEGES ON TABLE notices     TO ctf_user;
GRANT ALL PRIVILEGES ON TABLE challenges  TO ctf_user;
GRANT ALL PRIVILEGES ON TABLE submissions TO ctf_user;

GRANT ALL PRIVILEGES ON SEQUENCE users_id_seq        TO ctf_user;
GRANT ALL PRIVILEGES ON SEQUENCE notices_id_seq      TO ctf_user;
GRANT ALL PRIVILEGES ON SEQUENCE challenges_id_seq   TO ctf_user;
GRANT ALL PRIVILEGES ON SEQUENCE submissions_id_seq  TO ctf_user;

-- ============================================================
-- 초기 operator 계정 (비밀번호는 별도 스크립트로 삽입)
-- ============================================================
-- INSERT INTO users (username, email, password_hash, role)
-- VALUES ('ctfoperator', 'operator@example.com', '<bcrypt_hash>', 'operator');

-- ============================================================
-- Phase 3 추가: challenge_files, audit_logs
-- ============================================================
CREATE TABLE IF NOT EXISTS challenge_files (
    id            SERIAL        PRIMARY KEY,
    challenge_id  INTEGER       NOT NULL REFERENCES challenges(id) ON DELETE CASCADE,
    original_name VARCHAR(512)  NOT NULL,
    stored_name   VARCHAR(128)  NOT NULL UNIQUE,
    file_size     BIGINT        NOT NULL CHECK (file_size > 0),
    mime_type     VARCHAR(128)  NOT NULL,
    uploaded_by   INTEGER       REFERENCES users(id) ON DELETE SET NULL,
    created_at    TIMESTAMPTZ   NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_cf_challenge ON challenge_files (challenge_id);

CREATE TABLE IF NOT EXISTS audit_logs (
    id           BIGSERIAL     PRIMARY KEY,
    event_type   VARCHAR(64)   NOT NULL,
    user_id      INTEGER       REFERENCES users(id) ON DELETE SET NULL,
    username     VARCHAR(32),
    ip_address   INET,
    user_agent   VARCHAR(512),
    target_type  VARCHAR(64),
    target_id    INTEGER,
    detail       JSONB,
    created_at   TIMESTAMPTZ   NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_al_event_type  ON audit_logs (event_type);
CREATE INDEX IF NOT EXISTS idx_al_user_id     ON audit_logs (user_id);
CREATE INDEX IF NOT EXISTS idx_al_created_at  ON audit_logs (created_at DESC);
CREATE INDEX IF NOT EXISTS idx_al_ip          ON audit_logs (ip_address);

GRANT ALL PRIVILEGES ON TABLE challenge_files  TO ctf_user;
GRANT ALL PRIVILEGES ON TABLE audit_logs        TO ctf_user;

GRANT ALL PRIVILEGES ON SEQUENCE challenge_files_id_seq TO ctf_user;
GRANT ALL PRIVILEGES ON SEQUENCE audit_logs_id_seq       TO ctf_user;
