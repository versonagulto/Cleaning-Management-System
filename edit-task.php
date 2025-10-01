<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: task-login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$task_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch the task
$stmt = $pdo->prepare("SELECT * FROM task WHERE id = ? AND user_id = ?");
$stmt->execute([$task_id, $user_id]);
$task = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$task) {
    die("Task not found or access denied.");
}

$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $task_name = trim($_POST['task_name']);
    $description = trim($_POST['description']);
    $priority = $_POST['priority'] ?? 'Medium';
    $due_date = $_POST['due_date'] ?? date('Y-m-d');
    $status = $_POST['status'] ?? 'Pending';

    $word_count = str_word_count($description);

    if ($word_count < 20) {
        $error = "Description must have at least 20 words.";
    } else {
        $stmt = $pdo->prepare("UPDATE task SET task_name = ?, description = ?, priority = ?, due_date = ?, status = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$task_name, $description, $priority, $due_date, $status, $task_id, $user_id]);
        $success = true;
        // Refresh task data
        $stmt = $pdo->prepare("SELECT * FROM task WHERE id = ? AND user_id = ?");
        $stmt->execute([$task_id, $user_id]);
        $task = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Task</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
.toast {
    position: fixed;
    right: 20px;
    padding: 1rem 1.5rem;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.3);
    font-weight: bold;
    opacity: 0;
    transform: translateY(-50px);
    transition: all 0.5s ease-in-out;
    z-index: 9999;
    max-width: 90%;
    word-wrap: break-word;
}
#errorToast { top: 20px; background-color: #f87171; color: #111827; }
#successToast { top: 20px; background-color: #4ade80; color: #111827; }
.toast.show { opacity: 1; transform: translateY(0); }
</style>
</head>
<body class="bg-gray-900 text-gray-100 min-h-screen flex items-center justify-center p-4">

<div class="w-full max-w-lg p-6 bg-gray-800 rounded-xl shadow-lg">
    <h2 class="text-2xl font-bold text-yellow-400 mb-6 text-center">Edit Task</h2>

    <form method="POST" action="" class="space-y-4" id="taskForm">
        <div>
            <label class="block mb-1 font-semibold">Task Name</label>
            <input type="text" name="task_name" value="<?= htmlspecialchars($task['task_name']) ?>"
                class="w-full px-4 py-2 rounded-lg bg-gray-700 text-gray-100 focus:outline-none focus:ring-2 focus:ring-yellow-400" required>
        </div>

        <div>
            <label class="block mb-1 font-semibold">Description</label>
            <textarea id="description" name="description"
                class="w-full px-4 py-2 rounded-lg bg-gray-700 text-gray-100 focus:outline-none focus:ring-2 focus:ring-yellow-400 resize-none h-32"><?= htmlspecialchars($task['description']) ?></textarea>
            <p id="wordCount" class="text-gray-400 text-sm mt-1">0 / 20 words minimum</p>
        </div>

        <div class="flex gap-4">
            <div class="flex-1">
                <label class="block mb-1 font-semibold">Priority</label>
                <select name="priority"
                    class="w-full px-4 py-2 rounded-lg bg-gray-700 text-gray-100 focus:outline-none focus:ring-2 focus:ring-yellow-400">
                    <option value="Low" <?= $task['priority'] === 'Low' ? 'selected' : '' ?>>Low</option>
                    <option value="Medium" <?= $task['priority'] === 'Medium' ? 'selected' : '' ?>>Medium</option>
                    <option value="High" <?= $task['priority'] === 'High' ? 'selected' : '' ?>>High</option>
                </select>
            </div>
            <div class="flex-1">
                <label class="block mb-1 font-semibold">Due Date</label>
                <input type="date" name="due_date" value="<?= $task['due_date'] ?>"
                    class="w-full px-4 py-2 rounded-lg bg-gray-700 text-gray-100 focus:outline-none focus:ring-2 focus:ring-yellow-400" required>
            </div>
        </div>

        <div>
            <label class="block mb-1 font-semibold">Status</label>
            <select name="status"
                class="w-full px-4 py-2 rounded-lg bg-gray-700 text-gray-100 focus:outline-none focus:ring-2 focus:ring-yellow-400">
                <option value="Pending" <?= $task['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                <option value="Completed" <?= $task['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
            </select>
        </div>

        <button type="submit" 
            class="w-full py-3 bg-yellow-400 text-gray-900 font-bold rounded-lg hover:bg-yellow-500 transition text-lg">Save Changes</button>
    </form>

    <p class="mt-4 text-center text-gray-400 text-sm">
        <a href="task-dashboard.php" class="text-yellow-400 hover:text-yellow-500 font-semibold">Back to Dashboard</a>
    </p>
</div>

<!-- Toasts -->
<?php if ($error): ?>
<div id="errorToast" class="toast"><?= $error ?></div>
<?php endif; ?>
<?php if ($success): ?>
<div id="successToast" class="toast">✅ Task updated successfully!</div>
<?php endif; ?>

<script>
// Live word count
const description = document.getElementById('description');
const wordCountDisplay = document.getElementById('wordCount');

function updateWordCount() {
    const words = description.value.trim().split(/\s+/).filter(w => w.length > 0).length;
    wordCountDisplay.textContent = `${words} / 20 words minimum`;
}

updateWordCount();
description.addEventListener('input', updateWordCount);

// Client-side form validation
document.getElementById('taskForm').addEventListener('submit', function(e) {
    const words = description.value.trim().split(/\s+/).filter(w => w.length > 0).length;
    if (words < 20) {
        e.preventDefault();
        alert('Description must have at least 20 words!');
    }
});

// Show toast notifications
window.addEventListener('DOMContentLoaded', () => {
    const errorToast = document.getElementById('errorToast');
    if (errorToast) { errorToast.classList.add('show'); setTimeout(()=>errorToast.classList.remove('show'),3000); }

    const successToast = document.getElementById('successToast');
    if (successToast) { successToast.classList.add('show'); setTimeout(()=>successToast.classList.remove('show'),3000); }
});
</script>

</body>
</html>
