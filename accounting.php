<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// --- Password Logic ---
$sitePassword = "Ajman123456.";
$timeout = 1800;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    if ($_POST['password'] === $sitePassword) {
        $_SESSION['access_granted'] = true;
        $_SESSION['access_granted_time'] = time();
        header("Location: accounting.php");
        exit;
    } else {
        $loginError = "Invalid password.";
    }
}

if (isset($_SESSION['access_granted']) && time() - $_SESSION['access_granted_time'] > $timeout) {
    session_unset();
    session_destroy();
    header("Location: accounting.php");
    exit;
}

if (empty($_SESSION['access_granted'])):
?>
<!DOCTYPE html>
<html>
<head>
    <title>Accounting Login</title>
      <link rel="icon" type="image/png" href="assets/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #111;
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .login-box {
            background-color: #1e1e1e;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 12px rgba(255,203,116,0.4);
            width: 100%;
            max-width: 400px;
        }
        .form-control {
            background-color: #111;
            color: white;
            border: 1px solid #ffcb74;
        }
        .btn-warning {
            font-weight: bold;
            width: 100%;
        }
        .back-link {
            display: block;
            margin-top: 20px;
            font-size: 14px;
            color: #ffcb74;
            text-decoration: none;
            font-weight: 600;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="login-box text-center">
    <h3 class="mb-4 text-warning">Enter Password</h3>

    <?php
    if (!empty($loginError)) {
        echo "<div class='alert alert-danger'>$loginError</div>";
    }
    if (!empty($_SESSION['logout_message'])) {
        echo "<div class='alert alert-success'>" . $_SESSION['logout_message'] . "</div>";
        unset($_SESSION['logout_message']);
    }
    ?>

    <form method="post">
        <input type="password" name="password" class="form-control mb-3" placeholder="Password" required>
        <button type="submit" class="btn btn-warning">Access Accounting</button>
    </form>

    <a href="index.php" class="back-link">← Back to Dashboard</a>
</div>
</body>
</html>
<?php
exit;
endif;

require 'db.php'; // Required for $pdo

// --- Filter Setup ---
$filterType = $_GET['filter_type'] ?? 'all';
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';

$validDates = false;
if ($startDate && $endDate) {
    $dStart = DateTime::createFromFormat('Y-m-d', $startDate);
    $dEnd = DateTime::createFromFormat('Y-m-d', $endDate);
    $validDates = $dStart && $dEnd && $dStart <= $dEnd;
    if (!$validDates) {
        $startDate = $endDate = '';
    }
}

// --- WHERE Clauses ---
$whereInvoice = $wherePending = $whereDeposits = $whereExpenses = "";
$paramsInvoice = $paramsPending = $paramsDeposits = $paramsExpenses = [];

if ($filterType !== 'all' && $validDates) {
    switch ($filterType) {
        case 'invoice_date':
            $whereInvoice = " WHERE invoice_date BETWEEN ? AND ? ";
            $paramsInvoice = [$startDate, $endDate];

            $wherePending = " WHERE inv.invoice_date BETWEEN ? AND ? AND inv.status = 'Pending' ";
            $paramsPending = [$startDate, $endDate];
            break;

        case 'payment_date':
        case 'deposit_date':
        case 'expense_date':
        default:
            $wherePending = " WHERE inv.status = 'Pending' ";
            break;
    }
} else {
    $wherePending = " WHERE inv.status = 'Pending' ";
}

// --- Totals Queries ---
$sqlTotalInvoices = "SELECT IFNULL(SUM(total_amount), 0) FROM invoices $whereInvoice";
$stmt = $pdo->prepare($sqlTotalInvoices);
$stmt->execute($paramsInvoice);
$totalInvoices = $stmt->fetchColumn();

$sqlPendingPayments = "
    SELECT IFNULL(SUM(inv.total_amount - IFNULL(paid.paid_amount, 0)), 0) AS pending_total
    FROM invoices inv
    LEFT JOIN (
        SELECT invoice_id, SUM(amount) AS paid_amount
        FROM invoice_payments
        GROUP BY invoice_id
    ) paid ON inv.id = paid.invoice_id
    $wherePending
";
$stmt = $pdo->prepare($sqlPendingPayments);
$stmt->execute($paramsPending);
$pendingPayments = $stmt->fetchColumn();

// Deposits
if ($filterType === 'deposit_date' && $validDates) {
    $whereDeposits = " WHERE deposit_date BETWEEN ? AND ? ";
    $paramsDeposits = [$startDate, $endDate];
}
$sqlDeposits = "SELECT IFNULL(SUM(total_deposit), 0) FROM deposits $whereDeposits";
$stmt = $pdo->prepare($sqlDeposits);
$stmt->execute($paramsDeposits);
$totalDeposits = $stmt->fetchColumn();

// Expenses
if ($filterType === 'expense_date' && $validDates) {
    $whereExpenses = " WHERE expense_date BETWEEN ? AND ? ";
    $paramsExpenses = [$startDate, $endDate];
}
$sqlExpenses = "SELECT IFNULL(SUM(total), 0) FROM expenses $whereExpenses";
$stmt = $pdo->prepare($sqlExpenses);
$stmt->execute($paramsExpenses);
$totalExpenses = $stmt->fetchColumn();

$netProfit = $totalInvoices - $totalExpenses;

// --- Months Array ---
$months = [];
if ($validDates) {
    $period = new DatePeriod(
        new DateTime($startDate),
        new DateInterval('P1M'),
        (new DateTime($endDate))->modify('+1 day')
    );
    foreach ($period as $dt) {
        $months[] = $dt->format("Y-m");
    }
} else {
    for ($i = 11; $i >= 0; $i--) {
        $months[] = date("Y-m", strtotime("-$i month"));
    }
}

// --- Chart Data Helper ---
function fillMissingMonths($data, $months) {
    $filled = array_fill_keys($months, 0);
    foreach ($data as $row) {
        $filled[$row['month']] = (float)$row['total'];
    }
    return array_values($filled);
}

// --- Monthly Invoices ---
$sqlMonthlyInvoices = "SELECT DATE_FORMAT(invoice_date, '%Y-%m') AS month, IFNULL(SUM(total_amount), 0) AS total
                       FROM invoices";
$paramsMonthlyInvoices = [];

if ($filterType === 'invoice_date' && $validDates) {
    $sqlMonthlyInvoices .= " WHERE invoice_date BETWEEN ? AND ? ";
    $paramsMonthlyInvoices = [$startDate, $endDate];
}
$sqlMonthlyInvoices .= " GROUP BY month ORDER BY month";
$stmt = $pdo->prepare($sqlMonthlyInvoices);
$stmt->execute($paramsMonthlyInvoices);
$monthlyInvoices = fillMissingMonths($stmt->fetchAll(PDO::FETCH_ASSOC), $months);

// --- Monthly Payments ---
$sqlMonthlyPayments = "SELECT DATE_FORMAT(payment_date, '%Y-%m') AS month, IFNULL(SUM(amount), 0) AS total
                       FROM invoice_payments";
$paramsMonthlyPayments = [];

if ($filterType === 'payment_date' && $validDates) {
    $sqlMonthlyPayments .= " WHERE payment_date BETWEEN ? AND ? ";
    $paramsMonthlyPayments = [$startDate, $endDate];
}
$sqlMonthlyPayments .= " GROUP BY month ORDER BY month";
$stmt = $pdo->prepare($sqlMonthlyPayments);
$stmt->execute($paramsMonthlyPayments);
$monthlyPayments = fillMissingMonths($stmt->fetchAll(PDO::FETCH_ASSOC), $months);

// --- Monthly Deposits ---
$sqlMonthlyDeposits = "SELECT DATE_FORMAT(deposit_date, '%Y-%m') AS month, IFNULL(SUM(total_deposit), 0) AS total
                        FROM deposits";
$paramsMonthlyDeposits = [];

if ($filterType === 'deposit_date' && $validDates) {
    $sqlMonthlyDeposits .= " WHERE deposit_date BETWEEN ? AND ? ";
    $paramsMonthlyDeposits = [$startDate, $endDate];
}
$sqlMonthlyDeposits .= " GROUP BY month ORDER BY month";
$stmt = $pdo->prepare($sqlMonthlyDeposits);
$stmt->execute($paramsMonthlyDeposits);
$monthlyDeposits = fillMissingMonths($stmt->fetchAll(PDO::FETCH_ASSOC), $months);

// --- Monthly Expenses ---
$sqlMonthlyExpenses = "SELECT DATE_FORMAT(expense_date, '%Y-%m') AS month, IFNULL(SUM(total), 0) AS total
                        FROM expenses";
$paramsMonthlyExpenses = [];

if ($filterType === 'expense_date' && $validDates) {
    $sqlMonthlyExpenses .= " WHERE expense_date BETWEEN ? AND ? ";
    $paramsMonthlyExpenses = [$startDate, $endDate];
}
$sqlMonthlyExpenses .= " GROUP BY month ORDER BY month";
$stmt = $pdo->prepare($sqlMonthlyExpenses);
$stmt->execute($paramsMonthlyExpenses);
$monthlyExpenses = fillMissingMonths($stmt->fetchAll(PDO::FETCH_ASSOC), $months);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Accounting Dashboard</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>
    body {
        background-color: #111;
        color: silver;
        margin-left: 220px;
        padding: 20px;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .sidebar {
        height: 100vh;
        width: 220px;
        position: fixed;
        top: 0;
        left: 0;
        background-color: #222;
        padding-top: 20px;
        box-shadow: 2px 0 5px rgba(0,0,0,0.5);
        z-index: 1000;
    }
    .sidebar h3 {
        color: #ffcb74;
        text-align: center;
        margin-bottom: 30px;
        font-weight: 700;
        letter-spacing: 1.5px;
        text-shadow: 0 0 6px #ffcb74;
    }
    .sidebar a {
        padding: 12px 20px;
        display: block;
        color: silver;
        text-decoration: none;
        font-weight: 600;
        border-left: 4px solid transparent;
        transition: background-color 0.3s, color 0.3s, border-color 0.3s;
    }
    .sidebar a:hover, .sidebar a.active {
        background-color: #ffcb74;
        color: #111;
        border-left: 4px solid #b38600;
    }
    .content {
        max-width: 1200px;
        margin: 0 auto;
    }
    h2 {
        margin-bottom: 30px;
        color: #ffcb74;
        font-weight: 700;
        text-shadow: 0 0 6px #ffcb74;
    }
    .card {
        background-color: #222;
        border: 1px solid #ffcb74;
        color: silver;
        border-radius: 8px;
        transition: background-color 0.3s, color 0.3s;
        cursor: pointer;
    }
    .card:hover {
        background-color: #ffcb74;
        color: #111;
    }
    .card-body {
        text-align: center;
        padding: 30px 20px;
    }
    .card-title {
        font-size: 1.3rem;
        margin-bottom: 15px;
        font-weight: 700;
    }
    .card-value {
        font-size: 2.5rem;
        font-weight: 900;
    }
    .filter-form {
        margin-bottom: 30px;
        background: #222;
        padding: 15px 20px;
        border-radius: 8px;
        border: 1px solid #ffcb74;
    }
    .filter-form label {
        color: silver;
        font-weight: 600;
        margin-right: 10px;
    }
    .filter-form select, .filter-form input[type="date"] {
        background: #111;
        color: silver;
        border: 1px solid #ffcb74;
        padding: 5px 8px;
        border-radius: 4px;
        margin-right: 15px;
    }
    .filter-form button {
        background: #ffcb74;
        color: #111;
        border: none;
        font-weight: 700;
        padding: 6px 18px;
        border-radius: 5px;
        cursor: pointer;
    }
    .filter-form button:hover {
        background: #b38600;
        color: white;
    }
    @media(max-width: 768px) {
        body {
            margin-left: 0;
            padding: 10px;
        }
        .sidebar {
            position: relative;
            width: 100%;
            height: auto;
            box-shadow: none;
        }
    }
    @media print {
    body {
        background: white !important;
        color: #000 !important;
        margin: 0;
        padding: 0;
    }
    .sidebar, .btn, .form-inline, .form-control, .mb-3 {
        display: none !important;
    }
    .content {
        margin: 0 !important;
        width: 100% !important;
        padding: 20px !important;
    }
    .card {
        border: 1px solid #ccc !important;
        background-color: white !important;
        color: #000 !important;
        box-shadow: none !important;
    }
    .card-title {
        color: #000 !important;
    }
    canvas {
        page-break-inside: avoid;
    }
}

</style>
</head>
<body>

<div class="sidebar">
    <h3>Accounting</h3>
     <a href="index.php">📊 Dashboard</a>
    <a href="invoices.php">💰 Invoices</a>
    <a href="pending_payments.php"> ⌛ Pending Payments</a>
    <a href="deposits.php">🏛️ Deposit Tracker</a>
    <a href="expenses.php"> 📉 Expenses</a>
    <a href="manage_payments.php"> 🗂️ Manage Payments</a>
     <a href="sales_report.php"> 📜 Daily Sales Report</a>
    <a href="loggedout.php"> ✚ Logout</a>

</div>

<div class="content">
    <h2>Accounting Dashboard</h2>

    <button onclick="window.print()" class="btn btn-warning mb-3" style="font-weight:600;">
        🖨️ Print Report
    </button>

    <form class="filter-form" method="get" action="">
        <label for="filter_type">Filter By:</label>
        <select name="filter_type" id="filter_type" required>
            <option value="all" <?= $filterType === 'all' ? 'selected' : '' ?>>All</option>
            <option value="invoice_date" <?= $filterType === 'invoice_date' ? 'selected' : '' ?>>Invoice Date</option>
            <option value="payment_date" <?= $filterType === 'payment_date' ? 'selected' : '' ?>>Payment Date</option>
            <option value="deposit_date" <?= $filterType === 'deposit_date' ? 'selected' : '' ?>>Deposit Date</option>
            <option value="expense_date" <?= $filterType === 'expense_date' ? 'selected' : '' ?>>Expense Date</option>
        </select>

        <label for="start_date">From:</label>
        <input type="date" name="start_date" id="start_date" value="<?= htmlspecialchars($startDate) ?>" />

        <label for="end_date">To:</label>
        <input type="date" name="end_date" id="end_date" value="<?= htmlspecialchars($endDate) ?>" />

        <button type="submit">Apply Filter</button>
    </form>

    <div class="row">
        <div class="col-md-3 mb-4">
            <div class="card" onclick="location.href='invoices.php'">
                <div class="card-body">
                    <div class="card-title">Total Invoices</div>
                    <div class="card-value">AED <?= number_format($totalInvoices, 2) ?></div>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-4">
            <div class="card" onclick="location.href='pending_payments.php'">
                <div class="card-body">
                    <div class="card-title">Pending Payments</div>
                    <div class="card-value">AED <?= number_format($pendingPayments, 2) ?></div>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-4">
            <div class="card" onclick="location.href='deposits.php'">
                <div class="card-body">
                    <div class="card-title">Deposit Tracker</div>
                    <div class="card-value">AED <?= number_format($totalDeposits, 2) ?></div>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-4">
            <div class="card" onclick="location.href='expenses.php'">
                <div class="card-body">
                    <div class="card-title">Total Expenses</div>
                    <div class="card-value">AED <?= number_format($totalExpenses, 2) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
      <div class="col-md-3 mb-4">
        <div class="card" onclick="alert('Net Profit = Total Invoices - Total Expenses')">
            <div class="card-body">
                <div class="card-title">Net Profit</div>
                <div class="card-value">AED <?= number_format($netProfit, 2) ?></div>
            </div>
        </div>
      </div>
    </div>

    <h3>Summary Overview</h3>
    <canvas id="summaryChart" height="100" style="background:#222; border-radius:8px;"></canvas>

    <h3 style="margin-top:40px;">Monthly Invoices</h3>
    <canvas id="monthlyInvoicesChart" height="180" style="background:#222; border-radius:8px;"></canvas>

    <h4 style="color:#ffcb74; margin-top: 40px; font-weight: 700; text-shadow: 0 0 6px #ffcb74;">Monthly Payments</h4>
    <canvas id="monthlyPaymentsChart" height="180" style="background:#222; border-radius:8px;"></canvas>

    <h4 style="color:#4caf50; margin-top: 40px; font-weight: 700; text-shadow: 0 0 6px #4caf50;">Monthly Deposits</h4>
    <canvas id="monthlyDepositsChart" height="180" style="background:#222; border-radius:8px;"></canvas>

    <h4 style="color:#f44336; margin-top: 40px; font-weight: 700; text-shadow: 0 0 6px #f44336;">Monthly Expenses</h4>
    <canvas id="monthlyExpensesChart" height="180" style="background:#222; border-radius:8px;"></canvas>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const summaryChart = new Chart(
    document.getElementById('summaryChart').getContext('2d'),
    {
        type: 'bar',
        data: {
            labels: ['Invoices', 'Pending', 'Deposits', 'Expenses', 'Net Profit'],
            datasets: [{
                label: 'AED',
                data: [
                    <?= $totalInvoices ?>,
                    <?= $pendingPayments ?>,
                    <?= $totalDeposits ?>,
                    <?= $totalExpenses ?>,
                    <?= $netProfit ?>
                ],
                backgroundColor: '#ffcb74',
                borderRadius: 6,
                maxBarThickness: 60,
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#222',
                    titleColor: '#ffcb74',
                    bodyColor: 'silver',
                    borderColor: '#ffcb74',
                    borderWidth: 1,
                    padding: 10,
                    callbacks: {
                        label: ctx => 'AED ' + ctx.parsed.y.toLocaleString(undefined, {minimumFractionDigits: 2})
                    }
                }
            },
            scales: {
                x: {
                    ticks: { color: 'silver', font: { weight: '700' } },
                    grid: { color: '#333' }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: 'silver',
                        callback: val => 'AED ' + val.toLocaleString()
                    },
                    grid: { color: '#333' }
                }
            }
        }
    }
);

const monthlyInvoicesChart = new Chart(
    document.getElementById('monthlyInvoicesChart').getContext('2d'),
    {
        type: 'line',
        data: {
            labels: <?= json_encode($months) ?>,
            datasets: [{
                label: 'Invoices (AED)',
                data: <?= json_encode($monthlyInvoices) ?>,
                borderColor: '#ffcb74',
                backgroundColor: 'rgba(255,203,116,0.3)',
                fill: true,
                tension: 0.3,
                pointRadius: 5,
                pointBackgroundColor: '#ffcb74',
                pointHoverRadius: 7,
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    labels: { color: '#ffcb74', font: { weight: '700' } }
                },
                tooltip: {
                    backgroundColor: '#222',
                    titleColor: '#ffcb74',
                    bodyColor: 'silver',
                    borderColor: '#ffcb74',
                    borderWidth: 1,
                    padding: 10,
                    callbacks: {
                        label: ctx => 'AED ' + ctx.parsed.y.toLocaleString(undefined, {minimumFractionDigits: 2})
                    }
                }
            },
            scales: {
                x: {
                    ticks: { color: 'silver', font: { weight: '700' } },
                    grid: { color: '#333' }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: 'silver',
                        callback: val => 'AED ' + val.toLocaleString()
                    },
                    grid: { color: '#333' }
                }
            }
        }
    }
);

