<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php';

$contract_id = $_GET['id'] ?? null;
if (!$contract_id) {
    die('Contract ID required');
}

// Fetch contract info with customer, service, and voucher discount_amount from vouchers table
$stmt = $pdo->prepare("
  SELECT cb.*, 
         c.name AS customer_name, c.email AS customer_email, 
         s.name AS service_name, s.price,
         v.discount_amount AS voucher_discount, v.code AS voucher_code
  FROM contract_bookings cb
  JOIN customers c ON cb.customer_id = c.id
  JOIN services s ON cb.service_id = s.id
  LEFT JOIN vouchers v ON cb.voucher_id = v.id
  WHERE cb.id = ?
");
$stmt->execute([$contract_id]);
$contract = $stmt->fetch();

if (!$contract) {
    die('Contract not found');
}

// Use real voucher discount from database (no override)
$voucher_discount = (float)($contract['voucher_discount'] ?? 0);

// Fetch all visits for this contract
$stmtVisits = $pdo->prepare("SELECT * FROM contract_visits WHERE contract_id = ? ORDER BY visit_date ASC");
$stmtVisits->execute([$contract_id]);
$visits = $stmtVisits->fetchAll();

// Calculate total cost and payments
$total_cost = (float) $contract['total_cost'];
$stmt = $pdo->prepare("SELECT SUM(amount_paid) FROM contract_payments WHERE contract_id = ?");
$stmt->execute([$contract_id]);
$total_paid = (float)$stmt->fetchColumn();

$balance = $total_cost - $total_paid;

// Payment history
$stmtPayments = $pdo->prepare("SELECT * FROM contract_payments WHERE contract_id = ? ORDER BY payment_date DESC");
$stmtPayments->execute([$contract_id]);
$payments = $stmtPayments->fetchAll();

// Hour Summary Calculation
$hours_per_visit = (float)$contract['hours_per_visit'];
$total_contract_hours = $contract['total_visits'] * $hours_per_visit;

$completed_hours = 0;
foreach ($visits as $v) {
    if ($v['status'] === 'completed' && $v['start_time'] && $v['end_time']) {
        $start = strtotime($v['visit_date'] . ' ' . $v['start_time']);
        $end   = strtotime($v['visit_date'] . ' ' . $v['end_time']);
        if ($end > $start) {
            $diff_hours = ($end - $start) / 3600;
            $completed_hours += $diff_hours;
        }
    }
}
$remaining_hours = max(0, $total_contract_hours - $completed_hours);

// Auto update logic for contract status based on HOURS instead of visits
if ($contract['status'] === 'active') {
    if ($completed_hours >= $total_contract_hours) {
        // Check if fully paid as well
        if ($total_paid >= $total_cost) {
            $update = $pdo->prepare("UPDATE contract_bookings SET status = 'completed' WHERE id = ?");
            $update->execute([$contract_id]);
            $contract['status'] = 'completed';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Contract Details #<?= htmlspecialchars($contract_id) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  body { background: #181a29; color: #fff; }
  .table-dark th, .table-dark td { vertical-align: middle; }
  .btn-sm { min-width: 90px; }
  .modal-content { background: #0f3460; color: #fff; }
  input.time-input { width: 110px; }
  input.amount-input { width: 130px; }
  @media print {
    .no-print { display: none; }
    body { background: white; color: black; }
    .table-dark { background-color: #fff; color: black; }
    .table-dark th, .table-dark td { color: black; border: 1px solid #000; }
  }
</style>
</head>
<body class="p-4">

<div class="container">
  <h2>Contract #<?= htmlspecialchars($contract_id) ?> Details</h2>
  <p><strong>Customer:</strong> <?= htmlspecialchars($contract['customer_name']) ?> (<?= htmlspecialchars($contract['customer_email']) ?>)</p>
  <p><strong>Service:</strong> <?= htmlspecialchars($contract['service_name']) ?></p>
  <p><strong>Rate per Hour:</strong> AED <?= number_format($contract['rate_per_hour'], 2) ?></p>
  <p><strong>Duration:</strong> <?= htmlspecialchars($contract['start_date']) ?> to <?= htmlspecialchars($contract['end_date']) ?></p>
  <p><strong>Hours per Visit:</strong> <?= htmlspecialchars($contract['hours_per_visit']) ?></p>
  <p><strong>Total Visits:</strong> <?= (int)$contract['total_visits'] ?></p>
  <p><strong>Remaining Visits:</strong> <?= (int)$contract['remaining_visits'] ?></p>
  <p><strong>Status:</strong> <span id="contract-status"><?= ucfirst(htmlspecialchars($contract['status'])) ?></span></p>
  <?php if ($voucher_discount > 0): ?>
    <p><strong>Voucher Discount:</strong> AED <?= number_format($voucher_discount, 2) ?> per hour</p>
  <?php endif; ?>

  <a href="contract-clients.php" class="btn btn-secondary mb-3 no-print">Back</a>
  <a href="edit-contract.php?id=<?= htmlspecialchars($contract_id) ?>" class="btn btn-warning mb-3 no-print">Edit</a>
  <button onclick="window.print()" class="btn btn-light mb-3 no-print">Print</button>

  <h4>Scheduled Visits</h4>
  <?php if (!$visits): ?>
    <div class="alert alert-info">No visits scheduled.</div>
  <?php else: ?>
    <table class="table table-dark table-hover">
      <thead>
        <tr>
          <th>#</th>
          <th>Date</th>
          <th>Start</th>
          <th>End</th>
          <th>Amount</th>
          <th>Status</th>
          <th class="no-print">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($visits as $i => $v):
          $visit_hours = 0;
          if ($v['start_time'] && $v['end_time']) {
              $start = strtotime($v['visit_date'] . ' ' . $v['start_time']);
              $end = strtotime($v['visit_date'] . ' ' . $v['end_time']);
              $visit_hours = max(0, ($end - $start) / 3600);
          }
          $amount = $visit_hours * (float)$contract['rate_per_hour'];
          if ($voucher_discount > 0) {
              $amount -= $voucher_discount * $visit_hours;
              if ($amount < 0) $amount = 0;
          }
      ?>
        <tr id="visit-row-<?= htmlspecialchars($v['id']) ?>">
          <td><?= $i + 1 ?></td>
          <td><?= htmlspecialchars($v['visit_date']) ?></td>
          <td><input type="time" class="form-control form-control-sm time-input" value="<?= htmlspecialchars($v['start_time']) ?>"></td>
          <td><input type="time" class="form-control form-control-sm time-input" value="<?= htmlspecialchars($v['end_time']) ?>"></td>
          <td><input type="text" class="form-control form-control-sm amount-input" value="AED <?= number_format($amount, 2) ?>" readonly></td>
          <td id="status-<?= htmlspecialchars($v['id']) ?>">
            <?php
              if ($v['status'] == 'completed') echo '<span class="badge badge-success">Completed</span>';
              elseif ($v['status'] == 'missed') echo '<span class="badge badge-danger">Missed</span>';
              else echo '<span class="badge badge-warning">Pending</span>';
            ?>
          </td>
          <td class="no-print">
            <?php if ($v['status'] == 'pending'): ?>
              <button class="btn btn-sm btn-success btn-complete" data-id="<?= htmlspecialchars($v['id']) ?>">Complete</button>
              <button class="btn btn-sm btn-danger btn-missed" data-id="<?= htmlspecialchars($v['id']) ?>">Missed</button>
              <button class="btn btn-sm btn-info btn-reschedule" data-id="<?= htmlspecialchars($v['id']) ?>" data-date="<?= htmlspecialchars($v['visit_date']) ?>">Reschedule</button>
            <?php else: ?>
              <em>—</em>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>

  <h4>Payment Summary</h4>
  <table class="table table-dark table-bordered">
    <tr>
      <th>Total Contract Cost</th>
      <td>AED <?= number_format($total_cost, 2) ?></td>
    </tr>
    <?php if ($voucher_discount > 0): ?>
    <tr>
      <th>Voucher Discount (per hour)</th>
      <td class="text-danger">- AED <?= number_format($voucher_discount, 2) ?></td>
    </tr>
    <?php endif; ?>
    <tr>
      <th>Total Paid</th>
      <td>AED <?= number_format($total_paid, 2) ?></td>
    </tr>
    <tr>
      <th>Remaining Balance</th>
      <td>AED <?= number_format($balance, 2) ?></td>
    </tr>
  </table>

  <h4>Hour Summary</h4>
  <table class="table table-dark table-bordered">
    <tr>
      <th>Total Contract Hours</th>
      <td><?= number_format($total_contract_hours, 2) ?> hrs</td>
    </tr>
    <tr>
      <th>Consumed Hours</th>
      <td><?= number_format($completed_hours, 2) ?> hrs</td>
    </tr>
    <tr>
      <th>Remaining Hours</th>
      <td><?= number_format($remaining_hours, 2) ?> hrs</td>
    </tr>
  </table>

  <h4>Payment History</h4>
  <?php if (!$payments): ?>
    <div class="alert alert-info">No payments yet.</div>
  <?php else: ?>
    <table class="table table-dark table-bordered">
      <thead>
        <tr>
          <th>#</th>
          <th>Date</th>
          <th>Amount Paid</th>
          <th>Payment Method</th>
          <th class="no-print">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($payments as $i => $pay): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= htmlspecialchars($pay['payment_date']) ?></td>
            <td>AED <?= number_format($pay['amount_paid'], 2) ?></td>
            <td><?= htmlspecialchars($pay['payment_method'] ?? 'N/A') ?></td>
            <td class="no-print">
              <a href="print_receipt.php?id=<?= htmlspecialchars($pay['id']) ?>" target="_blank" class="btn btn-sm btn-info">Print Receipt</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<!-- Reschedule Modal -->
<div class="modal fade" id="rescheduleModal" tabindex="-1" role="dialog" aria-labelledby="rescheduleModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form id="rescheduleForm" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="rescheduleModalLabel">Reschedule Visit</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="rescheduleVisitId" name="visit_id">
        <label for="newVisitDate">New Date:</label>
        <input type="date" id="newVisitDate" name="new_date" class="form-control" required>
        <div id="rescheduleError" class="text-danger small mt-1"></div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Save</button>
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const rate = <?= json_encode((float)($contract['rate_per_hour'] ?? 0)) ?>;
const voucherDiscount = <?= json_encode($voucher_discount) ?>;

$('.time-input').on('change', function () {
  const row = $(this).closest('tr');
  const visitId = row.attr('id').split('-')[2];
  const start = row.find('input.time-input').eq(0).val();
  const end = row.find('input.time-input').eq(1).val();
  if (!start || !end) return;

  $.post('save-visit-time.php', { visit_id: visitId, start_time: start, end_time: end }, function (res) {
    if (res.success) {
      const startTime = new Date(`1970-01-01T${start}:00`);
      const endTime = new Date(`1970-01-01T${end}:00`);
      let hours = (endTime - startTime) / 3600000;
      if (hours < 0) hours = 0;

      let amount = rate * hours;
      amount -= voucherDiscount * hours;
      if (amount < 0) amount = 0;

      row.find('.amount-input').val('AED ' + amount.toFixed(2));
    } else {
      alert(res.message);
    }
  }, 'json');
});

$('.btn-complete').click(function () {
  if (!confirm('Mark as completed?')) return;
  const id = $(this).data('id');
  $.post('mark-visit-completed.php', { id }, function (res) {
    if (res.success) {
      $('#status-' + id).html('<span class="badge badge-success">Completed</span>');
      $('#visit-row-' + id + ' .btn-complete, #visit-row-' + id + ' .btn-missed, #visit-row-' + id + ' .btn-reschedule').remove();

      // Live check for contract completion
      $.post('check-contract-status.php', { contract_id: <?= $contract_id ?> }, function(cRes){
        if(cRes.status === 'completed'){
          $('#contract-status').text('Completed');
        }
      }, 'json');
    } else alert(res.message);
  }, 'json');
});

$('.btn-missed').click(function () {
  if (!confirm('Mark as missed?')) return;
  const id = $(this).data('id');
  $.post('mark-visit-missed.php', { id }, function (res) {
    if (res.success) {
      $('#status-' + id).html('<span class="badge badge-danger">Missed</span>');
      $('#visit-row-' + id + ' .btn-complete, #visit-row-' + id + ' .btn-missed, #visit-row-' + id + ' .btn-reschedule').remove();
    } else alert(res.message);
  }, 'json');
});

$('.btn-reschedule').click(function () {
  $('#rescheduleVisitId').val($(this).data('id'));
  $('#newVisitDate').val($(this).data('date'));
  $('#rescheduleError').text('');
  $('#rescheduleModal').modal('show');
});

$('#rescheduleForm').submit(function (e) {
  e.preventDefault();
  const id = $('#rescheduleVisitId').val();
  const new_date = $('#newVisitDate').val();
  if (!new_date) return $('#rescheduleError').text('Select a date');

  $.post('reschedule-visit.php', { id, new_date }, function (res) {
    if (res.success) {
      $('#visit-row-' + id + ' td').eq(1).text(new_date);
      $('#visit-row-' + id + ' .btn-reschedule').data('date', new_date);
      $('#rescheduleModal').modal('hide');
    } else $('#rescheduleError').text(res.message);
  }, 'json');
});
</script>
</body>
</html>
