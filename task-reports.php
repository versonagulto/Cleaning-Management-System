<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: task-login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch staff info
$stmt = $pdo->prepare("SELECT username, role FROM user WHERE id = ?");
$stmt->execute([$user_id]);
$staff = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch tasks
$stmt = $pdo->prepare("SELECT * FROM task WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Metrics
$totalTasks = count($tasks);
$completedTasks = count(array_filter($tasks, fn($t) => $t['status'] === 'Completed'));
$pendingTasks = $totalTasks - $completedTasks;

// Daily tasks for last 7 days
$dailyData = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM task WHERE user_id = ? AND DATE(created_at) = ?");
    $stmt->execute([$user_id, $date]);
    $dailyData[$date] = $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Task Reports - <?= htmlspecialchars($staff['username']) ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-900 text-gray-100 min-h-screen flex flex-col">

<!-- Header -->
<header class="bg-gray-800 p-4 flex flex-col sm:flex-row justify-between items-center shadow">
    <div>
        <h1 class="text-xl font-bold text-yellow-400">Task Reports</h1>
        <p class="text-gray-300 text-sm">User: <?= htmlspecialchars($staff['username']) ?> | Role: <?= htmlspecialchars($staff['role']) ?></p>
    </div>
    <div class="flex space-x-2 mt-2 sm:mt-0">
        <a href="staff-dashboard.php" class="px-3 py-1 bg-gray-700 hover:bg-gray-600 rounded text-gray-200 font-semibold transition">Dashboard</a>
        <a href="?action=logout" class="px-3 py-1 bg-red-600 hover:bg-red-700 text-white rounded font-bold transition">Logout</a>
    </div>
</header>

<main class="flex-1 container mx-auto p-4 flex flex-col space-y-6">

    <!-- Summary Cards -->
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

    <!-- Task Completion Doughnut -->
    <section class="bg-gray-800 p-4 rounded shadow">
        <h2 class="text-xl font-bold text-yellow-400 mb-4">Task Completion</h2>
        <canvas id="completionChart"></canvas>
    </section>

    <!-- Daily Tasks Line Chart -->
    <section class="bg-gray-800 p-4 rounded shadow">
        <h2 class="text-xl font-bold text-yellow-400 mb-4">Tasks in Last 7 Days</h2>
        <canvas id="dailyChart"></canvas>
    </section>

</main>

<!-- Footer -->
<footer class="bg-gray-800 p-4 text-center text-gray-400">
    &copy; <?= date('Y') ?> Company Name. All rights reserved.
</footer>

<script>
const completionCtx = document.getElementById('completionChart').getContext('2d');
new Chart(completionCtx, {
    type: 'doughnut',
    data: {
        labels: ['Completed', 'Pending'],
        datasets: [{
            data: [<?= $completedTasks ?>, <?= $pendingTasks ?>],
            backgroundColor: ['#22c55e', '#f87171']
        }]
    },
    options: { responsive: true, plugins: { legend: { labels: { color: 'white' } } } }
});

const dailyCtx = document.getElementById('dailyChart').getContext('2d');
new Chart(dailyCtx, {
    type: 'line',
    data: {
        labels: <?= json_encode(array_keys($dailyData)) ?>,
        datasets: [{
            label: 'Tasks Created',
            data: <?= json_encode(array_values($dailyData)) ?>,
            backgroundColor: 'rgba(252, 211, 77,0.3)',
            borderColor: '#fcd34d',
            fill: true,
            tension: 0.3
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { labels: { color: 'white' } } },
        scales: {
            x: { ticks: { color: 'white' }, grid: { color: '#374151' } },
            y: { ticks: { color: 'white' }, grid: { color: '#374151' } }
        }
    }
});
</script>
</body>
</html>
