<?php
session_start();
require 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM user WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        header("Location: task-dashboard.php");
        exit;
    } else {
        $error = "Invalid username or password";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Task Login</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-gray-100 flex items-center justify-center min-h-screen">

<div class="w-full max-w-sm p-6 bg-gray-800 rounded-xl shadow-lg">
    <h2 class="text-2xl font-bold mb-6 text-center text-yellow-400">Login</h2>

    <?php if ($error): ?>
        <p class="bg-red-600 text-white text-center py-2 mb-4 rounded"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST" action="" class="space-y-4">
        <div>
            <label class="block mb-1 font-semibold">Username</label>
            <input type="text" name="username" placeholder="Enter your username"
                class="w-full px-4 py-2 rounded-lg bg-gray-700 text-gray-100 focus:outline-none focus:ring-2 focus:ring-yellow-400" required>
        </div>

        <div>
            <label class="block mb-1 font-semibold">Password</label>
            <input type="password" name="password" placeholder="Enter your password"
                class="w-full px-4 py-2 rounded-lg bg-gray-700 text-gray-100 focus:outline-none focus:ring-2 focus:ring-yellow-400" required>
        </div>

        <button type="submit" 
            class="w-full py-2 bg-yellow-400 text-gray-900 font-bold rounded-lg hover:bg-yellow-500 transition">Login</button>
    </form>

    <p class="mt-4 text-center text-gray-400">
        Don't have an account? 
        <a href="task-register.php" class="text-yellow-400 hover:text-yellow-500 font-semibold">Register</a>
    </p>
</div>

</body>
</html>
