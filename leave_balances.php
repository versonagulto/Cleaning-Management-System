<?php
require 'db.php';

$employees = $pdo->query("SELECT id, name FROM employees ORDER BY name")->fetchAll();
$leave_types = $pdo->query("SELECT id, name FROM leave_types ORDER BY name")->fetchAll();

$stmt = $pdo->query("
    SELECT lb.id, e.name AS employee_name, lt.name AS leave_type_name, lb.balance_days, lb.employee_id, lb.leave_type_id
    FROM leave_balances lb
    JOIN employees e ON lb.employee_id = e.id
    JOIN leave_types lt ON lb.leave_type_id = lt.id
    ORDER BY e.name, lt.name
");
$balances = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Leave Balances with Modals</title>
    <!-- Bootstrap CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
    <style>
        body {
            background: #f5f6fa;
            min-height: 100vh;
        }
        nav a {
            margin-right: 15px;
            font-weight: 600;
            color: #273c75;
            text-decoration: none;
        }
        nav a:hover {
            text-decoration: underline;
        }
        .container {
            max-width: 1100px;
        }
        .card {
            box-shadow: 0 2px 12px rgba(0,0,0,0.1);
            border-radius: 0.5rem;
        }
        #print-btn {
            background: #273c75;
        }
        #print-btn:hover {
            background: #40739e;
        }
        @media print {
            nav, #print-btn, #addBalanceBtn, .edit-btn {
                display: none !important;
            }
            table {
                font-size: 12pt;
            }
        }
        .edit-btn {
            cursor: pointer;
            color: #0d6efd;
        }
        .edit-btn:hover {
            color: #0a58ca;
        }
    </style>
</head>
<body>

<nav class="bg-white shadow-sm py-3 px-4 mb-4">
    <a href="leave-dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
    <a href="leave_types.php"><i class="bi bi-card-list"></i> Leave Types</a>
    <a href="add_leave.php"><i class="bi bi-calendar-plus"></i> Add Leave</a>
    <a href="leave_balances.php" class="text-primary"><i class="bi bi-journal-text"></i> Leave Balances</a>
</nav>

<div class="container">
    <h1 class="mb-4 text-primary"><i class="bi bi-journal-text"></i> Leave Balances</h1>

    <button id="print-btn" class="btn btn-primary mb-4"><i class="bi bi-printer"></i> Print Leave Balances</button>
    <button id="addBalanceBtn" class="btn btn-success mb-4"><i class="bi bi-plus-circle"></i> Add New Balance</button>

    <div class="card p-4 bg-white">
        <h4 class="mb-3"><i class="bi bi-table"></i> Current Balances</h4>
        <div class="table-responsive">
            <table id="balances-table" class="table table-striped align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Employee</th>
                        <th>Leave Type</th>
                        <th>Balance Days</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($balances as $balance): ?>
                        <tr data-id="<?= $balance['id'] ?>"
                            data-employee-id="<?= $balance['employee_id'] ?>"
                            data-leave-type-id="<?= $balance['leave_type_id'] ?>"
                            data-balance-days="<?= $balance['balance_days'] ?>">
                            <td><?= htmlspecialchars($balance['employee_name']) ?></td>
                            <td><?= htmlspecialchars($balance['leave_type_name']) ?></td>
                            <td><?= htmlspecialchars($balance['balance_days']) ?></td>
                            <td>
                                <i class="bi bi-pencil-square edit-btn" title="Edit Balance"></i>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="balanceModal" tabindex="-1" aria-labelledby="balanceModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form id="modal-balance-form" class="modal-content needs-validation" novalidate>
      <div class="modal-header">
        <h5 class="modal-title" id="balanceModalLabel">Add / Edit Leave Balance</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
          <input type="hidden" id="balance_id" name="balance_id" value="">
          <div class="mb-3">
              <label for="modal_employee_id" class="form-label">Employee</label>
              <select class="form-select" id="modal_employee_id" name="employee_id" required>
                  <option value="">Select Employee</option>
                  <?php foreach ($employees as $emp): ?>
                      <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['name']) ?></option>
                  <?php endforeach; ?>
              </select>
              <div class="invalid-feedback">Please select an employee.</div>
          </div>

          <div class="mb-3">
              <label for="modal_leave_type_id" class="form-label">Leave Type</label>
              <select class="form-select" id="modal_leave_type_id" name="leave_type_id" required>
                  <option value="">Select Leave Type</option>
                  <?php foreach ($leave_types as $lt): ?>
                      <option value="<?= $lt['id'] ?>"><?= htmlspecialchars($lt['name']) ?></option>
                  <?php endforeach; ?>
              </select>
              <div class="invalid-feedback">Please select a leave type.</div>
          </div>

          <div class="mb-3">
              <label for="modal_balance_days" class="form-label">Balance Days</label>
              <input type="number" class="form-control" id="modal_balance_days" name="balance_days" min="0" required>
              <div class="invalid-feedback">Please enter balance days (0 or more).</div>
          </div>

          <div id="modal_message" class="mt-2"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Save</button>
      </div>
    </form>
  </div>
