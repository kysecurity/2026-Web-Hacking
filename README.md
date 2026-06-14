# 건양대학교 CTF 플랫폼

Node.js + Express + PostgreSQL 기반 CTF(Capture The Flag) 웹 플랫폼.

---

## 기술 스택

| 계층 | 기술 |
|------|------|
| 런타임 | Node.js ≥ 18 (개발: 24.14.0) |
| 프레임워크 | Express 4 |
| DB | PostgreSQL 14+ (개발: 18.3) |
| 뷰 엔진 | EJS |
| 인증 | express-session + connect-pg-simple |
| 보안 | helmet, express-rate-limit, express-validator, bcryptjs |
| 파일 업로드 | multer 2.x |
| 모니터링 | prom-client (Prometheus), winston |

---

## 사전 요구 사항

- Node.js ≥ 18
- PostgreSQL ≥ 14
- (배포) Nginx, PM2

---

## 최초 설치

### 1. 저장소 복제 및 의존성 설치

```bash
git clone <repo-url> ctf
cd ctf
npm install
```

### 2. 환경 변수 설정

```bash
cp .env.example .env
# .env 를 편집하여 아래 필수 항목 변경
```

**.env 필수 변경 항목:**

| 변수 | 설명 | 예시 |
|------|------|------|
| `DB_PASSWORD` | PostgreSQL ctf_user 비밀번호 | `StrongPass2025!` |
| `SESSION_SECRET` | 세션 서명 키 (48자 이상) | `openssl rand -base64 48` 출력값 |
| `METRICS_TOKEN` | Prometheus 인증 토큰 (32자 이상) | `openssl rand -hex 32` 출력값 |

### 3. 데이터베이스 초기화

```bash
# superuser 로 DB/사용자 생성
psql -U postgres -h 127.0.0.1 << 'SQL'
CREATE USER ctf_user WITH PASSWORD 'CHANGE_ME_DB_PASSWORD';
CREATE DATABASE ctf_platform OWNER ctf_user;
GRANT ALL PRIVILEGES ON DATABASE ctf_platform TO ctf_user;
SQL

# 스키마 적용 (Phase 1+2+3 통합)
PGPASSWORD=CHANGE_ME_DB_PASSWORD psql -U ctf_user -h 127.0.0.1 -d ctf_platform -f schema_final.sql
```

### 4. 앱 실행

```bash
# 개발
npm run dev       # nodemon 자동 재시작

# 프로덕션
npm start         # node server.js
```

서버 기동 확인:
```
[SERVER] 기동 완료 → http://localhost:3000
[SERVER] 환경: development
```

---

## 환경 변수 전체 목록

```env
# 서버
NODE_ENV=development          # production 으로 변경 시 HTTPS 쿠키 활성화
PORT=3000

# PostgreSQL
DB_HOST=127.0.0.1
DB_PORT=5432
DB_NAME=ctf_platform
DB_USER=ctf_user
DB_PASSWORD=CHANGE_ME

# 세션
SESSION_SECRET=CHANGE_ME_48_CHARS_MINIMUM

# bcrypt
BCRYPT_ROUNDS=12

# 속도 제한
RATE_LIMIT_WINDOW_MS=900000   # 15분
RATE_LIMIT_MAX=100
AUTH_RATE_LIMIT_MAX=10
SUBMIT_RATE_WINDOW_MS=600000  # 10분
SUBMIT_RATE_MAX=15

# 파일 업로드
UPLOAD_MAX_SIZE_MB=10

# 리버스 프록시 (Nginx 뒤에서 실행 시)
# TRUST_PROXY=1

# 모니터링
METRICS_TOKEN=CHANGE_ME_32_CHARS_MINIMUM
LOG_LEVEL=info
```

---

## 디렉터리 구조

```
ctf/
├── server.js                   # 앱 진입점, 미들웨어 조립
├── package.json
├── .env.example
├── schema_final.sql            # 통합 스키마 (Phase 1+2+3)
├── schema_phase3.sql           # Phase 3 단독 추가분
│
├── src/
│   ├── config/
│   │   └── db.js               # pg Pool, query(), withTransaction()
│   ├── controllers/
│   │   ├── authController.js   # 회원가입, 로그인, 로그아웃
│   │   ├── challengeController.js  # 문제 CRUD (player + operator)
│   │   ├── fileController.js   # 파일 업로드, 다운로드, 삭제
│   │   ├── noticeController.js # 공지 CRUD
│   │   └── submissionController.js # 플래그 제출, 히스토리, 스코어보드
│   ├── middleware/
│   │   ├── auth.js             # isAuthenticated, isOperator, isAdmin, isNotBanned
│   │   └── upload.js           # multer 설정, 매직 바이트 검증
│   ├── routes/
│   │   ├── authRoutes.js
│   │   ├── challengeRoutes.js
│   │   ├── fileRoutes.js
│   │   ├── indexRoutes.js
│   │   ├── noticeRoutes.js
│   │   ├── operatorRoutes.js
│   │   └── submissionRoutes.js
│   ├── services/
│   │   ├── auditLogger.js      # 감사 이벤트 DB 기록 (fire-and-forget)
│   │   ├── logger.js           # Winston 파일 로거
│   │   └── metrics.js          # Prometheus 카운터/히스토그램
│   └── views/                  # EJS 템플릿
│       ├── partials/           # header.ejs, footer.ejs
│       ├── auth/               # login.ejs, register.ejs
│       ├── challenges/         # index.ejs, show.ejs, form.ejs
│       ├── notices/            # index.ejs, show.ejs, form.ejs
│       ├── operator/           # challenges.ejs, challenge_files.ejs
│       └── submissions/        # history.ejs
│
├── uploads/                    # 파일 저장소 (public 외부, gitignore)
├── logs/                       # Winston 로그 (gitignore)
│
└── deploy/                     # 배포/운영 설정
    ├── nginx/                  # Nginx 설정, fail2ban
    ├── tls/                    # TLS 설정 가이드
    ├── grafana/                # Prometheus, Grafana, 알림 규칙
    ├── scripts/                # 백업, 로그 로테이션 스크립트
    ├── WINDOWS_DEPLOY_CHECKLIST.md
    ├── VMWARE_DEMO_PLAN.md
    └── PRESENTATION_CHECKLIST.md
```

