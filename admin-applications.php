<?php
session_start();
require 'db.php';

// Enable error reporting for debugging (remove in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM job_applications WHERE id = ?");
    if ($stmt->execute([$id])) {
        header("Location: admin-applications.php");
        exit();
    } else {
        die("Failed to delete application.");
    }
}

// Handle mark as reviewed
if (isset($_GET['reviewed'])) {
    $id = intval($_GET['reviewed']);
    $stmt = $pdo->prepare("UPDATE job_applications SET reviewed = 1 WHERE id = ?");
    if ($stmt->execute([$id])) {
        header("Location: admin-applications.php");
        exit();
    } else {
        die("Failed to mark application as reviewed.");
    }
}

// Handle mark as unreviewed
if (isset($_GET['unreview'])) {
    $id = intval($_GET['unreview']);
    $stmt = $pdo->prepare("UPDATE job_applications SET reviewed = 0 WHERE id = ?");
    if ($stmt->execute([$id])) {
        header("Location: admin-applications.php");
        exit();
    } else {
        die("Failed to unmark application as reviewed.");
    }
}

// Handle show on website
if (isset($_GET['public'])) {
    $id = intval($_GET['public']);
    $stmt = $pdo->prepare("UPDATE job_applications SET public_visible = 1 WHERE id = ?");
    if ($stmt->execute([$id])) {
        header("Location: admin-applications.php");
        exit();
    } else {
        die("Failed to make application public.");
    }
}

// Handle hide from website
if (isset($_GET['hide'])) {
    $id = intval($_GET['hide']);
    $stmt = $pdo->prepare("UPDATE job_applications SET public_visible = 0 WHERE id = ?");
    if ($stmt->execute([$id])) {
        header("Location: admin-applications.php");
        exit();
    } else {
        die("Failed to hide application.");
    }
}

// Date filtering
$filter_sql = '';
$params = [];

if (isset($_GET['filter'])) {
    $filter = $_GET['filter'];
    if ($filter === 'today') {
        $filter_sql = "WHERE DATE(applied_at) = CURDATE()";
    } elseif ($filter === 'yesterday') {
        $filter_sql = "WHERE DATE(applied_at) = CURDATE() - INTERVAL 1 DAY";
    } elseif ($filter === 'last7') {
        $filter_sql = "WHERE applied_at >= CURDATE() - INTERVAL 7 DAY";
    } elseif ($filter === 'lastmonth') {
        $filter_sql = "WHERE MONTH(applied_at) = MONTH(CURRENT_DATE - INTERVAL 1 MONTH) AND YEAR(applied_at) = YEAR(CURRENT_DATE - INTERVAL 1 MONTH)";
    } elseif ($filter === 'lastyear') {
        $filter_sql = "WHERE YEAR(applied_at) = YEAR(CURRENT_DATE - INTERVAL 1 YEAR)";
    } elseif ($filter === 'custom' && !empty($_GET['start']) && !empty($_GET['end'])) {
        $start = $_GET['start'];
        $end = $_GET['end'];

        // Validate date format (simple check)
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
            $filter_sql = "WHERE DATE(applied_at) BETWEEN ? AND ?";
            $params = [$start, $end];
        } else {
            die("Invalid date format for custom filter.");
        }
    }
}

