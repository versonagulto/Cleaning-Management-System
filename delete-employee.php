<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($id > 0) {
        // Get employee photo to delete file
        $stmt = $pdo->prepare("SELECT photo FROM employees WHERE id = ?");
        $stmt->execute([$id]);
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($employee) {
            // Delete photo file if exists
            if ($employee['photo']) {
                $photoPath = __DIR__ . '/uploads/' . $employee['photo'];
                if (file_exists($photoPath)) {
                    unlink($photoPath);
                }
            }

            // Delete employee record
            $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
            $stmt->execute([$id]);
        }
    }
}

// Redirect back to employees list
header("Location: employees.php");
exit;
