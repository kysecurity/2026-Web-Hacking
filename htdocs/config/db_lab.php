<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "studyhub_lab";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("DB 연결 실패");
}
?>