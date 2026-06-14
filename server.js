'use strict';

// 환경변수 최우선 로드
require('dotenv').config();

const express    = require('express');
const session    = require('express-session');
const helmet     = require('helmet');
const { anonGlobalLimiter, authedGlobalLimiter } = require('./src/middleware/rateLimiters');
const path       = require('path');
const fs         = require('fs');
const http       = require('http');
const https      = require('https');

// PostgreSQL 세션 스토어
const pgSession  = require('connect-pg-simple')(session);
const { pool, checkConnection } = require('./src/config/db');

// 서비스 계층
const logger       = require('./src/services/logger');
const { metricsMiddleware, metricsAuth, register } = require('./src/services/metrics');
const ctfSettings  = require('./src/services/ctfSettings');

// 라우터 — Phase 1
const indexRoutes      = require('./src/routes/indexRoutes');
const authRoutes       = require('./src/routes/authRoutes');
// 라우터 — Phase 2
const noticeRoutes     = require('./src/routes/noticeRoutes');
const challengeRoutes  = require('./src/routes/challengeRoutes');
const operatorRoutes   = require('./src/routes/operatorRoutes');
const submissionRoutes = require('./src/routes/submissionRoutes');
// 라우터 — Phase 3
const fileRoutes       = require('./src/routes/fileRoutes');
// 라우터 — Phase 5-A
const scoreboardRoutes = require('./src/routes/scoreboardRoutes');
// 라우터 — Phase 5-B
const writeupRoutes    = require('./src/routes/writeupRoutes');
// 라우터 — Phase 5-C
const mypageRoutes     = require('./src/routes/mypageRoutes');
// 라우터 — Phase 5-D (Admin)
const adminRoutes      = require('./src/routes/adminRoutes');
// 라우터 — Phase 6 (Teams)
const teamRoutes       = require('./src/routes/teamRoutes');

// ============================================================
const app  = express();
const PORT = parseInt(process.env.PORT, 10) || 3000;
// ============================================================

// ── 업로드/로그 디렉터리 부재 시 조기 생성 ──────────────────
for (const dir of ['uploads', 'logs']) {
  const fullPath = path.join(__dirname, dir);
  if (!fs.existsSync(fullPath)) {
    fs.mkdirSync(fullPath, { recursive: true });
    logger.info(`[SERVER] 디렉터리 생성: ${fullPath}`);
  }
}

// ── 리버스 프록시 신뢰 설정 ──────────────────────────────────
// 배포 환경: nginx/Caddy 뒤에서 실행 시 TRUST_PROXY=1 로 설정
// 개발 환경: TRUST_PROXY 미설정 → X-Forwarded-For 무시
// ⚠️ true 로 설정하면 모든 X-Forwarded-For 헤더를 신뢰하게 되어 위험
//    반드시 프록시 홉 수(1, 2, ...)를 명시할 것
if (process.env.TRUST_PROXY) {
  const proxyValue = parseInt(process.env.TRUST_PROXY, 10);
  if (!isNaN(proxyValue) && proxyValue > 0) {
    app.set('trust proxy', proxyValue);
    logger.info(`[SERVER] trust proxy = ${proxyValue}`);
  }
}

// ── 보안 헤더 (helmet) ────────────────────────────────────────
app.use(helmet({
  contentSecurityPolicy: {
    directives: {
      defaultSrc: ["'self'"],
      scriptSrc:  ["'self'"],
      styleSrc:   ["'self'", "'unsafe-inline'"],  // 인라인 CSS 허용 (추후 nonce로 교체)
      imgSrc:     ["'self'", 'data:'],
      fontSrc:    ["'self'"],
      objectSrc:  ["'none'"],
      frameAncestors: ["'none'"],
    },
  },
  hsts: {
    maxAge: 31536000,
    includeSubDomains: true,
  },
}));

// ── 요청 파싱 ────────────────────────────────────────────────
app.use(express.urlencoded({ extended: false, limit: '10kb' }));
app.use(express.json({ limit: '10kb' }));

