# M1Nu kit 밀키트몰 - 설치 및 보안 설정 가이드

## 📁 프로젝트 구조

```
웹사이트/
├── index.php               # 메인 홈페이지
├── install.php             # DB 설치 스크립트 (설치 후 삭제!)
├── metrics.php             # Prometheus 메트릭 엔드포인트
├── error.php               # 공통 에러 페이지
├── .htaccess               # Apache 보안 설정
├── robots.txt              # 크롤러 제한
│
├── config/
│   ├── config.php          # 사이트 설정
│   ├── database.php        # PDO DB 연결
│   └── security.php        # 보안 함수 모음
│
├── includes/
│   ├── header.php          # 공통 헤더
│   ├── footer.php          # 공통 푸터
│   └── functions.php       # 유틸리티 함수
│
├── auth/                   # 인증 관련
│   ├── login.php           # 로그인
│   ├── register.php        # 회원가입
│   ├── logout.php          # 로그아웃
│   ├── find-id.php         # 아이디/비밀번호 찾기
│   └── reset-password.php  # 비밀번호 재설정
│
├── board/                  # 커뮤니티 게시판
│   ├── index.php           # 게시글 목록
│   ├── write.php           # 글쓰기
│   ├── view.php            # 게시글 보기
│   ├── edit.php            # 게시글 수정
│   ├── delete.php          # 게시글 삭제
│   └── download.php        # 파일 다운로드
│
├── shop/                   # 쇼핑
│   ├── index.php           # 상품 목록
│   └── product.php         # 상품 상세
│
├── admin/                  # 관리자
│   ├── dashboard.php       # 대시보드
│   ├── users.php           # 회원 관리
│   ├── posts.php           # 게시글 관리
│   ├── logs.php            # 보안 로그
│   └── unblock-ip.php      # IP 차단 해제
│
├── monitoring/             # 모니터링
│   ├── prometheus.yml      # Prometheus 설정
│   ├── alert_rules.yml     # 알림 규칙
│   ├── alertmanager.yml    # Alertmanager 설정
│   ├── failover-webhook.php # 자동 URL 전환 웹훅
│   └── grafana-dashboard.json # Grafana 대시보드
│
├── uploads/                # 파일 업로드 (스크립트 실행 차단)
│   └── .htaccess
│
├── assets/
│   ├── css/style.css
│   └── js/main.js
│
└── logs/                   # 로그 파일 (웹 접근 차단)
```

---

## 🚀 설치 방법

### 1. 환경 요구사항
- **OS**: Windows Server 2019/2022 (VMware)
- **WAS**: Apache 2.4 + PHP 8.1+
- **DB**: MySQL 8.0 / MariaDB 10.6+
- **PHP 확장**: PDO, PDO_MySQL, fileinfo, openssl

### 2. MySQL 사용자 및 DB 생성
```sql
CREATE DATABASE m1nukit_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'm1nukit_user'@'localhost' IDENTIFIED BY 'M1NuKit@SecureDB2024!';
GRANT SELECT, INSERT, UPDATE, DELETE ON m1nukit_db.* TO 'm1nukit_user'@'localhost';
FLUSH PRIVILEGES;
```

