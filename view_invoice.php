<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    die("Invalid invoice ID.");
}

// Fetch invoice main info
$stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
$stmt->execute([$id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    die("Invoice not found.");
}

// Fetch invoice services
$stmtServices = $pdo->prepare("SELECT * FROM invoice_services WHERE invoice_id = ?");
$stmtServices->execute([$id]);
$services = $stmtServices->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>View Invoice</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body style="background:#111; color:silver; margin-left:220px; padding:20px;">

<div class="sidebar">
    <h3 style="color:#ffcb74; text-align:center;">Accounting</h3>
    <a href="index.php">Dashboard</a>
    <a href="invoices.php" class="active">Invoices</a>
    <a href="pending_payments.php">Pending Payments</a>
    <a href="deposits.php">Deposit Tracker</a>
    <a href="expenses.php">Expenses</a>
    <a href="logout.php">Logout</a>
</div>

<div class="content">
    <h2 style="color:#ffcb74;">Invoice Details</h2>

    <table class="table table-dark table-bordered">
        <tr><th>Invoice No.</th><td><?= htmlspecialchars($invoice['invoice_no']) ?></td></tr>
        <tr><th>Client Name</th><td><?= htmlspecialchars($invoice['client_name']) ?></td></tr>
        <tr><th>TRN (Tax Registration Number)</th><td><?= htmlspecialchars($invoice['trn']) ?></td></tr>
        <tr><th>Invoice Date</th><td><?= htmlspecialchars($invoice['invoice_date']) ?></td></tr>
        <tr><th>Due Date</th><td><?= htmlspecialchars($invoice['due_date']) ?></td></tr>
        <tr><th>Total Amount (AED)</th><td><?= number_format($invoice['total_amount'], 2) ?></td></tr>
        <tr><th>Status</th><td><?= htmlspecialchars($invoice['status']) ?></td></tr>
    </table>

    <h3 style="color:#ffcb74;">Services</h3>
    <?php if ($services): ?>
        <table class="table table-dark table-bordered">
            <thead>
                <tr>
                    <th>Description</th>
                    <th>Hours</th>
                    <th>Rate Per Hour (AED)</th>
                    <th>Amount (AED)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($services as $srv): ?>
                    <tr>
                        <td><?= htmlspecialchars($srv['description']) ?></td>
                        <td><?= htmlspecialchars($srv['hours']) ?></td>
                        <td><?= number_format($srv['rate_per_hour'], 2) ?></td>
                        <td><?= number_format($srv['amount'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No services found for this invoice.</p>
    <?php endif; ?>

    <a href="invoices.php" class="btn btn-secondary">Back to Invoices</a>
</div>

<style>
.sidebar {
    position: fixed; top: 0; left: 0; width: 220px; height: 100vh;
    background-color: #222; padding-top: 20px; color: silver;
}
.sidebar a {
    display: block; padding: 12px 20px; color: silver; text-decoration: none; font-weight: 600;
    border-left: 4px solid transparent; transition: all 0.3s;
}
.sidebar a.active, .sidebar a:hover {
    background: #ffcb74; color: #111; border-left: 4px solid #b38600;
}
</style>
</body>
</html>
