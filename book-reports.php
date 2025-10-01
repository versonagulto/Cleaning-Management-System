<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Pagination settings
$perPage = 15;
$page = isset($_GET['page']) && is_numeric($_GET['page']) && $_GET['page'] > 0 ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $perPage;

// Date filter input
$filter = $_GET['filter'] ?? '';
$customFrom = $_GET['from'] ?? '';
$customTo = $_GET['to'] ?? '';

$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$thisYear = date('Y');
$thisMonth = date('Y-m');

$startDate = null;
$endDate = null;

// Determine date range based on filter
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

// Build date filter SQL and params for Steps 1 & 2
$whereDateSQL = '';
$params = [];
if ($startDate && $endDate) {
    $whereDateSQL = " AND b.start_time BETWEEN :start_date AND :end_date ";
    $params[':start_date'] = $startDate;
    $params[':end_date'] = $endDate;
}

// ======= Collection Summary (total paid & pending) across all matching bookings =======
$summarySql = "
    SELECT 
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
    LEFT JOIN services s ON b.service_id = s.id
    LEFT JOIN vouchers v ON b.voucher_code = v.code
    LEFT JOIN (
        SELECT booking_id, COUNT(DISTINCT staff_id) AS staff_count
        FROM staff_schedule
        GROUP BY booking_id
    ) ss_count ON ss_count.booking_id = b.id
    WHERE 1=1
    $whereDateSQL
";

$summaryStmt = $pdo->prepare($summarySql);
foreach ($params as $key => $val) {
    $summaryStmt->bindValue($key, $val);
}
$summaryStmt->execute();
$summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

$totalPaidCollection = $summary['total_paid'] ?? 0;
$totalPendingCollection = $summary['total_pending'] ?? 0;

// Step 1: Find distinct customers with bookings in filter range for pagination
$countSql = "
    SELECT COUNT(DISTINCT c.id) AS total_clients
    FROM bookings b
    JOIN customers c ON b.customer_id = c.id
    WHERE 1=1
    $whereDateSQL
";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalClients = $countStmt->fetchColumn();
$totalPages = ceil($totalClients / $perPage);

// Step 2: Get list of customer IDs for current page (pagination)
$customerIdsSql = "
    SELECT DISTINCT c.id
    FROM bookings b
    JOIN customers c ON b.customer_id = c.id
    WHERE 1=1
    $whereDateSQL
    ORDER BY c.name ASC
    LIMIT :limit OFFSET :offset
";
$customerStmt = $pdo->prepare($customerIdsSql);
// Bind named date params
foreach ($params as $key => $val) {
    $customerStmt->bindValue($key, $val);
}
// Bind limit & offset
$customerStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$customerStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$customerStmt->execute();
$customerIds = $customerStmt->fetchAll(PDO::FETCH_COLUMN);

