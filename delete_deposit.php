<?php
session_start();
require 'db.php';

// Enable PDO error exceptions (if not already set)
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$deposit_id = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $deposit_id = intval($_POST['id'] ?? 0);
} else {
    $deposit_id = intval($_GET['id'] ?? 0);
}

if (!$deposit_id) {
    echo "Invalid deposit ID.";
    exit();
}

// Check if deposit exists
$stmt = $pdo->prepare("SELECT id FROM deposits WHERE id = ?");
$stmt->execute([$deposit_id]);
if (!$stmt->fetch()) {
    echo "Deposit not found.";
    exit();
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['confirm']) && $_POST['confirm'] === 'yes') {
        try {
            $stmt = $pdo->prepare("DELETE FROM deposits WHERE id = ?");
            $result = $stmt->execute([$deposit_id]);
            if ($result) {
                header("Location: deposits.php?deleted=1");
                exit();
            } else {
                $error_message = "Failed to delete the deposit. Please try again.";
            }
        } catch (PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        // Cancel button redirects back
        header("Location: deposits.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Delete Deposit #<?= htmlspecialchars($deposit_id) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body>
<div class="container mt-5">
    <h2>Delete Deposit #<?= htmlspecialchars($deposit_id) ?></h2>
    <?php if ($error_message): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
    <?php else: ?>
        <p>Are you sure you want to delete this deposit? This action cannot be undone.</p>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="id" value="<?= htmlspecialchars($deposit_id) ?>">
        <button type="submit" name="confirm" value="yes" class="btn btn-danger">Yes, Delete</button>
        <a href="deposits.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
</body>
</html>
