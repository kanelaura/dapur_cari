<?php
$host = 'localhost';
$dbname = 'dapur_cari';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $sql = file_get_contents('database/dapur_cari.sql');
    $pdo->exec($sql);
    echo "SQL Imported successfully.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
