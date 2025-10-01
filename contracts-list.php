<?php
require 'db.php';

// Fetch all contracts with customer and service names
$contracts = $pdo->query("
  SELECT cb.*, c.name AS customer_name, s.name AS service_name
  FROM contract_bookings cb
  JOIN customers c ON cb.customer_id = c.id
  JOIN services s ON cb.service_id = s.id
  ORDER BY cb.start_date DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Contract Clients</title>
  <link rel="icon" type="image/png" href="assets/logo.png" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      background: linear-gradient(135deg, #1f2235, #181a29);
      color: #e0e0e0;
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
      min-height: 100vh;
      padding: 2rem 1rem;
    }
    h2 {
      font-weight: 700;
      margin-bottom: 2rem;
      color: #ffcb74;
      text-shadow: 0 0 6px #ffcb74aa;
      text-align: center;
    }
    .btn-primary {
      background-color: #ffcb74;
      border-color: #ffcb74;
      color: #181a29;
      font-weight: 600;
      transition: background-color 0.3s ease;
    }
    .btn-primary:hover {
      background-color: #e6b65c;
      border-color: #e6b65c;
      color: #181a29;
    }
    .btn-secondary {
      background-color: #444a70;
      border-color: #444a70;
      color: #ddd;
      font-weight: 600;
      transition: background-color 0.3s ease;
    }
    .btn-secondary:hover {
      background-color: #5a6189;
      border-color: #5a6189;
      color: #fff;
    }
    .btn-info {
      background-color: #17a2b8;
      border-color: #17a2b8;
      color: #fff;
      font-weight: 600;
      padding: 0.35rem 0.7rem;
      font-size: 0.9rem;
      border-radius: 0.3rem;
      transition: background-color 0.3s ease;
    }
    .btn-info:hover {
      background-color: #138496;
      border-color: #117a8b;
      color: #fff;
    }
    .btn-danger {
      background-color: #dc3545;
      border-color: #dc3545;
      color: #fff;
      font-weight: 600;
      padding: 0.35rem 0.7rem;
      font-size: 0.9rem;
      border-radius: 0.3rem;
      transition: background-color 0.3s ease;
    }
    .btn-danger:hover {
      background-color: #bd2130;
      border-color: #b21f2d;
      color: #fff;
    }
    .top-buttons {
      max-width: 900px;
      margin: 0 auto 2rem;
      display: flex;
      justify-content: center;
      gap: 1rem;
      flex-wrap: wrap;
    }

    .cards-container {
      max-width: 900px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 1.5rem;
    }

    .contract-card {
      background: #222538;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgb(0 0 0 / 0.5);
      padding: 1.25rem 1.5rem;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      transition: transform 0.25s ease, box-shadow 0.25s ease;
    }
    .contract-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 18px rgb(255 203 116 / 0.6);
    }

    .contract-header {
      font-size: 1.15rem;
      font-weight: 700;
      color: #ffcb74;
      margin-bottom: 1rem;
      text-align: center;
      text-shadow: 0 0 8px #ffcb74aa;
    }

    .contract-row {
      display: flex;
      justify-content: space-between;
      margin-bottom: 0.6rem;
      font-size: 0.92rem;
    }
    .contract-row strong {
      color: #ffcb74;
      min-width: 120px;
      display: inline-block;
    }
    .contract-row span {
      flex: 1;
      text-align: right;
      word-break: break-word;
      color: #ddd;
    }

    .status {
      font-weight: 700;
      color: #ffcb74;
      text-align: center;
      margin: 1rem 0 1.2rem;
      font-size: 1.05rem;
      text-transform: capitalize;
      text-shadow: 0 0 6px #ffcb74aa;
    }

    .actions {
      display: flex;
      justify-content: center;
      gap: 1rem;
    }

    @media (max-width: 400px) {
      .contract-row strong {
        min-width: 100px;
        font-size: 0.85rem;
      }
      .contract-row span {
        font-size: 0.85rem;
      }
    }
  </style>
</head>
<body>

  <div class="container">
    <h2>Contract Clients</h2>

    <div class="top-buttons">
      <a href="add-contract.php" class="btn btn-primary">Add New Contract</a>
      <a href="index.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <div class="cards-container">
      <?php foreach ($contracts as $c): ?>
        <div class="contract-card" role="region" aria-label="Contract ID <?= $c['id'] ?>">
          <div class="contract-header">
            Contract #<?= $c['id'] ?> — <?= htmlspecialchars($c['customer_name']) ?>
          </div>
          <div class="contract-row"><strong>Service:</strong> <span><?= htmlspecialchars($c['service_name']) ?></span></div>
          <div class="contract-row"><strong>Start Date:</strong> <span><?= htmlspecialchars($c['start_date']) ?></span></div>
          <div class="contract-row"><strong>End Date:</strong> <span><?= htmlspecialchars($c['end_date']) ?></span></div>
          <div class="contract-row"><strong>Days of Week:</strong> <span><?= htmlspecialchars($c['days_of_week']) ?></span></div>
          <div class="contract-row"><strong>Hours/Visit:</strong> <span><?= htmlspecialchars($c['hours_per_visit']) ?></span></div>
          <div class="contract-row"><strong>Total Visits:</strong> <span><?= htmlspecialchars($c['total_visits']) ?></span></div>
          <div class="contract-row"><strong>Remaining Visits:</strong> <span><?= htmlspecialchars($c['remaining_visits']) ?></span></div>
          <div class="contract-row"><strong>Total Cost:</strong> <span>AED <?= number_format($c['total_cost'], 2) ?></span></div>

          <div class="status"><?= ucfirst($c['status']) ?></div>

          <div class="actions">
            <a href="contract-details.php?id=<?= $c['id'] ?>" class="btn btn-info" aria-label="Details for contract <?= $c['id'] ?>">Details</a>
            <?php if ($c['status'] === 'active'): ?>
              <a href="cancel-contract.php?id=<?= $c['id'] ?>" class="btn btn-danger" onclick="return confirm('Cancel this contract?')" aria-label="Cancel contract <?= $c['id'] ?>">Cancel</a>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

</body>
</html>
