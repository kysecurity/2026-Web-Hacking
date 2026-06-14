# CTF 플랫폼 Docker 실행 가이드

## 파일 구조
```
D:\ctf\
├── Dockerfile              ← Node.js 앱 이미지
├── docker-compose.yml      ← 전체 서비스 구성
├── .dockerignore
├── .env.docker             ← Docker용 환경변수 (.env 대신 사용)
└── docker/
    ├── init/
    │   └── 00_init.sh      ← DB 최초 초기화 스크립트
    ├── prometheus/
    │   └── prometheus.yml  ← Docker 내부 타겟용
    ├── nginx/
    │   └── nginx.conf      ← 리버스 프록시 설정
    └── grafana/
        └── provisioning/
            └── datasources/
                └── prometheus.yml
```

## VM에서 실행하기

### 1. Docker / Docker Compose 설치 (Ubuntu 기준)
```bash
curl -fsSL https://get.docker.com | sh
sudo usermod -aG docker $USER
newgrp docker
```

### 2. D:\ctf 폴더를 VM으로 복사
Windows → VMware 공유 폴더, SCP, USB 등으로 복사

### 3. 실행
```bash
cd /path/to/ctf

# .env.docker를 환경변수 파일로 지정해서 실행
docker compose --env-file .env.docker up -d

# 로그 확인
docker compose logs -f node
```

### 4. 접속
- CTF 앱:   http://VM_IP
- Grafana:  http://VM_IP:4000  (admin / <GRAFANA_ADMIN_PASSWORD 값>)
- Prometheus: http://VM_IP:9090 (127.0.0.1에만 바인딩)

## 비밀번호 변경 (선택)
`.env.docker` 에서 아래 값들을 변경:
```
DB_PASSWORD=새비밀번호
POSTGRES_ROOT_PASSWORD=새루트비밀번호
SESSION_SECRET=48자이상의랜덤문자열
METRICS_TOKEN=랜덤토큰
GRAFANA_ADMIN_PASSWORD=새그라파나비밀번호
```
> ⚠️ DB 볼륨이 이미 생성된 상태에서 DB_PASSWORD를 바꾸면 로그인 실패.
> 새로 시작하려면: `docker compose down -v` 후 다시 up

## 주요 명령어
```bash
# 전체 시작
docker compose --env-file .env.docker up -d

# 전체 중지
docker compose down

# 앱만 재시작
docker compose restart node

# DB 포함 전체 삭제 (데이터 날아감!)
docker compose down -v

# 앱 로그
docker compose logs -f node

# DB 직접 접속
docker compose exec db psql -U postgres -d ctf_platform
```

## 현재 포트 구성
| 서비스     | 내부 포트 | 외부 노출 |
|-----------|----------|----------|
| CTF 앱    | 3000     | Nginx 경유 |
| Nginx     | 80       | 80 (공개) |
| Prometheus| 9090     | 127.0.0.1:9090 |
| Grafana   | 4000     | 4000 (공개) |
| PostgreSQL| 5432     | 미노출 (내부만) |
