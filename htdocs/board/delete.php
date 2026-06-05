<?php
require_once "auth.php";

$id=$_GET['id'];

$stmt=$conn->prepare("SELECT writer_id FROM boards WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();
$res=$stmt->get_result();
$post=$res->fetch_assoc();

if($user_id!=$post['writer_id'] && $role!=='admin'){
    exit("삭제 권한 없음");
}

$stmt=$conn->prepare("DELETE FROM boards WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();

header("Location:index.php");
exit;
?>