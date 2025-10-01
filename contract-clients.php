<?php
session_start();
require 'db.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

$statusFilter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$dateFilter = $_GET['date_filter'] ?? '';
$customStart = $_GET['custom_start'] ?? '';
$customEnd = $_GET['custom_end'] ?? '';

// Base SQL to get contracts with customer & service info
$sql = "SELECT cb.*, c.name AS customer_name, s.name AS service_name
        FROM contract_bookings cb
        JOIN customers c ON cb.customer_id = c.id
        JOIN services s ON cb.service_id = s.id
        WHERE 1";

$params = [];

// Apply status filter if selected
if (!empty($statusFilter)) {
    $sql .= " AND cb.status = ?";
    $params[] = $statusFilter;
}

// Search filter on customer name
if (!empty($search)) {
    $sql .= " AND c.name LIKE ?";
    $params[] = '%' . $search . '%';
}

// Date filter logic
$today = date('Y-m-d');
switch ($dateFilter) {
    case 'today':
        $sql .= " AND cb.start_date = ?";
        $params[] = $today;
        break;
    case 'this_month':
        $sql .= " AND YEAR(cb.start_date) = ? AND MONTH(cb.start_date) = ?";
        $params[] = date('Y');
        $params[] = date('m');
        break;
    case 'this_year':
        $sql .= " AND YEAR(cb.start_date) = ?";
        $params[] = date('Y');
        break;
    case 'custom':
        if ($customStart && $customEnd) {
            $sql .= " AND cb.start_date BETWEEN ? AND ?";
            $params[] = $customStart;
            $params[] = $customEnd;
        } elseif ($customStart) {
            $sql .= " AND cb.start_date >= ?";
            $params[] = $customStart;
        } elseif ($customEnd) {
            $sql .= " AND cb.start_date <= ?";
            $params[] = $customEnd;
        }
        break;
    default:
        // no date filter applied
}

