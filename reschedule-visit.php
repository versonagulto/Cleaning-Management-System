<?php
require 'db.php';

header('Content-Type: application/json');

$visit_id = $_POST['id'] ?? null;
$new_date  = $_POST['new_date'] ?? '';

if (!$visit_id || !$new_date) {
    echo json_encode(['success' => false, 'message' => 'Visit ID or new date missing']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE contract_visits SET visit_date = ? WHERE id = ?");
    $success = $stmt->execute([$new_date, $visit_id]);

    echo json_encode(['success' => $success]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
