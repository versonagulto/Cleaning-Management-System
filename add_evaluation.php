<?php
require 'db.php';

// Fetch all employees for dropdown
$stmt = $pdo->query("SELECT id, name FROM employees ORDER BY name");
$employees = $stmt->fetchAll();

$message = "";
$errors = [];

$employee_id = "";
$evaluator = "";
$score = "";
$comments = "";
$evaluation_date = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $employee_id = intval($_POST['employee_id']);
    $evaluator = trim($_POST['evaluator']);
    $score = intval($_POST['score']);
    $comments = trim($_POST['comments']);
    $evaluation_date = $_POST['evaluation_date'];

    // Basic validation
    if (!$employee_id) $errors[] = "Please select an employee.";
    if ($evaluator === "") $errors[] = "Evaluator name is required.";
    if ($score < 0 || $score > 100) $errors[] = "Score must be between 0 and 100.";
    if (!$evaluation_date) $errors[] = "Evaluation date is required.";

    if (empty($errors)) {
        $sql = "INSERT INTO evaluations (employee_id, evaluator, score, comments, evaluation_date)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$employee_id, $evaluator, $score, $comments, $evaluation_date]);

        $message = "Evaluation added successfully!";

        // Reset form values
        $employee_id = $evaluator = $score = $comments = $evaluation_date = "";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Add Employee Evaluation</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      background: #f8f9fa;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .container {
      max-width: 600px;
    }
    form {
      background: white;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 5px 15px rgb(0 0 0 / 0.1);
    }
    h2 {
      margin-bottom: 30px;
      font-weight: 700;
      color: #343a40;
    }
  </style>
</head>
<body>
  <div class="container py-5">
    <h2>Add Employee Evaluation</h2>

    <?php if ($message): ?>
      <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <ul class="mb-0">
          <?php foreach ($errors as $error): ?>
            <li><?= htmlspecialchars($error) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" novalidate>
      <div class="mb-3">
        <label for="employee_id" class="form-label">Employee</label>
        <select name="employee_id" id="employee_id" class="form-select" required>
          <option value="">Select Employee</option>
          <?php foreach ($employees as $emp): ?>
            <option value="<?= $emp['id'] ?>" <?= ($employee_id == $emp['id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($emp['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="mb-3">
        <label for="evaluator" class="form-label">Evaluator</label>
        <input
          type="text"
          name="evaluator"
          id="evaluator"
          class="form-control"
          value="<?= htmlspecialchars($evaluator) ?>"
          required
          minlength="2"
        />
      </div>

      <div class="mb-3">
        <label for="score" class="form-label">Score (0-100)</label>
        <input
          type="number"
          name="score"
          id="score"
          class="form-control"
          min="0"
          max="100"
          value="<?= htmlspecialchars($score) ?>"
          required
          oninput="if(this.value > 100) this.value = 100; if(this.value < 0) this.value = 0;"
        />
      </div>

      <div class="mb-3">
        <label for="comments" class="form-label">Comments</label>
        <textarea
          name="comments"
          id="comments"
          class="form-control"
          rows="4"
        ><?= htmlspecialchars($comments) ?></textarea>
      </div>

      <div class="mb-3">
        <label for="evaluation_date" class="form-label">Evaluation Date</label>
        <input
          type="date"
          name="evaluation_date"
          id="evaluation_date"
          class="form-control"
          value="<?= htmlspecialchars($evaluation_date) ?>"
          required
        />
      </div>

      <button type="submit" class="btn btn-primary">Add Evaluation</button>
      <a href="view_evaluations.php" class="btn btn-secondary ms-2">View Evaluations</a>
    </form>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
