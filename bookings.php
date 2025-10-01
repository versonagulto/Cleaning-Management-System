<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}



// Handle AJAX mark paid request
if (isset($_POST['mark_paid_id'])) {
    $bookingId = intval($_POST['mark_paid_id']);

    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? LIMIT 1");
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
        exit;
    }

    if ($booking['is_paid']) {
        echo json_encode(['success' => false, 'message' => 'Booking is already marked as paid']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $paymentStmt = $pdo->prepare("INSERT INTO booking_payments (booking_id, amount, payment_date, payment_method, status) VALUES (?, ?, NOW(), ?, 'paid')");
        $paymentStmt->execute([$bookingId, $booking['final_price'] ?? 0, 'Manual']);

        $updateStmt = $pdo->prepare("UPDATE bookings SET is_paid = 1, status = 'completed', completed_at = NOW() WHERE id = ?");
        $updateStmt->execute([$bookingId]);

        $pdo->commit();

        // Return new collection totals after update
        // Calculate Paid and Pending totals again
        $paidTotal = 0;
        $pendingTotal = 0;

        $totalPriceSql = "
          SELECT 
            b.id,
            b.final_price,
            s.price AS service_price,
            b.start_time,
            b.end_time,
            COUNT(DISTINCT st.id) AS staff_count,
            v.discount_amount,
            b.is_paid
          FROM bookings b
          LEFT JOIN services s ON b.service_id = s.id
          LEFT JOIN vouchers v ON b.voucher_code = v.code
          LEFT JOIN staff_schedule ss ON ss.booking_id = b.id
          LEFT JOIN staff st ON st.id = ss.staff_id
          GROUP BY b.id
        ";

        foreach ($pdo->query($totalPriceSql) as $row) {
            $totalHoursDecimal = 0;
            if ($row['start_time'] && $row['end_time']) {
                $start = new DateTime($row['start_time']);
                $end = new DateTime($row['end_time']);
                $interval = $start->diff($end);
                $hours = $interval->h;
                $minutes = $interval->i;
                $totalHoursDecimal = $hours + ($minutes / 60);
            }

            $staffCount = intval($row['staff_count']);
            if ($staffCount < 1) $staffCount = 1;

            if ($row['final_price'] !== null) {
                $finalPrice = $row['final_price'];
            } else {
                $basePrice = $row['service_price'] * $totalHoursDecimal * $staffCount;
                $finalPrice = max(0, $basePrice - ($row['discount_amount'] ?? 0));
            }

            if ($row['is_paid']) {
                $paidTotal += $finalPrice;
            } else {
                $pendingTotal += $finalPrice;
            }
        }
        $grandTotal = $paidTotal + $pendingTotal;

        echo json_encode([
            'success' => true, 
            'message' => 'Booking marked as paid',
            'paidTotal' => number_format($paidTotal, 2),
            'pendingTotal' => number_format($pendingTotal, 2),
            'grandTotal' => number_format($grandTotal, 2),
        ]);
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        exit;
    }
}

// Handle AJAX delete booking request
if (isset($_POST['delete_booking_id'])) {
    $deleteId = intval($_POST['delete_booking_id']);

    $check = $pdo->prepare("SELECT id FROM bookings WHERE id = ?");
    $check->execute([$deleteId]);
    if (!$check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Booking not found.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $pdo->prepare("DELETE FROM booking_payments WHERE booking_id = ?")->execute([$deleteId]);
        $pdo->prepare("DELETE FROM staff_schedule WHERE booking_id = ?")->execute([$deleteId]);
        $pdo->prepare("DELETE FROM bookings WHERE id = ?")->execute([$deleteId]);

        $pdo->commit();

        echo json_encode(['success' => true, 'message' => 'Booking deleted successfully.']);
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        exit;
    }
}

// Pagination settings
$itemsPerPage = 15;
$currentPage = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($currentPage - 1) * $itemsPerPage;

