<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);

    if ($action === 'add') {
        $stmt = $pdo->prepare("INSERT INTO services (name, description, price) VALUES (?, ?, ?)");
        $stmt->execute([$name, $description, $price]);
        header("Location: services.php?msg=" . urlencode("Service added successfully!"));
        exit();
    } elseif ($action === 'edit' && $id > 0) {
        $stmt = $pdo->prepare("UPDATE services SET name = ?, description = ?, price = ? WHERE id = ?");
        $stmt->execute([$name, $description, $price, $id]);
        header("Location: services.php?msg=" . urlencode("Service updated."));
        exit();
    }
}

if ($action === 'delete' && $id > 0) {
    $pdo->prepare("DELETE FROM services WHERE id = ?")->execute([$id]);
    header("Location: services.php?msg=" . urlencode("Service deleted."));
    exit();
}

$services = $pdo->query("SELECT * FROM services ORDER BY name ASC")->fetchAll();
$msg = $_GET['msg'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Services - CRM</title>
  <link rel="icon" type="image/png" href="assets/logo.png" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      background-color: #1a1a2e;
      color: #eee;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      min-height: 100vh;
      margin: 0;
      padding: 2rem 3rem;
      font-size: 1rem;
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
    }

    /* Header with back button */
    .header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 2rem;
    }
    .header h2 {
      font-weight: 700;
      color: #e94560;
      letter-spacing: 1.3px;
      margin: 0;
      font-size: 2rem;
    }
    .btn-back {
      background-color: #53354a;
      color: white;
      font-weight: 600;
      padding: 0.5rem 1.25rem;
      border-radius: 8px;
      border: none;
      box-shadow: 0 4px 12px rgba(83, 53, 74, 0.6);
      transition: background-color 0.3s ease, box-shadow 0.3s ease;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
    }
    .btn-back:hover, .btn-back:focus {
      background-color: #7a5278;
      box-shadow: 0 6px 18px rgba(122, 82, 120, 0.8);
      outline: none;
      text-decoration: none;
      color: white;
    }
    .btn-back svg {
      width: 16px;
      height: 16px;
      fill: white;
    }

    /* Alert message */
    .alert {
      background-color: #2e2e3d;
      border: 1px solid #e94560;
      color: #e94560;
      font-weight: 600;
      border-radius: 6px;
      padding: 0.75rem 1.25rem;
      margin-bottom: 1.5rem;
      box-shadow: 0 0 8px rgba(233, 69, 96, 0.6);
      user-select: none;
    }

    /* Buttons */
    .btn-primary {
      background-color: #e94560;
      border: none;
      font-weight: 600;
      padding: 0.55rem 1.3rem;
      transition: background-color 0.3s ease, box-shadow 0.3s ease;
      border-radius: 6px;
      box-shadow: 0 3px 8px rgba(233, 69, 96, 0.4);
      user-select: none;
    }
    .btn-primary:hover, .btn-primary:focus {
      background-color: #d12f48;
      box-shadow: 0 5px 14px rgba(209, 47, 72, 0.7);
      outline: none;
    }
    .btn-secondary {
      background-color: #53354a;
      border: none;
      color: #fff;
      font-weight: 600;
      padding: 0.5rem 1.3rem;
      border-radius: 6px;
      transition: background-color 0.3s ease, box-shadow 0.3s ease;
      box-shadow: 0 2px 6px rgba(83, 53, 74, 0.5);
      user-select: none;
    }
    .btn-secondary:hover, .btn-secondary:focus {
      background-color: #7a5278;
      box-shadow: 0 4px 10px rgba(122, 82, 120, 0.7);
      outline: none;
    }
    .btn-info {
      background-color: #357edd;
      border: none;
      padding: 0.4rem 0.9rem;
      font-size: 0.85rem;
      border-radius: 5px;
      box-shadow: 0 1px 4px rgba(53, 126, 221, 0.6);
      transition: background-color 0.3s ease, box-shadow 0.3s ease;
      user-select: none;
    }
    .btn-info:hover, .btn-info:focus {
      background-color: #245dbb;
      box-shadow: 0 3px 8px rgba(36, 93, 187, 0.8);
      outline: none;
    }
    .btn-danger {
      background-color: #d9534f;
      border: none;
      padding: 0.4rem 0.9rem;
      font-size: 0.85rem;
      border-radius: 5px;
      box-shadow: 0 1px 4px rgba(217, 83, 79, 0.6);
      transition: background-color 0.3s ease, box-shadow 0.3s ease;
      user-select: none;
    }
    .btn-danger:hover, .btn-danger:focus {
      background-color: #b52b26;
      box-shadow: 0 3px 8px rgba(181, 43, 38, 0.8);
      outline: none;
    }

    /* Form */
    form {
      max-width: 600px;
      background-color: #16213e;
      padding: 1.5rem 2rem;
      border-radius: 12px;
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.7);
      margin-bottom: 3rem;
      user-select: none;
    }
    form .form-group {
      margin-bottom: 1.25rem;
    }
    form label {
      font-weight: 600;
      font-size: 1.1rem;
      margin-bottom: 0.4rem;
      display: inline-block;
      color: #e94560;
      letter-spacing: 0.8px;
    }
    form input[type="text"],
    form input[type="number"],
    form textarea {
      background-color: #0f3460;
      border: none;
      color: #eee;
      font-size: 1rem;
      padding: 0.55rem 0.85rem;
      border-radius: 6px;
      transition: background-color 0.3s ease;
      width: 100%;
      resize: vertical;
      box-shadow: inset 0 0 6px rgba(0,0,0,0.3);
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    form input[type="text"]:focus,
    form input[type="number"]:focus,
    form textarea:focus {
      background-color: #53354a;
      outline: none;
      box-shadow: 0 0 8px #e94560;
      color: #fff;
    }
    form button,
    form a.btn {
      margin-right: 1rem;
      min-width: 110px;
    }

    /* Table */
    table {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0 12px;
      background: transparent;
      user-select: none;
    }
    thead tr {
      background-color: #53354a;
      color: #f8cdda;
      font-weight: 700;
      font-size: 1rem;
      border-radius: 10px;
      box-shadow: 0 4px 12px rgba(83, 53, 74, 0.9);
    }
    thead tr th {
      padding: 12px 18px;
      text-align: left;
      border: none;
    }
    tbody tr {
      background-color: #16213e;
      border-radius: 10px;
      box-shadow: 0 6px 14px rgba(0, 0, 0, 0.5);
      transition: background-color 0.3s ease, box-shadow 0.3s ease;
      cursor: default;
    }
    tbody tr:hover {
      background-color: #1f2a60;
      box-shadow: 0 8px 18px rgba(233, 69, 96, 0.6);
    }
    tbody tr td {
      padding: 12px 18px;
      border: none;
      vertical-align: middle;
      color: #ddd;
    }
    tbody tr td:last-child {
      white-space: nowrap;
    }

    /* Responsive */
    @media (max-width: 767.98px) {
      body {
        padding: 1rem;
      }
      form {
        max-width: 100%;
        padding: 1rem 1rem;
      }
      table, thead, tbody, th, td, tr {
        display: block;
      }
      thead tr {
        display: none;
      }
      tbody tr {
        margin-bottom: 1.5rem;
        background-color: #16213e;
        border-radius: 10px;
        box-shadow: 0 6px 14px rgba(0, 0, 0, 0.5);
        padding: 1rem;
      }
      tbody tr:hover {
        background-color: #1f2a60;
        box-shadow: 0 8px 18px rgba(233, 69, 96, 0.6);
      }
      tbody tr td {
        padding: 0.5rem 0;
        border: none;
        text-align: right;
        position: relative;
        padding-left: 45%;
        color: #ddd;
      }
      tbody tr td::before {
        content: attr(data-label);
        position: absolute;
        left: 1rem;
        top: 50%;
        transform: translateY(-50%);
        font-weight: 700;
        color: #e94560;
        text-transform: uppercase;
        font-size: 0.85rem;
      }
      tbody tr td:last-child {
        white-space: normal;
      }
    }

    /* Print styles */
    @media print {
      body {
        background: white !important;
        color: black !important;
        margin: 0;
        padding: 1rem 2rem;
        font-size: 12pt;
        font-family: Arial, sans-serif;
      }
      .btn,
      .alert,
      form,
      a[href]:after {
        display: none !important;
      }
      table {
        width: 100% !important;
        border-collapse: collapse !important;
        color: black !important;
        background: none !important;
      }
      thead th {
        background-color: #eee !important;
        color: black !important;
        border: 1px solid #333 !important;
      }
      tbody td {
        border: 1px solid #333 !important;
        color: black !important;
      }
    }
  </style>
</head>
<body>

<main role="main" aria-label="Services Management">

  <div class="header">
    <a href="index.php" class="btn-back" aria-label="Back to Dashboard">
      <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
      Back to Dashboard
    </a>
    <h2>Services</h2>
  </div>

  <?php if ($msg): ?>
    <div class="alert" role="alert" aria-live="polite"><?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>

  <?php if ($action === 'add' || ($action === 'edit' && $id > 0)):
    if ($action === 'edit') {
        $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
        $stmt->execute([$id]);
        $service = $stmt->fetch();
        if (!$service) {
            echo "<p>Service not found.</p>";
            exit();
        }
    } else {
        $service = ['name'=>'', 'description'=>'', 'price'=>''];
    }
  ?>
    <form method="POST" action="services.php?action=<?= htmlspecialchars($action) ?><?= $id ? "&id=$id" : '' ?>" aria-label="<?= $action === 'edit' ? 'Edit Service Form' : 'Add Service Form' ?>">
      <div class="form-group">
        <label for="name">Service Name <span aria-hidden="true" style="color:#e94560;">*</span></label>
        <input type="text" id="name" name="name" required class="form-control" value="<?= htmlspecialchars($service['name']) ?>" placeholder="Enter service name" />
      </div>
      <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="4" class="form-control" placeholder="Optional description"><?= htmlspecialchars($service['description']) ?></textarea>
      </div>
      <div class="form-group">
        <label for="price">Price (AED) <span aria-hidden="true" style="color:#e94560;">*</span></label>
        <input type="number" id="price" step="0.01" min="0" name="price" required class="form-control" value="<?= htmlspecialchars($service['price']) ?>" placeholder="0.00" />
      </div>
      <button type="submit" class="btn btn-primary" aria-label="<?= $action === 'edit' ? 'Update Service' : 'Add Service' ?>">
        <?= $action === 'edit' ? 'Update' : 'Add' ?> Service
      </button>
      <a href="services.php" class="btn btn-secondary" role="button">Cancel</a>
    </form>

  <?php else: ?>
    <div class="d-flex flex-wrap align-items-center mb-3" style="gap: 1rem;">
      <a href="services.php?action=add" class="btn btn-primary" aria-label="Add New Service">Add New Service</a>
      <button onclick="window.print()" class="btn btn-secondary" aria-label="Print Services List">Print</button>
    </div>

    <?php if (empty($services)): ?>
      <p>No services found.</p>
    <?php else: ?>
      <table class="table" role="table" aria-label="Services List">
        <thead>
          <tr>
            <th scope="col" style="width:5%;">#</th>
            <th scope="col" style="width:25%;">Name</th>
            <th scope="col" style="width:45%;">Description</th>
            <th scope="col" style="width:15%;">Price (AED)</th>
            <th scope="col" style="width:10%;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($services as $s): ?>
            <tr>
              <td data-label="ID"><?= htmlspecialchars($s['id']) ?></td>
              <td data-label="Name"><?= htmlspecialchars($s['name']) ?></td>
              <td data-label="Description"><?= nl2br(htmlspecialchars($s['description'])) ?></td>
              <td data-label="Price">AED <?= number_format($s['price'], 2) ?></td>
              <td data-label="Actions">
                <a href="services.php?action=edit&id=<?= $s['id'] ?>" class="btn btn-info btn-sm" aria-label="Edit Service <?= htmlspecialchars($s['name']) ?>">Edit</a>
                <a href="services.php?action=delete&id=<?= $s['id'] ?>" class="btn btn-danger btn-sm" aria-label="Delete Service <?= htmlspecialchars($s['name']) ?>" onclick="return confirm('Delete this service?');">Delete</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  <?php endif; ?>
</main>

</body>
</html>
