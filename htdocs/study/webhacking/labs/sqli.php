<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /auth/login.php");
    exit;
}

if ($_SESSION['role'] !== 'study') {
    echo "접근 권한 없음";
    exit;
}

include __DIR__ . "/../../../config/db_lab.php";

$message = "";

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    $query = "SELECT username,password FROM users WHERE id='$id'";
    $result = $conn->query($query);

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $message .= "<div class='result-item'>👤 " . $row['username'] . " / 🔑 " . $row['password'] . "</div>";
            if ($row['username'] === "admin") {
                $message .= "<div class='flag'>🚩 FLAG{SQLI_SUCCESS}</div>";
            }
        }
    } else {
        $message = "<div class='no-result'>No result</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>SQL Injection Lab</title>

<style>
body {
    background-color: #0d1117;
    color: #c9d1d9;
    font-family: Consolas, monospace;
    text-align: center;
    padding: 50px;
}

.container {
    width: 500px;
    margin: auto;
    background: #161b22;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 0 20px rgba(0,255,0,0.2);
}

h2 {
    color: #58a6ff;
    margin-bottom: 20px;
}

input {
    width: 70%;
    padding: 10px;
    border: none;
    border-radius: 5px;
    background: #0d1117;
    color: #fff;
}

button {
    padding: 10px 15px;
    border: none;
    background: #238636;
    color: white;
    border-radius: 5px;
    cursor: pointer;
}

button:hover {
    background: #2ea043;
}

.result-box {
    margin-top: 20px;
    text-align: left;
}

.result-item {
    background: #21262d;
    padding: 10px;
    margin-bottom: 10px;
    border-radius: 5px;
}

.flag {
    margin-top: 15px;
    padding: 15px;
    background: black;
    color: lime;
    font-weight: bold;
    text-align: center;
    border: 1px solid lime;
}

.no-result {
    color: #f85149;
    margin-top: 10px;
}
</style>
</head>

<body>

<div class="container">
    <h2>🧪 SQL Injection Lab</h2>

    <form method="GET">
        <input name="id" placeholder="Enter ID or payload">
        <button>Search</button>
    </form>

    <div class="result-box">
        <?= $message ?>
    </div>
</div>

</body>
</html>