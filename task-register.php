<?php
session_start();
require 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO user (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$username, $email, $hashedPassword]);

        $_SESSION['user_id'] = $pdo->lastInsertId();
        $_SESSION['role'] = 'staff';
        header("Location: task-dashboard.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register - Task Management</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/tsparticles@2/tsparticles.bundle.min.js"></script>
<style>
body {
    font-family: 'Inter', sans-serif;
    margin:0;
    min-height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    background: linear-gradient(-45deg, #141E30, #243B55, #0F2027, #2C5364);
    background-size:400% 400%;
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
    width:100%;
    height:100%;
    top:0;
    left:0;
    z-index:0;
}
.register-container {
    position: relative;
    z-index:10;
    background: rgba(255,255,255,0.08);
    backdrop-filter: blur(15px);
    border-radius:1.5rem;
    border:1px solid rgba(255,255,255,0.2);
    box-shadow:0 12px 32px rgba(0,0,0,0.4);
    display:flex;
    flex-direction:column;
    overflow:hidden;
    width:100%;
    max-width:900px;
    animation: fadeIn 1s ease;
}
@keyframes fadeIn {
    from {opacity:0; transform: translateY(20px);}
    to {opacity:1; transform: translateY(0);}
}
@media (min-width:768px) {
    .register-container {flex-direction: row;}
}
.separator {
    display:none;
}
@media (min-width:768px) {
    .separator {
        display:block;
        width:1px;
        background: rgba(255,255,255,0.3);
        margin:0 2rem;
    }
}
input { transition: all 0.3s ease; }
input:focus { box-shadow:0 0 12px rgba(255,204,0,0.6); transform: scale(1.02); }
.btn-register {
    background: linear-gradient(45deg,#FFD700,#FFB300);
    color:#111;
    font-weight:700;
    transition:0.3s ease;
}
.btn-register:hover {
    background: linear-gradient(45deg,#FFB300,#FFD700);
    transform: translateY(-2px);
    box-shadow:0 6px 16px rgba(255,204,0,0.6);
}
.logo {
    font-size: clamp(1.5rem,5vw,2.5rem);
    font-weight:800;
    background: linear-gradient(90deg,#FFD700,#FFA500);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    animation: glow 2s infinite alternate;
}
@keyframes glow { from {text-shadow:0 0 10px #FFD700;} to {text-shadow:0 0 20px #FFA500;} }
.welcome-text {
    color:#FFD700;
    font-weight:600;
    line-height:1.6;
    text-align:center;
    margin-top:1rem;
}
@media (min-width:768px) { .welcome-text {text-align:left; margin-top:0;} }
</style>
</head>
<body>
<div id="particles-js"></div>

<div class="register-container p-6 sm:p-8">
    <!-- Left: Register Form -->
    <div class="flex-1 px-4 sm:px-8 py-4">
        <div class="flex justify-center mb-4">
            <img src="assets/logo.png" alt="Logo" class="w-16 h-16 sm:w-20 sm:h-20 object-contain animate-pulse">
        </div>
        <h1 class="logo text-center mb-6">Create Account</h1>

        <?php if (!empty($error)): ?>
        <p class="bg-red-600 text-white text-center py-2 mb-4 rounded-lg text-sm sm:text-base"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-5" onsubmit="return validateForm()">
            <div>
                <label class="block mb-1 font-semibold text-gray-200 text-sm sm:text-base">Username</label>
                <input type="text" name="username" placeholder="Enter username"
                    class="w-full px-4 py-3 rounded-lg bg-gray-900/70 text-gray-100 focus:outline-none focus:ring-2 focus:ring-yellow-400 text-sm sm:text-base" required>
            </div>
            <div>
                <label class="block mb-1 font-semibold text-gray-200 text-sm sm:text-base">Email</label>
                <input type="email" name="email" placeholder="Enter email"
                    class="w-full px-4 py-3 rounded-lg bg-gray-900/70 text-gray-100 focus:outline-none focus:ring-2 focus:ring-yellow-400 text-sm sm:text-base" required>
            </div>
            <div class="relative">
                <label class="block mb-1 font-semibold text-gray-200 text-sm sm:text-base">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter password"
                    class="w-full px-4 py-3 rounded-lg bg-gray-900/70 text-gray-100 focus:outline-none focus:ring-2 focus:ring-yellow-400 pr-10 text-sm sm:text-base" required>
                <button type="button" id="togglePassword" class="absolute top-1/2 right-3 transform -translate-y-1/2 text-gray-400 hover:text-yellow-400 text-lg">👁️</button>
            </div>
            <div class="relative">
                <label class="block mb-1 font-semibold text-gray-200 text-sm sm:text-base">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm password"
                    class="w-full px-4 py-3 rounded-lg bg-gray-900/70 text-gray-100 focus:outline-none focus:ring-2 focus:ring-yellow-400 pr-10 text-sm sm:text-base" required>
                <button type="button" id="toggleConfirmPassword" class="absolute top-1/2 right-3 transform -translate-y-1/2 text-gray-400 hover:text-yellow-400 text-lg">👁️</button>
            </div>
            <button type="submit" class="w-full py-3 rounded-lg btn-register text-sm sm:text-base">Register</button>
        </form>

        <p class="mt-6 text-center text-gray-300 text-sm sm:text-base">
            Already have an account? <a href="task-login.php" class="text-yellow-400 hover:text-yellow-500 font-semibold">Login</a>
        </p>
    </div>

    <!-- Separator -->
    <div class="separator"></div>

    <!-- Right: Welcome Text -->
    <div class="flex-1 px-4 sm:px-8 py-4 flex items-center justify-center">
        <div class="welcome-text">
            <p>Welcome to Innovation in Cleaning & Maintenance — Join the Team of Excellence!</p>
            <p>الابتكار في خدمات التنظيف والصيانة — انضم إلى فريق التميز!</p>
        </div>
    </div>
</div>

<script>
const togglePassword = document.getElementById('togglePassword');
const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
const password = document.getElementById('password');
const confirmPassword = document.getElementById('confirm_password');

togglePassword.addEventListener('click', () => {
    const type = password.type === 'password' ? 'text' : 'password';
    password.type = type;
    togglePassword.textContent = type === 'password' ? '👁️' : '🙈';
});
toggleConfirmPassword.addEventListener('click', () => {
    const type = confirmPassword.type === 'password' ? 'text' : 'password';
    confirmPassword.type = type;
    toggleConfirmPassword.textContent = type === 'password' ? '👁️' : '🙈';
});

function validateForm() {
    if (password.value !== confirmPassword.value) {
        alert("Passwords do not match!");
        return false;
    }
    return true;
}

// Particles
tsParticles.load("particles-js", {
    fpsLimit:60,
    particles:{
        number:{value:40},
        color:{value:"#FFD700"},
        shape:{type:"circle"},
        opacity:{value:0.2},
        size:{value:{min:2,max:4}},
        move:{enable:true,speed:1,direction:"none",outModes:{default:"out"}}
    },
    interactivity:{
        events:{onHover:{enable:true,mode:"repulse"}},
        modes:{repulse:{distance:80}}
    },
    detectRetina:true
});
</script>
</body>
</html>
