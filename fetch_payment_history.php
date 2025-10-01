<?php
require 'db.php';

header('Content-Type: application/json');

if (!isset($_GET['invoice_no'])) {
    echo json_encode(['success' => false, 'message' => 'Invoice number required.']);
    exit;
}

$invoice_no = $_GET['invoice_no'];

// Get invoice id by invoice_no
$stmtInv = $pdo->prepare("SELECT id FROM invoices WHERE invoice_no = ?");
$stmtInv->execute([$invoice_no]);
$invoice = $stmtInv->fetch(PDO::FETCH_ASSOC);

if (!$invoice) {
    echo json_encode(['success' => false, 'message' => 'Invoice not found.']);
    exit;
}

$invoiceId = $invoice['id'];

// Fetch payments for this invoice (include payment id for editing)
$stmtPayments = $pdo->prepare("SELECT id, amount, DATE_FORMAT(payment_date, '%Y-%m-%d %H:%i') as payment_date FROM invoice_payments WHERE invoice_id = ? ORDER BY payment_date DESC");
$stmtPayments->execute([$invoiceId]);
$payments = $stmtPayments->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success' => true, 'payments' => $payments]);
