<?php
require 'db.php';

header('Content-Type: application/json');

$id = $_POST['id'] ?? null;
$basic_salary = $_POST['basic_salary'] ?? null;
$allowances = $_POST['allowances'] ?? null;
$deductions = $_POST['deductions'] ?? null;
$loan_deduction = $_POST['loan_deduction'] ?? null;
$overtime_hours = $_POST['overtime_hours'] ?? null;

if (!$id) {
    echo json_encode(['success' => false, 'error' => 'Missing payroll ID.']);
    exit;
}

// Validate and sanitize inputs (basic)
$basic_salary = filter_var($basic_salary, FILTER_VALIDATE_FLOAT);
$allowances = filter_var($allowances, FILTER_VALIDATE_FLOAT);
$deductions = filter_var($deductions, FILTER_VALIDATE_FLOAT);
$loan_deduction = filter_var($loan_deduction, FILTER_VALIDATE_FLOAT);
$overtime_hours = filter_var($overtime_hours, FILTER_VALIDATE_FLOAT);

if ($basic_salary === false || $allowances === false || $deductions === false || $loan_deduction === false || $overtime_hours === false) {
    echo json_encode(['success' => false, 'error' => 'Invalid number format in inputs.']);
    exit;
}

// Fetch the current payroll record to get overtime_rate and employee_id (or hardcode overtime_rate)
$stmt = $pdo->prepare("SELECT * FROM payroll WHERE id = ?");
$stmt->execute([$id]);
$payroll = $stmt->fetch();

if (!$payroll) {
    echo json_encode(['success' => false, 'error' => 'Payroll entry not found.']);
    exit;
}

// Define overtime rate (could be a fixed value or fetched from DB or employee record)
$overtime_rate = 20.00; // Example AED per hour, adjust as needed

// Calculate new net salary:
// Example formula:
// net_salary = basic_salary + allowances + (overtime_hours * overtime_rate) - deductions - loan_deduction
$net_salary = $basic_salary + $allowances + ($overtime_hours * $overtime_rate) - $deductions - $loan_deduction;
$net_salary = max(0, $net_salary); // prevent negative net salary

// Update payroll record
$updateStmt = $pdo->prepare("
    UPDATE payroll SET 
        basic_salary = ?,
        allowances = ?,
        deductions = ?,
        loan_deduction = ?,
        overtime_hours = ?,
        net_salary = ?
    WHERE id = ?
");

$updated = $updateStmt->execute([
    $basic_salary,
    $allowances,
    $deductions,
    $loan_deduction,
    $overtime_hours,
    $net_salary,
    $id
]);

if ($updated) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to update payroll entry.']);
}
