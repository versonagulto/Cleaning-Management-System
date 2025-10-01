<?php
require 'db.php';

$employee_id = intval($_GET['employee_id'] ?? 0);

if ($employee_id <= 0) {
    die("Invalid employee ID.");
}

// Fetch employee name
$stmt = $pdo->prepare("SELECT name FROM employees WHERE id = ?");
$stmt->execute([$employee_id]);
$employee = $stmt->fetch();

if (!$employee) {
    die("Employee not found.");
}

// Handle document deletion
if (isset($_GET['delete_doc_id'])) {
    $doc_id = intval($_GET['delete_doc_id']);
    
    // Fetch file path before deletion
    $stmt = $pdo->prepare("SELECT file_path FROM documents WHERE id = ? AND employee_id = ?");
    $stmt->execute([$doc_id, $employee_id]);
    $doc = $stmt->fetch();
    
    if ($doc) {
        // Delete file from disk
        if (file_exists($doc['file_path'])) {
            unlink($doc['file_path']);
        }
        
        // Delete from DB
        $delStmt = $pdo->prepare("DELETE FROM documents WHERE id = ? AND employee_id = ?");
        $delStmt->execute([$doc_id, $employee_id]);
    }
    
    header("Location: employee_documents.php?employee_id=$employee_id");
    exit;
}

// Fetch documents for this employee
$stmt = $pdo->prepare("SELECT * FROM documents WHERE employee_id = ? ORDER BY upload_date DESC");
$stmt->execute([$employee_id]);
$documents = $stmt->fetchAll();

// Fetch all employees for dropdown in upload page (optional, could be used for upload_multiple_documents.php)
$employees = $pdo->query("SELECT id, name FROM employees ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Documents for <?= htmlspecialchars($employee['name']) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    .doc-preview {
      max-width: 100px;
      max-height: 100px;
      object-fit: contain;
    }
  </style>
</head>
<body class="bg-light">
<div class="container py-5">
  <h2>Documents for <?= htmlspecialchars($employee['name']) ?></h2>
  
  <div class="mb-3 d-flex flex-wrap gap-2 align-items-center">
    <a href="manage_documents.php" class="btn btn-secondary">← Back to Employee List</a>
    
    <!-- Upload documents button with dropdown to select employee -->
    <form action="upload_multiple_documents.php" method="get" class="d-flex align-items-center gap-2">
      <label for="employee_id" class="mb-0 fw-semibold">Upload Documents for:</label>
      <select name="employee_id" id="employee_id" class="form-select" style="width: 250px;" required>
        <?php foreach ($employees as $emp): ?>
          <option value="<?= $emp['id'] ?>" <?= $emp['id'] == $employee_id ? 'selected' : '' ?>>
            <?= htmlspecialchars($emp['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary">Upload</button>
    </form>
  </div>

  <?php if (count($documents) === 0): ?>
    <p class="text-muted">No documents uploaded for this employee yet.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-bordered align-middle">
        <thead class="table-light">
          <tr>
            <th>Document Name</th>
            <th>Preview</th>
            <th>Uploaded On</th>
            <th style="width: 130px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($documents as $doc): ?>
            <tr>
              <td><?= htmlspecialchars($doc['doc_name']) ?></td>
              <td>
                <?php
                $ext = strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])):
                ?>
                  <img src="<?= htmlspecialchars($doc['file_path']) ?>" alt="Preview" class="doc-preview rounded border" />
                <?php elseif (in_array($ext, ['pdf'])): ?>
                  <a href="<?= htmlspecialchars($doc['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">View PDF</a>
                <?php else: ?>
                  <a href="<?= htmlspecialchars($doc['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">Download</a>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($doc['upload_date']) ?></td>
              <td>
                <a href="employee_documents.php?employee_id=<?= $employee_id ?>&delete_doc_id=<?= $doc['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this document?');">Delete</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
</body>
</html>
