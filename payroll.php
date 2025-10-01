<?php
require 'db.php';

// Get month filter from GET param (format 'YYYY-MM'), validate it
$monthFilter = $_GET['month'] ?? '';
$monthFilter = preg_match('/^\d{4}-\d{2}$/', $monthFilter) ? $monthFilter : '';

// Fetch payroll summary with optional month filter
$query = "SELECT month, COUNT(*) AS total_employees, SUM(net_salary) AS total_net_salary FROM payroll";
$params = [];
if ($monthFilter) {
    $query .= " WHERE month = ?";
    $params[] = $monthFilter;
}
$query .= " GROUP BY month ORDER BY month DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$payrolls = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals for displayed rows
$totalEmployeesSum = 0;
$totalNetSalarySum = 0;
foreach ($payrolls as $row) {
    $totalEmployeesSum += $row['total_employees'];
    $totalNetSalarySum += $row['total_net_salary'];
}

// Get statuses present per month for status summary (filtered by month if set)
$statusQuery = "SELECT month, GROUP_CONCAT(DISTINCT status ORDER BY FIELD(status, 'Pending', 'Approved', 'Paid') SEPARATOR ', ') AS statuses FROM payroll";
$statusParams = [];
if ($monthFilter) {
    $statusQuery .= " WHERE month = ?";
    $statusParams[] = $monthFilter;
}
$statusQuery .= " GROUP BY month";

$statusStmt = $pdo->prepare($statusQuery);
$statusStmt->execute($statusParams);
$statusPerMonth = $statusStmt->fetchAll(PDO::FETCH_KEY_PAIR); // month => statuses string

