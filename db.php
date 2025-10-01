<?php
$host = 'localhost';
$db   = 'u320652041_althabitahmd';
$user = 'u320652041_ajman';
$pass = 'Ajman123456.';
$charset = 'utf8'; // ✅ Changed from utf8mb4 to utf8

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=$charset", $user, $pass, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
