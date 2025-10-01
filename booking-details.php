<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['error' => 'Invalid booking ID']);
    exit;
}

// Fetch booking details with joins
$stmt = $pdo->prepare("
    SELECT b.*, c.name AS customer_name, s.name AS service_name, s.price AS service_price
    FROM bookings b
    JOIN customers c ON b.customer_id = c.id
    JOIN services s ON b.service_id = s.id
    WHERE b.id = ?
");
$stmt->execute([$id]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    echo json_encode(['error' => 'Booking not found']);
    exit;
}

// Fetch assigned staff
$staffStmt = $pdo->prepare("
    SELECT st.name FROM staff_schedule ss
    JOIN staff st ON ss.staff_id = st.id
    WHERE ss.booking_id = ?
");
$staffStmt->execute([$id]);
$assignedStaff = $staffStmt->fetchAll(PDO::FETCH_COLUMN);

echo json_encode([
    'id' => $booking['id'],
    'customer_name' => $booking['customer_name'],
    'service_name' => $booking['service_name'],
    'service_price' => $booking['service_price'],
    'booking_date' => $booking['booking_date'],
    'start_time' => $booking['start_time'],
    'end_time' => $booking['end_time'],
    'location' => $booking['location'],
    'status' => $booking['status'],
    'is_paid' => (bool)$booking['is_paid'],
    'assigned_staff' => $assignedStaff,
]);
