<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$user = "root";
$pass = ""; // 비밀번호가 있다면 입력
$dbname = "ai_db";

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die("데이터베이스 연결 실패: " . mysqli_connect_error());
}
?>