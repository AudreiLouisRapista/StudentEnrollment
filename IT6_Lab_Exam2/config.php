<?php
$host = 'localhost';
$dbname = 'labexam2_rapista';  // Change if your DB name is different
$username = 'root';      // Default for XAMPP; change if needed
$password = '';          // Default for XAMPP; change if needed

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>
