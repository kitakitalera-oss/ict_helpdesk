<?php
$config = require __DIR__ . '/config.php';
$dsn = "mysql:host={$config['db_host']};dbname={$config['db_name']};charset={$config['db_charset']}";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];
try {
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], $options);
    $conn = $pdo;
} catch (PDOException $e) {
    error_log($e->getMessage());
    die('Database Connection Failed: ' . htmlspecialchars($e->getMessage()));
}