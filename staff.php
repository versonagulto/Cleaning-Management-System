<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Handle add/edit staff POST
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $role  = $_POST['role'] ?? 'cleaner';
    $id    = intval($_POST['id'] ?? 0);

    // If email is empty, store NULL
    $email = ($email !== '') ? $email : null;

    if (!$name) {
        $error = 'Name is required.';
    } elseif (!in_array($role, ['cleaner','supervisor','manager'])) {
        $error = 'Invalid role selected.';
    } else {
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE staff SET name = ?, phone = ?, email = ?, role = ? WHERE id = ?");
                $stmt->execute([$name, $phone, $email, $role, $id]);
                $success = 'Staff updated successfully.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO staff (name, phone, email, role) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $phone, $email, $role]);
                $success = 'Staff added successfully.';
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = 'Email already exists.';
            } else {
                throw $e;
            }
        }
    }
}

// Handle delete staff GET
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    if ($delete_id > 0) {
        $pdo->prepare("DELETE FROM staff WHERE id = ?")->execute([$delete_id]);
        header("Location: staff.php?msg=Staff deleted");
        exit();
    }
}

// Fetch all staff
$staffList = $pdo->query("SELECT * FROM staff ORDER BY name ASC")->fetchAll();

// Load single staff for edit
$editStaff = null;
if (isset($_GET['edit_id'])) {
    $edit_id = intval($_GET['edit_id']);
    if ($edit_id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
        $stmt->execute([$edit_id]);
        $editStaff = $stmt->fetch();
    }
}

$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Staff Management</title>
  <link rel="icon" type="image/png" href="assets/logo.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      background-color: #121212;
      color: #e0e0e0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      margin: 0;
      padding: 0;
      min-height: 100vh;
    }
    .sidebar {
      position: fixed;
      top: 0; left: 0;
      height: 100vh;
      width: 220px;
      background-color: #0f3460;
      padding: 20px 0;
      box-shadow: 3px 0 10px rgba(0,0,0,0.7);
      user-select: none;
    }
    .sidebar h3 {
      color: #ffcb74;
      font-weight: 800;
      text-align: center;
      margin-bottom: 2rem;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      text-shadow: 0 0 8px #ffcb74bb;
    }
    .sidebar a {
      display: block;
      padding: 12px 25px;
      color: #e0e0e0;
      font-weight: 600;
      text-decoration: none;
      transition: background-color 0.3s ease;
      letter-spacing: 0.03em;
      border-left: 4px solid transparent;
    }
    .sidebar a.active,
    .sidebar a:hover,
    .sidebar a:focus {
      background-color: #53354a;
      border-left-color: #ffcb74;
      outline: none;
    }
    .content {
      margin-left: 240px;
      padding: 40px 30px 60px;
      max-width: 960px;
    }
    h2 {
      color: #ffcb74;
      font-weight: 900;
      margin-bottom: 30px;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      text-shadow: 0 0 10px #ffcb74aa;
    }
    .alert {
      border-radius: 10px;
      font-weight: 700;
      letter-spacing: 0.03em;
      padding: 15px 25px;
      margin-bottom: 30px;
      box-shadow: 0 4px 14px rgba(0,0,0,0.7);
    }
    .alert-danger {
      background-color: #b02a37;
      color: #fff;
      text-shadow: 0 0 4px #700000;
    }
    .alert-success {
      background-color: #28a745;
      color: #fff;
      text-shadow: 0 0 6px #186620;
    }
    .alert-info {
      background-color: #339af0;
      color: #fff;
      text-shadow: 0 0 6px #105ca1;
    }
    form {
      background-color: #222233;
      padding: 30px 35px;
      border-radius: 16px;
      box-shadow: 0 6px 20px rgba(0,0,0,0.7);
      margin-bottom: 60px;
    }
    .form-group label {
      font-weight: 700;
      color: #ccc;
      user-select: none;
      letter-spacing: 0.04em;
    }
    .form-control {
      background: #2a2a3d;
      border: 1.5px solid #444466;
      color: #eee;
      border-radius: 8px;
      font-size: 1rem;
      padding: 12px 15px;
      box-shadow: inset 1px 1px 4px rgba(0,0,0,0.5);
      transition: border-color 0.3s ease, box-shadow 0.3s ease;
    }
    .form-control::placeholder {
      color: #8888aa;
      font-style: italic;
    }
    .form-control:focus {
      background: #39395a;
      border-color: #ffcb74;
      box-shadow: 0 0 12px #ffcb74, inset 1px 1px 5px rgba(0,0,0,0.6);
      color: #fff;
      outline: none;
    }
    select.form-control {
      appearance: none;
      background-image: url("data:image/svg+xml,%3csvg width='10' height='6' viewBox='0 0 10 6' fill='none' xmlns='http://www.w3.org/2000/svg'%3e%3cpath d='M1 1L5 5L9 1' stroke='%23ffcb74' stroke-width='1.5'/%3e%3c/svg%3e");
      background-repeat: no-repeat;
      background-position: right 15px center;
      background-size: 10px 6px;
      padding-right: 40px;
    }
  </style>
