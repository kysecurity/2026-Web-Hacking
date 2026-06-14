-- ============================================================
-- Phase 5-A Migration: Dynamic Scoring + Scoreboard
-- 파일: db/migrations/phase5a.sql
-- 적용: psql -U ctf_user -d ctf_platform -f db/migrations/phase5a.sql
-- ============================================================

-- ── challenges 테이블 새 컬럼 ─────────────────────────────
ALTER TABLE challenges
  ADD COLUMN IF NOT EXISTS min_points       INTEGER      NOT NULL DEFAULT 0    CHECK (min_points >= 0),
  ADD COLUMN IF NOT EXISTS decay_per_minute NUMERIC(8,2) NOT NULL DEFAULT 0.0  CHECK (decay_per_minute >= 0),
  ADD COLUMN IF NOT EXISTS release_at       TIMESTAMPTZ  NOT NULL DEFAULT NOW();

-- 기존 챌린지의 release_at = created_at (최초 생성 시각 기준)
UPDATE challenges
SET release_at = created_at
WHERE release_at = NOW() OR release_at IS NULL;

-- ── submissions 테이블 새 컬럼 ────────────────────────────
ALTER TABLE submissions
  ADD COLUMN IF NOT EXISTS points_earned INTEGER NOT NULL DEFAULT 0 CHECK (points_earned >= 0);

-- 기존 정답 제출 백필: 당시 base_points 그대로 적용
UPDATE submissions s
SET    points_earned = c.points
FROM   challenges c
WHERE  s.challenge_id = c.id
  AND  s.is_correct = TRUE
  AND  s.points_earned = 0;

-- ── users.score 재계산 (points_earned 기준으로 통일) ──────
UPDATE users u
SET    score = COALESCE((
         SELECT SUM(points_earned)
         FROM   submissions
         WHERE  user_id = u.id AND is_correct = TRUE
       ), 0);

-- ── 확인 쿼리 ────────────────────────────────────────────
SELECT 'challenges columns' AS check_type,
       column_name, data_type, column_default
FROM   information_schema.columns
WHERE  table_name = 'challenges'
  AND  column_name IN ('min_points','decay_per_minute','release_at')
ORDER  BY column_name;

SELECT 'submissions columns' AS check_type,
       column_name, data_type, column_default
FROM   information_schema.columns
WHERE  table_name = 'submissions'
  AND  column_name = 'points_earned';
