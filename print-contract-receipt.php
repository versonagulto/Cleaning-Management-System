<?php
require 'db.php';
$id = intval($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
  SELECT cp.*, cb.id AS contract_id, cb.customer_id, c.name AS customer_name, s.name AS service_name
  FROM contract_payments cp
  JOIN contract_bookings cb ON cp.contract_id = cb.id
  JOIN customers c ON cb.customer_id = c.id
  JOIN services s ON cb.service_id = s.id
  WHERE cp.id = ?
");
$stmt->execute([$id]);
$receipt = $stmt->fetch();

if (!$receipt) {
  die('Receipt not found.');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Receipt #<?= $receipt['id'] ?></title>
  <style>
    body { font-family: Arial, sans-serif; padding: 40px; background: #fff; color: #000; }
    .receipt { max-width: 600px; margin: auto; border: 1px solid #ddd; padding: 20px; }
    h2 { margin-top: 0; }
    .text-right { text-align: right; }
    .btn-print { margin-top: 20px; }
  </style>
</head>
<body>
<div class="receipt">
  <h2>Payment Receipt</h2>
  <p><strong>Receipt ID:</strong> <?= $receipt['id'] ?></p>
  <p><strong>Date:</strong> <?= date('Y-m-d H:i', strtotime($receipt['payment_date'])) ?></p>
  <p><strong>Customer:</strong> <?= htmlspecialchars($receipt['customer_name']) ?></p>
  <p><strong>Service:</strong> <?= htmlspecialchars($receipt['service_name']) ?></p>
  <p><strong>Contract ID:</strong> <?= $receipt['contract_id'] ?></p>
  <hr>
  <h4 class="text-right">Amount: AED <?= number_format($receipt['amount_paid'], 2) ?></h4>
  <p><strong>Method:</strong> <?= htmlspecialchars($receipt['payment_method']) ?></p>
  <p><strong>Notes:</strong><br><?= nl2br(htmlspecialchars($receipt['notes'])) ?></p>

  <p class="text-right">Signature: ________________________</p>

  <button onclick="window.print()" class="btn-print">Print Receipt</button>
</div>
</body>
</html>
