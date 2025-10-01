<?php
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Fetch bookings with relevant data
$stmt = $pdo->query("SELECT b.id, c.name AS customer_name, b.service, b.booking_date, b.status FROM bookings b JOIN customers c ON b.customer_id = c.id");
$bookings = $stmt->fetchAll();

$events = [];
foreach ($bookings as $b) {
    $color = '#2196f3'; // default upcoming
    if ($b['status'] === 'completed') $color = '#4caf50';
    elseif ($b['status'] === 'cancelled') $color = '#f44336';
    elseif ($b['status'] === 'ongoing') $color = '#ff9800';

    $events[] = [
        'title' => $b['customer_name'] . " - " . $b['service'],
        'start' => $b['booking_date'],
        'color' => $color,
        'url' => "bookings.php?action=view&id=" . $b['id'], // optional details page
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Calendar View - Cleaning Dashboard</title>
<link rel="icon" type="image/png" href="assets/1.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>
<style>
  body { background-color: #1a1a2e; color: white; }
  .sidebar {
    height: 100vh; width: 220px; position: fixed; top: 0; left: 0;
    background-color: #0f3460; padding-top: 20px;
  }
  .sidebar a {
    padding: 10px 15px; display: block; color: white; text-decoration: none; font-weight: 600;
  }
  .sidebar a:hover, .sidebar a.active {
    background-color: #53354a; color: white; text-decoration: none;
  }
  .content { margin-left: 230px; padding: 20px; }
  #calendar {
    max-width: 900px;
    margin: 0 auto;
    background: #0f3460;
    border-radius: 8px;
    padding: 15px;
  }
</style>
</head>
<body>
<div class="sidebar">
  <h3 class="text-center mb-4">Cleaning Co.</h3>
  <a href="index.php">Dashboard</a>
  <a href="customers.php">Customers</a>
  <a href="bookings.php">Bookings</a>
  <a href="staff.php">Staff</a>
  <a href="services.php">Services</a>
  <a href="reports.php">Reports</a>
  <a href="calendar.php" class="active">Calendar</a>
  <a href="settings.php">Settings</a>
  <a href="logout.php">Logout</a>
</div>

<div class="content">
  <h2>Calendar View</h2>
  <div id='calendar'></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var calendarEl = document.getElementById('calendar');
  var calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: 'dayGridMonth',
    themeSystem: 'bootstrap',
    events: <?= json_encode($events) ?>,
    eventClick: function(info) {
      if (info.event.url) {
        window.open(info.event.url, '_blank');
        info.jsEvent.preventDefault();
      }
    }
  });
  calendar.render();
});
</script>

</body>
</html>
