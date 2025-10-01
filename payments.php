<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$id = intval($_GET['id'] ?? 0); // payment id for edit (optional)
$invoice_id = intval($_GET['invoice_id'] ?? 0); // optional invoice_id for pre-selection
$isEdit = $id > 0;
$errors = [];

$payment = [
    'invoice_id' => $invoice_id,
    'payment_date' => date('Y-m-d'),
    'amount' => '',
    'payment_method' => '',
];

// Load payment if editing
if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
    $stmt->execute([$id]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$payment) {
        die("Payment not found");
    }
}

// Fetch invoices for dropdown
$invoices = $pdo->query("SELECT id, invoice_no FROM invoices ORDER BY invoice_no ASC")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment['invoice_id'] = intval($_POST['invoice_id']);
    $payment['payment_date'] = $_POST['payment_date'];
    $payment['amount'] = floatval($_POST['amount']);
    $payment['payment_method'] = trim($_POST['payment_method']);

    // Validate
    if (!$payment['invoice_id']) $errors[] = "Please select an invoice.";
    if ($payment['amount'] <= 0) $errors[] = "Amount must be greater than zero.";
    if (!$payment['payment_date']) $errors[] = "Payment date is required.";

    if (empty($errors)) {
        if ($isEdit) {
            $stmt = $pdo->prepare("UPDATE payments SET invoice_id=?, payment_date=?, amount=?, payment_method=? WHERE id=?");
            $stmt->execute([$payment['invoice_id'], $payment['payment_date'], $payment['amount'], $payment['payment_method'], $id]);
            header("Location: pending_payments.php?msg=" . urlencode("Payment updated successfully."));
            exit;
        } else {
            $stmt = $pdo->prepare("INSERT INTO payments (invoice_id, payment_date, amount, payment_method) VALUES (?, ?, ?, ?)");
            $stmt->execute([$payment['invoice_id'], $payment['payment_date'], $payment['amount'], $payment['payment_method']]);
            header("Location: pending_payments.php?msg=" . urlencode("Payment added successfully."));
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title><?= $isEdit ? 'Edit' : 'Add' ?> Payment</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body style="background:#111; color:silver; margin-left:220px; padding:20px; font-family: Arial, sans-serif;">

<div class="sidebar" style="position: fixed; top:0; left:0; width:220px; height:100vh; background:#222; padding-top:20px;">
    <h3 style="color:#ffcb74; text-align:center; margin-bottom:30px;">Accounting</h3>
    <a href="accounting.php" style="display:block; padding:12px 20px; color:silver; text-decoration:none;">Dashboard</a>
    <a href="invoices.php" style="display:block; padding:12px 20px; color:silver; text-decoration:none;">Invoices</a>
    <a href="pending_payments.php" class="active" style="display:block; padding:12px 20px; background:#ffcb74; color:#111; text-decoration:none;">Pending Payments</a>
    <a href="deposits.php" style="display:block; padding:12px 20px; color:silver; text-decoration:none;">Deposit Tracker</a>
    <a href="expenses.php" style="display:block; padding:12px 20px; color:silver; text-decoration:none;">Expenses</a>
    <a href="logout.php" style="display:block; padding:12px 20px; color:silver; text-decoration:none;">Logout</a>
</div>

<div style="margin-left:220px; padding:20px; max-width: 700px;">
    <h2><?= $isEdit ? 'Edit' : 'Add' ?> Payment</h2>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label for="invoice_id">Invoice</label>
            <select name="invoice_id" id="invoice_id" class="form-control" required>
                <option value="">-- Select Invoice --</option>
                <?php foreach ($invoices as $inv): ?>
                    <option value="<?= $inv['id'] ?>" <?= ($payment['invoice_id'] == $inv['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($inv['invoice_no']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="payment_date">Payment Date</label>
            <input type="date" name="payment_date" id="payment_date" class="form-control" required value="<?= htmlspecialchars($payment['payment_date']) ?>">
        </div>

        <div class="form-group">
            <label for="amount">Amount (AED)</label>
            <input type="number" step="0.01" min="0" name="amount" id="amount" class="form-control" required value="<?= htmlspecialchars($payment['amount']) ?>">
        </div>

        <div class="form-group">
            <label for="payment_method">Payment Method</label>
            <input type="text" name="payment_method" id="payment_method" class="form-control" value="<?= htmlspecialchars($payment['payment_method']) ?>" placeholder="e.g., Cash, Card, Bank Transfer">
        </div>

        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update' : 'Add' ?> Payment</button>
        <a href="pending_payments.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

</body>
</html>
