<?php
require_once "auth.php";

$id=$_GET['id'];

$stmt=$conn->prepare("SELECT * FROM boards WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();
$res=$stmt->get_result();
$post=$res->fetch_assoc();

if($user_id!=$post['writer_id'] && $role!=='admin'){
    exit("수정 권한 없음");
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    $title=$_POST['title'];
    $content=$_POST['content'];

    $stmt=$conn->prepare("UPDATE boards SET title=?,content=? WHERE id=?");
    $stmt->bind_param("ssi",$title,$content,$id);
    $stmt->execute();

    header("Location:view.php?id=".$id);
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>글 수정</title>
</head>
<body>

<h2>글 수정</h2>

<form method="POST">
<input name="title" value="<?=$post['title']?>">
<br>
<textarea name="content" rows="10"><?=$post['content']?></textarea>
<br>
<button>수정</button>
</form>

</body>
</html>