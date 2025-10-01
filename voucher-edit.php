<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$id = intval($_GET['id'] ?? 0);
$voucher = null;

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM vouchers WHERE id = ?");
    $stmt->execute([$id]);
    $voucher = $stmt->fetch();
    if (!$voucher) {
        die("Voucher not found");
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $discount_amount = floatval($_POST['discount_amount'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $active = isset($_POST['active']) ? 1 : 0;

    if (!$code || $discount_amount <= 0) {
        $error = "Please enter a valid voucher code and discount amount.";
    } else {
        if ($id) {
            // Update existing voucher
            $stmt = $pdo->prepare("UPDATE vouchers SET code = ?, discount_amount = ?, description = ?, active = ? WHERE id = ?");
            $stmt->execute([$code, $discount_amount, $description, $active, $id]);
            header("Location: voucher-list.php?msg=Voucher+updated");
            exit();
        } else {
            // Insert new voucher
            $stmt = $pdo->prepare("INSERT INTO vouchers (code, discount_amount, description, active) VALUES (?, ?, ?, ?)");
            $stmt->execute([$code, $discount_amount, $description, $active]);
            header("Location: voucher-list.php?msg=Voucher+created");
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title><?= $id ? "Edit Voucher" : "Add Voucher" ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
<div class="container py-5">
  <h2 class="mb-4"><?= $id ? "Edit Voucher" : "Add Voucher" ?></h2>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="post">
    <div class="form-group">
      <label for="code">Voucher Code</label>
      <input type="text" id="code" name="code" value="<?= htmlspecialchars($voucher['code'] ?? '') ?>" class="form-control" required maxlength="50" style="text-transform: uppercase;">
    </div>
    <div class="form-group">
      <label for="discount_amount">Discount Amount (AED)</label>
      <input type="number" step="0.01" id="discount_amount" name="discount_amount" value="<?= htmlspecialchars($voucher['discount_amount'] ?? '') ?>" class="form-control" required min="0.01">
    </div>
    <div class="form-group">
      <label for="description">Description (optional)</label>
      <textarea id="description" name="description" class="form-control" rows="3"><?= htmlspecialchars($voucher['description'] ?? '') ?></textarea>
    </div>
    <div class="form-check mb-3">
      <input type="checkbox" id="active" name="active" class="form-check-input" <?= (isset($voucher['active']) && $voucher['active']) || !isset($voucher['active']) ? 'checked' : '' ?>>
      <label for="active" class="form-check-label">Active</label>
    </div>
    <button type="submit" class="btn btn-primary"><?= $id ? "Update" : "Create" ?> Voucher</button>
    <a href="voucher-list.php" class="btn btn-secondary">Cancel</a>
  </form>
</div>
</body>
</html>
