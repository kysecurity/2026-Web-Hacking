<?php
// ============================================================
//  데이터베이스 연결 (PDO - SQL 인젝션 방어)
// ============================================================

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            try {
                $dsn = sprintf(
                    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                    DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
                );
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,  // 실제 prepared statements 사용
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
                    PDO::ATTR_TIMEOUT            => 10,
                    PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false,
                ];
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                // 에러 메시지에 DB 정보 노출 방지
                error_log('DB Connection Error: ' . $e->getMessage());
                die(json_encode(['error' => '데이터베이스 연결에 실패했습니다.']));
            }
        }
        return self::$instance;
    }

    // 직접 클로닝 방지 (싱글톤)
    private function __clone() {}
}

// 전역 DB 헬퍼
function db(): PDO {
    return Database::getConnection();
}
