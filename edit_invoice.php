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

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_name = trim($_POST['client_name'] ?? '');
    $invoice_date = $_POST['invoice_date'] ?? '';
    $due_date = $_POST['due_date'] ?? '';
    $status = $_POST['status'] ?? 'Pending';
    $trn = $_POST['trn'] ?? $invoice['trn'];  // Use posted or existing TRN

    $service_descriptions = $_POST['service_description'] ?? [];
    $service_amounts = $_POST['service_amount'] ?? [];
    $service_hours = $_POST['service_hours'] ?? [];
    $service_rates = $_POST['service_rate'] ?? [];

    // Validation
    if (!$client_name) $errors[] = "Client name is required.";
    if (!$invoice_date) $errors[] = "Invoice date is required.";
    if (!$due_date) $errors[] = "Due date is required.";

    $validServices = [];
    $servicesCount = max(
        count($service_descriptions),
        count($service_amounts),
        count($service_hours),
        count($service_rates)
    );

    for ($i = 0; $i < $servicesCount; $i++) {
        $desc = trim($service_descriptions[$i] ?? '');
        $amt = floatval($service_amounts[$i] ?? 0);
        $hrs = floatval($service_hours[$i] ?? 0);
        $rate = floatval($service_rates[$i] ?? 0);

        if ($desc && $amt > 0) {
            $validServices[] = [
                'description' => $desc,
                'amount' => $amt,
                'hours' => $hrs,
                'rate_per_hour' => $rate
            ];
        }
    }

    if (count($validServices) === 0) {
        $errors[] = "At least one valid service (description + positive amount) is required.";
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // Update invoice including TRN
            $stmt = $pdo->prepare("UPDATE invoices SET client_name = ?, invoice_date = ?, due_date = ?, status = ?, trn = ?, total_amount = 0 WHERE id = ?");
            $stmt->execute([$client_name, $invoice_date, $due_date, $status, $trn, $id]);

            // Delete old services
            $pdo->prepare("DELETE FROM invoice_services WHERE invoice_id = ?")->execute([$id]);

            // Insert new services including rate_per_hour
            $total_amount = 0;
            $stmtIns = $pdo->prepare("INSERT INTO invoice_services (invoice_id, description, hours, rate_per_hour, amount) VALUES (?, ?, ?, ?, ?)");
            foreach ($validServices as $srv) {
                $stmtIns->execute([$id, $srv['description'], $srv['hours'], $srv['rate_per_hour'], $srv['amount']]);
                $total_amount += $srv['amount'];
            }

            // Update total_amount in invoices
            $pdo->prepare("UPDATE invoices SET total_amount = ? WHERE id = ?")->execute([$total_amount, $id]);

            $pdo->commit();

            header("Location: invoices.php?msg=" . urlencode("Invoice updated successfully."));
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Failed to update invoice: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Invoice</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <style>
        body { background: #ffffff; color: #30232d; margin-left: 220px; padding: 20px; font-family: 'Segoe UI', sans-serif; }
        .sidebar {
            position: fixed; top: 0; left: 0; width: 220px; height: 100vh;
            background-color: #fae9d7; padding-top: 20px;
        }
        .sidebar a {
            display: block; padding: 12px 20px; color: #30232d; text-decoration: none; font-weight: 600;
            border-left: 4px solid transparent; transition: all 0.3s; border-radius:0 10px 10px 0;
        }
        .sidebar a:hover, .sidebar a.active {
            background: #d55053; color: #fff; border-left: 4px solid #f1c095;
        }
        h2,h4 { color: #30232d; }
        .form-control { background:#fae9d7; color:#30232d; border:1px solid #f1c095; border-radius:5px; }
        .form-control:focus { outline:none; border-color:#d55053; box-shadow:0 0 5px rgba(213,80,83,0.3); }
        .remove-service-btn { cursor: pointer; color: #d55053; font-weight: bold; font-size: 1.3em; }
        .btn-primary { background:#d55053; border:none; color:#fff; font-weight:600; }
        .btn-primary:hover { background:#b03f45; }
        .btn-secondary { background:#f1c095; border:none; color:#30232d; font-weight:600; }
        .btn-info { background:#f1c095; border:none; color:#30232d; font-weight:600; }
        .form-row { margin-bottom:10px; }
        hr { border-color:#f1c095; }
        .totals { text-align:right; margin-top:10px; font-weight:600; }
        @media(max-width:768px){ body{ margin-left:0; padding:15px; } .sidebar{ position:relative; width:100%; height:auto; } }
    </style>
</head>
<body x-data="editInvoiceForm()">

<div class="sidebar">
    <h3 style="color:#d55053; text-align:center;">Accounting</h3>
    <a href="index.php">Dashboard</a>
    <a href="invoices.php" class="active">Invoices</a>
    <a href="pending_payments.php">Pending Payments</a>
    <a href="deposits.php">Deposit Tracker</a>
    <a href="expenses.php">Expenses</a>
    <a href="logout.php">Logout</a>
</div>

<div class="content">
    <h2>Edit Invoice: <?= htmlspecialchars($invoice['invoice_no']) ?></h2>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Invoice No.</label>
            <input type="text" class="form-control" readonly value="<?= htmlspecialchars($invoice['invoice_no']) ?>">
        </div>

        <div class="form-group">
            <label>Client Name</label>
            <input type="text" name="client_name" class="form-control" required x-model="client_name">
        </div>

        <div class="form-group">
            <label>TRN (Tax Registration Number)</label>
            <input type="text" name="trn" class="form-control" readonly x-model="trn">
        </div>

        <div class="form-row">
            <div class="col-md-6 form-group">
                <label>Invoice Date</label>
                <input type="date" name="invoice_date" class="form-control" required x-model="invoice_date">
            </div>
            <div class="col-md-6 form-group">
                <label>Due Date</label>
                <input type="date" name="due_date" class="form-control" required x-model="due_date">
            </div>
        </div>

        <div class="form-group">
            <label>Status</label>
            <select name="status" class="form-control" required x-model="status">
                <?php
                $statuses = ['Pending', 'Paid', 'Overdue'];
                foreach ($statuses as $st) {
                    echo "<option value=\"$st\">$st</option>";
                }
                ?>
            </select>
        </div>

        <hr>

        <h4>Services / Products</h4>
        <template x-for="(item,index) in items" :key="index">
            <div class="form-row service-row align-items-center">
                <div class="col-md-4 mb-2">
                    <input type="text" :name="'service_description[]'" placeholder="Description" class="form-control" x-model="item.description" required>
                </div>
                <div class="col-md-2 mb-2">
                    <input type="number" :name="'service_hours[]'" placeholder="Hours" step="0.01" min="0" class="form-control" x-model.number="item.hours" @input="calculateAmount(index)">
                </div>
                <div class="col-md-2 mb-2">
                    <input type="number" :name="'service_rate[]'" placeholder="Rate AED" step="0.01" min="0" class="form-control" x-model.number="item.rate" @input="calculateAmount(index)">
                </div>
                <div class="col-md-2 mb-2">
                    <input type="number" :name="'service_amount[]'" placeholder="Amount AED" step="0.01" min="0" class="form-control" x-model="item.amount" readonly>
                </div>
                <div class="col-md-1 d-flex align-items-center mb-2">
                    <span class="remove-service-btn" @click="removeItem(index)">&times;</span>
                </div>
            </div>
        </template>

        <button type="button" class="btn btn-sm btn-info mb-3" @click="addItem()">+ Add Service</button>

        <div class="form-check mt-2">
            <input type="checkbox" class="form-check-input" x-model="applyVAT" @change="calculateTotals()">
            <label class="form-check-label">Apply 5% VAT</label>
        </div>

        <div class="totals">
            <div>Subtotal: AED <span x-text="subtotal.toFixed(2)"></span></div>
            <div>VAT: AED <span x-text="vat.toFixed(2)"></span></div>
            <div>Total: AED <span x-text="total.toFixed(2)"></span></div>
        </div>

        <button type="submit" class="btn btn-primary mt-3">Update Invoice</button>
        <a href="invoices.php" class="btn btn-secondary mt-3">Cancel</a>
    </form>
</div>

<script>
function editInvoiceForm() {
    return {
        client_name: '<?= htmlspecialchars($_POST['client_name'] ?? $invoice['client_name']) ?>',
        trn: '<?= htmlspecialchars($_POST['trn'] ?? $invoice['trn']) ?>',
        invoice_date: '<?= htmlspecialchars($_POST['invoice_date'] ?? $invoice['invoice_date']) ?>',
        due_date: '<?= htmlspecialchars($_POST['due_date'] ?? $invoice['due_date']) ?>',
        status: '<?= htmlspecialchars($_POST['status'] ?? $invoice['status']) ?>',
        applyVAT: true,
        items: [
            <?php
            $descArr = $_POST['service_description'] ?? array_column($services, 'description');
            $hrsArr = $_POST['service_hours'] ?? array_column($services, 'hours');
            $rateArr = $_POST['service_rate'] ?? array_column($services, 'rate_per_hour');
            $amtArr = $_POST['service_amount'] ?? array_column($services, 'amount');
            for ($i = 0; $i < count($descArr); $i++):
                echo "{description:'".htmlspecialchars($descArr[$i])."', hours:".(float)$hrsArr[$i].", rate:".(float)$rateArr[$i].", amount:".(float)$amtArr[$i]."},";
            endfor;
            ?>
        ],
        subtotal:0, vat:0, total:0,
        addItem(){ this.items.push({ description:'', hours:0, rate:0, amount:0 }); },
        removeItem(index){ this.items.splice(index,1); this.calculateTotals(); },
        calculateAmount(index){
            let item = this.items[index];
            item.amount = parseFloat(item.hours||0)*parseFloat(item.rate||0);
            this.calculateTotals();
        },
        calculateTotals(){
            let sum = 0;
            this.items.forEach(i=>sum+=parseFloat(i.amount||0));
            this.subtotal = sum;
            this.vat = this.applyVAT ? parseFloat((sum*0.05).toFixed(2)) : 0;
            this.total = this.subtotal + this.vat;
        },
        init(){ this.calculateTotals(); }
    }
}
</script>

</body>
</html>
