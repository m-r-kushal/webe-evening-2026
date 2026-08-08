<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Builds a correctly-configured PDO connection to MySQL.
 *
 * The whole "connecting" lesson in one place: load the settings, build the
 * DSN, then open one PDO connection with the two options that matter.
 */
final class Database
{
    public static function connect(): PDO
    {
        // 1. Load the credentials and settings from config.php.
        $config = require __DIR__ . '/../config.php';

        // 2. Build the DSN — driver + where the database lives + charset.
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['dbname'],
            $config['charset'],
        );

        // 3. Open the connection. User and password are separate
        //    arguments — never part of the DSN.
        return new PDO($dsn, $config['user'], $config['pass'], [
            // Turn silent failures into exceptions we can catch.
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Rows come back as associative arrays by default.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
}
