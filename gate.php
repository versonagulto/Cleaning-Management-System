<?php
session_start();

$sitePassword = "Ajman123456.";

// If already logged in
if (!empty($_SESSION['access_granted'])) {
    $redirect = $_SESSION['redirect_after_login'] ?? 'accounting.php';
    unset($_SESSION['redirect_after_login']);
    header("Location: $redirect");
    exit;
}

// If form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enteredPassword = $_POST['password'] ?? '';

    if ($enteredPassword === $sitePassword) {
        $_SESSION['access_granted'] = true;
        $_SESSION['access_granted_time'] = time(); // ✅ Critical line!

        $redirect = $_SESSION['redirect_after_login'] ?? 'accounting.php';
        unset($_SESSION['redirect_after_login']);
        header("Location: $redirect");
        exit;
    } else {
        $error = "❌ Incorrect password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Login Gate</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      background-color: #111;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 100vh;
      color: silver;
    }
    .login-card {
      background: #222;
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 0 10px #ffcb74;
      width: 100%;
      max-width: 400px;
    }
    .btn-login {
      background-color: #ffcb74;
      font-weight: bold;
      color: #111;
    }
    .btn-login:hover {
      background-color: #e6b44c;
    }
  </style>
</head>
<body>
  <div class="login-card">
    <h4 class="text-center text-warning">🔐 Dashboard Access</h4>
    <form method="POST">
      <div class="mb-3">
        <input type="password" name="password" class="form-control" placeholder="Enter Password" required />
      </div>
      <button type="submit" class="btn btn-login w-100">Unlock</button>
    </form>
    <?php if (!empty($error)): ?>
      <div class="alert alert-danger mt-3"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
  </div>
</body>
</html>
