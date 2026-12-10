<?php
declare(strict_types=1);

/**
 * MealLink Database Configuration (PDO MySQL)
 * Configured for local XAMPP Apache & MySQL environment.
 */

define('APP_NAME', 'MealLink');
define('DB_HOST', getenv('MEALLINK_DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('MEALLINK_DB_NAME') ?: 'meallink');
define('DB_USER', getenv('MEALLINK_DB_USER') ?: 'root');
define('DB_PASS', getenv('MEALLINK_DB_PASS') !== false ? (string) getenv('MEALLINK_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a shared PDO instance connected to the MealLink database.
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Database connection failed. Please ensure MySQL is running in XAMPP and database/meallink.sql is imported.');
    }

    return $pdo;
}
