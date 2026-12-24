<?php
declare(strict_types=1);

/*
 * Database connection settings for XAMPP / local MySQL.
 * Change these values if your MySQL username or password is different.
 */
const DB_HOST = '127.0.0.1';
const DB_NAME = 'beauty_cosmetics_shop';
const DB_USER = 'root';
const DB_PASS = '';

function get_database_connection(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
        throw new RuntimeException(
            'PDO MySQL is not enabled. Enable the pdo_mysql extension in your PHP installation.'
        );
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $connection = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $connection;
}
