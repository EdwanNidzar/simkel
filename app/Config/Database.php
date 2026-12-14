<?php

declare(strict_types=1);

namespace App\Config;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $connection = null;

    private const DEFAULT_HOST = 'localhost';
    private const DEFAULT_PORT = '3306';
    private const DEFAULT_DBNAME = 'simkel_banjarmasin';
    private const DEFAULT_USER = 'root';
    private const DEFAULT_PASS = 'root';
    private const DEFAULT_CHARSET = 'utf8mb4';

    private function __construct()
    {
    }

    /**
     * Mengembalikan instance koneksi PDO singleton untuk MySQL/MariaDB.
     *
     * @throws PDOException
     */
    public static function getConnection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = App::env('DB_HOST') ?: self::DEFAULT_HOST;
        $port = App::env('DB_PORT') ?: self::DEFAULT_PORT;
        $dbname = App::env('DB_NAME') ?: self::DEFAULT_DBNAME;
        $username = App::env('DB_USER') ?: self::DEFAULT_USER;
        $envPass = App::env('DB_PASS');
        $password = $envPass !== null ? $envPass : self::DEFAULT_PASS;
        $charset = App::env('DB_CHARSET') ?: self::DEFAULT_CHARSET;

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $host,
            $port,
            $dbname,
            $charset
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        self::$connection = new PDO($dsn, $username, $password, $options);

        return self::$connection;
    }

    /**
     * Menyuntikkan koneksi PDO eksternal (berguna untuk pengujian).
     */
    public static function setConnection(PDO $pdo): void
    {
        self::$connection = $pdo;
    }

    /**
     * Mereset instance koneksi PDO singleton.
     */
    public static function resetConnection(): void
    {
        self::$connection = null;
    }
}
