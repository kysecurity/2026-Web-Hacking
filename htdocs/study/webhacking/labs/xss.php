<?php
session_start();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>XSS Lab (CTF)</title>

<style>
body {
    background: #0d1117;
    color: #c9d1d9;
    font-family: Consolas, monospace;
    text-align: center;
    padding: 50px;
}

.container {
    width: 600px;
    margin: auto;
    background: #161b22;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 0 25px rgba(56,189,248,0.2);
}

h2 {
    color: #38bdf8;
    margin-bottom: 10px;
}

.subtitle {
    color: #8b949e;
    margin-bottom: 20px;
}

form {
    margin: 20px 0;
}

input {
    width: 70%;
    padding: 12px;
    border-radius: 6px;
    border: none;
    background: #0d1117;
    color: #fff;
}

button {
    padding: 12px 18px;
    border: none;
    background: #238636;
    color: white;
    border-radius: 6px;
    cursor: pointer;
}

button:hover {
    background: #2ea043;
}

.box {
    margin-top: 20px;
    padding: 20px;
    background: #0d1117;
    border: 1px solid #30363d;
    border-radius: 8px;
    text-align: left;
    min-height: 60px;
}

.output-label {
    color: #58a6ff;
    margin-bottom: 10px;
    display: block;
}

.flag {
    margin-top: 20px;
    padding: 15px;
    background: black;
    color: lime;
    font-weight: bold;
    text-align: center;
    border: 1px solid lime;
    animation: glow 1s infinite alternate;
}

@keyframes glow {
    from { box-shadow: 0 0 5px lime; }
    to { box-shadow: 0 0 20px lime; }
}

.hint {
    margin-top: 25px;
    color: #8b949e;
    font-size: 14px;
    border-top: 1px solid #30363d;
    padding-top: 15px;
}
</style>
</head>

<body>

<div class="container">
    <h2>🧪 XSS Lab</h2>
    <div class="subtitle">Cross Site Scripting Challenge</div>

    <form method="GET">
        <input name="comment" placeholder="댓글을 입력하세요 (payload)">
        <button>등록</button>
    </form>

    <div class="box">
        <span class="output-label">출력 결과:</span>
        <?php
        if (isset($_GET['comment'])) {
            $input = $_GET['comment'];
            $filtered = str_ireplace("script", "", $input);
            echo $filtered;
        }
        ?>
    </div>

    <div class="hint">
        🎯 목표: 필터를 우회하여 <b>alert(1)</b> 실행 후 FLAG 획득  
        <br>💡 힌트: "script" 필터만 존재합니다
    </div>
</div>

<script>
let original = "<?php echo isset($_GET['comment']) ? $_GET['comment'] : ''; ?>";

if(original.includes("alert(1)")){
    document.write('<div class="flag">🚩 FLAG{XSS_SUCCESS}</div>');
}
</script>

</body>
</html>