<?php
session_start();
require 'db.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emp_code = trim($_POST['emp_code'] ?? '');

    $stmt = $pdo->prepare("SELECT id, name FROM employees WHERE emp_code = ?");
    $stmt->execute([$emp_code]);
    $employee = $stmt->fetch();

    if ($employee) {
        $employee_id = $employee['id'];
        $today = date('Y-m-d');

        $stmt = $pdo->prepare("SELECT * FROM attendance_logs WHERE employee_id = ? AND date = ?");
        $stmt->execute([$employee_id, $today]);
        $attendance = $stmt->fetch();

        if (!$attendance) {
            // First clock-in
            $stmt = $pdo->prepare("INSERT INTO attendance_logs (employee_id, date, time_in, status) VALUES (?, ?, ?, ?)");
            $stmt->execute([$employee_id, $today, date('H:i:s'), 'Present']);
            $message = "✅ Welcome, " . htmlspecialchars($employee['name']) . "! You have clocked in.";
        } else if ($attendance['time_out'] === null) {
            // Clock-out
            $time_in = strtotime($attendance['time_in']);
            $time_out = time();
            $total_hours = round(($time_out - $time_in) / 3600, 2);

            $stmt = $pdo->prepare("UPDATE attendance_logs SET time_out = ?, total_hours = ? WHERE id = ?");
            $stmt->execute([date('H:i:s'), $total_hours, $attendance['id']]);
            $message = "✅ Goodbye, " . htmlspecialchars($employee['name']) . "! You have clocked out. Total hours: {$total_hours}";
        } else {
            $message = "⚠️ Already clocked in and out today.";
        }
    } else {
        $message = "❌ Invalid employee code.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Attendance | HRM</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: #f0f2f5; }
.card { max-width: 500px; margin: 80px auto; padding: 30px; border-radius: 1rem; box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
</style>
</head>
<body>

<div class="card">
    <h3 class="text-center text-primary mb-4">Employee Attendance</h3>
    <?php if ($message): ?>
        <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <form method="POST">
        <div class="mb-3">
            <label>Employee Code</label>
            <input type="text" name="emp_code" class="form-control" placeholder="Enter your employee code" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Submit</button>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
