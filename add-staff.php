<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = trim($_POST['role'] ?? '');

    if ($name === '') {
        $error = 'Name is required.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO staff (name, phone, email, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $phone, $email, $role]);
        header('Location: staff-reports.php');
        exit();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8" />
  <title>Add Staff</title>
  <link rel="icon" type="image/png" href="assets/1.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body style="background:#1a1a2e; color:white; padding:20px;">

<div class="container">
  <h2>Add New Staff</h2>
  <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <form method="POST" class="text-white">
    <div class="form-group">
      <label>Name *</label>
      <input type="text" name="name" class="form-control" required />
    </div>
    <div class="form-group">
      <label>Phone</label>
      <input type="text" name="phone" class="form-control" />
    </div>
    <div class="form-group">
      <label>Email</label>
      <input type="email" name="email" class="form-control" />
    </div>
    <div class="form-group">
      <label>Role</label>
      <input type="text" name="role" class="form-control" />
    </div>
    <button type="submit" class="btn btn-primary">Add Staff</button>
    <a href="staff-reports.php" class="btn btn-secondary">Cancel</a>
  </form>
</div>

</body>
</html>
