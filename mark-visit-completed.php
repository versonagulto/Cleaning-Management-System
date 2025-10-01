<?php
require 'db.php';

header('Content-Type: application/json');

$id = $_POST['id'] ?? null;
if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Visit ID missing']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE contract_visits SET status = 'completed' WHERE id = ?");
    $success = $stmt->execute([$id]);

    echo json_encode(['success' => $success]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
