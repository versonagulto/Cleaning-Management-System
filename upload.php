<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php';
require_once 'src/Bootstrap.php'; // No Composer needed

use PhpOffice\PhpSpreadsheet\IOFactory;

if (isset($_FILES['attendance_file']) && $_FILES['attendance_file']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/';
    $filename = basename($_FILES['attendance_file']['name']);
    $targetFile = $uploadDir . time() . '_' . $filename;

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    if (move_uploaded_file($_FILES['attendance_file']['tmp_name'], $targetFile)) {
        try {
            $spreadsheet = IOFactory::load($targetFile);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];

                $employee_id = trim($row[0]);
                $employee_name = trim($row[1]);
                $attendance_date = date('Y-m-d', strtotime($row[2]));
                $time_in = date('H:i:s', strtotime($row[3]));
                $time_out = date('H:i:s', strtotime($row[4]));
                $total_hours = floatval($row[5]);

                $stmt = $pdo->prepare("
                    INSERT INTO attendance (employee_id, employee_name, attendance_date, time_in, time_out, total_hours)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $employee_id,
                    $employee_name,
                    $attendance_date,
                    $time_in,
                    $time_out,
                    $total_hours
                ]);
            }

            echo "✅ File uploaded and attendance data imported successfully!";
        } catch (Exception $e) {
            echo "❌ Failed to import data: " . $e->getMessage();
        }
    } else {
        echo "❌ Failed to move uploaded file.";
    }
} else {
    echo "❌ No file uploaded or upload error.";
}
