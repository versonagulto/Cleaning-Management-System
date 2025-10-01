<?php
require 'db.php';

// Fetch evaluations
$sql = "SELECT e.*, emp.name AS employee_name
        FROM evaluations e
        JOIN employees emp ON e.employee_id = emp.id
        ORDER BY e.evaluation_date DESC";
$stmt = $pdo->query($sql);
$evaluations = $stmt->fetchAll();

// Statistics
$total_evals = count($evaluations);
$avg_score = $pdo->query("SELECT AVG(score) FROM evaluations")->fetchColumn();
$avg_score = $avg_score ? round($avg_score, 2) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Evaluation Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      background: #f0f2f5;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    h2 {
      font-weight: 700;
      letter-spacing: 0.05em;
      color: #343a40;
    }
    .card {
      border-radius: 12px;
      transition: box-shadow 0.3s ease;
    }
    .card:hover {
      box-shadow: 0 8px 20px rgb(0 0 0 / 0.15);
    }
    table tbody tr:hover {
      background-color: #e9f5ff;
    }
    .btn-primary, .btn-outline-secondary {
      border-radius: 6px;
      padding: 0.5rem 1.2rem;
      font-weight: 600;
      letter-spacing: 0.03em;
    }
    .btn-group > a {
      margin-right: 0.5rem;
    }
    .footer {
      margin-top: 40px;
      text-align: center;
      color: #6c757d;
      font-size: 0.9rem;
    }
    @media (max-width: 576px) {
      .card .display-6 {
        font-size: 2rem;
      }
      .btn-group {
        flex-direction: column;
      }
      .btn-group > a {
        margin-bottom: 0.5rem;
        margin-right: 0;
      }
    }
  </style>
</head>
<body>
  <div class="container py-5">
    <header class="mb-5 text-center">
      <h2>Evaluation Dashboard</h2>
      <p class="text-muted fs-5">Track employee performance and evaluator feedback</p>
      <a href="hrm-dashboard.php" class="btn btn-outline-secondary mt-3">
        ← Back to HRM Dashboard
      </a>
    </header>

    <div class="row mb-4 gy-3 align-items-center">
      <div class="col-md-3">
        <div class="card text-center shadow-sm">
          <div class="card-body">
            <h5 class="card-title text-uppercase text-secondary mb-2">Total Evaluations</h5>
            <p class="display-6 text-primary mb-0"><?= $total_evals ?></p>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center shadow-sm">
          <div class="card-body">
            <h5 class="card-title text-uppercase text-secondary mb-2">Average Score</h5>
            <p class="display-6 text-success mb-0"><?= $avg_score ?></p>
          </div>
        </div>
      </div>
      <div class="col-md-6 d-flex justify-content-md-end gap-3">
        <a href="add_evaluation.php" class="btn btn-primary btn-lg shadow-sm">+ Add Evaluation</a>
        <a href="chart_evaluations.php" class="btn btn-outline-secondary btn-lg shadow-sm">View Charts</a>
      </div>
    </div>

    <div class="table-responsive shadow-sm rounded bg-white">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Employee</th>
            <th>Evaluator</th>
            <th>Score</th>
            <th>Comments</th>
            <th>Date</th>
            <th style="min-width: 130px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($total_evals === 0): ?>
            <tr><td colspan="6" class="text-center text-muted py-5">No evaluations found.</td></tr>
          <?php else: ?>
            <?php foreach ($evaluations as $eval): ?>
              <tr>
                <td><?= htmlspecialchars($eval['employee_name']) ?></td>
                <td><?= htmlspecialchars($eval['evaluator']) ?></td>
                <td><?= htmlspecialchars($eval['score']) ?></td>
                <td style="white-space: pre-wrap;"><?= nl2br(htmlspecialchars($eval['comments'])) ?></td>
                <td><?= htmlspecialchars($eval['evaluation_date']) ?></td>
                <td>
                  <div class="btn-group" role="group" aria-label="Actions">
                    <a href="edit_evaluation.php?id=<?= $eval['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                    <a href="view_evaluations.php?delete_id=<?= $eval['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this evaluation?');">Delete</a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <footer class="footer">
      &copy; <?= date('Y') ?> Your Company. All rights reserved.
    </footer>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
