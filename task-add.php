<?php
session_start();
require 'db.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: task-login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$task_submitted = false;

// Validate user exists
$stmt = $pdo->prepare("SELECT id FROM user WHERE id = ?");
$stmt->execute([$user_id]);
if (!$stmt->fetch()) die("Error: Invalid user.");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $task_name = trim($_POST['task_name']);
    $description = trim($_POST['description']);
    $priority = in_array($_POST['priority'] ?? 'Medium', ['Low','Medium','High']) ? $_POST['priority'] : 'Medium';
    $due_date = $_POST['due_date'] ?? date('Y-m-d');
    $word_count = str_word_count($description);

    if ($word_count >= 20) {
        $stmt = $pdo->prepare("INSERT INTO task (task_name, description, priority, due_date, status, user_id) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$task_name, $description, $priority, $due_date, 'Pending', $user_id]);
        $task_submitted = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Task</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
body { background:#0f172a; color:#f8fafc; font-family:'Inter',sans-serif; min-height:100vh; }
.toast { position:fixed; top:20px; right:20px; padding:1rem 1.5rem; border-radius:12px; box-shadow:0 4px 15px rgba(0,0,0,0.3); font-weight:bold; opacity:0; transform:translateY(-50px); transition:all 0.5s; z-index:9999; max-width:90%; word-wrap:break-word; }
#warningToast { background:#f87171; color:#111827; }
#successToast { background:#facc15; color:#111827; }
.toast.show { opacity:1; transform:translateY(0); }
@keyframes shake { 0%,100%{transform:translateX(0);} 25%{transform:translateX(-5px);} 50%{transform:translateX(5px);} 75%{transform:translateX(-5px);} }
.shake { animation:shake 0.5s infinite; }
</style>
</head>
<body class="flex items-center justify-center p-4">

<div class="w-full max-w-md p-6 bg-gray-800 rounded-xl shadow-lg">
<h2 class="text-2xl font-bold text-yellow-400 mb-6 text-center">Add New Task</h2>

<form method="POST" id="taskForm" class="space-y-4">
<div>
<label class="block mb-1 font-semibold">Task Name</label>
<input type="text" name="task_name" placeholder="Enter task name" required
class="w-full px-4 py-2 rounded-lg bg-gray-700 text-gray-100 focus:outline-none focus:ring-2 focus:ring-yellow-400">
</div>

<div>
<label class="block mb-1 font-semibold">Description</label>
<textarea id="description" name="description" placeholder="Enter description" class="w-full px-4 py-2 rounded-lg bg-gray-700 text-gray-100 focus:outline-none focus:ring-2 focus:ring-yellow-400 resize-none h-32"></textarea>
<p id="wordCount" class="text-gray-400 text-sm mt-1">0 / 20 words minimum</p>
</div>

<div>
<label class="block mb-1 font-semibold">Priority</label>
<select name="priority" class="w-full px-4 py-2 rounded-lg bg-gray-700 text-gray-100 focus:outline-none focus:ring-2 focus:ring-yellow-400">
<option value="Low">Low</option>
<option value="Medium" selected>Medium</option>
<option value="High">High</option>
</select>
</div>

<div>
<label class="block mb-1 font-semibold">Due Date</label>
<input type="date" name="due_date" value="<?= date('Y-m-d') ?>"
class="w-full px-4 py-2 rounded-lg bg-gray-700 text-gray-100 focus:outline-none focus:ring-2 focus:ring-yellow-400">
</div>

<button type="submit" class="w-full py-3 bg-yellow-400 text-gray-900 font-bold rounded-lg hover:bg-yellow-500 transition text-lg">Add Task</button>
</form>

<p class="mt-4 text-center text-gray-400 text-sm">
<a href="task-dashboard.php" class="text-yellow-400 hover:text-yellow-500 font-semibold">Back to Dashboard</a>
</p>
</div>

<!-- Toasts -->
<div id="warningToast" class="toast">⚠️ You need at least 20 words!</div>
<?php if($task_submitted): ?><div id="successToast" class="toast">✅ Task Submitted Successfully!</div><?php endif; ?>

<script>
const description = document.getElementById('description');
const wordCountDisplay = document.getElementById('wordCount');
const warningToast = document.getElementById('warningToast');

function updateWordCount() {
    const words = description.value.trim().split(/\s+/).filter(w=>w.length>0).length;
    wordCountDisplay.textContent = `${words} / 20 words minimum`;
    if(words<20){ warningToast.classList.add('show','shake'); } 
    else { warningToast.classList.remove('show','shake'); }
}
description.addEventListener('input', updateWordCount);
updateWordCount();

document.getElementById('taskForm').addEventListener('submit', e=>{
    const words = description.value.trim().split(/\s+/).filter(w=>w.length>0).length;
    if(words<20){ e.preventDefault(); warningToast.classList.add('show','shake'); }
});

<?php if($task_submitted): ?>
window.addEventListener('DOMContentLoaded',()=>{
    const successToast=document.getElementById('successToast');
    successToast.classList.add('show');
    setTimeout(()=>window.location.href="task-dashboard.php",3000);
});
<?php endif; ?>
</script>

</body>
</html>
