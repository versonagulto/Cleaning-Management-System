<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require 'db.php';

$success_message = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $deposit_date = $_POST['deposit_date'] ?? null;

    // Ensure numeric values are always floats
    $part_time_cash = floatval($_POST['part_time_cash'] ?? 0);
    $contract_cash = floatval($_POST['contract_cash'] ?? 0);
    $online_part_time_payment = floatval($_POST['online_part_time_payment'] ?? 0);
    $online_contract_payment = floatval($_POST['online_contract_payment'] ?? 0);
    $deposit_less_amount = floatval($_POST['deposit_less_amount'] ?? 0);
    $extra_deposit = floatval($_POST['extra_deposit'] ?? 0);
    $remarks = $_POST['remarks'] ?? null;

    $contract_names = $_POST['contract_name'] ?? [];
    $contract_amounts = $_POST['contract_amount'] ?? [];

    $cheque_numbers = $_POST['cheque_number'] ?? [];
    $cheque_amounts = $_POST['cheque_amount'] ?? [];

    // Process Contract Payments
    $contract_payments = [];
    $total_contract_amount = 0;
    foreach ($contract_names as $index => $name) {
        $name = trim($name);
        $amount = floatval($contract_amounts[$index] ?? 0);
        if ($name !== '' && $amount > 0) {
            $contract_payments[] = ['name' => $name, 'amount' => $amount];
            $total_contract_amount += $amount;
        }
    }

    // Process Cheques
    $cheque_payments = [];
    $total_cheque_amount = 0;
    foreach ($cheque_numbers as $index => $number) {
        $number = trim($number);
        $amount = floatval($cheque_amounts[$index] ?? 0);
        if ($number !== '' && $amount > 0) {
            $cheque_payments[] = ['cheque_number' => $number, 'amount' => $amount];
            $total_cheque_amount += $amount;
        }
    }

    // Total Deposit Calculation
    $total_deposit = $part_time_cash + $contract_cash + $total_contract_amount + $total_cheque_amount + $online_part_time_payment + $online_contract_payment - $deposit_less_amount + $extra_deposit;

    // Validation
    if (!$deposit_date) $errors[] = 'Deposit date is required.';
    if ($total_deposit <= 0) $errors[] = 'Total deposit must be greater than zero.';

    // File uploads
    $uploaded_files = [];
    $required_uploads = [
        'proof_cash' => $part_time_cash > 0,
        'proof_contract_cash' => $contract_cash > 0,
        'proof_contract' => $total_contract_amount > 0,
        'proof_cheque' => $total_cheque_amount > 0,
        'proof_online_pt' => $online_part_time_payment > 0,
        'proof_online_contract' => $online_contract_payment > 0,
    ];

    foreach ($required_uploads as $field => $required) {
        if ($required && isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
            $filename = time() . '_' . basename($_FILES[$field]['name']);
            $destination = 'uploads/' . $filename;
            if (move_uploaded_file($_FILES[$field]['tmp_name'], $destination)) {
                $uploaded_files[$field] = 'uploads/' . $filename;
            } else {
                $errors[] = 'Failed to upload ' . $field;
            }
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO deposits (
                deposit_date, part_time_cash, contract_cash, online_part_time_payment, 
                online_contract_payment, deposit_less_amount, extra_deposit, 
                total_deposit, contract_details, cheque_details,
                proof_cash, proof_contract_cash, proof_contract, proof_cheque, proof_online_pt, proof_online_contract, remarks
            ) VALUES (
                :deposit_date, :part_time_cash, :contract_cash, :online_part_time_payment,
                :online_contract_payment, :deposit_less_amount, :extra_deposit,
                :total_deposit, :contract_details, :cheque_details,
                :proof_cash, :proof_contract_cash, :proof_contract, :proof_cheque, :proof_online_pt, :proof_online_contract, :remarks
            )
        ");

        $success = $stmt->execute([
            ':deposit_date' => $deposit_date,
            ':part_time_cash' => $part_time_cash,
            ':contract_cash' => $contract_cash,
            ':online_part_time_payment' => $online_part_time_payment,
            ':online_contract_payment' => $online_contract_payment,
            ':deposit_less_amount' => $deposit_less_amount,
            ':extra_deposit' => $extra_deposit,
            ':total_deposit' => $total_deposit,
            ':contract_details' => json_encode($contract_payments),
            ':cheque_details' => json_encode($cheque_payments),
            ':proof_cash' => $uploaded_files['proof_cash'] ?? null,
            ':proof_contract_cash' => $uploaded_files['proof_contract_cash'] ?? null,
            ':proof_contract' => $uploaded_files['proof_contract'] ?? null,
            ':proof_cheque' => $uploaded_files['proof_cheque'] ?? null,
            ':proof_online_pt' => $uploaded_files['proof_online_pt'] ?? null,
            ':proof_online_contract' => $uploaded_files['proof_online_contract'] ?? null,
            ':remarks' => $remarks
        ]);

        if ($success) {
            $success_message = 'Deposit recorded successfully!';
        } else {
            $errors[] = 'Failed to save deposit. Please check your database.';
        }
    }
}
?>