</div>

<!-- Bootstrap JS Bundle (includes Popper for modals/tooltips) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
(() => {
    const balanceModal = new bootstrap.Modal(document.getElementById('balanceModal'));
    const modalForm = document.getElementById('modal-balance-form');
    const modalTitle = document.getElementById('balanceModalLabel');
    const modalMessage = document.getElementById('modal_message');

    const balanceIdInput = document.getElementById('balance_id');
    const employeeSelect = document.getElementById('modal_employee_id');
    const leaveTypeSelect = document.getElementById('modal_leave_type_id');
    const balanceDaysInput = document.getElementById('modal_balance_days');

    const addBalanceBtn = document.getElementById('addBalanceBtn');
    const balancesTable = document.getElementById('balances-table');

    // Open modal for adding new balance
    addBalanceBtn.addEventListener('click', () => {
        modalTitle.textContent = 'Add New Leave Balance';
        modalMessage.textContent = '';
        modalMessage.className = '';
        balanceIdInput.value = '';
        employeeSelect.value = '';
        leaveTypeSelect.value = '';
        balanceDaysInput.value = '';
        modalForm.classList.remove('was-validated');
        balanceModal.show();
    });

    // Open modal for editing balance
    balancesTable.querySelectorAll('.edit-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const tr = e.target.closest('tr');
            modalTitle.textContent = 'Edit Leave Balance';
            modalMessage.textContent = '';
            modalMessage.className = '';
            balanceIdInput.value = tr.dataset.id;
            employeeSelect.value = tr.dataset.employeeId;
            leaveTypeSelect.value = tr.dataset.leaveTypeId;
            balanceDaysInput.value = tr.dataset.balanceDays;
            modalForm.classList.remove('was-validated');
            balanceModal.show();
        });
    });

    // Handle form submit with validation and AJAX
    modalForm.addEventListener('submit', e => {
        e.preventDefault();
        e.stopPropagation();

        if (!modalForm.checkValidity()) {
            modalForm.classList.add('was-validated');
            return;
        }

        modalMessage.textContent = '';
        modalMessage.className = '';

        const formData = new FormData(modalForm);

        fetch('update_leave_balance.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if(data.success){
                modalMessage.className = 'text-success';
                modalMessage.textContent = data.message;

                // Update or add row in table
                const tbody = balancesTable.querySelector('tbody');
                let row = [...tbody.rows].find(r => r.dataset.id === data.id.toString());

                if(row){
                    // Update existing row
                    row.dataset.employeeId = data.employee_id;
                    row.dataset.leaveTypeId = data.leave_type_id;
                    row.dataset.balanceDays = data.balance_days;
                    row.cells[0].textContent = data.employee_name;
                    row.cells[1].textContent = data.leave_type_name;
                    row.cells[2].textContent = data.balance_days;
                } else {
                    // Add new row
                    const newRow = tbody.insertRow();
                    newRow.dataset.id = data.id;
                    newRow.dataset.employeeId = data.employee_id;
                    newRow.dataset.leaveTypeId = data.leave_type_id;
                    newRow.dataset.balanceDays = data.balance_days;

                    newRow.insertCell(0).textContent = data.employee_name;
                    newRow.insertCell(1).textContent = data.leave_type_name;
                    newRow.insertCell(2).textContent = data.balance_days;
                    const actionsCell = newRow.insertCell(3);
                    actionsCell.innerHTML = '<i class="bi bi-pencil-square edit-btn" title="Edit Balance" style="cursor:pointer; color:#0d6efd;"></i>';

                    // Add event listener to new edit button
                    actionsCell.querySelector('.edit-btn').addEventListener('click', () => {
                        modalTitle.textContent = 'Edit Leave Balance';
                        modalMessage.textContent = '';
                        modalMessage.className = '';
                        balanceIdInput.value = data.id;
                        employeeSelect.value = data.employee_id;
                        leaveTypeSelect.value = data.leave_type_id;
                        balanceDaysInput.value = data.balance_days;
                        modalForm.classList.remove('was-validated');
                        balanceModal.show();
                    });
                }

                // Close modal after a short delay
                setTimeout(() => {
                    balanceModal.hide();
                }, 1200);
            } else {
                modalMessage.className = 'text-danger';
                modalMessage.textContent = data.message;
            }
        })
        .catch(err => {
            modalMessage.className = 'text-danger';
            modalMessage.textContent = 'Error: ' + err;
        });
    });
})();
</script>

</body>
</html>
