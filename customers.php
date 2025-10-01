<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Pagination settings
$perPage = 15;
$page = isset($_GET['page']) && is_numeric($_GET['page']) && $_GET['page'] > 0 ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $perPage;

$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    if ($action === 'add') {
        $stmt = $pdo->prepare("INSERT INTO customers (name, email, phone, address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $phone, $address]);
        header("Location: customers.php?msg=" . urlencode("Customer added successfully!"));
        exit();
    } elseif ($action === 'edit' && $id > 0) {
        $stmt = $pdo->prepare("UPDATE customers SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?");
        $stmt->execute([$name, $email, $phone, $address, $id]);
        header("Location: customers.php?msg=" . urlencode("Customer updated."));
        exit();
    }
}

if ($action === 'delete' && $id > 0) {
    $pdo->prepare("DELETE FROM customers WHERE id = ?")->execute([$id]);
    header("Location: customers.php?msg=" . urlencode("Customer deleted."));
    exit();
}

// Get total customers count for pagination
$totalCustomers = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$totalPages = ceil($totalCustomers / $perPage);

// Fetch customers for current page only
$stmt = $pdo->prepare("SELECT * FROM customers ORDER BY name ASC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$customers = $stmt->fetchAll();

$msg = $_GET['msg'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Customers - CRM</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<meta name="viewport" content="width=device-width, initial-scale=1">
<!-- Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background-color: #ffffff;
    color: #30232d;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    margin: 0;
    padding: 30px 20px 60px;
    line-height: 1.5;
}

/* Back button */
.back-btn {
    display: inline-flex;
    align-items: center;
    color: #d55053;
    font-weight: 700;
    text-decoration: none;
    font-size: 1.1rem;
    margin-bottom: 30px;
    transition: color 0.3s ease;
}
.back-btn svg { margin-right: 8px; fill: #d55053; transition: fill 0.3s ease; }
.back-btn:hover { color: #fae9d7; }
.back-btn:hover svg { fill: #fae9d7; }

h2 {
    color: #30232d;
    font-weight: 800;
    margin-bottom: 10px;
    letter-spacing: 0.05em;
}
h4.subtitle {
    color: #d55053;
    font-weight: 600;
    margin-bottom: 25px;
}

/* Alerts */
.alert {
    background-color: #d55053;
    color: #ffffff;
    font-weight: 700;
    border-radius: 8px;
    padding: 16px 24px;
    margin-bottom: 30px;
    opacity: 0;
    transition: opacity 0.6s ease;
}
.alert.show { opacity: 1; }

/* Buttons */
.btn-primary { background-color: #d55053; border: none; font-weight: 700; padding: 12px 28px; border-radius: 8px; transition: background-color 0.3s ease; }
.btn-primary:hover { background-color: #fae9d7; color: #30232d; }
.btn-secondary { background-color: #f1c095; border: none; color: #30232d; font-weight: 700; padding: 12px 24px; border-radius: 8px; }
.btn-secondary:hover { background-color: #fae9d7; color: #30232d; }
.btn-outline-success { color: #d55053; border-color: #d55053; font-weight: 700; }
.btn-outline-success:hover { background-color: #d55053; color: #fff; }
.btn-outline-light { color: #30232d; border-color: #f1c095; font-weight: 700; }
.btn-outline-light:hover { background-color: #f1c095; color: #30232d; }
.btn-info { background-color: #d55053; color: #fff; }
.btn-info:hover { background-color: #fae9d7; color: #30232d; }
.btn-danger { background-color: #d55053; color: #fff; }
.btn-danger:hover { background-color: #fae9d7; color: #30232d; }

/* Card */
.card {
    background-color: #fae9d7;
    border: 1px solid #f1c095;
    border-radius: 14px;
    padding: 20px;
    margin-bottom: 30px;
}
.card p { margin-bottom: 0; }

/* Form */
.form-group label { font-weight: 700; color: #30232d; }
.form-control, textarea.form-control {
    background: #ffffff;
    border: 1.5px solid #f1c095;
    color: #30232d;
    border-radius: 8px;
    font-size: 1rem;
    padding: 12px 14px;
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
}
.form-control::placeholder { color: #d55053; font-style: italic; opacity: 1; }
.form-control:focus {
    border-color: #d55053;
    box-shadow: 0 0 10px #d55053;
    outline: none;
}

/* Table */
.table {
    color: #30232d;
    border-collapse: separate;
    border-spacing: 0 10px;
    font-size: 0.95rem;
}
.table thead th {
    border-bottom: 2.5px solid #f1c095;
    font-weight: 800;
    color: #30232d;
    letter-spacing: 0.05em;
}
.table tbody tr {
    background-color: #fae9d7;
    cursor: default;
    border-radius: 14px;
    transition: background-color 0.3s ease;
}
.table tbody tr:nth-child(odd) { background-color: #f1c095; }
.table tbody tr:hover { background-color: #d55053; color: #fff; }
.table td, .table th { vertical-align: middle; padding: 16px 20px; border: none; }
.table .btn { padding: 8px 14px; font-size: 0.9rem; font-weight: 700; border-radius: 8px; transition: background-color 0.3s ease; }
.table .btn:hover { outline: none; }

/* Search input */
#searchInput {
    background: #ffffff;
    border: 1.5px solid #f1c095;
    color: #30232d;
    font-size: 1.1rem;
    padding: 14px 22px;
    border-radius: 12px;
    margin-bottom: 28px;
    font-weight: 600;
}
#searchInput::placeholder { color: #d55053; font-style: italic; }
#searchInput:focus { border-color: #d55053; box-shadow: 0 0 10px #d55053; outline: none; }

/* Pagination */
.pagination .page-link { color: #30232d; background-color: #f1c095; border: 1.5px solid #f1c095; border-radius: 10px; font-weight: 700; }
.pagination .page-link:hover { background-color: #d55053; color: #fff; }
.pagination .page-item.active .page-link { background-color: #d55053; color: #fff; border-color: #d55053; }

/* Responsive */
@media (max-width: 768px) {
    .table-responsive { overflow-x: auto; }
}
</style>
</head>
<body>

<a href="index.php" class="back-btn" aria-label="Back to Dashboard">
    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="#d55053" viewBox="0 0 16 16">
        <path fill-rule="evenodd" d="M15 8a.5.5 0 0 1-.5.5H3.707l4.147 4.146a.5.5 0 0 1-.708.708l-5-5a.5.5 0 0 1 0-.708l5-5a.5.5 0 1 1 .708.708L3.707 7.5H14.5A.5.5 0 0 1 15 8z"/>
    </svg>
    Back to Dashboard
</a>

<main class="content" role="main">

<h2>Customers</h2>
<h4 class="subtitle">Manage your client list efficiently</h4>

<?php if ($msg): ?>
    <div class="alert show" role="alert"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<?php if ($action === 'add' || ($action === 'edit' && $id > 0)):
    if ($action === 'edit') {
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
        $stmt->execute([$id]);
        $customer = $stmt->fetch();
        if (!$customer) { echo "<p>Customer not found.</p>"; exit(); }
    } else { $customer = ['name'=>'', 'email'=>'', 'phone'=>'', 'address'=>'']; }
?>
<div class="card p-4 mb-4">
    <form method="POST" action="customers.php?action=<?= htmlspecialchars($action) ?><?= $id ? "&id=$id" : '' ?>" novalidate>
        <div class="form-group">
            <label for="nameInput">Customer Name <span style="color:#d55053;">*</span></label>
            <input type="text" name="name" id="nameInput" required class="form-control" value="<?= htmlspecialchars($customer['name']) ?>" placeholder="Enter full name" />
        </div>
        <div class="form-group">
            <label for="emailInput">Email</label>
            <input type="email" name="email" id="emailInput" class="form-control" value="<?= htmlspecialchars($customer['email']) ?>" placeholder="example@example.com" />
        </div>
        <div class="form-group">
            <label for="phoneInput">Phone</label>
            <input type="tel" name="phone" id="phoneInput" class="form-control" value="<?= htmlspecialchars($customer['phone']) ?>" placeholder="+971 50 123 4567" />
        </div>
        <div class="form-group">
            <label for="addressInput">Address</label>
            <textarea name="address" id="addressInput" class="form-control" placeholder="Customer address" rows="3"><?= htmlspecialchars($customer['address']) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary"><?= $action === 'edit' ? 'Update' : 'Add' ?> Customer</button>
        <a href="customers.php" class="btn btn-secondary ml-2">Cancel</a>
    </form>
</div>
<?php else: ?>

<div class="mb-3 d-flex flex-wrap align-items-center gap-2">
    <a href="customers.php?action=add" class="btn btn-primary">+ Add New Customer</a>
    <a href="export-customers.php" class="btn btn-outline-success">Export CSV</a>
    <button onclick="window.print()" class="btn btn-outline-light">🖨 Print</button>
</div>

<input type="text" id="searchInput" class="form-control" placeholder="Search by name, phone, or email..." />

<?php if (empty($customers)): ?>
    <div class="card p-4">No customers found.</div>
<?php else: ?>
<div class="card p-3 table-responsive">
    <table class="table" id="customerTable">
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Address</th>
                <th class="text-center">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($customers as $c): ?>
            <tr>
                <td><?= htmlspecialchars($c['id']) ?></td>
                <td><?= htmlspecialchars($c['name']) ?></td>
                <td><?= htmlspecialchars($c['email']) ?></td>
                <td><?= htmlspecialchars($c['phone']) ?></td>
                <td><?= htmlspecialchars($c['address']) ?></td>
                <td class="text-center">
                    <a href="customers.php?action=edit&id=<?= $c['id'] ?>" class="btn btn-sm btn-info">Edit</a>
                    <button class="btn btn-sm btn-danger" data-toggle="modal" data-target="#deleteModal" data-id="<?= $c['id'] ?>" data-name="<?= htmlspecialchars($c['name'], ENT_QUOTES) ?>">Delete</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <nav aria-label="Customers pagination">
    <ul class="pagination justify-content-center mt-3 mb-0">
        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
            <a class="page-link" href="?page=<?= $page-1 ?>">&laquo; Previous</a>
        </li>
        <?php
        $startPage = max(1, $page - 3);
        $endPage = min($totalPages, $page + 3);
        if ($startPage > 1) { echo '<li class="page-item"><a class="page-link" href="?page=1">1</a></li>'; if ($startPage>2) echo '<li class="page-item disabled"><span class="page-link">...</span></li>'; }
        for($i=$startPage;$i<=$endPage;$i++): ?>
            <li class="page-item <?= ($i==$page)?'active':'' ?>"><a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a></li>
        <?php endfor;
        if ($endPage<$totalPages){if($endPage<$totalPages-1) echo '<li class="page-item disabled"><span class="page-link">...</span></li>'; echo '<li class="page-item"><a class="page-link" href="?page='.$totalPages.'">'.$totalPages.'</a></li>';}
        ?>
        <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
            <a class="page-link" href="?page=<?= $page+1 ?>">Next &raquo;</a>
        </li>
    </ul>
    </nav>
</div>
<?php endif; ?>
<?php endif; ?>

</main>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content" style="background:#fae9d7;color:#30232d;">
<div class="modal-header border-0">
<h5 class="modal-title" id="deleteModalLabel">Confirm Delete</h5>
<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
</div>
<div class="modal-body">Are you sure you want to delete <strong id="deleteCustomerName"></strong>?</div>
<div class="modal-footer border-0">
<button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
<a href="#" id="confirmDeleteBtn" class="btn btn-danger">Delete</a>
</div>
</div>
</div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Alert fade in
window.addEventListener('DOMContentLoaded', () => {
    const alert = document.querySelector('.alert');
    if(alert){ setTimeout(()=>alert.classList.add('show'),100); setTimeout(()=>alert.classList.remove('show'),4000);}
});

// Delete Modal
$('#deleteModal').on('show.bs.modal', function(event){
    const button = $(event.relatedTarget);
    const customerId = button.data('id');
    const customerName = button.data('name');
    const modal = $(this);
    modal.find('#deleteCustomerName').text(customerName);
    modal.find('#confirmDeleteBtn').attr('href', `customers.php?action=delete&id=${customerId}`);
});

// Search filter
document.getElementById("searchInput").addEventListener("keyup", function(){
    const value = this.value.toLowerCase();
    document.querySelectorAll("#customerTable tbody tr").forEach(row=>{
        row.style.display = row.textContent.toLowerCase().includes(value) ? "" : "none";
    });
});
</script>
</body>
</html>
