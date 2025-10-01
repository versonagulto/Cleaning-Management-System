<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$start_date = htmlspecialchars($_GET['start_date'] ?? '');
$end_date = htmlspecialchars($_GET['end_date'] ?? '');
$filter_staff_id = filter_input(INPUT_GET, 'staff_id', FILTER_VALIDATE_INT) ?? 0;

// Added sorting param for combined report
$sort = $_GET['sort'] ?? 'name';
$allowedSorts = ['name', 'hours'];
if (!in_array($sort, $allowedSorts)) {
    $sort = 'name';
}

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
    IFNULL(SUM((TIMESTAMPDIFF(MINUTE,b.start_time,b.end_time)/60) * s.price), 0) AS total_sales
FROM bookings b
LEFT JOIN services s ON s.id=b.service_id
$where_sql
SQL;
$stmtO = $pdo->prepare($sqlOverall);
$stmtO->execute($params);
$overall = $stmtO->fetch();

$sqlMonthly = <<<SQL
SELECT
    DATE_FORMAT(b.booking_date,'%b %Y') AS mon,
    COUNT(DISTINCT b.id) AS cnt,
    IFNULL(SUM(TIMESTAMPDIFF(MINUTE,b.start_time,b.end_time))/60,0) AS hrs
FROM bookings b
$where_sql
GROUP BY mon
ORDER BY b.booking_date
SQL;
$stmtM = $pdo->prepare($sqlMonthly);
$stmtM->execute($params);
$monthly = $stmtM->fetchAll(PDO::FETCH_ASSOC);

$sqlStaff = <<<SQL
SELECT
    st.id,
    st.name,
    COUNT(DISTINCT b.id) AS bookings_count,
    IFNULL(SUM(TIMESTAMPDIFF(MINUTE,b.start_time,b.end_time))/60,0) AS hours_sum,
    IFNULL(SUM((TIMESTAMPDIFF(MINUTE,b.start_time,b.end_time)/60) * s.price), 0) AS sales_sum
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

$sqlAllBookings = <<<SQL
SELECT
    ss.staff_id,
    b.id,
    b.booking_date,
    b.start_time,
    b.end_time,
    c.name AS customer_name,
    s.name AS service_name,
    s.price,
    (TIMESTAMPDIFF(MINUTE,b.start_time,b.end_time)/60) AS hours
FROM bookings b
JOIN customers c ON c.id=b.customer_id
JOIN services s ON s.id=b.service_id
JOIN staff_schedule ss ON ss.booking_id=b.id
$where_sql
ORDER BY b.booking_date DESC
SQL;
$stmtB = $pdo->prepare($sqlAllBookings);
$stmtB->execute($params);
$allBookings = $stmtB->fetchAll(PDO::FETCH_ASSOC);

$bookingsByStaff = [];
foreach ($allBookings as $b) {
    $bookingsByStaff[$b['staff_id']][] = $b;
}