### 3. config/config.php 수정
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'm1nukit_user');
define('DB_PASS', 'M1NuKit@SecureDB2024!');
define('SITE_URL', 'https://your-domain.com');
```

### 4. DB 설치
```
https://localhost/install.php?key=M1NuKit_Install_2024_SECRET
```
→ 설치 완료 후 install.php 즉시 삭제!

### 5. 관리자 로그인
- URL: `/admin/dashboard.php`
- **계정: m1nukit_master** (admin 사용 금지 - 보안)
- 비밀번호: `M1NuKit@Admin2024!` (첫 로그인 후 즉시 변경!)

---

## 🔒 보안 기능 목록

### OWASP Top 10 대응

| 순위 | 취약점 | 대응 방법 |
|------|--------|----------|
| A01 | 접근 제어 | 역할 기반 권한(master_admin/sub_admin/user), DB 재확인 |
| A02 | 암호화 실패 | HTTPS 강제, bcrypt(cost=12) 비밀번호 해시, SSL 헤더 |
| A03 | 인젝션 | PDO Prepared Statements, SQL패턴 차단, XSS 이스케이프 |
| A04 | 안전하지 않은 설계 | CSRF 토큰, 세션 재생성, 화이트리스트 검증 |
| A05 | 보안 설정 미흡 | 보안 헤더(CSP/HSTS/etc), 에러 정보 노출 차단, 디렉터리 인덱싱 차단 |
| A06 | 취약한 구성요소 | PHP 버전 노출 차단, 최신 라이브러리 사용 |
| A07 | 인증/세션 실패 | 세션 고정 공격 방어, IP 검증, 타임아웃, 강력한 비밀번호 정책 |
| A08 | 무결성 확인 | CSRF 토큰, 파일 MIME 검증, 파일 내용 스캔 |
| A09 | 보안 로깅 | security_logs 테이블, 파일 로그, Prometheus 메트릭 |
| A10 | SSRF | 오픈 리다이렉트 방어, 내부 URL 차단 |

### 추가 보안 기능

#### 🛡️ 무차별 대입 공격 방어
- 1분 내 5회 이상 실패 → IP 자동 차단
- 계정별 5회 실패 → 30분 계정 잠금
- 관리자 페이지에서 차단 IP 해제 가능

#### 🔒 파일 업로드 보안
- 확장자 화이트리스트 (jpg/png/pdf/doc/zip/txt만 허용)
- 이중 확장자 공격 방어 (file.php.jpg 차단)
- MIME 타입 실제 검사 (확장자 위조 방어)
- 파일 내용 내 악성 코드 스캔
- uploads/ 디렉터리에서 PHP 실행 완전 차단

#### 💉 SQL 인젝션 방어
- PDO Prepared Statements 전면 사용
- SQL 키워드 패턴 탐지 및 차단
- .htaccess URL 레벨 패턴 차단
- 탐지 시 보안 로그 기록

#### 👑 권한 관리 (권한 상승 공격 방어)
- admin/administrator 등 예약 계정명 등록 불가
- 권한 변경 시 DB 재확인 (세션 위조 방어)
- master_admin만 sub_admin 권한 부여 가능
- 모든 권한 변경 로그 기록

---

## 📊 모니터링 설정

### Prometheus + Node Exporter + Grafana

#### 설치 (Windows Server)
```powershell
# 1. Prometheus 다운로드 및 실행
.\prometheus.exe --config.file=monitoring\prometheus.yml

# 2. Node Exporter (서버 메트릭)
.\node_exporter.exe

# 3. Grafana 대시보드
# grafana-dashboard.json 임포트
```

#### Prometheus Exporter 추가 목록
| Exporter | 포트 | 용도 |
|----------|------|------|
| Node Exporter | 9100 | CPU/메모리/디스크/네트워크 |
| MySQL Exporter | 9104 | DB 성능 |
| Apache Exporter | 9117 | 웹서버 |
| Blackbox Exporter | 9115 | HTTP/SSL 모니터링 |

### 사이트 다운 시 자동 URL 전환
1. Blackbox Exporter가 1분간 HTTP 응답 실패 감지
2. Prometheus → AlertManager에 `WebsiteDown` 알림
3. AlertManager → `failover-webhook.php` 웹훅 호출
4. 웹훅에서 HAProxy/Nginx upstream 변경 실행
5. 백업 서버로 트래픽 자동 전환

---

## 🔐 SSL VPN 설정 (관리 서버 접근 제어)

### Windows Server - IKEv2 VPN 설정
```powershell
# RRAS 설치
Install-RemoteAccess -VpnType VpnS2S

# 관리자 페이지 VPN IP만 허용
# .htaccess에 추가:
# <Directory "/var/www/html/admin">
#   Order Deny,Allow
#   Deny from all
#   Allow from 10.0.0.0/24  # VPN 대역
# </Directory>
```

---

## 🗄️ DB 로그 백업

### 자동 백업 스크립트 (Windows Task Scheduler)
```bat
@echo off
set BACKUP_DIR=C:\backups\m1nukit
set DATE=%date:~0,10%
mysqldump -u m1nukit_user -pM1NuKit@SecureDB2024! m1nukit_db > "%BACKUP_DIR%\backup_%DATE%.sql"
```

### 보안 로그 테이블 자동 정리 (30일 보관)
```sql
-- MySQL Event Scheduler
CREATE EVENT cleanup_old_logs
ON SCHEDULE EVERY 1 DAY
DO DELETE FROM security_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY);
```
