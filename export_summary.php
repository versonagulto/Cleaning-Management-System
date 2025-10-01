<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Prepare data
$data = [
    ['Metric', 'Value'],
    ['Total Invoices', $pdo->query("SELECT COUNT(*) FROM invoices")->fetchColumn()],
    ['Pending Invoices', $pdo->query("SELECT COUNT(*) FROM invoices WHERE status = 'Pending'")->fetchColumn()],
    ['Paid Invoices', $pdo->query("SELECT COUNT(*) FROM invoices WHERE status = 'Paid'")->fetchColumn()],
    ['Overdue Invoices', $pdo->query("SELECT COUNT(*) FROM invoices WHERE status = 'Overdue'")->fetchColumn()],
    ['Total Payments Received (AED)', number_format($pdo->query("SELECT IFNULL(SUM(amount), 0) FROM payments")->fetchColumn(), 2)],
    ['Total Deposits (AED)', number_format($pdo->query("SELECT IFNULL(SUM(amount), 0) FROM deposits")->fetchColumn(), 2)],
    ['Total Expenses (AED)', number_format($pdo->query("SELECT IFNULL(SUM(total), 0) FROM expenses")->fetchColumn(), 2)],
];

// Output CSV headers
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="accounting_summary_' . date('Ymd') . '.csv"');

$output = fopen('php://output', 'w');

foreach ($data as $row) {
    fputcsv($output, $row);
}

fclose($output);
exit();
