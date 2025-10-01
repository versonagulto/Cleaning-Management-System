<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Fetch categories for dropdown
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);
$message = '';

$uploadDir = __DIR__ . '/uploads/';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $expense_no = $_POST['expense_no'];
    $receipt_no = trim($_POST['receipt_no']);
    $expense_date = $_POST['date'];
    $description = trim($_POST['description']);
    $subtotal = floatval($_POST['subtotal']);
    $vat_type = $_POST['vat_type'] ?? 'with';
    $category_id = intval($_POST['category_id'] ?? 0);

    if ($vat_type === 'with') {
        $vat = round($subtotal * 0.05, 2);
        $total = round($subtotal + $vat, 2);
    } else {
        $vat = 0;
        $total = $subtotal;
    }

    // Handle file upload
    $receiptFileName = '';
    if (isset($_FILES['receipt_file']) && $_FILES['receipt_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['receipt_file'];
        $allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];
        if (!in_array($file['type'], $allowedTypes)) die('Invalid file type. Only JPG, PNG, PDF allowed.');
        if ($file['size'] > 5 * 1024 * 1024) die('File size exceeds 5MB.');

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $receiptFileName = uniqid('receipt_', true) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $uploadDir . $receiptFileName)) die('Failed to upload receipt file.');
    } elseif ($action === 'add') {
        die('Proof of receipt is required.');
    } else {
        if ($action === 'edit' && $id > 0) {
            $stmt = $pdo->prepare("SELECT receipt_file FROM expenses WHERE id = ?");
            $stmt->execute([$id]);
            $oldFile = $stmt->fetchColumn();
            $receiptFileName = $oldFile;
        }
    }

    if ($action === 'add') {
        $stmt = $pdo->prepare("INSERT INTO expenses (expense_no, receipt_no, expense_date, details, amount, vat, total, receipt_file, category_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$expense_no, $receipt_no, $expense_date, $description, $subtotal, $vat, $total, $receiptFileName, $category_id]);
        header("Location: expenses.php?msg=" . urlencode("Expense added successfully!"));
        exit();
    } elseif ($action === 'edit' && $id > 0) {
        $stmt = $pdo->prepare("UPDATE expenses SET expense_no=?, receipt_no=?, expense_date=?, details=?, amount=?, vat=?, total=?, receipt_file=?, category_id=? WHERE id=?");
        $stmt->execute([$expense_no, $receipt_no, $expense_date, $description, $subtotal, $vat, $total, $receiptFileName, $category_id, $id]);
        header("Location: expenses.php?msg=" . urlencode("Expense updated."));
        exit();
    }
}

if ($action === 'delete' && $id > 0) {
    $stmt = $pdo->prepare("SELECT receipt_file FROM expenses WHERE id=?");
    $stmt->execute([$id]);
    $fileToDelete = $stmt->fetchColumn();
    if ($fileToDelete && file_exists($uploadDir . $fileToDelete)) unlink($uploadDir . $fileToDelete);

    $pdo->prepare("DELETE FROM expenses WHERE id=?")->execute([$id]);
    header("Location: expenses.php?msg=" . urlencode("Expense deleted."));
    exit();
}

$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';

$where = [];
$params = [];
if ($startDate) { $where[] = "expense_date >= :startDate"; $params['startDate'] = $startDate; }
if ($endDate) { $where[] = "expense_date <= :endDate"; $params['endDate'] = $endDate; }
$whereSQL = $where ? "WHERE ".implode(' AND ',$where) : '';

$expenses = $pdo->prepare("SELECT e.*, c.name AS category_name FROM expenses e LEFT JOIN categories c ON e.category_id=c.id $whereSQL ORDER BY expense_date DESC");
$expenses->execute($params);
$expenses = $expenses->fetchAll();

$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Expenses - Cleaning Management</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
function calculateVatAndTotal() {
    let subtotal = parseFloat(document.getElementById('subtotal').value)||0;
    let vatType = document.getElementById('vat_type').value;
    let vat = 0, total = subtotal;
    if(vatType==='with'){ vat=+(subtotal*0.05).toFixed(2); total=+(subtotal+vat).toFixed(2);}
    document.getElementById('vat').value=vat;
    document.getElementById('total').value=total;
}
</script>
</head>
<body class="bg-gray-100 font-sans">

<!-- Sidebar -->
<div class="fixed top-0 left-0 h-full w-56 bg-gray-800 text-gray-200 flex flex-col">
    <div class="text-center py-6 font-bold text-xl text-yellow-400">Al Thabitah Services</div>
    <nav class="flex flex-col px-4">
        <a href="index.php" class="py-2 px-3 rounded hover:bg-yellow-400 hover:text-gray-800">Dashboard</a>
        <a href="expenses.php" class="py-2 px-3 rounded bg-yellow-400 text-gray-800 font-semibold">Expenses</a>
        <a href="categories.php" class="py-2 px-3 rounded hover:bg-yellow-400 hover:text-gray-800">Categories</a>
        <a href="logout.php" class="py-2 px-3 rounded hover:bg-yellow-400 hover:text-gray-800 mt-auto">Logout</a>
    </nav>
