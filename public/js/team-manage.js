'use strict';
document.addEventListener('DOMContentLoaded', function () {

  // ── 초대코드 복사 ─────────────────────────────────────────
  document.querySelectorAll('.copy-code-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var code = this.dataset.code;
      if (!code) return;
      navigator.clipboard.writeText(code).then(function () {
        btn.textContent = '✓ 복사됨';
        setTimeout(function () { btn.textContent = '복사'; }, 1500);
      }).catch(function () {
        var ta = document.createElement('textarea');
        ta.value = code;
        ta.style.cssText = 'position:fixed;opacity:0;';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        btn.textContent = '✓ 복사됨';
        setTimeout(function () { btn.textContent = '복사'; }, 1500);
      });
    });
  });

  // ── 탈퇴 / 해체 모달 ─────────────────────────────────────
  var modal      = document.getElementById('teamActionModal');
  var tamTitle   = document.getElementById('tamTitle');
  var tamDesc    = document.getElementById('tamDesc');
  var tamCountdown = document.getElementById('tamCountdown');
  var tamSec     = document.getElementById('tamSec');
  var tamCancel  = document.getElementById('tamCancel');
  var tamConfirm = document.getElementById('tamConfirm');
  var _cdTimer   = null;
  var _targetForm = null;

  function openModal(title, desc, formId) {
    _targetForm = document.getElementById(formId);
    tamTitle.textContent = title;
    tamDesc.textContent  = desc;
    tamConfirm.disabled  = true;
    tamCountdown.style.display = 'block';
    tamSec.textContent   = '3';
    modal.style.display  = 'flex';

    clearInterval(_cdTimer);
    var sec = 3;
    _cdTimer = setInterval(function () {
      sec--;
      tamSec.textContent = sec;
      if (sec <= 0) {
        clearInterval(_cdTimer);
        tamCountdown.style.display = 'none';
        tamConfirm.disabled = false;
      }
    }, 1000);
  }

  function closeModal() {
    modal.style.display = 'none';
    clearInterval(_cdTimer);
    _targetForm = null;
  }

  tamCancel.addEventListener('click', closeModal);
  tamConfirm.addEventListener('click', function () {
    if (_targetForm) _targetForm.submit();
  });
  modal.addEventListener('click', function (e) {
    if (e.target === modal) closeModal();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeModal();
  });

  // 팀 탈퇴 버튼
  var leaveBtn = document.getElementById('leaveBtn');
  if (leaveBtn) {
    leaveBtn.addEventListener('click', function () {
      openModal(
        '팀 탈퇴',
        '팀에서 탈퇴합니다. 탈퇴 후 다시 합류하려면 초대코드가 필요합니다.',
        'leaveForm'
      );
    });
  }

  // 팀 해체 버튼
  var dissolveBtn = document.getElementById('dissolveBtn');
  if (dissolveBtn) {
    dissolveBtn.addEventListener('click', function () {
      openModal(
        '팀 해체',
        '팀을 해체하면 모든 팀원이 팀에서 제거됩니다.\n점수 기록은 보존됩니다.',
        'dissolveForm'
      );
    });
  }

  // ── 팀원 추방 확인 ────────────────────────────────────────
  document.querySelectorAll('.kick-form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      var name = this.dataset.member || '이 팀원';
      if (!confirm(name + ' 님을 팀에서 추방하시겠습니까?')) {
        e.preventDefault();
      }
    });
  });

});
