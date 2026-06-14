-- ============================================================
-- 건양대학교 CTF 플랫폼 — Phase 3 스키마 추가
-- 적용: psql -U postgres -h 127.0.0.1 -d ctf_platform -f schema_phase3.sql
-- schema_final.sql 이 이미 적용된 DB 에 추가로 실행
-- ============================================================

-- ============================================================
-- challenge_files: 문제 첨부 파일 메타데이터
-- 실제 파일은 uploads/ 디렉터리에 UUID 이름으로 저장
-- ============================================================
CREATE TABLE IF NOT EXISTS challenge_files (
    id            SERIAL        PRIMARY KEY,
    challenge_id  INTEGER       NOT NULL REFERENCES challenges(id) ON DELETE CASCADE,
    original_name VARCHAR(512)  NOT NULL,  -- 운영진/플레이어에게 표시할 원본 파일명 (sanitized)
    stored_name   VARCHAR(128)  NOT NULL UNIQUE, -- 디스크 저장명: <uuid>.<ext>
    file_size     BIGINT        NOT NULL CHECK (file_size > 0),
    mime_type     VARCHAR(128)  NOT NULL,
    uploaded_by   INTEGER       REFERENCES users(id) ON DELETE SET NULL,
    created_at    TIMESTAMPTZ   NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_cf_challenge ON challenge_files (challenge_id);

-- ============================================================
-- audit_logs: 보안 감사 이벤트 로그
-- 이벤트 타입 목록:
--   login_success, login_fail
--   logout
--   challenge_create, challenge_update, challenge_delete
--   notice_create, notice_update, notice_delete
--   file_upload, file_download, file_delete
--   flag_submit_correct, flag_submit_incorrect
-- ============================================================
CREATE TABLE IF NOT EXISTS audit_logs (
    id           BIGSERIAL     PRIMARY KEY,
    event_type   VARCHAR(64)   NOT NULL,
    user_id      INTEGER       REFERENCES users(id) ON DELETE SET NULL,
    username     VARCHAR(32),             -- user 삭제 후에도 기록 보존
    ip_address   INET,
    user_agent   VARCHAR(512),
    target_type  VARCHAR(64),             -- 'challenge' | 'notice' | 'challenge_file' | null
    target_id    INTEGER,
    detail       JSONB,                   -- 이벤트별 추가 컨텍스트
    created_at   TIMESTAMPTZ   NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_al_event_type  ON audit_logs (event_type);
CREATE INDEX IF NOT EXISTS idx_al_user_id     ON audit_logs (user_id);
CREATE INDEX IF NOT EXISTS idx_al_created_at  ON audit_logs (created_at DESC);
CREATE INDEX IF NOT EXISTS idx_al_ip          ON audit_logs (ip_address);

-- ============================================================
-- 권한 부여
-- ============================================================
GRANT ALL PRIVILEGES ON TABLE challenge_files  TO ctf_user;
GRANT ALL PRIVILEGES ON TABLE audit_logs        TO ctf_user;

GRANT ALL PRIVILEGES ON SEQUENCE challenge_files_id_seq TO ctf_user;
GRANT ALL PRIVILEGES ON SEQUENCE audit_logs_id_seq       TO ctf_user;