</div>

<!-- Main Content -->
<div class="ml-56 p-8">
<h1 class="text-2xl font-bold mb-6"><?= ($action==='edit')?'Edit Expense':'Expenses' ?></h1>

<?php if($msg): ?>
<div class="bg-green-100 text-green-800 p-3 rounded mb-4"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<?php if($action==='add' || ($action==='edit' && $id>0)):
    if($action==='edit') {
        $stmt=$pdo->prepare("SELECT * FROM expenses WHERE id=?"); $stmt->execute([$id]); $expense=$stmt->fetch();
        if(!$expense){ echo "<p>Expense not found.</p>"; exit(); }
    } else {
        $stmt=$pdo->query("SELECT expense_no FROM expenses ORDER BY id DESC LIMIT 1"); $lastNo=$stmt->fetchColumn();
        $nextNum = ($lastNo && preg_match('/EXP-AT(\d+)/',$lastNo,$m)) ? intval($m[1])+1 : 1;
        $nextExpenseNo = 'EXP-AT'.str_pad($nextNum,4,'0',STR_PAD_LEFT);
        $expense=['expense_no'=>$nextExpenseNo,'receipt_no'=>'','expense_date'=>date('Y-m-d'),'details'=>'','amount'=>'','vat'=>'','total'=>'','receipt_file'=>'','category_id'=>''];
    }
?>
<div class="bg-white p-8 rounded-lg shadow max-w-3xl mx-auto">
<form method="POST" enctype="multipart/form-data" oninput="calculateVatAndTotal()" class="space-y-4">
  <div>
    <label class="block font-semibold">Expense No.</label>
    <input type="text" name="expense_no" class="w-full border rounded px-3 py-2" value="<?= htmlspecialchars($expense['expense_no']) ?>" readonly>
  </div>
  <div>
    <label class="block font-semibold">Receipt No.</label>
    <input type="text" name="receipt_no" class="w-full border rounded px-3 py-2" value="<?= htmlspecialchars($expense['receipt_no']) ?>" required>
  </div>
  <div>
    <label class="block font-semibold">Date</label>
    <input type="date" name="date" class="w-full border rounded px-3 py-2" value="<?= htmlspecialchars($expense['expense_date']) ?>" required>
  </div>
  <div>
    <label class="block font-semibold">Description</label>
    <textarea name="description" rows="3" class="w-full border rounded px-3 py-2" required><?= htmlspecialchars($expense['details']) ?></textarea>
  </div>
  <div class="flex items-center gap-2">
    <div class="flex-1">
      <label class="block font-semibold">Category</label>
      <select name="category_id" class="w-full border rounded px-3 py-2" required>
        <option value="">-- Select Category --</option>
        <?php foreach($categories as $c): ?>
          <option value="<?= $c['id'] ?>" <?= ($expense['category_id']??'')==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <a href="categories.php" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded text-sm mt-6 inline-block">Manage Categories</a>
    </div>
  </div>
  <div class="grid grid-cols-2 gap-4">
    <div>
      <label class="block font-semibold">Subtotal (AED)</label>
      <input type="number" step="0.01" id="subtotal" name="subtotal" class="w-full border rounded px-3 py-2" value="<?= htmlspecialchars($expense['amount']) ?>" required>
    </div>
    <div>
      <label class="block font-semibold">VAT Type</label>
      <select id="vat_type" name="vat_type" class="w-full border rounded px-3 py-2">
        <option value="with" <?= ($expense['vat']>0)?'selected':'' ?>>With VAT</option>
        <option value="without" <?= ($expense['vat']==0)?'selected':'' ?>>Without VAT</option>
      </select>
    </div>
  </div>
  <div class="grid grid-cols-2 gap-4">
    <div>
      <label class="block font-semibold">VAT Amount (AED)</label>
      <input type="number" step="0.01" id="vat" name="vat" class="w-full border rounded px-3 py-2" value="<?= htmlspecialchars($expense['vat']) ?>" readonly>
    </div>
    <div>
      <label class="block font-semibold">Total (AED)</label>
      <input type="number" step="0.01" id="total" name="total" class="w-full border rounded px-3 py-2" value="<?= htmlspecialchars($expense['total']) ?>" readonly>
    </div>
  </div>
  <div>
    <label class="block font-semibold">Upload Proof of Receipt (PDF, JPG, PNG)<?= $action==='add'?' *':'' ?></label>
    <input type="file" name="receipt_file" class="w-full border rounded px-3 py-2" <?= $action==='add'?'required':'' ?> accept=".pdf,.jpg,.jpeg,.png">
    <?php if($action==='edit' && !empty($expense['receipt_file'])): ?>
    <p class="text-sm mt-1">Current file: <a href="uploads/<?= htmlspecialchars($expense['receipt_file']) ?>" target="_blank" class="text-blue-600 underline"><?= htmlspecialchars($expense['receipt_file']) ?></a></p>
    <?php endif; ?>
  </div>
  <div class="flex gap-4">
    <button type="submit" class="bg-yellow-400 hover:bg-yellow-500 text-gray-800 font-semibold px-6 py-2 rounded"> <?= $action==='edit'?'Update Expense':'Add Expense' ?> </button>
    <a href="expenses.php" class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-6 py-2 rounded font-semibold">Cancel</a>
  </div>
