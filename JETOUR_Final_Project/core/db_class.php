<?php
require_once __DIR__ . '/db_cred.php';

class Database
{
    // Shared connection
    private static ?mysqli $shared = null;

    protected mysqli $conn;

    public function __construct()
    {
        if (self::$shared === null) {
            // MySQL errors
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            try {
                self::$shared = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
                self::$shared->set_charset('utf8mb4');
                // Same clock
                self::$shared->query("SET time_zone = '" . date('P') . "'");
            } catch (mysqli_sql_exception $e) {
                error_log('Database connection failed: ' . $e->getMessage());
                http_response_code(503);
                die('JETOUR is temporarily unavailable. Please try again in a few minutes.');
            }
        }
        $this->conn = self::$shared;
    }

    // Prepared statement
    protected function run(string $sql, string $types = '', mixed ...$params): mysqli_stmt
    {
        $stmt = $this->conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt;
    }

    // One row
    protected function fetchOne(string $sql, string $types = '', mixed ...$params): ?array
    {
        $stmt = $this->run($sql, $types, ...$params);
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    // All rows
    protected function fetchAll(string $sql, string $types = '', mixed ...$params): array
    {
        $stmt = $this->run($sql, $types, ...$params);
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function begin(): void    { $this->conn->begin_transaction(); }
    public function commit(): void   { $this->conn->commit(); }
    public function rollback(): void { $this->conn->rollback(); }

    protected function lastId(): int
    {
        return (int) $this->conn->insert_id;
    }
}
