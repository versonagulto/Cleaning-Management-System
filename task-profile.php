<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: task-login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$profile_message = '';

// Update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (!empty($password)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE user SET username = ?, password = ? WHERE id = ?");
        $stmt->execute([$username, $hash, $user_id]);
    } else {
        $stmt = $pdo->prepare("UPDATE user SET username = ? WHERE id = ?");
        $stmt->execute([$username, $user_id]);
    }
    $profile_message = "Profile updated successfully!";
}

// Fetch staff info
$stmt = $pdo->prepare("SELECT username, role FROM user WHERE id = ?");
$stmt->execute([$user_id]);
$staff = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Task Profile - <?= htmlspecialchars($staff['username']) ?></title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-gray-100 min-h-screen flex flex-col">

<header class="bg-gray-800 p-4 flex flex-col sm:flex-row justify-between items-center shadow">
    <div>
        <h1 class="text-xl font-bold text-yellow-400">Profile</h1>
        <p class="text-gray-300 text-sm">Role: <?= htmlspecialchars($staff['role']) ?></p>
    </div>
    <div class="flex space-x-2 mt-2 sm:mt-0">
        <a href="task-dashboard.php" class="px-3 py-1 bg-gray-700 hover:bg-gray-600 rounded text-gray-200 font-semibold transition">Dashboard</a>
        <a href="?action=logout" class="px-3 py-1 bg-red-600 hover:bg-red-700 text-white rounded font-bold transition">Logout</a>
    </div>
</header>

<main class="flex-1 container mx-auto p-4 flex flex-col items-center space-y-6">
    <?php if($profile_message): ?>
        <div class="bg-green-600 text-white px-4 py-2 rounded"><?= $profile_message ?></div>
    <?php endif; ?>

    <form method="POST" class="bg-gray-800 p-6 rounded shadow w-full max-w-md flex flex-col space-y-4">
        <label class="flex flex-col">
            <span class="text-gray-400">Username</span>
            <input type="text" name="username" value="<?= htmlspecialchars($staff['username']) ?>" required class="p-2 rounded bg-gray-700 text-gray-100 border border-gray-600">
        </label>
        <label class="flex flex-col">
            <span class="text-gray-400">New Password (leave blank to keep current)</span>
            <input type="password" name="password" class="p-2 rounded bg-gray-700 text-gray-100 border border-gray-600">
        </label>
        <button type="submit" class="px-4 py-2 bg-yellow-400 text-gray-900 font-bold rounded hover:bg-yellow-500 transition">Update Profile</button>
    </form>
</main>

<footer class="bg-gray-800 p-4 text-center text-gray-400">
    &copy; <?= date('Y') ?> Company Name. All rights reserved.
</footer>

</body>
</html>
