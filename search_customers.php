<?php
require 'db.php';

$search = $_GET['term'] ?? '';

$stmt = $pdo->prepare("SELECT id, name FROM customers WHERE name LIKE ? ORDER BY name ASC LIMIT 20");
$stmt->execute(["%$search%"]);
$results = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $results[] = [
        'id' => $row['id'],
        'text' => $row['name']
    ];
}

echo json_encode(['results' => $results]);
