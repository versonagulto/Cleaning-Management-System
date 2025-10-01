<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$id = intval($_GET['id'] ?? 0);
$isEdit = $id > 0;
$errors = [];

$deposit = [
    'client_name' => '',
    'deposit_date' => date('Y-m-d'),
    'amount' => '',
    'notes' => ''
];

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM deposits WHERE id = ?");
    $stmt->execute([$id]);
    $deposit = $stmt->fetch();
    if (!$deposit) die("Deposit not found");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_name = trim($_POST['client_name']);
    $deposit_date = $_POST['deposit_date'];
    $amount = floatval($_POST['amount']);
    $notes = trim($_POST['notes']);

    if (!$client_name) $errors[] = "Client name is required.";
    if (!$deposit_date) $errors[] = "Deposit date is required.";
    if ($amount <= 0) $errors[] = "Amount must be greater than zero.";

    if (!$errors) {
        if ($isEdit) {
            $stmt = $pdo->prepare("UPDATE deposits SET client_name=?, deposit_date=?, amount=?, notes=? WHERE id=?");
            $stmt->execute([$client_name, $deposit_date, $amount, $notes, $id]);
            header("Location: deposits.php?msg=" . urlencode("Deposit updated."));
        } else {
            $stmt = $pdo->prepare("INSERT INTO deposits (client_name, deposit_date, amount, notes) VALUES (?, ?, ?, ?)");
            $stmt->execute([$client_name, $deposit_date, $amount, $notes]);
            header("Location: deposits.php?msg=" . urlencode("Deposit added."));
        }
        exit();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title><?= $isEdit ? 'Edit' : 'Add' ?> Deposit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body style="background:#111; color:silver; margin-left:220px; padding:20px;">

<div class="sidebar">
    <h3 style="color:#ffcb74; text-align:center;">Accounting</h3>
    <a href="dashboard.php">Dashboard</a>
    <a href="invoices.php">Invoices</a>
    <a href="pending_payments.php">Pending Payments</a>
    <a href="deposits.php" class="active">Deposit Tracker</a>
    <a href="expenses.php">Expenses</a>
    <a href="logout.php">Logout</a>
</div>

<div class="content">
    <h2><?= $isEdit ? 'Edit' : 'Add' ?> Deposit</h2>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Client Name</label>
            <input type="text" name="client_name" class="form-control" required value="<?= htmlspecialchars($deposit['client_name']) ?>">
        </div>
        <div class="form-group">
            <label>Deposit Date</label>
            <input type="date" name="deposit_date" class="form-control" required value="<?= htmlspecialchars($deposit['deposit_date']) ?>">
        </div>
        <div class="form-group">
            <label>Amount (AED)</label>
            <input type="number" step="0.01" min="0" name="amount" class="form-control" required value="<?= htmlspecialchars($deposit['amount']) ?>">
        </div>
        <div class="form-group">
            <label>Notes</label>
            <textarea name="notes" class="form-control"><?= htmlspecialchars($deposit['notes']) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update' : 'Add' ?> Deposit</button>
        <a href="deposits.php" class="btn btn-secondary">Cancel</a>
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
