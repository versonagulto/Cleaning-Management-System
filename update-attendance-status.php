<?php
require 'db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $status = $_POST['status'];

    if (in_array($status, ['Present', 'Late', 'On Leave', 'Absent'])) {
        $stmt = $pdo->prepare("UPDATE attendance_logs SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
    }
}
header("Location: attendance-logs.php");
exit();
