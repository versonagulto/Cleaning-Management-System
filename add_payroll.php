<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php';

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id = $_POST['employee_id'];
    $month = $_POST['month'];
    $basic = $_POST['basic_salary'];
    $others = $_POST['others'];
    $deductions = $_POST['deductions'];
    $loan = $_POST['loan_deduction'];
    $overtime = $_POST['overtime_amount'];
    $net = $_POST['net_salary'];
    $status = $_POST['status'];

    // Validate employee exists
    $checkEmp = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE id = ?");
    $checkEmp->execute([$employee_id]);
    if ($checkEmp->fetchColumn() == 0) {
        $error = "Invalid employee selected.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO payroll 
            (employee_id, month, basic_salary, others, deductions, loan_deduction, overtime_amount, net_salary, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$employee_id, $month, $basic, $others, $deductions, $loan, $overtime, $net, $status]);
        $success = true;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Add Payroll | HRM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
    <style>
        body { background: #f8f9fa; }
        .card { border-radius: 12px; box-shadow: 0 0 25px rgba(0, 0, 0, 0.06); }
        .form-label { font-weight: 500; }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10">
            <div class="card p-4">
                <h3 class="text-center mb-4 text-primary">Add Payroll Record</h3>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php elseif ($success): ?>
                    <div class="alert alert-success">✅ Payroll added successfully! <a href="payroll.php">View Payroll Summary</a></div>
                <?php endif; ?>

                <form method="POST" class="row g-3" oninput="calculateNet()">
                    <div class="col-md-12">
                        <label class="form-label">Employee</label>
                        <select name="employee_id" class="form-select" required>
                            <option value="">Select employee</option>
                            <?php
                            $emps = $pdo->query("SELECT id, name FROM employees WHERE status = 'Active' ORDER BY name");
                            foreach ($emps as $emp) {
                                $selected = (isset($_POST['employee_id']) && $_POST['employee_id'] == $emp['id']) ? 'selected' : '';
                                echo "<option value='{$emp['id']}' $selected>" . htmlspecialchars($emp['name']) . "</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Payroll Month</label>
                        <input type="month" name="month" class="form-control" value="<?= isset($_POST['month']) ? htmlspecialchars($_POST['month']) : '' ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="Pending" <?= (isset($_POST['status']) && $_POST['status'] === 'Pending') ? 'selected' : '' ?>>Pending</option>
                            <option value="Paid" <?= (isset($_POST['status']) && $_POST['status'] === 'Paid') ? 'selected' : '' ?>>Paid</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Basic Salary (AED)</label>
                        <input type="number" step="0.01" name="basic_salary" id="basic" class="form-control" value="<?= isset($_POST['basic_salary']) ? htmlspecialchars($_POST['basic_salary']) : '' ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Others (Allowances) (AED)</label>
                        <input type="number" step="0.01" name="others" id="others" class="form-control" value="<?= isset($_POST['others']) ? htmlspecialchars($_POST['others']) : '0' ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Deductions (AED)</label>
                        <input type="number" step="0.01" name="deductions" id="deductions" class="form-control" value="<?= isset($_POST['deductions']) ? htmlspecialchars($_POST['deductions']) : '0' ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Loan Deduction (AED)</label>
                        <input type="number" step="0.01" name="loan_deduction" id="loan" class="form-control" value="<?= isset($_POST['loan_deduction']) ? htmlspecialchars($_POST['loan_deduction']) : '0' ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Overtime Amount (AED)</label>
                        <input type="number" step="0.01" name="overtime_amount" id="overtime" class="form-control" value="<?= isset($_POST['overtime_amount']) ? htmlspecialchars($_POST['overtime_amount']) : '0' ?>" required>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Net Salary (AED)</label>
                        <input type="number" step="0.01" name="net_salary" id="net_salary" class="form-control bg-light" readonly required value="<?= isset($_POST['net_salary']) ? htmlspecialchars($_POST['net_salary']) : '' ?>">
                    </div>

                    <div class="col-12 text-center mt-3">
                        <button type="submit" class="btn btn-primary px-5">
                            <i class="bi bi-save me-1"></i> Save Payroll
                        </button>
                        <a href="payroll.php" class="btn btn-outline-secondary ms-2">Back to Payroll</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function calculateNet() {
    const basic = parseFloat(document.getElementById('basic').value) || 0;
    const others = parseFloat(document.getElementById('others').value) || 0;
    const deductions = parseFloat(document.getElementById('deductions').value) || 0;
    const loan = parseFloat(document.getElementById('loan').value) || 0;
    const overtime = parseFloat(document.getElementById('overtime').value) || 0;

    const net = basic + others + overtime - deductions - loan;
    document.getElementById('net_salary').value = net.toFixed(2);
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
