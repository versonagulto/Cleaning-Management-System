<?php
require 'db.php';

$sql = "SELECT emp.name, AVG(e.score) AS avg_score
        FROM employees emp
        LEFT JOIN evaluations e ON emp.id = e.employee_id
        GROUP BY emp.id
        ORDER BY emp.name";
$stmt = $pdo->query($sql);
$data = $stmt->fetchAll();

$names = [];
$scores = [];
foreach ($data as $row) {
    $names[] = $row['name'];
    $scores[] = $row['avg_score'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Evaluation Chart</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <h2>Average Evaluation Scores</h2>
  <canvas id="evaluationChart" height="120"></canvas>
  <a href="view_evaluations.php" class="btn btn-secondary mt-3">Back to Evaluations</a>
</div>
<script>
const ctx = document.getElementById('evaluationChart').getContext('2d');
const evaluationChart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($names) ?>,
        datasets: [{
            label: 'Average Score',
            data: <?= json_encode($scores) ?>,
            backgroundColor: 'rgba(54, 162, 235, 0.7)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1
        }]
    },
    options: {
        scales: {
            y: {
                min: 0,
                max: 100,
                beginAtZero: true
            }
        }
    }
});
</script>
</body>
</html>