---

## 라우트 목록

| 메서드 | 경로 | 설명 | 권한 |
|--------|------|------|------|
| GET | `/` | 홈 / 대시보드 | 공개 |
| GET | `/auth/login` | 로그인 폼 | guest |
| POST | `/auth/login` | 로그인 처리 | guest |
| GET | `/auth/register` | 회원가입 폼 | guest |
| POST | `/auth/register` | 회원가입 처리 | guest |
| POST | `/auth/logout` | 로그아웃 | 인증 |
| GET | `/challenges` | 문제 목록 | 공개 |
| GET | `/challenges/:id` | 문제 상세 | 인증 |
| POST | `/challenges/:id/submit` | 플래그 제출 | 인증 |
| GET | `/submissions` | 제출 히스토리 | 인증 |
| GET | `/submissions/scoreboard` | 스코어보드 | 공개 |
| GET | `/notices` | 공지 목록 | 공개 |
| GET | `/notices/:id` | 공지 상세 | 공개 |
| GET | `/files/:storedName/download` | 파일 다운로드 | 인증 |
| GET | `/operator/challenges` | 문제 관리 | operator+ |
| GET | `/operator/challenges/new` | 문제 추가 폼 | operator+ |
| POST | `/operator/challenges` | 문제 생성 | operator+ |
| GET | `/operator/challenges/:id/edit` | 문제 수정 폼 | operator+ |
| POST | `/operator/challenges/:id` | 문제 수정 | operator+ |
| POST | `/operator/challenges/:id/delete` | 문제 삭제 | operator+ |
| GET | `/operator/challenges/:id/files` | 파일 관리 | operator+ |
| POST | `/operator/challenges/:id/files` | 파일 업로드 | operator+ |
| POST | `/operator/challenges/:id/files/:fid/delete` | 파일 삭제 | operator+ |
| GET | `/operator/notices/new` | 공지 추가 폼 | operator+ |
| POST | `/operator/notices` | 공지 생성 | operator+ |
| GET | `/operator/notices/:id/edit` | 공지 수정 폼 | operator+ |
| POST | `/operator/notices/:id` | 공지 수정 | operator+ |
| POST | `/operator/notices/:id/delete` | 공지 삭제 | operator+ |
| GET | `/metrics` | Prometheus 메트릭 | Bearer token |

---

## Nginx + HTTPS 배포

`deploy/nginx/ctf.conf` 를 Nginx 에 적용하고,
`deploy/tls/tls_setup.md` 를 참고하여 인증서를 설정한다.

```bash
# .env 추가 설정 (프로덕션)
NODE_ENV=production
TRUST_PROXY=1
```

자세한 단계별 배포 절차: `deploy/WINDOWS_DEPLOY_CHECKLIST.md`

---

## 모니터링

```bash
# 메트릭 확인
curl -H "Authorization: Bearer <METRICS_TOKEN>" http://localhost:3000/metrics

# 감사 로그 조회
psql -U ctf_user -d ctf_platform \
  -c "SELECT event_type, username, ip_address, created_at FROM audit_logs ORDER BY created_at DESC LIMIT 20;"
```

Prometheus + Grafana 설치: `deploy/grafana/grafana_setup.md`

---

## 주요 보안 설계

- 모든 SQL: parameterized query (`$1, $2 ...`)
- 비밀번호: bcryptjs (rounds=12)
- 세션: httpOnly + secure(prod) + sameSite:lax, PostgreSQL 저장
- 세션 고정 방지: 로그인 시 `session.regenerate()`
- 파일 업로드: 확장자 + MIME + 매직 바이트 + 이중확장자 + 크기 5중 검증
- 파일 저장: `uploads/` (public 외부), UUID 이름, 인증된 다운로드만 허용
- Rate limit: 전역(100/15분) + 인증(10/15분) + 플래그제출(15/10분)
- 감사 로그: 12개 이벤트 타입 DB 기록

OWASP Top 10 대응 상세: `deploy/SECURITY_OWASP.md`
