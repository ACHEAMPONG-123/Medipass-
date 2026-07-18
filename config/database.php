<?php
/**
 * MediPass Ghana — Database Connection (PDO Singleton)
 * 
 * Time Complexity : O(1) — singleton lookup
 * Space Complexity: O(1) — single PDO instance
 */

require_once __DIR__ . '/app.php';

class Database
{
    private static ?PDO $instance = null;

    // Prevent direct instantiation
    private function __construct() {}
    private function __clone() {}

    /**
     * Returns the singleton PDO connection.
     * Creates it on first call with hardened options.
     */
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,   // True prepared statements
                PDO::MYSQL_ATTR_FOUND_ROWS   => true,
                PDO::ATTR_PERSISTENT         => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                // Never expose raw PDO errors to the browser
                self::logError($e->getMessage());
                http_response_code(503);
                die(json_encode([
                    'status'  => 'error',
                    'message' => 'Database connection failed. Please try again later.',
                ]));
            }
        }

        return self::$instance;
    }

    /**
     * Helper: Execute a prepared statement and return the statement object.
     * Reduces boilerplate across repositories.
     *
     * @param string $sql
     * @param array  $params  Associative or positional parameter array
     * @return PDOStatement
     */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $pdo  = self::getInstance();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Fetch a single row.
     */
    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * Fetch all rows.
     */
    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    /**
     * Execute INSERT/UPDATE/DELETE and return affected rows.
     */
    public static function execute(string $sql, array $params = []): int
    {
        return self::query($sql, $params)->rowCount();
    }

    /**
     * Return last inserted auto-increment ID.
     */
    public static function lastInsertId(): string
    {
        return self::getInstance()->lastInsertId();
    }

    /**
     * Begin a transaction.
     */
    public static function beginTransaction(): void
    {
        self::getInstance()->beginTransaction();
    }

    /**
     * Commit current transaction.
     */
    public static function commit(): void
    {
        self::getInstance()->commit();
    }

    /**
     * Roll back current transaction.
     */
    public static function rollback(): void
    {
        self::getInstance()->rollBack();
    }

    private static function logError(string $message): void
    {
        $logFile = defined('LOGS_PATH') ? LOGS_PATH . '/db_errors.log' : sys_get_temp_dir() . '/medipass_db.log';
        $entry   = sprintf("[%s] %s\n", date('Y-m-d H:i:s'), $message);
        @error_log($entry, 3, $logFile);
    }
}
