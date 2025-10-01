<div class="sidebar">
  <h3 class="text-center text-white">Cleaning Co.</h3>
  <a href="index.php" <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'class="active"' : '' ?>>Dashboard</a>
  <a href="customers.php" <?= basename($_SERVER['PHP_SELF']) == 'customers.php' ? 'class="active"' : '' ?>>Customers</a>
  <a href="services.php" <?= basename($_SERVER['PHP_SELF']) == 'services.php' ? 'class="active"' : '' ?>>Services</a>
  <a href="bookings.php" <?= basename($_SERVER['PHP_SELF']) == 'bookings.php' ? 'class="active"' : '' ?>>Bookings</a>
  <a href="payments.php" <?= basename($_SERVER['PHP_SELF']) == 'payments.php' ? 'class="active"' : '' ?>>Payments</a>
  <a href="reports.php" <?= basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'class="active"' : '' ?>>Reports</a>
  <a href="logout.php">Logout</a>
</div>
