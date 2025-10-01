<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php';

// Pagination setup
$limit = 7;
$page = isset($_GET['page']) && intval($_GET['page']) > 0 ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Handle delete
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $pdo->prepare("DELETE FROM evaluations WHERE id = ?");
    $stmt->execute([$delete_id]);
    header("Location: view_evaluations.php?page=$page");
    exit;
}

// Get total evaluations count
$total_stmt = $pdo->query("SELECT COUNT(*) FROM evaluations");
$total_evals = $total_stmt->fetchColumn();
$total_pages = ceil($total_evals / $limit);

// Fetch paginated evaluations
$sql = "SELECT e.*, emp.name AS employee_name
        FROM evaluations e
        JOIN employees emp ON e.employee_id = emp.id
        ORDER BY e.evaluation_date DESC
        LIMIT $limit OFFSET $offset";
$stmt = $pdo->query($sql);
$evaluations = $stmt->fetchAll();

// Fetch score distribution for chart
$score_dist_stmt = $pdo->query("SELECT score, COUNT(*) as count FROM evaluations GROUP BY score ORDER BY score ASC");
$score_data = $score_dist_stmt->fetchAll(PDO::FETCH_ASSOC);
$chart_labels = [];
$chart_counts = [];
foreach ($score_data as $row) {
    $chart_labels[] = $row['score'];
    $chart_counts[] = $row['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>View Evaluations</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body {
      background-color: #f4f6f9;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .container {
      max-width: 1100px;
    }
    h2 {
      margin-bottom: 25px;
      font-weight: 700;
      color: #343a40;
    }
    .btn-custom {
      border-radius: 50px;
    }
    .table thead th {
      background-color: #0d6efd;
      color: #fff;
      vertical-align: middle;
    }
    .table tbody tr:hover {
      background-color: #eef2f7;
    }
    .action-buttons a {
      margin-right: 6px;
    }
  </style>
</head>
<body>
  <div class="container py-5">
    <h2><i class="bi bi-clipboard-check-fill me-2 text-primary"></i>Evaluations List</h2>

    <div class="mb-3 d-flex flex-wrap gap-2">
      <a href="evaluations.php" class="btn btn-outline-secondary btn-custom">
        <i class="bi bi-arrow-left-circle"></i> Back to Dashboard
      </a>
      <a href="add_evaluation.php" class="btn btn-primary btn-custom">
        <i class="bi bi-plus-circle"></i> Add New Evaluation
      </a>
      <a href="report_evaluations.php" class="btn btn-info btn-custom">
        <i class="bi bi-bar-chart-line"></i> View Reports
      </a>
    </div>

    <div class="card shadow-sm border-0 mb-4">
      <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0">
          <thead>
            <tr>
              <th>Employee</th>
              <th>Evaluator</th>
              <th>Score</th>
              <th>Comments</th>
              <th>Date</th>
              <th style="width: 150px;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($evaluations) == 0): ?>
              <tr><td colspan="6" class="text-center text-muted py-4">No evaluations found.</td></tr>
            <?php else: ?>
              <?php foreach ($evaluations as $eval): ?>
                <?php
                // Determine badge color
                if ($eval['score'] >= 80) {
                    $badge_class = 'bg-success';
                } elseif ($eval['score'] >= 50) {
                    $badge_class = 'bg-warning text-dark';
                } else {
                    $badge_class = 'bg-danger';
                }
                ?>
                <tr>
                  <td><?= htmlspecialchars($eval['employee_name']) ?></td>
                  <td><?= htmlspecialchars($eval['evaluator']) ?></td>
                  <td>
                    <span class="badge <?= $badge_class ?>"><?= htmlspecialchars($eval['score']) ?></span>
                  </td>
                  <td><?= nl2br(htmlspecialchars($eval['comments'])) ?></td>
                  <td><?= htmlspecialchars($eval['evaluation_date']) ?></td>
                  <td class="action-buttons">
                    <a href="edit_evaluation.php?id=<?= $eval['id'] ?>" class="btn btn-sm btn-warning">
                      <i class="bi bi-pencil-square"></i> Edit
                    </a>
                    <a href="view_evaluations.php?delete_id=<?= $eval['id'] ?>&page=<?= $page ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this evaluation?');">
                      <i class="bi bi-trash"></i> Delete
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <?php if ($total_pages > 1): ?>
    <nav aria-label="Evaluations Pagination" class="mt-3">
      <ul class="pagination justify-content-center">
        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
          <a class="page-link" href="?page=<?= $page - 1 ?>">Previous</a>
        </li>
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
          <li class="page-item <?= ($page === $i) ? 'active' : '' ?>">
            <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
          </li>
        <?php endfor; ?>
        <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
          <a class="page-link" href="?page=<?= $page + 1 ?>">Next</a>
        </li>
      </ul>
    </nav>
    <?php endif; ?>

    <!-- Chart Card -->
    <div class="card shadow-sm border-0 mt-5">
      <div class="card-header bg-primary text-white">
        <i class="bi bi-bar-chart"></i> Score Distribution
      </div>
      <div class="card-body">
        <canvas id="scoreChart" height="120"></canvas>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const ctx = document.getElementById('scoreChart').getContext('2d');
    const scoreChart = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: <?= json_encode($chart_labels) ?>,
        datasets: [{
          label: 'Count',
          data: <?= json_encode($chart_counts) ?>,
          backgroundColor: '#0d6efd'
        }]
      },
      options: {
        scales: {
          x: {
            title: { display: true, text: 'Score' }
          },
          y: {
            beginAtZero: true,
            title: { display: true, text: 'Number of Evaluations' }
          }
        }
      }
    });
  </script>
</body>
</html>
