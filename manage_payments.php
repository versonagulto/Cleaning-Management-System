<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Handle Add/Edit/Delete POST requests
$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $paymentId = intval($_POST['payment_id'] ?? 0);
    $invoiceId = intval($_POST['invoice_id'] ?? 0);
    $paymentDate = $_POST['payment_date'] ?? '';
    $amount = floatval($_POST['amount'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');

    if (($action === 'delete' && $paymentId > 0) === false) {
        // For add/edit, validate required fields
        if (!$invoiceId || !$paymentDate || $amount <= 0) {
            $errorMessage = "Invoice, Payment Date and positive Amount are required.";
        }
    }

    if (!$errorMessage) {
        try {
            if ($action === 'add') {
                $stmt = $pdo->prepare("INSERT INTO invoice_payments (invoice_id, payment_date, amount, notes) VALUES (?, ?, ?, ?)");
                $stmt->execute([$invoiceId, $paymentDate, $amount, $notes]);
                $successMessage = "Payment added successfully.";
            } elseif ($action === 'edit' && $paymentId > 0) {
                $stmt = $pdo->prepare("UPDATE invoice_payments SET invoice_id = ?, payment_date = ?, amount = ?, notes = ? WHERE id = ?");
                $stmt->execute([$invoiceId, $paymentDate, $amount, $notes, $paymentId]);
                $successMessage = "Payment updated successfully.";
            } elseif ($action === 'delete' && $paymentId > 0) {
                $stmtGetInvoice = $pdo->prepare("SELECT invoice_id FROM invoice_payments WHERE id = ?");
                $stmtGetInvoice->execute([$paymentId]);
                $invoiceId = $stmtGetInvoice->fetchColumn();

                $stmt = $pdo->prepare("DELETE FROM invoice_payments WHERE id = ?");
                $stmt->execute([$paymentId]);
                $successMessage = "Payment deleted successfully.";
            }

            if (in_array($action, ['add', 'edit', 'delete']) && $invoiceId) {
                $stmt = $pdo->prepare("SELECT total_amount FROM invoices WHERE id = ?");
                $stmt->execute([$invoiceId]);
                $invoiceTotal = $stmt->fetchColumn();

                $stmt = $pdo->prepare("SELECT IFNULL(SUM(amount), 0) FROM invoice_payments WHERE invoice_id = ?");
                $stmt->execute([$invoiceId]);
                $paymentsTotal = $stmt->fetchColumn();

                $newStatus = ($paymentsTotal >= $invoiceTotal) ? 'Paid' : 'Pending';

                $stmt = $pdo->prepare("UPDATE invoices SET status = ? WHERE id = ?");
                $stmt->execute([$newStatus, $invoiceId]);
            }
        } catch (Exception $e) {
            $errorMessage = "Database error: " . $e->getMessage();
        }
    }
}

// Filtering
$filter = $_GET['filter'] ?? '';
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';
$whereClause = '';
$params = [];

if ($filter === 'yesterday') {
    $startDate = $endDate = date('Y-m-d', strtotime('-1 day'));
} elseif ($filter === 'weekly') {
    $startDate = date('Y-m-d', strtotime('-7 days'));
    $endDate = date('Y-m-d');
} elseif ($filter === 'monthly') {
    $startDate = date('Y-m-01');
    $endDate = date('Y-m-d');
} elseif ($filter === 'yearly') {
    $startDate = date('Y-01-01');
    $endDate = date('Y-m-d');
}

if ($startDate && $endDate) {
    $whereClause = "WHERE p.payment_date BETWEEN ? AND ?";
    $params = [$startDate, $endDate];
}

$stmt = $pdo->prepare("
    SELECT p.id, p.invoice_id, p.payment_date, p.amount, p.notes, i.invoice_no, i.client_name
    FROM invoice_payments p
    JOIN invoices i ON p.invoice_id = i.id
    $whereClause
    ORDER BY p.payment_date DESC
");
$stmt->execute($params);
$payments = $stmt->fetchAll();

$stmtInv = $pdo->query("SELECT id, invoice_no, client_name FROM invoices ORDER BY invoice_no DESC");
$invoicesList = $stmtInv->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Manage Payments</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>
    body {
        background-color: #ffffff;
        color: #30232d;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        padding: 20px;
        margin-left: 220px;
    }
    .sidebar {
        position: fixed; top: 0; left: 0; width: 220px; height: 100vh;
        background-color: #30232d; padding-top: 20px; color: #fae9d7;
    }
    .sidebar a {
        display: block; padding: 12px 20px; color: #fae9d7; text-decoration: none; font-weight: 600;
        border-left: 4px solid transparent; transition: all 0.3s;
    }
    .sidebar a.active, .sidebar a:hover {
        background: #d55053; color: #ffffff; border-left: 4px solid #f1c095;
    }
    h1 {
        font-size: 2rem; font-weight: 700; margin-bottom: 20px;
    }
    .btn-primary {
        background-color: #d55053; border-color: #d55053; color: #ffffff;
        font-weight: 600; border-radius: 4px;
        transition: all 0.3s;
    }
    .btn-primary:hover {
        background-color: #b03f45; border-color: #b03f45;
    }
    table {
        width: 100%; border-collapse: collapse; margin-top: 20px;
    }
    th, td {
        padding: 12px;
        border: 1px solid #f1c095;
        text-align: left;
    }
    th {
        background-color: #f1c095; color: #30232d;
    }
    tr:nth-child(even) {
        background-color: #fae9d7;
    }
    tr:hover {
        background-color: #f1c095; color: #30232d;
    }
    .btn-edit, .btn-delete, .btn-print {
        font-weight: 600; border-radius: 4px; padding: 5px 10px; margin-right: 5px; cursor: pointer;
        border: none; color: #ffffff;
        transition: all 0.3s;
    }
    .btn-edit { background-color: #d55053; }
    .btn-edit:hover { background-color: #b03f45; }
    .btn-delete { background-color: #f44336; }
    .btn-delete:hover { background-color: #c0392b; }
    .btn-print { background-color: #30232d; }
    .btn-print:hover { background-color: #444; }
    form.inline-form { display:inline; }
    #paymentForm {
        background: #fae9d7; padding: 20px; border-radius: 8px; max-width: 450px;
        margin-bottom: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    #paymentForm .form-control {
        border: 1px solid #f1c095; background-color: #ffffff;
    }
    @media(max-width: 768px){
        body { margin-left: 0; padding: 15px; }
        .sidebar { width: 100%; height: auto; position: relative; }
        table { font-size: 0.9rem; }
    }
    .message { margin-top: 10px; font-weight: 700; }
    .filter-form .form-control { margin-right: 10px; border:1px solid #f1c095; background-color:#fae9d7; }
</style>
</head>
<body>

<div class="sidebar">
    <h3 style="color:#f1c095; text-align:center;">Accounting</h3>
    <a href="index.php">Dashboard</a>
    <a href="invoices.php">Invoices</a>
    <a href="pending_payments.php">Pending Payments</a>
    <a href="manage_payments.php" class="active">Manage Payments</a>
    <a href="logout.php">Logout</a>
</div>

<div class="content">
    <h1>Manage Payments</h1>

    <?php if ($successMessage): ?>
        <div class="message" style="color: #4CAF50;"><?= htmlspecialchars($successMessage) ?></div>
    <?php endif; ?>
    <?php if ($errorMessage): ?>
        <div class="message" style="color: #f44336;"><?= htmlspecialchars($errorMessage) ?></div>
    <?php endif; ?>

    <form method="get" class="form-inline filter-form mb-3">
        <select name="filter" class="form-control">
            <option value="">-- Custom --</option>
            <option value="yesterday" <?= ($filter=='yesterday')?'selected':'' ?>>Yesterday</option>
            <option value="weekly" <?= ($filter=='weekly')?'selected':'' ?>>Last 7 Days</option>
            <option value="monthly" <?= ($filter=='monthly')?'selected':'' ?>>This Month</option>
            <option value="yearly" <?= ($filter=='yearly')?'selected':'' ?>>This Year</option>
        </select>
        <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>" class="form-control">
        <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>" class="form-control">
        <button type="submit" class="btn btn-primary">Apply</button>
    </form>

    <button id="addPaymentBtn" class="btn btn-primary mb-3">+ Add Payment</button>

    <form id="paymentForm" method="post" style="display:none;">
        <input type="hidden" name="action" value="add" id="formAction">
        <input type="hidden" name="payment_id" id="paymentId">

        <div class="form-group">
            <label>Invoice:</label>
            <select name="invoice_id" class="form-control" required>
                <?php foreach ($invoicesList as $inv): ?>
                    <option value="<?= $inv['id'] ?>"><?= htmlspecialchars($inv['invoice_no'].' - '.$inv['client_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Payment Date:</label>
            <input type="date" name="payment_date" class="form-control" required>
        </div>
        <div class="form-group">
            <label>Amount:</label>
            <input type="number" name="amount" step="0.01" class="form-control" required>
        </div>
        <div class="form-group">
            <label>Notes:</label>
            <input type="text" name="notes" class="form-control">
        </div>
        <button type="submit" class="btn btn-primary">Save Payment</button>
        <button type="button" id="cancelBtn" class="btn btn-secondary">Cancel</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Invoice No</th>
                <th>Client Name</th>
                <th>Payment Date</th>
                <th>Amount (AED)</th>
                <th>Notes</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td><?= htmlspecialchars($p['invoice_no']) ?></td>
                    <td><?= htmlspecialchars($p['client_name']) ?></td>
                    <td><?= htmlspecialchars($p['payment_date']) ?></td>
                    <td><?= number_format($p['amount'], 2) ?></td>
                    <td><?= htmlspecialchars($p['notes']) ?></td>
                    <td>
                        <button class="btn-edit"
                            data-id="<?= $p['id'] ?>"
                            data-invoice="<?= $p['invoice_id'] ?>"
                            data-date="<?= $p['payment_date'] ?>"
                            data-amount="<?= $p['amount'] ?>"
                            data-notes="<?= htmlspecialchars($p['notes'], ENT_QUOTES) ?>">
                            Edit
                        </button>

                        <a href="print_receipt.php?payment_id=<?= $p['id'] ?>" target="_blank" class="btn-print">Print</a>

                        <form method="post" class="inline-form" onsubmit="return confirm('Delete this payment?');">
                            <input type="hidden" name="action" value="delete" />
                            <input type="hidden" name="payment_id" value="<?= $p['id'] ?>" />
                            <input type="hidden" name="invoice_id" value="<?= $p['invoice_id'] ?>" />
                            <button type="submit" class="btn-delete">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
const addPaymentBtn = document.getElementById('addPaymentBtn');
const paymentForm = document.getElementById('paymentForm');
const formAction = document.getElementById('formAction');
const paymentIdInput = document.getElementById('paymentId');

addPaymentBtn.addEventListener('click', () => {
    paymentForm.style.display = 'block';
    formAction.value = 'add';
    paymentIdInput.value = '';
    paymentForm.reset();
    paymentForm.querySelector('input[name="payment_date"]').valueAsDate = new Date();
});

document.getElementById('cancelBtn').addEventListener('click', () => {
    paymentForm.style.display = 'none';
    paymentForm.reset();
    paymentIdInput.value = '';
});

document.querySelectorAll('.btn-edit').forEach(button => {
    button.addEventListener('click', () => {
        paymentForm.style.display = 'block';
        formAction.value = 'edit';
        paymentIdInput.value = button.dataset.id;

        paymentForm.querySelector('select[name="invoice_id"]').value = button.dataset.invoice;
        paymentForm.querySelector('input[name="payment_date"]').value = button.dataset.date;
        paymentForm.querySelector('input[name="amount"]').value = button.dataset.amount;
        paymentForm.querySelector('input[name="notes"]').value = button.dataset.notes;
    });
});
</script>
</body>
</html>