$sql = "SELECT * FROM job_applications $filter_sql ORDER BY applied_at DESC";
$stmt = $pdo->prepare($sql);
if (!$stmt->execute($params)) {
    $errorInfo = $stmt->errorInfo();
    die("Database query error: " . $errorInfo[2]);
}
$applications = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Admin — Applications</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" />
  <style>
    body { margin: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; }
    .sidebar { width: 220px; background: #212529; color: #fff; position: fixed; height: 100vh; padding: 20px; }
    .sidebar a { color: #ffc107; text-decoration: none; display: block; margin: 10px 0; font-weight: bold; }
    .sidebar a:hover { color: #fff; }
    .main { margin-left: 240px; padding: 20px; background: #fff; min-height: 100vh; }
    .filter-group { margin-bottom: 20px; }
    table { width: 100%; }
    th { background: #343a40; color: #fff; }
    .btn-sm { font-size: 0.8rem; }
    @media print {
      .sidebar, .filter-group, .btn-print { display: none; }
      .main { margin: 0; }
      table th, table td { font-size: 0.8rem; }
    }
  </style>
</head>
<body>
  <nav class="sidebar">
    <a href="hrm-dashboard.php">Back to Dashboard</a>
    <a href="admin-jobs.php">Job Positions</a>
  </nav>

  <main class="main">
    <h2>Job Applications — Admin Panel</h2>

    <div class="filter-group">
      <a href="?filter=today" class="btn btn-outline-dark btn-sm">Today</a>
      <a href="?filter=yesterday" class="btn btn-outline-dark btn-sm">Yesterday</a>
      <a href="?filter=last7" class="btn btn-outline-dark btn-sm">Last 7 Days</a>
      <a href="?filter=lastmonth" class="btn btn-outline-dark btn-sm">Last Month</a>
      <a href="?filter=lastyear" class="btn btn-outline-dark btn-sm">Last Year</a>

      <form method="get" style="display:inline;">
        <input type="hidden" name="filter" value="custom" />
        <input type="text" name="start" id="start" placeholder="Start Date" class="form-control d-inline" style="width: 130px;" />
        <input type="text" name="end" id="end" placeholder="End Date" class="form-control d-inline" style="width: 130px;" />
        <button type="submit" class="btn btn-dark btn-sm">Filter</button>
      </form>
      <button onclick="window.print();" class="btn btn-success btn-sm btn-print">Print</button>
    </div>

    <table class="table table-bordered table-striped">
      <thead>
        <tr>
          <th>ID</th>
          <th>Full Name</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Position</th>
          <th>Cover Letter</th>
          <th>Resume</th>
          <th>Applied At</th>
          <th>Reviewed</th>
          <th>Public</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($applications): ?>
          <?php foreach ($applications as $app): ?>
          <tr>
            <td><?= htmlspecialchars($app['id']) ?></td>
            <td><?= htmlspecialchars($app['full_name']) ?></td>
            <td><?= htmlspecialchars($app['email']) ?></td>
            <td><?= htmlspecialchars($app['phone']) ?></td>
            <td><?= htmlspecialchars($app['position']) ?></td>
            <td><?= nl2br(htmlspecialchars($app['cover_letter'])) ?></td>
            <td>
              <?php
              if (!empty($app['resume'])) {
                  $resumeFile = '/uploads/resumes/' . basename($app['resume']);
                  $fullPath = $_SERVER['DOCUMENT_ROOT'] . $resumeFile;
                  if (file_exists($fullPath)) {
                      echo '<a href="' . htmlspecialchars($resumeFile) . '" target="_blank" rel="noopener noreferrer">View</a>';
                  } else {
                      echo 'File Missing';
                  }
              } else {
                  echo 'N/A';
              }
              ?>
            </td>
            <td><?= htmlspecialchars($app['applied_at']) ?></td>
            <td>
              <?php if ($app['reviewed']): ?>
                <span class="text-success font-weight-bold">Yes</span>
                <a class="btn btn-warning btn-sm" href="?unreview=<?= htmlspecialchars($app['id']) ?>">Unmark</a>
              <?php else: ?>
                <span class="text-danger font-weight-bold">No</span>
                <a class="btn btn-success btn-sm" href="?reviewed=<?= htmlspecialchars($app['id']) ?>">Mark Reviewed</a>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($app['public_visible']): ?>
                <span class="text-primary font-weight-bold">Yes</span>
                <a class="btn btn-secondary btn-sm" href="?hide=<?= htmlspecialchars($app['id']) ?>">Hide</a>
              <?php else: ?>
                <span>No</span>
                <a class="btn btn-info btn-sm" href="?public=<?= htmlspecialchars($app['id']) ?>">Show</a>
              <?php endif; ?>
            </td>
            <td>
              <a class="btn btn-danger btn-sm" href="?delete=<?= htmlspecialchars($app['id']) ?>" onclick="return confirm('Are you sure you want to delete this application?');">Delete</a>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="11" class="text-center text-muted">No applications found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
  <script>
    flatpickr("#start", { dateFormat: "Y-m-d" });
    flatpickr("#end", { dateFormat: "Y-m-d" });
  </script>
</body>
</html>
