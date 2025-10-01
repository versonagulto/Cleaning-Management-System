<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$msg = '';
$errors = [];

// Fetch customers, services, staff, and vouchers
$customers = $pdo->query("SELECT id, name FROM customers ORDER BY name")->fetchAll();
$services = $pdo->query("SELECT id, name, price FROM services ORDER BY name")->fetchAll();
$staffList = $pdo->query("SELECT id, name FROM staff ORDER BY name")->fetchAll();
$vouchers = $pdo->query("SELECT * FROM vouchers WHERE active = 1")->fetchAll();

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

    $materials_cost = floatval($_POST['materials_cost'] ?? 0); // NEW: materials cost

    if ($customer_id <= 0) $errors[] = 'Please select a customer.';
    if ($service_id <= 0) $errors[] = 'Please select a service.';
    if (!$booking_date) $errors[] = 'Please select a booking date.';
    if ($start_time && $end_time && strtotime($end_time) <= strtotime($start_time)) {
        $errors[] = 'End time must be after start time.';
    }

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

    // Validate voucher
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

    // Calculate final price after discount and add materials cost
    $base_price = $service_price * $total_hours * $staff_count;
    $final_price = max($base_price - $discount_amount + $materials_cost, 0); // UPDATED

    if (empty($errors)) {
        // Insert booking with final_price
        $stmt = $pdo->prepare("INSERT INTO bookings (customer_id, service_id, location, booking_date, start_time, end_time, status, voucher_code, final_price) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$customer_id, $service_id, $location, $booking_date, $start_time, $end_time, $status, $voucher_code, $final_price]);
        $booking_id = $pdo->lastInsertId();

        // Insert staff schedule
        $insertStmt = $pdo->prepare("INSERT INTO staff_schedule (staff_id, booking_id, schedule_date, start_time, end_time) VALUES (?, ?, ?, ?, ?)");
        foreach ($staff_ids as $index => $staff_id) {
            $sd = $schedule_dates[$index];
            $st = $schedule_start_times[$index];
            $et = $schedule_end_times[$index];
            $insertStmt->execute([$staff_id, $booking_id, $sd, $st, $et]);
        }

        $msg = "Booking created successfully!";
        header("Location: bookings.php?msg=" . urlencode($msg));
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Add Booking</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<!-- jQuery & Select2 JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
  body {
    background: #f1c095;
    color: #30232d;
    padding: 30px 20px;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  }

  h2 {
    text-align: center;
    color: #d55053;
    font-weight: 700;
    margin-bottom: 30px;
    letter-spacing: 1.2px;
  }

  #formContainer {
    display: flex;
    gap: 30px;
    max-width: 950px;
    margin: 0 auto 40px;
    flex-wrap: wrap;
  }

  #summaryBox {
    flex: 1;
    background: #30232d;
    border-radius: 10px;
    padding: 25px;
    min-width: 280px;
    color: #fae9d7;
  }
  #summaryBox h4 {
    margin-bottom: 20px;
    color: #d55053;
    font-weight: 700;
  }
  #summaryBox p {
    margin: 8px 0;
    font-weight: 600;
  }
  #summaryBox hr {
    border-color: #d55053;
    margin: 15px 0;
  }
  #summaryBox span {
    float: right;
    font-weight: 700;
  }

  form.w-75 {
    flex: 2;
    max-width: 650px;
    background: #ffffff;
    padding: 30px 35px;
    border-radius: 15px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.15);
    color: #30232d;
  }

  label {
    font-weight: 600;
    color: #30232d;
    margin-bottom: 6px;
    display: block;
  }

  input, select, textarea {
    background-color: #fae9d7;
    border: 1.5px solid #f1c095;
    border-radius: 8px;
    color: #30232d;
    padding: 10px 14px;
    font-size: 1rem;
    width: 100%;
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
  }

  input:focus, select:focus, textarea:focus {
    background-color: #fff4e6;
    border-color: #d55053;
    outline: none;
    box-shadow: 0 0 8px #d55053aa;
  }

  textarea {
    resize: vertical;
    min-height: 70px;
  }

  .btn-primary {
    background-color: #d55053;
    color: #fff;
    font-weight: 700;
    padding: 12px 28px;
    border-radius: 30px;
    border: none;
    box-shadow: 0 5px 12px #d55053aa;
    transition: background-color 0.3s ease;
  }
  .btn-primary:hover, .btn-primary:focus {
    background-color: #b03f45;
    color: #fff;
    box-shadow: 0 7px 18px #b03f45cc;
  }

  .btn-secondary {
    background-color: transparent;
    border: 2px solid #d55053;
    color: #d55053;
    font-weight: 600;
    padding: 10px 28px;
    border-radius: 30px;
    margin-right: 10px;
    transition: background-color 0.3s ease, color 0.3s ease;
  }
  .btn-secondary:hover, .btn-secondary:focus {
    background-color: #d55053;
    color: #fff;
    border-color: #b03f45;
  }

  .btn-success {
    background-color: #29a745;
    border-radius: 30px;
    padding: 10px 28px;
    font-weight: 700;
    box-shadow: 0 4px 10px #29a745aa;
    border: none;
    color: #fff;
    transition: background-color 0.3s ease;
  }
  .btn-success:hover, .btn-success:focus {
    background-color: #218838;
    box-shadow: 0 6px 15px #218838cc;
  }

  .remove-row-btn {
    cursor: pointer;
    color: #d55053;
    font-size: 22px;
    font-weight: 700;
    user-select: none;
    transition: color 0.3s ease;
  }
  .remove-row-btn:hover {
    color: #b03f45;
  }

  .form-row.mb-2 {
    align-items: center;
    gap: 10px;
  }

  #estimatedPrice {
    font-weight: 700;
    font-size: 1.2rem;
    color: #d55053;
    margin-bottom: 20px;
    text-align: center;
  }

  #voucherInfo small {
    font-weight: 600;
    color: #29a745;
  }

  .alert-danger {
    max-width: 800px;
    margin: 15px auto 30px;
    border-radius: 10px;
    background-color: #d55053;
    color: #fff;
    box-shadow: 0 4px 10px #b03f45cc;
  }

  /* Responsive */
  @media (max-width: 768px) {
    #formContainer {
      flex-direction: column;
      max-width: 100%;
      margin-bottom: 20px;
    }
    form.w-75 {
      max-width: 100%;
      padding: 20px 20px;
    }
    .form-row.mb-2 {
      flex-direction: column;
      align-items: stretch;
    }
    .form-row.mb-2 > div,
    .form-row.mb-2 > .col-auto {
      width: 100% !important;
      margin-bottom: 10px;
    }
    .btn-secondary {
      margin-right: 0;
      margin-bottom: 10px;
    }
  }
