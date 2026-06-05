<?php
require_once "auth.php";

if($_SERVER['REQUEST_METHOD']==='POST'){
    $title=$_POST['title'];
    $content=$_POST['content'];

    $stmt=$conn->prepare("INSERT INTO boards(title,content,writer_id) VALUES(?,?,?)");
    $stmt->bind_param("ssi",$title,$content,$user_id);
    $stmt->execute();

    header("Location:index.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>글 작성</title>
<style>
body{background:#020617;color:#e5e7eb;font-family:Inter}
.wrapper{max-width:800px;margin:60px auto}
input,textarea{width:100%;padding:12px;margin-bottom:10px;background:#0f172a;border:1px solid #1e293b;color:#fff;border-radius:8px}
button{padding:10px 16px;background:#6366f1;border:none;border-radius:8px;color:#fff}
</style>
</head>
<body>

<div class="wrapper">
<h2>글 작성</h2>
<form method="POST">
<input name="title" placeholder="제목" required>
<textarea name="content" rows="10" placeholder="내용" required></textarea>
<button>작성</button>
</form>
</div>

</body>
</html>