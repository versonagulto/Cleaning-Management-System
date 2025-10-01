<?php
require 'db.php';

// Fetch pending payments older than 3 days
$stmt = $pdo->prepare("
  SELECT p.id, p.payment_date, p.amount, c.name, c.email, b.service
  FROM payments p
  JOIN bookings b ON p.booking_id = b.id
  JOIN customers c ON b.customer_id = c.id
  WHERE p.status = 'pending' AND p.payment_date <= DATE_SUB(CURDATE(), INTERVAL 3 DAY)
");
$stmt->execute();
$pendingPayments = $stmt->fetchAll();

foreach ($pendingPayments as $payment) {
    $to = $payment['email'];
    $subject = "Payment Reminder - Invoice #{$payment['id']}";
    $message = "Dear {$payment['name']},

This is a friendly reminder that your payment for the service \"{$payment['service']}\" 
(amount AED {$payment['amount']}) dated {$payment['payment_date']} is still pending.

Please make your payment at your earliest convenience.

Thank you for choosing Cleaning Co.

Best regards,
Cleaning Company";

    $headers = "From: no-reply@cleaningco.com\r\n";
    $headers .= "Reply-To: support@cleaningco.com\r\n";

    if (filter_var($to, FILTER_VALIDATE_EMAIL)) {
        mail($to, $subject, $message, $headers);
    }
}

echo "Reminders sent for " . count($pendingPayments) . " pending payments.";
