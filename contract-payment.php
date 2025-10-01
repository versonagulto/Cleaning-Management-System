<?php
session_start();
require 'db.php';

// Enable error reporting for debugging (remove in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$contract_id = intval($_GET['contract_id'] ?? 0);
if ($contract_id <= 0) {
    die("Invalid contract ID");
}

// Get contract info, including customer and service names
$stmt = $pdo->prepare("
    SELECT cb.*, c.name AS customer_name, s.name AS service_name 
    FROM contract_bookings cb 
    JOIN customers c ON cb.customer_id = c.id 
    JOIN services s ON cb.service_id = s.id 
    WHERE cb.id = ?
");
$stmt->execute([$contract_id]);
$contract = $stmt->fetch();

if (!$contract) {
    die("Contract not found");
}

// Use stored total_cost if available, fallback to calculation
$total_cost = isset($contract['total_cost']) ? (float)$contract['total_cost'] : 0;

if ($total_cost <= 0) {
    $visits_per_week = isset($contract['days_of_week']) ? substr_count($contract['days_of_week'], ',') + 1 : 0;
    $hours_per_visit = (float)($contract['hours_per_visit'] ?? 0);
    $rate_per_hour = (float)($contract['rate_per_hour'] ?? 0);
    $total_hours = $visits_per_week * $hours_per_visit * 4;
    $total_cost = $total_hours * $rate_per_hour;
}

// Total paid so far
$stmt = $pdo->prepare("SELECT SUM(amount_paid) as paid FROM contract_payments WHERE contract_id = ?");
$stmt->execute([$contract_id]);
$paid = (float)($stmt->fetch()['paid'] ?? 0);

$remaining = $total_cost - $paid;

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount']);
    $method = $_POST['payment_method'] ?? 'Cash';
    $notes = trim($_POST['notes'] ?? '');

    if ($amount <= 0 || $amount > $remaining) {
        $error = "Invalid payment amount.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO contract_payments (contract_id, amount_paid, payment_method, notes) VALUES (?, ?, ?, ?)");
        $stmt->execute([$contract_id, $amount, $method, $notes]);
        header("Location: contract-details.php?id=$contract_id&msg=Payment recorded");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Contract Payment</title>
  <link rel="icon" type="image/png" href="assets/1.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #181a29; color: #fff; padding: 30px; }
    .form-control, select, textarea { background: #0f3460; color: #fff; border: 1px solid #444; }
    .container { max-width: 600px; }
  </style>
</head>
<body>
<div class="container">
  <h3>Payment for Contract #<?= $contract_id ?></h3>
  <p><strong>Customer:</strong> <?= htmlspecialchars($contract['customer_name']) ?></p>
  <p><strong>Service:</strong> <?= htmlspecialchars($contract['service_name']) ?></p>
  <p><strong>Total Cost:</strong> AED <?= number_format($total_cost, 2) ?></p>
  <p><strong>Paid:</strong> AED <?= number_format($paid, 2) ?></p>
  <p><strong>Remaining:</strong> AED <?= number_format($remaining, 2) ?></p>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="post">
    <div class="form-group">
      <label>Amount (AED)</label>
      <input type="number" step="0.01" name="amount" class="form-control" value="<?= number_format($remaining, 2) ?>" required max="<?= $remaining ?>">
    </div>

    <div class="form-group">
      <label>Payment Method</label>
      <select name="payment_method" class="form-control">
        <option value="Cash">Cash</option>
        <option value="Card">Card</option>
        <option value="Bank Transfer">Bank Transfer</option>
        <option value="Online">Online</option>
      </select>
    </div>

    <div class="form-group">
      <label>Notes</label>
      <textarea name="notes" class="form-control" rows="3"></textarea>
    </div>

    <button type="submit" class="btn btn-success">Submit Payment</button>
    <a href="contract-details.php?id=<?= $contract_id ?>" class="btn btn-secondary">Cancel</a>
  </form>
</div>
</body>
</html>
