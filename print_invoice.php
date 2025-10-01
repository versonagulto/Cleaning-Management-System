<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    die("Invalid invoice ID.");
}

$stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
$stmt->execute([$id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    die("Invoice not found.");
}

$stmtServices = $pdo->prepare("SELECT * FROM invoice_services WHERE invoice_id = ?");
$stmtServices->execute([$id]);
$services = $stmtServices->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Invoice <?= htmlspecialchars($invoice['invoice_no']) ?></title>
<style>
  @import url('https://fonts.googleapis.com/css2?family=Roboto&display=swap');
  body {
    font-family: 'Roboto', sans-serif;
    background: #fff;
    color: #222;
    margin: 0;
    padding: 30px;
  }
  .invoice-container {
    max-width: 900px;
    margin: auto;
    border: 1px solid #ddd;
    padding: 40px;
    box-shadow: 0 0 10px rgba(0,0,0,0.05);
    background: #fff;
  }
  header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 30px;
  }
  header img {
    max-width: 150px;
  }
  header .company-info {
    text-align: right;
    font-size: 14px;
    color: #555;
  }
  h1 {
    color: #ffcb74;
    font-size: 28px;
    margin-bottom: 20px;
  }
  .invoice-meta div {
    margin-bottom: 5px;
  }
  .invoice-meta .trn {
    font-weight: bold;
  }
  .client-info {
    margin-top: 30px;
    margin-bottom: 30px;
  }
  .client-info h2 {
    font-size: 18px;
    margin-bottom: 5px;
  }
  table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 30px;
  }
  table thead {
    background: #ffcb74;
  }
  table th, table td {
    padding: 10px;
    border: 1px solid #ddd;
  }
  .amount, .rate {
    text-align: right;
  }
  .totals {
    float: right;
    width: 300px;
    margin-bottom: 50px;
  }
  .totals td {
    font-weight: bold;
  }
  .signature {
    text-align: right;
    margin-top: 60px;
  }
  .signature div {
    margin-top: 40px;
    border-top: 1px solid #bbb;
    width: 200px;
    margin-left: auto;
    padding-top: 8px;
    font-weight: 600;
  }
  footer {
    margin-top: 60px;
    text-align: center;
    font-size: 12px;
    color: #999;
    border-top: 1px solid #eee;
    padding-top: 15px;
  }
  footer div {
    background: #ffcb74;
    padding: 15px 20px;
    color: #111;
    border-radius: 6px;
  }
  footer a {
    color: #111;
    text-decoration: none;
  }
  .btn-print {
    display: inline-block;
    background: #ffcb74;
    color: #111;
    border: none;
    padding: 10px 20px;
    font-weight: bold;
    cursor: pointer;
    margin-bottom: 20px;
  }
  .btn-print:hover {
    background: #e6b95e;
  }

  @media print {
    body {
      margin: 0;
      padding: 0;
      background: #fff;
    }
    .btn-print {
      display: none;
    }
    .invoice-container {
      box-shadow: none;
      border: 1px solid #ddd;
      padding: 40px;
      max-width: 100%;
      page-break-after: avoid;
    }
    header img {
      max-width: 150px;
    }
    header .company-info, .invoice-meta div, .client-info h2, .client-info div {
      color: #555;
    }
    table thead {
      background: #ffcb74 !important;
      -webkit-print-color-adjust: exact;
    }
    table th, table td {
      border: 1px solid #ddd;
    }
    footer div {
      background: #ffcb74 !important;
      color: #111 !important;
      -webkit-print-color-adjust: exact;
    }
  }
</style>
</head>
<body>

<div class="invoice-container">
  <button class="btn-print" onclick="window.print()">Print Invoice</button>

  <header>
    <img src="assets/logo.png" alt="Company Logo">
    <div class="company-info">
      <strong>Al Thabitah Cleaning Services and Building Maintenance LLC</strong><br>
      Ajman Al Rashidiya 2<br>
      Al Kaabi building Flat 103<br>
      Phone: +971 55 656 5584
    </div>
  </header>

  <h1>INVOICE</h1>

  <div class="invoice-meta">
    <div><strong>Invoice #:</strong> <?= htmlspecialchars($invoice['invoice_no']) ?></div>
    <div class="trn"><strong>TRN:</strong> <?= htmlspecialchars($invoice['trn']) ?></div>
    <div><strong>Invoice Date:</strong> <?= htmlspecialchars($invoice['invoice_date']) ?></div>
    <div><strong>Due Date:</strong> <?= htmlspecialchars($invoice['due_date']) ?></div>
    <div><strong>Status:</strong> <?= htmlspecialchars($invoice['status']) ?></div>
  </div>

  <div class="client-info">
    <h2>Billed To:</h2>
    <div><?= htmlspecialchars($invoice['client_name']) ?></div>
  </div>

  <table>
    <thead>
      <tr>
        <th>Description</th>
        <th>Hours</th>
        <th class="rate">Rate per Hour (AED)</th>
        <th class="amount">Amount (AED)</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($services): ?>
        <?php foreach ($services as $srv): ?>
          <tr>
            <td><?= htmlspecialchars($srv['description']) ?></td>
            <td><?= htmlspecialchars($srv['hours']) ?></td>
            <td class="rate"><?= number_format($srv['amount'] / max($srv['hours'], 1), 2) ?></td>
            <td class="amount"><?= number_format($srv['amount'], 2) ?></td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr><td colspan="4" style="text-align:center;">No services listed.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>

  <table class="totals">
    <tr>
      <td>Subtotal:</td>
      <td class="amount"><?= number_format($invoice['total_amount'], 2) ?></td>
    </tr>
    <tr>
      <td>VAT</td>
      <td class="amount">5%</td>
    </tr>
    <tr>
      <td>Total:</td>
      <td class="amount"><?= number_format($invoice['total_amount'], 2) ?></td>
    </tr>
  </table>

  <div class="signature">
    <div>Authorized Signature</div>
    <p>_______________________</p>
  </div>

  <footer>
    <div>
      <strong>Al Thabitah Cleaning Services and Building Maintenance LLC</strong><br>
      Email: <a href="mailto:althabitah.ajman@gmail.com">althabitah.ajman@gmail.com</a> &nbsp;|&nbsp;
      Website: <a href="https://www.althabitah.com" target="_blank">www.althabitah.com</a> &nbsp;|&nbsp;
      Phone: <a href="tel:+971561652741">056 165 2741</a>, 
      <a href="tel:+971543379025">054 337 9025</a>, 
      <a href="tel:+97167074034">06 707 4034</a>
      <br>
      <small style="display:block; margin-top:8px;">Thank you for your business! If you have any questions about this invoice, please contact us.</small>
    </div>
  </footer>
</div>

</body>
</html>
