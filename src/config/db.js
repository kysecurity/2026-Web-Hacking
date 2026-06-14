'use strict';

const { Pool } = require('pg');

// 환경변수 미설정 시 조기 실패
const required = ['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'];
for (const key of required) {
  if (!process.env[key]) {
    throw new Error(`[DB] 환경변수 누락: ${key}`);
  }
}

const pool = new Pool({
  host:     process.env.DB_HOST,
  port:     parseInt(process.env.DB_PORT, 10),
  database: process.env.DB_NAME,
  user:     process.env.DB_USER,
  password: process.env.DB_PASSWORD,
  // 연결 풀 설정
  max:              10,   // 최대 연결 수
  idleTimeoutMillis: 30000,
  connectionTimeoutMillis: 5000,
  // SSL: 프로덕션 환경에서는 ssl: { rejectUnauthorized: true } 로 변경
  ssl: process.env.NODE_ENV === 'production'
    ? { rejectUnauthorized: true }
    : false,
});

// 연결 오류 로깅 (프로세스는 종료하지 않음)
pool.on('error', (err) => {
  console.error('[DB] 풀 오류:', err.message);
});

/**
 * parameterized query 래퍼
 * 사용: await query('SELECT * FROM users WHERE id = $1', [id])
 */
async function query(text, params) {
  const start = Date.now();
  try {
    const result = await pool.query(text, params);
    if (process.env.NODE_ENV === 'development') {
      const duration = Date.now() - start;
      console.debug(`[DB] ${duration}ms | ${text.slice(0, 80)}`);
    }
    return result;
  } catch (err) {
    console.error('[DB] 쿼리 오류:', err.message);
    throw err;
  }
}

/**
 * 트랜잭션 헬퍼
 * 사용: await withTransaction(async (client) => { ... })
 */
async function withTransaction(fn) {
  const client = await pool.connect();
  try {
    await client.query('BEGIN');
    const result = await fn(client);
    await client.query('COMMIT');
    return result;
  } catch (err) {
    await client.query('ROLLBACK');
    throw err;
  } finally {
    client.release();
  }
}

/**
 * 앱 시작 시 DB 연결 확인
 */
async function checkConnection() {
  const result = await query('SELECT NOW() AS now');
  console.log('[DB] 연결 성공 -', result.rows[0].now);
}

module.exports = { query, withTransaction, checkConnection, pool };
