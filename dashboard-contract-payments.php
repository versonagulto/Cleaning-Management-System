<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Total contracts
$totalContracts = $pdo->query("SELECT COUNT(*) FROM contract_bookings")->fetchColumn();

// Active contracts
$activeContractsStmt = $pdo->prepare("SELECT COUNT(*) FROM contract_bookings WHERE status = ?");
$activeContractsStmt->execute(['active']);
$activeContracts = $activeContractsStmt->fetchColumn();

// Cancelled contracts
$cancelledContractsStmt = $pdo->prepare("SELECT COUNT(*) FROM contract_bookings WHERE status = ?");
$cancelledContractsStmt->execute(['cancelled']);
$cancelledContracts = $cancelledContractsStmt->fetchColumn();

// Total contract payments sum
$totalContractPaymentsStmt = $pdo->query("SELECT IFNULL(SUM(amount_paid), 0) FROM contract_payments");
$totalContractPayments = $totalContractPaymentsStmt->fetchColumn();

echo json_encode([
    'totalContracts' => (int)$totalContracts,
    'activeContracts' => (int)$activeContracts,
    'cancelledContracts' => (int)$cancelledContracts,
    'totalContractPayments' => number_format((float)$totalContractPayments, 2),
]);
