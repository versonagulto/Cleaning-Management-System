<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Fetch totals
$totalInvoices = $pdo->query("SELECT COUNT(*) FROM invoices")->fetchColumn();
$totalPending = $pdo->query("SELECT COUNT(*) FROM invoices WHERE status = 'Pending'")->fetchColumn();
$totalPaid = $pdo->query("SELECT COUNT(*) FROM invoices WHERE status = 'Paid'")->fetchColumn();
$totalOverdue = $pdo->query("SELECT COUNT(*) FROM invoices WHERE status = 'Overdue'")->fetchColumn();

$totalPayments = $pdo->query("SELECT IFNULL(SUM(amount), 0) FROM payments")->fetchColumn();
$totalDeposits = $pdo->query("SELECT IFNULL(SUM(amount), 0) FROM deposits")->fetchColumn();
$totalExpenses = $pdo->query("SELECT IFNULL(SUM(total), 0) FROM expenses")->fetchColumn();

?>

<!DOCTYPE html>
<html>
<head>
    <title>Accounting Summary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body style="background:#111; color:silver; margin-left:220px; padding:20px;">

<div class="sidebar">
    <h3 style="color:#ffcb74; text-align:center;">Accounting</h3>
    <a href="dashboard.php" class="active">Dashboard</a>
    <a href="invoices.php">Invoices</a>
    <a href="pending_payments.php">Pending Payments</a>
    <a href="deposits.php">Deposit Tracker</a>
    <a href="expenses.php">Expenses</a>
    <a href="logout.php">Logout</a>
</div>

<div class="content">
    <h2>Summary Reports</h2>

    <div class="row">
        <div class="col-md-4 mb-3">
            <div class="card bg-dark text-warning">
                <div class="card-body">
                    <h5>Total Invoices</h5>
                    <h2><?= number_format($totalInvoices) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card bg-dark text-info">
                <div class="card-body">
                    <h5>Pending Invoices</h5>
                    <h2><?= number_format($totalPending) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card bg-dark text-success">
                <div class="card-body">
                    <h5>Paid Invoices</h5>
                    <h2><?= number_format($totalPaid) ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card bg-dark text-danger">
                <div class="card-body">
                    <h5>Overdue Invoices</h5>
                    <h2><?= number_format($totalOverdue) ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card bg-dark text-primary">
                <div class="card-body">
                    <h5>Total Payments Received</h5>
                    <h2>AED <?= number_format($totalPayments, 2) ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card bg-dark text-warning">
                <div class="card-body">
                    <h5>Total Deposits</h5>
                    <h2>AED <?= number_format($totalDeposits, 2) ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card bg-dark text-danger">
                <div class="card-body">
                    <h5>Total Expenses</h5>
                    <h2>AED <?= number_format($totalExpenses, 2) ?></h2>
                </div>
            </div>
        </div>
    </div>

    <a href="export_summary.php" class="btn btn-primary mt-3">Export Summary to CSV</a>

</div>

<style>
.sidebar {
    position: fixed; top: 0; left: 0; width: 220px; height: 100vh;
    background-color: #222; padding-top: 20px; color: silver;
}
.sidebar a {
    display: block; padding: 12px 20px; color: silver; text-decoration: none; font-weight: 600;
    border-left: 4px solid transparent;
}
.sidebar a.active, .sidebar a:hover {
    background: #ffcb74; color: #111; border-left: 4px solid #b38600;
}
.card {
    border-radius: 8px;
}
</style>

</body>
</html>