// Count total bookings for pagination
$countSql = "SELECT COUNT(*) FROM bookings";
$totalItems = $pdo->query($countSql)->fetchColumn();
$totalPages = ceil($totalItems / $itemsPerPage);

// Fetch paginated bookings with JOINs
$sql = "
  SELECT 
    b.*, 
    c.name AS customer_name, 
    s.name AS service_name, 
    s.price AS service_price,
    v.discount_amount,
    GROUP_CONCAT(DISTINCT st.name SEPARATOR ', ') AS assigned_staff,
    COUNT(DISTINCT st.id) AS staff_count
  FROM bookings b
  JOIN customers c ON b.customer_id = c.id
  JOIN services s ON b.service_id = s.id
  LEFT JOIN vouchers v ON b.voucher_code = v.code
  LEFT JOIN staff_schedule ss ON ss.booking_id = b.id
  LEFT JOIN staff st ON st.id = ss.staff_id
  GROUP BY b.id
  ORDER BY b.booking_date DESC
  LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$bookings = $stmt->fetchAll();

// Calculate collection totals to show initially
$paidTotal = 0;
$pendingTotal = 0;

$totalPriceSql = "
  SELECT 
    b.id,
    b.final_price,
    s.price AS service_price,
    b.start_time,
    b.end_time,
    COUNT(DISTINCT st.id) AS staff_count,
    v.discount_amount,
    b.is_paid
  FROM bookings b
  LEFT JOIN services s ON b.service_id = s.id
  LEFT JOIN vouchers v ON b.voucher_code = v.code
  LEFT JOIN staff_schedule ss ON ss.booking_id = b.id
  LEFT JOIN staff st ON st.id = ss.staff_id
  GROUP BY b.id
";