</form>
</div>

<?php else: ?>
<!-- Filters -->
<form method="GET" class="flex flex-wrap gap-4 mb-4 items-end">
  <div>
    <label class="block font-semibold">From:</label>
    <input type="date" name="start_date" class="border rounded px-3 py-2" value="<?= htmlspecialchars($startDate) ?>">
  </div>
  <div>
    <label class="block font-semibold">To:</label>
    <input type="date" name="end_date" class="border rounded px-3 py-2" value="<?= htmlspecialchars($endDate) ?>">
  </div>
  <div class="flex gap-2">
    <button type="submit" class="bg-yellow-400 hover:bg-yellow-500 text-gray-800 px-4 py-2 rounded font-semibold">Filter</button>
    <a href="expenses.php" class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded font-semibold">Reset</a>
  </div>
</form>

<div class="flex gap-2 mb-4">
  <a href="expenses.php?action=add" class="bg-yellow-400 hover:bg-yellow-500 text-gray-800 px-4 py-2 rounded font-semibold">Add New Expense</a>
  <button onclick="window.print()" class="bg-yellow-400 hover:bg-yellow-500 text-gray-800 px-4 py-2 rounded font-semibold">Print Report</button>
</div>

<?php if(empty($expenses)): ?>
<p>No expenses found.</p>
<?php else: ?>
<div class="overflow-x-auto">
<table class="min-w-full bg-white rounded-lg shadow">
  <thead class="bg-yellow-400 text-gray-800 font-semibold">
    <tr>
      <th class="p-3">Expense No.</th>
      <th class="p-3">Date</th>
      <th class="p-3">Description</th>
      <th class="p-3 text-right">Amount</th>
      <th class="p-3 text-right">VAT</th>
      <th class="p-3 text-right">Total</th>
      <th class="p-3">Category</th>
      <th class="p-3">Receipt</th>
      <th class="p-3">Actions</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach($expenses as $e): ?>
    <tr class="border-b">
      <td class="p-3"><?= htmlspecialchars($e['expense_no']) ?></td>
      <td class="p-3"><?= htmlspecialchars($e['expense_date']) ?></td>
      <td class="p-3"><?= htmlspecialchars($e['details']) ?></td>
      <td class="p-3 text-right"><?= number_format($e['amount'],2) ?></td>
      <td class="p-3 text-right"><?= number_format($e['vat'],2) ?></td>
      <td class="p-3 text-right"><?= number_format($e['total'],2) ?></td>
      <td class="p-3"><?= htmlspecialchars($e['category_name']??'N/A') ?></td>
      <td class="p-3"><?= $e['receipt_file']?'<a href="uploads/'.htmlspecialchars($e['receipt_file']).'" target="_blank" class="text-blue-600 underline">View</a>':'N/A' ?></td>
      <td class="p-3 flex flex-wrap gap-1">
        <a href="expenses.php?action=edit&id=<?= $e['id'] ?>" class="bg-blue-500 hover:bg-blue-600 text-white px-2 py-1 rounded text-sm">Edit</a>
        <a href="expenses.php?action=delete&id=<?= $e['id'] ?>" onclick="return confirm('Delete this expense?');" class="bg-red-500 hover:bg-red-600 text-white px-2 py-1 rounded text-sm">Delete</a>
        <button onclick="window.open('print_expense.php?id=<?= $e['id'] ?>','_blank','width=800,height=600')" class="bg-gray-500 hover:bg-gray-600 text-white px-2 py-1 rounded text-sm">Print</button>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot class="font-semibold">
    <tr>
      <td colspan="3" class="text-right p-3">Totals:</td>
      <td class="text-right p-3"><?= number_format(array_sum(array_column($expenses,'amount')),2) ?></td>
      <td class="text-right p-3"><?= number_format(array_sum(array_column($expenses,'vat')),2) ?></td>
      <td class="text-right p-3"><?= number_format(array_sum(array_column($expenses,'total')),2) ?></td>
      <td colspan="3"></td>
    </tr>
  </tfoot>
</table>
</div>
<?php endif; ?>
<?php endif; ?>
</div>
</body>
</html>
