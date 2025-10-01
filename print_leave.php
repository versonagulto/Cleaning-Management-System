<?php
session_start();
require 'db.php';

$employee_id = $_SESSION['employee_id'] ?? null;
if (!$employee_id) {
    echo "Not authorized.";
    exit;
}

$id = intval($_GET['id']);
$stmt = $pdo->prepare("SELECT l.*, lt.name AS leave_type_name, emp.name AS employee_name FROM employee_leaves l
    JOIN leave_types lt ON l.leave_type_id = lt.id
    JOIN employees emp ON l.employee_id = emp.id
    WHERE l.id = ? AND l.employee_id = ?");
$stmt->execute([$id, $employee_id]);
$leave = $stmt->fetch();

if (!$leave) {
    echo "Leave record not found or access denied.";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Print Leave Details</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h2 { margin-bottom: 0.5rem; }
        .section { margin-bottom: 1rem; }
        .label { font-weight: bold; }
    </style>
</head>
<body onload="window.print()">
    <h2>Leave Details</h2>

    <div class="section">
        <span class="label">Employee:</span> <?= htmlspecialchars($leave['employee_name']) ?>
    </div>
    <div class="section">
        <span class="label">Leave Type:</span> <?= htmlspecialchars($leave['leave_type_name']) ?>
    </div>
    <div class="section">
        <span class="label">Period:</span> <?= htmlspecialchars($leave['start_date']) ?> to <?= htmlspecialchars($leave['end_date']) ?>
    </div>
    <div class="section">
        <span class="label">Total Days:</span> <?= htmlspecialchars($leave['total_days']) ?>
    </div>
    <div class="section">
        <span class="label">Reason:</span><br>
        <pre><?= htmlspecialchars($leave['reason']) ?></pre>
    </div>
    <div class="section">
        <span class="label">Status:</span> <?= htmlspecialchars($leave['status']) ?>
    </div>
    <div class="section">
        <span class="label">Applied At:</span> <?= htmlspecialchars($leave['applied_at']) ?>
    </div>
</body>
</html>
