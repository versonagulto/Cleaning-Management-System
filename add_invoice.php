<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$errors = [];

function generateInvoiceNo($pdo) {
    $datePart = date('Ymd');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM invoices WHERE invoice_no LIKE ?");
    $stmt->execute(["INV-{$datePart}-%"]);
    $count = $stmt->fetchColumn() + 1;
    return sprintf("INV-%s-%04d", $datePart, $count);
}

$fixed_trn = '104707913000003';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'draft'; 
    $invoice_no = generateInvoiceNo($pdo);
    $invoice_date = $_POST['invoice_date'] ?? date('Y-m-d');
    $due_date = $_POST['due_date'] ?? date('Y-m-d', strtotime('+30 days'));
    $status = $_POST['status'] ?? 'Pending';
    $trn = $_POST['trn'] ?? $fixed_trn;
    $apply_vat = isset($_POST['apply_vat']) ? 1 : 0;

    $clients = $_POST['clients'] ?? [];
    $service_descriptions = $_POST['service_description'] ?? [];
    $service_hours = $_POST['service_hours'] ?? [];
    $service_rates = $_POST['service_rate'] ?? [];

    // Validate clients
    $validClients = [];
    foreach ($clients as $c) {
        $cname = trim($c);
        if ($cname) $validClients[] = $cname;
    }
    if (count($validClients) === 0) $errors[] = "At least one client name is required.";

    // Validate invoice/service fields
    if (!$invoice_date) $errors[] = "Invoice date is required.";
    if (!$due_date) $errors[] = "Due date is required.";

    $validServices = [];
    for ($i = 0; $i < count($service_descriptions); $i++) {
        $desc = trim($service_descriptions[$i]);
        $hours = floatval($service_hours[$i]);
        $rate = floatval($service_rates[$i]);
        if ($desc && $hours > 0 && $rate > 0) {
            $validServices[] = [
                'description' => $desc,
                'hours' => $hours,
                'rate_per_hour' => $rate,
                'amount' => $hours * $rate
            ];
        }
    }
    if (count($validServices) === 0) $errors[] = "At least one valid service (description + positive hours + rate) is required.";

    if (!$errors) {
        $status = ($action === 'draft') ? 'Draft' : 'Pending';
        $total_amount = 0;
        foreach ($validServices as $srv) $total_amount += $srv['amount'];
        $vat_amount = $apply_vat ? round($total_amount * 0.05, 2) : 0;
        $grand_total = $total_amount + $vat_amount;

        // Insert invoice
        $stmt = $pdo->prepare("INSERT INTO invoices (invoice_no, client_name, invoice_date, due_date, trn, total_amount, vat_amount, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$invoice_no, implode(', ', $validClients), $invoice_date, $due_date, $trn, $grand_total, $vat_amount, $status]);
        $invoice_id = $pdo->lastInsertId();

        // Insert services
        $stmtService = $pdo->prepare("INSERT INTO invoice_services (invoice_id, description, hours, rate_per_hour, amount) VALUES (?, ?, ?, ?, ?)");
        foreach ($validServices as $srv) {
            $stmtService->execute([$invoice_id, $srv['description'], $srv['hours'], $srv['rate_per_hour'], $srv['amount']]);
        }

        header("Location: invoices.php?msg=" . urlencode("Invoice $invoice_no added successfully."));
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Invoices</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet"/>
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
<style>
/* Base */
body { background:#ffffff; color:#30232d; margin-left:220px; padding:20px; font-family: 'Segoe UI', sans-serif; }
.sidebar { position:fixed; top:0; left:0; width:220px; height:100vh; background:#fae9d7; border-right:1px solid #f1c095; padding-top:20px; }
.sidebar a { display:block; padding:12px 20px; color:#30232d; font-weight:600; border-left:4px solid transparent; transition:.3s; border-radius:0 10px 10px 0; }
.sidebar a:hover, .sidebar a.active { background:#d55053; color:#fff; border-left:4px solid #f1c095; }

/* Cards & Tables */
.card { border-radius:10px; background:#ffffff; border:1px solid #f1c095; padding:20px; margin-bottom:20px; }
.table { background:#ffffff; border:1px solid #f1c095; }
.table th { background:#f1c095; color:#30232d; border:1px solid #fae9d7; }
.table tbody tr:nth-child(even) { background:#fae9d7; }
.table tbody tr:hover { background:#fde4e2; transition:0.2s; }

/* Status Badges */
.status-paid { background:#d55053; color:#fff; padding:4px 8px; border-radius:5px; font-weight:600; }
.status-unpaid { background:#f1c095; color:#30232d; padding:4px 8px; border-radius:5px; font-weight:600; }
.status-pending { background:#fae9d7; color:#30232d; padding:4px 8px; border-radius:5px; font-weight:600; }

/* Buttons */
.btn-primary { background:#d55053; border:none; color:#fff; font-weight:600; }
.btn-primary:hover { background:#b03f45; }
.btn-secondary { background:#f1c095; border:none; color:#30232d; font-weight:600; }

/* Form Inputs */
input, select, textarea { background:#fae9d7; color:#30232d; border:1px solid #f1c095; border-radius:5px; }
input:focus, select:focus, textarea:focus { outline:none; border-color:#d55053; box-shadow:0 0 5px rgba(213,80,83,0.3); }

/* Remove Buttons */
.remove-btn { cursor:pointer; color:#d55053; font-size:1.2em; font-weight:bold; }

/* Sticky Actions */
.sticky-actions { position:sticky; bottom:0; background:#ffffff; padding:15px 0; text-align:right; border-top:1px solid #f1c095; }

/* Responsive */
@media(max-width:768px){ body{ margin-left:0; padding:15px; } .sidebar{ position:relative; width:100%; height:auto; } }
</style>
</head>
<body x-data="invoiceForm()">

<div class="sidebar">
    <h3 style="color:#d55053;text-align:center;">Accounting</h3>
    <a href="index.php">Dashboard</a>
    <a href="invoices.php" class="active">Invoices</a>
    <a href="pending_payments.php">Pending Payments</a>
    <a href="deposits.php">Deposit Tracker</a>
    <a href="expenses.php">Expenses</a>
    <a href="logout.php">Logout</a>
</div>

<div class="content">
    <h2 style="color:#30232d;">Add Invoice</h2>

    <form method="POST">
        <!-- Invoice Details -->
        <div class="card">
            <h4>Invoice Details</h4>
            <div class="form-row">
                <div class="col-md-4 form-group">
                    <label>Invoice No.</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars(generateInvoiceNo($pdo)) ?>" readonly>
                </div>
                <div class="col-md-4 form-group">
                    <label>Invoice Date</label>
                    <input type="date" name="invoice_date" class="form-control" x-model="invoice_date" required>
                </div>
                <div class="col-md-4 form-group">
                    <label>Due Date</label>
                    <input type="date" name="due_date" class="form-control" x-model="due_date" required>
                </div>
            </div>
        </div>

        <!-- Clients -->
        <div class="card">
            <h4>Clients</h4>
            <template x-for="(client,index) in clients" :key="index">
                <div class="form-row mb-2 align-items-center">
                    <div class="col-md-5 form-group">
                        <input type="text" :name="'clients[]'" class="form-control" x-model="client.name" placeholder="Client Name" required>
                    </div>
                    <div class="col-md-5 form-group">
                        <input type="email" :name="'client_emails[]'" class="form-control" x-model="client.email" placeholder="Client Email (optional)">
                    </div>
                    <div class="col-md-2 d-flex justify-content-center">
                        <span class="remove-btn" @click="removeClient(index)">&times;</span>
                    </div>
                </div>
            </template>
            <button type="button" class="btn btn-sm btn-secondary mt-2" @click="addClient()">+ Add Client</button>
        </div>

        <!-- Services / Products -->
        <div class="card">
            <h4>Services / Products</h4>
            <template x-for="(item,index) in items" :key="index">
                <div class="form-row service-row mb-2 align-items-center">
                    <div class="col-md-4 form-group">
                        <label>Description</label>
                        <input type="text" :name="'service_description[]'" class="form-control" x-model="item.description" @input="calculateAmount(index)" required>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Hours</label>
                        <input type="number" :name="'service_hours[]'" class="form-control" x-model="item.hours" @input="calculateAmount(index)" min="0" step="0.01" required>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Rate Per Hour</label>
                        <input type="number" :name="'service_rate[]'" class="form-control" x-model="item.rate" @input="calculateAmount(index)" min="0" step="0.01" required>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Amount</label>
                        <input type="number" :name="'service_amount[]'" class="form-control" x-model="item.amount" readonly>
                    </div>
                    <div class="col-md-1 d-flex justify-content-center align-items-end">
                        <span class="remove-btn" @click="removeItem(index)">&times;</span>
                    </div>
                </div>
            </template>
            <button type="button" class="btn btn-sm btn-secondary mt-2" @click="addItem()">+ Add Service</button>

            <div class="form-check mt-3">
                <input type="checkbox" class="form-check-input" name="apply_vat" x-model="applyVAT" @change="calculateTotals()" checked>
                <label class="form-check-label">Apply 5% VAT</label>
            </div>

            <div class="mt-3 text-right">
                <div>Subtotal: AED <span x-text="subtotal.toFixed(2)"></span></div>
                <div>VAT: AED <span x-text="vat.toFixed(2)"></span></div>
                <div class="font-weight-bold">Total: AED <span x-text="total.toFixed(2)"></span></div>
            </div>
        </div>

        <div class="sticky-actions">
            <button type="submit" name="action" value="draft" class="btn btn-primary">Save Draft</button>
            <button type="submit" name="action" value="send" class="btn btn-primary">Send Invoice</button>
            <a href="invoices.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<script>
function invoiceForm() {
    return {
        invoice_date: '<?= date('Y-m-d') ?>',
        due_date: '<?= date('Y-m-d', strtotime('+30 days')) ?>',
        clients: [{ name:'', email:'' }],
        applyVAT: true,
        items: [{ description:'', hours:0, rate:0, amount:0 }],
        subtotal:0, vat:0, total:0,
        addItem(){ this.items.push({ description:'', hours:0, rate:0, amount:0 }); },
        removeItem(index){ this.items.splice(index,1); this.calculateTotals(); },
        calculateAmount(index){ 
            let item = this.items[index];
            item.amount = parseFloat(item.hours||0)*parseFloat(item.rate||0);
            this.calculateTotals();
        },
        calculateTotals(){
            let sum = 0; this.items.forEach(i=>sum+=parseFloat(i.amount||0));
            this.subtotal = sum;
            this.vat = this.applyVAT?parseFloat((sum*0.05).toFixed(2)):0;
            this.total = this.subtotal + this.vat;
        },
        addClient(){ this.clients.push({ name:'', email:'' }); },
        removeClient(index){ this.clients.splice(index,1); }
    }
}
</script>

</body>
</html>
