<?php
session_start();
require 'db.php';

// Flash message helper
function set_flash($msg) {
    $_SESSION['flash'] = $msg;
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $msg = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $msg;
    }
    return null;
}

// Handle update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_id'])) {
    $update_id = intval($_POST['update_id']);
    $new_status = $_POST['status'];
    $new_notes = $_POST['notes'];

    $stmt = $pdo->prepare("UPDATE applicants SET status = ?, notes = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$new_status, $new_notes, $update_id]);

    set_flash("Applicant #$update_id updated successfully!");
    header("Location: applicant.php?" . $_SERVER['QUERY_STRING']);
    exit;
}

// Filters
$status_filter = $_GET['status'] ?? '';
$position_filter = $_GET['position'] ?? '';

// Pagination
$limit = 7;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Query with filters
$sql = "SELECT * FROM applicants WHERE 1";
$params = [];
if ($status_filter !== '') {
    $sql .= " AND status = ?";
    $params[] = $status_filter;
}
if ($position_filter !== '') {
    $sql .= " AND position LIKE ?";
    $params[] = "%$position_filter%";
}
$sql .= " ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$applicants = $stmt->fetchAll();

// Count total for pagination
$count_sql = "SELECT COUNT(*) FROM applicants WHERE 1";
$count_params = [];
if ($status_filter !== '') {
    $count_sql .= " AND status = ?";
    $count_params[] = $status_filter;
}
if ($position_filter !== '') {
    $count_sql .= " AND position LIKE ?";
    $count_params[] = "%$position_filter%";
}
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($count_params);
$total_rows = $count_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$flash_msg = get_flash();
$statuses = ['Applied', 'Shortlisted', 'Interviewed', 'Hired', 'Rejected'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Applicants Management</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body { background: #f8f9fa; padding: 30px; }
    .table thead th { vertical-align: middle; }
    textarea { resize: vertical; min-height: 70px; }
    iframe { width: 100%; height: 80vh; border: none; border-radius: 6px; }
    img.preview-img { max-width: 150px; max-height: 150px; border: 1px solid #ccc; border-radius: 6px; cursor: pointer; }
  </style>
</head>
<body>

<div class="container">
  <h1 class="mb-4 text-center">Applicants Management</h1>

  <div class="d-flex justify-content-end mb-3">
    <a href="add_applicant.php" class="btn btn-primary">+ Add Applicant</a>
  </div>

  <?php if ($flash_msg): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($flash_msg) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <form method="get" class="row g-3 filter-form mb-4 align-items-center justify-content-center">
    <div class="col-auto">
      <label for="status" class="form-label fw-semibold">Status</label>
      <select id="status" name="status" class="form-select">
        <option value="">All</option>
        <?php foreach ($statuses as $status): ?>
          <option value="<?= $status ?>" <?= ($status_filter === $status) ? 'selected' : '' ?>><?= $status ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-auto">
      <label for="position" class="form-label fw-semibold">Position</label>
      <input type="text" id="position" name="position" class="form-control" placeholder="e.g. Developer" value="<?= htmlspecialchars($position_filter) ?>" />
    </div>
    <div class="col-auto d-flex align-items-end gap-2">
      <button type="submit" class="btn btn-primary">Filter</button>
      <a href="applicant.php" class="btn btn-outline-danger">Reset</a>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table table-striped table-hover align-middle">
      <thead class="table-primary">
        <tr>
          <th>Name</th>
          <th>Position</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Status</th>
          <th>Notes</th>
          <th>CV</th>
          <th>Passport</th>
          <th>Visa</th>
          <th>Profile</th>
          <th>Created</th>
          <th>Updated</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($applicants) === 0): ?>
          <tr><td colspan="13" class="text-center text-muted py-5">No applicants found.</td></tr>
        <?php else: ?>
          <?php foreach ($applicants as $applicant): ?>
            <tr>
              <td><?= htmlspecialchars($applicant['name']) ?></td>
              <td><?= htmlspecialchars($applicant['position']) ?></td>
              <td><?= htmlspecialchars($applicant['email']) ?></td>
              <td><?= htmlspecialchars($applicant['phone']) ?></td>
              <td>
                <form method="post" class="mb-0">
                  <select name="status" class="form-select form-select-sm" required>
                    <?php foreach ($statuses as $status): ?>
                      <option value="<?= $status ?>" <?= ($applicant['status'] === $status) ? 'selected' : '' ?>><?= $status ?></option>
                    <?php endforeach; ?>
                  </select>
              </td>
              <td>
                <textarea name="notes" class="form-control form-control-sm"><?= htmlspecialchars($applicant['notes']) ?></textarea>
              </td>
              <td>
                <?php if ($applicant['cv_file']): ?>
                  <button type="button" class="btn btn-link btn-sm view-file" data-src="<?= htmlspecialchars($applicant['cv_file']) ?>" data-type="pdf">View CV</button>
                <?php else: ?>
                  <span class="text-muted small">No file</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($applicant['passport_photo']): ?>
                  <img src="<?= htmlspecialchars($applicant['passport_photo']) ?>" class="preview-img view-file" data-src="<?= htmlspecialchars($applicant['passport_photo']) ?>" data-type="image" alt="Passport">
                <?php else: ?>
                  <span class="text-muted small">No file</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($applicant['visa_file']): ?>
                  <button type="button" class="btn btn-link btn-sm view-file" data-src="<?= htmlspecialchars($applicant['visa_file']) ?>" data-type="auto">View Visa</button>
                <?php else: ?>
                  <span class="text-muted small">No file</span>
                <?php endif; ?>
              </td>
              <td>
                <a href="view_applicant.php?id=<?= $applicant['id'] ?>" class="btn btn-outline-info btn-sm">View Profile</a>
              </td>
              <td><?= htmlspecialchars($applicant['created_at']) ?></td>
              <td><?= htmlspecialchars($applicant['updated_at']) ?></td>
              <td>
                <input type="hidden" name="update_id" value="<?= $applicant['id'] ?>" />
                <button type="submit" class="btn btn-success btn-sm">Update</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($total_pages > 1): ?>
  <nav>
    <ul class="pagination justify-content-center">
      <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <li class="page-item <?= ($page === $i) ? 'active' : '' ?>">
          <a class="page-link" href="?status=<?= urlencode($status_filter) ?>&position=<?= urlencode($position_filter) ?>&page=<?= $i ?>"><?= $i ?></a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
  <?php endif; ?>

  <div class="text-center mt-4">
    <a href="hrm-dashboard.php" class="btn btn-outline-primary">Back to HRM</a>
  </div>
</div>

<div class="modal fade" id="fileModal" tabindex="-1" aria-labelledby="fileModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="fileModalLabel">File Preview</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-0" id="fileModalBody">
        <!-- Content inserted by JS -->
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  const fileModal = new bootstrap.Modal(document.getElementById('fileModal'));
  const fileModalBody = document.getElementById('fileModalBody');

  document.querySelectorAll('.view-file').forEach(el => {
    el.addEventListener('click', () => {
      const src = el.getAttribute('data-src');
      const type = el.getAttribute('data-type');
      let content = '';

      if (type === 'pdf' || (type === 'auto' && src.endsWith('.pdf'))) {
        content = `<iframe src="${src}" style="width: 100%; height: 80vh; border: none;"></iframe>`;
      } else {
        content = `<img src="${src}" style="max-width: 100%; height: auto; display: block; margin: auto;" />`;
      }
      fileModalBody.innerHTML = content;
      fileModal.show();
    });
  });
</script>
</body>
</html>
