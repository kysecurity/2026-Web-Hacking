-- ============================================================
-- 건양대학교 CTF 플랫폼 - Phase 1 스키마
-- PostgreSQL 14+
-- ============================================================

-- UUID 확장 (세션 토큰 등 활용 대비)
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
-- users 테이블
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id            SERIAL PRIMARY KEY,
    username      VARCHAR(32)  NOT NULL UNIQUE,
    email         VARCHAR(255) NOT NULL UNIQUE,
    password_hash TEXT         NOT NULL,
    role          user_role    NOT NULL DEFAULT 'player',
    score         INTEGER      NOT NULL DEFAULT 0,
    country       VARCHAR(64),
    affiliation   VARCHAR(128),
    is_banned     BOOLEAN      NOT NULL DEFAULT FALSE,
    created_at    TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
    updated_at    TIMESTAMPTZ  NOT NULL DEFAULT NOW()
);

-- updated_at 자동 갱신 트리거 함수
CREATE OR REPLACE FUNCTION update_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE TRIGGER trg_users_updated_at
    BEFORE UPDATE ON users
    FOR EACH ROW EXECUTE FUNCTION update_updated_at();

-- ============================================================
-- 인덱스
-- ============================================================
CREATE INDEX IF NOT EXISTS idx_users_username ON users (username);
CREATE INDEX IF NOT EXISTS idx_users_email    ON users (email);
CREATE INDEX IF NOT EXISTS idx_users_role     ON users (role);

-- ============================================================
-- connect-pg-simple 세션 스토어 테이블
-- server.js의 createTableIfMissing: true 로도 생성되지만,
-- ctf_user에게 CREATE TABLE 권한이 없는 환경을 위해 여기서 명시적으로 생성
-- ============================================================
CREATE TABLE IF NOT EXISTS "session" (
    "sid"    VARCHAR      NOT NULL COLLATE "default",
    "sess"   JSON         NOT NULL,
    "expire" TIMESTAMP(6) NOT NULL,
    CONSTRAINT "session_pkey" PRIMARY KEY ("sid") NOT DEFERRABLE INITIALLY IMMEDIATE
) WITH (OIDS=FALSE);

CREATE INDEX IF NOT EXISTS "IDX_session_expire" ON "session" ("expire");

-- ============================================================
-- 초기 operator 계정 (비밀번호는 앱 기동 시 별도 스크립트로 삽입)
-- 여기서는 구조만 확인용 주석
-- ============================================================
-- INSERT INTO users (username, email, password_hash, role)
-- VALUES ('ctfoperator', 'operator@example.com', '<bcrypt_hash>', 'operator');
