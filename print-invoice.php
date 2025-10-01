<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$bookingId = intval($_GET['booking_id'] ?? 0);
if ($bookingId <= 0) {
    die("Invalid booking ID.");
}

$stmt = $pdo->prepare("
    SELECT 
        b.*, 
        c.name AS customer_name, 
        s.name AS service_name, 
        s.price AS service_price
    FROM bookings b
    JOIN customers c ON b.customer_id = c.id
    JOIN services s ON b.service_id = s.id
    WHERE b.id = ?
    LIMIT 1
");
$stmt->execute([$bookingId]);
$booking = $stmt->fetch();

if (!$booking) {
    die("Booking not found.");
}

$discountAmount = 0;
if (!empty($booking['voucher_code'])) {
    $voucherStmt = $pdo->prepare("SELECT discount_amount FROM vouchers WHERE code = ? LIMIT 1");
    $voucherStmt->execute([$booking['voucher_code']]);
    $voucher = $voucherStmt->fetch();
    if ($voucher) {
        $discountAmount = (float)$voucher['discount_amount'];
    }
}

$totalHoursDecimal = 0;
$totalHoursDisplay = '';
if ($booking['start_time'] && $booking['end_time']) {
    $start = new DateTime($booking['start_time']);
    $end = new DateTime($booking['end_time']);
    $interval = $start->diff($end);
    $hours = $interval->h;
    $minutes = $interval->i;
    $totalHoursDecimal = $hours + ($minutes / 60);
    $totalHoursDisplay = "{$hours}h {$minutes}m";
}

$staffCount = 1;
$staffCountStmt = $pdo->prepare("SELECT COUNT(DISTINCT st.id) AS count FROM staff_schedule ss JOIN staff st ON ss.staff_id = st.id WHERE ss.booking_id = ?");
$staffCountStmt->execute([$bookingId]);
$staffCountRow = $staffCountStmt->fetch();
if ($staffCountRow && $staffCountRow['count'] > 0) {
    $staffCount = (int)$staffCountRow['count'];
}

if ($booking['final_price'] !== null) {
    $finalPrice = $booking['final_price'];
} else {
    $basePrice = $booking['service_price'] * $totalHoursDecimal * $staffCount;
    $finalPrice = max(0, $basePrice - $discountAmount);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Voucher Receipt - Booking #<?= htmlspecialchars($booking['id']) ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
@page {
  size: landscape;
  margin: 8mm;
}
@media print {
  .no-print {
    display: none;
  }
}
</style>
</head>
<body class="bg-white text-black p-6 font-sans">

<div class="border border-black p-6 max-w-full shadow-lg">
  
  <!-- Header with Logo -->
  <div class="flex justify-between items-center border-b border-black pb-2 mb-3">
    <div>
      <h1 class="text-2xl font-bold uppercase">Al Thabitah Cleaning Services and Building Maintenance LLc</h1>
      <p class="text-sm">Al Kaabi building 103 Al Rashidiya 2 Ajman UAE, 052-822-4750</p>
    </div>
    <div class="text-right">
      <p class="text-sm">Receipt No.</p>
      <p class="text-lg font-bold">#<?= htmlspecialchars($booking['id']) ?></p>
    </div>
  </div>

  <!-- Customer & Booking Info -->
  <div class="grid grid-cols-2 gap-4 text-sm mb-4">
    <div>
      <p><span class="font-semibold">Customer:</span> <?= htmlspecialchars($booking['customer_name']) ?></p>
      <p><span class="font-semibold">Service:</span> <?= htmlspecialchars($booking['service_name']) ?></p>
      <p><span class="font-semibold">Staff Assigned:</span> <?= $staffCount ?></p>
    </div>
    <div>
      <p><span class="font-semibold">Date:</span> <?= htmlspecialchars($booking['booking_date']) ?></p>
      <p><span class="font-semibold">Time:</span> <?= htmlspecialchars($booking['start_time']) ?> - <?= htmlspecialchars($booking['end_time']) ?> (<?= $totalHoursDisplay ?>)</p>
      <?php if (!empty($booking['voucher_code'])): ?>
        <p><span class="font-semibold">Voucher Code:</span> <?= htmlspecialchars($booking['voucher_code']) ?></p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Table -->
  <table class="w-full border-collapse text-sm mb-4">
    <thead>
      <tr class="bg-gray-200">
        <th class="border border-black p-1 text-left">Description</th>
        <th class="border border-black p-1 text-center">Hours</th>
        <th class="border border-black p-1 text-right">Amount (AED)</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td class="border border-black p-1"><?= htmlspecialchars($booking['service_name']) ?></td>
        <td class="border border-black p-1 text-center"><?= $totalHoursDecimal ?></td>
        <td class="border border-black p-1 text-right"><?= number_format($booking['service_price'] * $totalHoursDecimal * $staffCount, 2) ?></td>
      </tr>
      <?php if ($discountAmount > 0): ?>
      <tr class="bg-gray-50">
        <td class="border border-black p-1">Discount</td>
        <td class="border border-black p-1 text-center">-</td>
        <td class="border border-black p-1 text-right">-<?= number_format($discountAmount, 2) ?></td>
      </tr>
      <?php endif; ?>
    </tbody>
    <tfoot>
      <tr class="bg-gray-200 font-bold">
        <td colspan="2" class="border border-black p-1 text-right">Total</td>
        <td class="border border-black p-1 text-right"><?= number_format($finalPrice, 2) ?></td>
      </tr>
    </tfoot>
  </table>

  <!-- Footer -->
  <div class="flex justify-between items-center mt-3 text-sm">
    <span class="italic">Thank you for choosing us!</span>
    <div class="w-40 text-center border-t border-black pt-1 italic">Authorized Signature</div>
  </div>

  <!-- Print Button -->
  <div class="text-center mt-4 no-print">
    <button onclick="window.print()" class="bg-black text-white px-4 py-2 rounded hover:bg-gray-800">Print Receipt</button>
  </div>

</div>

</body>
</html>
