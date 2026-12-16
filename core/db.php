<?php
// ================================================================
// FILE: core/db.php
// PDO Singleton Connection
// ✅ Transaction support (beginTransaction / commit / rollBack)
// ✅ lastInsertId() + lastId() (alias)
// ✅ inTransaction() helper
// ================================================================

require_once __DIR__ . '/../config.php';

class DB
{
    private static ?PDO $pdo = null;

    /**
     * Get PDO connection (singleton).
     */
    public static function conn(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                DB_HOST, DB_NAME, DB_CHARSET
            );

            try {
                self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                error_log("DB error: " . $e->getMessage());
                if (APP_DEBUG) {
                    die("<pre>DB connection failed:\n" . $e->getMessage() . "\n\nCheck config.php credentials.</pre>");
                }
                die("Database connection failed.");
            }
        }
        return self::$pdo;
    }

    // ================================================================
    // Query helpers
    // ================================================================

    /**
     * Fetch a single row (or null).
     */
    public static function one(string $sql, array $params = []): ?array
    {
        $stmt = self::conn()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Fetch all rows.
     */
    public static function all(string $sql, array $params = []): array
    {
        $stmt = self::conn()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Execute a query (INSERT / UPDATE / DELETE / etc).
     * Returns PDOStatement.
     */
    public static function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::conn()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    // ================================================================
    // Last insert ID
    // ================================================================

    /**
     * Get last insert ID (alias: lastId).
     */
    public static function lastId(): int
    {
        return (int) self::conn()->lastInsertId();
    }

    /**
     * Get last insert ID (alias: lastInsertId) — kwa compatibility.
     */
    public static function lastInsertId(): int
    {
        return (int) self::conn()->lastInsertId();
    }

    // ================================================================
    // Transaction support
    // ================================================================

    /**
     * Begin a transaction.
     * Inarudisha true kama imefanikiwa.
     */
    public static function beginTransaction(): bool
    {
        // PDO::beginTransaction() inatupa exception kama tayari ipo
        // Kwa usalama, angalia kama tayari ipo
        if (self::conn()->inTransaction()) {
            return false;
        }
        return self::conn()->beginTransaction();
    }

    /**
     * Commit current transaction.
     */
    public static function commit(): bool
    {
        if (!self::conn()->inTransaction()) {
            return false;
        }
        return self::conn()->commit();
    }

    /**
     * Rollback current transaction.
     */
    public static function rollBack(): bool
    {
        if (!self::conn()->inTransaction()) {
            return false;
        }
        return self::conn()->rollBack();
    }

    /**
     * Check if currently in a transaction.
     */
    public static function inTransaction(): bool
    {
        return self::conn()->inTransaction();
    }

    // ================================================================
    // Extra helpers (optional)
    // ================================================================

    /**
     * Execute a query and return number of affected rows.
     */
    public static function affected(): int
    {
        // Hii inahitaji $stmt kutoka DB::run() — si direct
        // Kwa sasa, tumia $stmt->rowCount() kwenye callers
        return 0;
    }

    /**
     * Get PDO instance (kwa advanced use).
     */
    public static function pdo(): PDO
    {
        return self::conn();
    }

    /**
     * Check if a table exists.
     */
    public static function tableExists(string $table): bool
    {
        $row = self::one(
            "SELECT COUNT(*) AS c FROM information_schema.tables
             WHERE table_schema = ? AND table_name = ?",
            [DB_NAME, $table]
        );
        return ((int)($row['c'] ?? 0)) > 0;
    }

    /**
     * Check if a column exists kwenye table.
     */
    public static function columnExists(string $table, string $column): bool
    {
        $row = self::one(
            "SELECT COUNT(*) AS c FROM information_schema.columns
             WHERE table_schema = ? AND table_name = ? AND column_name = ?",
            [DB_NAME, $table, $column]
        );
        return ((int)($row['c'] ?? 0)) > 0;
    }
}