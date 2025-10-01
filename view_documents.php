<?php
require 'db.php';

$sql = "SELECT d.*, emp.name AS employee_name
        FROM documents d
        JOIN employees emp ON d.employee_id = emp.id
        ORDER BY d.upload_date DESC";
$stmt = $pdo->query($sql);
$documents = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>View Documents</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <h2>Employee Documents</h2>
  <a href="upload_document.php" class="btn btn-primary mb-3">Upload New Document</a>
  <div class="table-responsive shadow-sm bg-white rounded">
    <table class="table table-bordered align-middle">
      <thead class="table-primary">
        <tr>
          <th>Employee</th>
          <th>Document Name</th>
          <th>Upload Date</th>
          <th>File</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($documents) == 0): ?>
          <tr><td colspan="4" class="text-center text-muted py-4">No documents found.</td></tr>
        <?php else: ?>
          <?php foreach ($documents as $doc): ?>
            <tr>
              <td><?= htmlspecialchars($doc['employee_name']) ?></td>
              <td><?= htmlspecialchars($doc['doc_name']) ?></td>
              <td><?= htmlspecialchars($doc['upload_date']) ?></td>
              <td>
                <?php if ($doc['file_path']): ?>
                  <a href="<?= htmlspecialchars($doc['file_path']) ?>" class="btn btn-sm btn-success" download>Download</a>
                <?php else: ?>
                  N/A
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
