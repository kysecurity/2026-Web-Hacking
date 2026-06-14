FROM node:20-alpine

# 필수 패키지 (bcryptjs 네이티브 바인딩 없이도 동작하므로 최소만)
RUN apk add --no-cache dumb-init

WORKDIR /app

# 의존성만 먼저 복사 (레이어 캐시 최적화)
COPY package*.json ./
RUN npm ci --only=production

# 소스 전체 복사
COPY . .

# 업로드/로그 디렉터리 생성 (볼륨 마운트 전 소유권 확보)
RUN mkdir -p uploads logs

# 컨테이너 내부 포트
EXPOSE 3000

# PID 1 → dumb-init으로 시그널 올바르게 처리
ENTRYPOINT ["dumb-init", "--"]
CMD ["node", "server.js"]
