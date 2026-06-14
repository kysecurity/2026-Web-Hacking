<?php
include 'db.php';
if (!isset($_SESSION['userid'])) {
    echo "<script>alert('로그인이 필요합니다.'); location.href='login.php';</script>";
    exit;
}

$sql = "SELECT * FROM board ORDER BY id DESC";
$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="ko">

<head>
    <meta charset="UTF-8">
    <title>게시판 목록</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: center;
        }

        th {
            background-color: #f2f2f2;
        }

        .btn {
            padding: 5px 15px;
            color: white;
            text-decoration: none;
            border-radius: 3px;
            background: #007BFF;
        }
    </style>
</head>

<body>
    <h2>안전 게시판 (AI 실시간 모니터링 중)</h2>
    <p>현재 접속자: <?php echo $_SESSION['username']; ?> | <a href="index.php">홈으로</a></p>

    <a href="write.php" class="btn" style="background:#28A745;">글쓰기</a>

    <table>
        <tr>
            <th>번호</th>
            <th>제목</th>
            <th>작성자</th>
            <th>작성일</th>
        </tr>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo htmlspecialchars($row['title']); ?></td>
                <td><?php echo htmlspecialchars($row['author']); ?></td>
                <td><?php echo $row['regdate']; ?></td>
            </tr>
        <?php endwhile; ?>
    </table>
</body>

</html>