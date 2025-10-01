<?php
session_start();
require 'db.php';

if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    echo json_encode(['success' => false]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['balance_id'], $_POST['balance_days'])) {
    $balance_id = intval($_POST['balance_id']);
    $balance_days = max(0, intval($_POST['balance_days'])); // prevent negative

    $stmt = $pdo->prepare("UPDATE leave_balances SET balance_days = ? WHERE id = ?");
    $success = $stmt->execute([$balance_days, $balance_id]);

    echo json_encode(['success' => $success]);
    exit;
}

echo json_encode(['success' => false]);
