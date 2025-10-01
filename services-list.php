<?php
require 'db.php';

// Fetch all services
$services = $pdo->query("SELECT * FROM services ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Our Services - Cleaning Co.</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>
  body {
    background-color: #1a1a2e;
    color: white;
    margin: 0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  }

  .container {
    max-width: 900px;
    margin: 40px auto;
    padding: 0 15px;
  }

  h1 {
    font-weight: 700;
    margin-bottom: 30px;
    text-align: center;
  }

  .service-card {
    background-color: #0f3460;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    transition: background-color 0.3s ease;
  }

  .service-card:hover {
    background-color: #53354a;
  }

  .service-title {
    font-size: 1.5rem;
    font-weight: 700;
  }

  .service-description {
    margin-top: 10px;
    color: #cfcfcf;
  }

  .service-price {
    margin-top: 15px;
    font-weight: 600;
    font-size: 1.2rem;
    color: #e94560;
  }

  @media (max-width: 576px) {
    .service-card {
      padding: 15px;
    }
    .service-title {
      font-size: 1.2rem;
    }
    .service-price {
      font-size: 1rem;
    }
  }
</style>
</head>
<body>

<div class="container">
  <h1>Our Services</h1>

  <?php if (empty($services)): ?>
    <p>No services available at the moment. Please check back later.</p>
  <?php else: ?>
    <?php foreach ($services as $service): ?>
      <div class="service-card">
        <div class="service-title"><?= htmlspecialchars($service['name']) ?></div>
        <?php if (!empty($service['description'])): ?>
          <div class="service-description"><?= nl2br(htmlspecialchars($service['description'])) ?></div>
        <?php endif; ?>
        <div class="service-price">AED <?= number_format($service['price'], 2) ?></div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

</body>
</html>
