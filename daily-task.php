<?php
session_start();
require 'db.php';

// Handle Mark as Completed
if (isset($_GET['complete'])) {
    $stmt = $pdo->prepare("UPDATE tasks SET status='Completed' WHERE id=?");
    $stmt->execute([$_GET['complete']]);
    header('Location: index.php');
    exit;
}

// Pagination setup
$limit = 10; 
$page = isset($_GET['page']) && $_GET['page']>0 ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Filters
$search_staff = trim($_GET['search_staff'] ?? '');
$search_status = trim($_GET['search_status'] ?? '');

// Build WHERE clause
$where = [];
$params = [];
if ($search_staff !== '') {
    $where[] = "staff_name LIKE ?";
    $params[] = "%$search_staff%";
}
if ($search_status !== '') {
    $where[] = "status = ?";
    $params[] = $search_status;
}
$whereSQL = $where ? "WHERE ".implode(" AND ", $where) : "";

// Count total tasks
$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM tasks $whereSQL");
$stmtCount->execute($params);
$totalTasks = $stmtCount->fetchColumn();
$totalPages = ceil($totalTasks / $limit);

// Fetch tasks
$stmt = $pdo->prepare("SELECT * FROM tasks $whereSQL ORDER BY due_date ASC LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$tasks = $stmt->fetchAll();

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $task_name = trim($_POST['task_name']);
    $staff_name = trim($_POST['staff_name']);
    $staff_phone = trim($_POST['staff_phone']);
    $description = trim($_POST['description']);
    $priority = $_POST['priority'];
    $due_date = $_POST['due_date'];
    $status = $_POST['status'] ?? 'Pending';

    if ($id) {
        $stmt = $pdo->prepare("UPDATE tasks SET task_name=?, staff_name=?, staff_phone=?, description=?, priority=?, due_date=?, status=? WHERE id=?");
        $stmt->execute([$task_name, $staff_name, $staff_phone, $description, $priority, $due_date, $status, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO tasks (task_name, staff_name, staff_phone, description, priority, due_date, status) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$task_name, $staff_name, $staff_phone, $description, $priority, $due_date, $status]);
    }
    header('Location: jbm-dailytask.php');
    exit;
}

