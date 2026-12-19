<?php
declare(strict_types=1);

$host = 'localhost';
$dbname = 'kashwa_attendance';
$dbuser = 'root';
$dbpass = ''; // Default XAMPP MySQL password is commonly blank. Change on production.

$dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbuser, $dbpass, $options);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Database connection failed. Check config/database.php and ensure MySQL is running.');
}
