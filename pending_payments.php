<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Handle payment POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_paid_invoice_no'])) {
    $invoiceNoToMark = $_POST['mark_paid_invoice_no'];
    $payAmount = floatval($_POST['pay_amount'] ?? 0);

    if ($payAmount <= 0) {
        $errorMessage = "Please enter a valid payment amount.";
    } else {
        $pdo->beginTransaction();
        try {
            // Get invoice id and total_amount by invoice_no
            $stmtInv = $pdo->prepare("SELECT id, total_amount FROM invoices WHERE invoice_no = ?");
            $stmtInv->execute([$invoiceNoToMark]);
            $invoice = $stmtInv->fetch(PDO::FETCH_ASSOC);

            if (!$invoice) {
                throw new Exception("Invoice not found.");
            }

            $invoiceId = $invoice['id'];
            $totalAmount = floatval($invoice['total_amount']);

            // Calculate total paid so far
            $stmtSum = $pdo->prepare("SELECT SUM(amount) AS total_paid FROM invoice_payments WHERE invoice_id = ?");
            $stmtSum->execute([$invoiceId]);
            $totalPaidSoFar = floatval($stmtSum->fetchColumn());

            // Check if paying more than pending amount
            $pendingAmount = $totalAmount - $totalPaidSoFar;
            if ($payAmount > $pendingAmount) {
                throw new Exception("Payment amount cannot exceed the pending amount ({$pendingAmount} AED).");
            }

            // Insert payment record
            $stmtInsert = $pdo->prepare("INSERT INTO invoice_payments (invoice_id, amount, payment_date) VALUES (?, ?, NOW())");
            $stmtInsert->execute([$invoiceId, $payAmount]);

            // Calculate new total paid amount
            $totalPaid = $totalPaidSoFar + $payAmount;

            // Update invoice status
            $newStatus = ($totalPaid >= $totalAmount) ? 'Paid' : 'Pending';
            $stmtUpdate = $pdo->prepare("UPDATE invoices SET status = ? WHERE id = ?");
            $stmtUpdate->execute([$newStatus, $invoiceId]);

            $pdo->commit();

            $successMessage = "Payment of " . number_format($payAmount, 2) . " AED recorded for Invoice $invoiceNoToMark. Invoice status: $newStatus.";

        } catch (Exception $e) {
            $pdo->rollBack();
            $errorMessage = "Error processing payment: " . $e->getMessage();
        }
    }
}

