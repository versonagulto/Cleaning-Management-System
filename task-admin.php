<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';

// Only allow admin users
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: task-login.php");
    exit;
}

// Fetch staff list
$staff = $pdo->query("SELECT id, username, email, phone FROM user ORDER BY username ASC")->fetchAll();

// Handle filters
$filter_user = $_GET['user_id'] ?? '';
$filter_date = $_GET['date'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Count total tasks for pagination
$countSql = "SELECT COUNT(*) FROM task t JOIN user u ON t.user_id = u.id WHERE 1=1";
$countParams = [];
if ($filter_user) {
    $countSql .= " AND u.id = :user_id";
    $countParams['user_id'] = $filter_user;
}
if ($filter_date) {
    $countSql .= " AND DATE(t.created_at) = :created_at";
    $countParams['created_at'] = $filter_date;
}
$stmt = $pdo->prepare($countSql);
$stmt->execute($countParams);
$totalTasks = $stmt->fetchColumn();
$totalPages = ceil($totalTasks / $perPage);

// Fetch paginated tasks
$sql = "
    SELECT t.id, t.task_name, t.description, t.priority, t.due_date, t.status, t.created_at, u.username
    FROM task t
    JOIN user u ON t.user_id = u.id
    WHERE 1=1
";
$params = [];
if ($filter_user) {
    $sql .= " AND u.id = :user_id";
    $params['user_id'] = $filter_user;
}
if ($filter_date) {
    $sql .= " AND DATE(t.created_at) = :created_at";
    $params['created_at'] = $filter_date;
}
$sql .= " ORDER BY t.created_at DESC LIMIT :offset, :perpage";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) $stmt->bindValue(":$k", $v);
$stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
$stmt->bindValue(":perpage", $perPage, PDO::PARAM_INT);
$stmt->execute();
$tasks = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Task Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<style>
/* Sidebar */
#sidebar {
    width: 16rem;
    transition: all 0.3s ease;
    height: 100vh;
    overflow: hidden;
    flex-shrink: 0;
    position: fixed;
    top: 0;
    left: 0;
    z-index: 20;
}
#sidebar.collapsed {
    width: 0;
    padding: 0;
}
#mainContent {
    transition: margin-left 0.3s ease;
    margin-left: 16rem;
    flex: 1;
}
#mainContent.full {
    margin-left: 0;
}
/* Toggle button always visible */
#toggleSidebar {
    position: fixed;
    top: 1rem;
    left: 1rem;
    z-index: 30;
    background: #1f2937; /* gray-800 */
    padding: 0.5rem;
    border-radius: 0.25rem;
    color: #facc15; /* yellow-400 */
}
#toggleSidebar:hover {
    background: #374151; /* gray-700 */
}
</style>
</head>
<body class="bg-gray-900 text-gray-100 min-h-screen flex flex-col md:flex-row">

<!-- Sidebar -->
<div id="sidebar" class="bg-gray-800 p-4 border-r border-gray-700 flex flex-col">
    <h2 class="text-2xl font-bold text-yellow-400 text-center mb-4">Staff Members</h2>
    <ul class="flex-1 flex flex-col gap-2 overflow-auto">
        <?php foreach ($staff as $s): 
            $colors = ['bg-red-500','bg-green-500','bg-blue-500','bg-yellow-500','bg-purple-500','bg-pink-500','bg-indigo-500'];
            $color = $colors[array_rand($colors)];
            $initial = strtoupper(substr($s['username'],0,1));
        ?>
        <li class="flex items-start space-x-2 p-2 rounded-lg border border-gray-700 hover:bg-gray-700">
            <div class="<?= $color ?> flex items-center justify-center text-gray-900 font-bold rounded-full w-10 h-10">
                <?= $initial ?>
            </div>
            <div class="flex-1">
                <p class="font-semibold text-yellow-400 truncate"><?= htmlspecialchars($s['username']) ?></p>
                <p class="text-gray-300 truncate"><?= htmlspecialchars($s['email']) ?></p>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>
</div>

<!-- Toggle Button -->
<button id="toggleSidebar">&#9776;</button>

