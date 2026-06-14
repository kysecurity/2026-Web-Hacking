'use strict';

/**
 * 단위 테스트: src/utils/passwordPolicy.js
 *
 * Node.js 내장 test runner (node:test) 사용 — 외부 의존성 없음
 * 실행: node --test tests/unit/passwordPolicy.test.js
 */

const { describe, test } = require('node:test');
const assert = require('node:assert/strict');
const {
  validateUsername,
  validatePassword,
  USERNAME_RE,
  MIN_LEN,
  MAX_LEN,
  ALLOWED_SPECIAL,
} = require('../../src/utils/passwordPolicy');

// ─────────────────────────────────────────────────────────────
// validateUsername
// ─────────────────────────────────────────────────────────────
describe('validateUsername', () => {

  // ── 유효한 케이스 ───────────────────────────────────────────
  describe('valid cases', () => {
    test('5자 최소 길이', () => {
      assert.deepStrictEqual(validateUsername('abcde'), { valid: true });
    });

    test('32자 최대 길이', () => {
      assert.deepStrictEqual(validateUsername('a'.repeat(32)), { valid: true });
    });

    test('영문 대소문자 혼합', () => {
      assert.deepStrictEqual(validateUsername('UserName1'), { valid: true });
    });

    test('밑줄(_) 허용', () => {
      assert.deepStrictEqual(validateUsername('user_name'), { valid: true });
    });

    test('하이픈(-) 허용', () => {
      assert.deepStrictEqual(validateUsername('user-name'), { valid: true });
    });

    test('밑줄+하이픈 혼합', () => {
      assert.deepStrictEqual(validateUsername('user_name-1'), { valid: true });
    });

    test('숫자만 포함', () => {
      assert.deepStrictEqual(validateUsername('12345'), { valid: true });
    });

    test('대문자만 포함', () => {
      assert.deepStrictEqual(validateUsername('ABCDE'), { valid: true });
    });
  });

  // ── 길이 위반 ───────────────────────────────────────────────
  describe('length violations', () => {
    test('빈 문자열 → 거부', () => {
      assert.strictEqual(validateUsername('').valid, false);
    });

    test('4자 (너무 짧음) → 거부', () => {
      assert.strictEqual(validateUsername('abcd').valid, false);
    });

    test('33자 (너무 김) → 거부', () => {
      assert.strictEqual(validateUsername('a'.repeat(33)).valid, false);
    });
  });

  // ── 타입 위반 ───────────────────────────────────────────────
  describe('type violations', () => {
    test('null → 거부', () => {
      assert.strictEqual(validateUsername(null).valid, false);
    });

    test('undefined → 거부', () => {
      assert.strictEqual(validateUsername(undefined).valid, false);
    });

    test('number → 거부', () => {
      assert.strictEqual(validateUsername(12345).valid, false);
    });
  });

  // ── 공백 우회 시도 ──────────────────────────────────────────
  describe('whitespace bypass attempts', () => {
    test('앞 공백 → 거부 (trim 없음)', () => {
      assert.strictEqual(validateUsername(' admin').valid, false);
    });

    test('뒤 공백 → 거부 (trim 없음)', () => {
      assert.strictEqual(validateUsername('admin ').valid, false);
    });

    test('앞뒤 공백 → 거부 (trim 없음)', () => {
      assert.strictEqual(validateUsername(' admin ').valid, false);
    });

    test('중간 공백 → 거부', () => {
      assert.strictEqual(validateUsername('user name').valid, false);
    });

    test('탭 문자 → 거부', () => {
      assert.strictEqual(validateUsername('user\tname').valid, false);
    });
  });

  // ── 허용되지 않는 특수문자 ──────────────────────────────────
  describe('forbidden special characters', () => {
    test('@ → 거부', () => {
      assert.strictEqual(validateUsername('user@name').valid, false);
    });

    test('. (점) → 거부', () => {
      assert.strictEqual(validateUsername('user.name').valid, false);
    });

    test("' (작은따옴표) → 거부", () => {
      assert.strictEqual(validateUsername("user'name").valid, false);
    });

    test('! → 거부', () => {
      assert.strictEqual(validateUsername('user!name').valid, false);
    });

    test('# → 거부', () => {
      assert.strictEqual(validateUsername('user#name').valid, false);
    });

    test('/ → 거부', () => {
      assert.strictEqual(validateUsername('user/name').valid, false);
    });

    test('SQL 인젝션 시도 (" OR 1=1) → 거부', () => {
      assert.strictEqual(validateUsername('" OR 1=1').valid, false);
    });

    test('null 바이트 → 거부', () => {
      assert.strictEqual(validateUsername('user\x00name').valid, false);
    });
  });

  // ── USERNAME_RE export 확인 ─────────────────────────────────
  describe('exported USERNAME_RE', () => {
    test('USERNAME_RE가 RegExp 타입', () => {
      assert.ok(USERNAME_RE instanceof RegExp);
    });

    test('USERNAME_RE: 유효 username 매칭', () => {
      assert.ok(USERNAME_RE.test('valid_user-1'));
    });

    test('USERNAME_RE: 공백 포함 미매칭', () => {
      assert.ok(!USERNAME_RE.test('invalid user'));
    });
  });
});

