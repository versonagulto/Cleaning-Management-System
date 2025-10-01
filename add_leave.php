<?php
require 'db.php';

$message = '';

// Fetch employees for dropdown
$employees = $pdo->query("SELECT id, name FROM employees ORDER BY name")->fetchAll();

// Fetch leave types for dropdown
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
        $stmt = $pdo->prepare("INSERT INTO employee_leaves (employee_id, leave_type_id, start_date, end_date, total_days, reason) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$employee_id, $leave_type_id, $start_date, $end_date, $total_days, $reason]);
        $message = "Leave request added successfully.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Leave Request</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
    <style>
        body {
            background-color: #f5f6fa;
        }
        .container {
            max-width: 600px;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary px-3">
    <a class="navbar-brand" href="#">Leave System</a>
    <div class="collapse navbar-collapse">
        <ul class="navbar-nav me-auto">
            <li class="nav-item"><a class="nav-link" href="leave-dashboard.php">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="leave_types.php">Manage Leave Types</a></li>
            <li class="nav-item"><a class="nav-link active" href="add_leave.php">Add Leave Request</a></li>
        </ul>
    </div>
</nav>

<div class="container py-5">
    <h2 class="mb-4"><i class="bi bi-calendar-plus"></i> Add Leave Request</h2>

    <?php if ($message): ?>
        <div class="alert <?= strpos($message, 'successfully') !== false ? 'alert-success' : 'alert-danger' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form id="leaveForm" method="post" class="bg-white p-4 rounded shadow-sm">
        <div class="mb-3">
            <label for="employee_id" class="form-label">Employee</label>
            <select name="employee_id" id="employee_id" class="form-select" required>
                <option value="">-- Select Employee --</option>
                <?php foreach ($employees as $emp): ?>
                    <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label for="leave_type_id" class="form-label">Leave Type</label>
            <select name="leave_type_id" id="leave_type_id" class="form-select" required>
                <option value="">-- Select Leave Type --</option>
                <?php foreach ($leave_types as $lt): ?>
                    <option value="<?= $lt['id'] ?>"><?= htmlspecialchars($lt['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label for="start_date" class="form-label">Start Date</label>
            <input type="date" name="start_date" id="start_date" class="form-control" required />
        </div>

        <div class="mb-3">
            <label for="end_date" class="form-label">End Date</label>
            <input type="date" name="end_date" id="end_date" class="form-control" required />
        </div>

        <div class="mb-3">
            <label for="reason" class="form-label">Reason</label>
            <textarea name="reason" id="reason" rows="3" class="form-control" placeholder="Optional"></textarea>
        </div>

        <!-- Submit button triggers preview modal -->
        <button type="button" id="previewBtn" class="btn btn-primary w-100">
            <i class="bi bi-eye"></i> Preview Leave Request
        </button>
    </form>
</div>

<!-- Preview Modal -->
<div class="modal fade" id="previewModal" tabindex="-1" aria-labelledby="previewModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-card-list"></i> Leave Request Preview</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <ul class="list-group">
          <li class="list-group-item"><strong>Employee:</strong> <span id="previewEmployee"></span></li>
          <li class="list-group-item"><strong>Leave Type:</strong> <span id="previewLeaveType"></span></li>
          <li class="list-group-item"><strong>Start Date:</strong> <span id="previewStartDate"></span></li>
          <li class="list-group-item"><strong>End Date:</strong> <span id="previewEndDate"></span></li>
          <li class="list-group-item"><strong>Reason:</strong> <span id="previewReason"></span></li>
        </ul>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Edit</button>
        <button type="button" id="confirmSubmitBtn" class="btn btn-success">
          <i class="bi bi-check-circle"></i> Confirm Submit
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Confirmation Modal -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-exclamation-triangle-fill text-warning"></i> Confirm Submission</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        Are you sure you want to submit this leave request?
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" id="finalSubmitBtn" class="btn btn-primary">Yes, Submit</button>
      </div>
    </div>
  </div>
</div>

<!-- Bootstrap JS bundle (Popper + Bootstrap JS) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
const previewModal = new bootstrap.Modal(document.getElementById('previewModal'));
const confirmModal = new bootstrap.Modal(document.getElementById('confirmModal'));

document.getElementById('previewBtn').addEventListener('click', () => {
    // Get form values
    const empSelect = document.getElementById('employee_id');
    const leaveTypeSelect = document.getElementById('leave_type_id');
    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date');
    const reasonInput = document.getElementById('reason');

    if(!empSelect.value || !leaveTypeSelect.value || !startDateInput.value || !endDateInput.value) {
        alert('Please fill all required fields before previewing.');
        return;
    }
    if(endDateInput.value < startDateInput.value) {
        alert('End date cannot be earlier than start date.');
        return;
    }

    // Get selected text for employee and leave type
    const empText = empSelect.options[empSelect.selectedIndex].text;
    const leaveTypeText = leaveTypeSelect.options[leaveTypeSelect.selectedIndex].text;

    // Populate modal spans
    document.getElementById('previewEmployee').textContent = empText;
    document.getElementById('previewLeaveType').textContent = leaveTypeText;
    document.getElementById('previewStartDate').textContent = startDateInput.value;
    document.getElementById('previewEndDate').textContent = endDateInput.value;
    document.getElementById('previewReason').textContent = reasonInput.value || '(No reason provided)';

    // Show preview modal
    previewModal.show();
});

document.getElementById('confirmSubmitBtn').addEventListener('click', () => {
    previewModal.hide();
    confirmModal.show();
});

document.getElementById('finalSubmitBtn').addEventListener('click', () => {
    // Submit the form
    document.getElementById('leaveForm').submit();
});
</script>

</body>
</html>
