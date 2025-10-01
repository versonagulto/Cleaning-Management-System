<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = intval($_POST['customer_id'] ?? 0);
    $service_id = intval($_POST['service_id'] ?? 0);
    $booking_date = $_POST['booking_date'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $staff_ids = $_POST['staff_ids'] ?? [];
    $status = 'upcoming';
    $is_paid = 0;

    if ($customer_id && $service_id && $booking_date && $start_time && $end_time) {
        $stmt = $pdo->prepare("INSERT INTO bookings (customer_id, service_id, booking_date, start_time, end_time, location, status, is_paid) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$customer_id, $service_id, $booking_date, $start_time, $end_time, $location, $status, $is_paid]);
        $booking_id = $pdo->lastInsertId();

        if (is_array($staff_ids) && $booking_id) {
            $insertStaff = $pdo->prepare("INSERT INTO staff_schedule (booking_id, staff_id) VALUES (?, ?)");
            foreach ($staff_ids as $staff_id) {
                $insertStaff->execute([$booking_id, intval($staff_id)]);
            }
        }

        header('Location: bookings.php?msg=' . urlencode('Booking added successfully.'));
        exit();
    } else {
        header('Location: bookings.php?msg=' . urlencode('Please fill in all required fields.'));
        exit();
    }
} else {
    header('Location: bookings.php');
    exit();
}
