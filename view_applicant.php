<?php
require 'db.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch applicant data
$stmt = $pdo->prepare("SELECT * FROM applicants WHERE id = ?");
$stmt->execute([$id]);
$applicant = $stmt->fetch();

if (!$applicant) {
    die("Applicant not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Applicant Profile</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container py-5">
  <h1 class="mb-4">Applicant Profile: <?= htmlspecialchars($applicant['name']) ?></h1>

  <div class="row">
    <div class="col-md-4 text-center mb-3">
      <?php if (!empty($applicant['picture_file'])): ?>
        <img src="<?= htmlspecialchars($applicant['picture_file']) ?>" class="img-thumbnail" style="max-width: 100%; height: auto;" alt="Applicant Photo">
      <?php else: ?>
        <div class="border p-4 text-muted">No Photo</div>
      <?php endif; ?>
    </div>
    <div class="col-md-8">
      <ul class="list-group">
        <li class="list-group-item"><strong>Name:</strong> <?= htmlspecialchars($applicant['name']) ?></li>
        <li class="list-group-item"><strong>Email:</strong> <?= htmlspecialchars($applicant['email']) ?></li>
        <li class="list-group-item"><strong>Phone:</strong> <?= htmlspecialchars($applicant['phone']) ?></li>
        <li class="list-group-item"><strong>Position:</strong> <?= htmlspecialchars($applicant['position']) ?></li>
        <li class="list-group-item"><strong>Status:</strong> <?= htmlspecialchars($applicant['status']) ?></li>
        <li class="list-group-item"><strong>Notes:</strong> <br><?= nl2br(htmlspecialchars($applicant['notes'])) ?></li>
        <li class="list-group-item"><strong>Created At:</strong> <?= htmlspecialchars($applicant['created_at']) ?></li>
        <li class="list-group-item"><strong>Updated At:</strong> <?= htmlspecialchars($applicant['updated_at']) ?></li>
        <li class="list-group-item">
          <strong>CV:</strong>
          <?php if ($applicant['cv_file']): ?>
            <a href="<?= htmlspecialchars($applicant['cv_file']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">View CV</a>
          <?php else: ?>
            <span class="text-muted">No CV</span>
          <?php endif; ?>
        </li>
      </ul>
    </div>
  </div>

  <a href="applicant.php" class="btn btn-secondary mt-4">← Back to List</a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
