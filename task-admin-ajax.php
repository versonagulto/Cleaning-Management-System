<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(['success'=>false, 'message'=>'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? '';
$id = intval($_POST['id'] ?? 0);

if (!$id) {
    echo json_encode(['success'=>false, 'message'=>'Invalid task ID']);
    exit;
}

try {
    if ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM task WHERE id=?");
        $stmt->execute([$id]);
        echo json_encode(['success'=>true]);
    } elseif ($action === 'complete') {
        $stmt = $pdo->prepare("UPDATE task SET status='Completed' WHERE id=?");
        $stmt->execute([$id]);
        echo json_encode(['success'=>true]);
    } else {
        echo json_encode(['success'=>false, 'message'=>'Unknown action']);
    }
} catch (PDOException $e) {
    echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
}