</head>
<body>

<div class="sidebar" role="navigation" aria-label="Main sidebar">
  <h3>Cleaning Co.</h3>
  <a href="index.php">Dashboard</a>
  <a href="staff.php" class="active">Staff</a>
  <a href="staff_schedule.php">Staff Schedule</a>
  <a href="staff_reports.php">Reports</a>
</div>

<div class="content" role="main" tabindex="-1">
  <h2><?= $editStaff ? 'Edit Staff' : 'Add New Staff' ?></h2>

  <?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error ?? '', ENT_QUOTES, 'UTF-8') ?></div>
  <?php elseif ($success): ?>
    <div class="alert alert-success" role="alert"><?= htmlspecialchars($success ?? '', ENT_QUOTES, 'UTF-8') ?></div>
  <?php elseif ($msg): ?>
    <div class="alert alert-info" role="alert"><?= htmlspecialchars($msg ?? '', ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>

  <form method="POST" action="staff.php" novalidate>
    <input type="hidden" name="id" value="<?= htmlspecialchars($editStaff['id'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <div class="form-group">
      <label for="nameInput">Name *</label>
      <input id="nameInput" type="text" name="name" required class="form-control" 
             value="<?= htmlspecialchars($editStaff['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" autofocus>
    </div>
    <div class="form-group">
      <label for="phoneInput">Phone</label>
      <input id="phoneInput" type="text" name="phone" class="form-control" 
             value="<?= htmlspecialchars($editStaff['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    </div>
    <div class="form-group">
      <label for="emailInput">Email</label>
      <input id="emailInput" type="email" name="email" class="form-control" 
             value="<?= htmlspecialchars($editStaff['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    </div>
    <div class="form-group">
      <label for="roleSelect">Role *</label>
      <select id="roleSelect" name="role" class="form-control" required>
        <?php
          $roles = ['cleaner', 'supervisor', 'manager'];
          foreach ($roles as $r) {
              $selected = (isset($editStaff['role']) && $editStaff['role'] === $r) ? 'selected' : '';
              echo "<option value='" . htmlspecialchars($r, ENT_QUOTES, 'UTF-8') . "' $selected>" . ucfirst($r) . "</option>";
          }
        ?>
      </select>
    </div>
    <button type="submit" class="btn btn-primary"><?= $editStaff ? 'Update' : 'Add' ?> Staff</button>
    <?php if ($editStaff): ?>
      <a href="staff.php" class="btn btn-secondary">Cancel</a>
    <?php endif; ?>
  </form>

  <h2>All Staff</h2>
  <?php if (empty($staffList)): ?>
    <p>No staff found.</p>
  <?php else: ?>
    <table role="table" aria-label="Staff list" class="table table-dark table-striped">
      <thead>
        <tr>
          <th scope="col">Name</th>
          <th scope="col">Phone</th>
          <th scope="col">Email</th>
          <th scope="col">Role</th>
          <th scope="col">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($staffList as $staff): ?>
          <tr>
            <td><?= htmlspecialchars($staff['name'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($staff['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($staff['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= ucfirst(htmlspecialchars($staff['role'] ?? '', ENT_QUOTES, 'UTF-8')) ?></td>
            <td>
              <a href="staff.php?edit_id=<?= (int)$staff['id'] ?>" 
                 class="btn btn-sm btn-info" 
                 aria-label="Edit <?= htmlspecialchars($staff['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">Edit</a>
              <a href="staff.php?delete_id=<?= (int)$staff['id'] ?>" 
                 class="btn btn-sm btn-danger" 
                 onclick="return confirm('Delete this staff?');" 
                 aria-label="Delete <?= htmlspecialchars($staff['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">Delete</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

</body>
</html>
