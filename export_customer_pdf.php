<?php
session_start();
require 'db.php';

// Make sure user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (!isset($_GET['id'])) {
    die('Customer ID not provided.');
}

$id = intval($_GET['id']);
if ($id <= 0) die('Invalid customer ID.');

require_once('tcpdf_min/tcpdf.php'); // Adjust path as needed

// Fetch customer info
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$id]);
$customer = $stmt->fetch();
if (!$customer) die('Customer not found.');

// Fetch bookings with service names
$bookingStmt = $pdo->prepare("SELECT b.*, s.name AS service_name FROM bookings b JOIN services s ON b.service_id = s.id WHERE b.customer_id = ?");
$bookingStmt->execute([$id]);
$bookings = $bookingStmt->fetchAll();

// Fetch stats
$totalBookingsStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ?");
$totalBookingsStmt->execute([$id]);
$totalBookings = $totalBookingsStmt->fetchColumn();

$totalPaymentsStmt = $pdo->prepare("
    SELECT IFNULL(SUM(p.amount),0) 
    FROM payments p
    JOIN bookings b ON p.booking_id = b.id
    WHERE b.customer_id = ?
");
$totalPaymentsStmt->execute([$id]);
$totalPayments = $totalPaymentsStmt->fetchColumn();

// Create PDF
$pdf = new TCPDF();
$pdf->SetCreator('Cleaning Co.');
$pdf->SetAuthor('Cleaning Co.');
$pdf->SetTitle('Customer Profile - ' . $customer['name']);
$pdf->SetMargins(15, 20, 15);
$pdf->AddPage();

$html = '<h1>Customer Profile</h1>';
$html .= '<h2>' . htmlspecialchars($customer['name']) . '</h2>';
$html .= '<p><strong>Email:</strong> ' . htmlspecialchars($customer['email']) . '</p>';
$html .= '<p><strong>Phone:</strong> ' . htmlspecialchars($customer['phone']) . '</p>';
$html .= '<p><strong>Address:</strong><br />' . nl2br(htmlspecialchars($customer['address'])) . '</p>';

$html .= '<h3>Stats Summary</h3>';
$html .= '<p><strong>Total Bookings:</strong> ' . $totalBookings . '</p>';
$html .= '<p><strong>Total Payments Made:</strong> AED ' . number_format($totalPayments, 2) . '</p>';

$html .= '<h3>Bookings</h3>';

if (count($bookings) > 0) {
    $html .= '<table border="1" cellpadding="5">
    <thead style="background-color:#e94560; color:#fff;">
      <tr>
        <th>ID</th><th>Service</th><th>Date</th><th>Status</th>
      </tr>
    </thead>
    <tbody>';
    foreach ($bookings as $b) {
        $html .= '<tr>
          <td>' . $b['id'] . '</td>
          <td>' . htmlspecialchars($b['service_name']) . '</td>
          <td>' . htmlspecialchars($b['booking_date']) . '</td>
          <td>' . htmlspecialchars($b['status']) . '</td>
        </tr>';
    }
    $html .= '</tbody></table>';
} else {
    $html .= '<p>No bookings found.</p>';
}

$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Output('customer_profile_' . $customer['id'] . '.pdf', 'I');
