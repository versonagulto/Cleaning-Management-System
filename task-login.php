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
<script src="https://cdn.jsdelivr.net/npm/tsparticles@2/tsparticles.bundle.min.js"></script>
<style>
body {
    font-family: 'Inter', sans-serif;
    margin: 0;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(-45deg, #141E30, #243B55, #0F2027, #2C5364);
    background-size: 400% 400%;
    animation: gradientShift 12s ease infinite;
    position: relative;
}
@keyframes gradientShift {
    0% {background-position: 0% 50%;}
    50% {background-position: 100% 50%;}
    100% {background-position: 0% 50%;}
}
#particles-js {
    position: fixed;
    width: 100%;
    height: 100%;
    top: 0;
    left: 0;
    z-index: 0;
}
.login-container {
    position: relative;
    z-index: 10;
    background: rgba(255, 255, 255, 0.08);
    backdrop-filter: blur(15px);
    border-radius: 1.5rem;
    border: 1px solid rgba(255,255,255,0.2);
    box-shadow: 0 12px 32px rgba(0,0,0,0.4);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    width: 100%;
    max-width: 900px;
    animation: fadeIn 1s ease;
}
@keyframes fadeIn {
    from {opacity:0; transform: translateY(20px);}
    to {opacity:1; transform: translateY(0);}
}
@media (min-width: 768px) {
    .login-container {flex-direction: row;}
}
.separator {
    display: none;
}
@media (min-width: 768px) {
    .separator {
        display: block;
        width: 1px;
        background: rgba(255,255,255,0.3);
        margin: 0 2rem;
    }
}
input { transition: all 0.3s ease; }
input:focus { box-shadow: 0 0 12px rgba(255,204,0,0.6); transform: scale(1.02); }
.btn-login {
    background: linear-gradient(45deg, #FFD700, #FFB300);
    color: #111;
    font-weight: 700;
    transition: 0.3s ease;
}
.btn-login:hover {
    background: linear-gradient(45deg, #FFB300, #FFD700);
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(255,204,0,0.6);
}
.logo {
    font-size: clamp(1.5rem, 5vw, 2.5rem);
    font-weight: 800;
    background: linear-gradient(90deg, #FFD700, #FFA500);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    animation: glow 2s infinite alternate;
}
@keyframes glow {
    from { text-shadow: 0 0 10px #FFD700;}
    to { text-shadow: 0 0 20px #FFA500;}
}
.welcome-text {
    color: #FFD700;
    font-weight: 600;
    line-height: 1.6;
    text-align: center;
    margin-top: 1rem;
}
@media (min-width: 768px) {
    .welcome-text {text-align: left; margin-top: 0;}
}
</style>
</head>
<body>
<div id="particles-js"></div>

<div class="login-container p-6 sm:p-8">
    <div class="flex-1 px-4 sm:px-8 py-4">
        <div class="flex justify-center mb-4">
            <img src="assets/logo.png" alt="Logo" class="w-16 h-16 sm:w-20 sm:h-20 object-contain animate-pulse">
        </div>
        <h1 class="logo text-center mb-6">Staff Portal Login</h1>

        <?php if ($error): ?>
        <p class="bg-red-600 text-white text-center py-2 mb-4 rounded-lg text-sm sm:text-base"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-5" id="loginForm">
            <div>
                <label class="block mb-1 font-semibold text-gray-200 text-sm sm:text-base">Username</label>
                <input type="text" name="username" placeholder="Enter your username"
                    class="w-full px-4 py-3 rounded-lg bg-gray-900/70 text-gray-100 focus:outline-none focus:ring-2 focus:ring-yellow-400 text-sm sm:text-base" required>
            </div>

<div class="relative">
    <label class="block mb-1 font-semibold text-gray-200 text-sm sm:text-base">Password</label>
    <input type="password" id="password" name="password" placeholder="Enter your password"
        class="w-full px-4 py-3 rounded-lg bg-gray-900/70 text-gray-100 focus:outline-none focus:ring-2 focus:ring-yellow-400 pr-10 text-sm sm:text-base" required>
    
    <!-- Eye toggle button vertically centered -->
    <button type="button" id="togglePassword" 
        class="absolute right-2 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-yellow-400">
        <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                  d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                  d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
        </svg>
    </button>
</div>


            <button type="submit" class="w-full py-3 rounded-lg btn-login text-sm sm:text-base">Login</button>
        </form>
        <p class="mt-6 text-center text-gray-300 text-sm sm:text-base">
            Don’t have an account? <a href="task-register.php" class="text-yellow-400 hover:text-yellow-500 font-semibold">Register</a>
        </p>
    </div>

    <div class="separator"></div>

    <div class="flex-1 px-4 sm:px-8 py-4 flex items-center justify-center">
        <div class="welcome-text">
            <p>Welcome to Innovation in Cleaning & Maintenance — Log In to Excellence, Team!</p>
            <p>الابتكار في خدمات التنظيف والصيانة — سجل دخولك نحو التميز، فريق العمل!</p>
        </div>
    </div>
</div>

<script>
const togglePassword = document.getElementById('togglePassword');
const password = document.getElementById('password');
const eyeIcon = document.getElementById('eyeIcon');

togglePassword.addEventListener('click', () => {
    const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
    password.setAttribute('type', type);

    // Toggle SVG eye
    if (type === 'password') {
        eyeIcon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                              d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                             <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                              d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>`;
    } else {
        eyeIcon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                              d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a10.05 10.05 0 012.7-4.042m1.806-1.804A9.953 9.953 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.953 9.953 0 01-1.691 3.072M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>`;
    }
});

// Initialize particles
tsParticles.load("particles-js", {
    fpsLimit: 60,
    particles: {
        number: { value: 40 },
        color: { value: "#FFD700" },
        shape: { type: "circle" },
        opacity: { value: 0.2 },
        size: { value: { min: 2, max: 4 } },
        move: { enable: true, speed: 1, direction: "none", outModes: { default: "out" } }
    },
    interactivity: {
        events: { onHover: { enable: true, mode: "repulse" } },
        modes: { repulse: { distance: 80 } }
    },
    detectRetina: true
});
</script>
</body>
</html>
