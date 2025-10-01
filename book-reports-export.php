<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get filters from POST
$filter = $_POST['filter'] ?? '';
$customFrom = $_POST['from'] ?? '';
$customTo = $_POST['to'] ?? '';

$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$thisYear = date('Y');
$thisMonth = date('Y-m');

$startDate = null;
$endDate = null;

switch ($filter) {
    case 'today':
        $startDate = $today . ' 00:00:00';
        $endDate = $today . ' 23:59:59';
        break;
    case 'yesterday':
        $startDate = $yesterday . ' 00:00:00';
        $endDate = $yesterday . ' 23:59:59';
        break;
    case 'this_month':
        $startDate = $thisMonth . '-01 00:00:00';
        $endDate = date('Y-m-t 23:59:59');
        break;
    case 'this_year':
        $startDate = $thisYear . '-01-01 00:00:00';
        $endDate = $thisYear . '-12-31 23:59:59';
        break;
    case 'custom':
        if ($customFrom && $customTo) {
            $startDate = $customFrom . ' 00:00:00';
            $endDate = $customTo . ' 23:59:59';
        }
        break;
}

// Build date filter SQL and params
$whereDateSQL = '';
$params = [];
if ($startDate && $endDate) {
    $whereDateSQL = " AND b.start_time BETWEEN :start_date AND :end_date ";
    $params[':start_date'] = $startDate;
    $params[':end_date'] = $endDate;
}

// Get distinct customer IDs for filtered bookings
$countSql = "
    SELECT DISTINCT c.id
    FROM bookings b
    JOIN customers c ON b.customer_id = c.id
    WHERE 1=1
    $whereDateSQL
    ORDER BY c.name ASC
";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$customerIds = $countStmt->fetchAll(PDO::FETCH_COLUMN);

if (empty($customerIds)) {
    die("No data found for export.");
}

// Prepare placeholders
$placeholders = implode(',', array_fill(0, count($customerIds), '?'));

// Fetch data for export
$sql = "
    SELECT 
        c.name AS customer_name,
        MAX(b.start_time) AS last_booking_date,
        SUM(CASE WHEN b.is_paid = 1 THEN 
            COALESCE(
                b.final_price, 
                s.price * TIMESTAMPDIFF(MINUTE, b.start_time, b.end_time) / 60 * GREATEST(ss_count.staff_count, 1) - COALESCE(v.discount_amount, 0), 
                0
            )
        ELSE 0 END) AS total_paid,
        SUM(CASE WHEN b.is_paid = 0 THEN 
            COALESCE(
                b.final_price, 
                s.price * TIMESTAMPDIFF(MINUTE, b.start_time, b.end_time) / 60 * GREATEST(ss_count.staff_count, 1) - COALESCE(v.discount_amount, 0), 
                0
            )
        ELSE 0 END) AS total_pending
    FROM bookings b
    JOIN customers c ON b.customer_id = c.id
    LEFT JOIN services s ON b.service_id = s.id
    LEFT JOIN vouchers v ON b.voucher_code = v.code
    LEFT JOIN (
        SELECT booking_id, COUNT(DISTINCT staff_id) AS staff_count
        FROM staff_schedule
        GROUP BY booking_id
    ) ss_count ON ss_count.booking_id = b.id
    WHERE c.id IN ($placeholders)
    $whereDateSQL
    GROUP BY c.id
    ORDER BY c.name ASC
";
$stmt = $pdo->prepare($sql);

$idx = 1;
foreach ($customerIds as $id) {
    $stmt->bindValue($idx++, $id, PDO::PARAM_INT);
}
if ($startDate && $endDate) {
    $stmt->bindValue($idx++, $startDate);
    $stmt->bindValue($idx++, $endDate);
}
$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare CSV headers and output
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=client_payment_report.csv');

$output = fopen('php://output', 'w');

// Output the column headings
fputcsv($output, ['Client Name', 'Last Booking Date', 'Total Paid (AED)', 'Total Pending (AED)']);

// Output data rows
foreach ($data as $row) {
    fputcsv($output, [
        $row['customer_name'],
        $row['last_booking_date'] ? date('Y-m-d', strtotime($row['last_booking_date'])) : '-',
        number_format($row['total_paid'], 2),
        number_format($row['total_pending'], 2),
    ]);
}

fclose($output);
exit;
