<?php

declare(strict_types=1);

/**
 * PDO database connection singleton.
 */
class Database
{
    private static ?PDO $connection = null;

    private function __construct()
    {
    }

    public static function getConnection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $config = require CONFIG_PATH . '/database.php';

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        self::$connection = new PDO(
            $dsn,
            $config['username'],
            $config['password'],
            $config['options']
        );

        return self::$connection;
    }

    /**
     * Reset connection (useful for testing).
     */
    public static function reset(): void
    {
        self::$connection = null;
    }
}
