<?php
require 'db.php';

$message = '';

// Handle add new leave type
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['edit_id'])) {
    $name = trim($_POST['name'] ?? '');
    if ($name !== '') {
        $stmt = $pdo->prepare("INSERT INTO leave_types (name) VALUES (?)");
        $stmt->execute([$name]);
        $message = "Leave type added successfully.";
    } else {
        $message = "Please enter a leave type name.";
    }
}

// Handle delete leave type
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM employee_leaves WHERE leave_type_id = ?");
    $stmt->execute([$delete_id]);
    if ($stmt->fetchColumn() == 0) {
        $stmt = $pdo->prepare("DELETE FROM leave_types WHERE id = ?");
        $stmt->execute([$delete_id]);
        $message = "Leave type deleted.";
    } else {
        $message = "Cannot delete leave type assigned to existing leaves.";
    }
}

// Handle edit leave type
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    $edit_id = intval($_POST['edit_id']);
    $name = trim($_POST['name'] ?? '');
    if ($name !== '') {
        $stmt = $pdo->prepare("UPDATE leave_types SET name = ? WHERE id = ?");
        $stmt->execute([$name, $edit_id]);
        $message = "Leave type updated successfully.";
    } else {
        $message = "Please enter a leave type name.";
    }
}

// Fetch all leave types
$stmt = $pdo->query("SELECT * FROM leave_types ORDER BY name");
$leave_types = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Leave Types</title>
    <!-- Bootstrap CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f5f6fa;
        }
        .navbar {
            margin-bottom: 20px;
        }
        .table thead th {
            background-color: #007bff;
            color: white;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary px-3">
    <a class="navbar-brand" href="#">Leave System</a>
    <div class="collapse navbar-collapse">
        <ul class="navbar-nav me-auto">
            <li class="nav-item"><a class="nav-link" href="leave-dashboard.php">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link active" href="leave_types.php">Manage Leave Types</a></li>
            <li class="nav-item"><a class="nav-link" href="add_leave.php">Add Leave Request</a></li>
        </ul>
    </div>
</nav>

<div class="container">

    <h1 class="mb-4">Leave Types</h1>

    <?php if ($message): ?>
        <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-circle"></i> Add Leave Type
    </button>

    <table class="table table-bordered table-hover bg-white shadow-sm">
        <thead>
            <tr>
                <th>ID</th>
                <th>Leave Type Name</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($leave_types as $type): ?>
                <tr>
                    <td><?= htmlspecialchars($type['id']) ?></td>
                    <td><?= htmlspecialchars($type['name']) ?></td>
                    <td>
                        <button 
                            class="btn btn-sm btn-warning editBtn" 
                            data-id="<?= $type['id'] ?>" 
                            data-name="<?= htmlspecialchars($type['name']) ?>"
                            data-bs-toggle="tooltip" 
                            title="Edit this leave type">
                            <i class="bi bi-pencil-square"></i> Edit
                        </button>
                        <a href="?delete_id=<?= $type['id'] ?>" class="btn btn-sm btn-danger" data-bs-toggle="tooltip" title="Delete this leave type" onclick="return confirm('Delete this leave type?')">
                            <i class="bi bi-trash"></i> Delete
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="addModalLabel">Add New Leave Type</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
          <div class="mb-3">
              <label for="name" class="form-label">Leave Type Name</label>
              <input type="text" id="name" name="name" class="form-control" placeholder="Enter leave type name" required>
          </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Add</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="editModalLabel">Edit Leave Type</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
          <div class="mb-3">
              <label for="edit_name" class="form-label">Leave Type Name</label>
              <input type="text" id="edit_name" name="name" class="form-control" required>
              <input type="hidden" id="edit_id" name="edit_id">
          </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-success"><i class="bi bi-check-circle"></i> Update</button>
      </div>
    </form>
  </div>
</div>

<!-- Bootstrap JS & dependencies -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const editButtons = document.querySelectorAll('.editBtn');
    const editNameInput = document.getElementById('edit_name');
    const editIdInput = document.getElementById('edit_id');
    const editModal = new bootstrap.Modal(document.getElementById('editModal'));

    editButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            const name = this.getAttribute('data-name');
            const id = this.getAttribute('data-id');
            editNameInput.value = name;
            editIdInput.value = id;
            editModal.show();
        });
    });

    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

</body>
</html>