try {
    $stmt = $pdo->prepare("
        SELECT i.invoice_no, i.client_name, i.total_amount, 
               IFNULL(paid.paid_amount, 0) AS paid_amount,
               (i.total_amount - IFNULL(paid.paid_amount, 0)) AS pending_amount,
               i.due_date
        FROM invoices i
        LEFT JOIN (
            SELECT invoice_id, SUM(amount) AS paid_amount
            FROM invoice_payments
            GROUP BY invoice_id
        ) paid ON i.id = paid.invoice_id
        WHERE i.status = 'Pending' AND (i.total_amount - IFNULL(paid.paid_amount, 0)) > 0
        ORDER BY i.due_date ASC
    ");
    $stmt->execute();
    $pendingInvoices = $stmt->fetchAll();

    // Calculate totals for the summary row
    $totalPendingAmount = 0;
    $totalPaidAmount = 0;
    $totalInvoiceAmount = 0;
    foreach ($pendingInvoices as $inv) {
        $totalPendingAmount += $inv['pending_amount'];
        $totalPaidAmount += $inv['paid_amount'];
        $totalInvoiceAmount += $inv['total_amount'];
    }

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Pending Payments</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<style>
    body {
        background-color: #ffffff;
        color: #30232d;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        padding: 20px;
    }
    h1 {
        color: #30232d;
        font-weight: 700;
        margin-bottom: 20px;
    }
    .btn-primary, .btn-mark-paid {
        background-color: #d55053;
        color: #fff;
        border: none;
        font-weight: 600;
        transition: background 0.3s;
    }
    .btn-primary:hover, .btn-mark-paid:hover {
        background-color: #b03f45;
    }
    .btn-secondary {
        background-color: #f1c095;
        color: #30232d;
        font-weight: 600;
    }
    .btn-secondary:hover {
        background-color: #f1b97a;
        color: #30232d;
    }
    .filters input, .filters select {
        background-color: #fae9d7;
        border: 1px solid #f1c095;
        border-radius: 5px;
        padding: 6px 10px;
        color: #30232d;
        font-weight: 500;
        margin-right: 10px;
        margin-bottom: 10px;
    }
    .table thead {
        background-color: #f1c095;
        color: #30232d;
        font-weight: 600;
    }
    .table tbody tr {
        border-bottom: 1px solid #f1c095;
        transition: background 0.3s;
    }
    .table tbody tr:nth-child(even) {
        background-color: #fae9d7;
    }
    .table tbody tr:hover {
        background-color: #f1c095;
        color: #30232d;
    }
    .status-pending {
        color: #d55053;
        font-weight: 600;
    }
    .status-overdue {
        color: #b03f45;
        font-weight: 600;
    }
    .action-btns a, .action-btns button {
        margin-right: 5px;
        margin-bottom: 5px;
        font-size: 0.9rem;
    }
    @media(max-width:768px){
        .table-responsive { overflow-x: auto; }
    }
</style>
</head>
<body>

<h1>Pending Payments</h1>

<div class="mb-3 action-btns">
    <a href="invoices.php" class="btn btn-secondary">← Back to Invoices</a>
    <button class="btn btn-primary">Export PDF</button>
    <button class="btn btn-primary">Export Excel</button>
</div>

<!-- Filters -->
<div class="filters mb-3 d-flex flex-wrap align-items-center">
    <input type="text" id="searchClient" placeholder="Search client">
    <select id="filterStatus">
        <option value="">All Status</option>
        <option value="Pending">Pending</option>
        <option value="Overdue">Overdue</option>
    </select>
    <input type="date" id="startDate">
    <input type="date" id="endDate">
    <button class="btn btn-primary" onclick="applyFilters()">Filter</button>
</div>

<div class="table-responsive">
<table class="table">
    <thead>
        <tr>
            <th>Invoice No</th>
            <th>Client Name</th>
            <th>Due Date</th>
            <th>Total Amount (AED)</th>
            <th>Paid Amount (AED)</th>
            <th>Pending Amount (AED)</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody id="paymentsTableBody">
        <?php if (!empty($pendingInvoices)): ?>
            <?php foreach ($pendingInvoices as $inv): ?>
                <tr>
                    <td><?= htmlspecialchars($inv['invoice_no']) ?></td>
                    <td><?= htmlspecialchars($inv['client_name']) ?></td>
                    <td><?= htmlspecialchars($inv['due_date']) ?></td>
                    <td><?= number_format($inv['total_amount'], 2) ?></td>
                    <td><?= number_format($inv['paid_amount'], 2) ?></td>
                    <td><?= number_format($inv['pending_amount'], 2) ?></td>
                    <td class="<?= $inv['pending_amount'] > 0 ? 'status-pending' : '' ?>"><?= $inv['pending_amount'] > 0 ? 'Pending' : 'Paid' ?></td>
                    <td class="action-btns">
                        <a href="print_invoice.php?invoice_no=<?= urlencode($inv['invoice_no']) ?>" class="btn btn-secondary btn-sm" target="_blank" title="Print Invoice">Print</a>
                        <button class="btn btn-mark-paid btn-sm" onclick="markPaid('<?= htmlspecialchars($inv['invoice_no']) ?>')" title="Mark as Paid">Mark Paid</button>
                        <button class="btn btn-secondary btn-sm" onclick="viewPaymentHistory('<?= htmlspecialchars($inv['invoice_no']) ?>')" title="View History">History</button>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="8" class="text-center">No pending payments found.</td></tr>
        <?php endif; ?>
    </tbody>
</table>
</div>

<script>
function applyFilters() {
    // Implement client-side filter logic or reload page with query params
    alert('Filter functionality to be implemented.');
}
function markPaid(invoiceNo) {
    if(confirm('Mark invoice '+invoiceNo+' as paid?')) {
        // Implement AJAX or form submission for marking paid
        alert('Invoice ' + invoiceNo + ' marked as paid (demo).');
    }
}
function viewPaymentHistory(invoiceNo) {
    // Open modal or redirect to payment history page
    alert('Open payment history for '+invoiceNo);
}
</script>

</body>
</html>
