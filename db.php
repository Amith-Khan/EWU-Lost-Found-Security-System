<?php
session_start();
$host = 'localhost';
$dbname = 'ewu_security_db';
$username = 'root';
$password = ''; // XAMPP default password khali thake

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}
?>