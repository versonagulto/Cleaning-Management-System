<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$isPrintView = (isset($_GET['print']) && $_GET['print'] == '1');

$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$filter = $_GET['filter'] ?? '';
$paymentType = $_GET['payment_type'] ?? '';
$startDate = $_GET['from_date'] ?? null;
$endDate   = $_GET['to_date'] ?? null;
$now = new DateTime();

if (!$startDate && !$endDate) {
    switch ($filter) {
        case 'yearly':
            $startDate = $now->format('Y-01-01');
            $endDate = $now->format('Y-12-31');
            break;
        case 'monthly':
            $startDate = $now->format('Y-m-01');
            $endDate = $now->format('Y-m-t');
            break;
        case 'last_week':
            $dt = clone $now;
            $dt->modify('last monday -7 days');
            $startDate = $dt->format('Y-m-d');
            $dt->modify('+6 days');
            $endDate = $dt->format('Y-m-d');
            break;
        case 'yesterday':
            $dt = clone $now;
            $dt->modify('-1 day');
            $startDate = $dt->format('Y-m-d');
            $endDate = $startDate;
            break;
        case 'today':
            $startDate = $now->format('Y-m-d');
            $endDate = $startDate;
            break;
    }
}

// Build WHERE clause
$whereSQL = "";
$params = [];
if ($startDate && $endDate) {
    $whereSQL = "WHERE deposit_date BETWEEN :startDate AND :endDate";
    $params[':startDate'] = $startDate;
    $params[':endDate'] = $endDate;
} elseif ($startDate) {
    $whereSQL = "WHERE deposit_date >= :startDate";
    $params[':startDate'] = $startDate;
} elseif ($endDate) {
    $whereSQL = "WHERE deposit_date <= :endDate";
    $params[':endDate'] = $endDate;
}

if ($paymentType) {
    if ($whereSQL) {
        if ($paymentType === 'contract_cash') {
            $whereSQL .= " AND contract_cash > 0";
        } elseif ($paymentType === 'cheque_details') {
            $whereSQL .= " AND (JSON_LENGTH(cheque_details) > 0 OR contract_cash > 0)";
        } else {
            $whereSQL .= " AND ($paymentType > 0 OR contract_cash > 0)";
        }
    } else {
        if ($paymentType === 'contract_cash') {
            $whereSQL = "WHERE contract_cash > 0";
        } elseif ($paymentType === 'cheque_details') {
            $whereSQL = "WHERE (JSON_LENGTH(cheque_details) > 0 OR contract_cash > 0)";
        } else {
            $whereSQL = "WHERE ($paymentType > 0 OR contract_cash > 0)";
        }
    }
}

// --- Summary totals for filtered data ---
$summarySQL = "SELECT 
    SUM(total_deposit) AS total_deposit,
    SUM(contract_cash) AS contract_cash,
    SUM(part_time_cash) AS part_time_cash,
    SUM(online_part_time_payment) AS online_part_time_payment,
    SUM(online_contract_payment) AS online_contract_payment,
    SUM(deposit_less_amount) AS deposit_less_amount,
    SUM(extra_deposit) AS extra_deposit
FROM deposits $whereSQL";
$stmtSummary = $pdo->prepare($summarySQL);
$stmtSummary->execute($params);
$summary = $stmtSummary->fetch(PDO::FETCH_ASSOC);

// Pagination
$countSQL = "SELECT COUNT(*) FROM deposits $whereSQL";
$stmt = $pdo->prepare($countSQL);
$stmt->execute($params);
$totalRows = $stmt->fetchColumn();
$totalPages = ceil($totalRows / $limit);

// Fetch paginated deposits
$dataSQL = "SELECT * FROM deposits $whereSQL ORDER BY deposit_date DESC LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($dataSQL);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$deposits = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totals = [
    'total_deposit' => 0,
    'contract_cash' => 0,
    'part_time_cash' => 0,
    'online_part_time_payment' => 0,
    'online_contract_payment' => 0,
    'deposit_less_amount' => 0,
    'extra_deposit' => 0,
];