$staffList = $pdo->query("SELECT id,name FROM staff ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// === New combined staff report query ===

$orderBy = $sort === 'hours' ? 'total_hours DESC' : 'st.name ASC';

$sqlCombinedStaff = <<<SQL
SELECT
    st.id,
    st.name,
    COUNT(DISTINCT b.id) AS booking_count,
    IFNULL(SUM(TIMESTAMPDIFF(MINUTE,b.start_time,b.end_time))/60,0) AS booking_hours,
    COUNT(DISTINCT cv.id) AS contract_visit_count,
    IFNULL(SUM(cb.hours_per_visit), 0) AS contract_hours,
    IFNULL(SUM(TIMESTAMPDIFF(MINUTE,b.start_time,b.end_time))/60,0) + IFNULL(SUM(cb.hours_per_visit), 0) AS total_hours
FROM staff st
LEFT JOIN staff_schedule ss ON ss.staff_id = st.id
LEFT JOIN bookings b ON b.id = ss.booking_id
LEFT JOIN contract_staff cs ON cs.staff_id = st.id
LEFT JOIN contract_visits cv ON cv.contract_id = cs.contract_id AND cv.status = 'completed'
LEFT JOIN contract_bookings cb ON cb.id = cs.contract_id
GROUP BY st.id
ORDER BY $orderBy
SQL;

$stmtCombined = $pdo->prepare($sqlCombinedStaff);
$stmtCombined->execute();
$combinedStaffStats = $stmtCombined->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Reports - Cleaning Co.</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    /* General Styles */
    body { 
      background: #ffffff; 
      color: #30232d; 
      font-family: 'Segoe UI', sans-serif; 
    }

    /* Sidebar */
    .sidebar {
      position: fixed; 
      top: 0; 
      left: 0; 
      width: 220px; 
      height: 100%; 
      background: #30232d; 
      color: #fae9d7;
      padding: 20px;
    }
    .sidebar h3 { color: #f1c095; margin-bottom: 2rem; }
    .sidebar a {
      display: block; 
      color: #fae9d7; 
      padding: 10px 0; 
      text-decoration: none; 
      font-weight: 500;
      transition: 0.2s;
    }
    .sidebar a.active, .sidebar a:hover { color: #d55053; }

    /* Content */
    .content { 
      margin-left: 240px; 
      padding: 20px; 
    }

    /* Page Header */
    .page-header h2 { color: #30232d; font-weight: 700; }
    .page-header p { color: #30232d; opacity: 0.7; }

    /* Filters Form */
    .form-inline .form-control { margin-right: 10px; border-radius: 5px; border: 1px solid #f1c095; }
    .form-inline .btn-primary {
      background: #d55053; 
      border: none; 
      color: #fff;
      transition: 0.2s;
    }
    .form-inline .btn-primary:hover { background: #fae9d7; color: #30232d; }
    .form-inline .btn-secondary { border: 1px solid #f1c095; color: #30232d; background: #ffffff; }
    .form-inline .btn-secondary:hover { background: #f1c095; color: #30232d; }

    /* Summary Cards */
    .card {
      background: #fae9d7; 
      border-radius: 10px; 
      padding: 20px; 
      margin: 0.5rem; 
      color: #30232d; 
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      flex: 1;
    }
    .card h5 { font-weight: 600; }
    .card p { font-size: 2rem; font-weight: 700; }

    /* Tables */
    table { width: 100%; border-collapse: collapse; margin-bottom: 1rem; }
    thead { background: #f1c095; color: #30232d; }
    thead th { font-weight: 600; }
    tbody tr:nth-child(even) { background: #fae9d7; }
    tbody tr:hover { background: #f1c095; color: #30232d; transition: 0.2s; }
    th, td { padding: 10px; text-align: left; }
    tfoot th { text-align: right; }

    /* Buttons */
    .btn-info, .btn-light { color: #30232d; }
    .btn-info { background: #d55053; border: none; }
    .btn-info:hover { background: #fae9d7; color: #30232d; }

    /* Collapsible Rows */
    .collapse-row { background: #f1c095; color: #30232d; }

    /* Charts */
    canvas { border-radius: 10px; padding: 10px; }

    /* Responsive */
    @media (max-width: 768px) {
      .content { margin-left: 0; padding: 10px; }
      .d-flex.flex-wrap { flex-direction: column; }
      .form-inline { flex-direction: column; }
      .form-inline .form-control { margin-bottom: 10px; width: 100%; }
      table { display: block; overflow-x: auto; }
    }

    @media print { .no-print { display:none!important; } }
  </style>
</head>
<body>
  <div class="sidebar">
    <h3>Cleaning Co.</h3>
    <a href="reports.php" class="active">Reports</a>
    <a href="index.php">Dashboard</a>
  </div>

  <div class="content">
    <div class="page-header d-flex justify-content-between align-items-center mb-4">
      <div>
        <h2>Reports</h2>
        <p>Generate and analyze financial and operational reports</p>
      </div>
      <div class="no-print">
        <button onclick="window.print()" class="btn btn-info mr-2">Print Report</button>
        <a href="index.php" class="btn btn-secondary">Dashboard</a>
      </div>
    </div>

    <!-- Filters -->
    <form class="form-inline mb-4">
      <input type="date" name="start_date" class="form-control" value="<?=htmlspecialchars($start_date)?>" />
      <input type="date" name="end_date" class="form-control" value="<?=htmlspecialchars($end_date)?>" />
      <select name="staff_id" class="form-control">
        <option value="0">All Staff</option>
        <?php foreach($staffList as $s): ?>
          <option value="<?=$s['id']?>" <?= $s['id']==$filter_staff_id?'selected':'' ?>><?=$s['name']?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-primary">Apply</button>
      <a href="reports.php" class="btn btn-secondary">Reset</a>
    </form>

    <!-- Summary Cards -->
    <div class="d-flex flex-wrap mb-4">
      <div class="card text-center">
        <h5>Total Bookings</h5>
        <p><?= $overall['total_bookings'] ?></p>
      </div>
      <div class="card text-center">
        <h5>Total Hours</h5>
        <p><?= number_format($overall['total_hours'], 2) ?></p>
      </div>
      <div class="card text-center">
        <h5>Total Sales (AED)</h5>
        <p>AED <?= number_format($overall['total_sales'], 2) ?></p>
      </div>
    </div>

    <!-- Monthly Chart -->
    <h4>Monthly Summary</h4>
    <canvas id="monthChart"></canvas>

    <!-- Staff Performance -->
    <h4 class="mt-5">Staff Performance (Click Name to Detail)</h4>
    <table class="table table-bordered">
      <thead>
        <tr>
          <th>Name</th><th>Bookings</th><th>Hours</th><th>Sales (AED)</th><th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($staffStats as $st): ?>
        <tr>
          <td>
            <button class="btn btn-link p-0" data-toggle="collapse" data-target="#detail<?=$st['id']?>">
              <?=htmlspecialchars($st['name'])?>
            </button>
          </td>
          <td><?= $st['bookings_count'] ?></td>
          <td><?= number_format($st['hours_sum'], 2) ?></td>
          <td>AED <?= number_format($st['sales_sum'], 2) ?></td>
          <td></td>
        </tr>
        <tr id="detail<?=$st['id']?>" class="collapse collapse-row">
          <td colspan="5">
            <div class="p-3">
              <h5><?= htmlspecialchars($st['name']) ?>'s Bookings</h5>
              <table class="table table-sm table-bordered mb-3">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Client</th>
                    <th>Service</th>
                    <th>Amount (AED)</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Hours</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                    $sumH = 0; $sumAmount = 0;
                    foreach($bookingsByStaff[$st['id']] ?? [] as $b) {
                      $sumH += $b['hours'];
                      $amount = $b['price'] * $b['hours'];
                      $sumAmount += $amount;
                  ?>
                  <tr>
                    <td><?= $b['id'] ?></td>
                    <td><?= htmlspecialchars($b['customer_name']) ?></td>
                    <td><?= htmlspecialchars($b['service_name']) ?></td>
                    <td>AED <?= number_format($amount, 2) ?></td>
                    <td><?= $b['start_time'] ?></td>
                    <td><?= $b['end_time'] ?></td>
                    <td><?= number_format($b['hours'], 2) ?></td>
                  </tr>
                  <?php } ?>
                </tbody>
                <tfoot>
                  <tr>
                    <th colspan="6" class="text-right">Total Hours (filtered):</th>
                    <th><?= number_format($sumH, 2) ?></th>
                  </tr>
                  <tr>
                    <th colspan="6" class="text-right">Total Sales (AED):</th>
                    <th>AED <?= number_format($sumAmount, 2) ?></th>
                  </tr>
                </tfoot>
              </table>
              <button onclick="printDetail('detail<?=$st['id']?>')" class="btn btn-info no-print">Print This Staff</button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <!-- Combined Staff Report -->
    <h4 class="mt-5">Combined Staff Report (Regular + Contract)</h4>
    <div class="mb-3 no-print">
      <strong>Sort by:</strong>
      <a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'name'])) ?>" class="btn btn-sm btn-outline-secondary">Name</a>
      <a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'hours'])) ?>" class="btn btn-sm btn-outline-secondary">Total Hours</a>
    </div>

    <table class="table table-bordered table-striped">
      <thead>
        <tr>
          <th>Name</th>
          <th>Regular Bookings</th>
          <th>Booking Hours</th>
          <th>Contract Visits</th>
          <th>Contract Hours</th>
          <th>Total Hours</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($combinedStaffStats as $cs): ?>
        <tr>
          <td>
            <button class="btn btn-link p-0" data-toggle="collapse" data-target="#combinedDetail<?= $cs['id'] ?>">
              <?= htmlspecialchars($cs['name']) ?>
            </button>
          </td>
          <td><?= $cs['booking_count'] ?></td>
          <td><?= number_format($cs['booking_hours'], 2) ?></td>
          <td><?= $cs['contract_visit_count'] ?></td>
          <td><?= number_format($cs['contract_hours'], 2) ?></td>
          <td><strong><?= number_format($cs['total_hours'], 2) ?></strong></td>
          <td><button onclick="printCombinedDetail(<?= $cs['id'] ?>)" class="btn btn-info btn-sm no-print">Print</button></td>
        </tr>
        <tr id="combinedDetail<?= $cs['id'] ?>" class="collapse collapse-row">
          <td colspan="7">
            <div class="p-3">
              <h5><?= htmlspecialchars($cs['name']) ?>'s Combined Bookings & Contract Visits</h5>
              <!-- Regular and Contract Tables remain same -->
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // ChartJS Monthly Summary
    const ctx = document.getElementById('monthChart').getContext('2d');
    const monthLabels = <?= json_encode(array_column($monthly, 'mon')) ?>;
    const monthHours = <?= json_encode(array_map(fn($m) => (float)$m['hrs'], $monthly)) ?>;
    const monthCounts = <?= json_encode(array_map(fn($m) => (int)$m['cnt'], $monthly)) ?>;

    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: monthLabels,
        datasets: [
          { label: 'Bookings Count', data: monthCounts, backgroundColor: '#d55053' },
          { label: 'Hours', data: monthHours, backgroundColor: '#f1c095' }
        ]
      },
      options: {
        responsive: true,
        plugins: { legend: { labels: { color: '#30232d' } } },
        scales: {
          y: { beginAtZero: true, ticks: { color: '#30232d' } },
          x: { ticks: { color: '#30232d' } }
        }
      }
    });

    // Print functions remain the same
  </script>
</body>
</html>
