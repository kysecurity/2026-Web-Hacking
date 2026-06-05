<?php
require_once __DIR__ . "/../config/session_secure.php";
require_once __DIR__ . "/../config/db.php";

if(session_status() !== PHP_SESSION_ACTIVE){
    session_start();
}

if(!isset($_SESSION['user_id'])){
    header("Location:/auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT role,username FROM users WHERE id=?");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();

$role = $user['role'] ?? 'user';
$username = $user['username'] ?? '';

if(!($role === 'study' || $role === 'admin')){
    echo "<script>alert('스터디 전용 게시판입니다.');history.back();</script>";
    exit;
}
?>