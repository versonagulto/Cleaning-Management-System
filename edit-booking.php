<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: bookings.php');
    exit();
}

$msg = '';
$errors = [];

// Fetch customers, services, staff, and vouchers
$customers = $pdo->query("SELECT id, name FROM customers ORDER BY name")->fetchAll();
$services = $pdo->query("SELECT id, name, price FROM services ORDER BY name")->fetchAll();
$staffList = $pdo->query("SELECT id, name FROM staff ORDER BY name")->fetchAll();
$vouchers = $pdo->query("SELECT * FROM vouchers WHERE active = 1")->fetchAll();

// Fetch booking data
$stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
$stmt->execute([$id]);
$booking = $stmt->fetch();

if (!$booking) {
    echo "Booking not found.";
    exit();
}

// Fetch assigned staff schedules
$stmt = $pdo->prepare("SELECT ss.*, st.name as staff_name FROM staff_schedule ss JOIN staff st ON ss.staff_id = st.id WHERE booking_id = ? ORDER BY schedule_date, start_time");
$stmt->execute([$id]);
$assignedStaff = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = intval($_POST['customer_id'] ?? 0);
    $service_id = intval($_POST['service_id'] ?? 0);
    $location = trim($_POST['location'] ?? '');
    $booking_date = $_POST['booking_date'] ?? '';
    $start_time = $_POST['start_time'] ?? null;
    $end_time = $_POST['end_time'] ?? null;
    $status = $_POST['status'] ?? 'upcoming';
    $voucher_code = trim($_POST['voucher_code'] ?? '');

    $staff_ids = $_POST['staff_id'] ?? [];
    $schedule_dates = $_POST['schedule_date'] ?? [];
    $schedule_start_times = $_POST['schedule_start_time'] ?? [];
    $schedule_end_times = $_POST['schedule_end_time'] ?? [];

    if ($customer_id <= 0) $errors[] = 'Please select a customer.';
    if ($service_id <= 0) $errors[] = 'Please select a service.';
    if (!$booking_date) $errors[] = 'Please select a booking date.';
    if ($start_time && $end_time && strtotime($end_time) <= strtotime($start_time)) {
        $errors[] = 'End time must be after start time.';
    }

    // Validate staff schedules
    foreach ($staff_ids as $index => $staff_id) {
        if (!$staff_id) {
            $errors[] = 'Staff member is required in schedule row ' . ($index + 1);
        }
        if (empty($schedule_dates[$index]) || empty($schedule_start_times[$index]) || empty($schedule_end_times[$index])) {
            $errors[] = 'Complete schedule date and times required in row ' . ($index + 1);
        } elseif (strtotime($schedule_end_times[$index]) <= strtotime($schedule_start_times[$index])) {
            $errors[] = 'Schedule end time must be after start time in row ' . ($index + 1);
        }
    }

    // Validate voucher and get discount amount
    $discount_amount = 0;
    if ($voucher_code) {
        $stmt = $pdo->prepare("SELECT * FROM vouchers WHERE code = ? AND active = 1");
        $stmt->execute([$voucher_code]);
        $voucher = $stmt->fetch();
        if (!$voucher) {
            $errors[] = 'Invalid or inactive voucher code.';
        } else {
            $discount_amount = floatval($voucher['discount_amount']);
        }
    }

    // Get service price
    $serviceStmt = $pdo->prepare("SELECT price FROM services WHERE id = ?");
    $serviceStmt->execute([$service_id]);
    $service = $serviceStmt->fetch();
    $service_price = $service ? floatval($service['price']) : 0;

    // Calculate total hours
    $total_hours = 0;
    if ($start_time && $end_time) {
        $start = new DateTime($start_time);
        $end = new DateTime($end_time);
        $interval = $start->diff($end);
        $hours = $interval->h + ($interval->i / 60);
        $total_hours = max(0, $hours);
    }

    // Count assigned staff
    $staff_count = count($staff_ids);
    if ($staff_count < 1) $staff_count = 1;

    // Calculate final price after discount
    $base_price = $service_price * $total_hours * $staff_count;
    $final_price = max($base_price - $discount_amount, 0);

    if (empty($errors)) {
        // Update booking with final price
        $stmt = $pdo->prepare("UPDATE bookings SET customer_id=?, service_id=?, location=?, booking_date=?, start_time=?, end_time=?, status=?, voucher_code=?, final_price=? WHERE id=?");
        $stmt->execute([$customer_id, $service_id, $location, $booking_date, $start_time, $end_time, $status, $voucher_code, $final_price, $id]);

        // Clear old schedules
        $pdo->prepare("DELETE FROM staff_schedule WHERE booking_id = ?")->execute([$id]);

        // Insert new schedules
        $insertStmt = $pdo->prepare("INSERT INTO staff_schedule (staff_id, booking_id, schedule_date, start_time, end_time) VALUES (?, ?, ?, ?, ?)");
        foreach ($staff_ids as $index => $staff_id) {
            $sd = $schedule_dates[$index];
            $st = $schedule_start_times[$index];
            $et = $schedule_end_times[$index];
            $insertStmt->execute([$staff_id, $id, $sd, $st, $et]);
        }

        $msg = "Booking updated successfully!";
        header("refresh:2;url=edit-booking.php?id=$id");
        exit();
    }
}

