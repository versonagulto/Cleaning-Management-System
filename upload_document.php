<?php
require 'db.php';

// Fetch employees for dropdown
$stmt = $pdo->query("SELECT id, name FROM employees ORDER BY name");
$employees = $stmt->fetchAll();

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $employee_id = intval($_POST['employee_id']);
    $doc_name = trim($_POST['doc_name']);

    if (isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['document']['tmp_name'];
        $file_name = basename($_FILES['document']['name']);
        $upload_dir = 'uploads/';

        // Create directory if not exists
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        // Create unique file name
        $file_path = $upload_dir . uniqid() . '_' . $file_name;

        if (move_uploaded_file($file_tmp, $file_path)) {
            // Insert into database
            $sql = "INSERT INTO documents (employee_id, doc_name, file_path) VALUES (?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$employee_id, $doc_name, $file_path]);

            $message = "Document uploaded successfully!";
        } else {
            $message = "Failed to move uploaded file.";
        }
    } else {
        $message = "Please select a valid file.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Upload Document</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <h2>Upload Employee Document</h2>
  <?php if ($message): ?>
    <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
  <?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="bg-white p-4 rounded shadow-sm">
    <div class="mb-3">
      <label for="employee_id" class="form-label">Employee</label>
      <select name="employee_id" id="employee_id" class="form-select" required>
        <option value="">Select Employee</option>
        <?php foreach ($employees as $emp): ?>
          <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="mb-3">
      <label for="doc_name" class="form-label">Document Name</label>
      <input type="text" name="doc_name" id="doc_name" class="form-control" required>
    </div>
    <div class="mb-3">
      <label for="document" class="form-label">Select File</label>
      <input type="file" name="document" id="document" class="form-control" required>
    </div>
    <button type="submit" class="btn btn-primary">Upload Document</button>
    <a href="view_documents.php" class="btn btn-secondary">View Documents</a>
  </form>
</div>
</body>
</html>
