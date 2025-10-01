<?php
require 'db.php';

$limit = 10;
$page = isset($_GET['page']) && intval($_GET['page']) > 0 ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Handle bulk delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete'])) {
    if (!empty($_POST['doc_ids']) && is_array($_POST['doc_ids'])) {
        $ids = array_map('intval', $_POST['doc_ids']);

        // Fetch file paths to delete files physically
        $inQuery = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT file_path FROM documents WHERE id IN ($inQuery)");
        $stmt->execute($ids);
        $docsToDelete = $stmt->fetchAll();

        foreach ($docsToDelete as $doc) {
            if ($doc['file_path'] && file_exists($doc['file_path'])) {
                unlink($doc['file_path']);
            }
        }

        // Delete from DB
        $stmt = $pdo->prepare("DELETE FROM documents WHERE id IN ($inQuery)");
        $stmt->execute($ids);
    }
    // Redirect to same page to avoid resubmission
    header("Location: " . $_SERVER['PHP_SELF'] . '?' . $_SERVER['QUERY_STRING']);
    exit;
}

// Handle single delete via GET
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $pdo->prepare("SELECT file_path FROM documents WHERE id = ?");
    $stmt->execute([$delete_id]);
    $doc = $stmt->fetch();
    if ($doc && file_exists($doc['file_path'])) {
        unlink($doc['file_path']);
    }

    $stmt = $pdo->prepare("DELETE FROM documents WHERE id = ?");
    $stmt->execute([$delete_id]);

    $redirectUrl = "manage_documents.php?page=$page";
    if (isset($_GET['employee_id'])) {
        $redirectUrl .= "&employee_id=" . intval($_GET['employee_id']);
    }
    if (isset($_GET['search'])) {
        $redirectUrl .= "&search=" . urlencode($_GET['search']);
    }
    header("Location: $redirectUrl");
    exit;
}

// Filters
$filter_employee_id = isset($_GET['employee_id']) ? intval($_GET['employee_id']) : 0;
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch employees for dropdown
$employees = $pdo->query("SELECT id, name FROM employees ORDER BY name")->fetchAll();

// Build query with filters & search
$whereClauses = [];
$params = [];

if ($filter_employee_id > 0) {
    $whereClauses[] = "d.employee_id = ?";
    $params[] = $filter_employee_id;
}

if ($search_term !== '') {
    $whereClauses[] = "d.doc_name LIKE ?";
    $params[] = '%' . $search_term . '%';
}

$whereSQL = count($whereClauses) > 0 ? "WHERE " . implode(' AND ', $whereClauses) : "";

// Count total docs for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM documents d $whereSQL");
$countStmt->execute($params);
$total_docs = $countStmt->fetchColumn();

// Fetch paginated documents
$sql = "
    SELECT d.*, e.name AS employee_name 
    FROM documents d
    JOIN employees e ON d.employee_id = e.id
    $whereSQL
    ORDER BY e.name, d.upload_date DESC
    LIMIT ? OFFSET ?
";

$stmt = $pdo->prepare($sql);

// Bind parameters + limit & offset
foreach ($params as $k => $v) {
    $stmt->bindValue($k + 1, $v);
}
$stmt->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
$stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);

$stmt->execute();
$documents = $stmt->fetchAll();

$total_pages = ceil($total_docs / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Manage Employee Documents</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" />
  <style>
    body {
      background-color: #f8f9fa;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .container {
      max-width: 1100px;
      margin-top: 40px;
    }
    table tbody tr:hover {
      background-color: #eef7ff;
    }
    .doc-preview {
      max-width: 100px;
      max-height: 80px;
      object-fit: contain;
      border-radius: 4px;
      border: 1px solid #ddd;
    }
    .btn-upload {
      border-radius: 50px;
    }
    .filter-form {
      margin-bottom: 15px;
    }
    /* Added margin-bottom for back button spacing */
    #back-btn {
      margin-bottom: 20px;
    }
  </style>
