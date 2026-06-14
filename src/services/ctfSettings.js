'use strict';

const db = require('../config/db');

// ── 인메모리 캐시 (DB 부하 최소화) ────────────────────────────
// TTL: 3초 — 관리자 버튼 클릭 직후 빠르게 반영
let _cache    = {};
let _fetchedAt = 0;
const CACHE_TTL = 3000;

function invalidate() {
  _fetchedAt = 0;
}

async function getAll() {
  if (Date.now() - _fetchedAt < CACHE_TTL) return _cache;
  try {
    const r = await db.query('SELECT key, value FROM ctf_settings');
    _cache = {};
    for (const row of r.rows) _cache[row.key] = row.value;
    _fetchedAt = Date.now();
  } catch (e) {
    // DB 오류 시 캐시 그대로 반환 (서버 시작 직후에는 빈 객체)
    console.error('[CTF_SETTINGS] getAll 오류:', e.message);
  }
  return _cache;
}

async function get(key) {
  const all = await getAll();
  return all[key] ?? null;
}

async function set(key, value) {
  await db.query(
    `INSERT INTO ctf_settings (key, value)
     VALUES ($1, $2)
     ON CONFLICT (key) DO UPDATE SET value = EXCLUDED.value`,
    [key, String(value)]
  );
  invalidate();
}

async function remove(key) {
  await db.query('DELETE FROM ctf_settings WHERE key = $1', [key]);
  invalidate();
}

// ── CTF 상태 요약 객체 반환 ──────────────────────────────────
// state: 'pending' | 'running' | 'ended'
async function getCtfState() {
  const all = await getAll();
  return {
    state:    all.ctf_state             || 'pending',
    startAt:  all.ctf_start_at          || null,
    endAt:    all.ctf_end_at            || null,
    freezeAt: all.scoreboard_freeze_at  || null,
  };
}

module.exports = { get, set, remove, getAll, getCtfState, invalidate };
