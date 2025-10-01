<?php
require 'db.php'; // use your db.php for DB connection
require 'vendor/autoload.php'; // PhpSpreadsheet

use PhpOffice\PhpSpreadsheet\IOFactory;

// Path to uploaded file (update this if you use an upload form)
$inputFileName = 'uploads/attendance.xlsx'; // example path

try {
    $spreadsheet = IOFactory::load($inputFileName);
    $sheet = $spreadsheet->getActiveSheet();
    $rows = $sheet->toArray();

    // Start from row 1 (skip headers in row 0)
    for ($i = 1; $i < count($rows); $i++) {
        $row = $rows[$i];

        $employee_id = trim($row[0]);
        $employee_name = trim($row[1]);
        $attendance_date = date('Y-m-d', strtotime($row[2]));
        $time_in = date('H:i:s', strtotime($row[3]));
        $time_out = date('H:i:s', strtotime($row[4]));
        $total_hours = floatval($row[5]);

        // Prepare and execute insert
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

    echo "✅ Attendance import completed successfully.";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
