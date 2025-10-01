<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$deposit_id = intval($_GET['id'] ?? 0);
if (!$deposit_id) die("Invalid deposit ID.");

$error_messages = [];
$success_message = '';

$stmt = $pdo->prepare("SELECT * FROM deposits WHERE id = ?");
$stmt->execute([$deposit_id]);
$deposit = $stmt->fetch();
if (!$deposit) die("Deposit not found.");

$existing_contracts = json_decode($deposit['contract_details'], true) ?: [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $deposit_date = $_POST['deposit_date'] ?? null;
    $part_time_cash = (float)($_POST['part_time_cash'] ?? 0);
    $online_part_time_payment = (float)($_POST['online_part_time_payment'] ?? 0);
    $online_contract_payment = (float)($_POST['online_contract_payment'] ?? 0);
    $deposit_less_amount = (float)($_POST['deposit_less_amount'] ?? 0);
    $extra_deposit = (float)($_POST['extra_deposit'] ?? 0);
    $remarks = $_POST['remarks'] ?? '';

    $contract_names = $_POST['contract_name'] ?? [];
    $contract_amounts = $_POST['contract_amount'] ?? [];

    $contract_payments = [];
    $total_contract_amount = 0;
    foreach ($contract_names as $i => $name) {
        $amt = (float)($contract_amounts[$i] ?? 0);
        if (trim($name) !== '' && $amt > 0) {
            $contract_payments[] = ['name' => trim($name), 'amount' => $amt];
            $total_contract_amount += $amt;
        }
    }

    $total_deposit = $part_time_cash + $total_contract_amount + $online_part_time_payment + $online_contract_payment - $deposit_less_amount + $extra_deposit;

    if (!$deposit_date) $error_messages[] = "Deposit date is required.";
    if ($total_deposit <= 0) $error_messages[] = "Total deposit must be greater than zero.";

    $uploaded_files = [];
    $upload_fields = ['proof_cash','proof_contract','proof_online_pt','proof_online_contract'];
    foreach ($upload_fields as $field) {
        if(isset($_FILES[$field]) && $_FILES[$field]['error']===UPLOAD_ERR_OK){
            $filename=time().'_'.basename($_FILES[$field]['name']);
            $dest='uploads/'.$filename;
            if(move_uploaded_file($_FILES[$field]['tmp_name'],$dest)){
                $uploaded_files[$field]=$filename;
                if(!empty($deposit[$field]) && file_exists('uploads/'.$deposit[$field])) unlink('uploads/'.$deposit[$field]);
            }else $error_messages[]="Failed to upload file for $field.";
        }else{
            $uploaded_files[$field]=$deposit[$field];
        }
    }

    if(empty($error_messages)){
        $stmt=$pdo->prepare("
            UPDATE deposits SET 
                deposit_date=:deposit_date,
                part_time_cash=:part_time_cash,
                online_part_time_payment=:online_part_time_payment,
                online_contract_payment=:online_contract_payment,
                deposit_less_amount=:deposit_less_amount,
                extra_deposit=:extra_deposit,
                total_deposit=:total_deposit,
                contract_details=:contract_details,
                proof_cash=:proof_cash,
                proof_contract=:proof_contract,
                proof_online_pt=:proof_online_pt,
                proof_online_contract=:proof_online_contract,
                remarks=:remarks
            WHERE id=:id
        ");
        $updated=$stmt->execute([
            ':deposit_date'=>$deposit_date,
            ':part_time_cash'=>$part_time_cash,
            ':online_part_time_payment'=>$online_part_time_payment,
            ':online_contract_payment'=>$online_contract_payment,
            ':deposit_less_amount'=>$deposit_less_amount,
            ':extra_deposit'=>$extra_deposit,
            ':total_deposit'=>$total_deposit,
            ':contract_details'=>json_encode($contract_payments),
            ':proof_cash'=>$uploaded_files['proof_cash'],
            ':proof_contract'=>$uploaded_files['proof_contract'],
            ':proof_online_pt'=>$uploaded_files['proof_online_pt'],
            ':proof_online_contract'=>$uploaded_files['proof_online_contract'],
            ':remarks'=>$remarks,
            ':id'=>$deposit_id
        ]);

        if($updated){
            $success_message="Deposit updated successfully.";
            $stmt=$pdo->prepare("SELECT * FROM deposits WHERE id=?");
            $stmt->execute([$deposit_id]);
            $deposit=$stmt->fetch();
            $existing_contracts=json_decode($deposit['contract_details'],true)?:[];
        }else $error_messages[]="Failed to update deposit.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Deposit #<?=htmlspecialchars($deposit_id)?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {background:#ffffff; color:#30232d; font-family:'Segoe UI',sans-serif;}
h2{color:#30232d;}
.btn-primary{background:#d55053; border-color:#d55053;}
.btn-primary:hover{background:#c14244; border-color:#c14244;}
.form-control{background:#fae9d7; border:1px solid #f1c095; color:#30232d;}
.form-control:focus{border-color:#f1c095; box-shadow:0 0 5px #f1c095;}
.form-label{color:#30232d;}
.form-section{margin-bottom:1.5rem;}
.contract-row{margin-bottom:.5rem;}
.required:after{content:"*"; color:red; margin-left:4px;}
.alert{border-radius:.5rem;}
.proof-preview{max-height:80px; display:block; margin-top:5px;}
</style>
</head>
<body>
<div class="container py-5">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Edit Deposit #<?=htmlspecialchars($deposit_id)?></h2>
    <a href="deposits.php" class="btn btn-outline-secondary">← Back to Deposits</a>
  </div>

  <?php if($error_messages): ?>
    <div class="alert alert-danger"><ul><?php foreach($error_messages as $err): ?><li><?=htmlspecialchars($err)?></li><?php endforeach;?></ul></div>
  <?php endif; ?>

  <?php if($success_message): ?>
    <div class="alert alert-success"><?=htmlspecialchars($success_message)?></div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data" id="deposit-form">
    <!-- Deposit Date -->
    <div class="form-section">
      <label class="form-label required" for="deposit_date">Deposit Date</label>
      <input type="date" id="deposit_date" name="deposit_date" class="form-control" required value="<?=htmlspecialchars($deposit['deposit_date'])?>">
    </div>

    <!-- Part Time Cash & Proof -->
    <div class="form-section row g-3">
      <div class="col-md-6">
        <label class="form-label">Part Time Cash</label>
        <input type="number" step="0.01" min="0" name="part_time_cash" id="part_time_cash" class="form-control" oninput="calculateTotalDeposit()" value="<?=htmlspecialchars($deposit['part_time_cash'])?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Proof (Cash)</label>
        <input type="file" name="proof_cash" class="form-control" accept="image/*,application/pdf">
        <?php if(!empty($deposit['proof_cash'])): ?>
          <a href="uploads/<?=htmlspecialchars($deposit['proof_cash'])?>" target="_blank" class="mt-1 d-block">View current file</a>
        <?php else: ?><small class="text-muted">No file uploaded</small><?php endif;?>
      </div>
    </div>

    <!-- Contract Payments -->
    <div class="form-section">
      <label class="form-label">Contract Payments</label>
      <div id="contract-fields">
        <?php foreach($existing_contracts as $c): ?>
          <div class="row g-3 align-items-center contract-row">
            <div class="col-md-6"><input type="text" name="contract_name[]" class="form-control" placeholder="Contract Name" value="<?=htmlspecialchars($c['name'])?>"></div>
            <div class="col-md-4"><input type="number" name="contract_amount[]" class="form-control" placeholder="Amount" step="0.01" min="0" oninput="calculateTotalDeposit()" value="<?=htmlspecialchars($c['amount'])?>"></div>
            <div class="col-md-2"><button type="button" class="btn btn-danger" onclick="this.closest('.contract-row').remove(); calculateTotalDeposit()">Remove</button></div>
          </div>
        <?php endforeach;?>
      </div>
      <button type="button" class="btn btn-sm btn-outline-secondary mt-2" onclick="addContractField()">+ Add Contract</button>
    </div>

    <!-- Proof (Contract) -->
    <div class="form-section">
      <label class="form-label">Proof (Contract)</label>
      <input type="file" name="proof_contract" class="form-control" accept="image/*,application/pdf">
      <?php if(!empty($deposit['proof_contract'])): ?>
        <a href="uploads/<?=htmlspecialchars($deposit['proof_contract'])?>" target="_blank" class="mt-1 d-block">View current file</a>
      <?php else:?><small class="text-muted">No file uploaded</small><?php endif;?>
    </div>

    <!-- Online Payments -->
    <div class="form-section row g-3">
      <div class="col-md-6">
        <label class="form-label">Online Part Time Payment</label>
        <input type="number" step="0.01" min="0" name="online_part_time_payment" id="online_part_time_payment" class="form-control" oninput="calculateTotalDeposit()" value="<?=htmlspecialchars($deposit['online_part_time_payment'])?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Proof (Online PT)</label>
        <input type="file" name="proof_online_pt" class="form-control" accept="image/*,application/pdf">
        <?php if(!empty($deposit['proof_online_pt'])): ?>
          <a href="uploads/<?=htmlspecialchars($deposit['proof_online_pt'])?>" target="_blank" class="mt-1 d-block">View current file</a>
        <?php else:?><small class="text-muted">No file uploaded</small><?php endif;?>
      </div>
    </div>

    <div class="form-section row g-3">
      <div class="col-md-6">
        <label class="form-label">Online Contract Payment</label>
        <input type="number" step="0.01" min="0" name="online_contract_payment" id="online_contract_payment" class="form-control" oninput="calculateTotalDeposit()" value="<?=htmlspecialchars($deposit['online_contract_payment'])?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Proof (Online Contract)</label>
        <input type="file" name="proof_online_contract" class="form-control" accept="image/*,application/pdf">
        <?php if(!empty($deposit['proof_online_contract'])): ?>
          <a href="uploads/<?=htmlspecialchars($deposit['proof_online_contract'])?>" target="_blank" class="mt-1 d-block">View current file</a>
        <?php else:?><small class="text-muted">No file uploaded</small><?php endif;?>
      </div>
    </div>

    <!-- Extra Details -->
    <div class="form-section row g-3">
      <div class="col-md-6"><label class="form-label">Deposit Less Amount</label><input type="number" step="0.01" min="0" name="deposit_less_amount" id="deposit_less_amount" class="form-control" oninput="calculateTotalDeposit()" value="<?=htmlspecialchars($deposit['deposit_less_amount'])?>"></div>
      <div class="col-md-6"><label class="form-label">Extra Deposit</label><input type="number" step="0.01" min="0" name="extra_deposit" id="extra_deposit" class="form-control" oninput="calculateTotalDeposit()" value="<?=htmlspecialchars($deposit['extra_deposit'])?>"></div>
    </div>

    <div class="form-section"><label class="form-label">Total Deposit</label><input type="text" id="total_deposit" class="form-control bg-light" readonly value="<?=htmlspecialchars(number_format($deposit['total_deposit'],2))?>"></div>

    <div class="form-section"><label class="form-label">Remarks</label><textarea name="remarks" class="form-control" rows="3"><?=htmlspecialchars($deposit['remarks'])?></textarea></div>

    <div class="text-end"><button type="submit" class="btn btn-primary px-4">Update Deposit</button></div>
  </form>
</div>

<script>
function addContractField(){
  const container=document.getElementById('contract-fields');
  const div=document.createElement('div');
  div.classList.add('row','g-3','align-items-center','contract-row','mt-2');
  div.innerHTML=`<div class="col-md-6"><input type="text" name="contract_name[]" class="form-control" placeholder="Contract Name"></div>
  <div class="col-md-4"><input type="number" name="contract_amount[]" class="form-control" placeholder="Amount" step="0.01" min="0" oninput="calculateTotalDeposit()"></div>
  <div class="col-md-2"><button type="button" class="btn btn-danger" onclick="this.closest('.contract-row').remove(); calculateTotalDeposit()">Remove</button></div>`;
  container.appendChild(div);
}

function calculateTotalDeposit(){
  const pt=parseFloat(document.getElementById('part_time_cash').value)||0;
  const onlinePT=parseFloat(document.getElementById('online_part_time_payment').value)||0;
  const onlineC=parseFloat(document.getElementById('online_contract_payment').value)||0;
  const less=parseFloat(document.getElementById('deposit_less_amount').value)||0;
  const extra=parseFloat(document.getElementById('extra_deposit').value)||0;
  let contractTotal=0;
  document.querySelectorAll('[name="contract_amount[]"]').forEach(i=>{contractTotal+=parseFloat(i.value)||0;});
  document.getElementById('total_deposit').value=(pt+onlinePT+onlineC+contractTotal-less+extra).toFixed(2);
}

window.onload=function(){calculateTotalDeposit();['part_time_cash','online_part_time_payment','online_contract_payment','deposit_less_amount','extra_deposit'].forEach(id=>document.getElementById(id).addEventListener('input',calculateTotalDeposit));};
</script>
</body>
</html>
