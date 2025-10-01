<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) die("Invalid Customer ID");

$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$id]);
$customer = $stmt->fetch();

if (!$customer) {
    die("Customer not found.");
}

// Get bookings with service names
$bookingStmt = $pdo->prepare("SELECT b.*, s.name AS service_name FROM bookings b JOIN services s ON b.service_id = s.id WHERE b.customer_id = ?");
$bookingStmt->execute([$id]);
$bookings = $bookingStmt->fetchAll();

// Get stats: total bookings
$totalBookingsStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ?");
$totalBookingsStmt->execute([$id]);
$totalBookings = $totalBookingsStmt->fetchColumn();

// Get stats: total payments sum
$totalPaymentsStmt = $pdo->prepare("
    SELECT IFNULL(SUM(p.amount),0) 
    FROM payments p
    JOIN bookings b ON p.booking_id = b.id
    WHERE b.customer_id = ?
");
$totalPaymentsStmt->execute([$id]);
$totalPayments = $totalPaymentsStmt->fetchColumn();
?>

<!DOCTYPE html>
<html>
<head>
  <title><?= htmlspecialchars($customer['name']) ?> - Profile</title>
  <link rel="icon" type="image/png" href="assets/1.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background-color: #1a1a2e; color: white; padding: 20px; }
    .card { background-color: #0f3460; border: none; margin-bottom: 20px; }
    .card-body { color: white; }
  </style>
</head>
<body>
  <div class="container">
    <h2><?= htmlspecialchars($customer['name']) ?> <small class="text-muted">Customer Profile</small></h2>
    
    <div class="card">
      <div class="card-body">
        <p><strong>Email:</strong> <?= htmlspecialchars($customer['email']) ?></p>
        <p><strong>Phone:</strong> <?= htmlspecialchars($customer['phone']) ?></p>
        <p><strong>Address:</strong> <?= nl2br(htmlspecialchars($customer['address'])) ?></p>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <h4>Stats Summary</h4>
        <p><strong>Total Bookings:</strong> <?= $totalBookings ?></p>
        <p><strong>Total Payments Made:</strong> AED <?= number_format($totalPayments, 2) ?></p>

        <!-- Export PDF Button -->
        <form method="get" action="export_customer_pdf.php" target="_blank" class="mt-3">
          <input type="hidden" name="id" value="<?= $id ?>" />
          <button type="submit" class="btn btn-success">Export Profile & Stats PDF</button>
        </form>
      </div>
    </div>

    <h4>Bookings</h4>
    <?php if (count($bookings) > 0): ?>
    <table class="table table-dark">
      <thead><tr><th>#</th><th>Service</th><th>Date</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($bookings as $b): ?>
        <tr>
          <td><?= $b['id'] ?></td>
          <td><?= htmlspecialchars($b['service_name']) ?></td>
          <td><?= htmlspecialchars($b['booking_date']) ?></td>
          <td><?= htmlspecialchars($b['status']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>
    <p>No bookings found for this customer.</p>
    <?php endif; ?>

    <a href="customers.php" class="btn btn-secondary mt-3">← Back to Customers</a>
  </div>
</body>
</html>
