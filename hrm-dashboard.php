<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


require 'db.php'; // <- REQUIRED for $pdo to be defined

// Fetch counts for dashboard cards safely
try {
    $totalEmployees = $pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn();
    $activeEmployees = $pdo->query("SELECT COUNT(*) FROM employees WHERE status = 'Active'")->fetchColumn();
    $inactiveEmployees = $pdo->query("SELECT COUNT(*) FROM employees WHERE status = 'Inactive'")->fetchColumn();
    $month = date('Y-m');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE DATE_FORMAT(join_date, '%Y-%m') = ?");
    $stmt->execute([$month]);
    $joinedThisMonth = $stmt->fetchColumn();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>HRM Dashboard</title>
    <link rel="icon" type="image/png" href="assets/logo.png">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
    <style>
     /* Updated Dark Theme for HRM Dashboard */
body {
  min-height: 100vh;
  display: flex;
  margin: 0;
  background-color: #111;
  color: silver;
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

/* Sidebar styles */
.sidebar {
  width: 250px;
  background-color: #222;
  min-height: 100vh;
  color: white;
  box-shadow: 2px 0 5px rgba(0,0,0,0.5);
}
.sidebar a,
.sidebar .nav-link {
  color: silver;
  font-weight: 600;
  padding: 12px 20px;
  border-left: 4px solid transparent;
  transition: background-color 0.3s, color 0.3s, border-color 0.3s;
}
.sidebar .nav-link.active,
.sidebar .nav-link:hover {
  background-color: #ffcb74;
  color: #111;
  border-left: 4px solid #b38600;
}
.sidebar .nav-link small {
  font-size: 0.75rem;
  color: #bbb;
}
.sidebar .sidebar-heading {
  padding: 1rem 1.25rem;
  font-size: 0.85rem;
  text-transform: uppercase;
  color: #888;
}

/* Main content */
main.content {
  flex-grow: 1;
  padding: 20px;
  background-color: #111;
}
h1 {
  color: #ffcb74;
  font-weight: 700;
  text-shadow: 0 0 6px #ffcb74;
  margin-bottom: 30px;
}

/* Cards */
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
.card-title {
  font-size: 1.1rem;
  font-weight: 700;
}
.card-text.fs-3 {
  font-size: 2rem !important;
  font-weight: 900;
}

/* Responsive tweaks */
@media (max-width: 768px) {
  body {
    flex-direction: column;
  }
  .sidebar {
    width: 100%;
    height: auto;
    position: relative;
  }
}
    </style>
</head>
<body>

  <!-- Sidebar -->
  <nav class="sidebar d-flex flex-column p-3">
    <a href="hrm-dashboard.php" class="d-flex align-items-center mb-3 mb-md-0 me-md-auto text-white text-decoration-none">
      <i class="bi bi-gear-fill fs-4 me-2"></i>
      <span class="fs-4">HRM System</span>
    </a>
    <hr class="text-secondary" />

    <!-- Main Menu -->
    <ul class="nav nav-pills flex-column mb-auto">
      <li>
        <a href="index.php" class="nav-link active">
          <i class="bi bi-speedometer2 me-2"></i> Dashboard
        </a>
      </li>
      <li>
        <a href="admin-applications.php" class="nav-link text-white">
          <i class="bi bi-house-door-fill me-2"></i> Application Website
        </a>
      </li>
      <li>
        <a href="leaderboard.php" class="nav-link text-white">
          <i class="bi bi-briefcase-fill me-2"></i> Leaderboard
        </a>
      </li>
      <li>
        <a href="staff_calendar.php" class="nav-link text-white">
          <i class="bi bi-calendar-fill me-2"></i> Calendar
        </a>
      </li>
    </ul>

    <hr class="text-secondary" />

    <!-- HRM Modules -->
    <div class="sidebar-heading ps-3 mb-2">HRM Modules</div>
    <ul class="nav nav-pills flex-column mb-auto">
      <li>
        <a href="employees.php" class="nav-link text-white">
          <i class="bi bi-people-fill me-2"></i> Employees
          <br><small class="ps-4 text-muted">Basic employee profiles</small>
        </a>
      </li>
      <li>
        <a href="attendance-logs.php" class="nav-link text-white">
          <i class="bi bi-clock-fill me-2"></i> Attendance
          <br><small class="ps-4 text-muted">Daily clock-in/out records</small>
        </a>
      </li>
      <li>
        <a href="payroll.php" class="nav-link text-white">
          <i class="bi bi-cash-stack me-2"></i> Payroll
          <br><small class="ps-4 text-muted">Salary, allowances, deductions</small>
        </a>
      </li>
      <li>
        <a href="applicant.php" class="nav-link text-white">
          <i class="bi bi-person-badge-fill me-2"></i> Applicants
          <br><small class="ps-4 text-muted">Recruitment module</small>
        </a>
      </li>
      <li>
        <a href="evaluations.php" class="nav-link text-white">
          <i class="bi bi-bar-chart-fill me-2"></i> Evaluations
          <br><small class="ps-4 text-muted">Performance scores & comments</small>
        </a>
      </li>
      <li>
        <a href="leave-dashboard.php" class="nav-link text-white">
          <i class="bi bi-bar-chart-fill me-2"></i> Leave Management
          <br><small class="ps-4 text-muted">All Staff Leaves </small>
        </a>
      </li>
      <li>
        <a href="manage_documents.php" class="nav-link text-white">
          <i class="bi bi-folder-fill me-2"></i> Documents
          <br><small class="ps-4 text-muted">Employee contracts, IDs, files</small>
        </a>
      </li>
    </ul>
  </nav>

  <!-- Main Content -->
  <main class="content">
    <div class="container-fluid">
      <h1 class="mb-4">HRM Dashboard</h1>
      <div class="row g-4">
        <div class="col-md-3">
          <div class="card text-white bg-primary h-100">
            <div class="card-body">
              <h5 class="card-title">Total Employees</h5>
              <p class="card-text fs-3"><?php echo htmlspecialchars($totalEmployees); ?></p>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card text-white bg-success h-100">
            <div class="card-body">
              <h5 class="card-title">Active Employees</h5>
              <p class="card-text fs-3"><?php echo htmlspecialchars($activeEmployees); ?></p>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card text-white bg-danger h-100">
            <div class="card-body">
              <h5 class="card-title">Inactive Employees</h5>
              <p class="card-text fs-3"><?php echo htmlspecialchars($inactiveEmployees); ?></p>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card text-white bg-info h-100">
            <div class="card-body">
              <h5 class="card-title">Joined This Month</h5>
              <p class="card-text fs-3"><?php echo htmlspecialchars($joinedThisMonth); ?></p>
            </div>
          </div>
        </div>
      </div>

      <!-- Additional dashboard widgets can go here -->

    </div>
  </main>

  <!-- Bootstrap JS Bundle -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
