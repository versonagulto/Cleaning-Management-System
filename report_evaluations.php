<?php
require 'db.php';

// Fetch data
$sql = "SELECT emp.name, COUNT(e.id) AS total_evals, AVG(e.score) AS avg_score
        FROM employees emp
        LEFT JOIN evaluations e ON emp.id = e.employee_id
        GROUP BY emp.id
        ORDER BY emp.name";
$stmt = $pdo->query($sql);
$reports = $stmt->fetchAll();

// Prepare chart data
$employee_names = [];
$avg_scores = [];
foreach ($reports as $r) {
    $employee_names[] = $r['name'];
    $avg_scores[] = $r['avg_score'] !== null ? round($r['avg_score'], 2) : 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Evaluation Reports</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" />
  <style>
    body {
      background-color: #f8f9fa;
    }
    .container {
      max-width: 950px;
    }
    h2 {
      font-weight: 700;
      color: #343a40;
    }
    .logo {
      max-height: 60px;
    }
    .signature-block {
      margin-top: 80px;
    }
    @media print {
      .no-print {
        display: none !important;
      }
      .signature-block {
        margin-top: 60px;
      }
    }
  </style>
</head>
<body>
<div class="container py-4">
  <div class="d-flex align-items-center mb-3">
    <img src="assets/logo.png" alt="Company Logo" class="logo me-3">
    <h2>Evaluation Reports</h2>
  </div>

  <div class="d-flex justify-content-between mb-3 no-print">
    <div>
      <a href="evaluations.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left-circle"></i> Back to Dashboard
      </a>
      <a href="add_evaluation.php" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Add Evaluation
      </a>
    </div>
    <button onclick="window.print()" class="btn btn-success">
      <i class="bi bi-printer"></i> Print Report
    </button>
  </div>

  <!-- Chart -->
  <?php if (count($reports) > 0): ?>
  <canvas id="scoreChart" class="mb-4"></canvas>
  <?php endif; ?>

  <div class="table-responsive">
    <table class="table table-bordered table-striped align-middle">
      <thead class="table-primary">
        <tr>
          <th>Employee</th>
          <th>Total Evaluations</th>
          <th>Average Score</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($reports) == 0): ?>
          <tr><td colspan="3" class="text-center text-muted">No data found.</td></tr>
        <?php else: ?>
          <?php foreach ($reports as $r): ?>
            <tr>
              <td><?= htmlspecialchars($r['name']) ?></td>
              <td><?= htmlspecialchars($r['total_evals']) ?></td>
              <td><?= $r['avg_score'] !== null ? round($r['avg_score'], 2) : 'N/A' ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Signature block (visible also in print) -->
  <div class="signature-block">
    <p>__________________________</p>
    <p><strong>Manager Signature</strong></p>
    <p>Date: ____________</p>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php if (count($reports) > 0): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  const ctx = document.getElementById('scoreChart').getContext('2d');
  const scoreChart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: <?= json_encode($employee_names) ?>,
      datasets: [{
        label: 'Average Score',
        data: <?= json_encode($avg_scores) ?>,
        backgroundColor: 'rgba(54, 162, 235, 0.7)',
        borderColor: 'rgba(54, 162, 235, 1)',
        borderWidth: 1
      }]
    },
    options: {
      scales: {
        y: {
          beginAtZero: true,
          max: 100
        }
      },
      plugins: {
        legend: {
          display: false
        }
      }
    }
  });
</script>
<?php endif; ?>
</body>
</html>
