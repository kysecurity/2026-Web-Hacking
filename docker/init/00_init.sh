#!/bin/bash
# ============================================================
# CTF 플랫폼 — PostgreSQL Docker 초기화 스크립트
# PostgreSQL 컨테이너 첫 실행 시 자동으로 실행됨
# ============================================================
set -e

echo "[CTF-INIT] ctf_user 역할 생성 중..."
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<-EOSQL
  DO \$\$
  BEGIN
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'ctf_user') THEN
      CREATE ROLE ctf_user LOGIN PASSWORD '${CTF_DB_PASSWORD}';
      RAISE NOTICE 'ctf_user 생성됨';
    ELSE
      -- 비밀번호 갱신
      ALTER ROLE ctf_user PASSWORD '${CTF_DB_PASSWORD}';
      RAISE NOTICE 'ctf_user 이미 존재 (비밀번호 갱신)';
    END IF;
  END \$\$;

  GRANT ALL PRIVILEGES ON DATABASE "$POSTGRES_DB" TO ctf_user;
EOSQL

echo "[CTF-INIT] 스키마 마이그레이션 실행 중..."

MIGRATION_DIR="/docker-entrypoint-initdb.d/migrations"

for SQL_FILE in \
  "$MIGRATION_DIR/schema_final.sql" \
  "$MIGRATION_DIR/schema_phase3.sql" \
  "$MIGRATION_DIR/phase5a.sql" \
  "$MIGRATION_DIR/phase5b.sql" \
  "$MIGRATION_DIR/phase5c.sql" \
  "$MIGRATION_DIR/phase6.sql" \
  "$MIGRATION_DIR/phase7.sql"
do
  if [ -f "$SQL_FILE" ]; then
    echo "[CTF-INIT] 실행: $SQL_FILE"
    psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" -f "$SQL_FILE"
  else
    echo "[CTF-INIT] 건너뜀 (파일 없음): $SQL_FILE"
  fi
done

echo "[CTF-INIT] 권한 최종 부여 중..."
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<-EOSQL
  GRANT ALL PRIVILEGES ON ALL TABLES    IN SCHEMA public TO ctf_user;
  GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public TO ctf_user;
  GRANT ALL PRIVILEGES ON ALL FUNCTIONS IN SCHEMA public TO ctf_user;

  ALTER DEFAULT PRIVILEGES IN SCHEMA public
    GRANT ALL ON TABLES    TO ctf_user;
  ALTER DEFAULT PRIVILEGES IN SCHEMA public
    GRANT ALL ON SEQUENCES TO ctf_user;
EOSQL

echo "[CTF-INIT] 완료!"
