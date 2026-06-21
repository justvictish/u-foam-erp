<?php
/**
 * Database connection.
 * If your MySQL username/password differs from XAMPP defaults, change them here.
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'umeson_foam_db');
define('DB_USER', 'root');
define('DB_PASS', 'victish'); // XAMPP default has no password. Set yours if different.

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed. Make sure MySQL is running and umeson_foam_db has been imported. (" . $e->getMessage() . ")");
}
