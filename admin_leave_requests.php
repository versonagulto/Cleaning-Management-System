<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';

// Allow any logged-in user (remove admin-only restriction)
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$limit = 10;
$page = isset($_GET['page']) && intval($_GET['page']) > 0 ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;
$search = trim($_GET['search'] ?? '');

if (isset($_POST['action'], $_POST['leave_id'])) {
    $leave_id = intval($_POST['leave_id']);
    $action = $_POST['action'];

    $stmtLeave = $pdo->prepare("SELECT l.*, emp.name AS employee_name, emp.email, lt.name AS leave_type_name, emp.id as emp_id
        FROM employee_leaves l
        JOIN employees emp ON l.employee_id = emp.id
        JOIN leave_types lt ON l.leave_type_id = lt.id
        WHERE l.id = ?");
    $stmtLeave->execute([$leave_id]);
    $leave = $stmtLeave->fetch();

    if ($leave && $leave['status'] === 'Pending') {
        if ($action === 'approve') {
            $pdo->prepare("UPDATE employee_leaves SET status = 'Approved' WHERE id = ?")->execute([$leave_id]);

            // Update leave balance (make sure your column name matches 'balance_days')
            $stmtBalance = $pdo->prepare("SELECT balance_days FROM leave_balances WHERE employee_id = ? AND leave_type_id = ?");
            $stmtBalance->execute([$leave['emp_id'], $leave['leave_type_id']]);
            $balanceRow = $stmtBalance->fetch();

            $newBalance = $balanceRow ? max(0, $balanceRow['balance_days'] - $leave['total_days']) : 0;

            if ($balanceRow) {
                $pdo->prepare("UPDATE leave_balances SET balance_days = ? WHERE employee_id = ? AND leave_type_id = ?")
                    ->execute([$newBalance, $leave['emp_id'], $leave['leave_type_id']]);
            } else {
                $pdo->prepare("INSERT INTO leave_balances (employee_id, leave_type_id, balance_days) VALUES (?, ?, ?)")
                    ->execute([$leave['emp_id'], $leave['leave_type_id'], $newBalance]);
            }

            // Email sending removed here

        } elseif ($action === 'reject') {
            $pdo->prepare("UPDATE employee_leaves SET status = 'Rejected' WHERE id = ?")->execute([$leave_id]);

            // Email sending removed here
        }
    }

    header('Location: admin_leave_requests.php?page=' . $page . '&search=' . urlencode($search));
    exit;
}

$where = '';
$params = [];
if ($search !== '') {
    $where = "WHERE emp.name LIKE ? OR lt.name LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM employee_leaves l
    JOIN employees emp ON l.employee_id = emp.id
    JOIN leave_types lt ON l.leave_type_id = lt.id
    $where");
$stmtCount->execute($params);
$total_rows = $stmtCount->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$sql = "SELECT l.*, emp.name AS employee_name, lt.name AS leave_type_name
        FROM employee_leaves l
        JOIN employees emp ON l.employee_id = emp.id
        JOIN leave_types lt ON l.leave_type_id = lt.id
        $where
        ORDER BY l.applied_at DESC
        LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$leaves = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Admin Leave Requests</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
  <div class="container py-5">
    <h2>Admin - Leave Requests</h2>
    <a href="dashboard.php" class="btn btn-secondary mb-3">Back to Dashboard</a>

    <form method="get" class="mb-3 d-flex" role="search">
      <input type="text" name="search" class="form-control me-2" placeholder="Search employee or leave type" value="<?= htmlspecialchars($search) ?>" />
      <button type="submit" class="btn btn-primary">Search</button>
    </form>

    <table class="table table-bordered bg-white shadow-sm rounded">
      <thead class="table-primary">
        <tr>
          <th>Employee</th>
          <th>Leave Type</th>
          <th>Period</th>
          <th>Total Days</th>
          <th>Reason</th>
          <th>Status</th>
          <th>Applied At</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$leaves): ?>
          <tr><td colspan="8" class="text-center text-muted">No leave requests found.</td></tr>
        <?php else: ?>
          <?php foreach ($leaves as $l): ?>
            <tr>
              <td><?= htmlspecialchars($l['employee_name']) ?></td>
              <td><?= htmlspecialchars($l['leave_type_name']) ?></td>
              <td><?= htmlspecialchars($l['start_date']) ?> to <?= htmlspecialchars($l['end_date']) ?></td>
              <td><?= htmlspecialchars($l['total_days']) ?></td>
              <td style="white-space: pre-wrap;"><?= nl2br(htmlspecialchars($l['reason'])) ?></td>
              <td>
                <?php
                  $statusClass = 'secondary';
                  if ($l['status'] === 'Approved') $statusClass = 'success';
                  else if ($l['status'] === 'Rejected') $statusClass = 'danger';
                  else if ($l['status'] === 'Pending') $statusClass = 'warning';
                ?>
                <span class="badge bg-<?= $statusClass ?>"><?= $l['status'] ?></span>
              </td>
              <td><?= htmlspecialchars($l['applied_at']) ?></td>
              <td>
                <?php if ($l['status'] === 'Pending'): ?>
                <form method="post" class="d-inline">
                  <input type="hidden" name="leave_id" value="<?= $l['id'] ?>">
                  <button name="action" value="approve" class="btn btn-sm btn-success" onclick="return confirm('Approve this leave?');">Approve</button>
                </form>
                <form method="post" class="d-inline ms-1">
                  <input type="hidden" name="leave_id" value="<?= $l['id'] ?>">
                  <button name="action" value="reject" class="btn btn-sm btn-danger" onclick="return confirm('Reject this leave?');">Reject</button>
                </form>
                <?php else: ?>
                  <em>N/A</em>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>

    <?php if ($total_pages > 1): ?>
    <nav>
      <ul class="pagination justify-content-center">
        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
          <a class="page-link" href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>">Previous</a>
        </li>
        <?php for ($i=1; $i<=$total_pages; $i++): ?>
          <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
            <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
          </li>
        <?php endfor; ?>
        <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
          <a class="page-link" href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>">Next</a>
        </li>
      </ul>
    </nav>
    <?php endif; ?>
  </div>
</body>
</html>