const monthlyPaymentsChart = new Chart(
    document.getElementById('monthlyPaymentsChart').getContext('2d'),
    {
        type: 'line',
        data: {
            labels: <?= json_encode($months) ?>,
            datasets: [{
                label: 'Payments (AED)',
                data: <?= json_encode($monthlyPayments) ?>,
                borderColor: '#ffcb74',
                backgroundColor: 'rgba(255,203,116,0.3)',
                fill: true,
                tension: 0.3,
                pointRadius: 5,
                pointBackgroundColor: '#ffcb74',
                pointHoverRadius: 7,
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    labels: { color: '#ffcb74', font: { weight: '700' } }
                },
                tooltip: {
                    backgroundColor: '#222',
                    titleColor: '#ffcb74',
                    bodyColor: 'silver',
                    borderColor: '#ffcb74',
                    borderWidth: 1,
                    padding: 10,
                    callbacks: {
                        label: ctx => 'AED ' + ctx.parsed.y.toLocaleString(undefined, {minimumFractionDigits: 2})
                    }
                }
            },
            scales: {
                x: {
                    ticks: { color: 'silver', font: { weight: '700' } },
                    grid: { color: '#333' }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: 'silver',
                        callback: val => 'AED ' + val.toLocaleString()
                    },
                    grid: { color: '#333' }
                }
            }
        }
    }
);

