<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php';

// Fetch customers, services, staff, and active vouchers
$customers = $pdo->query("SELECT id, name FROM customers ORDER BY name ASC")->fetchAll();
$services = $pdo->query("SELECT id, name, price FROM services ORDER BY name ASC")->fetchAll();
$staff = $pdo->query("SELECT id, name FROM staff ORDER BY name ASC")->fetchAll();
$vouchers = $pdo->query("SELECT code, discount_amount FROM vouchers WHERE active = 1 ORDER BY code ASC")->fetchAll();

$days = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Add Contract Booking</title>
  <link rel="icon" type="image/png" href="assets/logo.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <style>
    /* Your existing styles */
    body {
      background: #1b1f38;
      color: #f4e9dc;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .form-control, .form-select {
      background-color: #2c2f4a;
      color: #ffd57e;
      border: 1px solid #f6c90e;
      transition: border-color 0.3s ease;
    }
    .form-control:focus, .form-select:focus {
      background-color: #35396c;
      border-color: #f6c90e;
      box-shadow: 0 0 8px #f6c90e88;
      color: #fff;
    }
    label {
      font-weight: 600;
      color: #ffd57e;
    }
    .select2-container--default .select2-selection--single,
    .select2-container--default .select2-selection--multiple {
      background-color: #2c2f4a;
      border: 1px solid #f6c90e;
      color: #ffd57e;
      min-height: 38px;
    }
    .select2-container--default .select2-selection__rendered {
      color: #ffd57e;
      line-height: 38px;
    }
    .select2-container--default .select2-results > .select2-results__options {
      background-color: #2c2f4a;
      color: #f4e9dc;
    }
    .select2-container--default .select2-results__option--highlighted {
      background-color: #f6c90e;
      color: #2c2f4a;
    }
    .summary-sidebar {
      background-color: #2c2f4a;
      border-radius: 12px;
      padding: 25px;
      box-shadow: 0 0 15px #f6c90eaa;
      height: 100%;
      position: sticky;
      top: 20px;
      color: #f4e9dc;
    }
    .summary-sidebar h4 {
      border-bottom: 2px solid #f6c90e;
      padding-bottom: 10px;
      margin-bottom: 20px;
      color: #f6c90e;
      font-weight: 700;
      letter-spacing: 1px;
    }
    .summary-item {
      margin-bottom: 14px;
      font-size: 1.15rem;
      letter-spacing: 0.03em;
    }
    .summary-item span {
      float: right;
      font-weight: 700;
      color: #fff3c1;
    }
    hr {
      border-color: #f6c90e;
      opacity: 0.6;
    }
    .summary-item.total {
      font-size: 1.5rem;
      color: #f6c90e;
      font-weight: 800;
      margin-top: 15px;
      letter-spacing: 0.05em;
    }
    .summary-item.total span {
      color: #fff;
    }
    #receipt {
      background-color: #1a1a1a;
      color: #ffffff;
      padding: 15px;
      border-radius: 8px;
      font-family: monospace;
      font-size: 0.9rem;
      margin-top: 1rem;
      white-space: pre-wrap;
      box-shadow: 0 0 12px rgba(255, 255, 255, 0.2);
    }
    #receipt h5 {
      color: #ffcc00;
      margin-bottom: 10px;
      font-weight: bold;
    }
    #printReceiptBtn {
      background-color: transparent;
      border: 2px solid #f6c90e;
      color: #f6c90e;
      transition: all 0.3s ease;
    }
    #printReceiptBtn:hover {
      background-color: #f6c90e;
      color: #2c2f4a;
      border-color: #f6c90e;
    }
    @media (max-width: 767.98px) {
      .summary-sidebar {
        position: relative;
        margin-bottom: 30px;
        top: auto;
        height: auto;
      }
    }
  </style>
</head>
<body class="p-4">

<h2 style="color:#f6c90e; font-weight: 700; letter-spacing: 1px;">Add Contract Booking</h2>

