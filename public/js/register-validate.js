'use strict';
(function () {
  var UN_RE      = /^[A-Za-z0-9_-]{5,32}$/;
  var NK_RE      = /^[A-Za-z0-9\uAC00-\uD7A3_\- ]{2,20}$/;  // 한글 + 띄어쓰기 허용
  var PW_SPECIAL = /[!@#$%^&*()\-_+=\[\]{}|;:.,?\/~]/;
  var PW_VALID   = /^[A-Za-z0-9!@#$%^&*()\-_+=\[\]{}|;:.,?\/~]+$/;
  var PW_FORBID  = /['"\\\<>`\s]/;

  var unInput  = document.getElementById('username');
  var nkInput  = document.getElementById('nickname');
  var pwInput  = document.getElementById('password');
  var cfInput  = document.getElementById('confirmPassword');
  var unHint   = document.getElementById('unHint');
  var nkHint   = document.getElementById('nkHint');
  var cfHint   = document.getElementById('confirmHint');
  var pwRules  = document.getElementById('pwRules');

  // ── 상태 추적 (중복 체크 완료 여부) ─────────────────────────
  var unAvailable = null;  // null=미확인, true=사용가능, false=불가
  var nkAvailable = null;

  // ── debounce 헬퍼 ────────────────────────────────────────────
  function debounce(fn, delay) {
    var timer;
    return function () {
      var args = arguments;
      clearTimeout(timer);
      timer = setTimeout(function () { fn.apply(null, args); }, delay);
    };
  }

  // ── 아이디 형식 + 중복 체크 ──────────────────────────────────
  function checkUsernameFormat(v) {
    if (!v) { unHint.textContent = ''; unAvailable = null; return false; }
    if (!UN_RE.test(v)) {
      unHint.textContent = '5~32자, 영문/숫자/_/- 만 가능';
      unHint.className = 'field-hint hint-err';
      unAvailable = false;
      return false;
    }
    return true;
  }

  var fetchUsername = debounce(function (v) {
    if (!checkUsernameFormat(v)) return;
    unHint.textContent = '확인 중...';
    unHint.className = 'field-hint';
    unAvailable = null;
    fetch('/auth/check-username?username=' + encodeURIComponent(v))
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.available) {
          unHint.textContent = '✓ 사용 가능한 아이디';
          unHint.className = 'field-hint hint-ok';
          unAvailable = true;
        } else {
          unHint.textContent = '이미 사용 중인 아이디입니다.';
          unHint.className = 'field-hint hint-err';
          unAvailable = false;
        }
      })
      .catch(function () {
        unHint.textContent = '형식 확인 완료 (서버 확인 실패)';
        unHint.className = 'field-hint';
        unAvailable = true; // 서버 오류 시 서버 측 검증에 위임
      });
  }, 500);

  if (unInput && unHint) {
    unInput.addEventListener('input', function () {
      unAvailable = null;
      fetchUsername(this.value.trim());
    });
  }

  // ── 닉네임 형식 + 중복 체크 ──────────────────────────────────
  function checkNicknameFormat(v) {
    if (!v) { nkHint.textContent = ''; nkAvailable = null; return false; }
    if (v.length < 2 || v.length > 20) {
      nkHint.textContent = '2~20자로 입력해주세요.';
      nkHint.className = 'field-hint hint-err';
      nkAvailable = false;
      return false;
    }
    if (/\s{2,}/.test(v)) {
      nkHint.textContent = '연속 공백은 사용할 수 없습니다.';
      nkHint.className = 'field-hint hint-err';
      nkAvailable = false;
      return false;
    }
    if (!NK_RE.test(v)) {
      nkHint.textContent = '한글/영문/숫자/_/-/띄어쓰기 만 가능';
      nkHint.className = 'field-hint hint-err';
      nkAvailable = false;
      return false;
    }
    return true;
  }

  var fetchNickname = debounce(function (v) {
    if (!checkNicknameFormat(v)) return;
    nkHint.textContent = '확인 중...';
    nkHint.className = 'field-hint';
    nkAvailable = null;
    fetch('/auth/check-nickname?nickname=' + encodeURIComponent(v))
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.available) {
          nkHint.textContent = '✓ 사용 가능한 닉네임';
          nkHint.className = 'field-hint hint-ok';
          nkAvailable = true;
        } else {
          nkHint.textContent = '이미 사용 중인 닉네임입니다.';
          nkHint.className = 'field-hint hint-err';
          nkAvailable = false;
        }
      })
      .catch(function () {
        nkHint.textContent = '형식 확인 완료 (서버 확인 실패)';
        nkHint.className = 'field-hint';
        nkAvailable = true;
      });
  }, 500);

  if (nkInput && nkHint) {
    nkInput.addEventListener('input', function () {
      nkAvailable = null;
      fetchNickname(this.value.trim());
    });
  }

  // ── 비밀번호 규칙 체크리스트 ─────────────────────────────────
  function setRule(id, ok) {
    var el = document.getElementById(id);
    if (!el) return;
    el.className = ok ? 'ok' : '';
    el.textContent = (ok ? '✓ ' : '○ ') + el.textContent.replace(/^[✓○] /, '');
  }

  if (pwInput && pwRules) {
    pwInput.addEventListener('input', function () {
      var v = this.value;
      if (!v) { pwRules.style.display = 'none'; return; }
      pwRules.style.display = 'block';
      setRule('r-len',     v.length >= 8 && v.length <= 64);
      setRule('r-upper',   /[A-Z]/.test(v));
      setRule('r-lower',   /[a-z]/.test(v));
      setRule('r-digit',   /[0-9]/.test(v));
      setRule('r-special', PW_SPECIAL.test(v));
      setRule('r-chars',   !PW_FORBID.test(v) && PW_VALID.test(v));
      if (cfInput && cfInput.value) checkConfirm();
    });
  }

  function checkConfirm() {
    if (!cfInput || !cfHint) return;
    if (!cfInput.value) { cfHint.textContent = ''; return; }
    if (cfInput.value === pwInput.value) {
      cfHint.textContent = '✓ 비밀번호가 일치합니다.';
      cfHint.className = 'field-hint hint-ok';
    } else {
      cfHint.textContent = '비밀번호가 일치하지 않습니다.';
      cfHint.className = 'field-hint hint-err';
    }
  }
  if (cfInput) cfInput.addEventListener('input', checkConfirm);

  // ── 폼 제출 최종 검증 ────────────────────────────────────────
  var form = document.getElementById('regForm');
  if (form) {
    form.addEventListener('submit', function (e) {
      var un = unInput ? unInput.value.trim() : '';
      var nk = nkInput ? nkInput.value.trim() : '';
      var pw = pwInput ? pwInput.value : '';
      var cf = cfInput ? cfInput.value : '';

      if (!UN_RE.test(un)) {
        e.preventDefault();
        if (unHint) { unHint.textContent = '아이디 형식이 올바르지 않습니다. (5~32자, 영문/숫자/_/-)'; unHint.className = 'field-hint hint-err'; }
        if (unInput) unInput.focus();
        return;
      }
      if (unAvailable === false) {
        e.preventDefault();
        if (unHint) { unHint.textContent = '이미 사용 중인 아이디입니다.'; unHint.className = 'field-hint hint-err'; }
        if (unInput) unInput.focus();
        return;
      }

      if (nkInput) {
        if (/\s{2,}/.test(nk) || !NK_RE.test(nk)) {
          e.preventDefault();
          if (nkHint) { nkHint.textContent = '닉네임 형식이 올바르지 않습니다.'; nkHint.className = 'field-hint hint-err'; }
          nkInput.focus();
          return;
        }
        if (nkAvailable === false) {
          e.preventDefault();
          if (nkHint) { nkHint.textContent = '이미 사용 중인 닉네임입니다.'; nkHint.className = 'field-hint hint-err'; }
          nkInput.focus();
          return;
        }
      }

      if (PW_FORBID.test(pw)) {
        e.preventDefault();
        alert("비밀번호에 사용할 수 없는 문자가 포함되어 있습니다.\n(' \" \\ < > ` 및 공백 불가)");
        if (pwInput) pwInput.focus();
        return;
      }
      if (!PW_VALID.test(pw) || pw.length < 8 || pw.length > 64 ||
          !/[A-Z]/.test(pw) || !/[a-z]/.test(pw) ||
          !/[0-9]/.test(pw) || !PW_SPECIAL.test(pw)) {
        e.preventDefault();
        alert('비밀번호 규칙을 확인해주세요.\n(8자 이상, 대문자·소문자·숫자·특수문자 각 1개 이상)');
        if (pwInput) pwInput.focus();
        return;
      }
      if (pw !== cf) {
        e.preventDefault();
        if (cfHint) { cfHint.textContent = '비밀번호가 일치하지 않습니다.'; cfHint.className = 'field-hint hint-err'; }
        if (cfInput) cfInput.focus();
      }
    });
  }
})();
