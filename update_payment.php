<?php
require 'db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$paymentId = $_POST['payment_id'] ?? null;
$newAmount = $_POST['amount'] ?? null;

if (!$paymentId || !is_numeric($newAmount) || $newAmount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid input.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Get invoice_id from payment record
    $stmt = $pdo->prepare("SELECT invoice_id FROM invoice_payments WHERE id = ?");
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$payment) {
        throw new Exception("Payment record not found.");
    }
    $invoiceId = $payment['invoice_id'];

    // Update payment amount
    $stmtUpdate = $pdo->prepare("UPDATE invoice_payments SET amount = ? WHERE id = ?");
    $stmtUpdate->execute([$newAmount, $paymentId]);

    // Recalculate total paid for invoice
    $stmtSum = $pdo->prepare("SELECT SUM(amount) FROM invoice_payments WHERE invoice_id = ?");
    $stmtSum->execute([$invoiceId]);
    $totalPaid = floatval($stmtSum->fetchColumn());

    // Get invoice total_amount
    $stmtInv = $pdo->prepare("SELECT total_amount FROM invoices WHERE id = ?");
    $stmtInv->execute([$invoiceId]);
    $invoice = $stmtInv->fetch(PDO::FETCH_ASSOC);
    if (!$invoice) {
        throw new Exception("Invoice not found.");
    }
    $totalAmount = floatval($invoice['total_amount']);

    // Update invoice status
    $newStatus = ($totalPaid >= $totalAmount) ? 'Paid' : 'Pending';
    $stmtStatus = $pdo->prepare("UPDATE invoices SET status = ? WHERE id = ?");
    $stmtStatus->execute([$newStatus, $invoiceId]);

    $pdo->commit();

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