<div class="container-fluid">
  <div class="row">
    <!-- Left Sidebar Summary -->
    <div class="col-lg-4 col-md-5 mb-4">
      <div class="summary-sidebar">
        <h4>Contract Summary</h4>
        <div class="summary-item">Customer: <span id="summaryCustomer">-</span></div>
        <div class="summary-item">Service: <span id="summaryService">-</span></div>
        <div class="summary-item">Rate per Hour (AED): <span id="summaryRate">0.00</span></div>
        <div class="summary-item">Days Selected: <span id="summaryDays">0</span></div>
        <div class="summary-item">Start Date: <span id="summaryStartDate">-</span></div>
        <div class="summary-item">End Date: <span id="summaryEndDate">-</span></div>
        <div class="summary-item">Hours per Visit: <span id="summaryHoursPerVisit">0.0</span></div>
        <div class="summary-item">Total Visits: <span id="summaryTotalVisits">0</span></div>
        <div class="summary-item">Total Hours: <span id="summaryTotalHours">0.0</span></div>
        <div class="summary-item">Voucher Discount: <span id="summaryVoucherDiscount">0.00</span></div>
        <hr>
        <div class="summary-item total">
          <strong>Total Cost (AED): <span id="summaryTotalCost">0.00</span></strong>
        </div>

        <!-- Receipt Section -->
        <div id="receipt">
          <h5>Receipt</h5>
          <pre id="receiptContent" style="margin:0;"></pre>
          <button id="printReceiptBtn" type="button" class="btn btn-outline-warning btn-sm mt-3">Print Receipt</button>
        </div>
      </div>
    </div>

    <!-- Right Form -->
    <div class="col-lg-8 col-md-7">
      <form id="contractForm" method="post" action="save-contract.php" class="mb-4">
        <div class="form-group">
          <label for="customer_id">Customer Name</label>
          <select id="customer_id" name="customer_id" class="form-control" required>
            <option value="">Select customer</option>
            <?php foreach ($customers as $c): ?>
              <option value="<?= htmlspecialchars($c['id']) ?>"><?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="service_id">Service</label>
          <select id="service_id" name="service_id" class="form-control" required>
            <option value="">Select service</option>
            <?php foreach ($services as $s): ?>
              <option value="<?= htmlspecialchars($s['id']) ?>" data-price="<?= htmlspecialchars($s['price']) ?>">
                <?= htmlspecialchars($s['name']) ?> (AED <?= number_format($s['price'], 2) ?>/hr)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="rate_per_hour">Rate per Hour (AED)</label>
          <input type="number" step="0.01" min="0" id="rate_per_hour" name="rate_per_hour" class="form-control" required readonly>
        </div>

        <div class="form-group">
          <label>Days of Week</label><br>
          <?php foreach ($days as $day): ?>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="checkbox" name="days_of_week[]" value="<?= htmlspecialchars($day) ?>" id="day_<?= htmlspecialchars($day) ?>">
              <label class="form-check-label" for="day_<?= htmlspecialchars($day) ?>"><?= htmlspecialchars($day) ?></label>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="form-group">
          <label for="start_date">Start Date</label>
          <input type="date" id="start_date" name="start_date" class="form-control" required>
        </div>

        <div class="form-group">
          <label for="end_date">End Date</label>
          <input type="date" id="end_date" name="end_date" class="form-control" required>
        </div>

        <div class="form-group">
          <label for="hours_per_visit">Hours per Visit</label>
          <input type="number" step="0.1" min="0" id="hours_per_visit" name="hours_per_visit" class="form-control" required>
        </div>

        <div class="form-group">
          <label for="voucher_code">Voucher Code (optional)</label>
          <select id="voucher_code" name="voucher_code" class="form-control">
            <option value="">-- Select a Voucher --</option>
            <?php foreach ($vouchers as $v): ?>
              <option value="<?= strtoupper(htmlspecialchars($v['code'])) ?>">
                <?= htmlspecialchars($v['code']) ?> (AED <?= number_format($v['discount_amount'], 2) ?> off per hour)
              </option>
            <?php endforeach; ?>
          </select>
          <small id="voucherMessage" class=""></small>
        </div>

        <div class="form-group">
          <label for="total_visits">Total Visits</label>
          <input type="number" id="total_visits" name="total_visits" class="form-control" readonly>
        </div>

        <div class="form-group">
          <label for="total_hours">Total Hours</label>
          <input type="number" step="0.1" id="total_hours" name="total_hours" class="form-control" readonly>
        </div>

        <div class="form-group">
          <label for="total_cost">Total Cost (AED)</label>
          <input type="number" step="0.01" id="total_cost" name="total_cost" class="form-control" readonly>
        </div>

        <div class="form-group">
          <label for="assigned_staff">Assign Staff</label>
          <select id="assigned_staff" name="assigned_staff[]" class="form-control" multiple required>
            <?php foreach ($staff as $s): ?>
              <option value="<?= htmlspecialchars($s['id']) ?>"><?= htmlspecialchars($s['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <small class="form-text text-muted">Hold Ctrl (Windows) or Cmd (Mac) to select multiple.</small>
        </div>

        <button type="submit" class="btn btn-warning font-weight-bold">Save Contract</button>
        <a href="contracts-list.php" class="btn btn-outline-warning ml-2">Cancel</a>
      </form>
    </div>
  </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
  $('#customer_id').select2({ placeholder: 'Select a customer', allowClear: true });
  $('#assigned_staff').select2({ placeholder: 'Assign staff', allowClear: true });
  $('#voucher_code').select2({ placeholder: 'Select a voucher', allowClear: true });

  const serviceSelect = document.getElementById('service_id');
  const rateInput = document.getElementById('rate_per_hour');
  const hoursInput = document.getElementById('hours_per_visit');
  const startDateInput = document.getElementById('start_date');
  const endDateInput = document.getElementById('end_date');
  const daysCheckboxes = document.querySelectorAll('input[name="days_of_week[]"]');
  const totalVisitsInput = document.getElementById('total_visits');
  const totalHoursInput = document.getElementById('total_hours');
  const totalCostInput = document.getElementById('total_cost');
  const voucherInput = document.getElementById('voucher_code');
  const voucherMessage = document.getElementById('voucherMessage');

  // Summary spans
  const summaryCustomer = document.getElementById('summaryCustomer');
  const summaryService = document.getElementById('summaryService');
  const summaryRate = document.getElementById('summaryRate');
  const summaryDays = document.getElementById('summaryDays');
  const summaryStartDate = document.getElementById('summaryStartDate');
  const summaryEndDate = document.getElementById('summaryEndDate');
  const summaryHoursPerVisit = document.getElementById('summaryHoursPerVisit');
  const summaryTotalVisits = document.getElementById('summaryTotalVisits');
  const summaryTotalHours = document.getElementById('summaryTotalHours');
  const summaryVoucherDiscount = document.getElementById('summaryVoucherDiscount');
  const summaryTotalCost = document.getElementById('summaryTotalCost');

  // Vouchers object generated by PHP
  const vouchers = {
<?php
  $voucher_js_array = [];
  foreach ($vouchers as $v) {
    $code = strtoupper(addslashes($v['code']));
    $discount = (float)$v['discount_amount'];
    $voucher_js_array[] = "\"$code\": $discount";
  }
  echo implode(",\n", $voucher_js_array);
?>
  };

  function updateSummary() {
    summaryCustomer.textContent = $('#customer_id option:selected').text() || '-';
    summaryService.textContent = $('#service_id option:selected').text() || '-';
    summaryRate.textContent = parseFloat(rateInput.value || 0).toFixed(2);
    const selectedDays = Array.from(daysCheckboxes).filter(cb => cb.checked);
    summaryDays.textContent = selectedDays.length;
    summaryStartDate.textContent = startDateInput.value || '-';
    summaryEndDate.textContent = endDateInput.value || '-';
    summaryHoursPerVisit.textContent = parseFloat(hoursInput.value || 0).toFixed(1);
    summaryTotalVisits.textContent = totalVisitsInput.value || 0;
    summaryTotalHours.textContent = parseFloat(totalHoursInput.value || 0).toFixed(1);
    summaryVoucherDiscount.textContent = voucherMessage.textContent.includes('Discount') ? voucherMessage.textContent.match(/AED ([\d.]+)/)[1] : '0.00';
    summaryTotalCost.textContent = totalCostInput.value || '0.00';

    if (voucherMessage.textContent.includes('Invalid')) {
      voucherMessage.classList.remove('text-success');
      voucherMessage.classList.add('text-danger');
    } else if (voucherMessage.textContent.includes('Voucher applied')) {
      voucherMessage.classList.remove('text-danger');
      voucherMessage.classList.add('text-success');
    } else {
      voucherMessage.classList.remove('text-success', 'text-danger');
    }
  }

  function generateReceiptText() {
    const lines = [];
    lines.push("----- Contract Booking Receipt -----");
    lines.push(`Customer: ${summaryCustomer.textContent}`);
    lines.push(`Service: ${summaryService.textContent}`);
    lines.push(`Rate per Hour: AED ${summaryRate.textContent}`);
    lines.push(`Days Selected: ${summaryDays.textContent}`);
    lines.push(`Start Date: ${summaryStartDate.textContent}`);
    lines.push(`End Date: ${summaryEndDate.textContent}`);
    lines.push(`Hours per Visit: ${summaryHoursPerVisit.textContent}`);
    lines.push(`Total Visits: ${summaryTotalVisits.textContent}`);
    lines.push(`Total Hours: ${summaryTotalHours.textContent}`);
    lines.push(`Voucher Discount: AED ${summaryVoucherDiscount.textContent}`);
    lines.push("-------------------------------");
    lines.push(`Total Cost: AED ${summaryTotalCost.textContent}`);
    lines.push("--------------------------------");
    lines.push("Thank you for your business!");
    return lines.join("\n");
  }

  function updateReceipt() {
    document.getElementById('receiptContent').textContent = generateReceiptText();
  }

  function updateSummaryAndReceipt() {
    updateSummary();
    updateReceipt();
  }

  function updateRate() {
    const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
    const price = selectedOption ? selectedOption.getAttribute('data-price') : 0;
    rateInput.value = price || '';
  }

  function getSelectedDays() {
    return Array.from(daysCheckboxes).filter(cb => cb.checked).map(cb => cb.value);
  }

  function calculateTotalVisits() {
    const startDate = new Date(startDateInput.value);
    const endDate = new Date(endDateInput.value);
    const selectedDays = getSelectedDays();

    if (!startDateInput.value || !endDateInput.value || selectedDays.length === 0 || isNaN(startDate) || isNaN(endDate) || endDate < startDate) {
      return 0;
    }

    let count = 0;
    const dayNameMap = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];

    for (let d = new Date(startDate); d <= endDate; d.setDate(d.getDate() + 1)) {
      const dayName = dayNameMap[d.getDay()];
      if (selectedDays.includes(dayName)) {
        count++;
      }
    }
    return count;
  }

  function calculateTotals() {
    updateRate();

    const rate = parseFloat(rateInput.value) || 0;
    const hoursPerVisit = parseFloat(hoursInput.value) || 0;
    const totalVisits = calculateTotalVisits();

    // Voucher discount on hourly rate
    const voucherCode = (voucherInput.value || '').toUpperCase().trim();
    let discountAmount = 0;
    if (voucherCode && vouchers[voucherCode] !== undefined) {
      discountAmount = parseFloat(vouchers[voucherCode]);
      voucherMessage.textContent = `Voucher applied: AED ${discountAmount.toFixed(2)} discount per hour`;
      voucherMessage.classList.remove('text-danger');
      voucherMessage.classList.add('text-success');
    } else if (voucherCode) {
      voucherMessage.textContent = `Invalid voucher code`;
      voucherMessage.classList.remove('text-success');
      voucherMessage.classList.add('text-danger');
    } else {
      voucherMessage.textContent = '';
      voucherMessage.classList.remove('text-success', 'text-danger');
    }

    // Calculate discounted hourly rate, but don't go below zero
    const discountedRate = Math.max(0, rate - discountAmount);

    const totalHours = totalVisits * hoursPerVisit;
    const totalCost = discountedRate * totalHours;

    // Update form fields
    totalVisitsInput.value = totalVisits;
    totalHoursInput.value = totalHours.toFixed(1);
    totalCostInput.value = totalCost.toFixed(2);

    updateSummaryAndReceipt();
  }

  // Event listeners
  $('#service_id').on('change', calculateTotals);
  $('#hours_per_visit').on('input', calculateTotals);
  $('#start_date, #end_date').on('change', calculateTotals);
  daysCheckboxes.forEach(cb => cb.addEventListener('change', calculateTotals));
  $('#voucher_code').on('change', calculateTotals);
  $('#customer_id').on('change', updateSummaryAndReceipt);

  // Initial call to populate rate and summary on page load
  updateRate();
  calculateTotals();

  // Print receipt
  document.getElementById('printReceiptBtn').addEventListener('click', () => {
    const printWindow = window.open('', '', 'width=400,height=600');
    printWindow.document.write('<pre style="font-family: monospace; font-size: 1rem; padding: 20px;">' + generateReceiptText() + '</pre>');
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
    printWindow.close();
  });

</script>

</body>
</html>
