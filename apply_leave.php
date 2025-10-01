<?php
session_start();
require 'db.php';

$employee_id = $_SESSION['employee_id'] ?? null;
if (!$employee_id) {
    header('Location: login.php');
    exit;
}

// Handle AJAX request for balance calculation
if (isset($_GET['action']) && $_GET['action'] === 'get_balance') {
    $leave_type_id = intval($_GET['leave_type_id'] ?? 0);
    $start_date = $_GET['start_date'] ?? '';
    $end_date = $_GET['end_date'] ?? '';

    // Validate dates
    if (!$start_date || !$end_date || strtotime($start_date) > strtotime($end_date)) {
        echo json_encode(['error' => 'Invalid dates']);
        exit;
    }
    $total_days = (strtotime($end_date) - strtotime($start_date)) / (60 * 60 * 24) + 1;

    $stmt = $pdo->prepare("SELECT lt.max_days, lb.balance_days FROM leave_types lt
        LEFT JOIN leave_balances lb ON lb.leave_type_id = lt.id AND lb.employee_id = ?
        WHERE lt.id = ?");
    $stmt->execute([$employee_id, $leave_type_id]);
    $row = $stmt->fetch();

    if (!$row) {
        echo json_encode(['error' => 'Invalid leave type']);
        exit;
    }

    $balance_days = $row['balance_days'] ?? 0;
    $max_days = $row['max_days'];

    echo json_encode([
        'total_days' => $total_days,
        'balance_days' => $balance_days,
        'max_days' => $max_days,
        'can_apply' => ($total_days <= $balance_days && $total_days <= $max_days)
    ]);
    exit;
}

$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leave_type_id = intval($_POST['leave_type_id']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $reason = trim($_POST['reason']);

    if (!$start_date || !$end_date || strtotime($start_date) > strtotime($end_date)) {
        $error = "Invalid leave dates.";
    } else {
        $diff = (strtotime($end_date) - strtotime($start_date)) / (60 * 60 * 24) + 1;

        $stmt = $pdo->prepare("SELECT lt.*, lb.balance_days FROM leave_types lt
            LEFT JOIN leave_balances lb ON lt.id = lb.leave_type_id AND lb.employee_id = ?
            WHERE lt.id = ?");
        $stmt->execute([$employee_id, $leave_type_id]);
        $leave_type = $stmt->fetch();

        if (!$leave_type) {
            $error = "Invalid leave type selected.";
        } elseif (isset($leave_type['balance_days']) && $diff > $leave_type['balance_days']) {
            $error = "Requested days exceed your available balance ({$leave_type['balance_days']} days left).";
        } elseif ($diff > $leave_type['max_days']) {
            $error = "You cannot apply for more than {$leave_type['max_days']} days for this leave type.";
        } else {
            $status = $leave_type['requires_approval'] ? 'Pending' : 'Approved';

            $stmt = $pdo->prepare("INSERT INTO employee_leaves (employee_id, leave_type_id, start_date, end_date, total_days, reason, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$employee_id, $leave_type_id, $start_date, $end_date, $diff, $reason, $status]);

            $message = $status === 'Pending' ? "Leave request submitted and pending approval." : "Leave approved.";

            if ($status === 'Approved' && isset($leave_type['balance_days'])) {
                $newBalance = max(0, $leave_type['balance_days'] - $diff);
                $pdo->prepare("UPDATE leave_balances SET balance_days = ? WHERE employee_id = ? AND leave_type_id = ?")
                    ->execute([$newBalance, $employee_id, $leave_type_id]);
            }
        }
    }
}

// Fetch leave types and balances (fresh)
$stmt = $pdo->prepare("SELECT lt.*, lb.balance_days
    FROM leave_types lt
    LEFT JOIN leave_balances lb ON lt.id = lb.leave_type_id AND lb.employee_id = ?
    ORDER BY lt.name");
$stmt->execute([$employee_id]);
$leave_types = $stmt->fetchAll();

// Fetch employee leave requests
$stmt = $pdo->prepare("SELECT l.*, lt.name AS leave_type_name FROM employee_leaves l JOIN leave_types lt ON l.leave_type_id = lt.id WHERE l.employee_id = ? ORDER BY l.applied_at DESC");
$stmt->execute([$employee_id]);
$leaves = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Apply for Leave</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body class="bg-light">
  <div class="container py-5">
    <h2>Apply for Leave</h2>

    <?php if ($message): ?>
      <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php elseif ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" class="mb-4 bg-white p-4 rounded shadow-sm" id="leaveForm">
      <div class="mb-3">
        <label for="leave_type_id" class="form-label">Leave Type</label>
        <select id="leave_type_id" name="leave_type_id" class="form-select" required>
          <option value="">Select Leave Type</option>
          <?php foreach ($leave_types as $lt): ?>
            <option value="<?= $lt['id'] ?>" data-balance="<?= $lt['balance_days'] ?? 0 ?>" data-max="<?= $lt['max_days'] ?>">
              <?= htmlspecialchars($lt['name']) ?> (Max <?= $lt['max_days'] ?> days, Balance: <?= $lt['balance_days'] ?? 0 ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label for="start_date" class="form-label">Start Date</label>
          <input type="date" id="start_date" name="start_date" class="form-control" required />
        </div>
        <div class="col-md-6">
          <label for="end_date" class="form-label">End Date</label>
          <input type="date" id="end_date" name="end_date" class="form-control" required />
        </div>
      </div>
      <div id="balanceInfo" class="mb-3 text-info"></div>
      <div class="mb-3">
        <label for="reason" class="form-label">Reason</label>
        <textarea id="reason" name="reason" class="form-control" rows="3"></textarea>
      </div>
      <button type="submit" class="btn btn-primary" id="submitBtn">Submit Leave Request</button>
      <a href="employee_dashboard.php" class="btn btn-secondary ms-2">Back to Dashboard</a>
    </form>

    <h4>Your Leave Requests</h4>
    <table class="table table-bordered bg-white shadow-sm rounded">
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
          <?php foreach ($leaves as $l): ?>
            <tr>
              <td><?= htmlspecialchars($l['leave_type_name']) ?></td>
              <td><?= htmlspecialchars($l['start_date']) ?> to <?= htmlspecialchars($l['end_date']) ?></td>
              <td><?= htmlspecialchars($l['total_days']) ?></td>
              <td style="white-space: pre-wrap;"><?= nl2br(htmlspecialchars($l['reason'])) ?></td>
              <td>
                <?php
                  $statusClass = 'secondary';
                  if ($l['status'] === 'Approved') $statusClass = 'success';
                  else if ($l['status'] === 'Rejected') $statusClass = 'danger';
                  else if ($l['status'] === 'Pending') $statusClass = 'warning';
                ?>
                <span class="badge bg-<?= $statusClass ?>"><?= $l['status'] ?></span>
              </td>
              <td><?= htmlspecialchars($l['applied_at']) ?></td>
              <td>
                <button class="btn btn-sm btn-outline-primary print-btn" data-id="<?= $l['id'] ?>">Print</button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

<script>
$(document).ready(function(){
    function updateBalanceInfo() {
        var leave_type_id = $('#leave_type_id').val();
        var start_date = $('#start_date').val();
        var end_date = $('#end_date').val();

        if (!leave_type_id || !start_date || !end_date) {
            $('#balanceInfo').text('');
            $('#submitBtn').prop('disabled', false);
            return;
        }

        $.get('<?= basename(__FILE__) ?>', {
            action: 'get_balance',
            leave_type_id: leave_type_id,
            start_date: start_date,
            end_date: end_date
        }, function(data) {
            if (data.error) {
                $('#balanceInfo').text(data.error).addClass('text-danger').removeClass('text-info');
                $('#submitBtn').prop('disabled', true);
            } else {
                $('#balanceInfo').text(
                    'Total days: ' + data.total_days + 
                    ', Your balance: ' + data.balance_days + 
                    ', Max allowed: ' + data.max_days
                ).removeClass('text-danger').addClass('text-info');

                $('#submitBtn').prop('disabled', !data.can_apply);
                if (!data.can_apply) {
                    $('#balanceInfo').append(' - You cannot apply for this leave.');
                }
            }
        }, 'json');
    }

    $('#leave_type_id, #start_date, #end_date').on('change', updateBalanceInfo);

    // Trigger once on page load
    updateBalanceInfo();

    // Print button handler
    $('.print-btn').on('click', function() {
        var leaveId = $(this).data('id');
        var printWindow = window.open('print_leave.php?id=' + leaveId, '_blank', 'width=700,height=600');
        printWindow.focus();
    });
});
</script>
</body>
</html>
