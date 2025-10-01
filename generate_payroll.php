<?php
require 'db.php';
ini_set('display_errors', 1);
error_reporting(E_ALL);

$month = $_GET['month'] ?? date('Y-m');

$default_basic_salary = 3000;
$default_allowances = 500;
$overtime_rate = 25; // AED per hour
$working_days = 22;

// Fetch all active employees with their attendance summary
$sql = "
SELECT e.id, e.name,
    (
        SELECT COUNT(DISTINCT a.date)
        FROM attendance_logs a
        WHERE a.employee_id = e.id AND DATE_FORMAT(a.date, '%Y-%m') = :month
    ) AS present_days,
    (
        SELECT SUM(a.total_hours)
        FROM attendance_logs a
        WHERE a.employee_id = e.id AND DATE_FORMAT(a.date, '%Y-%m') = :month2
    ) AS total_hours
FROM employees e
WHERE e.status = 'Active'
";

$stmt = $pdo->prepare($sql);
$stmt->execute(['month' => $month, 'month2' => $month]);
$employees = $stmt->fetchAll();

foreach ($employees as $row) {
    $emp_id = $row['id'];
    $present_days = (int)($row['present_days'] ?? 0);
    $total_hours = (float)($row['total_hours'] ?? 0);

    $basic_salary = $default_basic_salary;
    $allowances = $default_allowances;
    $loan_deduction = 0;

    $absent_days = max(0, $working_days - $present_days);
    $deduction_absent = ($basic_salary / $working_days) * $absent_days;

    $expected_hours = $present_days * 8;
    $overtime_hours = max(0, $total_hours - $expected_hours);
    $overtime_pay = $overtime_hours * $overtime_rate;

    $deductions = $deduction_absent + $loan_deduction;
    $net_salary = ($basic_salary + $allowances + $overtime_pay) - $deductions;

    // Insert or Update payroll
    $check = $pdo->prepare("SELECT id FROM payroll WHERE employee_id = ? AND month = ?");
    $check->execute([$emp_id, $month]);
    $exists = $check->fetchColumn();

    if ($exists) {
        $update = $pdo->prepare("UPDATE payroll 
            SET basic_salary = ?, allowances = ?, deductions = ?, loan_deduction = ?, overtime_hours = ?, net_salary = ?, status = 'Pending'
            WHERE employee_id = ? AND month = ?");
        $update->execute([
            $basic_salary, $allowances, $deductions, $loan_deduction,
            $overtime_hours, $net_salary, $emp_id, $month
        ]);
    } else {
        $insert = $pdo->prepare("INSERT INTO payroll 
            (employee_id, month, basic_salary, allowances, deductions, loan_deduction, overtime_hours, net_salary)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $insert->execute([
            $emp_id, $month, $basic_salary, $allowances, $deductions,
            $loan_deduction, $overtime_hours, $net_salary
        ]);
    }
}

echo "✅ Payroll generated for <strong>$month</strong> successfully.";
