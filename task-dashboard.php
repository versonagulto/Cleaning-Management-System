<?php
session_start();
require 'db.php';

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header("Location: task-login.php");
    exit;
}

if (!isset($_SESSION['user_id'])) {
    header("Location: task-login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch staff info
$stmt = $pdo->prepare("SELECT id, username, role FROM user WHERE id = ?");
$stmt->execute([$user_id]);
$staff = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle Delete Task
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $pdo->prepare("DELETE FROM task WHERE id = ? AND user_id = ?");
    $stmt->execute([$delete_id, $user_id]);
    header("Location: staff-dashboard.php");
    exit;
}

// Fetch tasks
$stmt = $pdo->prepare("SELECT * FROM task WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate metrics
$totalTasks = count($tasks);
$completedTasks = count(array_filter($tasks, fn($t) => $t['status'] === 'Completed'));
$pendingTasks = $totalTasks - $completedTasks;

// Leaderboard
$leaderboard = $pdo->query("
    SELECT u.username, COUNT(t.id) as completed_tasks
    FROM task t
    JOIN user u ON t.user_id = u.id
    WHERE t.status='Completed'
    GROUP BY u.id
    ORDER BY completed_tasks DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
/* Logout button */
#logoutBtn {
    background: #b91c1c; /* red-700 */
    padding: 0.5rem 0.75rem;
    border-radius: 0.25rem;
    color: #fff;
    font-weight: bold;
    transition: background 0.2s;
}
#logoutBtn:hover { background: #991b1b; }

/* Clock cards */
.clock-container {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    justify-content: center;
    margin-bottom: 2rem;
}
.clock-card {
    background: #1f2937;
    padding: 1rem;
    border-radius: 0.5rem;
    text-align: center;
    min-width: 120px;
    flex: 1 1 120px;
    color: #fcd34d;
    box-shadow: 0 4px 6px rgba(0,0,0,0.3);
}
.clock-card h3 { font-size: 1rem; margin-bottom: 0.25rem; font-weight: bold; }
.clock-card p { font-size: 1.25rem; font-weight: bold; }
</style>
</head>
<body class="bg-gray-900 text-gray-100 min-h-screen flex flex-col">

<!-- Header -->
<header class="bg-gray-800 p-4 flex flex-col sm:flex-row justify-between items-center shadow">
    <div>
        <h1 class="text-xl font-bold text-yellow-400">Hello, <?= htmlspecialchars($staff['username']) ?></h1>
        <p class="text-gray-300 text-sm">Role: <?= htmlspecialchars($staff['role']) ?></p>
    </div>
    <div class="flex space-x-2 mt-2 sm:mt-0">
        <a href="profile.php" class="px-3 py-1 bg-gray-700 hover:bg-gray-600 rounded text-gray-200 font-semibold transition">Profile</a>
        <a id="logoutBtn" href="?action=logout">Logout</a>
    </div>
</header>

<main class="flex-1 container mx-auto p-4 flex flex-col space-y-6">

    <!-- Real-time Clocks -->
    <div class="clock-container">
        <div class="clock-card"><h3>UAE</h3><p id="clock-uae">--:--:--</p></div>
        <div class="clock-card"><h3>Nepal</h3><p id="clock-nepal">--:--:--</p></div>
        <div class="clock-card"><h3>India</h3><p id="clock-india">--:--:--</p></div>
        <div class="clock-card"><h3>Africa</h3><p id="clock-africa">--:--:--</p></div>
        <div class="clock-card"><h3>Philippines</h3><p id="clock-philippines">--:--:--</p></div>
    </div>

    <!-- Metrics Summary -->
    <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-gray-800 p-4 rounded shadow text-center">
            <p class="text-gray-400">Total Tasks</p>
            <p class="text-yellow-400 text-2xl font-bold"><?= $totalTasks ?></p>
        </div>
        <div class="bg-gray-800 p-4 rounded shadow text-center">
            <p class="text-gray-400">Completed Tasks</p>
            <p class="text-green-400 text-2xl font-bold"><?= $completedTasks ?></p>
        </div>
        <div class="bg-gray-800 p-4 rounded shadow text-center">
            <p class="text-gray-400">Pending Tasks</p>
            <p class="text-red-400 text-2xl font-bold"><?= $pendingTasks ?></p>
        </div>
    </section>

    <!-- Quick Actions -->
    <section class="flex flex-wrap gap-4 justify-center">
        <a href="task-add.php" class="px-6 py-3 bg-yellow-400 text-gray-900 font-bold rounded-lg hover:bg-yellow-500 transition">+ Add Task</a>
        <a href="task-reports.php" class="px-6 py-3 bg-blue-500 text-white font-bold rounded-lg hover:bg-blue-600 transition">View Reports</a>
        <a href="task-profile.php" class="px-6 py-3 bg-gray-700 text-gray-200 font-bold rounded-lg hover:bg-gray-600 transition">Profile / Settings</a>
        <a href="?action=logout" class="px-6 py-3 bg-red-600 text-white font-bold rounded-lg hover:bg-red-700 transition">Logout</a>
    </section>

    <!-- Task Table -->
    <section class="overflow-x-auto">
        <table class="w-full text-left rounded-lg bg-gray-800 shadow-lg">
            <thead>
                <tr class="border-b border-gray-700">
                    <th class="px-4 py-2">Task Name</th>
                    <th class="px-4 py-2">Description</th>
                    <th class="px-4 py-2">Priority</th>
                    <th class="px-4 py-2">Due Date</th>
                    <th class="px-4 py-2">Status</th>
                    <th class="px-4 py-2">Created At</th>
                    <th class="px-4 py-2">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if($tasks): foreach ($tasks as $task): ?>
                    <tr class="border-b border-gray-700 hover:bg-gray-700 transition">
                        <td class="px-4 py-2 font-semibold text-yellow-400"><?= htmlspecialchars($task['task_name']) ?></td>
                        <td class="px-4 py-2"><?= nl2br(htmlspecialchars($task['description'])) ?></td>
                        <td class="px-4 py-2">
                            <?php
                                switch ($task['priority']) {
                                    case 'High': echo '<span class="text-red-400 font-bold">High</span>'; break;
                                    case 'Medium': echo '<span class="text-yellow-400 font-bold">Medium</span>'; break;
                                    case 'Low': echo '<span class="text-green-400 font-bold">Low</span>'; break;
                                    default: echo '<span class="text-gray-400">N/A</span>';
                                }
                            ?>
                        </td>
                        <td class="px-4 py-2"><?= date('d M Y', strtotime($task['due_date'])) ?></td>
                        <td class="px-4 py-2"><?= $task['status'] === 'Completed' ? '<span class="text-green-400 font-bold">Completed</span>' : '<span class="text-red-400 font-bold">Pending</span>' ?></td>
                        <td class="px-4 py-2"><?= date('d M Y H:i', strtotime($task['created_at'])) ?></td>
                        <td class="px-4 py-2 space-x-2">
                            <a href="edit-task.php?id=<?= $task['id'] ?>" class="px-3 py-1 bg-blue-500 hover:bg-blue-600 text-white rounded-lg font-semibold transition">Edit</a>
                            <a href="staff-dashboard.php?delete_id=<?= $task['id'] ?>" onclick="return confirm('Delete this task?');" class="px-3 py-1 bg-red-500 hover:bg-red-600 text-white rounded-lg font-semibold transition">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="7" class="py-4 text-center text-gray-400">No tasks found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>

    <!-- Leaderboard -->
    <section>
        <h2 class="text-xl font-bold text-yellow-400 mb-2">Top Performers</h2>
        <table class="w-full text-left rounded-lg bg-gray-800 shadow-lg">
            <thead>
                <tr class="border-b border-gray-700 text-gray-300">
                    <th class="px-4 py-2">Staff</th>
                    <th class="px-4 py-2">Completed Tasks</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($leaderboard as $i => $lb): 
                    $colors = ['bg-yellow-400','bg-green-400','bg-blue-400'];
                    $color = $i < 3 ? $colors[$i] : 'bg-gray-700';
                ?>
                <tr class="border-b border-gray-700 <?= $i<3 ? 'font-bold' : '' ?>">
                    <td class="px-4 py-2 <?= $color ?> text-gray-900 rounded"><?= htmlspecialchars($lb['username']) ?></td>
                    <td class="px-4 py-2"><?= $lb['completed_tasks'] ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

</main>

<!-- Footer -->
<footer class="bg-gray-800 p-4 text-center text-gray-400">
    &copy; <?= date('Y') ?> Company Name. All rights reserved.
</footer>

<script>
// Real-time clocks
function updateClocks() {
    const options = { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
    document.getElementById('clock-uae').textContent = new Date().toLocaleTimeString('en-US', { ...options, timeZone: 'Asia/Dubai' });
    document.getElementById('clock-nepal').textContent = new Date().toLocaleTimeString('en-US', { ...options, timeZone: 'Asia/Kathmandu' });
    document.getElementById('clock-india').textContent = new Date().toLocaleTimeString('en-US', { ...options, timeZone: 'Asia/Kolkata' });
    document.getElementById('clock-africa').textContent = new Date().toLocaleTimeString('en-US', { ...options, timeZone: 'Africa/Nairobi' });
    document.getElementById('clock-philippines').textContent = new Date().toLocaleTimeString('en-US', { ...options, timeZone: 'Asia/Manila' });
}
setInterval(updateClocks, 1000);
updateClocks();
</script>

</body>
</html>
