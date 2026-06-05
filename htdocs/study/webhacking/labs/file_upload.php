<?php
include "../config/session_secure.php";
if (!isset($_SESSION['user_id'])) {
    header("Location: /auth/login.php");
    exit;
}

$msg = "";
if(isset($_FILES['file'])){
    $uploadDir = "uploads/";
    if(!is_dir($uploadDir)) mkdir($uploadDir);

    $target = $uploadDir . $_FILES['file']['name'];
    move_uploaded_file($_FILES['file']['tmp_name'], $target);
    $msg = "업로드 완료: " . $target;
}
?>
<h2>File Upload Lab</h2>
<form method="POST" enctype="multipart/form-data">
    <input type="file" name="file">
    <button>Upload</button>
</form>
<div><?= $msg ?></div>
<p>🎯 목표: PHP 파일 업로드 성공시키기</p>
