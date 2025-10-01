<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    die("Invalid expense ID.");
}

$stmt = $pdo->prepare("SELECT * FROM expenses WHERE id = ?");
$stmt->execute([$id]);
$expense = $stmt->fetch();

if (!$expense) {
    die("Expense not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Print Expense <?= htmlspecialchars($expense['expense_no']) ?></title>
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

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header img {
            max-width: 140px;
            margin-bottom: 15px;
        }

        .header h2 {
            color: #FFCB74;
            font-weight: 700;
            letter-spacing: 2px;
            font-size: 2rem;
            margin: 0;
        }

        .divider {
            height: 3px;
            width: 110px;
            background-color: #FFCB74;
            margin: 15px auto 30px;
            border-radius: 3px;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 14px;
            font-size: 1.05rem;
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

        .totals th, .totals td {
            background-color: #ffdb87;
            color: #222843;
            font-weight: 800;
            font-size: 1.2rem;
        }

        .authorized {
            margin-top: 70px;
            text-align: right;
            font-weight: 600;
            position: relative;
            display: inline-block;
        }

        .authorized .line {
            display: inline-block;
            border-top: 2px solid #ffcb74;
            width: 230px;
            margin-top: 48px;
        }

        .authorized p {
            margin-top: 8px;
            font-size: 0.95rem;
            color: #ffc;
        }

        .stamp {
            position: absolute;
            top: -60px;
            right: -50px;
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
        }

        .print-btn {
            display: block;
            margin: 50px auto 0;
            background-color: #FFCB74;
            border: none;
            color: #222843;
            font-weight: 700;
            font-size: 1.15rem;
            padding: 16px 0;
            width: 100%;
            max-width: 320px;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .print-btn:hover {
            background-color: #e6b85a;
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
            }
            .print-btn {
                display: none !important;
            }
            body::before {
                content: "EXPENSES";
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
        <div class="header">
            <img src="assets/1.png" alt="Company Logo" />
            <h2>Expense Voucher</h2>
            <div class="divider"></div>
        </div>

        <table>
            <tr><th>Reference Number</th><td><?= htmlspecialchars($expense['expense_no']) ?></td></tr>
            <tr><th>Receipt Number</th><td><?= htmlspecialchars($expense['receipt_no']) ?></td></tr>
            <tr><th>Date</th><td><?= htmlspecialchars($expense['expense_date']) ?></td></tr>
            <tr><th>Description</th><td><?= nl2br(htmlspecialchars($expense['details'])) ?></td></tr>
            <tr><th>Subtotal (AED)</th><td><?= number_format($expense['amount'], 2) ?></td></tr>
            <tr><th>VAT (5%)</th><td><?= number_format($expense['vat'], 2) ?></td></tr>
            <tr class="totals"><th>Total (AED)</th><td><?= number_format($expense['total'], 2) ?></td></tr>
        </table>

        <div class="authorized">
            <div class="stamp">PAID</div>
            <div class="line"></div>
            <p>Authorized by</p>
        </div>

        <button class="print-btn" onclick="doPrint()">Print</button>
    </div>
</body>
</html>
