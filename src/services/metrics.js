'use strict';

/**
 * CTF 플랫폼 — Prometheus 메트릭 (prom-client v15)
 *
 * 수집 항목:
 *   [HTTP]
 *     ctf_http_requests_total             — 요청 수 (method, route, status)
 *     ctf_http_request_duration_seconds   — 응답시간 히스토그램
 *   [인증]
 *     ctf_login_attempts_total            — 로그인 시도 (result: success|fail)
 *     ctf_register_attempts_total         — 회원가입 시도 (result: success|fail)
 *     ctf_password_reset_attempts_total   — 비밀번호 재설정 시도
 *     ctf_auth_errors_total               — 인증 오류 (type: unauthorized|forbidden, route)
 *   [세션]
 *     ctf_active_sessions_total           — 현재 활성 세션 수 (DB 조회, Gauge)
 *   [플래그 제출]
 *     ctf_flag_submissions_total          — 제출 수 (result: correct|incorrect)
 *   [문제/콘텐츠]
 *     ctf_challenge_views_total           — 문제 조회 수
 *     ctf_scoreboard_views_total          — 스코어보드 조회 수
 *     ctf_writeup_views_total             — 라이트업 조회 수
 *   [파일]
 *     ctf_file_uploads_total              — 파일 업로드 수
 *     ctf_file_downloads_total            — 파일 다운로드 수
 *   [운영/관리]
 *     ctf_admin_actions_total             — 어드민 액션 (action: ban|unban|role_change|...)
 *     ctf_operator_actions_total          — 운영자 액션 (action: challenge_create|...)
 *   [보안]
 *     ctf_rate_limit_hits_total           — Rate limit 초과 (endpoint)
 *     ctf_suspicious_requests_total       — 의심 요청 (reason)
 *
 * 스크레이프: GET /metrics
 *   1차: IP 화이트리스트 (127.0.0.1 + METRICS_ALLOWED_IPS)
 *   2차: Authorization: Bearer <METRICS_TOKEN>
 */

const client = require('prom-client');
const db     = require('../config/db');

const register = new client.Registry();
register.setDefaultLabels({ app: 'konyang-ctf' });
client.collectDefaultMetrics({ register });

/* ═══════════════════════════════════════════════
   HTTP 계측
═══════════════════════════════════════════════ */
const httpRequestsTotal = new client.Counter({
  name:       'ctf_http_requests_total',
  help:       'Total HTTP requests',
  labelNames: ['method', 'route', 'status'],
  registers:  [register],
});

const httpRequestDuration = new client.Histogram({
  name:       'ctf_http_request_duration_seconds',
  help:       'HTTP request duration in seconds',
  labelNames: ['method', 'route', 'status'],
  buckets:    [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0],
  registers:  [register],
});

/* ═══════════════════════════════════════════════
   인증
═══════════════════════════════════════════════ */
const loginAttemptsTotal = new client.Counter({
  name:       'ctf_login_attempts_total',
  help:       'Login attempts by result',
  labelNames: ['result'],  // success | fail
  registers:  [register],
});

const registerAttemptsTotal = new client.Counter({
  name:       'ctf_register_attempts_total',
  help:       'Registration attempts by result',
  labelNames: ['result'],  // success | fail
  registers:  [register],
});

const passwordResetTotal = new client.Counter({
  name:      'ctf_password_reset_attempts_total',
  help:      'Password reset attempts',
  registers: [register],
});

const authErrorsTotal = new client.Counter({
  name:       'ctf_auth_errors_total',
  help:       'Auth errors (401 unauthorized / 403 forbidden)',
  labelNames: ['type', 'route'],
  registers:  [register],
});

/* ═══════════════════════════════════════════════
   세션 (Gauge — 주기적 DB 조회)
═══════════════════════════════════════════════ */
const activeSessionsGauge = new client.Gauge({
  name:      'ctf_active_sessions_total',
  help:      'Active sessions in the last 30 minutes (from DB)',
  registers: [register],
});

// 30분 내 활동한 세션을 DB에서 집계 (connect-pg-simple 기준)
async function refreshActiveSessions() {
  try {
    const result = await db.query(
      `SELECT COUNT(*) AS cnt
         FROM session
        WHERE expire > NOW()
          AND (sess::jsonb -> 'user') IS NOT NULL`
    );
    activeSessionsGauge.set(parseInt(result.rows[0]?.cnt ?? 0, 10));
  } catch {
    /* 세션 테이블 없으면 무시 */
  }
}
// 60초마다 갱신 (서버 시작 후 5초 뒤 최초 실행)
setTimeout(async () => {
  await refreshActiveSessions();
  setInterval(refreshActiveSessions, 60_000);
}, 5_000);

