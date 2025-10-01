<?php
require 'db.php';
$q = trim($_GET['q'] ?? '');
header('Content-Type: application/json');

if ($q === '') {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("SELECT DISTINCT document_name FROM client_documents WHERE document_name LIKE ? ORDER BY document_name LIMIT 10");
$stmt->execute(["%$q%"]);
$results = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo json_encode($results);
