<?php
require 'db.php';

$message = '';

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    die("Invalid leave ID.");
}

// Fetch leave request
$stmt = $pdo->prepare("SELECT * FROM employee_leaves WHERE id = ?");
$stmt->execute([$id]);
$leave = $stmt->fetch();

if (!$leave) {
    die("Leave request not found.");
}

// Fetch employees and leave types for dropdowns
$employees = $pdo->query("SELECT id, name FROM employees ORDER BY name")->fetchAll();
$leave_types = $pdo->query("SELECT id, name FROM leave_types ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id = intval($_POST['employee_id'] ?? 0);
    $leave_type_id = intval($_POST['leave_type_id'] ?? 0);
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    if (!$employee_id || !$leave_type_id || !$start_date || !$end_date) {
        $message = "Please fill all required fields.";
    } elseif ($end_date < $start_date) {
        $message = "End date cannot be earlier than start date.";
    } else {
        $total_days = (new DateTime($end_date))->diff(new DateTime($start_date))->days + 1;

        // Only allow editing if status is Pending or Rejected (no balance adjustment here)
        if (in_array($leave['status'], ['Pending', 'Rejected'])) {
            $stmt = $pdo->prepare("UPDATE employee_leaves SET employee_id = ?, leave_type_id = ?, start_date = ?, end_date = ?, total_days = ?, reason = ?, status = 'Pending', approved_at = NULL, approved_by = NULL WHERE id = ?");
            $stmt->execute([$employee_id, $leave_type_id, $start_date, $end_date, $total_days, $reason, $id]);
            $message = "Leave request updated and set back to Pending.";
        } else {
            $message = "Approved leaves cannot be edited.";
        }
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Leave Request</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; }
        nav a { margin-right: 15px; }
        form { max-width: 400px; }
        label { display: block; margin-top: 15px; }
        input, select, textarea { width: 100%; padding: 8px; margin-top: 5px; }
        button { margin-top: 20px; padding: 10px 20px; }
        .message { margin-top: 20px; color: green; }
        .error { margin-top: 20px; color: red; }
    </style>
</head>
<body>
    <nav>
        <a href="leave-dashboard.php">Dashboard</a>
        <a href="leave_types.php">Manage Leave Types</a>
        <a href="add_leave.php">Add Leave Request</a>
    </nav>

    <h1>Edit Leave Request #<?= $id ?></h1>

    <?php if ($message): ?>
        <p class="<?= strpos($message, 'updated') !== false ? 'message' : 'error' ?>"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <form method="post">
        <label for="employee_id">Employee</label>
        <select name="employee_id" id="employee_id" required>
            <option value="">-- Select Employee --</option>
            <?php foreach ($employees as $emp): ?>
                <option value="<?= $emp['id'] ?>" <?= $emp['id'] == $leave['employee_id'] ? 'selected' : '' ?>><?= htmlspecialchars($emp['name']) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="leave_type_id">Leave Type</label>
        <select name="leave_type_id" id="leave_type_id" required>
            <option value="">-- Select Leave Type --</option>
            <?php foreach ($leave_types as $lt): ?>
                <option value="<?= $lt['id'] ?>" <?= $lt['id'] == $leave['leave_type_id'] ? 'selected' : '' ?>><?= htmlspecialchars($lt['name']) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="start_date">Start Date</label>
        <input type="date" name="start_date" id="start_date" required value="<?= htmlspecialchars($leave['start_date']) ?>">

        <label for="end_date">End Date</label>
        <input type="date" name="end_date" id="end_date" required value="<?= htmlspecialchars($leave['end_date']) ?>">

        <label for="reason">Reason</label>
        <textarea name="reason" id="reason" rows="4"><?= htmlspecialchars($leave['reason']) ?></textarea>

        <button type="submit">Update Leave Request</button>
    </form>
</body>
</html>
