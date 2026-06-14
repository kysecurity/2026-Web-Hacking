'use strict';
(function () {
  var STORAGE_KEY = 'ctf-theme';
  var root = document.documentElement;

  function applyTheme(theme) {
    if (theme === 'light') {
      root.classList.add('light-mode');
    } else {
      root.classList.remove('light-mode');
    }
    var btn = document.getElementById('themeToggle');
    if (btn) btn.title = theme === 'light' ? '다크 모드로 전환' : '라이트 모드로 전환';
  }

  // 페이지 로드 즉시 적용 (깜빡임 방지)
  var saved = localStorage.getItem(STORAGE_KEY) || 'dark';
  applyTheme(saved);

  // 토글 버튼 클릭 이벤트 (DOM 준비 후)
  document.addEventListener('DOMContentLoaded', function () {
    var btn = document.getElementById('themeToggle');
    if (!btn) return;
    applyTheme(localStorage.getItem(STORAGE_KEY) || 'dark');
    btn.addEventListener('click', function () {
      var cur = localStorage.getItem(STORAGE_KEY) || 'dark';
      var next = cur === 'dark' ? 'light' : 'dark';
      localStorage.setItem(STORAGE_KEY, next);
      applyTheme(next);
    });
  });
})();
