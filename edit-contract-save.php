<?php
require 'db.php';

$contract_id = $_GET['id'] ?? null;
if (!$contract_id) {
    die('Contract ID is required');
}

$stmt = $pdo->prepare("SELECT * FROM contract_bookings WHERE id = ?");
$stmt->execute([$contract_id]);
$contract = $stmt->fetch();
if (!$contract) {
    die('Contract not found');
}

$customers = $pdo->query("SELECT id, name FROM customers ORDER BY name")->fetchAll();
$services = $pdo->query("SELECT id, name, price FROM services ORDER BY name")->fetchAll();

$selectedDays = explode(',', $contract['days_of_week']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Edit Contract #<?= $contract_id ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body { background: #181a29; color: #fff; }
    .form-control, .form-select { background-color: #0f3460; color: #fff; border: none; }
    label { font-weight: 600; }
    .valid-feedback, .invalid-feedback {
      display: block;
      font-size: 0.9rem;
    }
    .btn-save {
      min-width: 120px;
    }
  </style>
</head>
<body class="p-4">

<div class="container">
  <h2>Edit Contract #<?= $contract_id ?></h2>
  <form id="editContractForm" method="post" action="edit-contract-save.php" novalidate>
    <input type="hidden" name="id" value="<?= $contract_id ?>">

    <div class="form-group">
      <label for="customer_id">Customer</label>
      <select id="customer_id" name="customer_id" class="form-control" disabled>
        <?php foreach ($customers as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $contract['customer_id'] == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <small class="text-muted">Customer cannot be changed</small>
    </div>

    <div class="form-group">
      <label for="service_id">Service</label>
      <select id="service_id" name="service_id" class="form-control" disabled>
        <?php foreach ($services as $s): ?>
          <option value="<?= $s['id'] ?>" <?= $contract['service_id'] == $s['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($s['name']) ?> (AED <?= number_format($s['price'], 2) ?>/hr)
          </option>
        <?php endforeach; ?>
      </select>
      <small class="text-muted">Service cannot be changed</small>
    </div>

    <div class="form-group">
      <label for="rate_per_hour">Rate per Hour (AED)</label>
      <input type="number" step="0.01" min="0" id="rate_per_hour" name="rate_per_hour" class="form-control" required value="<?= htmlspecialchars($contract['rate_per_hour']) ?>">
      <div class="invalid-feedback">Please enter a valid rate (>= 0)</div>
    </div>

    <div class="form-group">
      <label>Days of Week <small class="text-muted">(Select at least 1 day)</small></label><br>
      <?php
      $days = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
      foreach ($days as $day): ?>
        <div class="form-check form-check-inline">
          <input class="form-check-input" type="checkbox" name="days_of_week[]" value="<?= $day ?>" id="day_<?= $day ?>" <?= in_array($day, $selectedDays) ? 'checked' : '' ?> required>
          <label class="form-check-label" for="day_<?= $day ?>"><?= $day ?></label>
        </div>
      <?php endforeach; ?>
      <div class="invalid-feedback">Please select at least one day</div>
    </div>

    <div class="form-row">
      <div class="form-group col-md-6">
        <label for="start_date">Start Date</label>
        <input type="date" id="start_date" name="start_date" class="form-control" required value="<?= htmlspecialchars($contract['start_date']) ?>">
        <small class="text-muted">Format: YYYY-MM-DD</small>
        <div class="invalid-feedback">Please enter a valid start date</div>
      </div>
      <div class="form-group col-md-6">
        <label for="end_date">End Date</label>
        <input type="date" id="end_date" name="end_date" class="form-control" required value="<?= htmlspecialchars($contract['end_date']) ?>">
        <small class="text-muted">Max 30 days after start date</small>
        <div class="invalid-feedback">Please enter a valid end date (<= 30 days after start)</div>
      </div>
    </div>

    <div class="form-group">
      <label for="hours_per_visit">Hours per Visit</label>
      <input type="number" step="0.1" min="0" id="hours_per_visit" name="hours_per_visit" class="form-control" required value="<?= htmlspecialchars($contract['hours_per_visit']) ?>">
      <div class="invalid-feedback">Please enter valid hours (>= 0)</div>
    </div>

    <div class="form-row">
      <div class="form-group col-md-6">
        <label>Total Visits</label>
        <input type="number" id="total_visits" name="total_visits" class="form-control" readonly value="<?= htmlspecialchars($contract['total_visits']) ?>">
      </div>
      <div class="form-group col-md-6">
        <label>Total Cost (AED)</label>
        <input type="number" step="0.01" id="total_cost" name="total_cost" class="form-control" readonly value="<?= htmlspecialchars($contract['total_cost']) ?>">
      </div>
    </div>

    <button type="submit" class="btn btn-success btn-save">Save Changes</button>
    <a href="contract-details.php?id=<?= $contract_id ?>" class="btn btn-secondary">Cancel</a>
  </form>
</div>

<script>
  (function() {
    const form = document.getElementById('editContractForm');
    const rateInput = document.getElementById('rate_per_hour');
    const hoursInput = document.getElementById('hours_per_visit');
    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date');
    const daysCheckboxes = document.querySelectorAll('input[name="days_of_week[]"]');
    const totalVisitsInput = document.getElementById('total_visits');
    const totalCostInput = document.getElementById('total_cost');

    function getSelectedDays() {
      return Array.from(daysCheckboxes).filter(cb => cb.checked).map(cb => cb.value);
    }

    function calculateTotalVisits() {
      const startDate = new Date(startDateInput.value);
      const endDate = new Date(endDateInput.value);
      const selectedDays = getSelectedDays();

      if (!startDate || !endDate || selectedDays.length === 0 || isNaN(startDate) || isNaN(endDate) || endDate < startDate) {
        return 0;
      }

      // Limit max 30 days
      const diffTime = endDate - startDate;
      const diffDays = diffTime / (1000 * 60 * 60 * 24);
      if (diffDays > 30) return 0;

      let count = 0;
      for (let d = new Date(startDate); d <= endDate; d.setDate(d.getDate() + 1)) {
        const dayName = d.toLocaleDateString('en-US', { weekday: 'short' });
        if (selectedDays.includes(dayName)) {
          count++;
        }
      }
      return count;
    }

    function validateForm() {
      let valid = true;

      // Rate per hour
      if (!rateInput.value || parseFloat(rateInput.value) < 0) {
        rateInput.classList.add('is-invalid');
        valid = false;
      } else {
        rateInput.classList.remove('is-invalid');
      }

      // Hours per visit
      if (!hoursInput.value || parseFloat(hoursInput.value) < 0) {
        hoursInput.classList.add('is-invalid');
        valid = false;
      } else {
        hoursInput.classList.remove('is-invalid');
      }

      // Start and end dates
      const startDate = new Date(startDateInput.value);
      const endDate = new Date(endDateInput.value);
      if (!startDateInput.value || isNaN(startDate)) {
        startDateInput.classList.add('is-invalid');
        valid = false;
      } else {
        startDateInput.classList.remove('is-invalid');
      }
      if (!endDateInput.value || isNaN(endDate) || endDate < startDate) {
        endDateInput.classList.add('is-invalid');
        valid = false;
      } else {
        endDateInput.classList.remove('is-invalid');
      }

      // Days checkboxes at least one selected
      if (getSelectedDays().length === 0) {
        daysCheckboxes.forEach(cb => cb.classList.add('is-invalid'));
        valid = false;
      } else {
        daysCheckboxes.forEach(cb => cb.classList.remove('is-invalid'));
      }

      return valid;
    }

    function calculateTotals() {
      const visits = calculateTotalVisits();
      totalVisitsInput.value = visits;

      const rate = parseFloat(rateInput.value) || 0;
      const hours = parseFloat(hoursInput.value) || 0;

      const total = visits * rate * hours;
      totalCostInput.value = total.toFixed(2);
    }

    rateInput.addEventListener('input', () => { calculateTotals(); validateForm(); });
    hoursInput.addEventListener('input', () => { calculateTotals(); validateForm(); });
    startDateInput.addEventListener('change', () => { calculateTotals(); validateForm(); });
    endDateInput.addEventListener('change', () => { calculateTotals(); validateForm(); });
    daysCheckboxes.forEach(cb => cb.addEventListener('change', () => { calculateTotals(); validateForm(); }));

    form.addEventListener('submit', function(e) {
      if (!validateForm()) {
        e.preventDefault();
        e.stopPropagation();
        alert('Please fix the errors in the form before saving.');
      }
    });

    calculateTotals();
    validateForm();
  })();
</script>

</body>
</html>
