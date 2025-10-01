<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$action = $_GET['action'] ?? 'add'; // add or edit
$id = intval($_GET['id'] ?? 0);
$msg = '';

if ($action === 'edit' && $id <= 0) {
    die("Invalid booking ID");
}

// Fetch customers, services, staff for dropdowns
$customers = $pdo->query("SELECT id, name FROM customers ORDER BY name ASC")->fetchAll();
$services = $pdo->query("SELECT id, name FROM services ORDER BY name ASC")->fetchAll();
$staffList = $pdo->query("SELECT id, name FROM staff ORDER BY name ASC")->fetchAll();

if ($action === 'edit') {
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
    $stmt->execute([$id]);
    $booking = $stmt->fetch();
    if (!$booking) {
        die("Booking not found");
    }
    // Fetch assigned staff IDs
    $assignedStaffStmt = $pdo->prepare("SELECT staff_id FROM staff_schedule WHERE booking_id = ?");
    $assignedStaffStmt->execute([$id]);
    $assignedStaff = $assignedStaffStmt->fetchAll(PDO::FETCH_COLUMN);
} else {
    // Default values for add
    $booking = [
        'customer_id' => '',
        'service_id' => '',
        'booking_date' => date('Y-m-d'),
        'start_time' => '',
        'end_time' => '',
        'location' => '',
        'status' => 'upcoming',
        'is_paid' => 0,
    ];
    $assignedStaff = [];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = intval($_POST['customer_id'] ?? 0);
    $service_id = intval($_POST['service_id'] ?? 0);
    $booking_date = $_POST['booking_date'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $status = $_POST['status'] ?? 'upcoming';
    $is_paid = isset($_POST['is_paid']) ? 1 : 0;
    $staff_ids = $_POST['staff_ids'] ?? [];
    if (!is_array($staff_ids)) $staff_ids = [];

    if ($customer_id && $service_id && $booking_date && $start_time && $end_time) {
        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO bookings (customer_id, service_id, booking_date, start_time, end_time, location, status, is_paid) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$customer_id, $service_id, $booking_date, $start_time, $end_time, $location, $status, $is_paid]);
            $newId = $pdo->lastInsertId();

            // Insert staff assignments
            $stmtStaff = $pdo->prepare("INSERT INTO staff_schedule (booking_id, staff_id) VALUES (?, ?)");
            foreach ($staff_ids as $stId) {
                $stmtStaff->execute([$newId, intval($stId)]);
            }

            header('Location: bookings.php?msg=' . urlencode('Booking added successfully.'));
            exit();
        } else {
            $stmt = $pdo->prepare("UPDATE bookings SET customer_id=?, service_id=?, booking_date=?, start_time=?, end_time=?, location=?, status=?, is_paid=? WHERE id=?");
            $stmt->execute([$customer_id, $service_id, $booking_date, $start_time, $end_time, $location, $status, $is_paid, $id]);

            // Update staff assignments
            $pdo->prepare("DELETE FROM staff_schedule WHERE booking_id = ?")->execute([$id]);
            $stmtStaff = $pdo->prepare("INSERT INTO staff_schedule (booking_id, staff_id) VALUES (?, ?)");
            foreach ($staff_ids as $stId) {
                $stmtStaff->execute([$id, intval($stId)]);
            }

            header('Location: bookings.php?msg=' . urlencode('Booking updated successfully.'));
            exit();
        }
    } else {
        $msg = "Please fill in all required fields.";
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?= ucfirst($action) ?> Booking - Al Thabitah Cleaning Management.</title>
<link rel="icon" type="image/png" href="assets/1.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>
  body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    padding: 20px;
    max-width: 600px;
    margin: auto;
  }
  label {
    font-weight: 600;
  }
</style>
</head>
<body>
  <h2><?= ucfirst($action) ?> Booking</h2>

  <?php if ($msg): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>

  <form method="POST">
    <div class="mb-3">
      <label for="customer_id" class="form-label">Customer *</label>
      <select name="customer_id" id="customer_id" class="form-select" required>
        <option value="">Select Customer</option>
        <?php foreach ($customers as $c): ?>
          <option value="<?= $c['id'] ?>" <?= ($booking['customer_id'] == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="mb-3">
      <label for="service_id" class="form-label">Service *</label>
      <select name="service_id" id="service_id" class="form-select" required>
        <option value="">Select Service</option>
        <?php foreach ($services as $s): ?>
          <option value="<?= $s['id'] ?>" <?= ($booking['service_id'] == $s['id']) ? 'selected' : '' ?>><?= htmlspecialchars($s['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="mb-3">
      <label for="booking_date" class="form-label">Booking Date *</label>
      <input type="date" name="booking_date" id="booking_date" class="form-control" required value="<?= htmlspecialchars($booking['booking_date']) ?>" />
    </div>

    <div class="mb-3">
      <label for="start_time" class="form-label">Start Time *</label>
      <input type="time" name="start_time" id="start_time" class="form-control" required value="<?= htmlspecialchars($booking['start_time']) ?>" />
    </div>

    <div class="mb-3">
      <label for="end_time" class="form-label">End Time *</label>
      <input type="time" name="end_time" id="end_time" class="form-control" required value="<?= htmlspecialchars($booking['end_time']) ?>" />
    </div>

    <div class="mb-3">
      <label for="location" class="form-label">Location</label>
      <textarea name="location" id="location" class="form-control" rows="2"><?= htmlspecialchars($booking['location']) ?></textarea>
    </div>

    <div class="mb-3">
      <label for="status" class="form-label">Status *</label>
      <select name="status" id="status" class="form-select" required>
        <?php
        $statuses = ['upcoming', 'ongoing', 'completed', 'cancelled'];
        foreach ($statuses as $st):
        ?>
          <option value="<?= $st ?>" <?= ($booking['status'] == $st) ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="mb-3 form-check">
      <input type="checkbox" name="is_paid" id="is_paid" class="form-check-input" value="1" <?= $booking['is_paid'] ? 'checked' : '' ?>>
      <label for="is_paid" class="form-check-label">Paid</label>
    </div>

    <div class="mb-3">
      <label for="staff_ids" class="form-label">Assign Staff</label>
      <select name="staff_ids[]" id="staff_ids" class="form-select" multiple size="5">
        <?php foreach ($staffList as $stf): ?>
          <option value="<?= $stf['id'] ?>" <?= in_array($stf['id'], $assignedStaff) ? 'selected' : '' ?>>
            <?= htmlspecialchars($stf['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <small class="form-text text-muted">Hold Ctrl (Cmd on Mac) to select multiple staff.</small>
    </div>

    <button type="submit" class="btn btn-primary"><?= ucfirst($action) ?> Booking</button>
    <a href="bookings.php" class="btn btn-secondary">Cancel</a>
  </form>
</body>
</html>