// Safely handle JSON nulls for PHP 8.1+
function prettyPrintContract($json) {
    if (!$json) return '';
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

function prettyPrintCheque($json) {
    if (!$json) return '';
    $arr = json_decode($json, true);
    if (!$arr) return '';
    $lines = [];
    foreach ($arr as $cheque) {
        $num = htmlspecialchars($cheque['cheque_number'] ?? '');
        $amt = number_format(floatval($cheque['amount'] ?? 0), 2);
        $lines[] = "Cheque #$num: AED $amt";
    }
    return implode("<br>", $lines);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Deposits List</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>
body { background: #ffffff; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #30232d; margin:0; padding:0; }
h2 { margin-bottom: 30px; font-weight: 700; color: #30232d; text-align: center; letter-spacing: 1px; }
.btn-primary, .btn-add-deposit { background-color: #d55053; color: #fff; border: none; font-weight: 600; transition: background 0.3s, transform 0.2s; }
.btn-primary:hover, .btn-add-deposit:hover { background-color: #b03f45; transform: translateY(-1px); }
.btn-secondary { background-color: #f1c095; color: #30232d; font-weight: 600; }
.btn-secondary:hover { background-color: #f1b97a; color: #30232d; }
.form-control { background-color: #fae9d7; border: 1px solid #f1c095; border-radius: 6px; color: #30232d; padding: 6px 10px; transition: border 0.3s, box-shadow 0.3s; }
.form-control:focus { border-color: #d55053; box-shadow: 0 0 5px rgba(213, 80, 83, 0.3); }
.table thead { background-color: #f1c095; color: #30232d; font-weight: 600; }
.table tbody tr { transition: background 0.3s, transform 0.2s; }
.table tbody tr:nth-child(even) { background-color: #fae9d7; }
.table tbody tr:hover { background-color: #f1c095; color: #30232d; transform: scale(1.01); }
.status-completed { color: #4CAF50; font-weight: 600; }
.status-pending { color: #d55053; font-weight: 600; }
.action-btns a, .action-btns button { margin-right: 5px; margin-bottom: 5px; font-size: 0.85rem; }
.proof-img { max-width: 120px; max-height: 80px; margin: 2px 0; border-radius: 6px; border: 1px solid #f1c095; }
.proof-link { display: inline-block; margin-top: 4px; font-size: 0.85rem; color: #d55053; text-decoration: underline; }
.proof-link:hover { text-decoration: none; }
.no-print a.btn, .no-print button.btn { margin-right: 5px; }
@media print { body { font-size: 12pt; color: #000; } .no-print, form, .btn, nav.pagination { display: none !important; } table { font-size: 12pt; } }
@media(max-width:768px){ .table-responsive { overflow-x: auto; } .form-inline { flex-direction: column; align-items: flex-start; } .form-inline .form-control, .form-inline .btn { width: 100%; margin-bottom: 10px; } }
.summary-box { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 20px; }
.summary-card { flex: 1 1 150px; background: #f1c095; padding: 15px; border-radius: 8px; text-align: center; font-weight: 600; color: #30232d; }
.container { max-width: 100%; padding: 15px; }
</style>
</head>
<body>

<div class="container mt-5">
    <h2>Deposits</h2>

    <?php if (!$isPrintView): ?>
    <div class="mb-3 no-print d-flex justify-content-between align-items-center flex-wrap">
        <div class="mb-2">
            <a href="accounting.php" class="btn btn-secondary">Back to Dashboard</a>
            <a href="add_deposit.php" class="btn btn-primary">Add Deposit</a>
        </div>
        <form id="filterForm" method="GET" class="form-inline mb-2">
            <label class="mr-2" for="filter">Quick Filter:</label>
            <select name="filter" id="filter" class="form-control mr-2">
                <option value="" <?= $filter == '' ? 'selected' : '' ?>>All</option>
                <option value="yearly" <?= $filter == 'yearly' ? 'selected' : '' ?>>This Year</option>
                <option value="monthly" <?= $filter == 'monthly' ? 'selected' : '' ?>>This Month</option>
                <option value="last_week" <?= $filter == 'last_week' ? 'selected' : '' ?>>Last Week</option>
                <option value="yesterday" <?= $filter == 'yesterday' ? 'selected' : '' ?>>Yesterday</option>
                <option value="today" <?= $filter == 'today' ? 'selected' : '' ?>>Today</option>
            </select>

            <label class="mr-2 ml-3">From:</label>
            <input type="date" name="from_date" value="<?= htmlspecialchars($_GET['from_date'] ?? '') ?>" class="form-control mr-2">
            <label class="mr-2">To:</label>
            <input type="date" name="to_date" value="<?= htmlspecialchars($_GET['to_date'] ?? '') ?>" class="form-control mr-2">

            <label class="mr-2 ml-3" for="payment_type">Payment Type:</label>
            <select name="payment_type" id="payment_type" class="form-control mr-2">
                <option value="">All</option>
                <option value="contract_cash" <?= ($paymentType == 'contract_cash') ? 'selected' : '' ?>>Contract Cash</option>
                <option value="part_time_cash" <?= ($paymentType == 'part_time_cash') ? 'selected' : '' ?>>Part Time Cash</option>
                <option value="online_part_time_payment" <?= ($paymentType == 'online_part_time_payment') ? 'selected' : '' ?>>Online PT Payment</option>
                <option value="online_contract_payment" <?= ($paymentType == 'online_contract_payment') ? 'selected' : '' ?>>Online Contract Payment</option>
                <option value="cheque_details" <?= ($paymentType == 'cheque_details') ? 'selected' : '' ?>>Cheque Payment</option>
            </select>

            <button type="submit" class="btn btn-info mr-2">Apply</button>
            <button type="button" class="btn btn-secondary" onclick="printFiltered()">Print Filtered</button>
        </form>
    </div>

    <div class="summary-box">
        <div class="summary-card">Total Deposit: AED <?= number_format($summary['total_deposit'] ?? 0, 2) ?></div>
        <div class="summary-card">Contract Cash: AED <?= number_format($summary['contract_cash'] ?? 0, 2) ?></div>
        <div class="summary-card">Part Time Cash: AED <?= number_format($summary['part_time_cash'] ?? 0, 2) ?></div>
        <div class="summary-card">Online PT Payment: AED <?= number_format($summary['online_part_time_payment'] ?? 0, 2) ?></div>
        <div class="summary-card">Online Contract Payment: AED <?= number_format($summary['online_contract_payment'] ?? 0, 2) ?></div>
        <div class="summary-card">Deposit Less Amount: AED <?= number_format($summary['deposit_less_amount'] ?? 0, 2) ?></div>
        <div class="summary-card">Extra Deposit: AED <?= number_format($summary['extra_deposit'] ?? 0, 2) ?></div>
    </div>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="table table-bordered table-striped table-hover">
            <thead>
                <tr>
                    <th>Deposit Date</th>
                    <th>Contract Details</th>
                    <th>Cheque Details</th>
                    <th>Total Deposit</th>
                    <th>Contract Cash</th>
                    <th>Part Time Cash</th>
                    <th>Online PT Payment</th>
                    <th>Online Contract Payment</th>
                    <th>Deposit Less Amount</th>
                    <th>Extra Deposit</th>
                    <th>Proofs</th>
                    <th>Remarks</th>
                    <?php if (!$isPrintView): ?><th class="no-print">Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <!-- Table rows remain unchanged -->
                <?php if ($deposits): ?>
                <?php foreach ($deposits as $row): 
                    $totals['total_deposit'] += $row['total_deposit'];
                    $totals['contract_cash'] += $row['contract_cash'];
                    $totals['part_time_cash'] += $row['part_time_cash'];
                    $totals['online_part_time_payment'] += $row['online_part_time_payment'];
                    $totals['online_contract_payment'] += $row['online_contract_payment'];
                    $totals['deposit_less_amount'] += $row['deposit_less_amount'];
                    $totals['extra_deposit'] += $row['extra_deposit'];
                ?>
                    <tr>
                        <td><?= htmlspecialchars($row['deposit_date']) ?></td>
                        <td><?= prettyPrintContract($row['contract_details']) ?></td>
                        <td><?= prettyPrintCheque($row['cheque_details']) ?></td>
                        <td>AED <?= number_format($row['total_deposit'], 2) ?></td>
                        <td>AED <?= number_format($row['contract_cash'], 2) ?></td>
                        <td>AED <?= number_format($row['part_time_cash'], 2) ?></td>
                        <td>AED <?= number_format($row['online_part_time_payment'], 2) ?></td>
                        <td>AED <?= number_format($row['online_contract_payment'], 2) ?></td>
                        <td>AED <?= number_format($row['deposit_less_amount'], 2) ?></td>
                        <td>AED <?= number_format($row['extra_deposit'], 2) ?></td>
                        <td>
                            <?php 
                            $proofs = [
                                'proof_cash' => 'Cash Proof',
                                'proof_contract' => 'Contract Proof',
                                'proof_online_pt' => 'Online PT Proof',
                                'proof_online_contract' => 'Online Contract Proof',
                                'proof_cheque' => 'Cheque Proof',
                            ];
                            $hasProof = false;
                            foreach ($proofs as $key => $label):
                                if (!empty($row[$key]) && file_exists($row[$key])):
                                    $hasProof = true;
                            ?>
                            <div class="mb-2">
                                <strong><?= $label ?>:</strong><br>
                                <a href="<?= htmlspecialchars($row[$key]) ?>" target="_blank" class="proof-link">
                                    <img src="<?= htmlspecialchars($row[$key]) ?>" alt="<?= $label ?>" class="proof-img" />
                                </a>
                            </div>
                            <?php
                                endif;
                            endforeach;
                            if (!$hasProof) { echo "N/A"; }
                            ?>
                        </td>
                        <td><?= nl2br(htmlspecialchars($row['remarks'])) ?></td>
                        <?php if (!$isPrintView): ?>
                        <td class="no-print">
                            <a href="edit_deposit.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-warning mb-1">Edit</a>
                            <form method="POST" action="delete_deposit.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this deposit?');">
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger mb-1">Delete</button>
                            </form>
                            <a href="print_deposit.php?id=<?= (int)$row['id'] ?>" target="_blank" class="btn btn-sm btn-info mb-1">Print</a>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <tr class="font-weight-bold bg-light">
                    <td colspan="4" class="text-right">Totals (current page):</td>
                    <td>AED <?= number_format($totals['contract_cash'], 2) ?></td>
                    <td>AED <?= number_format($totals['part_time_cash'], 2) ?></td>
                    <td>AED <?= number_format($totals['online_part_time_payment'], 2) ?></td>
                    <td>AED <?= number_format($totals['online_contract_payment'], 2) ?></td>
                    <td>AED <?= number_format($totals['deposit_less_amount'], 2) ?></td>
                    <td>AED <?= number_format($totals['extra_deposit'], 2) ?></td>
                    <td colspan="2"></td>
                </tr>
                <?php else: ?>
                    <tr><td colspan="13" class="text-center">No deposits found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if (!$isPrintView && $totalPages > 1): ?>
    <nav class="no-print mt-3">
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>

</div>

<script>
function printFiltered() {
    let form = document.getElementById('filterForm');
    let url = form.action + '?' + new URLSearchParams(new FormData(form)).toString() + '&print=1';
    window.open(url, '_blank');
}
</script>

</body>
</html>
