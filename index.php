<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$username = $_SESSION['username'] ?? '';
require 'db.php';

$currentYear = date('Y');
$today = date('Y-m-d');

// --- Contract Booking Summary Cards ---
$totalContractBookings = $pdo->query("SELECT COUNT(*) FROM contract_bookings")->fetchColumn();

$getContractCount = function($status) use ($pdo) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM contract_bookings WHERE status = ?");
    $stmt->execute([$status]);
    return $stmt->fetchColumn();
};

$completedContractBookings = $getContractCount('completed');
$upcomingContractBookings = $getContractCount('upcoming');
$cancelledContractBookings = $getContractCount('cancelled');

$completionPercent = $totalContractBookings > 0 ? round(($completedContractBookings / $totalContractBookings) * 100) : 0;
$upcomingPercent = $totalContractBookings > 0 ? round(($upcomingContractBookings / $totalContractBookings) * 100) : 0;
$cancelledPercent = $totalContractBookings > 0 ? round(($cancelledContractBookings / $totalContractBookings) * 100) : 0;

// --- Stats ---
$totalBookings = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();

$completedBookings = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE status = ?");
$completedBookings->execute(['completed']);
$completedBookingsCount = $completedBookings->fetchColumn();

$pendingBookings = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE status = ?");
$pendingBookings->execute(['upcoming']);
$pendingBookingsCount = $pendingBookings->fetchColumn();

