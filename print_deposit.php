<?php
require 'db.php';

$deposit_id = intval($_GET['id'] ?? 0);
if (!$deposit_id) {
    echo "Invalid deposit ID.";
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM deposits WHERE id = ?");
$stmt->execute([$deposit_id]);
$deposit = $stmt->fetch();

if (!$deposit) {
    echo "Deposit not found.";
    exit();
}

// Decode contract JSON for pretty display
function prettyPrintContract($json) {
    $arr = json_decode($json, true);
    if (!$arr) return '';
    $lines = [];
    foreach ($arr as $contract) {
        $name = htmlspecialchars($contract['name'] ?? '');
        $amt = number_format(floatval($contract['amount'] ?? 0), 2);
        $lines[] = "$name: AED $amt";
    }
    return implode("<br>", $lines);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Deposit Details - <?= htmlspecialchars($deposit['deposit_date']) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700&display=swap');

    body {
      font-family: 'Montserrat', Arial, sans-serif;
      background: #1e1e2f;
      color: #c0c0c0;
      margin: 0;
      padding: 30px;
    }

    .print-container {
      max-width: 720px;
      margin: 0 auto;
      background-color: #2a2f4a;
      border-radius: 12px;
      box-shadow: 0 0 25px rgba(255, 203, 116, 0.4);
      padding: 40px 50px 60px;
      color: #fff;
      position: relative;
    }

    h1, h2 {
      text-align: center;
      margin-bottom: 0.5rem;
      font-weight: 700;
    }
    h1 {
      font-size: 2.2rem;
      letter-spacing: 2px;
    }
    h2 {
      font-size: 1.6rem;
      color: #ffcb74;
      margin-bottom: 1.5rem;
    }

    table {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0 12px;
      font-size: 1.1rem;
    }

    th, td {
      padding: 14px 18px;
      vertical-align: top;
    }

    th {
      background-color: #3a3f58;
      color: #ffdb87;
      text-align: left;
      border-radius: 10px 0 0 10px;
      font-weight: 700;
      width: 40%;
      border-left: 6px solid #FFCB74;
      user-select: none;
    }

    td {
      background-color: #222843;
      border-radius: 0 10px 10px 0;
      color: #dcdcdc;
      word-break: break-word;
    }

    .print-btn {
      display: block;
      margin: 40px auto 0;
      background-color: #FFCB74;
      border: none;
      color: #222843;
      font-weight: 700;
      font-size: 1.15rem;
      padding: 14px 0;
      width: 100%;
      max-width: 280px;
      border-radius: 8px;
      cursor: pointer;
      transition: background-color 0.3s ease;
    }
    .print-btn:hover {
      background-color: #e6b85a;
    }

    /* Deposited circular stamp */
    .stamp {
      position: absolute;
      top: 20px;
      right: 25px;
      width: 130px;
      height: 130px;
      border: 6px solid #FFCB74;
      border-radius: 50%;
      color: #FFCB74;
      font-weight: 900;
      font-size: 1.9rem;
      text-align: center;
      line-height: 120px;
      text-transform: uppercase;
      letter-spacing: 3px;
      transform: rotate(-15deg);
      box-shadow: 0 0 15px rgba(255, 203, 116, 0.6);
      user-select: none;
      pointer-events: none;
      font-family: 'Montserrat', Arial, sans-serif;
      z-index: 10;
    }

    @media print {
      body {
        background: #fff !important;
        color: #000 !important;
        padding: 0;
      }
      .print-container {
        box-shadow: none !important;
        border-radius: 0 !important;
        padding: 0 !important;
        margin: 0 auto !important;
        max-width: 100% !important;
        background: transparent !important;
        color: #000 !important;
        position: relative;
      }
      .print-btn {
        display: none !important;
      }
      /* Watermark behind everything */
      body::before {
        content: "CONFIDENTIAL";
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%) rotate(-45deg);
        font-size: 7rem;
        color: rgba(255, 203, 116, 0.08);
        font-weight: 900;
        letter-spacing: 15px;
        white-space: nowrap;
        pointer-events: none;
        user-select: none;
        z-index: 0;
      }
      .stamp {
        box-shadow: none;
        color: rgba(255, 203, 116, 0.6);
        border-color: rgba(255, 203, 116, 0.6);
      }
    }
  </style>
  <script>
    function doPrint() {
      window.print();
    }
  </script>
</head>
<body>
  <div class="print-container shadow">
    <div class="stamp">DEPOSITED</div>

    <h1>Deposit Details</h1>
    <h2>Date: <?= htmlspecialchars($deposit['deposit_date']) ?></h2>

    <table>
      <tr>
        <th>Contract Details</th>
        <td><?= prettyPrintContract($deposit['contract_name']) ?></td>
      </tr>
      <tr>
        <th>Total Deposit</th>
        <td>AED <?= number_format($deposit['total_deposit'], 2) ?></td>
      </tr>
      <tr>
        <th>Part Time Cash</th>
        <td>AED <?= number_format($deposit['part_time_cash'], 2) ?></td>
      </tr>
      <tr>
        <th>Deposit Cash</th>
        <td>AED <?= number_format($deposit['deposit_cash'], 2) ?></td>
      </tr>
      <tr>
        <th>Contract Amount</th>
        <td>AED <?= number_format($deposit['contract_amount'], 2) ?></td>
      </tr>
      <tr>
        <th>Deposit Less Amount</th>
        <td>AED <?= number_format($deposit['deposit_less_amount'], 2) ?></td>
      </tr>
      <tr>
        <th>Extra Deposit</th>
        <td>AED <?= number_format($deposit['extra_deposit'], 2) ?></td>
      </tr>
      <tr>
        <th>Remarks</th>
        <td><?= nl2br(htmlspecialchars($deposit['remarks'])) ?></td>
      </tr>
    </table>

    <button class="print-btn" onclick="doPrint()">Print Deposit</button>
  </div>
</body>
</html>