const monthlyDepositsChart = new Chart(
    document.getElementById('monthlyDepositsChart').getContext('2d'),
    {
        type: 'line',
        data: {
            labels: <?= json_encode($months) ?>,
            datasets: [{
                label: 'Deposits (AED)',
                data: <?= json_encode($monthlyDeposits) ?>,
                borderColor: '#4caf50',
                backgroundColor: 'rgba(76,175,80,0.3)',
                fill: true,
                tension: 0.3,
                pointRadius: 5,
                pointBackgroundColor: '#4caf50',
                pointHoverRadius: 7,
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    labels: { color: '#4caf50', font: { weight: '700' } }
                },
                tooltip: {
                    backgroundColor: '#222',
                    titleColor: '#4caf50',
                    bodyColor: 'silver',
                    borderColor: '#4caf50',
                    borderWidth: 1,
                    padding: 10,
                    callbacks: {
                        label: ctx => 'AED ' + ctx.parsed.y.toLocaleString(undefined, {minimumFractionDigits: 2})
                    }
                }
            },
            scales: {
                x: {
                    ticks: { color: 'silver', font: { weight: '700' } },
                    grid: { color: '#333' }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: 'silver',
                        callback: val => 'AED ' + val.toLocaleString()
                    },
                    grid: { color: '#333' }
                }
            }
        }
    }
);

