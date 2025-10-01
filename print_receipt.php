<?php
require 'db.php';

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    die("Invalid payment ID.");
}

// Query payment info from contract_payments and contract_bookings
$stmt = $pdo->prepare("
    SELECT cp.id, cp.contract_id, cp.payment_date, cp.amount_paid AS amount, cp.notes,
           cb.id AS contract_id, cb.customer_id,
           c.name AS customer_name, c.email AS customer_email,
           s.name AS service_name
    FROM contract_payments cp
    JOIN contract_bookings cb ON cp.contract_id = cb.id
    JOIN customers c ON cb.customer_id = c.id
    JOIN services s ON cb.service_id = s.id
    WHERE cp.id = ?
");
$stmt->execute([$id]);
$payment = $stmt->fetch();

if (!$payment) {
    die("Payment not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Print Receipt - Payment #<?= htmlspecialchars($payment['id']) ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding: 20px; color: #111; background: #fff; }
        .receipt-box { max-width: 500px; margin: auto; padding: 30px; border: 1px solid #eee; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        .logo { text-align: center; margin-bottom: 10px; }
        .logo img { max-width: 120px; }
        h2 { text-align: center; color: #ffcb74; margin-bottom: 5px; }
        h4 { text-align: center; color: #555; margin-top: 0; }
        .company-info { text-align: center; font-size: 14px; color: #555; margin-top: 5px; }
        table { width: 100%; margin-top: 20px; }
        th, td { text-align: left; padding: 5px; }
        th { width: 40%; }
        .amount { font-size: 20px; font-weight: bold; margin-top: 20px; }
        .thankyou { text-align: center; margin-top: 30px; font-style: italic; color: #888; }
        .signature { margin-top: 50px; text-align: right; }
        .signature p { margin-bottom: 60px; }
        .signature-line { display: inline-block; border-top: 1px solid #333; width: 180px; margin-top: 5px; }
        @media print {
            #printBtn { display: none; }
        }
        #printBtn {
            display: block;
            margin: 0 auto 20px auto;
            padding: 10px 20px;
            font-weight: 600;
            background-color: #ffcb74;
            border: none;
            cursor: pointer;
            border-radius: 4px;
            color: #111;
        }
        #printBtn:hover {
            background-color: #b38600;
            color: white;
        }
    </style>
</head>
<body>

<div class="receipt-box">
    <div class="logo">
        <img src="assets/logo.png" alt="Company Logo" />
    </div>
    <h2>Al Thabitah Cleaning Services and Building Maintenance LLC</h2>
    <div class="company-info">
        Ajman Al Rashidiya 2<br>
        Phone: +971 52 822 4750 | Email: althabitah.ajman@gmail.com
    </div>
    <h4>Payment Receipt</h4>

    <table>
        <tr><th>Contract ID:</th><td><?= htmlspecialchars($payment['contract_id']) ?></td></tr>
        <tr><th>Customer:</th><td><?= htmlspecialchars($payment['customer_name']) ?> (<?= htmlspecialchars($payment['customer_email']) ?>)</td></tr>
        <tr><th>Service:</th><td><?= htmlspecialchars($payment['service_name']) ?></td></tr>
        <tr><th>Date:</th><td><?= htmlspecialchars($payment['payment_date']) ?></td></tr>
        <tr><th>Notes:</th><td><?= htmlspecialchars($payment['notes'] ?: '-') ?></td></tr>
    </table>

    <p class="amount">Amount Paid: AED <?= number_format($payment['amount'], 2) ?></p>
    <p class="thankyou">Thank you for your payment!</p>

    <div class="signature">
        <p>Authorized Signature</p>
        <div class="signature-line"></div>
    </div>
</div>

<button id="printBtn" onclick="window.print()">Print Receipt</button>

</body>
</html>