// --- Calculate total revenue from bookings (calculated price) for paid bookings ---
$bookingRevenueStmt = $pdo->query("
    SELECT 
        b.id,
        s.price,
        b.start_time,
        b.end_time,
        (
            SELECT COUNT(DISTINCT st.id)
            FROM staff_schedule ss
            JOIN staff st ON st.id = ss.staff_id
            WHERE ss.booking_id = b.id
        ) AS staff_count
    FROM bookings b
    JOIN services s ON b.service_id = s.id
    WHERE b.is_paid = 1
");

$bookingRevenueTotal = 0;

foreach ($bookingRevenueStmt as $row) {
    $staffCount = intval($row['staff_count']);
    if ($staffCount < 1) $staffCount = 1;

    // Calculate total hours in decimal
    $totalHoursDecimal = 0;
    if ($row['start_time'] && $row['end_time']) {
        $start = new DateTime($row['start_time']);
        $end = new DateTime($row['end_time']);
        $interval = $start->diff($end);
        $hours = $interval->h;
        $minutes = $interval->i;
        $totalHoursDecimal = $hours + ($minutes / 60);
    }

    $calculatedPrice = $row['price'] * $totalHoursDecimal * $staffCount;
    $bookingRevenueTotal += $calculatedPrice;
}

// Total amount paid for contracts (existing logic)
$totalContractPayments = $pdo->query("SELECT IFNULL(SUM(amount_paid), 0) FROM contract_payments")->fetchColumn();

// Final total revenue: sum of booking revenue + contract payments
$totalRevenue = $bookingRevenueTotal + $totalContractPayments;

// --- Monthly Bookings Count ---
$monthlyBookingsStmt = $pdo->prepare("SELECT MONTH(booking_date) AS month, COUNT(*) AS count FROM bookings WHERE YEAR(booking_date) = ? GROUP BY MONTH(booking_date) ORDER BY month");
$monthlyBookingsStmt->execute([$currentYear]);
$monthlyBookingsData = $monthlyBookingsStmt->fetchAll();

$monthsBooking = array_fill(1, 12, 0);
foreach ($monthlyBookingsData as $row) {
    $monthsBooking[(int)$row['month']] = (int)$row['count'];
}

// --- Monthly Revenue for bookings (simplified: sum prices of completed bookings, can be refined if needed) ---
$monthlyBookingsRevenueStmt = $pdo->prepare("
    SELECT MONTH(b.booking_date) AS month, IFNULL(SUM(s.price), 0) AS revenue
    FROM bookings b
    JOIN services s ON b.service_id = s.id
    WHERE YEAR(b.booking_date) = ? AND b.status = 'completed'
    GROUP BY MONTH(b.booking_date)
    ORDER BY month
");
$monthlyBookingsRevenueStmt->execute([$currentYear]);
$monthlyBookingsRevenueData = $monthlyBookingsRevenueStmt->fetchAll();

$monthsBookingsRevenue = array_fill(1, 12, 0.0);
foreach ($monthlyBookingsRevenueData as $row) {
    $monthsBookingsRevenue[(int)$row['month']] = (float)$row['revenue'];
}

// --- Monthly Revenue for Contract Payments ---
$monthlyContractPaymentsStmt = $pdo->prepare("
    SELECT MONTH(payment_date) AS month, IFNULL(SUM(amount_paid), 0) AS revenue
    FROM contract_payments
    WHERE YEAR(payment_date) = ?
    GROUP BY MONTH(payment_date)
    ORDER BY month
");
$monthlyContractPaymentsStmt->execute([$currentYear]);
$monthlyContractPaymentsData = $monthlyContractPaymentsStmt->fetchAll();

$monthsContractPayments = array_fill(1, 12, 0.0);
foreach ($monthlyContractPaymentsData as $row) {
    $monthsContractPayments[(int)$row['month']] = (float)$row['revenue'];
}

$monthsRevenue = [];
for ($i = 1; $i <= 12; $i++) {
    $monthsRevenue[$i] = $monthsBookingsRevenue[$i] + $monthsContractPayments[$i];
}

// --- Filters ---
$statusFilter = $_GET['status'] ?? '';
$dateFilter = $_GET['date_filter'] ?? '';
$startDateFilter = $_GET['start_date'] ?? '';
$endDateFilter = $_GET['end_date'] ?? '';

$startDate = null;
$endDate = null;
$todayDate = new DateTime('today');

switch ($dateFilter) {
    case 'today':
        $startDate = $todayDate->format('Y-m-d');
        $endDate = $todayDate->format('Y-m-d');
        break;
    case 'yesterday':
        $yesterday = (clone $todayDate)->modify('-1 day');
        $startDate = $yesterday->format('Y-m-d');
        $endDate = $yesterday->format('Y-m-d');
        break;
    case 'last_week':
        $lastWeekStart = (clone $todayDate)->modify('last week monday');
        $lastWeekEnd = (clone $lastWeekStart)->modify('next sunday');
        $startDate = $lastWeekStart->format('Y-m-d');
        $endDate = $lastWeekEnd->format('Y-m-d');
        break;
    case 'last_month':
        $lastMonthStart = (clone $todayDate)->modify('first day of last month');
        $lastMonthEnd = (clone $todayDate)->modify('last day of last month');
        $startDate = $lastMonthStart->format('Y-m-d');
        $endDate = $lastMonthEnd->format('Y-m-d');
        break;
    case 'last_year':
        $lastYearStart = (clone $todayDate)->modify('first day of January last year');
        $lastYearEnd = (clone $todayDate)->modify('last day of December last year');
        $startDate = $lastYearStart->format('Y-m-d');
        $endDate = $lastYearEnd->format('Y-m-d');
        break;
    case 'custom':
        if ($startDateFilter && $endDateFilter) {
            $startDate = $startDateFilter;
            $endDate = $endDateFilter;
        }
        break;
    default:
        $startDate = $todayDate->format('Y-m-d');
        $endDate = null;
}

$whereClauses = [];
$params = [];

if ($startDate) {
    $whereClauses[] = "b.booking_date >= :start_date";
    $params['start_date'] = $startDate;
}
if ($endDate) {
    $whereClauses[] = "b.booking_date <= :end_date";
    $params['end_date'] = $endDate;
}
if ($statusFilter && in_array($statusFilter, ['upcoming', 'ongoing', 'completed', 'cancelled'])) {
    $whereClauses[] = "b.status = :status";
    $params['status'] = $statusFilter;
}
$whereSQL = $whereClauses ? ("WHERE " . implode(" AND ", $whereClauses)) : "";

// --- Upcoming Regular Bookings (with voucher discounts & final_price) ---
// --- Updated Upcoming Bookings Logic (Unified Regular + Contract) ---
// --- Filters ---
$statusFilter = $_GET['status'] ?? '';
$dateFilter = $_GET['date_filter'] ?? '';
$startDateFilter = $_GET['start_date'] ?? '';
$endDateFilter = $_GET['end_date'] ?? '';
$sourceFilter = $_GET['source_filter'] ?? '';

$startDate = null;
$endDate = null;
$todayDate = new DateTime('today');

switch ($dateFilter) {
    case 'today':
        $startDate = $todayDate->format('Y-m-d');
        $endDate = $todayDate->format('Y-m-d');
        break;
    case 'yesterday':
        $yesterday = (clone $todayDate)->modify('-1 day');
        $startDate = $yesterday->format('Y-m-d');
        $endDate = $yesterday->format('Y-m-d');
        break;
    case 'last_week':
        $lastWeekStart = (clone $todayDate)->modify('last week monday');
        $lastWeekEnd = (clone $lastWeekStart)->modify('next sunday');
        $startDate = $lastWeekStart->format('Y-m-d');
        $endDate = $lastWeekEnd->format('Y-m-d');
        break;
    case 'last_month':
        $lastMonthStart = (clone $todayDate)->modify('first day of last month');
        $lastMonthEnd = (clone $todayDate)->modify('last day of last month');
        $startDate = $lastMonthStart->format('Y-m-d');
        $endDate = $lastMonthEnd->format('Y-m-d');
        break;
    case 'last_year':
        $lastYearStart = (clone $todayDate)->modify('first day of January last year');
        $lastYearEnd = (clone $todayDate)->modify('last day of December last year');
        $startDate = $lastYearStart->format('Y-m-d');
        $endDate = $lastYearEnd->format('Y-m-d');
        break;
    case 'custom':
        if ($startDateFilter && $endDateFilter) {
            $startDate = $startDateFilter;
            $endDate = $endDateFilter;
        }
        break;
    default:
        $startDate = $todayDate->format('Y-m-d');
        $endDate = null;
}

// --- Build WHERE clauses for bookings (regular) ---
$regularWhere = [];
$contractWhere = [];
$params = [];

if ($startDate) {
    $regularWhere[] = "b.booking_date >= :start_date_reg";
    $params['start_date_reg'] = $startDate;

    $contractWhere[] = "cv.visit_date >= :start_date_con";
    $params['start_date_con'] = $startDate;
}
if ($endDate) {
    $regularWhere[] = "b.booking_date <= :end_date_reg";
    $params['end_date_reg'] = $endDate;

    $contractWhere[] = "cv.visit_date <= :end_date_con";
    $params['end_date_con'] = $endDate;
}
if ($statusFilter && in_array($statusFilter, ['upcoming', 'ongoing', 'completed', 'cancelled'])) {
    $regularWhere[] = "b.status = :status_reg";
    $params['status_reg'] = $statusFilter;

    $contractWhere[] = "cb.status = :status_con";
    $params['status_con'] = $statusFilter;
}

$regularWhereSQL = $regularWhere ? ("WHERE " . implode(" AND ", $regularWhere)) : "";
$contractWhereSQL = $contractWhere ? ("WHERE " . implode(" AND ", $contractWhere)) : "";

// --- Source filter for outer query ---
$sourceSQL = "";
if ($sourceFilter === 'regular') {
    $sourceSQL = "AND merged.source = 'regular'";
} elseif ($sourceFilter === 'contract') {
    $sourceSQL = "AND merged.source = 'contract'";
}

// --- Final SQL updated ---
$sql = "
    SELECT *
    FROM (
        SELECT 
            b.customer_id,
            c.name AS customer_name,
            b.booking_date,
            b.start_time,
            b.end_time,
            b.status,
            b.final_price,
            s.price AS service_price,
            b.voucher_code,
            v.discount_amount,
            'regular' AS source
        FROM bookings b
        JOIN customers c ON b.customer_id = c.id
        JOIN services s ON b.service_id = s.id
        LEFT JOIN vouchers v ON b.voucher_code = v.code
        $regularWhereSQL

        UNION ALL

        SELECT 
            cb.customer_id,
            cu.name AS customer_name,
            cv.visit_date AS booking_date,
            cv.start_time,
            cv.end_time,
            cb.status,
            NULL AS final_price,
            cv.amount AS service_price,
            NULL AS voucher_code,
            NULL AS discount_amount,
            'contract' AS source
        FROM contract_visits cv
        JOIN contract_bookings cb ON cv.contract_id = cb.id
        JOIN customers cu ON cb.customer_id = cu.id
        $contractWhereSQL
    ) AS merged
    INNER JOIN (
        SELECT customer_id, MIN(booking_date) AS next_booking_date
        FROM (
            SELECT 
                b.customer_id,
                b.booking_date
            FROM bookings b
            " . ($startDate ? "WHERE b.booking_date >= :start_date_earliest" : "") . "

            UNION ALL

            SELECT 
                cb.customer_id,
                cv.visit_date AS booking_date
            FROM contract_visits cv
            JOIN contract_bookings cb ON cv.contract_id = cb.id
            " . ($startDate ? "WHERE cv.visit_date >= :start_date_earliest" : "") . "
        ) AS all_bookings
        GROUP BY customer_id
    ) AS earliest
    ON merged.customer_id = earliest.customer_id AND merged.booking_date = earliest.next_booking_date
    WHERE 1=1
    $sourceSQL
    ORDER BY merged.booking_date ASC
";

$mergedUpcomingStmt = $pdo->prepare($sql);

// Bind all parameters from filters
foreach ($params as $key => $value) {
    $mergedUpcomingStmt->bindValue(':' . $key, $value);
}

// Bind the earliest subquery date param separately if needed
if ($startDate) {
    $mergedUpcomingStmt->bindValue(':start_date_earliest', $startDate);
}

$mergedUpcomingStmt->execute();
$mergedUpcoming = $mergedUpcomingStmt->fetchAll(PDO::FETCH_ASSOC);

// Function remains unchanged
function calculateHoursDiff($start, $end) {
    if (!$start || !$end) return 0;
    $startTs = strtotime($start);
    $endTs = strtotime($end);
    if ($endTs < $startTs) return 0;
    return ($endTs - $startTs) / 3600;
}

$totalPrice = 0.0;
$totalHours = 0.0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Dashboard - Al Thabitah Cleaning Management</title>
    <link rel="icon" type="image/png" href="assets/logo.png" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            background-color: #111111;
            color: #f6f6f6;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .sidebar {
            position: fixed;
            top: 0; left: 0; height: 100%;
            width: 250px;
            background-color: #121212;
            padding-top: 20px;
            overflow-y: auto;
            border-right: 1px solid #333;
        }
        .sidebar a {
            display: block;
            padding: 12px 20px;
            color: #ccc;
            text-decoration: none;
            font-weight: 600;
        }
        .sidebar a:hover, .sidebar a.active {
            background-color: #222;
            color: #ffd700;
        }
        .sidebar-logo {
            width: 180px;
            margin: 0 auto 15px;
            display: block;
        }
        .content {
            margin-left: 260px;
            padding: 20px;
            max-width: 1100px;
        }
        h1, h3 {
            color: #ffd700;
        }
        table th, table td {
            vertical-align: middle !important;
        }
        #printButton {
            margin-top: 15px;
            margin-bottom: 25px;
        }
        /* Scrollbar for sidebar */
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }
        .sidebar::-webkit-scrollbar-thumb {
            background-color: #555;
            border-radius: 3px;
        }
    </style>
