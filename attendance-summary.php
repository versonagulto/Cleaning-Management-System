=<?php
require 'db.php';

$total = $pdo->query("SELECT COUNT(*) FROM attendance_logs")->fetchColumn();
$present = $pdo->query("SELECT COUNT(*) FROM attendance_logs WHERE status = 'Present'")->fetchColumn();
$late = $pdo->query("SELECT COUNT(*) FROM attendance_logs WHERE status = 'Late'")->fetchColumn();
$leave = $pdo->query("SELECT COUNT(*) FROM attendance_logs WHERE status = 'On Leave'")->fetchColumn();
$absent = $pdo->query("SELECT COUNT(*) FROM attendance_logs WHERE status = 'Absent'")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Attendance Summary | HRM</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
.card { border-radius: 1rem; box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
</style>
</head>
<body>

<div class="container mt-5">
    <h2 class="text-primary mb-4">Attendance Summary</h2>
    <div class="row g-4">
        <div class="col-md-2">
            <div class="card text-center p-3 bg-primary text-white">
                <h5>Total</h5>
                <h2><?= $total ?></h2>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center p-3 bg-success text-white">
                <h5>Present</h5>
                <h2><?= $present ?></h2>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center p-3 bg-warning text-dark">
                <h5>Late</h5>
                <h2><?= $late ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center p-3 bg-info text-white">
                <h5>On Leave</h5>
                <h2><?= $leave ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center p-3 bg-danger text-white">
                <h5>Absent</h5>
                <h2><?= $absent ?></h2>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
