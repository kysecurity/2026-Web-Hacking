<?php
// 팝업 "오늘 하루 안보기" 쿠키 초기화
setcookie('minu_popup_hide', '', time() - 3600, '/');
header('Location: /');
exit;
