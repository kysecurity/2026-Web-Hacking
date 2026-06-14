'use strict';

// ── URL query flash 처리 ──────────────────────────────────────
(function () {
  const params    = new URLSearchParams(location.search);
  const flash     = params.get('flash');
  const flashType = params.get('flashType') || 'success';
  if (flash) {
    const el = document.getElementById('flashMsg');
    el.className   = 'alert alert-' + flashType;
    el.textContent = flash;
    el.style.display = '';
  }
})();

// ── 위험 구역 모달 ───────────────────────────────────────────
const MODAL_DATA = {
  submissions: {
    title: '제출기록 전체 삭제',
    items: [
      '모든 플래그 제출 내역 (submissions) 삭제',
      '모든 팀 풀이 기록 (solves) 삭제',
      '모든 점수 이벤트 (score_events) 삭제',
      '모든 사용자 점수 → 0 초기화',
      '모든 팀 점수 → 0 초기화',
      '모든 문제 풀이 수 → 0 초기화',
    ],
    formId: 'formSubmissions',
  },
  scores: {
    title: '스코어보드 전체 초기화',
    items: [
      '모든 점수 이벤트 (score_events) 삭제',
      '모든 사용자 점수 → 0 초기화',
      '모든 팀 점수 → 0 초기화',
      '제출 기록 자체는 삭제되지 않습니다',
    ],
    formId: 'formScores',
  },
  teams: {
    title: '팀 전체 삭제',
    items: [
      '모든 팀 (teams) 삭제',
      '모든 팀원 관계 (team_members) 삭제',
      '모든 초대코드 (invite_codes) 삭제',
      '모든 팀 풀이 기록 (solves) 삭제',
      '모든 점수 이벤트 (score_events) 삭제',
      '사용자 계정 및 제출 기록은 유지됩니다',
    ],
    formId: 'formTeams',
  },
};

let _dangerAction = null;
let _cdTimer      = null;
let _cdReady      = false;

function openDangerModal(action) {
  _dangerAction = action;
  _cdReady      = false;
  clearInterval(_cdTimer);

  const d = MODAL_DATA[action];
  document.getElementById('modalTitle').textContent = d.title;
  document.getElementById('modalDesc').innerHTML = d.items.map((item) => {
    const isNote = item.includes('유지됩니다') || item.includes('삭제되지');
    return `<div style="display:flex;gap:.45rem;align-items:baseline;">
      <span style="color:${isNote ? 'var(--muted)' : 'var(--danger)'};flex-shrink:0;">
        ${isNote ? '·' : '✕'}
      </span>
      <span style="color:${isNote ? 'var(--muted)' : 'var(--text)'}">${item}</span>
    </div>`;
  }).join('');

  document.getElementById('dangerConfirmInput').value    = '';
  document.getElementById('dangerConfirmBtn').disabled   = true;
  document.getElementById('countdownArea').style.display = 'none';
  document.getElementById('countdownNum').textContent    = '3';

  const modal = document.getElementById('dangerModal');
  modal.style.display = 'flex';
  setTimeout(() => document.getElementById('dangerConfirmInput').focus(), 60);
}

function closeDangerModal() {
  document.getElementById('dangerModal').style.display = 'none';
  clearInterval(_cdTimer);
  _dangerAction = null;
  _cdReady      = false;
}

function onDangerInput(val) {
  clearInterval(_cdTimer);
  _cdReady = false;
  const btn    = document.getElementById('dangerConfirmBtn');
  const cdArea = document.getElementById('countdownArea');
  btn.disabled = true;

  if (val === '삭제합니다') {
    let sec = 3;
    document.getElementById('countdownNum').textContent = sec;
    cdArea.style.display = 'block';
    _cdTimer = setInterval(() => {
      sec--;
      document.getElementById('countdownNum').textContent = sec;
      if (sec <= 0) {
        clearInterval(_cdTimer);
        cdArea.style.display = 'none';
        _cdReady     = true;
        btn.disabled = false;
      }
    }, 1000);
  } else {
    cdArea.style.display = 'none';
  }
}

function submitDangerAction() {
  if (!_dangerAction || !_cdReady) return;
  document.getElementById(MODAL_DATA[_dangerAction].formId).submit();
}

// ── DOMContentLoaded: 모든 이벤트 리스너 등록 ──────────────────
document.addEventListener('DOMContentLoaded', () => {

  // 위험 작업 버튼 (data-danger 속성)
  document.querySelectorAll('[data-danger]').forEach((btn) => {
    btn.addEventListener('click', () => openDangerModal(btn.dataset.danger));
  });

  // 모달 취소 버튼
  const cancelBtn = document.getElementById('dangerCancelBtn');
  if (cancelBtn) cancelBtn.addEventListener('click', closeDangerModal);

  // 모달 실행 버튼
  const confirmBtn = document.getElementById('dangerConfirmBtn');
  if (confirmBtn) confirmBtn.addEventListener('click', submitDangerAction);

  // 확인 입력창
  const input = document.getElementById('dangerConfirmInput');
  if (input) input.addEventListener('input', (e) => onDangerInput(e.target.value));

  // 모달 외부 클릭 닫기
  document.getElementById('dangerModal').addEventListener('click', function (e) {
    if (e.target === this) closeDangerModal();
  });

  // ESC 닫기
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeDangerModal();
  });

  // CTF 시작/종료/초기화 confirm (data-confirm 속성)
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (!window.confirm(form.dataset.confirm)) e.preventDefault();
    });
  });
});