</head>
<body>
<div class="container bg-white p-4 rounded shadow-sm">

  <!-- Back to HRM Dashboard Button -->
  <a href="hrm-dashboard.php" id="back-btn" class="btn btn-secondary mb-3">
    <i class="bi bi-arrow-left"></i> Back to HRM Dashboard
  </a>

  <h2 class="mb-4">Manage Employee Documents</h2>

  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="get" class="filter-form d-flex gap-2 align-items-center flex-wrap">
      <label for="employee_id" class="mb-0 fw-semibold">Filter by Employee:</label>
      <select name="employee_id" id="employee_id" class="form-select" style="min-width: 220px;">
        <option value="0">-- All Employees --</option>
        <?php foreach ($employees as $emp): ?>
          <option value="<?= $emp['id'] ?>" <?= ($filter_employee_id === intval($emp['id'])) ? 'selected' : '' ?>>
            <?= htmlspecialchars($emp['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <label for="search" class="mb-0 fw-semibold ms-3">Search Doc Name:</label>
      <input type="search" name="search" id="search" class="form-control" style="min-width: 220px;" placeholder="Enter document name..." value="<?= htmlspecialchars($search_term) ?>" />

      <button type="submit" class="btn btn-primary btn-sm">Filter</button>
      <?php if ($filter_employee_id > 0 || $search_term !== ''): ?>
        <a href="manage_documents.php" class="btn btn-outline-secondary btn-sm">Reset</a>
      <?php endif; ?>
    </form>

    <a href="upload_multiple_documents.php" class="btn btn-success btn-upload">
      <i class="bi bi-cloud-upload-fill"></i> Bulk Upload Documents
    </a>
  </div>

  <?php if (count($documents) === 0): ?>
    <div class="alert alert-info text-center py-4">No documents found<?= $filter_employee_id > 0 ? " for this employee" : "" ?><?= $search_term !== '' ? " matching your search" : "" ?>.</div>
  <?php else: ?>
    <form method="post" onsubmit="return confirm('Are you sure you want to delete the selected documents?');">
      <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0">
          <thead class="table-primary">
            <tr>
              <th><input type="checkbox" id="select_all" title="Select/Deselect All"></th>
              <th>Employee</th>
              <th>Document Name</th>
              <th>Preview</th>
              <th>Upload Date</th>
              <th style="width: 120px;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($documents as $doc): ?>
              <tr>
                <td><input type="checkbox" name="doc_ids[]" value="<?= $doc['id'] ?>" class="doc-checkbox"></td>
                <td><?= htmlspecialchars($doc['employee_name']) ?></td>
                <td><?= htmlspecialchars($doc['doc_name']) ?></td>
                <td>
                  <?php
                  $ext = strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
                  if (in_array($ext, ['jpg','jpeg','png','gif','bmp'])): ?>
                    <img src="<?= htmlspecialchars($doc['file_path']) ?>" alt="Preview" class="doc-preview" />
                  <?php elseif ($ext === 'pdf'): ?>
                    <a href="<?= htmlspecialchars($doc['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                      <i class="bi bi-file-earmark-pdf-fill"></i> Preview PDF
                    </a>
                  <?php elseif (in_array($ext, ['doc','docx'])): ?>
                    <a href="<?= htmlspecialchars($doc['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                      <i class="bi bi-file-earmark-word-fill"></i> Preview DOC
                    </a>
                  <?php elseif (in_array($ext, ['xls','xlsx'])): ?>
                    <a href="<?= htmlspecialchars($doc['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-success">
                      <i class="bi bi-file-earmark-excel-fill"></i> Preview XLS
                    </a>
                  <?php else: ?>
                    <a href="<?= htmlspecialchars($doc['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-dark">
                      <i class="bi bi-file-earmark"></i> View File
                    </a>
                  <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($doc['upload_date']) ?></td>
                <td>
                  <a href="manage_documents.php?delete_id=<?= $doc['id'] ?>&page=<?= $page ?>&employee_id=<?= $filter_employee_id ?>&search=<?= urlencode($search_term) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this document?');">
                    <i class="bi bi-trash"></i> Delete
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <button type="submit" name="bulk_delete" class="btn btn-danger mt-3" disabled id="bulkDeleteBtn">
        <i class="bi bi-trash"></i> Delete Selected
      </button>
    </form>

    <?php if ($total_pages > 1): ?>
    <nav aria-label="Documents Pagination" class="mt-3">
      <ul class="pagination justify-content-center">
        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
          <a class="page-link" href="?page=<?= $page - 1 ?>&employee_id=<?= $filter_employee_id ?>&search=<?= urlencode($search_term) ?>">Previous</a>
        </li>
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
          <li class="page-item <?= ($page === $i) ? 'active' : '' ?>">
            <a class="page-link" href="?page=<?= $i ?>&employee_id=<?= $filter_employee_id ?>&search=<?= urlencode($search_term) ?>"><?= $i ?></a>
          </li>
        <?php endfor; ?>
        <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
          <a class="page-link" href="?page=<?= $page + 1 ?>&employee_id=<?= $filter_employee_id ?>&search=<?= urlencode($search_term) ?>">Next</a>
        </li>
      </ul>
    </nav>
    <?php endif; ?>
  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  const selectAllCheckbox = document.getElementById('select_all');
  const docCheckboxes = document.querySelectorAll('.doc-checkbox');
  const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');

  function updateBulkDeleteBtn() {
    const anyChecked = Array.from(docCheckboxes).some(cb => cb.checked);
    bulkDeleteBtn.disabled = !anyChecked;
  }

  selectAllCheckbox.addEventListener('change', () => {
    docCheckboxes.forEach(cb => cb.checked = selectAllCheckbox.checked);
    updateBulkDeleteBtn();
  });

  docCheckboxes.forEach(cb => {
    cb.addEventListener('change', () => {
      if (!cb.checked) {
        selectAllCheckbox.checked = false;
      } else if (Array.from(docCheckboxes).every(cb => cb.checked)) {
        selectAllCheckbox.checked = true;
      }
      updateBulkDeleteBtn();
    });
  });

  updateBulkDeleteBtn();
</script>
</body>
</html>
