<?php
session_start();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Logged Out</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #111;
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .logout-box {
            background-color: #1e1e1e;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(255, 203, 116, 0.5);
            text-align: center;
            max-width: 400px;
            width: 100%;
        }
        .btn-custom {
            width: 100%;
            margin-top: 15px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="logout-box">
        <h3 class="text-warning mb-4">You have been logged out</h3>

        <a href="login.php" class="btn btn-warning btn-custom">Login Again</a>
        <a href="index.php" class="btn btn-outline-light btn-custom">← Back to Dashboard</a>
    </div>
</body>
</html>
