<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php';

// Pagination setup
$perPage = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $perPage;

// Search/filter
$search = trim($_GET['search'] ?? '');

$params = [];
$whereSql = "";
if ($search !== '') {
    $whereSql = "WHERE name LIKE ? OR emp_code LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Get total employees count for pagination
$stmt = $pdo->prepare("SELECT COUNT(*) FROM employees $whereSql");
$stmt->execute($params);
$totalEmployees = $stmt->fetchColumn();
$totalPages = ceil($totalEmployees / $perPage);

// Get employees for current page
$sql = "SELECT * FROM employees $whereSql ORDER BY id DESC LIMIT $start, $perPage";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Employees List | HRM</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
<style>
body {
    background-color: #f8f9fa;
    font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    margin: 0;
    padding: 0;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 2rem;
    margin-bottom: 1.5rem;
}

.page-header h1 {
    font-weight: 600;
    font-size: 1.75rem;
    color: #212529;
}

.card-table {
    background-color: #fff;
    border-radius: 1rem;
    padding: 1.5rem;
    box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.05);
    border: 1px solid #dee2e6;
}

.table thead {
    background-color: #343a40;
    color: #ffffff;
    font-weight: 500;
    font-size: 0.95rem;
}

.table-hover tbody tr:hover {
    background-color: #f1f3f5;
}

.img-thumbnail {
    width: 50px;
    height: 50px;
    object-fit: cover;
    border-radius: 50%;
    border: none;
}

.search-bar input {
    border-radius: 0.375rem 0 0 0.375rem;
    border: 1px solid #ced4da;
}

.search-bar button {
    border-radius: 0 0.375rem 0.375rem 0;
}

.badge-status {
    padding: 0.4em 0.75em;
    font-size: 0.75rem;
    border-radius: 0.5rem;
    text-transform: uppercase;
}

.btn {
    font-size: 0.8rem;
    padding: 0.3rem 0.65rem;
    border-radius: 0.375rem;
}

.btn-info {
    color: white;
    background-color: #0dcaf0;
    border: none;
}

.btn-warning {
    color: #212529;
    background-color: #ffc107;
    border: none;
}

.btn-danger {
    color: white;
    background-color: #dc3545;
    border: none;
}

.btn-outline-secondary {
    border-color: #adb5bd;
    color: #495057;
}

.btn-outline-secondary:hover {
    background-color: #e9ecef;
}

.pagination .page-item.active .page-link {
    background-color: #343a40;
    border-color: #343a40;
}

.pagination .page-link {
    color: #343a40;
    border-radius: 0.375rem;
}

/* Modal Styles */
.modal-header.bg-danger {
    background-color: #dc3545 !important;
    color: #fff;
}
</style>

</head>
<body>

<div class="container">
    <div class="page-header">
        <h1>Employees</h1>
        <div>
            <a href="hrm-dashboard.php" class="btn btn-outline-secondary me-2"><i class="bi bi-arrow-left"></i> Dashboard</a>
            <a href="add-employee.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add Employee</a>
        </div>
    </div>

    <form method="GET" class="search-bar my-4">
        <div class="input-group">
            <input type="search" name="search" class="form-control" placeholder="Search by Name or Employee Code" value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Search</button>
        </div>
    </form>

    <div class="card-table">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Photo</th>
                    <th>Emp Code</th>
                    <th>Name</th>
                    <th>Department</th>
                    <th>Designation</th>
                    <th>Email</th>
                    <th>Mobile</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($employees) === 0): ?>
                <tr>
                    <td colspan="9" class="text-center text-muted">No employees found.</td>
                </tr>
                <?php else: ?>
                <?php foreach ($employees as $emp): ?>
                <tr>
                    <td>
                        <?php
                            $photo = $emp['photo'] && file_exists(__DIR__ . '/uploads/' . $emp['photo']) ?
                                'uploads/' . htmlspecialchars($emp['photo']) :
                                'https://via.placeholder.com/50?text=No+Photo';
                        ?>
                        <img src="<?= $photo ?>" alt="Photo" class="img-thumbnail" />
                    </td>
                    <td><?= htmlspecialchars($emp['emp_code']) ?></td>
                    <td><?= htmlspecialchars($emp['name']) ?></td>
                    <td><?= htmlspecialchars($emp['department']) ?></td>
                    <td><?= htmlspecialchars($emp['designation']) ?></td>
                    <td><?= htmlspecialchars($emp['email']) ?></td>
                    <td><?= htmlspecialchars($emp['mobile']) ?></td>
                    <td>
                        <span class="badge <?= $emp['status'] === 'Active' ? 'bg-success' : 'bg-secondary' ?> badge-status"><?= htmlspecialchars($emp['status']) ?></span>
                    </td>
                    <td>
                        <a href="view-employee.php?id=<?= $emp['id'] ?>" class="btn btn-sm btn-info me-1" title="View"><i class="bi bi-person-lines-fill"></i></a>
                        <a href="edit-employee.php?id=<?= $emp['id'] ?>" class="btn btn-sm btn-warning me-1" title="Edit"><i class="bi bi-pencil-square"></i></a>
                        <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-id="<?= $emp['id'] ?>" data-name="<?= htmlspecialchars($emp['name']) ?>" title="Delete"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <nav aria-label="Page navigation">
            <ul class="pagination justify-content-center mt-3">
                <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">Previous</a>
                </li>
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item <?= ($p == $page) ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $p ?>&search=<?= urlencode($search) ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">Next</a>
                </li>
            </ul>
        </nav>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="delete-employee.php" id="deleteForm">
      <input type="hidden" name="id" id="deleteEmployeeId">
      <div class="modal-content">
        <div class="modal-header bg-danger text-white">
          <h5 class="modal-title" id="deleteModalLabel">Delete Employee</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          Are you sure you want to delete <strong id="deleteEmployeeName"></strong>?
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger">Yes, Delete</button>
        </div>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const deleteModal = document.getElementById('deleteModal');
deleteModal.addEventListener('show.bs.modal', event => {
    const button = event.relatedTarget;
    const id = button.getAttribute('data-id');
    const name = button.getAttribute('data-name');

    const modalName = deleteModal.querySelector('#deleteEmployeeName');
    const modalId = deleteModal.querySelector('#deleteEmployeeId');

    modalName.textContent = name;
    modalId.value = id;
});
</script>
</body>
</html>
