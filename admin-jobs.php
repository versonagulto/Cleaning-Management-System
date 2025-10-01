<?php
// admin-jobs.php

require 'db.php';

$error = '';
$success = '';

// Handle add job
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $title = trim($_POST['title'] ?? '');
    if ($title === '') {
        $error = "Job title cannot be empty.";
    } else {
        // Prevent duplicates
        $check = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE title = ?");
        $check->execute([$title]);
        if ($check->fetchColumn() > 0) {
            $error = "Job title already exists.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO jobs (title) VALUES (?)");
            $stmt->execute([$title]);
            $success = "Job position added successfully.";
        }
    }
}

// Handle delete job
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    // Delete job applications with this position first? Optional.
    // $pdo->prepare("DELETE FROM job_applications WHERE position = (SELECT title FROM jobs WHERE id = ?)")->execute([$id]);
    $stmt = $pdo->prepare("DELETE FROM jobs WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: admin-jobs.php");
    exit();
}

// Handle edit job
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = intval($_POST['id']);
    $title = trim($_POST['title'] ?? '');
    if ($title === '') {
        $error = "Job title cannot be empty.";
    } else {
        // Prevent duplicates except for current id
        $check = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE title = ? AND id != ?");
        $check->execute([$title, $id]);
        if ($check->fetchColumn() > 0) {
            $error = "Job title already exists.";
        } else {
            $stmt = $pdo->prepare("UPDATE jobs SET title = ? WHERE id = ?");
            $stmt->execute([$title, $id]);
            $success = "Job position updated successfully.";
        }
    }
}

// Fetch all jobs
$stmt = $pdo->query("SELECT * FROM jobs ORDER BY id DESC");
$jobs = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Admin — Manage Job Positions</title>
<style>
  body {
    font-family: Arial, sans-serif;
    padding: 0;
    margin: 0;
    display: flex;
    height: 100vh;
  }
  .sidebar {
    width: 220px;
    background: #333;
    color: #fff;
    padding: 20px;
    box-sizing: border-box;
    height: 100vh;
    position: fixed;
    overflow-y: auto;
  }
  .sidebar a {
    color: #d4af37;
    text-decoration: none;
    display: block;
    margin-bottom: 10px;
    font-weight: bold;
  }
  .sidebar a:hover {
    color: #fff;
  }
  .main {
    margin-left: 240px;
    flex-grow: 1;
    background: #fff;
    padding: 20px;
    box-sizing: border-box;
    overflow-y: auto;
  }
  h1 {
    margin-top: 0;
  }
  form {
    margin-bottom: 20px;
  }
  input[type="text"] {
    padding: 10px;
    font-size: 1rem;
    border: 1px solid #ccc;
    border-radius: 5px;
    width: 300px;
  }
  button {
    background: #d4af37;
    color: #000;
    border: none;
    padding: 10px 20px;
    font-weight: bold;
    border-radius: 5px;
    cursor: pointer;
    margin-left: 10px;
    transition: background 0.3s ease;
  }
  button:hover {
    background: #b28c1c;
  }
  table {
    width: 100%;
    border-collapse: collapse;
  }
  th, td {
    border: 1px solid #ddd;
    padding: 10px;
    vertical-align: middle;
  }
  th {
    background: #333;
    color: #fff;
  }
  a.button {
    background: #333;
    color: #fff;
    padding: 5px 10px;
    text-decoration: none;
    border-radius: 4px;
    font-size: 0.9rem;
  }
  a.button:hover {
    background: #555;
  }
  .error {
    color: red;
    margin-bottom: 15px;
  }
  .success {
    color: green;
    margin-bottom: 15px;
  }
  .edit-form {
    display: flex;
    align-items: center;
  }
  .edit-input {
    width: 250px;
  }
</style>
</head>
<body>

<nav class="sidebar" role="navigation" aria-label="Admin Sidebar">
  <a href="admin-applications.php">Manage Applications</a>
  <a href="admin-jobs.php">Manage Job Positions</a>
</nav>

<main class="main" role="main">
  <h1>Manage Job Positions</h1>

  <?php if ($error): ?>
    <div class="error"><?= htmlspecialchars($error) ?></div>
  <?php elseif ($success): ?>
    <div class="success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <!-- Add new job form -->
  <form method="POST" action="" aria-label="Add new job position form">
    <input type="hidden" name="action" value="add" />
    <input type="text" name="title" placeholder="New Job Title" required />
    <button type="submit">Add Job</button>
  </form>

  <!-- Jobs table -->
  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Job Title</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (count($jobs) === 0): ?>
        <tr><td colspan="3" style="text-align:center; color:#666;">No job positions found.</td></tr>
      <?php else: ?>
        <?php foreach ($jobs as $job): ?>
        <tr>
          <td><?= $job['id'] ?></td>
          <td>
            <!-- Inline edit form -->
            <form method="POST" action="" class="edit-form" aria-label="Edit job title form for <?= htmlspecialchars($job['title']) ?>">
              <input type="hidden" name="action" value="edit" />
              <input type="hidden" name="id" value="<?= $job['id'] ?>" />
              <input class="edit-input" type="text" name="title" value="<?= htmlspecialchars($job['title']) ?>" required />
              <button type="submit" title="Save changes">Save</button>
            </form>
          </td>
          <td>
            <a class="button" href="?delete=<?= $job['id'] ?>" onclick="return confirm('Are you sure you want to delete this job position?');" title="Delete job position">Delete</a>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</main>

</body>
</html>
