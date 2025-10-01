<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Initialize filter values
$filter = $_GET['filter'] ?? 'month';
$startDate = null;
$endDate = null;
$today = date('Y-m-d');

switch ($filter) {
    case 'yesterday':
        $startDate = date('Y-m-d', strtotime('yesterday'));
        $endDate = $startDate;
        break;
    case 'yearly':
        $startDate = date('Y-01-01');
        $endDate = date('Y-12-31');
        break;
    case 'custom':
        $startDate = $_GET['from_date'] ?? $today;
        $endDate = $_GET['to_date'] ?? $today;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) $startDate = $today;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) $endDate = $today;
        break;
    case 'month':
    default:
        $startDate = date('Y-m-01');
        $endDate = date('Y-m-t');
        $filter = 'month';
        break;
}

// Fetch invoices filtered by date range
$stmt = $pdo->prepare("SELECT * FROM invoices WHERE invoice_date BETWEEN ? AND ? ORDER BY invoice_date DESC");
$stmt->execute([$startDate, $endDate]);
$invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$totalFilteredAmount = 0;
$totalVAT = 0;
foreach ($invoices as $inv) {
    $totalFilteredAmount += $inv['total_amount'];
    $totalVAT += $inv['vat_amount']; // use saved VAT
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Invoices</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
/* Base */
body {
    background: #ffffff;
    color: #30232d;
    font-family:'Segoe UI', sans-serif;
    margin-left: 220px;
    padding: 20px;
}
a { text-decoration: none; }

/* Sidebar */
.sidebar {
    position: fixed; top: 0; left: 0;
    width: 220px; height: 100vh;
    background-color: #fae9d7;
    padding-top: 20px; color: #30232d;
    border-right: 1px solid #f1c095;
}
.sidebar a {
    display: block;
    padding: 12px 20px;
    color: #30232d;
    font-weight: 600;
    border-left: 4px solid transparent;
    transition: all 0.3s;
    border-radius: 0 10px 10px 0;
}
.sidebar a.active, .sidebar a:hover {
    background: #d55053;
    color: #ffffff;
    border-left: 4px solid #f1c095;
}

/* Content */
.content h2 { color: #30232d; margin-bottom: 20px; font-weight: 700; }

/* Filters */
.form-inline .form-control, .form-inline .btn {
    margin-bottom: 10px;
}
#customDateInputs input, .form-control {
    background: #fae9d7;
    color: #30232d;
    border: 1px solid #f1c095;
    border-radius: 5px;
}
.form-control:hover { background: #f7f2e9; }

/* Table */
.table {
    background: #ffffff;
    color: #30232d;
    border: 1px solid #f1c095;
}
.table th {
    background: #f1c095;
    color: #30232d;
    border: 1px solid #fae9d7;
}
.table tbody tr:nth-child(even) { background: #fae9d7; }
.table tbody tr:hover { background: #f7f2e9; transition: 0.2s; }

.status-paid { background: #d55053; color: #fff; padding: 4px 8px; border-radius: 5px; font-weight: 600; }
.status-unpaid { background: #f1c095; color: #30232d; padding: 4px 8px; border-radius: 5px; font-weight: 600; }
.status-pending { background: #fae9d7; color: #30232d; padding: 4px 8px; border-radius: 5px; font-weight: 600; }

/* Buttons */
.btn-primary { background: #d55053; color: #fff; border: none; }
.btn-primary:hover { background: #c84744; }
.btn-info { background: #f1c095; color: #30232d; border: none; }
.btn-info:hover { background: #fae9d7; }
.btn-warning { background: #fae9d7; color: #30232d; border: none; }
.btn-warning:hover { background: #f1c095; }
.btn-danger { background: #dc3545; color: #fff; border: none; }
.btn-danger:hover { background: #a71d2a; }

/* Card summary */
.card-summary {
    border-radius:10px; padding:15px; margin-top:20px;
    background:#fae9d7; color:#30232d;
    border:1px solid #f1c095;
    transition: all 0.3s;
}
.card-summary:hover { background: #f7f2e9; }

/* Responsive */
@media(max-width: 992px) {
    body { margin-left: 0; padding: 15px; }
    .sidebar { width: 100%; height: auto; position: relative; border-right:none; }
    .table-responsive { overflow-x: auto; }
}
</style>
</head>
<body>

<div class="sidebar">
    <h3 style="color:#30232d; text-align:center;">Accounting</h3>
    <a href="index.php">Dashboard</a>
    <a href="invoices.php" class="active">Invoices</a>
    <a href="pending_payments.php">Pending Payments</a>
    <a href="deposits.php">Deposit Tracker</a>
    <a href="expenses.php">Expenses</a>
    <a href="logout.php">Logout</a>
</div>

<div class="content">
    <h2>Invoices</h2>

    <form method="GET" class="form-inline mb-3">
        <label for="filter" class="mr-2">Filter by:</label>
        <select name="filter" id="filter" class="form-control mr-3" onchange="toggleCustomDate(this.value)">
            <option value="month" <?= $filter==='month'?'selected':'' ?>>This Month</option>
            <option value="yesterday" <?= $filter==='yesterday'?'selected':'' ?>>Yesterday</option>
            <option value="yearly" <?= $filter==='yearly'?'selected':'' ?>>This Year</option>
            <option value="custom" <?= $filter==='custom'?'selected':'' ?>>Custom</option>
        </select>

        <div id="customDateInputs" style="display: <?= $filter==='custom'?'inline-block':'none' ?>;">
            <input type="date" name="from_date" class="form-control mr-2" value="<?= htmlspecialchars($startDate) ?>" required />
            <input type="date" name="to_date" class="form-control mr-2" value="<?= htmlspecialchars($endDate) ?>" required />
        </div>

        <button type="submit" class="btn btn-info mr-3">Apply</button>
        <button type="button" class="btn btn-warning" onclick="printReport()">Print Report</button>
        <a href="add_invoice.php" class="btn btn-primary ml-auto">+ Add Invoice</a>
    </form>

    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Invoice No.</th>
                    <th>Client Name</th>
                    <th>Invoice Date</th>
                    <th>Due Date</th>
                    <th>Total (AED)</th>
                    <th>VAT (AED)</th>
                    <th>Status</th>
                    <th class="no-print">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if($invoices): foreach($invoices as $inv): ?>
                <tr>
                    <td><?= $inv['id'] ?></td>
                    <td><?= htmlspecialchars($inv['invoice_no']) ?></td>
                    <td><?= htmlspecialchars($inv['client_name']) ?></td>
                    <td><?= htmlspecialchars($inv['invoice_date']) ?></td>
                    <td><?= htmlspecialchars($inv['due_date']) ?></td>
                    <td><?= number_format($inv['total_amount'],2) ?></td>
                    <td><?= number_format($inv['vat_amount'],2) ?></td>
                    <td>
                        <?php
                        $statusClass = strtolower($inv['status']);
                        $badge = '';
                        if($statusClass==='paid') $badge='status-paid';
                        else if($statusClass==='unpaid') $badge='status-unpaid';
                        else $badge='status-pending';
                        ?>
                        <span class="<?= $badge ?>"><?= htmlspecialchars($inv['status']) ?></span>
                    </td>
                    <td class="no-print">
                        <a href="view_invoice.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-info">View</a>
                        <a href="edit_invoice.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                        <a href="delete_invoice.php?id=<?= $inv['id'] ?>" onclick="return confirm('Are you sure?');" class="btn btn-sm btn-danger">Delete</a>
                        <button onclick="printInvoice(<?= $inv['id'] ?>)" class="btn btn-sm btn-warning">Print</button>
                    </td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="9" class="text-center">No invoices found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="d-flex flex-wrap">
        <div class="card-summary mr-3 flex-fill">
            <h5>Total Amount (Filtered)</h5>
            <h4>AED <?= number_format($totalFilteredAmount,2) ?></h4>
        </div>
        <div class="card-summary flex-fill">
            <h5>Total VAT (Filtered)</h5>
            <h4>AED <?= number_format($totalVAT,2) ?></h4>
        </div>
    </div>
</div>

<script>
function toggleCustomDate(value){
    document.getElementById('customDateInputs').style.display=(value==='custom')?'inline-block':'none';
}
function printReport(){
    const params = new URLSearchParams(window.location.search);
    const filter = params.get('filter')||'month';
    let url = `print_report.php?filter=${filter}`;
    if(filter==='custom'){
        let from_date=document.querySelector('input[name="from_date"]').value;
        let to_date=document.querySelector('input[name="to_date"]').value;
        if(!from_date||!to_date){ alert('Select both dates'); return; }
        url += `&from_date=${from_date}&to_date=${to_date}`;
    }
    window.open(url,'_blank');
}
function printInvoice(id){ window.open(`print_invoice.php?id=${id}`,'_blank'); }
</script>

</body>
</html>
