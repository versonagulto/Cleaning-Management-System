<?php
require __DIR__ . '/vendor/autoload.php'; // adjust path if needed

use Dompdf\Dompdf;

function generateInvoicePDF($payment) {
    $dompdf = new Dompdf();

    // Simple HTML for invoice, customize as needed
    $html = '
    <h1>Invoice #' . htmlspecialchars($payment['id']) . '</h1>
    <p><strong>Customer:</strong> ' . htmlspecialchars($payment['customer_name']) . '</p>
    <p><strong>Email:</strong> ' . htmlspecialchars($payment['customer_email']) . '</p>
    <p><strong>Service:</strong> ' . htmlspecialchars($payment['service_name']) . '</p>
    <p><strong>Booking Date:</strong> ' . htmlspecialchars($payment['booking_date']) . '</p>
    <p><strong>Amount Paid:</strong> AED ' . number_format($payment['amount'], 2) . '</p>
    <p><strong>Payment Date:</strong> ' . htmlspecialchars($payment['payment_date']) . '</p>
    <p><strong>Payment Method:</strong> ' . htmlspecialchars($payment['payment_method']) . '</p>
    <p><strong>Status:</strong> ' . htmlspecialchars(ucfirst($payment['status'])) . '</p>
    <p><strong>Notes:</strong> ' . nl2br(htmlspecialchars($payment['notes'])) . '</p>
    ';

    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    return $dompdf->output();
}