</head>
<body>
    <div class="sidebar" role="navigation" aria-label="Sidebar Navigation">
        <div class="text-center mb-4">
            <img src="assets/logo.png" alt="JBM Cleaning Services" class="sidebar-logo" />
        </div>

        <a href="index.php" class="active" aria-current="page">Dashboard</a>
        <a href="customers.php">Customers</a>
        <a href="bookings.php">Bookings</a>
        <a href="contract-clients.php">Contract Client</a>
        <a href="staff.php">Staff</a>
        <a href="services.php">Services</a>
        <a href="documents-listing.php">Clients Documents</a>
        <a href="accounting.php">Accounting Management</a>
        <a href="hrm-dashboard.php">Human Resources Management</a>
        <a href="reports.php">Reports</a>
            <a href="daily-task.php">Daily Task</a>
         <a href="task-admin.php">Admin Task</a>   
        <a href="settings.php">Settings</a>
        <a href="logout.php">Logout</a>
    </div>

    <main class="content" role="main">
        <div class="text-center mb-5">
            <h1>Al Thabitah Cleaning Management System</h1>
            <p class="lead">Excellence in Every Sweep</p>
        </div>

        <!-- Monthly Overview Section -->
        <section aria-labelledby="monthly-overview-title" class="mb-5">
            <h3 id="monthly-overview-title">Monthly Overview</h3>
            <div class="row">
                <div class="col-md-3">
                    <div class="card bg-dark text-warning mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Total Bookings</h5>
                            <p class="card-text display-4"><?= number_format($totalBookings) ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-dark text-success mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Completed Bookings</h5>
                            <p class="card-text display-4"><?= number_format($completedBookingsCount) ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-dark text-info mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Pending Bookings</h5>
                            <p class="card-text display-4"><?= number_format($pendingBookingsCount) ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-dark text-warning mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Total Revenue (AED)</h5>
                            <p class="card-text display-4"><?= number_format($totalRevenue, 2) ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Monthly Charts Section -->
        <section aria-labelledby="monthly-charts-title" class="mb-5">
            <h3 id="monthly-charts-title">Monthly Bookings & Revenue Charts</h3>
            <div class="row">
                <div class="col-md-6 mb-4">
                    <canvas id="bookingsChart" height="250"></canvas>
                </div>
                <div class="col-md-6 mb-4">
                    <canvas id="revenueChart" height="250"></canvas>
                </div>
            </div>
        </section>

        <!-- Contract Booking Summary -->
        <section aria-labelledby="contract-summary-title" class="mb-5">
            <h3 id="contract-summary-title">Contract Booking Summary</h3>
            <div class="row">
                <div class="col-md-4">
                    <div class="card bg-dark text-success mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Completed Contracts</h5>
                            <p class="card-text display-4"><?= number_format($completedContractBookings) ?></p>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: <?= $completionPercent ?>%" aria-valuenow="<?= $completionPercent ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <small><?= $completionPercent ?>% Completed</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-dark text-info mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Upcoming Contracts</h5>
                            <p class="card-text display-4"><?= number_format($upcomingContractBookings) ?></p>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-info" role="progressbar" style="width: <?= $upcomingPercent ?>%" aria-valuenow="<?= $upcomingPercent ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <small><?= $upcomingPercent ?>% Upcoming</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-dark text-danger mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Cancelled Contracts</h5>
                            <p class="card-text display-4"><?= number_format($cancelledContractBookings) ?></p>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-danger" role="progressbar" style="width: <?= $cancelledPercent ?>%" aria-valuenow="<?= $cancelledPercent ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <small><?= $cancelledPercent ?>% Cancelled</small>
                        </div>
                    </div>
                </div>
            </div>
        </section>

       
        <!-- Upcoming Bookings Table with Filters -->
        <section aria-labelledby="upcoming-bookings-title" class="mb-5">
            <h3 id="upcoming-bookings-title">Upcoming Bookings</h3>

            <form method="GET" class="form-inline mb-3" role="search" aria-label="Filter upcoming bookings">
    <label for="sourceFilter" class="mr-2">Source:</label>
    <select name="source_filter" id="sourceFilter" class="form-control mr-3">
        <option value="">All</option>
        <option value="regular" <?= (($_GET['source_filter'] ?? '') === 'regular') ? 'selected' : '' ?>>Regular</option>
        <option value="contract" <?= (($_GET['source_filter'] ?? '') === 'contract') ? 'selected' : '' ?>>Contract</option>

    </select>

   <label for="dateFilter" class="mr-2">Date:</label>
