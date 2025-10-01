<?php
require 'db.php';

$stmt = $pdo->query("SELECT * FROM applicants ORDER BY created_at DESC");
$applicants = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Applicants List</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      background-color: #f8f9fa;
    }
    .table thead {
      background-color: #343a40;
      color: white;
    }
    .table-hover tbody tr:hover {
      background-color: #e9ecef;
    }
    .no-data {
      text-align: center;
      font-style: italic;
      color: #6c757d;
    }
  </style>
</head>
<body>
<div class="container my-5">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3">Applicants List</h1>
    <a href="add_applicant.php" class="btn btn-primary">+ Add New Applicant</a>
  </div>

  <div class="table-responsive">
    <table class="table table-bordered table-hover align-middle">
      <thead>
        <tr>
          <th>Name</th>
          <th>Position</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Status</th>
          <th>CV</th>
          <th>Notes</th>
          <th>Created At</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($applicants) > 0): ?>
          <?php foreach ($applicants as $applicant): ?>
            <tr>
              <td>
                <a href="view_applicant.php?id=<?= $applicant['id'] ?>" class="text-decoration-none">
                  <?= htmlspecialchars($applicant['name']) ?>
                </a>
              </td>
              <td><?= htmlspecialchars($applicant['position']) ?></td>
              <td><?= htmlspecialchars($applicant['email']) ?></td>
              <td><?= htmlspecialchars($applicant['phone']) ?></td>
              <td>
                <?php
                  $statusColors = [
                    'Applied' => 'badge bg-secondary',
                    'Shortlisted' => 'badge bg-info',
                    'Interviewed' => 'badge bg-primary',
                    'Hired' => 'badge bg-success',
                    'Rejected' => 'badge bg-danger'
                  ];
                  $statusClass = $statusColors[$applicant['status']] ?? 'badge bg-secondary';
                ?>
                <span class="<?= $statusClass ?>"><?= htmlspecialchars($applicant['status']) ?></span>
              </td>
              <td>
                <?php if ($applicant['cv_file']): ?>
                  <a href="<?= htmlspecialchars($applicant['cv_file']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">View CV</a>
                <?php else: ?>
                  <span class="text-muted">No file</span>
                <?php endif; ?>
              </td>
              <td style="max-width: 200px; white-space: pre-wrap; word-wrap: break-word;"><?= nl2br(htmlspecialchars($applicant['notes'])) ?></td>
              <td><?= date('M d, Y', strtotime($applicant['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="8" class="no-data">No applicants found.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