<!-- Main Content -->
<div id="mainContent" class="flex-1 p-6 flex flex-col overflow-x-auto ml-0 md:ml-64">
    <h1 class="text-3xl font-bold mb-6 text-yellow-400 text-center">Admin Task Dashboard</h1>

    <!-- Filters + Print -->
    <form class="flex flex-wrap justify-center items-center gap-4 mb-6">
        <select name="user_id" onchange="this.form.submit()" class="bg-gray-800 text-gray-200 rounded p-2">
            <option value="">All Staff</option>
            <?php foreach ($staff as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $filter_user == $s['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s['username']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="date" value="<?= htmlspecialchars($filter_date) ?>" onchange="this.form.submit()" class="bg-gray-800 text-gray-200 rounded p-2">
        <button type="button" onclick="window.print()" class="bg-gray-600 hover:bg-gray-500 text-white font-semibold px-4 py-2 rounded">Print</button>
    </form>

    <!-- Search -->
    <div class="mb-4 flex justify-center">
        <input type="text" id="taskSearch" placeholder="Search tasks..." class="w-full sm:w-1/2 p-3 rounded bg-gray-800 text-gray-200 focus:outline-none focus:ring-2 focus:ring-yellow-400">
    </div>

    <!-- Tasks Table -->
    <div class="overflow-x-auto rounded-lg shadow-lg bg-gray-800 p-2 flex-1">
        <table class="min-w-full divide-y divide-gray-700" id="taskTable">
            <thead class="bg-gray-900">
                <tr class="text-left text-gray-300">
                    <th class="py-3 px-4">Task Name</th>
                    <th class="py-3 px-4">Description</th>
                    <th class="py-3 px-4">Priority</th>
                    <th class="py-3 px-4">Due Date</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4">User</th>
                    <th class="py-3 px-4">Created At</th>
                    <th class="py-3 px-4">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-700">
                <?php if ($tasks): ?>
                    <?php foreach ($tasks as $t): ?>
                        <tr id="task-<?= $t['id'] ?>" class="hover:bg-gray-700">
                            <td class="py-2 px-4 font-semibold text-yellow-400"><?= htmlspecialchars($t['task_name']) ?></td>
                            <td class="py-2 px-4"><?= nl2br(htmlspecialchars($t['description'])) ?></td>
                            <td class="py-2 px-4">
                                <?php
                                    switch ($t['priority']) {
                                        case 'High': echo '<span class="text-red-400 font-bold">High</span>'; break;
                                        case 'Medium': echo '<span class="text-yellow-400 font-bold">Medium</span>'; break;
                                        case 'Low': echo '<span class="text-green-400 font-bold">Low</span>'; break;
                                        default: echo '<span class="text-gray-400">N/A</span>';
                                    }
                                ?>
                            </td>
                            <td class="py-2 px-4"><?= date('d M Y', strtotime($t['due_date'])) ?></td>
                            <td class="py-2 px-4" id="status-<?= $t['id'] ?>">
                                <?= $t['status'] === 'Completed' ? '<span class="text-green-400 font-bold">Completed</span>' : '<span class="text-red-400 font-bold">Pending</span>' ?>
                            </td>
                            <td class="py-2 px-4"><?= htmlspecialchars($t['username']) ?></td>
                            <td class="py-2 px-4"><?= date('d M Y H:i', strtotime($t['created_at'])) ?></td>
                            <td class="py-2 px-4 space-x-1">
                                <a href="edit-task.php?id=<?= $t['id'] ?>" class="px-2 py-1 bg-blue-500 hover:bg-blue-600 text-white rounded font-semibold text-sm">Edit</a>
                                <button class="deleteTask px-2 py-1 bg-red-500 hover:bg-red-600 text-white rounded font-semibold text-sm" data-id="<?= $t['id'] ?>">Delete</button>
                                <?php if ($t['status'] !== 'Completed'): ?>
                                    <button class="completeTask px-2 py-1 bg-green-500 hover:bg-green-600 text-white rounded font-semibold text-sm" data-id="<?= $t['id'] ?>">Complete</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="py-4 text-center text-gray-400">No tasks found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="flex justify-center mt-4 space-x-2">
        <?php if ($page > 1): ?>
            <a href="?page=<?= $page-1 ?>&user_id=<?= $filter_user ?>&date=<?= $filter_date ?>" class="px-3 py-1 bg-gray-700 hover:bg-gray-600 rounded text-gray-200">Prev</a>
        <?php endif; ?>
        <span class="px-3 py-1 bg-gray-800 rounded text-gray-400">Page <?= $page ?> of <?= $totalPages ?></span>
        <?php if ($page < $totalPages): ?>
            <a href="?page=<?= $page+1 ?>&user_id=<?= $filter_user ?>&date=<?= $filter_date ?>" class="px-3 py-1 bg-gray-700 hover:bg-gray-600 rounded text-gray-200">Next</a>
        <?php endif; ?>
    </div>
</div>

<!-- Toast Container -->
<div id="toastContainer" class="fixed top-5 right-5 z-50 flex flex-col space-y-2"></div>

<script>
// Sidebar toggle
$('#toggleSidebar').click(function(){
    $('#sidebar').toggleClass('collapsed');
    $('#mainContent').toggleClass('full');
});

// Search
document.getElementById("taskSearch").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll("#taskTable tbody tr");
    rows.forEach(row => {
        let text = row.innerText.toLowerCase();
        row.style.display = text.includes(filter) ? "" : "none";
    });
});

// Toast
function showToast(message, type='success') {
    const toast = document.createElement('div');
    toast.className = `px-4 py-2 rounded shadow-lg text-gray-900 font-semibold max-w-xs break-words ${
        type === 'success' ? 'bg-green-400' : 'bg-red-400'
    }`;
    toast.textContent = message;
    document.getElementById('toastContainer').appendChild(toast);

    toast.style.opacity = '0';
    toast.style.transform = 'translateY(-20px)';
    setTimeout(() => {
        toast.style.transition = 'all 0.4s ease';
        toast.style.opacity = '1';
        toast.style.transform = 'translateY(0)';
    }, 50);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-20px)';
        setTimeout(() => toast.remove(), 400);
    }, 3000);
}

// AJAX Delete
$('.deleteTask').click(function() {
    if (!confirm('Delete this task?')) return;
    let taskId = $(this).data('id');
    $.post('task-admin-ajax.php', { action: 'delete', id: taskId }, function(resp) {
        if (resp.success) {
            $('#task-' + taskId).fadeOut();
            showToast('Task deleted successfully', 'success');
        } else {
            showToast(resp.message, 'error');
        }
    }, 'json');
});

// AJAX Complete
$('.completeTask').click(function() {
    let taskId = $(this).data('id');
    $.post('task-admin-ajax.php', { action: 'complete', id: taskId }, function(resp) {
        if (resp.success) {
            $('#status-' + taskId).html('<span class="text-green-400 font-bold">Completed</span>');
            $('.completeTask[data-id="'+taskId+'"]').remove();
            showToast('Task marked as completed', 'success');
        } else {
            showToast(resp.message, 'error');
        }
    }, 'json');
});
</script>
</body>
</html>
