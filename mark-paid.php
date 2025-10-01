<?php
require 'db.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$bookingId = isset($_POST['booking_id']) && is_numeric($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
if ($bookingId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
    exit;
}

// Check if booking exists and not already paid
$stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? LIMIT 1");
$stmt->execute([$bookingId]);
$booking = $stmt->fetch();

if (!$booking) {
    echo json_encode(['success' => false, 'message' => 'Booking not found']);
    exit;
}

if ($booking['is_paid']) {
    echo json_encode(['success' => false, 'message' => 'Booking already paid']);
    exit;
}

// Get service price
$serviceStmt = $pdo->prepare("SELECT price FROM services WHERE id = ?");
$serviceStmt->execute([$booking['service_id']]);
$service = $serviceStmt->fetch();

if (!$service) {
    echo json_encode(['success' => false, 'message' => 'Service not found']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Insert payment record
    $paymentStmt = $pdo->prepare("INSERT INTO payments (booking_id, amount, payment_date, payment_method, status) VALUES (?, ?, NOW(), ?, 'paid')");
    $paymentStmt->execute([$bookingId, $service['price'], 'Manual']);

    // Update booking as paid and completed
    $updateStmt = $pdo->prepare("UPDATE bookings SET is_paid = 1, status = 'completed', completed_at = NOW() WHERE id = ?");
    $updateStmt->execute([$bookingId]);

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Booking marked as paid']);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
