<?php
require_once "auth.php";

$sql="SELECT b.id,b.title,b.views,b.created_at,u.username
FROM boards b
JOIN users u ON b.writer_id=u.id
ORDER BY b.id DESC";

$res=$conn->query($sql);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>게시판</title>
<style>
body{background:#020617;color:#e5e7eb;font-family:Inter}
.wrapper{max-width:900px;margin:60px auto}
table{width:100%;border-collapse:collapse}
td,th{padding:10px;border-bottom:1px solid #1e293b}
a{color:#60a5fa;text-decoration:none}
button{padding:8px 14px;background:#6366f1;border:none;border-radius:8px;color:#fff}
.top{display:flex;justify-content:space-between;margin-bottom:20px}
</style>
</head>
<body>

<div class="wrapper">
<div class="top">
<h2>스터디 게시판</h2>
<a href="write.php"><button>글 작성</button></a>
</div>

<table>
<tr>
<th>번호</th>
<th>제목</th>
<th>작성자</th>
<th>조회수</th>
<th>작성일</th>
</tr>

<?php while($row=$res->fetch_assoc()): ?>
<tr>
<td><?=$row['id']?></td>
<td><a href="view.php?id=<?=$row['id']?>"><?=$row['title']?></a></td>
<td><?=$row['username']?></td>
<td><?=$row['views']?></td>
<td><?=$row['created_at']?></td>
</tr>
<?php endwhile; ?>

</table>
</div>

</body>
</html>