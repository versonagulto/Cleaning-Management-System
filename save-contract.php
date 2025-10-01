<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = $_POST['customer_id'] ?? null;
    $service_id = $_POST['service_id'] ?? null;
    $rate_per_hour = $_POST['rate_per_hour'] ?? null;
    $start_date = $_POST['start_date'] ?? null;
    $end_date = $_POST['end_date'] ?? null;
    $days_of_week = $_POST['days_of_week'] ?? [];
    $hours_per_visit = $_POST['hours_per_visit'] ?? null;
    $total_visits = $_POST['total_visits'] ?? null;
    $total_cost = $_POST['total_cost'] ?? null;
    $assigned_staff = $_POST['assigned_staff'] ?? []; // New

    if (
        !$customer_id || !$service_id || !$rate_per_hour || !$start_date || !$end_date ||
        empty($days_of_week) || !$hours_per_visit || !$total_visits || !$total_cost || empty($assigned_staff)
    ) {
        die('Please fill in all required fields including staff.');
    }

    $days_str = implode(',', $days_of_week);

    // Insert the contract booking
    $stmt = $pdo->prepare("INSERT INTO contract_bookings 
        (customer_id, service_id, rate_per_hour, start_date, end_date, days_of_week, hours_per_visit, total_visits, remaining_visits, total_cost, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
    $stmt->execute([
        $customer_id,
        $service_id,
        $rate_per_hour,
        $start_date,
        $end_date,
        $days_str,
        $hours_per_visit,
        $total_visits,
        $total_visits,
        $total_cost
    ]);

    $contract_id = $pdo->lastInsertId();

    // ✅ Insert assigned staff into contract_staff table
    $insertStaff = $pdo->prepare("INSERT INTO contract_staff (contract_id, staff_id) VALUES (?, ?)");
    foreach ($assigned_staff as $staff_id) {
        $insertStaff->execute([$contract_id, $staff_id]);
    }

    // ✅ Insert contract_visits
    $days_map = ['Sun' => 0, 'Mon' => 1, 'Tue' => 2, 'Wed' => 3, 'Thu' => 4, 'Fri' => 5, 'Sat' => 6];
    $selectedDaysNums = [];
    foreach ($days_of_week as $day) {
        if (isset($days_map[$day])) {
            $selectedDaysNums[] = $days_map[$day];
        }
    }

    $periodStart = new DateTime($start_date);
    $periodEnd = new DateTime($end_date);
    $periodEnd->modify('+1 day');

    $interval = new DateInterval('P1D');
    $period = new DatePeriod($periodStart, $interval, $periodEnd);

    $insertVisit = $pdo->prepare("INSERT INTO contract_visits (contract_id, visit_date) VALUES (?, ?)");

    foreach ($period as $date) {
        if (in_array((int)$date->format('w'), $selectedDaysNums)) {
            $insertVisit->execute([$contract_id, $date->format('Y-m-d')]);
        }
    }

    header('Location: contracts-list.php?msg=Contract+created+successfully');
    exit;
}
?>
