<?php
$dbHost = '127.0.0.1';
$dbPort = '3306';
$dbName = 'vyron_db';
$dbUser = 'MYSQL_KULLANICISI';
$dbPassword = 'MYSQL_SIFRESI';

$pdo = new PDO(
    "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
    $dbUser,
    $dbPassword,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
