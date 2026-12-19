<?php
declare(strict_types=1);

$host = 'localhost';
$dbname = 'employee_task_manager';
$username = 'root';
$password = ''; // Change this if your local MySQL root account has a password.

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    if (defined('JSON_RESPONSE')) {
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode([
            'success' => false,
            'data' => [],
            'message' => 'Database connection failed.',
        ]));
    }
    exit('Database connection failed. Check config/database.php and MySQL.');
}
