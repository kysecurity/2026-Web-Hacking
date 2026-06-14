<!DOCTYPE html>
<html lang="ko">

<head>
    <meta charset="UTF-8">
    <title>글쓰기</title>
</head>

<body>
    <h2>새 게시글 작성</h2>
    <form action="write_action.php" method="POST">
        <p><input type="text" name="title" placeholder="제목을 입력하세요 (욕설/비방 금지)" style="width: 100%; padding: 10px;"
                required></p>
        <p><textarea name="content" placeholder="내용을 입력하세요. AI 필터링 시스템이 실시간으로 검사합니다."
                style="width: 100%; height: 200px; padding: 10px;" required></textarea></p>
        <button type="submit"
            style="padding: 10px 20px; background: #007BFF; color: white; border: none; border-radius: 5px; cursor: pointer;">게시글
            등록</button>
        <a href="board.php" style="margin-left: 10px;">취소</a>
    </form>
</body>

</html>