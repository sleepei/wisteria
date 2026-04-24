<?php
// db.php - pdo database connection wrapper

require_once __DIR__ . '/config.php';

class Database {
    private static $pdo = null;

    // get pdo instance (singleton)
    public static function connect() {
        if (self::$pdo === null) {
            try {
                $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
                self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]);
            } catch (PDOException $e) {
                die("database connection failed: " . $e->getMessage());
            }
        }
        return self::$pdo;
    }

    // execute select query
    public static function query($sql, $params = []) {
        $stmt = self::connect()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // execute insert/update/delete
    public static function execute($sql, $params = []) {
        $stmt = self::connect()->prepare($sql);
        return $stmt->execute($params);
    }

    // get last insert id
    public static function lastInsertId() {
        return self::connect()->lastInsertId();
    }

    // fetch single row
    public static function fetchOne($sql, $params = []) {
        $stmt = self::connect()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }
}
