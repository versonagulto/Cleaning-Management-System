<?php
require 'db.php';

$visit_id = $_POST['visit_id'] ?? null;
$start_time = $_POST['start_time'] ?? '';
$end_time = $_POST['end_time'] ?? '';

header('Content-Type: application/json');

if (!$visit_id || !$start_time || !$end_time) {
    echo json_encode(['success' => false, 'message' => 'Missing data']);
    exit;
}

try {
    // Get contract_id for this visit
    $stmt = $pdo->prepare("SELECT contract_id FROM contract_visits WHERE id = ?");
    $stmt->execute([$visit_id]);
    $visit = $stmt->fetch();

    if (!$visit) throw new Exception("Visit not found");

    // Get rate and voucher discount for the contract
    $stmt = $pdo->prepare("SELECT rate_per_hour, voucher_id FROM contract_bookings WHERE id = ?");
    $stmt->execute([$visit['contract_id']]);
    $contractData = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$contractData) throw new Exception("Contract not found");

    $rate = (float)$contractData['rate_per_hour'];

    // Fetch voucher discount_amount if voucher_id present
    $voucher_discount = 0;
    if (!empty($contractData['voucher_id'])) {
        $stmt = $pdo->prepare("SELECT discount_amount FROM vouchers WHERE id = ?");
        $stmt->execute([$contractData['voucher_id']]);
        $voucher = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($voucher) {
            $voucher_discount = (float)$voucher['discount_amount'];
        }
    }

    // Calculate hours difference
    $start = new DateTime("1970-01-01 $start_time");
    $end = new DateTime("1970-01-01 $end_time");
    $hours = ($end->getTimestamp() - $start->getTimestamp()) / 3600;

    if ($hours <= 0) throw new Exception("Invalid time range");

    // Calculate amount (rate * hours) minus voucher discount (discount * hours), min 0
    $amount = $rate * $hours - $voucher_discount * $hours;
    if ($amount < 0) $amount = 0;

    // Update the visit row with new times and amount
    $stmt = $pdo->prepare("UPDATE contract_visits SET start_time = ?, end_time = ?, amount = ? WHERE id = ?");
    $stmt->execute([$start_time, $end_time, $amount, $visit_id]);

    echo json_encode(['success' => true, 'amount' => $amount]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
