'use strict';

function openPanel(id, btn) {
  var panel = document.getElementById('panel-' + id);
  if (!panel) return;

  var isOpen = panel.classList.contains('open');

  // 다른 모든 패널 닫기
  document.querySelectorAll('.action-panel.open').forEach(function(p) {
    p.classList.remove('open');
  });

  if (!isOpen) {
    var rect = btn.getBoundingClientRect();
    var panelWidth = 270;
    var left = Math.min(rect.left, window.innerWidth - panelWidth - 8);
    panel.style.position = 'fixed';
    panel.style.top  = (rect.bottom + 4) + 'px';
    panel.style.left = left + 'px';
    panel.classList.add('open');
  }
}

document.addEventListener('DOMContentLoaded', function() {
  // 관리 버튼 클릭 — 이벤트 위임
  document.addEventListener('click', function(e) {
    var btn = e.target.closest('.btn-action[data-uid]');
    if (btn) {
      e.stopPropagation();
      openPanel(btn.dataset.uid, btn);
      return;
    }
    // 패널 내부 클릭은 닫지 않음
    if (e.target.closest('.action-panel')) return;
    // 그 외 영역 클릭 시 모든 패널 닫기
    document.querySelectorAll('.action-panel.open').forEach(function(p) {
      p.classList.remove('open');
    });
  });

  // 스크롤 시 패널 닫기
  window.addEventListener('scroll', function() {
    document.querySelectorAll('.action-panel.open').forEach(function(p) {
      p.classList.remove('open');
    });
  }, { passive: true });
});
