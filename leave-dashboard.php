<?php
// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php';

$message = '';

// Ensure approvers exist
$defaultApprovers = [
    ['username' => 'Admin', 'role' => 'Admin', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
    ['username' => 'Coordinator', 'role' => 'Coordinator', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
    ['username' => 'HR', 'role' => 'HR', 'password' => password_hash('123456', PASSWORD_DEFAULT)]
];

foreach ($defaultApprovers as $approver) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$approver['username']]);
    if (!$stmt->fetch()) {
        $insert = $pdo->prepare("INSERT INTO users (username, role, password) VALUES (?, ?, ?)");
        $insert->execute([$approver['username'], $approver['role'], $approver['password']]);
    }
}

$approvers = [];
$stmt = $pdo->query("SELECT id, username FROM users WHERE role IN ('Admin', 'Coordinator', 'HR')");
while ($row = $stmt->fetch()) {
    $approvers[$row['id']] = $row['username'];
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
    $action = $_POST['action'];
    $leave_id = intval($_POST['id']);
    $approved_by = isset($_POST['approved_by']) ? intval($_POST['approved_by']) : null;

    $stmt = $pdo->prepare("SELECT * FROM employee_leaves WHERE id = ?");
    $stmt->execute([$leave_id]);
    $leave = $stmt->fetch();

    if ($leave) {
        $stmt = $pdo->prepare("SELECT * FROM leave_balances WHERE employee_id = ? AND leave_type_id = ?");
        $stmt->execute([$leave['employee_id'], $leave['leave_type_id']]);
        $balance = $stmt->fetch();

        function update_balance($pdo, $balance, $employee_id, $leave_type_id, $new_balance) {
            if ($balance) {
                $stmt = $pdo->prepare("UPDATE leave_balances SET balance_days = ? WHERE id = ?");
                $stmt->execute([$new_balance, $balance['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO leave_balances (employee_id, leave_type_id, balance_days) VALUES (?, ?, ?)");
                $stmt->execute([$employee_id, $leave_type_id, max(0, $new_balance)]);
            }
        }

        if ($action === 'approve' && $approved_by !== null) {
            if ($leave['status'] === 'Pending' || $leave['status'] === 'Rejected') {
                $current_balance = $balance ? $balance['balance_days'] : 0;
                $new_balance = max(0, $current_balance - $leave['total_days']);
                update_balance($pdo, $balance, $leave['employee_id'], $leave['leave_type_id'], $new_balance);

                $stmt = $pdo->prepare("UPDATE employee_leaves SET status = 'Approved', approved_at = NOW(), approved_by = ? WHERE id = ?");
                $stmt->execute([$approved_by, $leave_id]);
                $message = "Leave request approved.";
            }
        } elseif ($action === 'reject') {
            if ($leave['status'] === 'Approved') {
                $current_balance = $balance ? $balance['balance_days'] : 0;
                $new_balance = $current_balance + $leave['total_days'];
                update_balance($pdo, $balance, $leave['employee_id'], $leave['leave_type_id'], $new_balance);
            }
            $stmt = $pdo->prepare("UPDATE employee_leaves SET status = 'Rejected', approved_at = NOW(), approved_by = NULL WHERE id = ?");
            $stmt->execute([$leave_id]);
            $message = "Leave request rejected.";
        } elseif ($action === 'delete_leave') {
            if ($leave['status'] === 'Approved') {
                $current_balance = $balance ? $balance['balance_days'] : 0;
                $new_balance = $current_balance + $leave['total_days'];
                update_balance($pdo, $balance, $leave['employee_id'], $leave['leave_type_id'], $new_balance);
            }
            $stmt = $pdo->prepare("DELETE FROM employee_leaves WHERE id = ?");
            $stmt->execute([$leave_id]);
            $message = "Leave request deleted.";
        }
    }
}

// Count
$total_approved = $pdo->query("SELECT COUNT(*) FROM employee_leaves WHERE status = 'Approved'")->fetchColumn();
$total_pending = $pdo->query("SELECT COUNT(*) FROM employee_leaves WHERE status = 'Pending'")->fetchColumn();
$total_rejected = $pdo->query("SELECT COUNT(*) FROM employee_leaves WHERE status = 'Rejected'")->fetchColumn();
$total_leaves = $pdo->query("SELECT COUNT(*) FROM employee_leaves")->fetchColumn();

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;
$total_pages = ceil($total_leaves / $limit);

$sql = "
    SELECT el.id, e.name AS employee_name, lt.name AS leave_type, el.start_date, el.end_date, el.total_days, el.status, el.reason,
           u.username AS approved_by_name
    FROM employee_leaves el
    JOIN employees e ON el.employee_id = e.id
    JOIN leave_types lt ON el.leave_type_id = lt.id
    LEFT JOIN users u ON el.approved_by = u.id
    ORDER BY el.applied_at DESC
    LIMIT $limit OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$leaves = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Leave Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <style>
    /* Print styles */
    @media print {
      body * {
        visibility: hidden;
      }
      .printable, .printable * {
        visibility: visible;
      }
      .printable {
        position: absolute;
        left: 0; top: 0;
        width: 100%;
        padding: 40px;
        box-sizing: border-box;
        background: white;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        color: #333;
      }
      .print-logo {
        max-width: 150px;
        margin-bottom: 30px;
      }
      .watermark {
        position: fixed;
        top: 40%;
        left: 50%;
        transform: translate(-50%, -50%) rotate(-30deg);
        opacity: 0.08;
        font-size: 120px;
        color: #666;
        pointer-events: none;
        z-index: 0;
        user-select: none;
      }
      .leave-header {
        text-align: center;
        margin-bottom: 30px;
      }
      .leave-info {
        width: 100%;
        max-width: 700px;
        margin: 0 auto 40px auto;
        border: 1px solid #ddd;
        border-radius: 6px;
        padding: 20px 30px;
        box-shadow: 0 0 8px rgba(0,0,0,0.1);
        background: #fafafa;
      }
      .leave-info table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0 12px;
      }
      .leave-info th {
        text-align: left;
        width: 30%;
        font-weight: 600;
        padding-right: 15px;
        vertical-align: top;
        color: #555;
      }
      .leave-info td {
        font-size: 16px;
        vertical-align: top;
        color: #222;
      }
      .signature-block {
        max-width: 400px;
        margin: 40px auto 0 auto;
        text-align: center;
        font-weight: 600;
        color: #444;
      }
      .signature-block img {
        max-width: 250px;
        margin-top: 10px;
      }
      /* Hide buttons on print */
      button, a.btn {
        display: none !important;
      }
    }

    /* Non-print watermark hidden */
    .watermark {
      display: none;
    }
    </style>
</head>
<body style="padding:20px; background:#f5f6fa;">

<nav class="mb-3 bg-primary p-2 rounded">
    <a href="index.php" class="text-white fw-bold me-3 text-decoration-none">Dashboard</a>
    <a href="leave_types.php" class="text-white fw-bold me-3 text-decoration-none">Leave Types</a>
    <a href="add_leave.php" class="text-white fw-bold me-3 text-decoration-none">Add Leave</a>
    <a href="leave_balances.php" class="text-white fw-bold text-decoration-none">Leave Balances</a>
</nav>

<h1 class="text-primary">Leave Requests</h1>

<div class="d-flex gap-3 mb-3">
    <div class="bg-white p-3 rounded shadow text-center flex-fill">Total Leaves<br><strong><?= $total_leaves ?></strong></div>
    <div class="bg-white p-3 rounded shadow text-center flex-fill text-success">Approved<br><strong><?= $total_approved ?></strong></div>
    <div class="bg-white p-3 rounded shadow text-center flex-fill text-warning">Pending<br><strong><?= $total_pending ?></strong></div>
    <div class="bg-white p-3 rounded shadow text-center flex-fill text-danger">Rejected<br><strong><?= $total_rejected ?></strong></div>
</div>

<?php if ($message): ?>
    <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<button class="btn btn-primary mb-3" onclick="window.print()">🖨️ Print All Leave Requests</button>

<table id="leaveTable" class="display table table-striped">
    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Employee</th>
            <th>Leave Type</th>
            <th>Start</th>
            <th>End</th>
            <th>Days</th>
            <th>Status</th>
            <th>Reason</th>
            <th>Approved By</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($leaves as $leave): ?>
            <tr id="leaveRow<?= $leave['id'] ?>">
                <td><?= htmlspecialchars($leave['id']) ?></td>
                <td><?= htmlspecialchars($leave['employee_name']) ?></td>
                <td><?= htmlspecialchars($leave['leave_type']) ?></td>
                <td><?= htmlspecialchars($leave['start_date']) ?></td>
                <td><?= htmlspecialchars($leave['end_date']) ?></td>
                <td><?= htmlspecialchars($leave['total_days']) ?></td>
                <td>
                    <?php if ($leave['status'] === 'Approved'): ?>
                        <span class="badge bg-success"><?= htmlspecialchars($leave['status']) ?></span>
                    <?php elseif ($leave['status'] === 'Pending'): ?>
                        <span class="badge bg-warning text-dark"><?= htmlspecialchars($leave['status']) ?></span>
                    <?php elseif ($leave['status'] === 'Rejected'): ?>
                        <span class="badge bg-danger"><?= htmlspecialchars($leave['status']) ?></span>
                    <?php endif; ?>
                </td>
                <td><?= nl2br(htmlspecialchars($leave['reason'])) ?></td>
                <td><?= htmlspecialchars($leave['approved_by_name'] ?? '') ?></td>
                <td>
                    <?php if ($leave['status'] === 'Pending'): ?>
                        <button class="btn btn-success btn-sm approve-btn" data-id="<?= $leave['id'] ?>">Approve</button>
                        <a href="?action=reject&id=<?= $leave['id'] ?>" class="btn btn-warning btn-sm" onclick="return confirm('Reject this leave?')">Reject</a>
                    <?php elseif ($leave['status'] === 'Approved'): ?>
                        <a href="?action=reject&id=<?= $leave['id'] ?>" class="btn btn-warning btn-sm" onclick="return confirm('Reject and refund this leave?')">Reject</a>
                    <?php endif; ?>
                    <a href="edit_leave.php?id=<?= $leave['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                    <a href="?action=delete_leave&id=<?= $leave['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this leave?')">Delete</a>
                    <button class="btn btn-secondary btn-sm" onclick="printRow('leaveRow<?= $leave['id'] ?>')">🖨️ Print This Leave</button>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<div class="mt-3">
    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?page=<?= $i ?>" class="btn btn-outline-primary btn-sm <?= ($i == $page) ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>

<!-- Modal -->
<div class="modal fade" id="approveModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" id="approveForm">
      <input type="hidden" name="action" value="approve">
      <input type="hidden" name="id" id="leaveIdInput">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Approve Leave Request</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <label class="form-label">Approved By:</label>
            <select name="approved_by" id="approvedBySelect" class="form-select" required>
                <option value="" selected disabled>-- Select Approver --</option>
                <?php foreach ($approvers as $id => $name): ?>
                    <option value="<?= $id ?>"><?= htmlspecialchars($name) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Approve</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </div>
    </form>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
$(document).ready(function(){
    $('#leaveTable').DataTable({
        paging: false,
        ordering: false,
        info: false,
        searching: false
    });

    let approveModal = new bootstrap.Modal(document.getElementById('approveModal'));

    $('.approve-btn').click(function(){
        $('#leaveIdInput').val($(this).data('id'));
        $('#approvedBySelect').val('');
        approveModal.show();
    });
});

function printRow(rowId) {
  var row = document.getElementById(rowId);

  // Extract leave data from the row cells
  var cells = row.getElementsByTagName('td');

  // Prepare data to display (adjust indices if table changes)
  var leaveData = {
    id: cells[0].innerText.trim(),
    employee: cells[1].innerText.trim(),
    leaveType: cells[2].innerText.trim(),
    startDate: cells[3].innerText.trim(),
    endDate: cells[4].innerText.trim(),
    days: cells[5].innerText.trim(),
    status: cells[6].innerText.trim(),
    reason: cells[7].innerText.trim(),
    approvedBy: cells[8].innerText.trim()
  };

  // Build printable HTML content
  var printContent = `
  <div class="printable">
    <img src="assets/1.png" alt="Company Logo" class="print-logo" />
    <div class="watermark">CONFIDENTIAL</div>
    <div class="leave-header">
      <h1>Leave Request Details</h1>
    </div>
    <div class="leave-info">
      <table>
        <tr><th>Request ID:</th><td>${leaveData.id}</td></tr>
        <tr><th>Employee Name:</th><td>${leaveData.employee}</td></tr>
        <tr><th>Leave Type:</th><td>${leaveData.leaveType}</td></tr>
        <tr><th>Start Date:</th><td>${leaveData.startDate}</td></tr>
        <tr><th>End Date:</th><td>${leaveData.endDate}</td></tr>
        <tr><th>Total Days:</th><td>${leaveData.days}</td></tr>
        <tr><th>Status:</th><td>${leaveData.status}</td></tr>
        <tr><th>Reason:</th><td style="white-space: pre-wrap;">${leaveData.reason}</td></tr>
        <tr><th>Approved By:</th><td>${leaveData.approvedBy || '-'}</td></tr>
      </table>
    </div>
    <div class="signature-block">
      <div>Approved by Admin</div>
      <img src="signature.png" alt="Admin Signature" />
    </div>
  </div>`;

  var printWindow = window.open('', '', 'width=800,height=700');
  printWindow.document.write('<html><head><title>Print Leave Request</title>');
  printWindow.document.write('<style>');
  printWindow.document.write(`

  body {
    margin: 0; padding: 0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    color: #333;
  }
  .print-logo {
    max-width: 150px;
    margin-bottom: 30px;
  }
  .watermark {
    position: fixed;
    top: 40%;
    left: 50%;
    transform: translate(-50%, -50%) rotate(-30deg);
    opacity: 0.08;
    font-size: 120px;
    color: #666;
    pointer-events: none;
    z-index: 0;
    user-select: none;
  }
  .leave-header {
    text-align: center;
    margin-bottom: 30px;
  }
  .leave-info {
    width: 100%;
    max-width: 700px;
    margin: 0 auto 40px auto;
    border: 1px solid #ddd;
    border-radius: 6px;
    padding: 20px 30px;
    box-shadow: 0 0 8px rgba(0,0,0,0.1);
    background: #fafafa;
  }
  .leave-info table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0 12px;
  }
  .leave-info th {
    text-align: left;
    width: 30%;
    font-weight: 600;
    padding-right: 15px;
    vertical-align: top;
    color: #555;
  }
  .leave-info td {
    font-size: 16px;
    vertical-align: top;
    color: #222;
  }
  .signature-block {
    max-width: 400px;
    margin: 40px auto 0 auto;
    text-align: center;
    font-weight: 600;
    color: #444;
  }
  .signature-block img {
    max-width: 250px;
    margin-top: 10px;
  }
  `);
  printWindow.document.write('</style></head><body>');
  printWindow.document.write(printContent);
  printWindow.document.write('</body></html>');
  printWindow.document.close();
  printWindow.focus();
  printWindow.print();
  printWindow.close();
}
</script>

</body>
</html>