<select name="date_filter" id="dateFilter" class="form-control mr-3" onchange="toggleCustomDateInputs()">
    <option value="today" <?= (($_GET['date_filter'] ?? 'today') === 'today') ? 'selected' : '' ?>>Today</option>
    <option value="yesterday" <?= (($_GET['date_filter'] ?? '') === 'yesterday') ? 'selected' : '' ?>>Yesterday</option>
    <option value="monthly" <?= (($_GET['date_filter'] ?? '') === 'monthly') ? 'selected' : '' ?>>Monthly</option>
    <option value="yearly" <?= (($_GET['date_filter'] ?? '') === 'yearly') ? 'selected' : '' ?>>Yearly</option>
    <option value="custom" <?= (($_GET['date_filter'] ?? '') === 'custom') ? 'selected' : '' ?>>Custom</option>
</select>

<div id="customDateInputs" style="display: <?= (($_GET['date_filter'] ?? '') === 'custom') ? 'inline-block' : 'none' ?>;">
    <label for="startDate" class="mr-2">From:</label>
    <input type="date" name="start_date" id="startDate" class="form-control mr-2" value="<?= htmlspecialchars($_GET['start_date'] ?? '') ?>" />
    <label for="endDate" class="mr-2">To:</label>
    <input type="date" name="end_date" id="endDate" class="form-control mr-3" value="<?= htmlspecialchars($_GET['end_date'] ?? '') ?>" />
