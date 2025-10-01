<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$id = intval($_GET['id'] ?? 0); // payment id for edit (optional)
$invoice_id = intval($_GET['invoice_id'] ?? 0); // for adding payment tied to invoice
$isEdit = $id > 0;
$errors = [];

$payment = [
    'invoice_id' => $invoice_id,
    'payment_date' => date('Y-m-d'),
    'amount' => '',
    'payment_method' => '',
];

// Load payment data if editing
if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
    $stmt->execute([$id]);
    $payment = $stmt->fetch();
    if (!$payment) die("Payment not found");
}

// Fetch invoices for dropdown
$invoices = $pdo->query("SELECT id, invoice_no FROM invoices ORDER BY invoice_no")->fetchAll();

// Function to update invoice status
function updateInvoiceStatus($pdo, $invoice_id) {
    $stmt = $pdo->prepare("SELECT total_amount, due_date FROM invoices WHERE id = ?");
    $stmt->execute([$invoice_id]);
    $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$invoice) return;

    $totalAmount = $invoice['total_amount'];
    $dueDate = $invoice['due_date'];

    $stmt = $pdo->prepare("SELECT IFNULL(SUM(amount), 0) AS paid_total FROM payments WHERE invoice_id = ?");
    $stmt->execute([$invoice_id]);
    $paidTotal = $stmt->fetchColumn();

    if ($paidTotal >= $totalAmount) {
        $status = 'Paid';
    } elseif ($paidTotal > 0 && $paidTotal < $totalAmount) {
        $status = 'Partial';
    } else {
        $status = 'Pending';
    }

    if ($status !== 'Paid' && strtotime($dueDate) < strtotime(date('Y-m-d'))) {
        $status = 'Overdue';
    }

    $stmt = $pdo->prepare("UPDATE invoices SET status = ? WHERE id = ?");
    $stmt->execute([$status, $invoice_id]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment['invoice_id'] = intval($_POST['invoice_id']);
    $payment['payment_date'] = $_POST['payment_date'];
    $payment['amount'] = floatval($_POST['amount']);
    $payment['payment_method'] = trim($_POST['payment_method']);

    if (!$payment['invoice_id']) $errors[] = "Select an invoice.";
    if ($payment['amount'] <= 0) $errors[] = "Amount must be greater than zero.";
    if (!$payment['payment_date']) $errors[] = "Payment date is required.";

    if (!$errors) {
        if ($isEdit) {
            $stmt = $pdo->prepare("UPDATE payments SET invoice_id=?, payment_date=?, amount=?, payment_method=? WHERE id=?");
            $stmt->execute([$payment['invoice_id'], $payment['payment_date'], $payment['amount'], $payment['payment_method'], $id]);

            // Update status after edit
            updateInvoiceStatus($pdo, $payment['invoice_id']);
            header("Location: pending_payments.php?msg=" . urlencode("Payment updated and invoice status refreshed."));
        } else {
            $stmt = $pdo->prepare("INSERT INTO payments (invoice_id, payment_date, amount, payment_method) VALUES (?, ?, ?, ?)");
            $stmt->execute([$payment['invoice_id'], $payment['payment_date'], $payment['amount'], $payment['payment_method']]);

            // Update status after add
            updateInvoiceStatus($pdo, $payment['invoice_id']);
            header("Location: pending_payments.php?msg=" . urlencode("Payment added and invoice status updated."));
        }
        exit();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title><?= $isEdit ? 'Edit' : 'Add' ?> Payment</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body style="background:#111; color:silver; margin-left:220px; padding:20px;">

<div class="sidebar">
    <h3 style="color:#ffcb74; text-align:center;">Accounting</h3>
    <a href="dashboard.php">Dashboard</a>
    <a href="invoices.php">Invoices</a>
    <a href="pending_payments.php" class="active">Pending Payments</a>
    <a href="deposits.php">Deposit Tracker</a>
    <a href="expenses.php">Expenses</a>
    <a href="logout.php">Logout</a>
</div>

<div class="content">
    <h2><?= $isEdit ? 'Edit' : 'Add' ?> Payment</h2>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Invoice</label>
            <select name="invoice_id" class="form-control" required>
                <option value="">Select Invoice</option>
                <?php foreach ($invoices as $inv): ?>
                    <option value="<?= $inv['id'] ?>" <?= ($payment['invoice_id'] == $inv['id']) ? 'selected' : '' ?>><?= htmlspecialchars($inv['invoice_no']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Payment Date</label>
            <input type="date" name="payment_date" class="form-control" required value="<?= htmlspecialchars($payment['payment_date']) ?>">
        </div>
        <div class="form-group">
            <label>Amount (AED)</label>
            <input type="number" step="0.01" min="0" name="amount" class="form-control" required value="<?= htmlspecialchars($payment['amount']) ?>">
        </div>
        <div class="form-group">
            <label>Payment Method</label>
            <input type="text" name="payment_method" class="form-control" value="<?= htmlspecialchars($payment['payment_method']) ?>">
        </div>

        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update' : 'Add' ?> Payment</button>
        <a href="pending_payments.php" class="btn btn-secondary">Cancel</a>
    </form>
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
</style>
</body>
</html>
