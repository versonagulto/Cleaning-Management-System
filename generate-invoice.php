<?php
session_start();
require 'db.php';

// Check user logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (!isset($_GET['id'])) {
    die("No payment ID provided.");
}

$payment_id = intval($_GET['id']);

// Load TCPDF library
require_once('tcpdf_min/tcpdf.php'); // Adjust path if needed

// Fetch payment, booking, customer, service info
$stmt = $pdo->prepare("SELECT p.*, b.booking_date, c.name AS customer_name, c.email AS customer_email, s.name AS service_name, s.price AS service_price
                       FROM payments p
                       JOIN bookings b ON p.booking_id = b.id
                       JOIN customers c ON b.customer_id = c.id
                       JOIN services s ON b.service_id = s.id
                       WHERE p.id = ?");
$stmt->execute([$payment_id]);
$payment = $stmt->fetch();

if (!$payment) {
    die("Payment record not found.");
}

// Create new PDF document
$pdf = new TCPDF();
$pdf->SetCreator('Cleaning Co.');
$pdf->SetAuthor('Cleaning Co.');
$pdf->SetTitle('Invoice #' . $payment['id']);
$pdf->SetMargins(15, 20, 15);
$pdf->AddPage();

// Business info (replace with your company info)
$companyName = "Cleaning Co.";
$companyAddress = "123 Clean Street, Dubai, UAE";
$companyPhone = "+971 50 123 4567";
$companyEmail = "info@cleaningco.ae";

// Invoice header
$html = '
<h1>Invoice #' . $payment['id'] . '</h1>
<p><strong>Date:</strong> ' . htmlspecialchars($payment['payment_date']) . '</p>

<h3>Bill To:</h3>
<p>' . htmlspecialchars($payment['customer_name']) . '<br />
Email: ' . htmlspecialchars($payment['customer_email']) . '</p>

<h3>Service Details:</h3>
<table border="1" cellpadding="5">
    <thead>
        <tr style="background-color:#e94560;color:#fff;">
            <th>Service</th>
            <th>Booking Date</th>
            <th>Price (AED)</th>
            <th>Amount Paid (AED)</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>' . htmlspecialchars($payment['service_name']) . '</td>
            <td>' . htmlspecialchars($payment['booking_date']) . '</td>
            <td>' . number_format($payment['service_price'], 2) . '</td>
            <td>' . number_format($payment['amount'], 2) . '</td>
            <td>' . ucfirst(htmlspecialchars($payment['status'])) . '</td>
        </tr>
    </tbody>
</table>

<p><strong>Payment Method:</strong> ' . htmlspecialchars($payment['payment_method']) . '</p>
<p><strong>Notes:</strong> ' . nl2br(htmlspecialchars($payment['notes'])) . '</p>

<p>Thank you for your business!</p>

<hr>
<p>' . $companyName . '<br />' . $companyAddress . '<br />Phone: ' . $companyPhone . '<br />Email: ' . $companyEmail . '</p>
';

// Output the HTML content
$pdf->writeHTML($html, true, false, true, false, '');

// Close and output PDF (send to browser)
$pdf->Output('invoice_' . $payment['id'] . '.pdf', 'I');
