<?php
require 'vendor/autoload.php';
require 'db.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Validate inputs (same as reports.php)
$start_date = htmlspecialchars($_GET['start_date'] ?? '');
$end_date = htmlspecialchars($_GET['end_date'] ?? '');
$filter_staff_id = filter_input(INPUT_GET, 'staff_id', FILTER_VALIDATE_INT) ?? 0;

$where = [];
$params = [];
if ($start_date) {
    $where[] = "b.booking_date >= :start_date";
    $params[':start_date'] = $start_date;
}
if ($end_date) {
    $where[] = "b.booking_date <= :end_date";
    $params[':end_date'] = $end_date;
}
if ($filter_staff_id) {
    $where[] = "EXISTS (SELECT 1 FROM staff_schedule ss2 WHERE ss2.booking_id = b.id AND ss2.staff_id = :staff_id)";
    $params[':staff_id'] = $filter_staff_id;
}
$where_sql = $where ? "WHERE " . implode(' AND ', $where) : "";

// Fetch bookings summary
$sqlOverall = <<<SQL
SELECT
    COUNT(DISTINCT b.id) AS total_bookings,
    IFNULL(SUM(TIMESTAMPDIFF(MINUTE,b.start_time,b.end_time))/60,0) AS total_hours,
    IFNULL(SUM(s.price),0) AS total_revenue
FROM bookings b
LEFT JOIN services s ON s.id=b.service_id
$where_sql
SQL;
$stmtO = $pdo->prepare($sqlOverall);
$stmtO->execute($params);
$overall = $stmtO->fetch();

// Fetch staff performance
$sqlStaff = <<<SQL
SELECT
    st.name,
    COUNT(DISTINCT b.id) AS bookings_count,
    IFNULL(SUM(TIMESTAMPDIFF(MINUTE,b.start_time,b.end_time))/60,0) AS hours_sum,
    IFNULL(SUM(s.price),0) AS revenue_sum
FROM staff st
LEFT JOIN staff_schedule ss ON ss.staff_id=st.id
LEFT JOIN bookings b ON b.id=ss.booking_id
LEFT JOIN services s ON s.id=b.service_id
$where_sql
GROUP BY st.id
ORDER BY st.name
SQL;
$stmtS = $pdo->prepare($sqlStaff);
$stmtS->execute($params);
$staffStats = $stmtS->fetchAll(PDO::FETCH_ASSOC);

// Create Spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$sheet->setTitle('Report Summary');

// Header
$sheet->setCellValue('A1', 'Total Bookings');
$sheet->setCellValue('B1', 'Total Hours');
$sheet->setCellValue('C1', 'Total Revenue (AED)');

$sheet->setCellValue('A2', $overall['total_bookings']);
$sheet->setCellValue('B2', number_format($overall['total_hours'], 2));
$sheet->setCellValue('C2', number_format($overall['total_revenue'], 2));

// Staff Performance Table Header
$sheet->setCellValue('A4', 'Staff Name');
$sheet->setCellValue('B4', 'Bookings Count');
$sheet->setCellValue('C4', 'Hours Sum');
$sheet->setCellValue('D4', 'Revenue Sum (AED)');

$row = 5;
foreach ($staffStats as $staff) {
    $sheet->setCellValue("A$row", $staff['name']);
    $sheet->setCellValue("B$row", $staff['bookings_count']);
    $sheet->setCellValue("C$row", number_format($staff['hours_sum'], 2));
    $sheet->setCellValue("D$row", number_format($staff['revenue_sum'], 2));
    $row++;
}

// Auto size columns
foreach (range('A', 'D') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Output Excel
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="cleaning_report.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
