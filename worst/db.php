<?php
// WORST 사이트 전용 세션/DB
function worst_db() {
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=worst_db;charset=utf8mb4', 'worst_user', 'W0rst@SecureDB2024!', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    // resident_no 컬럼 크기 확장 (AES 암호화 후 base64 값 저장용)
    try { $pdo->exec("ALTER TABLE worst_users MODIFY COLUMN resident_no VARCHAR(300)"); } catch(Exception $e){}
    return $pdo;
}
