-- ============================================================
-- Phase 5-B: 라이트업 게시판 스키마
-- 적용 명령: psql -U ctf_user -d ctf_platform -f db/migrations/phase5b.sql
-- ============================================================

-- ── 라이트업 게시글 ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS writeups (
  id           SERIAL      PRIMARY KEY,
  user_id      INTEGER     NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  challenge_id INTEGER              REFERENCES challenges(id) ON DELETE SET NULL,
  title        VARCHAR(200) NOT NULL CHECK (char_length(trim(title)) >= 1),
  content      TEXT        NOT NULL CHECK (char_length(trim(content)) >= 1),
  created_at   TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at   TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ── 라이트업 첨부파일 ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS writeup_files (
  id            SERIAL      PRIMARY KEY,
  writeup_id    INTEGER     NOT NULL REFERENCES writeups(id) ON DELETE CASCADE,
  original_name VARCHAR(260) NOT NULL,
  stored_name   VARCHAR(260) NOT NULL,
  file_size     BIGINT      NOT NULL CHECK (file_size >= 0),
  mime_type     VARCHAR(120) NOT NULL,
  uploaded_by   INTEGER     NOT NULL REFERENCES users(id),
  created_at    TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ── 인덱스 ───────────────────────────────────────────────────
CREATE INDEX IF NOT EXISTS idx_writeups_user_id      ON writeups(user_id);
CREATE INDEX IF NOT EXISTS idx_writeups_challenge_id ON writeups(challenge_id);
CREATE INDEX IF NOT EXISTS idx_writeup_files_writeup ON writeup_files(writeup_id);

-- ── updated_at 자동 갱신 트리거 ──────────────────────────────
CREATE OR REPLACE FUNCTION update_updated_at()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
  NEW.updated_at = NOW();
  RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_writeups_updated_at ON writeups;
CREATE TRIGGER trg_writeups_updated_at
  BEFORE UPDATE ON writeups
  FOR EACH ROW EXECUTE FUNCTION update_updated_at();