<!-- HTML remains mostly the same, with dynamic total calculation -->
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Deposit Entry</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
:root {
    --primary-color: #d55053;
    --secondary-color: #f1c095;
    --highlight-color: #fae9d7;
    --text-color: #30232d;
    --bg-color: #ffffff;
}
body { background: var(--bg-color); font-family: 'Segoe UI', sans-serif; color: var(--text-color); }
h2 { color: var(--text-color); }
.card { border-radius: 12px; border: 1px solid var(--secondary-color); box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
.form-label.required:after { content:"*"; color:red; margin-left:4px; }
.btn-primary { background-color: var(--primary-color); border-color: var(--primary-color); }
.btn-primary:hover { background-color: #b03f45; }
.btn-outline-secondary { border-color: var(--secondary-color); color: var(--text-color); }
.btn-outline-secondary:hover { background-color: var(--highlight-color); }
input.form-control, textarea.form-control { background-color: var(--highlight-color); border: 1px solid var(--secondary-color); color: var(--text-color); }
input.form-control:focus, textarea.form-control:focus { border-color: var(--primary-color); box-shadow: 0 0 0 0.2rem rgba(213,80,83,0.25); }
#total_deposit { background-color: #f8f8f8; font-weight: bold; }
.form-section { margin-bottom: 2rem; }
</style>
</head>
<body>
<div class="container py-5">
  <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
    <h2 class="mb-3 mb-md-0">Deposit Entry Form</h2>
    <a href="deposits.php" class="btn btn-outline-secondary">← Back to Deposits</a>
  </div>

  <?php if ($errors): ?>
    <div class="alert alert-danger"><ul><?php foreach ($errors as $e) echo "<li>$e</li>"; ?></ul></div>
  <?php endif; ?>

  <?php if ($success_message): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data">
    <div class="card p-4 shadow-sm">

      <div class="form-section">
        <label class="form-label required">Deposit Date</label>
        <input type="date" name="deposit_date" class="form-control" required>
      </div>

      <div class="form-section row g-3">
        <div class="col-md-6">
          <label class="form-label">Part Time Cash</label>
          <input type="number" name="part_time_cash" step="0.01" class="form-control" oninput="calculateTotalDeposit()">
        </div>
        <div class="col-md-6">
          <label class="form-label">Proof (Cash)</label>
          <input type="file" name="proof_cash" class="form-control">
        </div>
      </div>

      <div class="form-section row g-3">
        <div class="col-md-6">
          <label class="form-label">Contract Cash</label>
          <input type="number" name="contract_cash" step="0.01" class="form-control" oninput="calculateTotalDeposit()">
        </div>
        <div class="col-md-6">
          <label class="form-label">Proof (Contract Cash)</label>
          <input type="file" name="proof_contract_cash" class="form-control">
        </div>
      </div>

      <!-- Contract Payments -->
      <div class="form-section">
        <label class="form-label">Contract Payments</label>
        <div id="contract-fields"></div>
        <button type="button" class="btn btn-sm btn-outline-secondary mt-2" onclick="addContractField()">+ Add Contract</button>
      </div>
      <div class="form-section">
        <label class="form-label">Proof (Contract)</label>
        <input type="file" name="proof_contract" class="form-control">
      </div>

      <!-- Cheques -->
      <div class="form-section">
        <label class="form-label">Cheque Deposits</label>
        <div id="cheque-fields"></div>
        <button type="button" class="btn btn-sm btn-outline-secondary mt-2" onclick="addChequeField()">+ Add Cheque</button>
      </div>
      <div class="form-section">
        <label class="form-label">Proof (Cheque)</label>
        <input type="file" name="proof_cheque" class="form-control">
      </div>

      <!-- Online Payments -->
      <div class="form-section row g-3">
        <div class="col-md-6">
          <label class="form-label">Online Part Time Payment</label>
          <input type="number" name="online_part_time_payment" step="0.01" class="form-control" oninput="calculateTotalDeposit()">
        </div>
        <div class="col-md-6">
          <label class="form-label">Proof (Online PT)</label>
          <input type="file" name="proof_online_pt" class="form-control">
        </div>
      </div>

      <div class="form-section row g-3">
        <div class="col-md-6">
          <label class="form-label">Online Contract Payment</label>
          <input type="number" name="online_contract_payment" step="0.01" class="form-control" oninput="calculateTotalDeposit()">
        </div>
        <div class="col-md-6">
          <label class="form-label">Proof (Online Contract)</label>
          <input type="file" name="proof_online_contract" class="form-control">
        </div>
      </div>

      <!-- Less & Extra -->
      <div class="form-section row g-3">
        <div class="col-md-6">
          <label class="form-label">Deposit Less Amount</label>
          <input type="number" name="deposit_less_amount" step="0.01" class="form-control" oninput="calculateTotalDeposit()">
        </div>
        <div class="col-md-6">
          <label class="form-label">Extra Deposit</label>
          <input type="number" name="extra_deposit" step="0.01" class="form-control" oninput="calculateTotalDeposit()">
        </div>
      </div>

      <div class="form-section">
        <label class="form-label">Total Deposit</label>
        <input type="text" id="total_deposit" class="form-control" readonly>
      </div>

      <div class="form-section">
        <label class="form-label">Remarks</label>
        <textarea name="remarks" class="form-control" rows="3"></textarea>
      </div>

      <div class="text-end">
        <button type="submit" class="btn btn-primary px-4">Submit</button>
      </div>
    </div>
  </form>
</div>

<script>
function addContractField() {
  const container = document.getElementById('contract-fields');
  const div = document.createElement('div');
  div.classList.add('row', 'g-3', 'align-items-center', 'mt-2');
  div.innerHTML = `
    <div class="col-md-6">
      <input type="text" name="contract_name[]" class="form-control" placeholder="Contract Name">
    </div>
    <div class="col-md-4">
      <input type="number" name="contract_amount[]" class="form-control" placeholder="Amount" step="0.01" oninput="calculateTotalDeposit()">
    </div>
    <div class="col-md-2">
      <button type="button" class="btn btn-danger" onclick="this.closest('.row').remove(); calculateTotalDeposit()">Remove</button>
    </div>
  `;
  container.appendChild(div);
}

function addChequeField() {
  const container = document.getElementById('cheque-fields');
  const div = document.createElement('div');
  div.classList.add('row', 'g-3', 'align-items-center', 'mt-2');
  div.innerHTML = `
    <div class="col-md-4">
      <input type="text" name="cheque_number[]" class="form-control" placeholder="Cheque Number">
    </div>
    <div class="col-md-4">
      <input type="number" name="cheque_amount[]" class="form-control" placeholder="Amount" step="0.01" oninput="calculateTotalDeposit()">
    </div>
    <div class="col-md-4">
      <button type="button" class="btn btn-danger" onclick="this.closest('.row').remove(); calculateTotalDeposit()">Remove</button>
    </div>
  `;
  container.appendChild(div);
}

function calculateTotalDeposit() {
  const ptCash = parseFloat(document.querySelector('[name="part_time_cash"]').value) || 0;
  const contractCash = parseFloat(document.querySelector('[name="contract_cash"]').value) || 0;
  const onlinePT = parseFloat(document.querySelector('[name="online_part_time_payment"]').value) || 0;
  const onlineContract = parseFloat(document.querySelector('[name="online_contract_payment"]').value) || 0;
  const lessAmount = parseFloat(document.querySelector('[name="deposit_less_amount"]').value) || 0;
  const extra = parseFloat(document.querySelector('[name="extra_deposit"]').value) || 0;

  let contractTotal = 0;
  document.querySelectorAll('[name="contract_amount[]"]').forEach(input => contractTotal += parseFloat(input.value) || 0);

  let chequeTotal = 0;
  document.querySelectorAll('[name="cheque_amount[]"]').forEach(input => chequeTotal += parseFloat(input.value) || 0);

  const total = ptCash + contractCash + contractTotal + chequeTotal + onlinePT + onlineContract - lessAmount + extra;
  document.getElementById('total_deposit').value = total.toFixed(2);
}
</script>
</body>
</html>