</div>

    <button type="submit" class="btn btn-warning">Apply Filters</button>
    <button type="button" class="btn btn-outline-light ml-2" onclick="printTable()">🖨️ Print</button>
</form>

            <table id="upcomingBookingsTable" class="table table-striped table-dark" aria-describedby="upcoming-bookings-desc">
                <caption id="upcoming-bookings-desc" class="sr-only">
                    Table listing upcoming regular and contract bookings with service price, customer name, date, time, and status.
                </caption>
                <thead>
                    <tr>
                        <th scope="col">Booking Date</th>
                        <th scope="col">Customer Name</th>
                        <th scope="col">Service Price (AED)</th>
                        <th scope="col">Start Time</th>
                        <th scope="col">End Time</th>
                        <th scope="col">Hours</th>
                        <th scope="col">Status</th>
                        <th scope="col">Source</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $totalPrice = 0;
                    $totalHours = 0;
                    foreach ($mergedUpcoming as $booking): 
                        $hours = calculateHoursDiff($booking['start_time'], $booking['end_time']);

                        if ($booking['source'] === 'regular') {
                            // Use final_price if set, else calculate base price - discount
                            if ($booking['final_price'] !== null) {
                                $calculatedPrice = $booking['final_price'];
                            } else {
                                $basePrice = $booking['service_price'] * $hours;
                                $discount = $booking['discount_amount'] ?? 0;
                                $calculatedPrice = max(0, $basePrice - $discount);
                            }
                        } else { // contract booking price is fixed amount, ignore hours
                            $calculatedPrice = $booking['service_price'];
                        }

                        $totalPrice += $calculatedPrice;
                        $totalHours += $hours;
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($booking['booking_date']) ?></td>
                        <td><?= htmlspecialchars($booking['customer_name']) ?></td>
                        <td><?= number_format($calculatedPrice ?? 0, 2) ?></td>
                        <td><?= htmlspecialchars($booking['start_time'] ?? '') ?></td>
                        <td><?= htmlspecialchars($booking['end_time'] ?? '') ?></td>
                        <td><?= number_format($hours, 2) ?></td>
                        <td><?= ucfirst(htmlspecialchars($booking['status'])) ?></td>
                        <td><?= ucfirst(htmlspecialchars($booking['source'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="2">Totals</th>
                        <th><?= number_format($totalPrice, 2) ?></th>
                        <th colspan="2"></th>
                        <th><?= number_format($totalHours, 2) ?></th>
                        <th colspan="2"></th>
                    </tr>
                </tfoot>
            </table>
        </section>
    </main>


<script>
    // Show/hide custom date inputs
    function toggleCustomDateInputs() {
        const dateFilter = document.getElementById('dateFilter').value;
        const customInputs = document.getElementById('customDateInputs');
        if (dateFilter === 'custom') {
            customInputs.style.display = 'inline-block';
        } else {
            customInputs.style.display = 'none';
        }
    }
    // Charts setup
    const monthsLabels = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];

    const bookingsData = <?= json_encode(array_values($monthsBooking)) ?>;
    const revenueData = <?= json_encode(array_values($monthsRevenue)) ?>;

    const bookingsCtx = document.getElementById('bookingsChart').getContext('2d');
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');

    const bookingsChart = new Chart(bookingsCtx, {
        type: 'bar',
        data: {
            labels: monthsLabels,
            datasets: [{
                label: 'Bookings',
                data: bookingsData,
                backgroundColor: 'rgba(255, 215, 0, 0.7)',
                borderColor: 'rgba(255, 215, 0, 1)',
                borderWidth: 1,
            }]
        },
        options: {
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {color: '#fff'},
                    grid: {color: '#444'}
                },
                x: {
                    ticks: {color: '#fff'},
                    grid: {color: '#444'}
                }
            },
            plugins: {
                legend: {labels: {color: '#ffd700'}},
                title: {display: true, text: 'Monthly Bookings', color: '#ffd700'}
            }
        }
    });

    const revenueChart = new Chart(revenueCtx, {
        type: 'line',
        data: {
            labels: monthsLabels,
            datasets: [{
                label: 'Revenue (AED)',
                data: revenueData,
                backgroundColor: 'rgba(255, 215, 0, 0.3)',
                borderColor: 'rgba(255, 215, 0, 1)',
                fill: true,
                tension: 0.3,
                pointRadius: 5,
                pointHoverRadius: 7,
            }]
        },
        options: {
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {color: '#fff'},
                    grid: {color: '#444'}
                },
                x: {
                    ticks: {color: '#fff'},
                    grid: {color: '#444'}
                }
            },
            plugins: {
                legend: {labels: {color: '#ffd700'}},
                title: {display: true, text: 'Monthly Revenue', color: '#ffd700'}
            }
        }
    });
    
    function printTable() {
        const content = document.getElementById('upcomingBookingsTable').outerHTML;
        const newWin = window.open('', '', 'width=900,height=600');
        newWin.document.write(`
            <html>
            <head>
                <title>Print Bookings</title>
                <style>
                    body { font-family: Arial; padding: 20px; }
                    table { width: 100%; border-collapse: collapse; }
                    th, td { border: 1px solid #000; padding: 8px; text-align: center; }
                </style>
            </head>
            <body>
                <h3>Upcoming Bookings - Printed on <?= date('Y-m-d H:i') ?></h3>
                ${content}
            </body>
            </html>
        `);
        newWin.document.close();
        newWin.print();
    }
    

</script>
    


<script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
