<?php
require 'vendor/autoload.php';
require 'db.php';

use Dompdf\Dompdf;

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

$html = '<h1 style="text-align:center;">Cleaning Co. Report</h1>';
$html .= '<h3>Overall Summary</h3>';
$html .= '<table border="1" cellspacing="0" cellpadding="5" width="100%">';
$html .= '<tr><th>Total Bookings</th><th>Total Hours</th><th>Total Revenue (AED)</th></tr>';
$html .= '<tr>';
$html .= '<td style="text-align:center;">' . $overall['total_bookings'] . '</td>';
$html .= '<td style="text-align:center;">' . number_format($overall['total_hours'], 2) . '</td>';
$html .= '<td style="text-align:center;">AED ' . number_format($overall['total_revenue'], 2) . '</td>';
$html .= '</tr></table>';

$html .= '<h3>Staff Performance</h3>';
$html .= '<table border="1" cellspacing="0" cellpadding="5" width="100%">';
$html .= '<tr><th>Staff Name</th><th>Bookings</th><th>Hours</th><th>Revenue (AED)</th></tr>';

foreach ($staffStats as $staff) {
    $html .= '<tr>';
    $html .= '<td>' . htmlspecialchars($staff['name']) . '</td>';
    $html .= '<td style="text-align:center;">' . $staff['bookings_count'] . '</td>';
    $html .= '<td style="text-align:center;">' . number_format($staff['hours_sum'], 2) . '</td>';
    $html .= '<td style="text-align:right;">AED ' . number_format($staff['revenue_sum'], 2) . '</td>';
    $html .= '</tr>';
}

$html .= '</table>';

// Initialize Dompdf
$dompdf = new Dompdf();
$dompdf->loadHtml($html);

// (Optional) Setup paper size and orientation
$dompdf->setPaper('A4', 'portrait');

// Render and output PDF
$dompdf->render();
$dompdf->stream("cleaning_report.pdf", ["Attachment" => true]);
exit();
