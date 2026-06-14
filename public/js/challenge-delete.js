'use strict';

(function () {
  var overlay    = document.getElementById('delOverlay');
  var targetEl   = document.getElementById('delModalTarget');
  var hintEl     = document.getElementById('delModalHint');
  var input      = document.getElementById('delConfirmInput');
  var confirmBtn = document.getElementById('delConfirmBtn');
  var form       = document.getElementById('delForm');
  var csrfInput  = document.getElementById('delCsrfInput');

  if (!overlay) return; // 이 페이지에 모달 없으면 종료

  var _expected = '';
  var _action   = '';

  function openDelModal(btn) {
    _expected = btn.dataset.title;
    _action   = btn.dataset.action;

    targetEl.textContent = _expected;
    hintEl.textContent   = '"' + _expected + '"';
    input.value          = '';
    csrfInput.value      = btn.dataset.csrf;
    form.action          = _action;

    confirmBtn.classList.remove('enabled');
    input.classList.remove('match');
    overlay.classList.add('open');
    setTimeout(function () { input.focus(); }, 80);
  }

  function closeDelModal() {
    overlay.classList.remove('open');
    input.value = '';
    confirmBtn.classList.remove('enabled');
    input.classList.remove('match');
  }

  function submitDel() {
    if (input.value === _expected) form.submit();
  }

  // 삭제 버튼들에 이벤트 위임
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-action]');
    if (btn && btn.dataset.title !== undefined) {
      e.preventDefault();
      openDelModal(btn);
      return;
    }
    if (e.target.id === 'delConfirmBtn' && confirmBtn.classList.contains('enabled')) {
      submitDel();
      return;
    }
    if (e.target.id === 'delCancelBtn' || e.target.classList.contains('btn-cancel-modal')) {
      closeDelModal();
      return;
    }
    if (e.target === overlay) {
      closeDelModal();
    }
  });

  // 실시간 입력 검증
  input.addEventListener('input', function () {
    var match = this.value === _expected;
    confirmBtn.classList.toggle('enabled', match);
    input.classList.toggle('match', match);
  });

  // ESC 닫기
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && overlay.classList.contains('open')) closeDelModal();
  });

  // Enter 확인
  input.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') submitDel();
  });
})();