/* ═══════════════════════════════════════════════
   플래그 제출
═══════════════════════════════════════════════ */
const flagSubmissionsTotal = new client.Counter({
  name:       'ctf_flag_submissions_total',
  help:       'Flag submission attempts by result',
  labelNames: ['result'],  // correct | incorrect
  registers:  [register],
});

/* ═══════════════════════════════════════════════
   문제 / 콘텐츠
═══════════════════════════════════════════════ */
const challengeViewsTotal = new client.Counter({
  name:       'ctf_challenge_views_total',
  help:       'Challenge detail page views',
  labelNames: ['challenge_id'],
  registers:  [register],
});

const scoreboardViewsTotal = new client.Counter({
  name:      'ctf_scoreboard_views_total',
  help:      'Scoreboard page views',
  registers: [register],
});

const writeupViewsTotal = new client.Counter({
  name:      'ctf_writeup_views_total',
  help:      'Writeup page views',
  registers: [register],
});

/* ═══════════════════════════════════════════════
   파일
═══════════════════════════════════════════════ */
const fileUploadsTotal = new client.Counter({
  name:      'ctf_file_uploads_total',
  help:      'Successful file uploads',
  registers: [register],
});

const fileDownloadsTotal = new client.Counter({
  name:      'ctf_file_downloads_total',
  help:      'File download requests',
  registers: [register],
});

/* ═══════════════════════════════════════════════
   운영 / 관리
═══════════════════════════════════════════════ */
const adminActionsTotal = new client.Counter({
  name:       'ctf_admin_actions_total',
  help:       'Admin actions performed',
  labelNames: ['action'],
  // action: ban | unban | role_change | force_reset | challenge_delete | ...
  registers:  [register],
});

const operatorActionsTotal = new client.Counter({
  name:       'ctf_operator_actions_total',
  help:       'Operator actions performed',
  labelNames: ['action'],
  // action: challenge_create | challenge_update | file_upload | notice_create | ...
  registers:  [register],
});

/* ═══════════════════════════════════════════════
   보안
═══════════════════════════════════════════════ */
const rateLimitHitsTotal = new client.Counter({
  name:       'ctf_rate_limit_hits_total',
  help:       'Rate limit hits by endpoint',
  labelNames: ['endpoint'],
  registers:  [register],
});

const suspiciousRequestsTotal = new client.Counter({
  name:       'ctf_suspicious_requests_total',
  help:       'Suspicious request events',
  labelNames: ['reason'],
  // reason: invalid_token | admin_path_probe | repeated_404 | ...
  registers:  [register],
});

/* ═══════════════════════════════════════════════
   시작 시 카운터 사전 초기화 (prom-client: 첫 inc 전까지 시리즈 미노출 방지)
═══════════════════════════════════════════════ */
function preInitMetrics() {
  // 인증
  loginAttemptsTotal.inc({ result: 'success' }, 0);
  loginAttemptsTotal.inc({ result: 'fail' }, 0);
  registerAttemptsTotal.inc({ result: 'success' }, 0);
  registerAttemptsTotal.inc({ result: 'fail' }, 0);
  // 플래그
  flagSubmissionsTotal.inc({ result: 'correct' }, 0);
  flagSubmissionsTotal.inc({ result: 'incorrect' }, 0);
  // 인증 오류
  authErrorsTotal.inc({ type: 'unauthorized', route: '_init' }, 0);
  authErrorsTotal.inc({ type: 'forbidden',    route: '_init' }, 0);
  // Rate limit
  rateLimitHitsTotal.inc({ endpoint: 'global' }, 0);
  rateLimitHitsTotal.inc({ endpoint: 'auth'   }, 0);
  rateLimitHitsTotal.inc({ endpoint: 'submit' }, 0);
  rateLimitHitsTotal.inc({ endpoint: 'upload' }, 0);
  // 보안
  suspiciousRequestsTotal.inc({ reason: 'admin_path_probe' }, 0);
  suspiciousRequestsTotal.inc({ reason: 'repeated_404'     }, 0);
  // 기타
  scoreboardViewsTotal.inc(0);
  writeupViewsTotal.inc(0);
  fileUploadsTotal.inc(0);
  fileDownloadsTotal.inc(0);
  adminActionsTotal.inc({ action: 'ban'         }, 0);
  adminActionsTotal.inc({ action: 'unban'       }, 0);
  adminActionsTotal.inc({ action: 'role_change' }, 0);
  operatorActionsTotal.inc({ action: 'challenge_create' }, 0);
  operatorActionsTotal.inc({ action: 'challenge_update' }, 0);
  operatorActionsTotal.inc({ action: 'file_upload'      }, 0);
  operatorActionsTotal.inc({ action: 'notice_create'    }, 0);
}
// 즉시 실행
preInitMetrics();