// Prepare staff options HTML for JS usage
$staffOptionsHtml = '<option value="">Select Staff</option>';
foreach ($staffList as $st) {
    $staffOptionsHtml .= '<option value="' . $st['id'] . '">' . htmlspecialchars($st['name']) . '</option>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Edit Booking #<?= $id ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>
  body { background: #181a29; color: #fff; padding: 20px; }
  input, select, textarea { background-color: #0f3460; border: none; color: #fff; border-radius: 5px; }
  input:focus, select:focus, textarea:focus { background-color: #53354a; outline: none; }
  label { font-weight: 600; }
  .btn-primary { background-color: #e94560; border: none; }
  .btn-primary:hover { background-color: #d12f48; }
  a.btn-secondary { margin-left: 10px; }
  .remove-row-btn { cursor: pointer; color: #e94560; font-weight: bold; font-size: 20px; }
</style>

<script>
  const staffOptionsHtml = `<?= $staffOptionsHtml ?>`;

  function addScheduleRow() {
      const container = document.getElementById('scheduleContainer');
      const row = document.createElement('div');
      row.classList.add('form-row', 'mb-2');

      row.innerHTML = `
          <div class="col">
              <select name="staff_id[]" class="form-control" required>
                  ${staffOptionsHtml}
              </select>
          </div>
          <div class="col">
              <input type="date" name="schedule_date[]" class="form-control" required>
          </div>
          <div class="col">
              <input type="time" name="schedule_start_time[]" class="form-control" required>
          </div>
          <div class="col">
              <input type="time" name="schedule_end_time[]" class="form-control" required>
          </div>
          <div class="col-auto align-self-center">
              <span class="remove-row-btn" onclick="this.closest('.form-row').remove()">&#x2716;</span>
          </div>
      `;
      container.appendChild(row);
  }

  // Optional: Add JS to dynamically update estimated price here, similar to add-booking.php
</script>
</head>
<body>

<h2>Edit Booking #<?= $id ?></h2>

<?php if ($msg): ?>
  <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <ul>
      <?php foreach ($errors as $e): ?>
        <li><?= htmlspecialchars($e) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form method="POST" action="edit-booking.php?id=<?= $id ?>" class="w-75">
  <div class="form-group">
    <label for="customer_id">Customer *</label>
    <select name="customer_id" id="customer_id" class="form-control" required>
      <option value="">Select customer</option>
      <?php foreach ($customers as $c): ?>
        <option value="<?= $c['id'] ?>" <?= ($booking['customer_id'] == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="form-group">
    <label for="service_id">Service *</label>
    <select name="service_id" id="service_id" class="form-control" required>
      <option value="">Select service</option>
      <?php foreach ($services as $s): ?>
        <option value="<?= $s['id'] ?>" <?= ($booking['service_id'] == $s['id']) ? 'selected' : '' ?>>
          <?= htmlspecialchars($s['name']) ?> (AED <?= number_format($s['price'], 2) ?>)
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="form-group">
    <label for="voucher_code">Voucher Code</label>
    <select name="voucher_code" id="voucher_code" class="form-control">
      <option value="">No Voucher</option>
      <?php foreach ($vouchers as $v): ?>
        <option value="<?= htmlspecialchars($v['code']) ?>" <?= ($booking['voucher_code'] === $v['code']) ? 'selected' : '' ?>>
          <?= htmlspecialchars($v['code']) ?> (AED <?= number_format($v['discount_amount'], 2) ?>)
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="form-group">
    <label for="location">Location</label>
    <textarea name="location" id="location" rows="2" class="form-control"><?= htmlspecialchars($booking['location']) ?></textarea>
  </div>

  <div class="form-row">
    <div class="form-group col">
      <label for="booking_date">Booking Date *</label>
      <input type="date" name="booking_date" id="booking_date" class="form-control" required value="<?= htmlspecialchars($booking['booking_date']) ?>">
    </div>

    <div class="form-group col">
      <label for="start_time">Start Time</label>
      <input type="time" name="start_time" id="start_time" class="form-control" value="<?= htmlspecialchars($booking['start_time']) ?>">
    </div>

    <div class="form-group col">
      <label for="end_time">End Time</label>
      <input type="time" name="end_time" id="end_time" class="form-control" value="<?= htmlspecialchars($booking['end_time']) ?>">
    </div>

    <div class="form-group col">
      <label for="status">Status *</label>
      <select name="status" id="status" class="form-control" required>
        <?php
        $statuses = ['upcoming', 'ongoing', 'completed', 'cancelled'];
        foreach ($statuses as $st):
        ?>
          <option value="<?= $st ?>" <?= ($booking['status'] === $st) ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <hr />
  <h4>Assign Staff Schedule</h4>
  <div id="scheduleContainer">
    <?php if (count($assignedStaff) === 0): ?>
      <div class="form-row mb-2">
        <div class="col">
          <select name="staff_id[]" class="form-control" required>
            <?= $staffOptionsHtml ?>
          </select>
        </div>
        <div class="col">
          <input type="date" name="schedule_date[]" class="form-control" required>
        </div>
        <div class="col">
          <input type="time" name="schedule_start_time[]" class="form-control" required>
        </div>
        <div class="col">
          <input type="time" name="schedule_end_time[]" class="form-control" required>
        </div>
        <div class="col-auto align-self-center">
          <span class="remove-row-btn" onclick="this.closest('.form-row').remove()">&#x2716;</span>
        </div>
      </div>
    <?php else: ?>
      <?php foreach ($assignedStaff as $row): ?>
        <div class="form-row mb-2">
          <div class="col">
            <select name="staff_id[]" class="form-control" required>
              <?= str_replace(
                    'value="' . $row['staff_id'] . '"',
                    'value="' . $row['staff_id'] . '" selected',
                    $staffOptionsHtml
                ); ?>
            </select>
          </div>
          <div class="col">
            <input type="date" name="schedule_date[]" class="form-control" required value="<?= htmlspecialchars($row['schedule_date']) ?>">
          </div>
          <div class="col">
            <input type="time" name="schedule_start_time[]" class="form-control" required value="<?= htmlspecialchars($row['start_time']) ?>">
          </div>
          <div class="col">
            <input type="time" name="schedule_end_time[]" class="form-control" required value="<?= htmlspecialchars($row['end_time']) ?>">
          </div>
          <div class="col-auto align-self-center">
            <span class="remove-row-btn" onclick="this.closest('.form-row').remove()">&#x2716;</span>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <button type="button" class="btn btn-secondary mb-3" onclick="addScheduleRow()">+ Add Staff Schedule</button>

  <br />

  <button type="submit" class="btn btn-primary">Update Booking</button>
  <a href="bookings.php" class="btn btn-secondary">Cancel</a>
  <a href="index.php" class="btn btn-success">Back to Dashboard</a>
</form>

</body>
</html>