foreach ($pdo->query($totalPriceSql) as $row) {
    $totalHoursDecimal = 0;
    if ($row['start_time'] && $row['end_time']) {
        $start = new DateTime($row['start_time']);
        $end = new DateTime($row['end_time']);
        $interval = $start->diff($end);
        $hours = $interval->h;
        $minutes = $interval->i;
        $totalHoursDecimal = $hours + ($minutes / 60);
    }

    $staffCount = intval($row['staff_count']);
    if ($staffCount < 1) $staffCount = 1;

    if ($row['final_price'] !== null) {
        $finalPrice = $row['final_price'];
    } else {
        $basePrice = $row['service_price'] * $totalHoursDecimal * $staffCount;
        $finalPrice = max(0, $basePrice - ($row['discount_amount'] ?? 0));
    }

    if ($row['is_paid']) {
        $paidTotal += $finalPrice;
    } else {
        $pendingTotal += $finalPrice;
    }
}
$grandTotal = $paidTotal + $pendingTotal;
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Bookings</title>
  <link rel="icon" type="image/png" href="assets/logo.png" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    /* --- General Page --- */
    body { background: #ffffff; color: #30232d; font-family: 'Segoe UI', sans-serif; }
    h2 { color: #30232d; font-weight: 700; margin-bottom: 1rem; }
    h5 { color: #30232d; font-weight: 600; }

    /* --- Buttons --- */
    .btn-primary, .btn-success, .btn-warning, .btn-danger, .btn-info {
        border-radius: 5px;
        font-weight: 600;
    }
    .btn-primary { background-color: #d55053; border-color: #d55053; color: #fff; }
    .btn-primary:hover { background-color: #fae9d7; color: #d55053; border-color: #d55053; }
    .btn-warning { background-color: #f1c095; border-color: #f1c095; color: #30232d; }
    .btn-warning:hover { background-color: #fae9d7; color: #30232d; }
    .btn-success { background-color: #28a745; border-color: #28a745; }
    .btn-danger { background-color: #d55053; border-color: #d55053; color: #fff; }
    .btn-danger:hover { background-color: #fae9d7; color: #d55053; }

    /* --- Forms / Filters --- */
    .form-control, .form-select {
        background-color: #fae9d7;
        color: #30232d;
        border: 1px solid #f1c095;
        border-radius: 5px;
    }
    .form-control::placeholder { color: #30232d; opacity: 0.7; }

    /* --- Table --- */
    .table thead th {
        background-color: #f1c095;
        color: #30232d;
        font-weight: 600;
        text-align: center;
        vertical-align: middle;
    }
    .table tbody tr:nth-child(odd) { background-color: #fae9d7; }
    .table tbody tr:nth-child(even) { background-color: #ffffff; }
    .table tbody tr:hover { background-color: #d55053; color: #fff; }
    .table td, .table th { vertical-align: middle; text-align: center; }

    .badge-paid { background-color: #d55053; color: #fff; font-weight: 600; }

    /* --- Summary Cards --- */
    .summary-card {
        border: 1px solid #f1c095;
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 1rem;
        text-align: center;
        background: #fae9d7;
    }
    .summary-card h3 { color: #d55053; font-weight: 700; }
    .summary-card p { margin: 0; color: #30232d; font-weight: 600; }

    /* --- Responsive / Scroll --- */
    .table-responsive { overflow-x: auto; }
    @media (max-width: 768px) {
        .table-responsive table { font-size: 0.85rem; }
        .btn { font-size: 0.75rem; padding: 0.3rem 0.5rem; }
    }

    /* --- Toast --- */
    #toast {
      visibility: hidden;
      min-width: 250px;
      margin-left: -125px;
      background-color: #d55053;
      color: #fff;
      text-align: center;
      border-radius: 5px;
      padding: 12px;
      position: fixed;
      z-index: 1050;
      left: 50%;
      bottom: 30px;
      font-size: 1rem;
      opacity: 0;
      transition: opacity 0.5s, visibility 0.5s;
    }
    #toast.show { visibility: visible; opacity: 1; }
  </style>
</head>
<body class="p-4">

<h2>Bookings <small class="text-muted">Manage and track all client bookings</small></h2>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
  <div class="mb-2">
    <a href="add-booking.php" class="btn btn-primary">+ Add Booking</a>
    <a href="index.php" class="btn btn-warning ml-2">Back to Dashboard</a>
    <a href="book-reports.php" class="btn btn-info ml-2">📊 Payment Report</a>
  </div>

  <div class="d-flex flex-wrap align-items-center mb-2">
    <input type="text" id="searchName" class="form-control form-control-sm mr-2 mb-2" placeholder="Search by Client Name" />
    <select id="statusFilter" class="form-select form-select-sm mr-2 mb-2">
      <option value="">All Statuses</option>
      <option value="pending">Pending</option>
      <option value="completed">Completed</option>
      <option value="cancelled">Cancelled</option>
      <option value="in progress">In Progress</option>
    </select>
    <input type="date" id="dateStart" class="form-control form-control-sm mr-2 mb-2" />
    <input type="date" id="dateEnd" class="form-control form-control-sm mr-2 mb-2" />
    <button class="btn btn-warning btn-sm mr-2 mb-2" id="clearFiltersBtn">✖ Clear Filters</button>
    <button class="btn btn-primary btn-sm mb-2" onclick="window.print()">🖨 Print</button>
  </div>
</div>

<?php if (empty($bookings)): ?>
  <div class="alert alert-info">No bookings found.</div>
<?php else: ?>
  <div class="table-responsive">
    <table class="table table-bordered" id="bookingsTable">
      <thead>
        <tr>
          <th>ID</th>
          <th>Customer</th>
          <th>Service</th>
          <th>Booking Date</th>
          <th>Start</th>
          <th>End</th>
          <th>Total Hours</th>
          <th>Staff Count</th>
          <th>Assigned Staff</th>
          <th>Status</th>
          <th>Paid</th>
          <th>Final Price</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($bookings as $b):
            $totalHoursDecimal = 0;
            $totalHoursDisplay = '';
            if ($b['start_time'] && $b['end_time']) {
                $start = new DateTime($b['start_time']);
                $end = new DateTime($b['end_time']);
                $interval = $start->diff($end);
                $hours = $interval->h;
                $minutes = $interval->i;
                $totalHoursDecimal = $hours + ($minutes / 60);
                $totalHoursDisplay = "{$hours}h {$minutes}m";
            }
            $staffCount = intval($b['staff_count']);
            if ($staffCount < 1) $staffCount = 1;
            if ($b['final_price'] !== null) {
                $finalPrice = $b['final_price'];
            } else {
                $basePrice = $b['service_price'] * $totalHoursDecimal * $staffCount;
                $finalPrice = max(0, $basePrice - ($b['discount_amount'] ?? 0));
            }
        ?>
        <tr id="booking-row-<?= $b['id'] ?>">
          <td><?= $b['id'] ?></td>
          <td><?= htmlspecialchars($b['customer_name']) ?></td>
          <td><?= htmlspecialchars($b['service_name']) ?></td>
          <td class="booking-date"><?= htmlspecialchars($b['booking_date']) ?></td>
          <td><?= htmlspecialchars($b['start_time'] ?? '') ?></td>
          <td><?= htmlspecialchars($b['end_time'] ?? '') ?></td>
          <td><?= $totalHoursDisplay ?></td>
          <td><?= $staffCount ?></td>
          <td><?= htmlspecialchars($b['assigned_staff'] ?: 'Unassigned') ?></td>
          <td class="booking-status"><?= htmlspecialchars(strtolower($b['status'] ?? '')) ?></td>
          <td class="paid-status"><?= $b['is_paid'] ? '<span class="badge badge-paid">Yes</span>' : '<span class="badge badge-warning">No</span>' ?></td>
          <td><?= number_format($finalPrice, 2) ?></td>
          <td>
            <a href="edit-booking.php?id=<?= $b['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
            <a href="print-invoice.php?booking_id=<?= $b['id'] ?>" target="_blank" class="btn btn-info btn-sm">Print</a>
            <?php if (!$b['is_paid']): ?>
              <button class="btn btn-success btn-sm mark-paid-btn" data-id="<?= $b['id'] ?>">Mark Paid</button>
            <?php endif; ?>
            <button class="btn btn-danger btn-sm delete-booking-btn" data-id="<?= $b['id'] ?>" data-customer="<?= htmlspecialchars($b['customer_name']) ?>">Delete</button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="11" class="text-right">Total Final Price:</th>
          <th>AED <?= number_format($grandTotal, 2) ?></th>
          <th></th>
        </tr>
      </tfoot>
    </table>
  </div>

  <!-- Collection Summary -->
  <div class="d-flex flex-wrap mt-4">
    <div class="summary-card col-md-3 mr-2">
      <h3><?= number_format($grandTotal, 2) ?></h3>
      <p>Grand Total (AED)</p>
    </div>
    <div class="summary-card col-md-3 mr-2">
      <h3><?= number_format($paidTotal, 2) ?></h3>
      <p>Total Paid (AED)</p>
    </div>
    <div class="summary-card col-md-3">
      <h3><?= number_format($pendingTotal, 2) ?></h3>
      <p>Total Pending (AED)</p>
    </div>
  </div>

  <!-- Pagination -->
  <?php if ($totalPages > 1): ?>
    <nav aria-label="Page navigation">
      <ul class="pagination justify-content-center mt-4">
        <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
          <a class="page-link" href="?page=<?= $currentPage - 1 ?>">Previous</a>
        </li>
        <?php for ($i=1; $i<=$totalPages; $i++): ?>
          <li class="page-item <?= $i==$currentPage?'active':'' ?>"><a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a></li>
        <?php endfor; ?>
        <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
          <a class="page-link" href="?page=<?= $currentPage + 1 ?>">Next</a>
        </li>
      </ul>
    </nav>
  <?php endif; ?>

<?php endif; ?>

<!-- Delete Modal -->
<div class="modal fade" id="deleteBookingModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content bg-white border" style="border-color: #f1c095;">
      <div class="modal-header">
        <h5 class="modal-title text-30232d">Confirm Delete</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body text-30232d">
        Are you sure you want to delete booking for <strong id="deleteCustomerName"></strong>?
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-warning" data-dismiss="modal">Cancel</button>
        <button type="button" id="confirmDeleteBtn" class="btn btn-danger">Delete</button>
      </div>
    </div>
  </div>
</div>

<div id="toast"></div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(function(){
    function showToast(message,type='info'){
        const toast = $('#toast');
        toast.text(message);
        toast.css('background-color', type==='success'?'#28a745':type==='error'?'#d55053':'#333');
        toast.addClass('show');
        setTimeout(()=>{toast.removeClass('show');},3000);
    }

    // Mark Paid
    $('.mark-paid-btn').click(function(){
        const bookingId = $(this).data('id'); const btn=$(this);
        if(!confirm('Mark this booking as paid?')) return;
        btn.prop('disabled',true).text('Processing...');
        $.post('',{mark_paid_id:bookingId},function(res){
            if(res.success){
                const row=$('#booking-row-'+bookingId);
                row.find('.paid-status').html('<span class="badge badge-paid">Yes</span>');
                btn.replaceWith('<span class="badge badge-paid">Paid</span>');
                showToast(res.message,'success');
                $('#totalPaidAmount').text('AED '+res.paidTotal);
                $('#totalPendingAmount').text('AED '+res.pendingTotal);
                $('#grandTotalAmount').text('AED '+res.grandTotal);
            }else{showToast(res.message||'Failed','error');btn.prop('disabled',false).text('Mark Paid');}
        },'json').fail(()=>{showToast('Server error','error');btn.prop('disabled',false).text('Mark Paid');});
    });

    // Delete
    let deleteBookingId=null;
    $('.delete-booking-btn').click(function(){
        deleteBookingId=$(this).data('id');
        $('#deleteCustomerName').text($(this).data('customer'));
        $('#deleteBookingModal').modal('show');
    });
    $('#confirmDeleteBtn').click(function(){
        if(!deleteBookingId) return;
        const btn=$(this); btn.prop('disabled',true).text('Deleting...');
        $.post('',{delete_booking_id:deleteBookingId},function(res){
            if(res.success){$('#booking-row-'+deleteBookingId).fadeOut(()=>$(this).remove());$('#deleteBookingModal').modal('hide');showToast(res.message,'success');}
            else{showToast(res.message||'Failed','error');}
            btn.prop('disabled',false).text('Delete');
        },'json').fail(()=>{showToast('Server error','error');btn.prop('disabled',false).text('Delete');});
    });

    // Filters
    function filterTable(){
        const s=$('#searchName').val().toLowerCase(),
              st=$('#statusFilter').val(),
              d1=$('#dateStart').val(),
              d2=$('#dateEnd').val();
        $('#bookingsTable tbody tr').each(function(){
            const r=$(this),
                  cname=r.find('td:nth-child(2)').text().toLowerCase(),
                  status=r.find('.booking-status').text().toLowerCase(),
                  date=r.find('.booking-date').text();
            let show=true;
            if(s&&!cname.includes(s)) show=false;
            if(st&&status!==st) show=false;
            if(d1&&date<d1) show=false;
            if(d2&&date>d2) show=false;
            r.toggle(show);
        });
    }
    $('#searchName,#statusFilter,#dateStart,#dateEnd').on('input change',filterTable);
    $('#clearFiltersBtn').click(()=>{ $('#searchName,#statusFilter,#dateStart,#dateEnd').val(''); filterTable(); });
});
</script>
</body>
</html>