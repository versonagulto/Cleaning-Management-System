<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $invoice_no = $_POST['invoice_no'] ?? '';
    $payment_amount = floatval($_POST['payment_amount'] ?? 0);

    if (!$invoice_no) {
        $errors[] = "Please select an invoice.";
    }
    if ($payment_amount <= 0) {
        $errors[] = "Please enter a valid payment amount.";
    }

    if (!$errors) {
        // Get invoice info by invoice_no
        $stmt = $pdo->prepare("SELECT id, total_amount FROM invoices WHERE invoice_no = ?");
        $stmt->execute([$invoice_no]);
        $invoice = $stmt->fetch();

        if (!$invoice) {
            $errors[] = "Invoice not found.";
        } else {
            $invoice_id = $invoice['id'];
            $total_amount = $invoice['total_amount'];

            // Calculate total paid so far
            $stmtPaid = $pdo->prepare("SELECT IFNULL(SUM(amount), 0) FROM invoice_payments WHERE invoice_id = ?");
            $stmtPaid->execute([$invoice_id]);
            $total_paid = $stmtPaid->fetchColumn();

            $new_total_paid = $total_paid + $payment_amount;

            try {
                $pdo->beginTransaction();

                // Insert payment
                $insert = $pdo->prepare("INSERT INTO invoice_payments (invoice_id, amount) VALUES (?, ?)");
                $insert->execute([$invoice_id, $payment_amount]);

                // Update invoice status depending on total paid
                $new_status = ($new_total_paid >= $total_amount) ? 'Paid' : 'Pending';
                $update = $pdo->prepare("UPDATE invoices SET status = ? WHERE id = ?");
                $update->execute([$new_status, $invoice_id]);

                $pdo->commit();

                $success = "Payment of AED " . number_format($payment_amount, 2) . " added to invoice $invoice_no. Invoice status updated to $new_status.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = "Error adding payment: " . $e->getMessage();
            }
        }
    }
}

// Fetch all invoices to populate select dropdown (only Pending and Paid to allow payment)
$stmtInv = $pdo->query("SELECT invoice_no, client_name, total_amount, status FROM invoices ORDER BY invoice_date DESC");
$invoices = $stmtInv->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Payment</title>
    <link rel="icon" type="image/png" href="assets/1.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        body { background: #111; color: silver; padding: 20px; margin-left: 220px; }
        .sidebar {
            position: fixed; top: 0; left: 0; width: 220px; height: 100vh;
            background-color: #222; padding-top: 20px; color: silver;
        }
        .sidebar a {
            display: block; padding: 12px 20px; color: silver; text-decoration: none; font-weight: 600;
            border-left: 4px solid transparent; transition: all 0.3s;
        }
        .sidebar a:hover, .sidebar a.active {
            background: #ffcb74; color: #111; border-left: 4px solid #b38600;
        }
    </style>
</head>
<body>
<div class="sidebar">
    <h3 style="color:#ffcb74; text-align:center;">Accounting</h3>
    <a href="index.php">Dashboard</a>
    <a href="invoices.php">Invoices</a>
    <a href="pending_payments.php">Pending Payments</a>
    <a href="add_payment.php" class="active">Add Payment</a>
    <a href="logout.php">Logout</a>
</div>

<div class="content">
    <h2>Add Partial Payment</h2>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul><?php foreach ($errors as $err): ?><li><?= htmlspecialchars($err) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label for="invoice_no">Select Invoice</label>
            <select name="invoice_no" id="invoice_no" class="form-control" required>
                <option value="">-- Select Invoice --</option>
                <?php foreach ($invoices as $inv): ?>
                    <option value="<?= htmlspecialchars($inv['invoice_no']) ?>" 
                    <?= (isset($_POST['invoice_no']) && $_POST['invoice_no'] === $inv['invoice_no']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($inv['invoice_no']) ?> - <?= htmlspecialchars($inv['client_name']) ?> (AED <?= number_format($inv['total_amount'], 2) ?>) - Status: <?= htmlspecialchars($inv['status']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="payment_amount">Payment Amount (AED)</label>
            <input type="number" step="0.01" min="0.01" name="payment_amount" id="payment_amount" class="form-control" required
                   value="<?= htmlspecialchars($_POST['payment_amount'] ?? '') ?>">
        </div>
        <button type="submit" class="btn btn-primary">Add Payment</button>
        <a href="pending_payments.php" class="btn btn-secondary">Back to Pending Payments</a>
    </form>
</div>
</body>
</html>
