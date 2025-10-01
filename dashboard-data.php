<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$currentYear = date('Y');
$today = date('Y-m-d');

// Total bookings count
$totalBookings = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();

// Completed bookings count
$completedBookingsStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE status = ?");
$completedBookingsStmt->execute(['completed']);
$completedBookings = $completedBookingsStmt->fetchColumn();

// Pending bookings count
$pendingBookingsStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE status = ?");
$pendingBookingsStmt->execute(['upcoming']);
$pendingBookings = $pendingBookingsStmt->fetchColumn();

// Monthly bookings count
$monthlyBookingsStmt = $pdo->prepare("
    SELECT MONTH(booking_date) AS month, COUNT(*) AS count 
    FROM bookings 
    WHERE YEAR(booking_date) = ? 
    GROUP BY MONTH(booking_date)
    ORDER BY month
");
$monthlyBookingsStmt->execute([$currentYear]);
$monthlyBookingsData = $monthlyBookingsStmt->fetchAll(PDO::FETCH_ASSOC);

$monthsBooking = array_fill(1, 12, 0);
foreach ($monthlyBookingsData as $row) {
    $monthsBooking[(int)$row['month']] = (int)$row['count'];
}

// Monthly revenue (sum of completed bookings)
$monthlyRevenueStmt = $pdo->prepare("
    SELECT MONTH(b.booking_date) AS month, IFNULL(SUM(s.price), 0) AS revenue 
    FROM bookings b
    JOIN services s ON b.service_id = s.id
    WHERE YEAR(b.booking_date) = ? AND b.status = 'completed'
    GROUP BY MONTH(b.booking_date)
    ORDER BY month
");
$monthlyRevenueStmt->execute([$currentYear]);
$monthlyRevenueData = $monthlyRevenueStmt->fetchAll(PDO::FETCH_ASSOC);

$monthsRevenue = array_fill(1, 12, 0.0);
foreach ($monthlyRevenueData as $row) {
    $monthsRevenue[(int)$row['month']] = (float)$row['revenue'];
}

// Output JSON
echo json_encode([
    'totalBookings' => (int)$totalBookings,
    'completedBookings' => (int)$completedBookings,
    'pendingBookings' => (int)$pendingBookings,
    'monthsBooking' => array_values($monthsBooking),
    'monthsRevenue' => array_values($monthsRevenue),
]);
