'use strict';
document.addEventListener('DOMContentLoaded', function () {
  var display = document.getElementById('recoveryCodeDisplay');
  var copyBtn = document.getElementById('copyCodeBtn');
  var dlBtn   = document.getElementById('downloadCodeBtn');
  var copyMsg = document.getElementById('copyMsg');

  if (!display) return;
  var code = display.dataset.code || '';

  if (copyBtn) {
    copyBtn.addEventListener('click', function () {
      navigator.clipboard.writeText(code).then(function () {
        copyMsg.textContent = '✓ 복사되었습니다';
        copyMsg.style.color = 'var(--success)';
        setTimeout(function () { copyMsg.textContent = ''; }, 2000);
      }).catch(function () {
        // fallback
        var ta = document.createElement('textarea');
        ta.value = code;
        ta.style.cssText = 'position:fixed;opacity:0;';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        copyMsg.textContent = '✓ 복사되었습니다';
        copyMsg.style.color = 'var(--success)';
        setTimeout(function () { copyMsg.textContent = ''; }, 2000);
      });
    });
  }

  if (dlBtn) {
    dlBtn.addEventListener('click', function () {
      var content = '건양대학교 CTF 플랫폼 복구코드\n\n복구코드: ' + code + '\n\n이 코드는 비밀번호를 잊었을 때 사용합니다.\n안전한 곳에 보관하세요. 다시 조회할 수 없습니다.';
      var blob = new Blob([content], { type: 'text/plain;charset=utf-8' });
      var url  = URL.createObjectURL(blob);
      var a    = document.createElement('a');
      a.href     = url;
      a.download = 'ctf-recovery-code.txt';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    });
  }
});
