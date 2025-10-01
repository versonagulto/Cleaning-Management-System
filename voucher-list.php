<?php
require 'db.php';

// Handle delete action
if (isset($_GET['delete_id'])) {
    $delId = intval($_GET['delete_id']);
    $pdo->prepare("DELETE FROM vouchers WHERE id = ?")->execute([$delId]);
    header("Location: voucher-list.php?msg=Voucher+deleted");
    exit;
}

// Fetch all vouchers
$vouchers = $pdo->query("SELECT * FROM vouchers ORDER BY id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Voucher Management</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>
  body {
    background-color: #f8f9fa;
  }
  .table thead th {
    background-color: #343a40;
    color: #fff;
  }
  .btn-back {
    margin-bottom: 20px;
  }
</style>
</head>
<body class="p-4">

<div class="container">
  <h2 class="mb-4">Voucher Management</h2>

  <a href="index.php" class="btn btn-secondary btn-back">
    &larr; Back to Dashboard
  </a>
  <a href="voucher-edit.php" class="btn btn-primary btn-back float-right">
    Add New Voucher
  </a>
  <div class="clearfix"></div>

  <?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
  <?php endif; ?>

  <table class="table table-bordered bg-white table-hover">
    <thead>
      <tr>
        <th>ID</th>
        <th>Code</th>
        <th>Discount Amount (AED)</th>
        <th>Description</th>
        <th>Active</th>
        <th style="width:140px;">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($vouchers)): ?>
        <?php foreach ($vouchers as $v): ?>
          <tr>
            <td><?= $v['id'] ?></td>
            <td><?= htmlspecialchars($v['code']) ?></td>
            <td><?= number_format($v['discount_amount'], 2) ?></td>
            <td><?= htmlspecialchars($v['description']) ?></td>
            <td><?= $v['active'] ? '<span class="badge badge-success">Yes</span>' : '<span class="badge badge-danger">No</span>' ?></td>
            <td>
              <a href="voucher-edit.php?id=<?= $v['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
              <a href="voucher-list.php?delete_id=<?= $v['id'] ?>" onclick="return confirm('Delete this voucher?')" class="btn btn-sm btn-danger">Delete</a>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr><td colspan="6" class="text-center">No vouchers found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

</body>
</html>
