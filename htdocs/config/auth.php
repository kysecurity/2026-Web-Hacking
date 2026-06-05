<?php
include __DIR__ . "/db.php";
include __DIR__ . "/session_secure.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: /auth/login.php");
    exit;
}

function hasRole($roleName) {
    global $conn;

    $stmt = $conn->prepare("
        SELECT 1
        FROM user_roles ur
        JOIN roles r ON ur.role_id = r.id
        WHERE ur.user_id = ? AND r.name = ?
        LIMIT 1
    ");
    $stmt->bind_param("is", $_SESSION['user_id'], $roleName);
    $stmt->execute();
    $stmt->store_result();

    return $stmt->num_rows > 0;
}