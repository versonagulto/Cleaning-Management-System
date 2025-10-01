<?php
require 'db.php';
header('Content-Type: application/json');

$employee_id = intval($_POST['employee_id'] ?? 0);
$leave_type_id = intval($_POST['leave_type_id'] ?? 0);
$balance_days = intval($_POST['balance_days'] ?? -1);

if (!$employee_id || !$leave_type_id || $balance_days < 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid input.']);
    exit;
}

$stmt = $pdo->prepare("SELECT name FROM employees WHERE id = ?");
$stmt->execute([$employee_id]);
$employee = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT name FROM leave_types WHERE id = ?");
$stmt->execute([$leave_type_id]);
$leave_type = $stmt->fetchColumn();

if (!$employee || !$leave_type) {
    echo json_encode(['success' => false, 'message' => 'Employee or Leave Type not found.']);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM leave_balances WHERE employee_id = ? AND leave_type_id = ?");
$stmt->execute([$employee_id, $leave_type_id]);
$existing = $stmt->fetch();

try {
    if ($existing) {
        $stmt = $pdo->prepare("UPDATE leave_balances SET balance_days = ? WHERE id = ?");
        $stmt->execute([$balance_days, $existing['id']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO leave_balances (employee_id, leave_type_id, balance_days) VALUES (?, ?, ?)");
        $stmt->execute([$employee_id, $leave_type_id, $balance_days]);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Leave balance saved successfully.',
        'employee_name' => $employee,
        'leave_type_name' => $leave_type,
        'balance_days' => $balance_days
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
