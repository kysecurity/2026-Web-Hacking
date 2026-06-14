-- ============================================================
-- 건양대학교 CTF 플랫폼 - Phase 2 스키마 추가
-- schema.sql 적용 이후 별도 실행
-- psql -U postgres -h 127.0.0.1 -d ctf_platform -f schema_phase2.sql
-- ============================================================

-- update_updated_at() 함수는 Phase 1에서 이미 생성됨

-- ============================================================
-- 공지사항
-- ============================================================
CREATE TABLE IF NOT EXISTS notices (
    id          SERIAL       PRIMARY KEY,
    title       VARCHAR(256) NOT NULL,
    content     TEXT         NOT NULL,
    author_id   INTEGER      REFERENCES users(id) ON DELETE SET NULL,
    is_pinned   BOOLEAN      NOT NULL DEFAULT FALSE,
    created_at  TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
    updated_at  TIMESTAMPTZ  NOT NULL DEFAULT NOW()
);

CREATE OR REPLACE TRIGGER trg_notices_updated_at
    BEFORE UPDATE ON notices
    FOR EACH ROW EXECUTE FUNCTION update_updated_at();

CREATE INDEX IF NOT EXISTS idx_notices_pinned ON notices (is_pinned, created_at DESC);

-- ============================================================
-- 문제 (Challenge)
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
    solve_count INTEGER      NOT NULL DEFAULT 0,
    created_at  TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
    updated_at  TIMESTAMPTZ  NOT NULL DEFAULT NOW()
);

CREATE OR REPLACE TRIGGER trg_challenges_updated_at
    BEFORE UPDATE ON challenges
    FOR EACH ROW EXECUTE FUNCTION update_updated_at();

CREATE INDEX IF NOT EXISTS idx_challenges_visible  ON challenges (is_visible);
CREATE INDEX IF NOT EXISTS idx_challenges_category ON challenges (category);

-- ============================================================
-- 제출 기록 (Submissions)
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

-- 정답 제출은 유저당 문제당 1회만 허용 (partial unique index)
CREATE UNIQUE INDEX IF NOT EXISTS idx_sub_unique_solve
    ON submissions (user_id, challenge_id)
    WHERE is_correct = TRUE;

-- ============================================================
-- 테이블 권한 부여 (ctf_user 에게)
-- ============================================================
GRANT ALL PRIVILEGES ON TABLE notices    TO ctf_user;
GRANT ALL PRIVILEGES ON TABLE challenges TO ctf_user;
GRANT ALL PRIVILEGES ON TABLE submissions TO ctf_user;
GRANT ALL PRIVILEGES ON SEQUENCE notices_id_seq    TO ctf_user;
GRANT ALL PRIVILEGES ON SEQUENCE challenges_id_seq TO ctf_user;
GRANT ALL PRIVILEGES ON SEQUENCE submissions_id_seq TO ctf_user;
