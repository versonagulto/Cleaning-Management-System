<?php
require 'db.php';

$q = $_GET['q'] ?? '';
$stmt = $pdo->prepare("SELECT id, name, price FROM services WHERE name LIKE ? ORDER BY name LIMIT 20");
$stmt->execute(["%$q%"]);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