if (empty($customerIds)) {
    $report = [];
} else {
    $placeholders = implode(',', array_fill(0, count($customerIds), '?'));
    $sqlParams = $customerIds;  // customer IDs positional params

    $sql = "
        SELECT 
            c.name AS customer_name,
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
    ";

    if ($startDate && $endDate) {
        $sql .= " AND b.start_time BETWEEN ? AND ? ";
        $sqlParams[] = $startDate;
        $sqlParams[] = $endDate;
    }

    $sql .= "
        GROUP BY c.id
        ORDER BY c.name ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($sqlParams);
    $report = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Calculate grand totals for current page only
$sumPaid = 0;
$sumPending = 0;
foreach ($report as $row) {
    $sumPaid += $row['total_paid'];
    $sumPending += $row['total_pending'];
}

// Pagination link helper function
function pageLink($pageNum, $filter, $from, $to, $text = null) {
    $text = $text ?: $pageNum;
    $url = "?page=$pageNum";
    if ($filter) $url .= "&filter=" . urlencode($filter);
    if ($filter === 'custom' && $from && $to) {
        $url .= "&from=" . urlencode($from) . "&to=" . urlencode($to);
    }
    return "<a href='$url' class='btn btn-sm btn-outline-light mx-1'>$text</a>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Client Payment Report</title>
  <link rel="icon" type="image/png" href="assets/logo.png" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      background-color: #121212;
      color: #fff;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    table {
      color: #fff;
    }
    th, td {
      vertical-align: middle !important;
    }
    .paid {
      color: #4caf50;
      font-weight: 600;
    }
    .pending {
      color: #f44336;
      font-weight: 600;
    }
    .filter-section {
      margin-bottom: 1.5rem;
    }
    @media print {
      body {
        background: white !important;
        color: black !important;
      }
      .btn, .filter-section, .pagination {
        display: none !important;
      }
      table {
        color: black !important;
      }
      a[href]:after {
        content: none !important;
      }
    }
  </style>
</head>
<body class="p-4">

  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Client Payment Report</h2>
    <a href="bookings.php" class="btn btn-info">Back to Bookings</a>
  </div>

  <!-- Collection Summary -->
  <div class="summary-box text-white mb-4">
    <h5>Collection Summary</h5>
    <p><strong>Total Paid Amount:</strong> <span class="paid">AED <?= number_format($totalPaidCollection, 2) ?></span></p>
    <p><strong>Total Pending Amount:</strong> <span class="pending">AED <?= number_format($totalPendingCollection, 2) ?></span></p>
  </div>

  <form method="get" class="filter-section form-inline text-white">
    <label class="mr-2" for="filter">Filter by Date:</label>
    <select name="filter" id="filter" class="custom-select mr-2" onchange="toggleCustomDates()">
      <option value="" <?= $filter === '' ? 'selected' : '' ?>>All</option>
      <option value="today" <?= $filter === 'today' ? 'selected' : '' ?>>Today</option>
      <option value="yesterday" <?= $filter === 'yesterday' ? 'selected' : '' ?>>Yesterday</option>
      <option value="this_month" <?= $filter === 'this_month' ? 'selected' : '' ?>>This Month</option>
      <option value="this_year" <?= $filter === 'this_year' ? 'selected' : '' ?>>This Year</option>
      <option value="custom" <?= $filter === 'custom' ? 'selected' : '' ?>>Custom</option>
    </select>

    <div id="custom-date-inputs" style="display: <?= $filter === 'custom' ? 'inline-block' : 'none' ?>;">
      <input type="date" name="from" value="<?= htmlspecialchars($customFrom) ?>" class="form-control mr-2" />
      <input type="date" name="to" value="<?= htmlspecialchars($customTo) ?>" class="form-control mr-2" />
    </div>

    <button type="submit" class="btn btn-primary">Apply</button>
  </form>

  <?php if (empty($report)): ?>
    <div class="alert alert-info">No data available.</div>
  <?php else: ?>
    <div class="table-responsive mb-3">
      <table class="table table-dark table-bordered table-hover">
        <thead>
          <tr>
            <th>Client Name</th>
            <th>Total Paid (AED)</th>
            <th>Total Pending (AED)</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($report as $row): ?>
            <tr>
              <td><?= htmlspecialchars($row['customer_name']) ?></td>
              <td class="paid"><?= number_format($row['total_paid'], 2) ?></td>
              <td class="pending"><?= number_format($row['total_pending'], 2) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th>Grand Total (Page)</th>
            <th class="paid"><?= number_format($sumPaid, 2) ?></th>
            <th class="pending"><?= number_format($sumPending, 2) ?></th>
          </tr>
        </tfoot>
      </table>
    </div>

    <!-- Pagination -->
    <div class="d-flex justify-content-center mb-4">
      <?php 
        if ($page > 1) echo pageLink($page - 1, $filter, $customFrom, $customTo, '« Prev');
        for ($p = 1; $p <= $totalPages; $p++) {
          if ($p == $page) {
            echo "<span class='btn btn-sm btn-light mx-1'>$p</span>";
          } else {
            echo pageLink($p, $filter, $customFrom, $customTo);
          }
        }
        if ($page < $totalPages) echo pageLink($page + 1, $filter, $customFrom, $customTo, 'Next »');
      ?>
    </div>

    <!-- Print button -->
    <div class="text-center mb-4">
      <button onclick="window.print()" class="btn btn-warning">🖨️ Print Report</button>
    </div>
  <?php endif; ?>

  <form method="post" action="book-reports-export.php" class="text-center mb-4">
    <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>" />
    <input type="hidden" name="from" value="<?= htmlspecialchars($customFrom) ?>" />
    <input type="hidden" name="to" value="<?= htmlspecialchars($customTo) ?>" />
    <button type="submit" class="btn btn-success">📥 Export to Excel</button>
  </form>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    function toggleCustomDates() {
      const filter = document.getElementById('filter').value;
      const customDates = document.getElementById('custom-date-inputs');
      customDates.style.display = (filter === 'custom') ? 'inline-block' : 'none';
    }
  </script>
</body>
</html>
