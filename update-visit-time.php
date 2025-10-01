<?php
require 'db.php';

$visit_id = $_POST['visit_id'] ?? null;
$start_time = $_POST['start_time'] ?? null;
$end_time = $_POST['end_time'] ?? null;

if (!$visit_id) {
    echo json_encode(['success' => false, 'message' => 'Missing visit ID']);
    exit;
}

try {
    // Optionally calculate amount if both times exist
    $stmt = $pdo->prepare("SELECT contract_id FROM contract_visits WHERE id = ?");
    $stmt->execute([$visit_id]);
    $visit = $stmt->fetch();
    if (!$visit) {
        throw new Exception("Visit not found");
    }

    $contract_id = $visit['contract_id'];
    $stmt = $pdo->prepare("SELECT rate_per_hour FROM contract_bookings WHERE id = ?");
    $stmt->execute([$contract_id]);
    $contract = $stmt->fetch();
    $rate = (float)($contract['rate_per_hour'] ?? 0);

    $hours = 0;
    if ($start_time && $end_time) {
        $start = strtotime($start_time);
        $end = strtotime($end_time);
        if ($start !== false && $end !== false && $end > $start) {
            $hours = round(($end - $start) / 3600, 2);
        }
    }

    $amount = $rate * $hours;

    $update = $pdo->prepare("UPDATE contract_visits SET start_time = ?, end_time = ?, amount = ? WHERE id = ?");
    $update->execute([$start_time, $end_time, $amount, $visit_id]);

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
