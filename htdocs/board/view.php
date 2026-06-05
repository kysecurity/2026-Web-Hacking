<?php
require_once "auth.php";

$id=$_GET['id'];

$conn->query("UPDATE boards SET views=views+1 WHERE id=$id");

$stmt=$conn->prepare("SELECT b.*,u.username FROM boards b
JOIN users u ON b.writer_id=u.id
WHERE b.id=?");
$stmt->bind_param("i",$id);
$stmt->execute();
$res=$stmt->get_result();
$post=$res->fetch_assoc();
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title><?=$post['title']?></title>
<style>
body{background:#020617;color:#e5e7eb;font-family:Inter}
.wrapper{max-width:800px;margin:60px auto}
.box{background:#0f172a;padding:30px;border-radius:15px}
button{padding:8px 14px;background:#6366f1;border:none;border-radius:8px;color:#fff}
a{color:#60a5fa;text-decoration:none}
</style>
</head>
<body>

<div class="wrapper">
<div class="box">
<h2><?=$post['title']?></h2>
<p>작성자: <?=$post['username']?></p>
<hr>
<p><?=$post['content']?></p>
<br>

<a href="index.php">목록</a>

<?php if($user_id==$post['writer_id'] || $role==='admin'): ?>
<a href="edit.php?id=<?=$post['id']?>"><button>수정</button></a>
<a href="delete.php?id=<?=$post['id']?>"><button>삭제</button></a>
<?php endif; ?>

</div>
</div>

</body>
</html>