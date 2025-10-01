<?php
session_start();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === 'admin' && $password === 'admin') {
        $_SESSION['user_id'] = 1;
        $_SESSION['username'] = 'admin';
        $_SESSION['role'] = 'admin';
        header('Location: index.php');
        exit();
    } else {
        $error = 'Invalid username or password';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Admin Login</title>

<link rel="icon" type="image/png" href="assets/logo.png" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>
    @keyframes fadeInUp {
        0% { opacity: 0; transform: translateY(40px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    @keyframes pulseGlow {
        0%, 100% {
            box-shadow: 0 0 8px rgba(245, 197, 24, 0.6);
        }
        50% {
            box-shadow: 0 0 15px rgba(245, 197, 24, 0.9);
        }
    }
    body {
        margin: 0;
        height: 100vh;
        color: #f5c518;
        display: flex;
        justify-content: center;
        align-items: center;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        overflow: hidden;
        background: #121212;
    }
    #particles-js {
        position: fixed;
        width: 100%;
        height: 100%;
        z-index: -1;
        top: 0;
        left: 0;
    }
    .container-login {
        display: flex;
        width: 1100px;
        height: 550px;
        box-shadow: 0 0 30px rgba(0, 0, 0, 0.8);
        border-radius: 12px;
        overflow: hidden;
        animation: fadeInUp 1s ease forwards;
        background: rgba(18, 18, 18, 0.95);
        backdrop-filter: blur(10px);
    }
    .left-quote {
        flex: 1.6;
        position: relative;
        overflow: hidden;
        background: #000;
    }
    .left-quote img {
        position: absolute;
        top: 50%;
        left: 50%;
        width: 100%;
        height: auto;
        max-height: 100%;
        transform: translate(-50%, -50%);
        opacity: 0;
        transition: opacity 1.5s ease-in-out;
        object-fit: contain;
        user-select: none;
        pointer-events: none;
        z-index: 1;
    }
    .left-quote img.active {
        opacity: 1;
        z-index: 2;
    }
    /* Overlay removed - no .left-quote::after */
    .quote-carousel {
        position: absolute;
        bottom: 40px;
        left: 30px;
        right: 30px;
        font-size: 1.6rem;
        line-height: 1.4;
        z-index: 3;
        color: #f5c518;
        min-height: 110px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        text-shadow: 0 0 10px rgba(0, 0, 0, 0.9);
        pointer-events: none;
    }
    .quote-item {
        opacity: 0;
        position: absolute;
        width: 100%;
        transition: opacity 1s ease-in-out, transform 1s ease-in-out;
        transform: translateY(20px);
    }
    .quote-item.active {
        opacity: 1;
        position: relative;
        transform: translateY(0);
    }
    .quote-author {
        margin-top: 10px;
        font-size: 1.1rem;
        font-weight: 600;
        color: #ffd700;
    }
    .login-form-side {
        flex: 1;
        background: rgba(26, 26, 26, 0.95);
        padding: 50px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
    }
    .login-logo {
        width: 180px;
        margin-bottom: 10px;
    }
    .company-name {
        font-size: 1.1rem;
        font-weight: 600;
        color: #f5c518;
        margin-bottom: 20px;
        text-align: center;
    }
    input.form-control {
        background: #000;
        border: 1px solid #f5c518;
        color: #f5c518;
        transition: background 0.3s, transform 0.3s, border-color 0.3s;
    }
    input.form-control:focus {
        background: #111;
        border-color: #ffd700;
        color: #ffd700;
        box-shadow: none;
        transform: scale(1.02);
    }
    .btn-primary {
        background-color: #f5c518;
        border: none;
        color: #000;
        font-weight: 600;
        transition: 
            background-color 0.3s ease,
            transform 0.2s ease,
            box-shadow 0.4s ease;
        box-shadow: 0 0 8px rgba(245, 197, 24, 0.6);
        cursor: pointer;
        will-change: transform, box-shadow;
        animation: pulseGlow 3s ease-in-out infinite;
    }
    .btn-primary:hover, 
    .btn-primary:focus {
        background-color: #ffd700;
        transform: scale(1.05);
        box-shadow: 0 0 20px #ffd700;
        outline: none;
    }
    .btn-primary:active {
        transform: scale(0.95);
        box-shadow: 0 0 8px rgba(245, 197, 24, 0.4);
        transition: transform 0.1s ease;
    }
    .alert {
        font-size: 0.9rem;
        background: rgba(255, 0, 0, 0.2);
        color: #ff6b6b;
        border: 1px solid #ff6b6b;
        width: 100%;
    }
    label {
        color: #f5c518;
    }
</style>
</head>
<body>
<div id="particles-js"></div>

<div class="container-login">
    <div class="left-quote">
        <img src="assets/2.jpg" alt="Slide 1" class="active" />
        <img src="assets/3.jpg" alt="Slide 2" />
        <img src="assets/4.jpg" alt="Slide 3" />
        <img src="assets/5.jpg" alt="Slide 4" />
        <img src="assets/6.jpg" alt="Slide 5" />

        <div class="quote-carousel">
            <div class="quote-item active"><em>"Clean spaces. Happy faces."</em><div class="quote-author">—</div></div>
            <div class="quote-item"><em>"A clean place is a safe space."</em><div class="quote-author">—</div></div>
            <div class="quote-item"><em>"Cleanliness is next to happiness."</em><div class="quote-author">—</div></div>
            <div class="quote-item"><em>"We don’t cut corners — we clean them."</em><div class="quote-author">— Your Cleaning Company</div></div>
            <div class="quote-item"><em>"Because first impressions matter."</em><div class="quote-author">—</div></div>
            <div class="quote-item"><em>"The best rooms have no dust, only trust."</em><div class="quote-author">—</div></div>
            <div class="quote-item"><em>"Clean home, clear mind."</em><div class="quote-author">—</div></div>
            <div class="quote-item"><em>"Bringing shine to your life, one sweep at a time."</em><div class="quote-author">—</div></div>
            <div class="quote-item"><em>"A fresh start begins with a clean space."</em><div class="quote-author">—</div></div>
            <div class="quote-item"><em>"Leave the mess to us, enjoy the rest."</em><div class="quote-author">—</div></div>
        </div>
    </div>
    <div class="login-form-side">
        <img src="assets/logo.png" alt="Logo" class="login-logo" />
        <div class="company-name">Al Thabitah Cleaning Management System</div>

        <?php if ($error): ?>
            <div class="alert text-center"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" action="">
            <div class="form-group w-100">
                <label>Username</label>
                <input type="text" name="username" class="form-control" required autofocus />
            </div>
            <div class="form-group w-100">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required />
            </div>
            <button type="submit" class="btn btn-primary btn-block">Log In</button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/particles.js@2.0.0/particles.min.js"></script>
<script>
    particlesJS("particles-js", {
        particles: {
            number: { value: 60 },
            color: { value: "#f5c518" },
            shape: { type: "circle" },
            opacity: { value: 0.3 },
            size: { value: 3 },
            line_linked: { enable: true, distance: 150, color: "#f5c518", opacity: 0.2, width: 1 },
            move: { enable: true, speed: 2 }
        },
        interactivity: {
            events: {
                onhover: { enable: true, mode: "repulse" }
            }
        },
        retina_detect: true
    });

    const slideImages = document.querySelectorAll('.left-quote img');
    let slideIndex = 0;
    function showNextSlide() {
        slideImages[slideIndex].classList.remove('active');
        slideIndex = (slideIndex + 1) % slideImages.length;
        slideImages[slideIndex].classList.add('active');
    }
    setInterval(showNextSlide, 5000);

    const quotes = document.querySelectorAll('.quote-item');
    let currentQuote = 0;
    function showNextQuote() {
        quotes[currentQuote].classList.remove('active');
        currentQuote = (currentQuote + 1) % quotes.length;
        quotes[currentQuote].classList.add('active');
    }
    setInterval(showNextQuote, 5000);
</script>
</body>
</html>
