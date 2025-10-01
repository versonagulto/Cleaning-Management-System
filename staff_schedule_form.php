<?php
session_start();
require 'db.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$id = intval($_GET['id'] ?? 0);
$staff_id = '';
$schedule_date = '';
$start_time = '';
$end_time = '';
$error = '';

// Fetch staff list for dropdown
$staffList = $pdo->query("SELECT id, name FROM staff ORDER BY name ASC")->fetchAll();

// If editing, fetch existing schedule
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM staff_schedule WHERE id = ?");
    $stmt->execute([$id]);
    $schedule = $stmt->fetch();
    if (!$schedule) {
        die("Schedule not found");
    }
    $staff_id = $schedule['staff_id'];
    $schedule_date = $schedule['schedule_date'];
    $start_time = $schedule['start_time'];
    $end_time = $schedule['end_time'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $staff_id = intval($_POST['staff_id']);
    $schedule_date = $_POST['schedule_date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];

    if ($staff_id <= 0 || !$schedule_date || !$start_time || !$end_time) {
        $error = "All fields are required.";
    } elseif ($end_time <= $start_time) {
        $error = "End time must be after start time.";
    }

    if (!$error) {
        if ($id > 0) {
            // Update
            $stmt = $pdo->prepare("UPDATE staff_schedule SET staff_id = ?, schedule_date = ?, start_time = ?, end_time = ? WHERE id = ?");
            $stmt->execute([$staff_id, $schedule_date, $start_time, $end_time, $id]);
            header("Location: staff_schedule.php?msg=Schedule updated successfully");
            exit();
        } else {
            // Insert
            $stmt = $pdo->prepare("INSERT INTO staff_schedule (staff_id, schedule_date, start_time, end_time) VALUES (?, ?, ?, ?)");
            $stmt->execute([$staff_id, $schedule_date, $start_time, $end_time]);
            header("Location: staff_schedule.php?msg=Schedule added successfully");
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title><?= $id > 0 ? 'Edit' : 'Add' ?> Staff Schedule</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-dark text-white p-4">
<div class="container">
    <h1><?= $id > 0 ? 'Edit' : 'Add' ?> Staff Schedule</h1>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label>Staff *</label>
            <select name="staff_id" class="form-control" required>
                <option value="">-- Select Staff --</option>
                <?php foreach ($staffList as $staff): ?>
                    <option value="<?= $staff['id'] ?>" <?= $staff_id == $staff['id'] ? 'selected' : '' ?>><?= htmlspecialchars($staff['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Schedule Date *</label>
            <input type="date" name="schedule_date" class="form-control" required value="<?= htmlspecialchars($schedule_date) ?>" />
        </div>
        <div class="form-group">
            <label>Start Time *</label>
            <input type="time" name="start_time" class="form-control" required value="<?= htmlspecialchars($start_time) ?>" />
        </div>
        <div class="form-group">
            <label>End Time *</label>
            <input type="time" name="end_time" class="form-control" required value="<?= htmlspecialchars($end_time) ?>" />
        </div>
        <button type="submit" class="btn btn-primary"><?= $id > 0 ? 'Update' : 'Add' ?> Schedule</button>
        <a href="staff_schedule.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
</body>
</html>
