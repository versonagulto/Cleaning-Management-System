<?php
require 'db.php';

// Get filter values
$selectedMonth = $_GET['month'] ?? date('Y-m');

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $date = $_POST["report_date"];
    $sales = floatval($_POST["sales_amount"]);
    $expenses = floatval($_POST["expenses"]);

    $stmt = $pdo->prepare("INSERT INTO daily_sales (report_date, sales_amount, expenses) VALUES (?, ?, ?)");
    $stmt->execute([$date, $sales, $expenses]);

    header("Location: sales_report.php?month=$selectedMonth");
    exit();
}

// Fetch filtered data
$stmt = $pdo->prepare("SELECT * FROM daily_sales WHERE DATE_FORMAT(report_date, '%Y-%m') = ? ORDER BY report_date ASC");
$stmt->execute([$selectedMonth]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Current month name
$currentMonthLabel = date('F Y', strtotime($selectedMonth . '-01'));

// Monthly summary for Chart.js
$monthlyStmt = $pdo->query("SELECT DATE_FORMAT(report_date, '%Y-%m') AS month,
    SUM(sales_amount) AS total_sales,
    SUM(expenses) AS total_expenses,
    SUM(sales_amount - expenses) AS total_income
    FROM daily_sales
    GROUP BY month ORDER BY month ASC");

$months = $salesData = $expensesData = $incomeData = [];
while ($row = $monthlyStmt->fetch(PDO::FETCH_ASSOC)) {
    $months[] = $row['month'];
    $salesData[] = (float)$row['total_sales'];
    $expensesData[] = (float)$row['total_expenses'];
    $incomeData[] = (float)$row['total_income'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sales Report - <?= htmlspecialchars($currentMonthLabel) ?></title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
<style>
    body { background-color: #ffffff; color: #30232d; }
    h1,h5 { color: #30232d; font-weight: bold; }
    .btn-primary, .btn-export { background-color: #d55053; border-color: #d55053; color: #fff; }
    .btn-primary:hover, .btn-export:hover { background-color: #fae9d7; color: #30232d; }
    .table thead { background-color: #f1c095; color: #30232d; font-weight: bold; }
    .table tbody tr:nth-child(odd) { background-color: #fae9d7; }
    .table tbody tr:hover { background-color: #f1c095; }
    .negative { color: red; font-weight: bold; }
    .positive { color: #30232d; font-weight: bold; }
    .summary-card { border-radius: 8px; padding: 20px; margin-bottom: 20px; background-color: #fae9d7; }
    .summary-number { font-size: 1.8rem; font-weight: bold; color: #d55053; }
    .form-control, .form-select { border-radius: 6px; }
    .chart-container { margin-top: 40px; }
    @media (max-width: 768px) {
        .table-responsive { overflow-x: auto; }
        .form-inline { flex-direction: column; align-items: stretch; }
        .form-inline .form-control, .form-inline .btn { margin-bottom: 10px; width: 100%; }
    }
</style>
</head>
<body class="p-4">
<div class="container">

  <!-- Header -->
  <div class="row align-items-center mb-4">
    <div class="col-md-2 text-center text-md-left mb-2 mb-md-0">
      <img src="assets/logo.png" alt="Logo" class="img-fluid" style="max-height:70px;">
    </div>
    <div class="col-md-10 text-center text-md-left">
      <h1>Sales Report</h1>
      <p class="mb-0">View and analyze sales data for <?= htmlspecialchars($currentMonthLabel) ?></p>
    </div>
  </div>

  <!-- Back Button -->
  <div class="text-right mb-4">
    <a href="accounting.php" class="btn btn-secondary">← Back to Accounting System</a>
  </div>

  <!-- Filters -->
  <form method="get" class="form-inline justify-content-center mb-4">
    <label class="mr-2 font-weight-bold">Select Month:</label>
    <input type="month" name="month" class="form-control mr-2" value="<?= $selectedMonth ?>">
    <button class="btn btn-primary">Apply</button>
  </form>

  <!-- Add Entry Form -->
  <form method="POST" class="form-inline justify-content-center mb-4">
    <input type="date" name="report_date" class="form-control mr-2" required>
    <input type="number" name="sales_amount" class="form-control mr-2" placeholder="Sales Amount" step="0.01" required>
    <input type="number" name="expenses" class="form-control mr-2" placeholder="Expenses" step="0.01" required>
    <button class="btn btn-primary">Add Entry</button>
  </form>

  <!-- Summary Cards -->
  <?php
    $total_sales = $total_expenses = $total_gross = 0;
    foreach ($rows as $row) {
        $total_sales += (float)$row['sales_amount'];
        $total_expenses += (float)$row['expenses'];
        $total_gross += ((float)$row['sales_amount'] - (float)$row['expenses']);
    }
  ?>
  <div class="row text-center mb-4">
    <div class="col-md-3">
      <div class="summary-card">
        Total Sales
        <div class="summary-number"><?= number_format($total_sales, 2) ?></div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="summary-card">
        Total Expenses
        <div class="summary-number"><?= number_format($total_expenses, 2) ?></div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="summary-card">
        Gross Income
        <div class="summary-number <?= $total_gross < 0 ? 'negative' : 'positive' ?>">
          <?= number_format($total_gross, 2) ?>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="summary-card">
        Entries
        <div class="summary-number"><?= count($rows) ?></div>
      </div>
    </div>
  </div>

  <!-- Sales Table -->
  <div class="table-responsive">
    <table class="table table-bordered table-hover">
      <thead>
        <tr>
          <th>No.</th>
          <th>Date</th>
          <th>Day</th>
          <th>Sales Amount (AED)</th>
          <th>Expenses (AED)</th>
          <th>Gross Income (AED)</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $index => $row):
          $sales = (float)$row['sales_amount'];
          $expenses = (float)$row['expenses'];
          $gross = $sales - $expenses;
          $day = date('l', strtotime($row['report_date']));
        ?>
        <tr>
          <td><?= $index + 1 ?></td>
          <td><?= htmlspecialchars($row['report_date']) ?></td>
          <td><?= $day ?></td>
          <td><?= number_format($sales, 2) ?></td>
          <td><?= number_format($expenses, 2) ?></td>
          <td class="<?= $gross < 0 ? 'negative' : 'positive' ?>"><?= number_format($gross, 2) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot class="font-weight-bold">
        <tr>
          <td colspan="3" class="text-right">TOTAL:</td>
          <td><?= number_format($total_sales, 2) ?></td>
          <td><?= number_format($total_expenses, 2) ?></td>
          <td class="<?= $total_gross < 0 ? 'negative' : 'positive' ?>"><?= number_format($total_gross, 2) ?></td>
        </tr>
      </tfoot>
    </table>
  </div>

  <!-- Export Buttons -->
  <div class="mb-4 text-right">
    <button class="btn btn-export mr-2">Export PDF</button>
    <button class="btn btn-export mr-2">Export Excel</button>
    <button class="btn btn-export">Print</button>
  </div>

  <!-- Chart -->
  <div class="chart-container">
    <h5 class="text-center mb-3">📊 Monthly Sales Overview</h5>
    <canvas id="monthlyChart" height="100"></canvas>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('monthlyChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($months) ?>,
        datasets: [
            { label: 'Sales', backgroundColor: '#d55053', data: <?= json_encode($salesData) ?> },
            { label: 'Expenses', backgroundColor: '#f1c095', data: <?= json_encode($expensesData) ?> },
            { label: 'Gross Income', backgroundColor: '#fae9d7', data: <?= json_encode($incomeData) ?> }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'top' },
            title: { display: true, text: 'Monthly Sales vs Expenses vs Income' }
        },
        scales: {
            y: { beginAtZero: true }
        }
    }
});
</script>
</body>
</html>
