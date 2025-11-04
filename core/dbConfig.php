<?php

session_start();

$host = "localhost";
$user = "root";
$password = "";
$dbname = "pos_user_management"; 

$dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $password, $options);
    $pdo->exec("SET time_zone = '+08:00';");
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}
