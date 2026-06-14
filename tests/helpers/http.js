'use strict';

/**
 * 통합 테스트용 HTTP 헬퍼
 *
 * - 모든 요청은 redirect: 'manual' 로 리다이렉트를 따르지 않음
 * - 상태 코드와 Location 헤더로 결과 판정
 * - 쿠키 유지가 필요한 테스트는 CookieJar 사용
 */

const BASE_URL = process.env.TEST_BASE_URL || 'http://localhost:3000';

/**
 * URL-encoded POST 요청
 */
async function post(path, body, { headers = {}, cookieHeader = '' } = {}) {
  const params = new URLSearchParams(body).toString();
  return fetch(`${BASE_URL}${path}`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
      ...(cookieHeader ? { Cookie: cookieHeader } : {}),
      ...headers,
    },
    body: params,
    redirect: 'manual',
  });
}

/**
 * GET 요청
 */
async function get(path, { cookieHeader = '' } = {}) {
  return fetch(`${BASE_URL}${path}`, {
    headers: cookieHeader ? { Cookie: cookieHeader } : {},
    redirect: 'manual',
  });
}

/**
 * 응답에서 Set-Cookie 헤더를 파싱해 단순 쿠키 문자열로 반환
 * (세션 쿠키 1개만 추출 — 복잡한 jar 불필요)
 */
function extractCookies(res) {
  const raw = res.headers.getSetCookie?.() ?? [];
  return raw.map((c) => c.split(';')[0]).join('; ');
}

/**
 * 서버 가용성 확인 (최대 retries 회 시도)
 */
async function waitForServer(retries = 5, delayMs = 1000) {
  for (let i = 0; i < retries; i++) {
    try {
      const res = await fetch(`${BASE_URL}/auth/login`, { redirect: 'manual' });
      if (res.status < 500) return true;
    } catch {
      // 연결 실패 — 재시도
    }
    await new Promise((r) => setTimeout(r, delayMs));
  }
  return false;
}

module.exports = { post, get, extractCookies, waitForServer, BASE_URL };