$sql .= " ORDER BY cb.start_date DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $contracts = $stmt->fetchAll();

    // Auto-update status to completed if applicable
    foreach ($contracts as &$contract) {
        if ($contract['status'] === 'active') {
            $contract_id = $contract['id'];

            // Check incomplete visits
            $stmtVisits = $pdo->prepare("SELECT COUNT(*) FROM contract_visits WHERE contract_id = ? AND status != 'completed'");
            $stmtVisits->execute([$contract_id]);
            $incomplete_visits = $stmtVisits->fetchColumn();

            // Sum total paid
            $stmtPaid = $pdo->prepare("SELECT SUM(amount_paid) FROM contract_payments WHERE contract_id = ?");
            $stmtPaid->execute([$contract_id]);
            $total_paid = (float)$stmtPaid->fetchColumn();

            // Use stored total_cost for expected total
            $expected_total = (float)$contract['total_cost'];

            if ($incomplete_visits == 0 && $total_paid >= $expected_total) {
                // Update contract status to completed
                $updateStmt = $pdo->prepare("UPDATE contract_bookings SET status = 'completed' WHERE id = ?");
                $updateStmt->execute([$contract_id]);
                $contract['status'] = 'completed';
            }
        }
    }

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Calculate total monthly cost for all contracts shown using stored total_cost
$totalMonthlyCostScreen = 0;
foreach ($contracts as $c) {
    $totalMonthlyCostScreen += (float)$c['total_cost'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Contract Clients</title>
  <link rel="icon" type="image/png" href="assets/logo.png" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>
  body {
    background: #181a29;
    color: #fff;
    font-family: 'Segoe UI', sans-serif;
    margin: 0;
    padding: 0;
  }

  .container {
    max-width: 100%;
    padding: 2rem 1rem;
  }

  h2 {
    font-weight: 600;
    font-size: 2rem;
    margin-bottom: 1.5rem;
    text-shadow: 0 1px 2px rgba(0,0,0,0.3);
  }

  .table-dark {
    background-color: #1f2235;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 0 15px rgba(0,0,0,0.4);
  }

  .table-dark th, .table-dark td {
    vertical-align: middle;
    border-top: 1px solid #2d3148;
    padding: 0.75rem;
    white-space: nowrap;
  }

  .table-dark thead {
    background-color: #22263d;
    color: #ffcb74;
  }

  .table-dark tbody tr:hover {
    background-color: #2d3148;
    cursor: pointer;
  }

  .table-dark td {
    font-size: 0.95rem;
  }

  .table-dark th:first-child,
  .table-dark td:first-child {
    border-left: none;
  }

  .table-dark th:last-child,
  .table-dark td:last-child {
    border-right: none;
  }

  .btn {
    font-weight: 600;
    border-radius: 6px;
    padding: 0.38rem 0.9rem;
    transition: background-color 0.25s ease, color 0.25s ease, box-shadow 0.25s ease;
    border: none;
    cursor: pointer;
    user-select: none;
    min-width: 90px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    letter-spacing: 0.04em;
  }

  .btn-sm {
    font-size: 0.8rem;
    padding: 0.25rem 0.6rem;
    min-width: 70px;
  }

  .btn-primary {
    background-color: #ffcb74;
    color: #181a29;
    box-shadow: 0 3px 8px #ffcb74aa;
  }

  .btn-primary:hover,
  .btn-primary:focus {
    background-color: #e6b65c;
    box-shadow: 0 4px 12px #e6b65cbb;
  }

  .btn-secondary {
    background-color: #444a70;
    color: #ddd;
  }

  .btn-secondary:hover {
    background-color: #5a6189;
  }

  .btn-danger {
    background-color: #dc3545;
    color: #fff;
  }

  .btn-danger:hover {
    background-color: #bd2130;
  }

  .btn-info {
    background-color: #17a2b8;
    color: #fff;
  }

  .btn-info:hover {
    background-color: #138496;
  }

  .form-control {
    margin-right: 0.5rem;
  }

  .btn:disabled {
    background-color: #666d94;
    color: #bbb;
    cursor: not-allowed;
  }

  .total-cost {
    margin-top: 0.5rem;
    font-weight: bold;
    font-size: 1.1rem;
    color: #0f9d58;
    text-align: right;
  }

  .progress-bar-completed {
    background-color: #28a745;
  }

  /* Print styles */
  #printableReport {
    visibility: hidden;
    height: 0;
    overflow: hidden;
  }

  @media print {
    body * {
      visibility: hidden;
    }

    #printableReport,
    #printableReport * {
      visibility: visible;
    }

    #printableReport {
      position: absolute;
      left: 0;
      top: 0;
      width: 100%;
      height: auto;
      overflow: visible;
      background: #fff;
      color: #000;
      padding: 20px 40px;
      font-family: Arial, sans-serif;
      font-size: 14pt;
      line-height: 1.4;
    }

    #printableReport h2 {
      margin-bottom: 20px;
      font-size: 18pt;
      font-weight: bold;
      text-align: center;
      text-transform: uppercase;
      letter-spacing: 1.5px;
    }

    #printableReport table {
      width: 100%;
      border-collapse: collapse;
      margin: 0 auto;
      box-shadow: 0 0 5px rgba(0, 0, 0, 0.1);
    }

    #printableReport th,
    #printableReport td {
      border: 1px solid #444;
      padding: 12px 15px;
      text-align: left;
    }

    #printableReport thead {
      background-color: #f0f0f0;
    }

    #printableReport tbody tr:nth-child(even) {
      background-color: #fafafa;
    }

    #printableReport tfoot tr {
      background-color: #ddd;
      font-weight: bold;
    }
  }

  /* Responsive tweak */
  @media (max-width: 992px) {
    .table-dark thead {
      display: none;
    }

    .table-dark tr {
      display: block;
      margin-bottom: 1rem;
      border: 1px solid #333;
      border-radius: 10px;
      padding: 1rem;
      background-color: #1f2235;
    }

    .table-dark td {
      display: flex;
      justify-content: space-between;
      padding: 0.5rem 0;
      border: none;
    }

    .table-dark td::before {
      content: attr(data-label);
      font-weight: bold;
      flex: 1;
      color: #ffcb74;
      margin-right: 1rem;
    }
  }
</style>

<script>
function onDateFilterChange() {
  const dateFilter = document.getElementById('date_filter').value;
  const customDates = document.getElementById('custom_dates');
  if (dateFilter === 'custom') {
    customDates.style.display = 'inline-flex';
  } else {
    customDates.style.display = 'none';
  }
}

// Call on page load to keep state consistent
window.onload = function() {
  onDateFilterChange();
};

function printSummaryReport() {
  window.print();
}
</script>

</head>
<body class="p-4">

