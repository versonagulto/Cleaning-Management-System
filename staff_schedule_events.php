<?php
require 'db.php';
header('Content-Type: application/json');

$events = [];

$stmt = $pdo->prepare("
    SELECT ss.id, ss.schedule_date, ss.start_time, ss.end_time,
           st.name AS staff_name,
           ss.booking_id,
           ss.contract_visit_id
    FROM staff_schedule ss
    JOIN staff st ON ss.staff_id = st.id
    ORDER BY ss.schedule_date, ss.start_time
");
$stmt->execute();
$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($schedules as $s) {
    $start = $s['schedule_date'] . 'T' . ($s['start_time'] ?? '09:00:00');
    $end = $s['schedule_date'] . 'T' . ($s['end_time'] ?? '17:00:00');

    $title = "Staff: {$s['staff_name']}";
    
    // Optionally, show if linked to booking or contract visit
    if ($s['booking_id']) {
        $title .= " (Booking #{$s['booking_id']})";
    } elseif ($s['contract_visit_id']) {
        $title .= " (Contract Visit #{$s['contract_visit_id']})";
    }

    $events[] = [
        'id' => 'schedule_' . $s['id'],
        'title' => $title,
        'start' => $start,
        'end' => $end,
        'color' => '#ffc107', // yellow for staff schedule
    ];
}

echo json_encode($events);
