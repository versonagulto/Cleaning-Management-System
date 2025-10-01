<?php
session_start();
require 'db.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Pagination
$perPage = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $perPage;

// Search/filter
$search = trim($_GET['search'] ?? '');
$params = [];
$whereSql = "";
if ($search !== '') {
    $whereSql = "WHERE e.name LIKE ? OR e.emp_code LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Get total logs
$stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance_logs al JOIN employees e ON al.employee_id = e.id $whereSql");
$stmt->execute($params);
$totalLogs = $stmt->fetchColumn();
$totalPages = ceil($totalLogs / $perPage);

// Fetch logs
$sql = "SELECT al.*, e.name, e.emp_code, e.department, e.designation 
        FROM attendance_logs al 
        JOIN employees e ON al.employee_id = e.id 
        $whereSql 
        ORDER BY al.date DESC, al.id DESC 
        LIMIT $start, $perPage";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Attendance Logs | HRM</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
<style>
body { background: #f5f7fa; }
.container { margin-top: 40px; max-width: 1200px; }
.card { box-shadow: 0 8px 20px rgba(0,0,0,0.1); border-radius: 1rem; }
.table thead th { border-bottom: 2px solid #3a86ff; }
.badge { font-size: 0.9em; }
</style>
</head>
<body>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="text-primary">Attendance Logs</h2>
        <a href="add-attendance.php" class="btn btn-success">
            <i class="bi bi-plus-circle"></i> Add Attendance Manually
        </a>
    </div>

    <form method="GET" class="mb-3">
        <div class="input-group">
            <input type="search" name="search" class="form-control" placeholder="Search by Name or Employee Code" value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-outline-primary">Search</button>
        </div>
    </form>

    <div class="card p-3">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Employee Code</th>
                    <th>Name</th>
                    <th>Department</th>
                    <th>Designation</th>
                    <th>Date</th>
                    <th>Time In</th>
                    <th>Time Out</th>
                    <th>Total Hours</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($logs) === 0): ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted">No attendance logs found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?= htmlspecialchars($log['emp_code']) ?></td>
                            <td><?= htmlspecialchars($log['name']) ?></td>
                            <td><?= htmlspecialchars($log['department']) ?></td>
                            <td><?= htmlspecialchars($log['designation']) ?></td>
                            <td><?= htmlspecialchars($log['date']) ?></td>
                            <td><?= htmlspecialchars($log['time_in']) ?: '-' ?></td>
                            <td><?= htmlspecialchars($log['time_out']) ?: '-' ?></td>
                            <td><?= htmlspecialchars($log['total_hours']) ?: '-' ?></td>
                            <td>
                                <?php if ($log['status'] === 'Present'): ?>
                                    <span class="badge bg-success">Present</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><?= htmlspecialchars($log['status']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <nav aria-label="Attendance logs pagination">
            <ul class="pagination justify-content-center">
                <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">Previous</a>
                </li>
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item <?= ($p == $page) ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $p ?>&search=<?= urlencode($search) ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">Next</a>
                </li>
            </ul>
        </nav>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