// Handle delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM tasks WHERE id=?");
    $stmt->execute([$_GET['delete']]);
    header('Location: jbm-dailytask.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daily Task Management</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: #f5f7fa; }
.card { box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.05); }
.btn-space { margin-right: 5px; }
@media print { 
    .no-print { display: none !important; } 
    body { background: #fff; color: #000; } 
    table { page-break-inside: avoid; } 
}
</style>
</head>
<body>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Daily Task Management</h2>
        <div>
            <a href="index.php" class="btn btn-secondary btn-space no-print">Back to Dashboard</a>
            <button class="btn btn-success no-print" onclick="window.print()">Print All</button>
        </div>
    </div>

    <!-- Filter & Search -->
    <div class="card mb-4 no-print">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Search Staff</label>
                    <input type="text" name="search_staff" value="<?= htmlspecialchars($search_staff) ?>" class="form-control" placeholder="Staff Name">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="search_status" class="form-select">
                        <option value="">All Status</option>
                        <option value="Pending" <?= $search_status=='Pending'?'selected':'' ?>>Pending</option>
                        <option value="Completed" <?= $search_status=='Completed'?'selected':'' ?>>Completed</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary w-100">Filter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add/Edit Task Form -->
    <div class="card mb-4 no-print">
        <div class="card-body">
            <form method="POST" class="row g-3">
                <input type="hidden" name="id" id="task-id">
                <div class="col-md-4">
                    <input type="text" class="form-control" name="task_name" id="task-name" placeholder="Task Name" required>
                </div>
                <div class="col-md-3">
                    <input type="text" class="form-control" name="staff_name" id="staff-name" placeholder="Staff Name" required>
                </div>
                <div class="col-md-3">
                    <input type="text" class="form-control" name="staff_phone" id="staff-phone" placeholder="WhatsApp Number (+123...)" required>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="priority" id="priority">
                        <option value="Low">Low</option>
                        <option value="Medium" selected>Medium</option>
                        <option value="High">High</option>
                    </select>
                </div>
                <div class="col-12">
                    <textarea class="form-control" name="description" id="description" rows="2" placeholder="Task Description"></textarea>
                </div>
                <div class="col-md-3">
                    <input type="date" class="form-control" name="due_date" id="due-date" required>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="status">
                        <option value="Pending">Pending</option>
                        <option value="Completed">Completed</option>
                    </select>
                </div>
                <div class="col-12 text-end">
                    <button type="submit" class="btn btn-primary btn-space">Save Task</button>
                    <button type="reset" class="btn btn-secondary btn-space" onclick="clearForm()">Clear</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tasks Table -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>All Tasks</span>
            <button class="btn btn-outline-primary btn-sm no-print" onclick="printTable('tasks-table')">Print Table</button>
        </div>
        <div class="card-body p-0">
            <table class="table table-bordered table-hover align-middle mb-0" id="tasks-table">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Task Name</th>
                        <th>Staff Name</th>
                        <th>Phone</th>
                        <th>Due Date</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Description</th>
                        <th class="no-print">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($tasks): foreach($tasks as $task): ?>
                    <tr>
                        <td><?= $task['id'] ?></td>
                        <td><?= htmlspecialchars($task['task_name']) ?></td>
                        <td><?= htmlspecialchars($task['staff_name']) ?></td>
                        <td><?= htmlspecialchars($task['staff_phone']) ?></td>
                        <td><?= $task['due_date'] ?></td>
                        <td><?= $task['priority'] ?></td>
                        <td><?= $task['status'] ?></td>
                        <td><?= htmlspecialchars($task['description']) ?></td>
                        <td class="no-print">
                            <button class="btn btn-sm btn-warning btn-space" 
                                onclick="editTask(<?= $task['id'] ?>,'<?= addslashes($task['task_name']) ?>','<?= addslashes($task['staff_name']) ?>','<?= addslashes($task['staff_phone']) ?>','<?= $task['due_date'] ?>','<?= $task['priority'] ?>','<?= addslashes($task['description']) ?>','<?= $task['status'] ?>')">Edit</button>
                            <a href="?delete=<?= $task['id'] ?>" class="btn btn-sm btn-danger btn-space" onclick="return confirm('Delete this task?')">Delete</a>
                            <?php if($task['status'] != 'Completed'): ?>
                                <a href="?complete=<?= $task['id'] ?>" class="btn btn-sm btn-success btn-space">Complete</a>
                            <?php endif; ?>
                            <?php
                                $whatsappNumber = preg_replace('/[^0-9+]/','',$task['staff_phone']);
                                $message = urlencode("Task: {$task['task_name']}\nAssigned to: {$task['staff_name']}\nDue: {$task['due_date']}\nStatus: {$task['status']}");
                                $whatsappLink = "https://wa.me/{$whatsappNumber}?text={$message}";
                            ?>
                            <a href="<?= $whatsappLink ?>" target="_blank" class="btn btn-sm btn-info btn-space">WhatsApp</a>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr>
                        <td colspan="9" class="text-center">No tasks found.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <nav class="d-flex justify-content-center my-3">
                <ul class="pagination mb-0">
                    <?php if($page>1): ?>
                        <li class="page-item"><a class="page-link" href="?page=<?= $page-1 ?>&search_staff=<?= urlencode($search_staff) ?>&search_status=<?= urlencode($search_status) ?>">Prev</a></li>
                    <?php endif; ?>
                    <?php for($i=1;$i<=$totalPages;$i++): ?>
                        <li class="page-item <?= $i==$page?'active':'' ?>"><a class="page-link" href="?page=<?= $i ?>&search_staff=<?= urlencode($search_staff) ?>&search_status=<?= urlencode($search_status) ?>"><?= $i ?></a></li>
                    <?php endfor; ?>
                    <?php if($page<$totalPages): ?>
                        <li class="page-item"><a class="page-link" href="?page=<?= $page+1 ?>&search_staff=<?= urlencode($search_staff) ?>&search_status=<?= urlencode($search_status) ?>">Next</a></li>
                    <?php endif; ?>
                </ul>
            </nav>

        </div>
    </div>

</div>

<script>
function editTask(id, name, staff, phone, due, priority, desc, status) {
    document.getElementById('task-id').value = id;
    document.getElementById('task-name').value = name;
    document.getElementById('staff-name').value = staff;
    document.getElementById('staff-phone').value = phone;
    document.getElementById('due-date').value = due;
    document.getElementById('priority').value = priority;
    document.getElementById('description').value = desc;
    document.querySelector('select[name="status"]').value = status;
}

function clearForm() {
    document.getElementById('task-id').value = '';
    document.getElementById('task-name').value = '';
    document.getElementById('staff-name').value = '';
    document.getElementById('staff-phone').value = '';
    document.getElementById('due-date').value = '';
    document.getElementById('priority').value = 'Medium';
    document.getElementById('description').value = '';
    document.querySelector('select[name="status"]').value = 'Pending';
}

function printTable(tableId) {
    let printContents = document.getElementById(tableId).outerHTML;
    let originalContents = document.body.innerHTML;
    document.body.innerHTML = printContents;
    window.print();
    document.body.innerHTML = originalContents;
    location.reload();
}
</script>

</body>
</html>
