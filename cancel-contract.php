<?php
require 'db.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    die('Contract ID required');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Cancel contract and update all pending visits to missed or cancelled
    $pdo->beginTransaction();

    $stmtUpdateContract = $pdo->prepare("UPDATE contract_bookings SET status = 'cancelled' WHERE id = ?");
    $stmtUpdateVisits = $pdo->prepare("UPDATE contract_visits SET status = 'missed' WHERE contract_id = ? AND status = 'pending'");

    try {
        $stmtUpdateContract->execute([$id]);
        $stmtUpdateVisits->execute([$id]);

        $pdo->commit();
        header('Location: contract-clients.php?msg=Contract+cancelled');
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        die('Error cancelling contract: ' . $e->getMessage());
    }
}

// Show confirmation form
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Cancel Contract #<?= $id ?></title>
<link rel="icon" type="image/png" href="assets/1.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>body { background:#181a29; color:#fff; }</style>
</head>
<body class="p-4">
<div class="container">
  <h2>Cancel Contract #<?= $id ?></h2>
  <p>Are you sure you want to cancel this contract? This will mark all pending visits as missed.</p>
  <form method="post">
    <button type="submit" class="btn btn-danger">Yes, Cancel Contract</button>
    <a href="contract-details.php?id=<?= $id ?>" class="btn btn-secondary">No, Go Back</a>
  </form>
</div>
</body>
</html>
