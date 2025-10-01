<?php
require 'db.php';
header('Content-Type: application/json');

$events = [];

// Fetch regular bookings (upcoming & ongoing)
$stmt = $pdo->prepare("
    SELECT b.id, c.name AS customer_name, s.name AS service_name, b.booking_date, b.start_time, b.end_time, st.name AS staff_name
    FROM bookings b
    JOIN customers c ON b.customer_id = c.id
    JOIN services s ON b.service_id = s.id
    LEFT JOIN staff st ON b.assigned_staff_id = st.id
    WHERE b.status IN ('upcoming', 'ongoing')
");
$stmt->execute();
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($bookings as $b) {
    $start = $b['booking_date'] . 'T' . ($b['start_time'] ?? '09:00:00');
    $end = $b['booking_date'] . 'T' . ($b['end_time'] ?? '10:00:00');
    $title = "Booking: {$b['service_name']} ({$b['customer_name']})";
    if ($b['staff_name']) $title .= " - Staff: {$b['staff_name']}";
    $events[] = [
        'id' => 'booking_'.$b['id'],
        'title' => $title,
        'start' => $start,
        'end' => $end,
        'color' => '#007bff',  // blue
    ];
}

// Fetch contract visits
$stmt = $pdo->prepare("
    SELECT cv.id, cb.customer_id, cv.visit_date, cv.start_time, cv.end_time, st.name AS staff_name
    FROM contract_visits cv
    JOIN contract_bookings cb ON cv.contract_id = cb.id
    LEFT JOIN contract_staff cst ON cb.id = cst.contract_id
    LEFT JOIN staff st ON cst.staff_id = st.id
    WHERE cv.status = 'pending'
");
$stmt->execute();
$contractVisits = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($contractVisits as $cv) {
    $start = $cv['visit_date'] . 'T' . ($cv['start_time'] ?? '09:00:00');
    $end = $cv['visit_date'] . 'T' . ($cv['end_time'] ?? '10:00:00');
    $title = "Contract Visit";
    if ($cv['staff_name']) $title .= " - Staff: {$cv['staff_name']}";
    $events[] = [
        'id' => 'contract_visit_'.$cv['id'],
        'title' => $title,
        'start' => $start,
        'end' => $end,
        'color' => '#28a745',  // green
    ];
}

// Fetch leaves
$stmt = $pdo->prepare("
    SELECT el.id, e.name AS employee_name, lt.name AS leave_type, el.start_date, el.end_date
    FROM employee_leaves el
    JOIN employees e ON el.employee_id = e.id
    JOIN leave_types lt ON el.leave_type_id = lt.id
    WHERE el.status = 'Approved'
");
$stmt->execute();
$leaves = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($leaves as $l) {
    $events[] = [
        'id' => 'leave_'.$l['id'],
        'title' => "Leave: {$l['employee_name']} ({$l['leave_type']})",
        'start' => $l['start_date'],
        'end' => date('Y-m-d', strtotime($l['end_date'].' +1 day')), // FullCalendar end date is exclusive
        'color' => '#dc3545',  // red
        'allDay' => true,
    ];
}

echo json_encode($events);
