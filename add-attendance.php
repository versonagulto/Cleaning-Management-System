<?php
session_start();
require 'db.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$message = "";

// Fetch employees
$stmt = $pdo->query("SELECT id, name, emp_code FROM employees ORDER BY name ASC");
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id = $_POST['employee_id'];
    $date = $_POST['date'];
    $time_in = $_POST['time_in'];
    $time_out = $_POST['time_out'];
    $status = $_POST['status'];

    // Calculate total hours
    $in = strtotime($time_in);
    $out = strtotime($time_out);
    $total_hours = round(($out - $in) / 3600, 2);

    $stmt = $pdo->prepare("INSERT INTO attendance_logs (employee_id, date, time_in, time_out, total_hours, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$employee_id, $date, $time_in, $time_out, $total_hours, $status]);

    $message = "✅ Attendance added successfully.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Attendance Manually | HRM</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: #f0f2f5; }
.container { max-width: 600px; margin-top: 50px; }
</style>
</head>
<body>

<div class="container">
    <div class="card p-4 shadow-sm">
        <h3 class="text-primary mb-3">Add Attendance Manually</h3>

        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label>Employee</label>
                <select name="employee_id" class="form-select" required>
                    <option value="">Select Employee</option>
                    <?php foreach ($employees as $emp): ?>
                        <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['name']) ?> (<?= htmlspecialchars($emp['emp_code']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label>Date</label>
                <input type="date" name="date" class="form-control" required>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label>Time In</label>
                    <input type="time" name="time_in" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Time Out</label>
                    <input type="time" name="time_out" class="form-control" required>
                </div>
            </div>
            <div class="mb-3">
                <label>Status</label>
                <select name="status" class="form-select" required>
                    <option value="Present">Present</option>
                    <option value="Late">Late</option>
                    <option value="On Leave">On Leave</option>
                    <option value="Absent">Absent</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary w-100">Add Attendance</button>
            <a href="attendance-logs.php" class="btn btn-secondary w-100 mt-2">← Back to Attendance Logs</a>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