// ── 구조화 HTTP 로깅 (morgan → Winston) ──────────────────────
// production 은 combined 형식, development 는 dev 형식으로 winston 에 전달
if (process.env.NODE_ENV !== 'test') {
  app.use((req, res, next) => {
    res.on('finish', () => {
      logger.http(`${req.method} ${req.originalUrl} ${res.statusCode}`, {
        ip: req.ip,
        ua: req.headers['user-agent']?.slice(0, 128),
      });
    });
    next();
  });
}

// ── Prometheus 계측 미들웨어 ─────────────────────────────────
app.use(metricsMiddleware);

// ── 세션 (PostgreSQL 세션 스토어) ─────────────────────────────
// ⚠️ 세션이 전역 속도 제한보다 먼저 로드되어야 함
//    anonGlobalLimiter / authedGlobalLimiter 의 skip 함수가
//    req.session?.user 를 확인하므로 세션이 먼저 파싱되어야 올바르게 동작
app.use(session({
  store: new pgSession({
    pool,
    tableName: 'session',
    createTableIfMissing: true,
    pruneSessionInterval: 60,
  }),
  name:   'ctf.sid',
  secret: process.env.SESSION_SECRET,
  resave: false,
  saveUninitialized: false,
  cookie: {
    httpOnly: true,
    secure:   process.env.NODE_ENV === 'production' ||
              !!(process.env.HTTPS_CERT && process.env.HTTPS_KEY),
    sameSite: 'lax',
    maxAge:   1000 * 60 * 60 * 8,
  },
}));

// ── CTF 상태 주입 (모든 뷰에서 ctfState 접근 가능) ──────────────
app.use(async (req, res, next) => {
  try {
    res.locals.ctfState = await ctfSettings.getCtfState();
  } catch {
    res.locals.ctfState = { state: 'pending', startAt: null, endAt: null, freezeAt: null };
  }
  next();
});

// ── 전역 속도 제한 (세션 이후에 배치 — skip 함수가 req.session.user 사용) ─
// 계층 구조:
//   anonGlobalLimiter  : 비인증 사용자 — IP 기반 600/15min (NAT 환경 대응)
//   authedGlobalLimiter: 인증된 사용자 — userId 기반 800/15min (세션 탈취 봇 차단)
//   라우트별 세부 제한  : src/middleware/rateLimiters.js 참고
app.use(anonGlobalLimiter);
app.use(authedGlobalLimiter);

// ── 뷰 엔진 ──────────────────────────────────────────────────
app.set('view engine', 'ejs');
app.set('views', path.join(__dirname, 'src', 'views'));

// ── 정적 파일 서빙 (public/) — Chart.js 등 클라이언트 에셋 ──
// helmet CSP scriptSrc: ['self'] 정책을 지키기 위해 외부 CDN 대신 로컬 제공
app.use('/public', express.static(path.join(__dirname, 'public')));

// ── Prometheus 메트릭 엔드포인트 ─────────────────────────────
// 인증: Authorization: Bearer <METRICS_TOKEN>  또는  ?token=<METRICS_TOKEN>
// Prometheus scrape_config 예시:
//   bearer_token: '<METRICS_TOKEN>'
//   metrics_path: /metrics
app.get('/metrics', metricsAuth, async (_req, res) => {
  res.set('Content-Type', register.contentType);
  res.end(await register.metrics());
});

// ── 헬스체크 (blackbox exporter용) ──────────────────────────────
app.get('/healthz', (req, res) => {
  res.json({ status: 'ok', uptime: process.uptime(), timestamp: Date.now() });
});

// ── 라우트 연결 ───────────────────────────────────────────────
app.use('/',            indexRoutes);
app.use('/auth',        authRoutes);
app.use('/notices',     noticeRoutes);
app.use('/challenges',  challengeRoutes);
app.use('/operator',    operatorRoutes);
app.use('/submissions', submissionRoutes);
app.use('/files',       fileRoutes);
app.use('/scoreboard',  scoreboardRoutes);
app.use('/writeups',    writeupRoutes);
app.use('/mypage',      mypageRoutes);
app.use('/admin',       adminRoutes);
app.use('/teams',       teamRoutes);

