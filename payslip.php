<?php
require 'db.php';

$employee_id = $_GET['employee_id'] ?? null;
$month = $_GET['month'] ?? null;

if (!$employee_id || !$month) {
    die("Invalid payslip request.");
}

$sql = "SELECT p.*, e.name, e.emp_code, e.department, e.designation, e.join_date 
        FROM payroll p 
        JOIN employees e ON p.employee_id = e.id 
        WHERE p.employee_id = ? AND p.month = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$employee_id, $month]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    die("Payslip not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Payslip - <?= htmlspecialchars($row['name']) ?></title>
<style>
  @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap');

  body {
    font-family: 'Inter', Arial, sans-serif;
    background: #f7f9fc;
    margin: 20px 0; /* reduced */
    color: #2c3e50;
  }

  .payslip-container {
    max-width: 720px;
    background: #fff;
    margin: 0 auto;
    padding: 20px 25px; /* reduced padding */
    border-radius: 10px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    position: relative;
    overflow: hidden;
    page-break-inside: avoid; /* keep on one page */
  }

  .watermark {
    position: absolute;
    top: 45%;
    left: 25%;
    font-size: 90px;
    font-weight: 900;
    color: rgba(200, 200, 200, 0.15);
    transform: rotate(-30deg);
    user-select: none;
    pointer-events: none;
    z-index: 0;
  }

  .header {
    text-align: center;
    margin-bottom: 20px; /* reduced */
    position: relative;
    z-index: 1;
  }

  .header img {
    max-width: 120px; /* smaller logo */
    margin-bottom: 12px;
    height: auto;
  }

  .header h2 {
    font-weight: 700;
    font-size: 24px; /* smaller font */
    margin-bottom: 4px;
    color: #34495e;
  }

  .header p {
    font-size: 14px; /* smaller font */
    color: #7f8c8d;
    margin: 0;
  }

  .section-title {
    font-size: 16px; /* smaller font */
    font-weight: 600;
    padding: 10px 12px; /* less padding */
    background-color: #ecf0f1;
    color: #34495e;
    margin-top: 25px; /* tighter */
    border-radius: 6px;
  }

  .row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0; /* less vertical padding */
    border-bottom: 1px solid #e1e8ed;
    font-size: 13px; /* smaller font */
  }

  .row:last-child {
    border-bottom: none;
  }

  .row span:first-child {
    font-weight: 600;
    color: #34495e;
    min-width: 160px; /* slightly narrower */
  }

  .row.net-salary {
    font-weight: 700;
    font-size: 15px; /* slightly smaller */
    color: #27ae60;
  }

  .print-btn {
    display: block;
    background-color: #27ae60;
    color: white;
    border: none;
    padding: 10px 20px;
    margin: 20px auto 10px;
    font-size: 14px;
    border-radius: 6px;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(39, 174, 96, 0.4);
    transition: background-color 0.3s ease;
    width: 160px;
  }

  .print-btn:hover {
    background-color: #219150;
  }

  .signatures {
    display: flex;
    justify-content: space-between;
    margin-top: 40px; /* reduced margin */
    gap: 15px;
  }

  .sign-box {
    flex: 1;
    text-align: center;
    border-top: 2px solid #34495e;
    padding-top: 8px; /* reduced padding */
    font-weight: 600;
    font-size: 13px;
    color: #34495e;
    user-select: none;
  }

  .footer {
    text-align: center;
    margin-top: 30px; /* reduced margin */
    font-size: 12px;
    color: #95a5a6;
    user-select: none;
  }

  @media print {
    body {
      margin: 0;
      background: white;
    }
    .print-btn {
      display: none;
    }
    .watermark {
      opacity: 0.1;
    }
    .payslip-container {
      box-shadow: none;
      border-radius: 0;
      margin: 0;
      padding: 15px 20px;
      max-width: 100%;
      page-break-inside: avoid;
    }
  }
</style>
</head>
<body>

<div class="payslip-container">
    <div class="watermark">Confidential</div>

    <div class="header">
        <img src="assets/1.png" alt="Company Logo" />
        <h2>Employee Payslip</h2>
        <p><strong>Month:</strong> <?= htmlspecialchars($month) ?></p>
    </div>

    <button class="print-btn" onclick="window.print()">Print Payslip</button>

    <div class="section-title">Employee Details</div>
    <div class="row"><span>Name:</span> <?= htmlspecialchars($row['name']) ?></div>
    <div class="row"><span>Employee Code:</span> <?= htmlspecialchars($row['emp_code']) ?></div>
    <div class="row"><span>Department:</span> <?= htmlspecialchars($row['department']) ?></div>
    <div class="row"><span>Designation:</span> <?= htmlspecialchars($row['designation']) ?></div>
    <div class="row"><span>Joining Date:</span> <?= date('d M Y', strtotime($row['join_date'])) ?></div>

    <div class="section-title">Salary Breakdown</div>
    <div class="row"><span>Basic Salary:</span> AED <?= number_format($row['basic_salary'], 2) ?></div>
    <div class="row"><span>Others (Allowances etc.):</span> AED <?= number_format($row['others'], 2) ?></div>
    <div class="row"><span>Deductions:</span> AED <?= number_format($row['deductions'], 2) ?></div>
    <div class="row"><span>Loan Deduction:</span> AED <?= number_format($row['loan_deduction'], 2) ?></div>
    <div class="row"><span>Overtime Amount:</span> AED <?= number_format($row['overtime_amount'], 2) ?></div>
    <div class="row net-salary"><span>Net Salary:</span> AED <?= number_format($row['net_salary'], 2) ?></div>

    <div class="signatures">
        <div class="sign-box">Employee Signature</div>
        <div class="sign-box">HR/Manager Signature</div>
        <div class="sign-box">Operation Manager Signature</div>
    </div>

    <div class="footer">
        <p>HRM System • Payroll generated on <?= date('d M Y') ?></p>
    </div>
</div>

</body>
</html>