const monthlyExpensesChart = new Chart(
    document.getElementById('monthlyExpensesChart').getContext('2d'),
    {
        type: 'line',
        data: {
            labels: <?= json_encode($months) ?>,
            datasets: [{
                label: 'Expenses (AED)',
                data: <?= json_encode($monthlyExpenses) ?>,
                borderColor: '#f44336',
                backgroundColor: 'rgba(244,67,54,0.3)',
                fill: true,
                tension: 0.3,
                pointRadius: 5,
                pointBackgroundColor: '#f44336',
                pointHoverRadius: 7,
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    labels: { color: '#f44336', font: { weight: '700' } }
                },
                tooltip: {
                    backgroundColor: '#222',
                    titleColor: '#f44336',
                    bodyColor: 'silver',
                    borderColor: '#f44336',
                    borderWidth: 1,
                    padding: 10,
                    callbacks: {
                        label: ctx => 'AED ' + ctx.parsed.y.toLocaleString(undefined, {minimumFractionDigits: 2})
                    }
                }
            },
            scales: {
                x: {
                    ticks: { color: 'silver', font: { weight: '700' } },
                    grid: { color: '#333' }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: 'silver',
                        callback: val => 'AED ' + val.toLocaleString()
                    },
                    grid: { color: '#333' }
                }
            }
        }
    }
);
</script>

</body>
</html>
