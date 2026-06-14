'use strict';

/**
 * 아이디 / 비밀번호 정책 유틸리티
 *
 * ── 아이디 정책 ──────────────────────────────────────────────
 *  정규식: ^[A-Za-z0-9_-]{5,32}$
 *  · 최소 5자, 최대 32자
 *  · 허용: 영문 대소문자, 숫자, _ , -
 *  · 금지: 공백, 그 외 특수문자 전부
 *
 * ── 비밀번호 정책 ────────────────────────────────────────────
 *  정규식: ^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[SPECIAL])[ALLOWED]{8,64}$
 *  · 최소 8자, 최대 64자
 *  · 필수 포함: 영문 대문자 1+, 소문자 1+, 숫자 1+, 허용 특수문자 1+
 *  · 공백 불가 (앞뒤 포함 전체)
 *  · 허용 특수문자: ! @ # $ % ^ & * ( ) - _ + = [ ] { } | ; : . , ? / ~
 *  · 금지 문자: ' " \ < > ` 및 공백/제어문자 (인젝션 벡터 방지)
 */

const MIN_LEN = 8;
const MAX_LEN = 64;

// ── 아이디 ─────────────────────────────────────────────────────
const USERNAME_RE = /^[A-Za-z0-9_-]{5,32}$/;

// ── 비밀번호 ───────────────────────────────────────────────────
// 허용 특수문자 목록 (화면 표시용)
const ALLOWED_SPECIAL = '!@#$%^&*()-_+=[]{}|;:.,?/~';

// 허용 특수문자 중 1개 이상 존재 여부
// 주의: / 는 정규식 내에서 \/ 로 이스케이프
const ALLOWED_SPECIAL_RE = /[!@#$%^&*()\-_+=\[\]{}|;:.,?\/~]/;

// 허용 문자 범위 (영문 + 숫자 + 허용 특수문자만)
const VALID_CHARS_RE = /^[A-Za-z0-9!@#$%^&*()\-_+=\[\]{}|;:.,?\/~]+$/;

// 금지 문자 패턴: ' " \ < > ` 및 공백/제어문자
const FORBIDDEN_CHARS_RE = /['"\\\<>`\s\x00-\x1F\x7F]/;

// 흔한 비밀번호 블랙리스트 (소문자 비교)
const COMMON_PASSWORDS = new Set([
  'password', 'password1', 'password!', 'passw0rd',
  '12345678', '123456789', '1234567890',
  'qwerty123', 'qwertyui', 'qwerty!!',
  'abc12345', 'abcd1234', 'abcdefgh',
  'iloveyou', 'iloveyou1',
  'admin123', 'admin1234', 'administrator',
  'letmein1', 'letmein!',
  'welcome1', 'welcome!',
  'monkey123', 'dragon123', 'master123',
  'sunshine', 'princess',
  'football', 'baseball',
  '11111111', '22222222', '00000000',
  'aaaaaaaa', 'zzzzzzzz',
  'ctfctfctf', 'hacking1',
]);

/**
 * 비밀번호 정책 검사
 * @param {string} pw
 * @returns {{ valid: boolean, reason?: string }}
 */
function validatePassword(pw) {
  if (typeof pw !== 'string' || pw.length === 0) {
    return { valid: false, reason: '비밀번호를 입력해주세요.' };
  }
  if (pw.length < MIN_LEN) {
    return { valid: false, reason: `비밀번호는 최소 ${MIN_LEN}자 이상이어야 합니다.` };
  }
  if (pw.length > MAX_LEN) {
    return { valid: false, reason: `비밀번호는 ${MAX_LEN}자 이하여야 합니다.` };
  }

  // 금지 문자 검사 (공백·' " \ < > ` 및 제어문자)
  if (FORBIDDEN_CHARS_RE.test(pw)) {
    return {
      valid: false,
      reason: "비밀번호에 사용할 수 없는 문자가 포함되어 있습니다. (' \" \\ < > ` 및 공백 불가)",
    };
  }

  // 허용 문자 범위 검사
  if (!VALID_CHARS_RE.test(pw)) {
    return {
      valid: false,
      reason: `비밀번호에 허용되지 않는 문자가 포함되어 있습니다. 허용 특수문자: ${ALLOWED_SPECIAL}`,
    };
  }

  // 복잡도: 대문자 1개 이상
  if (!/[A-Z]/.test(pw)) {
    return { valid: false, reason: '비밀번호에 영문 대문자를 1자 이상 포함해야 합니다.' };
  }
  // 복잡도: 소문자 1개 이상
  if (!/[a-z]/.test(pw)) {
    return { valid: false, reason: '비밀번호에 영문 소문자를 1자 이상 포함해야 합니다.' };
  }
  // 복잡도: 숫자 1개 이상
  if (!/[0-9]/.test(pw)) {
    return { valid: false, reason: '비밀번호에 숫자를 1자 이상 포함해야 합니다.' };
  }
  // 복잡도: 허용 특수문자 1개 이상
  if (!ALLOWED_SPECIAL_RE.test(pw)) {
    return {
      valid: false,
      reason: `비밀번호에 특수문자를 1자 이상 포함해야 합니다. 허용: ${ALLOWED_SPECIAL}`,
    };
  }

  // 흔한 비밀번호 차단
  if (COMMON_PASSWORDS.has(pw.toLowerCase())) {
    return { valid: false, reason: '너무 흔한 비밀번호입니다. 다른 비밀번호를 사용해주세요.' };
  }

  return { valid: true };
}

/**
 * 아이디 정책 검사
 * @param {string} un
 * @returns {{ valid: boolean, reason?: string }}
 */
function validateUsername(un) {
  if (typeof un !== 'string' || un.length === 0) {
    return { valid: false, reason: '아이디를 입력해주세요.' };
  }
  if (!USERNAME_RE.test(un)) {
    return {
      valid: false,
      reason: '아이디는 5~32자의 영문/숫자/_/- 만 사용 가능합니다. (공백·특수문자 불가)',
    };
  }
  return { valid: true };
}

module.exports = {
  validatePassword,
  validateUsername,
  USERNAME_RE,
  MIN_LEN,
  MAX_LEN,
  ALLOWED_SPECIAL,
};
