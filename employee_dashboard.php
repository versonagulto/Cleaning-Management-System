<?php
session_start();
require 'db.php';

$employee_id = $_SESSION['employee_id'];

// Fetch employee info
$stmtEmp = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
$stmtEmp->execute([$employee_id]);
$employee = $stmtEmp->fetch();

// Fetch leave balances
$stmtBalances = $pdo->prepare("SELECT lb.*, lt.name AS leave_type_name
    FROM leave_balances lb
    JOIN leave_types lt ON lb.leave_type_id = lt.id
    WHERE lb.employee_id = ?");
$stmtBalances->execute([$employee_id]);
$balances = $stmtBalances->fetchAll();

// Fetch leave requests
$stmtLeaves = $pdo->prepare("SELECT l.*, lt.name AS leave_type_name
    FROM employee_leaves l
    JOIN leave_types lt ON l.leave_type_id = lt.id
    WHERE l.employee_id = ?
    ORDER BY l.applied_at DESC");
$stmtLeaves->execute([$employee_id]);
$leaves = $stmtLeaves->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Employee Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        .badge-success { background-color: #28a745; }
        .badge-danger { background-color: #dc3545; }
        .badge-warning { background-color: #ffc107; color: #212529; }
    </style>
    <script>
        function printLeave(rowId) {
            const content = document.getElementById(rowId).innerHTML;
            const printWindow = window.open('', '', 'height=600,width=800');
            printWindow.document.write('<html><head><title>Print Leave</title>');
            printWindow.document.write('<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">');
            printWindow.document.write('</head><body>');
            printWindow.document.write(content);
            printWindow.document.write('</body></html>');
            printWindow.document.close();
            printWindow.print();
        }
    </script>
</head>
<body class="bg-light">
<div class="container py-5">
    <h2 class="mb-4">Welcome, <?= htmlspecialchars($employee['name']) ?></h2>

    <div class="mb-3 d-flex justify-content-between">
        <h4>My Leave Balances</h4>
        <a href="apply_leave.php" class="btn btn-primary">+ Apply for Leave</a>
    </div>
    <div class="row">
        <?php if (!$balances): ?>
            <p class="text-muted">No leave balances found.</p>
        <?php else: ?>
            <?php foreach ($balances as $b): ?>
                <div class="col-md-3">
                    <div class="card text-center shadow-sm mb-3">
                        <div class="card-body">
                            <h6 class="card-title"><?= htmlspecialchars($b['leave_type_name']) ?></h6>
                            <p class="display-6 text-primary"><?= $b['balance_days'] ?></p>
                            <p class="text-muted small mb-0">days remaining</p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <h4 class="mt-5 mb-3">My Leave Requests</h4>
    <div class="table-responsive">
        <table class="table table-bordered bg-white shadow-sm">
            <thead class="table-primary">
                <tr>
                    <th>Leave Type</th>
                    <th>Period</th>
                    <th>Total Days</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Applied At</th>
                    <th>Print</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$leaves): ?>
                    <tr><td colspan="7" class="text-center text-muted">No leave requests found.</td></tr>
                <?php else: ?>
                    <?php foreach ($leaves as $index => $l): ?>
                        <?php
                            $statusClass = 'secondary';
                            if ($l['status'] === 'Approved') $statusClass = 'success';
                            else if ($l['status'] === 'Rejected') $statusClass = 'danger';
                            else if ($l['status'] === 'Pending') $statusClass = 'warning';
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($l['leave_type_name']) ?></td>
                            <td><?= htmlspecialchars($l['start_date']) ?> to <?= htmlspecialchars($l['end_date']) ?></td>
                            <td><?= htmlspecialchars($l['total_days']) ?></td>
                            <td style="white-space: pre-wrap;"><?= nl2br(htmlspecialchars($l['reason'])) ?></td>
                            <td><span class="badge bg-<?= $statusClass ?>"><?= $l['status'] ?></span></td>
                            <td><?= htmlspecialchars($l['applied_at']) ?></td>
                            <td>
                                <button class="btn btn-sm btn-outline-secondary" onclick="printLeave('leaveRow<?= $index ?>')">Print</button>
                                <div id="leaveRow<?= $index ?>" style="display: none;">
                                    <h3>Leave Request Details</h3>
                                    <p><strong>Leave Type:</strong> <?= htmlspecialchars($l['leave_type_name']) ?></p>
                                    <p><strong>Period:</strong> <?= htmlspecialchars($l['start_date']) ?> to <?= htmlspecialchars($l['end_date']) ?></p>
                                    <p><strong>Total Days:</strong> <?= htmlspecialchars($l['total_days']) ?></p>
                                    <p><strong>Reason:</strong> <?= nl2br(htmlspecialchars($l['reason'])) ?></p>
                                    <p><strong>Status:</strong> <?= $l['status'] ?></p>
                                    <p><strong>Applied At:</strong> <?= htmlspecialchars($l['applied_at']) ?></p>
                                    <p><strong>Employee Name:</strong> <?= htmlspecialchars($employee['name']) ?></p>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