// ── 404 처리 ─────────────────────────────────────────────────
app.use((req, res) => {
  if (req.xhr || req.headers.accept?.includes('application/json')) {
    return res.status(404).json({ error: '페이지를 찾을 수 없습니다.' });
  }
  return res.status(404).render('error', {
    code:    404,
    message: '페이지를 찾을 수 없습니다.',
    user:    req.session.user || null,
  });
});

// ── 전역 에러 핸들러 ──────────────────────────────────────────
// eslint-disable-next-line no-unused-vars
app.use((err, req, res, next) => {
  logger.error('[SERVER] 처리되지 않은 오류', { error: err.message, stack: err.stack });
  if (req.xhr || req.headers.accept?.includes('application/json')) {
    return res.status(500).json({ error: '서버 오류가 발생했습니다.' });
  }
  return res.status(500).render('error', {
    code:    500,
    message: '서버 오류가 발생했습니다.',
    user:    req.session.user || null,
  });
});

// ── HTTPS 설정 로드 ───────────────────────────────────────────
const HTTPS_PORT  = parseInt(process.env.HTTPS_PORT, 10) || 3443;
const CERT_PATH   = process.env.HTTPS_CERT ? path.resolve(__dirname, process.env.HTTPS_CERT) : null;
const KEY_PATH    = process.env.HTTPS_KEY  ? path.resolve(__dirname, process.env.HTTPS_KEY)  : null;
const HTTPS_READY = CERT_PATH && KEY_PATH && fs.existsSync(CERT_PATH) && fs.existsSync(KEY_PATH);

// ── HTTP → HTTPS 리다이렉트 앱 ────────────────────────────────
const httpApp = express();
httpApp.use((req, res) => {
  const host = req.headers.host?.replace(/:\d+$/, '');
  const redirectUrl = `https://${host}:${HTTPS_PORT}${req.url}`;
  res.redirect(301, redirectUrl);
});

// ── 서버 기동 ─────────────────────────────────────────────────
async function start() {
  try {
    await checkConnection();

    if (HTTPS_READY) {
      // ── HTTPS 서버 (메인) ──────────────────────────────────
      const tlsOptions = {
        key:  fs.readFileSync(KEY_PATH),
        cert: fs.readFileSync(CERT_PATH),
        // 권장 TLS 설정
        minVersion:   'TLSv1.2',
        ciphers: [
          'TLS_AES_256_GCM_SHA384',
          'TLS_CHACHA20_POLY1305_SHA256',
          'TLS_AES_128_GCM_SHA256',
          'ECDHE-RSA-AES256-GCM-SHA384',
          'ECDHE-RSA-AES128-GCM-SHA256',
        ].join(':'),
      };

      https.createServer(tlsOptions, app).listen(HTTPS_PORT, () => {
        logger.info(`[SERVER] HTTPS 기동 완료 → https://localhost:${HTTPS_PORT}`);
      });

      // ── HTTP 서버 (리다이렉트 전용) ────────────────────────
      http.createServer(httpApp).listen(PORT, () => {
        logger.info(`[SERVER] HTTP 리다이렉트 → http://localhost:${PORT} → https://localhost:${HTTPS_PORT}`);
      });

    } else {
      // ── HTTPS 인증서 없음 → HTTP 폴백 ─────────────────────
      logger.warn('[SERVER] HTTPS 인증서 없음 — HTTP 모드로 기동 (개발 전용)');
      app.listen(PORT, () => {
        logger.info(`[SERVER] 기동 완료 → http://localhost:${PORT}`);
      });
    }

    logger.info(`[SERVER] 환경: ${process.env.NODE_ENV || 'development'}`);

  } catch (err) {
    logger.error('[SERVER] 기동 실패', { error: err.message });
    process.exit(1);
  }
}

start();
