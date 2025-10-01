<?php
require 'db.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['visit_id'], $data['status'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

$visit_id = (int)$data['visit_id'];
$status = $data['status'];

if (!in_array($status, ['completed', 'missed'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

try {
    // Get contract_id for this visit
    $stmt = $pdo->prepare("SELECT contract_id FROM contract_visits WHERE id = ?");
    $stmt->execute([$visit_id]);
    $visit = $stmt->fetch();
    if (!$visit) throw new Exception('Visit not found');

    $contract_id = $visit['contract_id'];

    // Update visit status
    $stmt = $pdo->prepare("UPDATE contract_visits SET status = ? WHERE id = ?");
    $stmt->execute([$status, $visit_id]);

    // Decrement remaining visits if completed
    if ($status === 'completed') {
        $stmt = $pdo->prepare("UPDATE contract_bookings SET remaining_visits = GREATEST(remaining_visits - 1, 0) WHERE id = ?");
        $stmt->execute([$contract_id]);
    }

    echo json_encode(['success' => true, 'visit_id' => $visit_id, 'status' => $status]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
