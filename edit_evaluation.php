<?php
require 'db.php';

$id = intval($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM evaluations WHERE id = ?");
$stmt->execute([$id]);
$evaluation = $stmt->fetch();

if (!$evaluation) {
    die("Evaluation not found.");
}

// Fetch employees for dropdown
$employees = $pdo->query("SELECT id, name FROM employees ORDER BY name")->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $employee_id = intval($_POST['employee_id']);
    $evaluator = trim($_POST['evaluator']);
    $score = intval($_POST['score']);
    $comments = trim($_POST['comments']);
    $evaluation_date = $_POST['evaluation_date'];

    $sql = "UPDATE evaluations
            SET employee_id = ?, evaluator = ?, score = ?, comments = ?, evaluation_date = ?
            WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$employee_id, $evaluator, $score, $comments, $evaluation_date, $id]);

    header("Location: view_evaluations.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Evaluation</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <h2>Edit Evaluation</h2>
  <form method="post" class="bg-white p-4 rounded shadow-sm">
    <div class="mb-3">
      <label for="employee_id" class="form-label">Employee</label>
      <select name="employee_id" id="employee_id" class="form-select" required>
        <?php foreach ($employees as $emp): ?>
          <option value="<?= $emp['id'] ?>" <?= $emp['id'] == $evaluation['employee_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($emp['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="mb-3">
      <label for="evaluator" class="form-label">Evaluator</label>
      <input type="text" name="evaluator" id="evaluator" class="form-control" value="<?= htmlspecialchars($evaluation['evaluator']) ?>" required>
    </div>
    <div class="mb-3">
      <label for="score" class="form-label">Score (0-100)</label>
      <input type="number" name="score" id="score" class="form-control" min="0" max="100" value="<?= $evaluation['score'] ?>" required>
    </div>
    <div class="mb-3">
      <label for="comments" class="form-label">Comments</label>
      <textarea name="comments" id="comments" class="form-control" rows="4"><?= htmlspecialchars($evaluation['comments']) ?></textarea>
    </div>
    <div class="mb-3">
      <label for="evaluation_date" class="form-label">Evaluation Date</label>
      <input type="date" name="evaluation_date" id="evaluation_date" class="form-control" value="<?= $evaluation['evaluation_date'] ?>" required>
    </div>
    <button type="submit" class="btn btn-success">Update Evaluation</button>
    <a href="view_evaluations.php" class="btn btn-secondary">Cancel</a>
  </form>
</div>
</body>
</html>
