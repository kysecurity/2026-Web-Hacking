-- KonYang CTF — 웹 해킹 챌린지 삽입 SQL
-- 실행 전: author_id 를 실제 admin/operator 계정 ID로 변경하세요
-- 예시: SELECT id FROM users WHERE role = 'admin' LIMIT 1;
--
-- 실행 방법:
--   "/c/Program Files/PostgreSQL/18/bin/psql.exe" -U postgres -h 127.0.0.1 -d ctf_platform
--   \i D:/ctf/challenges/web/insert-challenges.sql

-- 서버 IP를 실제 주소로 교체하세요 (예: 192.168.1.100)
\set SERVER_IP 'localhost'

-- author_id 설정 (admin 계정 ID)
\set ADMIN_ID (SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1)

INSERT INTO challenges
  (title, description, category, points, min_points, decay_per_minute, flag, is_visible, author_id, release_at)
VALUES
-- Web-01: 소스 코드 탐색 (50pts)
(
  '[Web-01] 숨겨진 메모',
  E'개발자가 실수로 중요한 정보를 소스 코드에 남겨뒀다는 제보가 들어왔습니다.\n\n'
  E'아래 사이트를 방문하여 숨겨진 플래그를 찾아보세요.\n\n'
  E'🌐 http://:SERVER_IP:3001\n\n'
  E'**Hint:** Ctrl+U (Windows) / Cmd+U (Mac) — 페이지 소스 보기',
  'Web',
  50,
  50,
  0,
  'KYISEC{h1dd3n_1n_pl41n_s1ght_s0urc3_c0d3}',
  TRUE,
  (SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1),
  NOW()
),

-- Web-02: 쿠키 조작 (100pts)
(
  '[Web-02] 쿠키 도둑',
  E'이 사이트는 쿠키를 이용해 사용자 역할을 관리합니다.\n\n'
  E'관리자 권한을 획득하여 플래그를 찾으세요.\n\n'
  E'🌐 http://:SERVER_IP:3002\n\n'
  E'**Hint:** 브라우저 개발자 도구 (F12) → Application → Cookies',
  'Web',
  100,
  100,
  0,
  'KYISEC{c00k13_m0n5t3r_4dm1n_4cc355}',
  TRUE,
  (SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1),
  NOW()
),

-- Web-03: SQL 인젝션 (200pts)
(
  '[Web-03] 로그인 우회',
  E'로그인 폼이 있는 사이트입니다. 비밀번호를 모르더라도 admin 계정으로 로그인할 수 있을까요?\n\n'
  E'🌐 http://:SERVER_IP:3003\n\n'
  E'**Goal:** admin 계정으로 로그인하여 플래그를 획득하세요.\n\n'
  E'**Hint:** 실행되는 SQL 쿼리 구조를 잘 살펴보세요.',
  'Web',
  200,
  100,
  2,
  'KYISEC{sql_1nj3ct10n_adm1n_byp4ss_3z}',
  TRUE,
  (SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1),
  NOW()
),

-- Web-04: 경로 탐색 (300pts)
(
  '[Web-04] 금지된 파일',
  E'파일을 조회할 수 있는 문서 서버가 있습니다.\n\n'
  E'공개된 파일 외에도 서버 어딘가에 숨겨진 파일이 존재합니다.\n\n'
  E'🌐 http://:SERVER_IP:3004\n\n'
  E'**Goal:** 허용되지 않은 경로의 파일을 읽어 플래그를 획득하세요.\n\n'
  E'**Hint:** URL 파라미터에서 파일 경로를 어떻게 처리하는지 확인해보세요.',
  'Web',
  300,
  100,
  3,
  'KYISEC{p4th_trav3rs4l_f1l3_r34d_success}',
  TRUE,
  (SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1),
  NOW()
),

-- Web-05: JWT alg:none (400pts)
(
  '[Web-05] 토큰 위조',
  E'JWT(JSON Web Token)를 이용한 인증 시스템입니다.\n\n'
  E'게스트 계정으로 토큰을 발급받을 수 있지만, 관리자 토큰은 발급되지 않습니다.\n\n'
  E'🌐 http://:SERVER_IP:3005\n\n'
  E'**Goal:** 관리자 권한의 JWT를 만들어 플래그를 획득하세요.\n\n'
  E'**Hint 1:** JWT는 Header.Payload.Signature 구조입니다.\n'
  E'**Hint 2:** RFC 7518 — JSON Web Algorithms (JWA)의 알고리즘 목록을 확인해보세요.',
  'Web',
  400,
  150,
  5,
  'KYISEC{jwt_4lg_n0n3_byp455_pwn3d}',
  TRUE,
  (SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1),
  NOW()
);

SELECT id, title, points, category FROM challenges ORDER BY points;