</style>
</head>
<body>

<h2>Add New Booking</h2>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <ul>
      <?php foreach ($errors as $e): ?>
        <li><?= htmlspecialchars($e) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div id="formContainer">

  <div id="summaryBox">
    <h4>Booking Summary</h4>
    <p>Client: <span id="summaryClient">-</span></p>
    <p>Service: <span id="summaryService">-</span></p>
    <p>Location: <span id="summaryLocation">-</span></p>
    <p>Materials: AED <span id="summaryMaterials">0.00</span></p>
    <hr />
    <p>Subtotal: AED <span id="summarySubtotal">0.00</span></p>
    <p>Discount: AED <span id="summaryDiscount">0.00</span></p>
    <p><strong>Total: AED <span id="summaryTotal">0.00</span></strong></p>
  </div>

  <form method="POST" class="w-75">

    <!-- Customer -->
    <div class="form-group">
      <label for="customer_id">Customer *</label>
      <select name="customer_id" id="customer_id" class="form-control" required onchange="updateEstimatedPrice()">
        <option value="">Select customer</option>
        <?php foreach ($customers as $c): ?>
          <option value="<?= $c['id'] ?>" <?= (isset($_POST['customer_id']) && $_POST['customer_id'] == $c['id']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- Service -->
    <div class="form-group">
      <label for="service_id">Service *</label>
      <select name="service_id" id="service_id" class="form-control" required onchange="updateEstimatedPrice()">
        <option value="">Select service</option>
        <?php foreach ($services as $s): ?>
          <option value="<?= $s['id'] ?>" data-price="<?= $s['price'] ?>" <?= (isset($_POST['service_id']) && $_POST['service_id'] == $s['id']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($s['name']) ?> (AED <?= number_format($s['price'], 2) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- Materials Cost -->
    <div class="form-group">
      <label for="materials_cost">Materials Cost (AED)</label>
      <input type="number" min="0" step="0.01" name="materials_cost" id="materials_cost" class="form-control" value="<?= htmlspecialchars($_POST['materials_cost'] ?? '0') ?>" onchange="updateEstimatedPrice()">
    </div>

    <!-- Voucher -->
    <div class="form-group">
      <label for="voucher_code">Voucher Code</label>
      <select name="voucher_code" id="voucher_code" class="form-control" onchange="updateEstimatedPrice()">
        <option value="" data-amount="0">No Voucher</option>
        <?php foreach ($vouchers as $v): ?>
          <option value="<?= htmlspecialchars($v['code']) ?>" data-amount="<?= $v['discount_amount'] ?>" <?= (isset($_POST['voucher_code']) && $_POST['voucher_code'] == $v['code']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($v['code']) ?> (AED <?= number_format($v['discount_amount'], 2) ?>)
          </option>
        <?php endforeach; ?>
      </select>
      <div id="voucherInfo" style="margin-top: 5px;"></div>
    </div>

    <div id="estimatedPrice"></div>

    <!-- Location -->
    <div class="form-group">
      <label for="location">Location</label>
      <textarea name="location" id="location" rows="2" class="form-control" onchange="updateEstimatedPrice()"><?= htmlspecialchars($_POST['location'] ?? '') ?></textarea>
    </div>

    <!-- Date & Time -->
    <div class="form-row">
      <div class="form-group col">
        <label for="booking_date">Booking Date *</label>
        <input type="date" name="booking_date" id="booking_date" class="form-control" required value="<?= htmlspecialchars($_POST['booking_date'] ?? '') ?>">
      </div>
      <div class="form-group col">
        <label for="start_time">Start Time</label>
        <input type="time" name="start_time" id="start_time" class="form-control" value="<?= htmlspecialchars($_POST['start_time'] ?? '') ?>" onchange="updateEstimatedPrice()">
      </div>
      <div class="form-group col">
        <label for="end_time">End Time</label>
        <input type="time" name="end_time" id="end_time" class="form-control" value="<?= htmlspecialchars($_POST['end_time'] ?? '') ?>" onchange="updateEstimatedPrice()">
      </div>
      <div class="form-group col">
        <label for="status">Status *</label>
        <select name="status" id="status" class="form-control" required>
          <?php $statuses = ['upcoming','ongoing','completed','cancelled']; foreach($statuses as $st): ?>
          <option value="<?= $st ?>" <?= (isset($_POST['status']) && $_POST['status'] === $st) ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <hr>
    <h4>Assign Staff Schedule</h4>
    <div id="scheduleContainer">
      <div class="form-row mb-2">
        <div class="col">
          <select name="staff_id[]" class="form-control" required onchange="updateEstimatedPrice()">
            <option value="">Select Staff</option>
            <?php foreach ($staffList as $st): ?>
            <option value="<?= $st['id'] ?>"><?= htmlspecialchars($st['name']) ?></option>
            <?php endforeach; ?>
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
    </div>

    <button type="button" class="btn btn-secondary mb-3" onclick="addScheduleRow()">+ Add Staff Schedule</button><br>
    <button type="submit" class="btn btn-primary">Add Booking</button>
    <a href="bookings.php" class="btn btn-secondary">Cancel</a>
    <a href="index.php" class="btn btn-success">Back to Dashboard</a>
  </form>
</div>

<script>
function addScheduleRow() {
    const container = document.getElementById('scheduleContainer');
    const row = document.createElement('div');
    row.classList.add('form-row','mb-2');
    row.innerHTML = `
        <div class="col">
            <select name="staff_id[]" class="form-control" required onchange="updateEstimatedPrice()">
                <option value="">Select Staff</option>
                <?php foreach ($staffList as $st): ?>
                <option value="<?= $st['id'] ?>"><?= htmlspecialchars($st['name']) ?></option>
                <?php endforeach; ?>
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

function updateEstimatedPrice() {
    var customerSelect = document.getElementById('customer_id');
    var serviceSelect = document.getElementById('service_id');
    var voucherSelect = document.getElementById('voucher_code');
    var startTimeInput = document.getElementById('start_time');
    var endTimeInput = document.getElementById('end_time');
    var scheduleContainer = document.getElementById('scheduleContainer');
    var locationInput = document.getElementById('location');
    var materialsInput = document.getElementById('materials_cost');

    var summaryClient = document.getElementById('summaryClient');
    var summaryService = document.getElementById('summaryService');
    var summaryLocation = document.getElementById('summaryLocation');
    var summaryMaterials = document.getElementById('summaryMaterials');
    var summarySubtotal = document.getElementById('summarySubtotal');
    var summaryDiscount = document.getElementById('summaryDiscount');
    var summaryTotal = document.getElementById('summaryTotal');

    var serviceOption = serviceSelect.options[serviceSelect.selectedIndex];
    var voucherOption = voucherSelect.options[voucherSelect.selectedIndex];

    var servicePrice = parseFloat(serviceOption.getAttribute('data-price') || 0);
    var discountAmount = parseFloat(voucherOption.getAttribute('data-amount') || 0);

    var startTime = startTimeInput.value;
    var endTime = endTimeInput.value;

    var totalHours = 0;
    if(startTime && endTime){
        var start = new Date("1970-01-01T"+startTime+"Z");
        var end = new Date("1970-01-01T"+endTime+"Z");
        var diff = (end-start)/(1000*60*60);
        totalHours = diff>0 ? diff : 0;
    }

    var staffCount = scheduleContainer.querySelectorAll('select[name="staff_id[]"]').length;
    if(staffCount<1) staffCount =1;

    var materialsCost = parseFloat(materialsInput.value) || 0;
    var basePrice = servicePrice * totalHours * staffCount;
    var finalPrice = basePrice - discountAmount + materialsCost;
    if(finalPrice<0) finalPrice =0;

    summaryClient.textContent = customerSelect.options[customerSelect.selectedIndex]?.text || '-';
    summaryService.textContent = serviceOption.text || '-';
    summaryLocation.textContent = locationInput.value.trim() || '-';
    summaryMaterials.textContent = materialsCost.toFixed(2);
    summarySubtotal.textContent = basePrice.toFixed(2);
    summaryDiscount.textContent = discountAmount.toFixed(2);
    summaryTotal.textContent = finalPrice.toFixed(2);

    var priceDiv = document.getElementById('estimatedPrice');
    if(servicePrice>0 && totalHours>0){
        priceDiv.innerHTML = "Estimated Price after Discount + Materials: AED " + finalPrice.toFixed(2);
    } else { priceDiv.innerHTML = ""; }

    var infoDiv = document.getElementById('voucherInfo');
    if(discountAmount>0){
        infoDiv.innerHTML = "<small>Discount: AED " + discountAmount.toFixed(2) + "</small>";
    } else { infoDiv.innerHTML=""; }
}

document.addEventListener("DOMContentLoaded", updateEstimatedPrice);

$(document).ready(function () {
  $('#customer_id,#service_id').select2({placeholder:"Select",allowClear:true,width:'100%'});
  $('#service_id,#customer_id,#voucher_code').on('change',updateEstimatedPrice);
});
</script>

</body>
</html>
