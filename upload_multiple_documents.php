<?php
require 'db.php';

$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id = intval($_POST['employee_id'] ?? 0);

    if ($employee_id <= 0) {
        $error = "Please select a valid employee.";
    } elseif (empty($_FILES['documents']) || !isset($_FILES['documents']['name']) || count($_FILES['documents']['name']) === 0) {
        $error = "Please select at least one document to upload.";
    } else {
        $uploadDir = 'uploads/documents/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $uploadedCount = 0;

        for ($i = 0; $i < count($_FILES['documents']['name']); $i++) {
            $fileName = basename($_FILES['documents']['name'][$i]);
            $tmpName = $_FILES['documents']['tmp_name'][$i];
            $fileSize = $_FILES['documents']['size'][$i];
            $fileError = $_FILES['documents']['error'][$i];

            if ($fileError === UPLOAD_ERR_OK && $fileSize > 0) {
                // Sanitize filename and create unique name to avoid collisions
                $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $safeName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', pathinfo($fileName, PATHINFO_FILENAME));
                $newFileName = $safeName . '_' . time() . '_' . rand(1000,9999) . '.' . $ext;

                $destination = $uploadDir . $newFileName;

                if (move_uploaded_file($tmpName, $destination)) {
                    // Insert DB record
                    $stmt = $pdo->prepare("INSERT INTO documents (employee_id, doc_name, file_path, upload_date) VALUES (?, ?, ?, CURDATE())");
                    $stmt->execute([$employee_id, $fileName, $destination]);
                    $uploadedCount++;
                }
            }
        }

        if ($uploadedCount > 0) {
            $message = "$uploadedCount document(s) uploaded successfully.";
        } else {
            $error = "No files were uploaded. Please try again.";
        }
    }
}

// Fetch employees for dropdown
$employees = $pdo->query("SELECT id, name FROM employees ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Bulk Upload Documents</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      background-color: #f8f9fa;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .container {
      max-width: 600px;
      margin-top: 50px;
      background: #fff;
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 6px 15px rgb(0 0 0 / 0.1);
    }
  </style>
</head>
<body>
<div class="container">
  <h2 class="mb-4">Bulk Upload Employee Documents</h2>

  <?php if ($message): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
  <?php elseif ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form action="" method="post" enctype="multipart/form-data" novalidate>
    <div class="mb-3">
      <label for="employee_id" class="form-label">Select Employee</label>
      <select name="employee_id" id="employee_id" class="form-select" required>
        <option value="">-- Select Employee --</option>
        <?php foreach ($employees as $emp): ?>
          <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="mb-3">
      <label for="documents" class="form-label">Select Documents</label>
      <input type="file" name="documents[]" id="documents" class="form-control" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif" required>
      <div class="form-text">You can upload multiple files at once. Allowed types: pdf, doc, docx, xls, xlsx, jpg, jpeg, png, gif.</div>
    </div>

    <button type="submit" class="btn btn-primary">Upload Documents</button>
    <a href="manage_documents.php" class="btn btn-secondary ms-2">Back to Documents List</a>
  </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