// AJAX: Modal payroll details
if (isset($_GET['modal_month'])) {
    $modal_month = $_GET['modal_month'];
    $modal_stmt = $pdo->prepare("SELECT p.*, e.name, e.emp_code, e.designation FROM payroll p 
                                 JOIN employees e ON p.employee_id = e.id 
                                 WHERE p.month = ?");
    $modal_stmt->execute([$modal_month]);
    echo json_encode($modal_stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Payroll Summary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
    <style>
        body { background-color: #f5f7fa; }
        .container { margin-top: 40px; max-width: 1100px; }
        .card { border-radius: 12px; padding: 25px; }
        .btn-icon { display: inline-flex; align-items: center; gap: 6px; }
        .amount, .amount-total {
            text-align: right;
            font-weight: 600;
            white-space: nowrap;
        }
        .modal-lg { max-width: 900px; }
        .logo-print { width: 120px; margin-bottom: 20px; }
        tfoot tr {
            background-color: #e9ecef;
            font-weight: 700;
            font-size: 1rem;
        }
        @media print {
            .no-print { display: none !important; }
            .container { margin: 0; width: 100%; }
            .card { border: none; padding: 0; }
            .signature-line {
                margin-top: 100px;
                display: flex;
                justify-content: space-between;
            }
            .signature-line div {
                width: 30%;
                text-align: center;
                border-top: 1px solid #000;
                padding-top: 6px;
                font-weight: bold;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="text-center mb-4">
        <img src="assets/logo.png" alt="Company Logo" class="logo-print" />
    </div>

    <h2 class="text-center mb-4"><i class="bi bi-cash-coin me-1"></i> Payroll Summary</h2>

    <!-- Back to HRM Dashboard Button -->
    <div class="mb-3">
        <a href="hrm-dashboard.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to HRM Dashboard
        </a>
    </div>

    <div class="card shadow">
        <form class="row g-3 mb-3 no-print" method="get" action="payroll.php">
            <div class="col-md-4">
                <label for="month" class="form-label">Filter by Month</label>
                <input
                    type="month"
                    name="month"
                    id="month"
                    class="form-control"
                    value="<?= htmlspecialchars($monthFilter) ?>"
                    onchange="this.form.submit()"
                />
            </div>
            <div class="col-md-8 d-flex align-items-end justify-content-end gap-2">
                <a href="add_payroll.php" class="btn btn-success btn-icon no-print">
                    <i class="bi bi-plus-circle"></i> Add Payroll
                </a>
                <button onclick="window.print()" type="button" class="btn btn-outline-dark no-print">
                    <i class="bi bi-printer"></i> Print Summary
                </button>
            </div>
        </form>

        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Month</th>
                    <th class="text-center">Total Employees</th>
                    <th class="amount">Total Net Salary</th>
                    <th class="text-center">Status</th>
                    <th class="no-print text-center">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($payrolls): ?>
                <?php foreach ($payrolls as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['month']) ?></td>
                        <td class="text-center"><?= htmlspecialchars($row['total_employees']) ?></td>
                        <td class="amount">AED <?= number_format($row['total_net_salary'], 2) ?></td>
                        <td class="text-center">
                            <?php
                                $statuses = $statusPerMonth[$row['month']] ?? 'N/A';
                                $statusBadges = [];
                                foreach (explode(', ', $statuses) as $s) {
                                    $color = match(trim($s)) {
                                        'Paid' => 'success',
                                        'Approved' => 'info',
                                        'Pending' => 'warning',
                                        default => 'secondary',
                                    };
                                    $statusBadges[] = "<span class='badge bg-{$color}'>" . htmlspecialchars($s) . "</span>";
                                }
                                echo implode(' ', $statusBadges);
                            ?>
                        </td>
                        <td class="no-print text-center">
                            <button
                                class="btn btn-outline-primary btn-sm btn-icon"
                                data-bs-toggle="modal"
                                data-bs-target="#payrollModal"
                                data-month="<?= htmlspecialchars($row['month']) ?>"
                            >
                                <i class="bi bi-eye-fill"></i> View
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">No records found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td>Total</td>
                    <td class="text-center"><?= $totalEmployeesSum ?></td>
                    <td class="amount-total">AED <?= number_format($totalNetSalarySum, 2) ?></td>
                    <td></td>
                    <td class="no-print"></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="signature-line print-only mt-5">
        <div>HR Department</div>
        <div>Finance Manager</div>
    </div>
</div>

<!-- Payroll Details Modal -->
<div class="modal fade" id="payrollModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content shadow-sm">
            <div class="modal-header">
                <h5 class="modal-title">Payroll Details for <span id="modalMonth"></span></h5>
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Close"
                ></button>
            </div>
            <div class="modal-body">
                <table class="table table-sm table-bordered">
                    <thead>
                        <tr>
                            <th>Emp Code</th>
                            <th>Name</th>
                            <th>Designation</th>
                            <th>Basic</th>
                            <th>Others</th>
                            <th>Deductions</th>
                            <th>Loan</th>
                            <th>Overtime</th>
                            <th>Net Salary</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="modalBody">
                        <tr>
                            <td colspan="11" class="text-center">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap & Icons -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('payrollModal').addEventListener('show.bs.modal', function(event) {
    const button = event.relatedTarget;
    const month = button.getAttribute('data-month');
    document.getElementById('modalMonth').innerText = month;
    const tbody = document.getElementById('modalBody');

    fetch(`payroll.php?modal_month=${encodeURIComponent(month)}`)
        .then(res => res.json())
        .then(data => {
            if (!data.length) {
                tbody.innerHTML = '<tr><td colspan="11" class="text-center text-muted">No data found.</td></tr>';
                return;
            }
            tbody.innerHTML = data.map(emp => `
                <tr>
                    <td>${emp.emp_code}</td>
                    <td>${emp.name}</td>
                    <td>${emp.designation}</td>
                    <td>AED ${isNaN(parseFloat(emp.basic_salary)) ? '0.00' : parseFloat(emp.basic_salary).toFixed(2)}</td>
                    <td>AED ${isNaN(parseFloat(emp.others)) ? '0.00' : parseFloat(emp.others).toFixed(2)}</td>
                    <td>AED ${isNaN(parseFloat(emp.deductions)) ? '0.00' : parseFloat(emp.deductions).toFixed(2)}</td>
                    <td>AED ${isNaN(parseFloat(emp.loan_deduction)) ? '0.00' : parseFloat(emp.loan_deduction).toFixed(2)}</td>
                    <td>AED ${isNaN(parseFloat(emp.overtime_amount)) ? '0.00' : parseFloat(emp.overtime_amount).toFixed(2)}</td>
                    <td><strong>AED ${isNaN(parseFloat(emp.net_salary)) ? '0.00' : parseFloat(emp.net_salary).toFixed(2)}</strong></td>
                    <td><span class="badge bg-${emp.status === 'Paid' ? 'success' : (emp.status === 'Approved' ? 'info' : 'warning')}">${emp.status}</span></td>
                    <td>
                        <a href="payslip.php?employee_id=${emp.employee_id}&month=${encodeURIComponent(emp.month)}" target="_blank" class="btn btn-sm btn-outline-dark mb-1">
                            <i class="bi bi-printer-fill"></i> Payslip
                        </a><br/>
                        <button class="btn btn-sm btn-success mb-1" onclick="approvePayroll(${emp.id})">Approve</button>
                        <button class="btn btn-sm btn-primary mb-1" onclick="editPayroll(${emp.id}, ${JSON.stringify(emp).replace(/"/g, '&quot;')})">Edit</button>
                        <button class="btn btn-sm btn-danger" onclick="deletePayroll(${emp.id})">Delete</button>
                    </td>
                </tr>
            `).join('');
        })
        .catch(err => {
            tbody.innerHTML = '<tr><td colspan="11" class="text-danger text-center">Error loading data.</td></tr>';
            console.error(err);
        });
});

function approvePayroll(id) {
    if (!confirm('Are you sure you want to approve this payroll entry?')) return;

    fetch('approve_payroll.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'id=' + encodeURIComponent(id)
    })
    .then(res => res.json())
    .then(response => {
        if (response.success) {
            alert("Payroll approved successfully.");
            location.reload();
        } else {
            alert("Failed to approve: " + (response.error || "Unknown error"));
        }
    })
    .catch(err => {
        alert("Request failed: " + err);
    });
}

function deletePayroll(id) {
    if (!confirm('Are you sure you want to delete this payroll entry?')) return;

    fetch('delete_payroll.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'id=' + encodeURIComponent(id)
    })
    .then(res => res.json())
    .then(response => {
        if (response.success) {
            alert("Deleted successfully.");
            location.reload();
        } else {
            alert("Failed to delete: " + (response.error || "Unknown error"));
        }
    })
    .catch(error => {
        alert("Request failed: " + error);
    });
}

function editPayroll(id, entry) {
    // Your edit modal code here if you implement editing
    alert("Edit functionality not implemented in this snippet.");
}
</script>
</body>
</html>