// ─────────────────────────────────────────────────────────────
// validatePassword
// ─────────────────────────────────────────────────────────────
describe('validatePassword', () => {

  // ── 유효한 케이스 ───────────────────────────────────────────
  describe('valid cases', () => {
    test('기본 유효 비밀번호', () => {
      assert.deepStrictEqual(validatePassword('ValidPass1!'), { valid: true });
    });

    test('최소 길이 8자', () => {
      assert.deepStrictEqual(validatePassword('Abcde1!x'), { valid: true });
    });

    test('최대 길이 64자', () => {
      const pw = 'Aa1!' + 'b'.repeat(60);
      assert.deepStrictEqual(validatePassword(pw), { valid: true });
    });

    test('허용 특수문자 @ # $ %', () => {
      assert.deepStrictEqual(validatePassword('Aa1@#$%x'), { valid: true });
    });

    test('허용 특수문자 ^ & * ( )', () => {
      assert.deepStrictEqual(validatePassword('Aa1^&*()'), { valid: true });
    });

    test('허용 특수문자 - _ + =', () => {
      assert.deepStrictEqual(validatePassword('Aa1-_+=x'), { valid: true });
    });

    test('허용 특수문자 [ ] { }', () => {
      assert.deepStrictEqual(validatePassword('Aa1[]{}x'), { valid: true });
    });

    test('허용 특수문자 | ; : .', () => {
      assert.deepStrictEqual(validatePassword('Aa1|;:.x'), { valid: true });
    });

    test('허용 특수문자 , ? / ~', () => {
      assert.deepStrictEqual(validatePassword('Aa1,?/~x'), { valid: true });
    });

    test('! (느낌표) 허용', () => {
      assert.deepStrictEqual(validatePassword('ValidPass1!'), { valid: true });
    });
  });

  // ── 길이 위반 ───────────────────────────────────────────────
  describe('length violations', () => {
    test('빈 문자열 → 거부', () => {
      assert.strictEqual(validatePassword('').valid, false);
    });

    test('7자 (너무 짧음) → 거부', () => {
      assert.strictEqual(validatePassword('Abcd1!x').valid, false);
    });

    test('65자 (너무 김) → 거부', () => {
      const pw = 'Aa1!' + 'b'.repeat(61);
      assert.strictEqual(validatePassword(pw).valid, false);
    });

    test(`MIN_LEN=${MIN_LEN}, MAX_LEN=${MAX_LEN} export 확인`, () => {
      assert.strictEqual(MIN_LEN, 8);
      assert.strictEqual(MAX_LEN, 64);
    });
  });

  // ── 타입 위반 ───────────────────────────────────────────────
  describe('type violations', () => {
    test('null → 거부', () => {
      assert.strictEqual(validatePassword(null).valid, false);
    });

    test('undefined → 거부', () => {
      assert.strictEqual(validatePassword(undefined).valid, false);
    });
  });

  // ── 금지 문자 ───────────────────────────────────────────────
  describe('forbidden characters', () => {
    test("' (작은따옴표) → 거부", () => {
      // SQL 인젝션 방어
      assert.strictEqual(validatePassword("Valid1!'").valid, false);
    });

    test('" (큰따옴표) → 거부', () => {
      assert.strictEqual(validatePassword('Valid1!"').valid, false);
    });

    test('\\ (역슬래시) → 거부', () => {
      assert.strictEqual(validatePassword('Valid1!\\').valid, false);
    });

    test('< → 거부 (XSS 방어)', () => {
      assert.strictEqual(validatePassword('Valid1!<').valid, false);
    });

    test('> → 거부 (XSS 방어)', () => {
      assert.strictEqual(validatePassword('Valid1!>').valid, false);
    });

    test('` (백틱) → 거부 (템플릿 인젝션 방어)', () => {
      assert.strictEqual(validatePassword('Valid1!`').valid, false);
    });

    test('공백 → 거부', () => {
      assert.strictEqual(validatePassword('Valid 1!').valid, false);
    });

    test('탭 문자 → 거부', () => {
      assert.strictEqual(validatePassword('Valid\t1!').valid, false);
    });

    test('null 바이트 (\\x00) → 거부', () => {
      assert.strictEqual(validatePassword('Valid1!\x00').valid, false);
    });

    test('제어문자 (\\x1F) → 거부', () => {
      assert.strictEqual(validatePassword('Valid1!\x1F').valid, false);
    });

    test('DEL 문자 (\\x7F) → 거부', () => {
      assert.strictEqual(validatePassword('Valid1!\x7F').valid, false);
    });
  });

  // ── 복잡도 요건 ─────────────────────────────────────────────
  describe('complexity requirements', () => {
    test('대문자 없음 → 거부', () => {
      assert.strictEqual(validatePassword('validpass1!').valid, false);
    });

    test('소문자 없음 → 거부', () => {
      assert.strictEqual(validatePassword('VALIDPASS1!').valid, false);
    });

    test('숫자 없음 → 거부', () => {
      assert.strictEqual(validatePassword('ValidPass!!').valid, false);
    });

    test('특수문자 없음 → 거부', () => {
      assert.strictEqual(validatePassword('ValidPass12').valid, false);
    });

    test('대소문자+숫자만 (특수문자 없음) → 거부', () => {
      assert.strictEqual(validatePassword('ValidPass12').valid, false);
    });
  });

  // ── 블랙리스트 ──────────────────────────────────────────────
  // ※ 현재 블랙리스트 항목(password, admin123 등)은 특수문자를 포함하지 않아
  //   복잡도 검사(특수문자 필수)를 통과하지 못하므로 실제 차단은 복잡도 단계에서 발생.
  // 블랙리스트 로직 자체는 소문자 정규화 후 Set 비교로 구현됨 — 코드 경로 확인만 수행.
  describe('blacklist (code path)', () => {
    test('password1 → 거부 (복잡도 미충족)', () => {
      assert.strictEqual(validatePassword('password1').valid, false);
    });

    test('admin123 → 거부 (복잡도 미충족)', () => {
      assert.strictEqual(validatePassword('admin123').valid, false);
    });
  });

  // ── ALLOWED_SPECIAL export 확인 ────────────────────────────
  describe('exported constants', () => {
    test('ALLOWED_SPECIAL가 문자열', () => {
      assert.strictEqual(typeof ALLOWED_SPECIAL, 'string');
    });

    test('ALLOWED_SPECIAL에 ! 포함', () => {
      assert.ok(ALLOWED_SPECIAL.includes('!'));
    });

    test('ALLOWED_SPECIAL에 / 포함', () => {
      assert.ok(ALLOWED_SPECIAL.includes('/'));
    });

    test("ALLOWED_SPECIAL에 ' 미포함", () => {
      assert.ok(!ALLOWED_SPECIAL.includes("'"));
    });

    test('ALLOWED_SPECIAL에 공백 미포함', () => {
      assert.ok(!ALLOWED_SPECIAL.includes(' '));
    });
  });

  // ── 경계값 테스트 ───────────────────────────────────────────
  describe('edge cases', () => {
    test('정확히 8자 경계 — 유효', () => {
      assert.strictEqual(validatePassword('Aa1!bcde').valid, true);
    });

    test('정확히 64자 경계 — 유효', () => {
      const pw = 'Aa1!' + 'x'.repeat(60);
      assert.strictEqual(pw.length, 64);
      assert.strictEqual(validatePassword(pw).valid, true);
    });

    test('정확히 65자 경계 — 거부', () => {
      const pw = 'Aa1!' + 'x'.repeat(61);
      assert.strictEqual(pw.length, 65);
      assert.strictEqual(validatePassword(pw).valid, false);
    });

    test('대소문자 대칭 "AaBb1!" (짧음) → 거부', () => {
      assert.strictEqual(validatePassword('AaBb1!').valid, false);
    });

    test('유니코드 문자 포함 → 거부 (VALID_CHARS_RE 미매칭)', () => {
      assert.strictEqual(validatePassword('Válid1!x').valid, false);
    });

    test('한글 포함 → 거부', () => {
      assert.strictEqual(validatePassword('Valid비밀1!').valid, false);
    });
  });
});