<div class="container">
  <h2 class="mb-4">Contract Clients</h2>

  <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($_SESSION['success']) ?></div>
    <?php unset($_SESSION['success']); ?>
  <?php endif; ?>

  <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error']) ?></div>
    <?php unset($_SESSION['error']); ?>
  <?php endif; ?>

  <form method="get" class="form-inline mb-3">

    <input type="text" name="search" placeholder="Search by customer" class="form-control" value="<?= htmlspecialchars($search) ?>" />

    <select name="status" class="form-control">
      <option value="">All Status</option>
      <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
      <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
      <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
    </select>

    <select name="date_filter" id="date_filter" class="form-control" onchange="onDateFilterChange()">
      <option value="" <?= $dateFilter === '' ? 'selected' : '' ?>>All Dates</option>
      <option value="today" <?= $dateFilter === 'today' ? 'selected' : '' ?>>Today</option>
      <option value="this_month" <?= $dateFilter === 'this_month' ? 'selected' : '' ?>>This Month</option>
      <option value="this_year" <?= $dateFilter === 'this_year' ? 'selected' : '' ?>>This Year</option>
      <option value="custom" <?= $dateFilter === 'custom' ? 'selected' : '' ?>>Custom Range</option>
    </select>

    <div id="custom_dates" style="display:none; margin-left:10px;">
      <input type="date" name="custom_start" class="form-control" value="<?= htmlspecialchars($customStart) ?>" />
      <input type="date" name="custom_end" class="form-control ml-2" value="<?= htmlspecialchars($customEnd) ?>" />
    </div>

    <button type="submit" class="btn btn-primary">Filter</button>

    <a href="index.php" class="btn btn-secondary ml-auto mr-2">Back to Dashboard</a>
    <a href="add-contract.php" class="btn btn-success">Add New Contract</a>

  </form>

  <?php if (!empty($contracts)): ?>
    <button class="btn btn-info mb-3" onclick="printSummaryReport()">Print Summary Report</button>

    <div class="table-responsive">
      <table class="table table-dark table-hover">
        <thead>
          <tr>
            <th>ID</th>
            <th>Customer</th>
            <th>Service</th>
            <th>Start</th>
            <th>End</th>
            <th>Visits (Remaining/Total)</th>
            <th>Monthly Cost (AED)</th>
            <th>Status</th>
            <th>Progress</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($contracts as $c):
              $completed = $c['total_visits'] - $c['remaining_visits'];
              $progress = $c['total_visits'] > 0 ? round(($completed / $c['total_visits']) * 100) : 0;
              // Use stored total_cost instead of calculating
              $total_cost = (float) $c['total_cost'];
          ?>
            <tr>
              <td data-label="ID"><?= $c['id'] ?></td>
              <td data-label="Customer"><?= htmlspecialchars($c['customer_name']) ?></td>
              <td data-label="Service"><?= htmlspecialchars($c['service_name']) ?></td>
              <td data-label="Start"><?= htmlspecialchars($c['start_date']) ?></td>
              <td data-label="End"><?= htmlspecialchars($c['end_date']) ?></td>
              <td data-label="Visits"><?= $c['remaining_visits'] ?> / <?= $c['total_visits'] ?></td>
              <td data-label="Monthly Cost" title="Stored total cost from DB"><?= number_format($total_cost, 2) ?></td>
              <td data-label="Status"><?= ucfirst($c['status']) ?></td>
              <td data-label="Progress" style="width: 150px;">
                <div class="progress" style="height: 20px;">
                  <div class="progress-bar progress-bar-completed" role="progressbar"
                       style="width: <?= $progress ?>%"
                       aria-valuenow="<?= $progress ?>"
                       aria-valuemin="0" aria-valuemax="100">
                    <?= $progress ?>%
                  </div>
                </div>
              </td>
              <td data-label="Actions">
                <a href="contract-details.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-info">Details</a>
                <?php if ($c['status'] === 'active'): ?>
                  <a href="edit-contract-save.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                  <a href="cancel-contract.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Cancel this contract?')">Cancel</a>
                  <a href="contract-payment.php?contract_id=<?= $c['id'] ?>" class="btn btn-sm btn-success">Add Payment</a>
                  <a href="contract-details.php?id=<?= $c['id'] ?>#payments" class="btn btn-sm btn-info">View Payments</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <div class="total-cost">
        Total Monthly Cost (AED): <?= number_format($totalMonthlyCostScreen, 2) ?>
      </div>
    </div>
  <?php else: ?>
    <div class="alert alert-info">No contracts found.</div>
  <?php endif; ?>

  <div id="printableReport">
    <h2>Summary Report</h2>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Customer</th>
          <th>Service</th>
          <th>Start</th>
          <th>End</th>
          <th>Visits (Remaining/Total)</th>
          <th>Monthly Cost (AED)</th>
        </tr>
      </thead>
      <tbody>
        <?php
          $totalMonthlyCostPrint = 0;
          foreach ($contracts as $c):
              $cost = (float) $c['total_cost'];
              $totalMonthlyCostPrint += $cost;
        ?>
          <tr>
            <td><?= $c['id'] ?></td>
            <td><?= htmlspecialchars($c['customer_name']) ?></td>
            <td><?= htmlspecialchars($c['service_name']) ?></td>
            <td><?= htmlspecialchars($c['start_date']) ?></td>
            <td><?= htmlspecialchars($c['end_date']) ?></td>
            <td><?= $c['remaining_visits'] ?> / <?= $c['total_visits'] ?></td>
            <td><?= number_format($cost, 2) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="6" style="text-align: right;">Total Monthly Cost (AED):</td>
          <td><?= number_format($totalMonthlyCostPrint, 2) ?></td>
        </tr>
      </tfoot>
    </table>
  </div>

</div>

</body>
</html>
