<?php
/**
 * Database connection
 * Returns a single shared PDO instance (simple singleton pattern).
 */

class Database
{
    private static ?PDO $connection = null;

    // ---- change these to match your environment ----
    private const DB_HOST = 'localhost';
    private const DB_NAME = 'parcel_delivery_system';
    private const DB_USER = 'root';
    private const DB_PASS = '';
    private const DB_CHARSET = 'utf8mb4';

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $dsn = 'mysql:host=' . self::DB_HOST . ';dbname=' . self::DB_NAME . ';charset=' . self::DB_CHARSET;

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$connection = new PDO($dsn, self::DB_USER, self::DB_PASS, $options);
            } catch (PDOException $e) {
                // Never leak connection details to the browser
                error_log('Database connection failed: ' . $e->getMessage());
                die('Database connection failed. Please try again later.');
            }
        }

        return self::$connection;
    }
}
