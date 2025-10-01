<?php
require 'db.php';
$q = trim($_GET['q'] ?? '');
header('Content-Type: application/json');

if ($q === '') {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("SELECT DISTINCT name FROM document_groups WHERE name LIKE ? ORDER BY name LIMIT 10");
$stmt->execute(["%$q%"]);
$results = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo json_encode($results);