/* ═══════════════════════════════════════════════
   HTTP 계측 미들웨어
═══════════════════════════════════════════════ */
function metricsMiddleware(req, res, next) {
  const startNs = process.hrtime.bigint();

  res.on('finish', () => {
    if (req.path === '/metrics') return;

    const durationSec = Number(process.hrtime.bigint() - startNs) / 1e9;
    const route  = req.route?.path
      || req.path.replace(/\/\d+/g, '/:id').replace(/\/[a-f0-9-]{36}/g, '/:uuid')
      || 'unknown';
    const labels = { method: req.method, route, status: res.statusCode };

    httpRequestsTotal.inc(labels);
    httpRequestDuration.observe(labels, durationSec);

    // 401/403 보안 메트릭
    if (res.statusCode === 401) {
      authErrorsTotal.inc({ type: 'unauthorized', route });
    } else if (res.statusCode === 403) {
      authErrorsTotal.inc({ type: 'forbidden', route });
    }

    // 429 Rate limit 추적
    if (res.statusCode === 429) {
      const ep = route.startsWith('/auth') ? 'auth'
               : route.includes('submit')  ? 'submit'
               : route.includes('upload')  ? 'upload'
               : 'global';
      rateLimitHitsTotal.inc({ endpoint: ep });
    }

    // /admin, /operator 경로 접근 감시
    if (/^\/(admin|operator)/.test(route) && res.statusCode !== 200) {
      suspiciousRequestsTotal.inc({ reason: 'admin_path_probe' });
    }
  });

  next();
}

/* ═══════════════════════════════════════════════
   메트릭 엔드포인트 인증 미들웨어
   1차: IP 화이트리스트  2차: Bearer 토큰
═══════════════════════════════════════════════ */
const LOOPBACK = new Set(['127.0.0.1', '::1', '::ffff:127.0.0.1']);

function getClientIp(req) {
  return req.headers['x-real-ip'] || req.ip || req.socket?.remoteAddress || '';
}

function metricsAuth(req, res, next) {
  const clientIp  = getClientIp(req);
  const extraIps  = (process.env.METRICS_ALLOWED_IPS || '').split(',').map(s => s.trim()).filter(Boolean);
  const allowedIps = new Set([...LOOPBACK, ...extraIps]);

  if (!allowedIps.has(clientIp)) {
    return res.status(404).end();
  }

  const token = process.env.METRICS_TOKEN || '';
  if (token.length < 16) {
    return res.status(503).type('text').send('# metrics disabled: METRICS_TOKEN not configured\n');
  }

  const authHeader = req.headers.authorization || '';
  const fromHeader = authHeader.startsWith('Bearer ') ? authHeader.slice(7) : '';
  const fromQuery  = typeof req.query.token === 'string' ? req.query.token : '';
  const provided   = fromHeader || fromQuery;

  if (!provided || provided !== token) {
    res.set('WWW-Authenticate', 'Bearer realm="ctf-metrics"');
    return res.status(401).type('text').send('# Unauthorized\n');
  }
  next();
}

module.exports = {
  register,
  // HTTP
  httpRequestsTotal,
  httpRequestDuration,
  metricsMiddleware,
  // 인증
  loginAttemptsTotal,
  registerAttemptsTotal,
  passwordResetTotal,
  authErrorsTotal,
  // 세션
  activeSessionsGauge,
  // 제출
  flagSubmissionsTotal,
  // 콘텐츠
  challengeViewsTotal,
  scoreboardViewsTotal,
  writeupViewsTotal,
  // 파일
  fileUploadsTotal,
  fileDownloadsTotal,
  // 운영
  adminActionsTotal,
  operatorActionsTotal,
  // 보안
  rateLimitHitsTotal,
  suspiciousRequestsTotal,
  // 엔드포인트 인증
  metricsAuth,
};
