<?php
session_start();
require 'db.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);
$msg = '';

// Handle POST requests
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    if($action === 'add') {
        $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
        $stmt->execute([$name]);
        header("Location: categories.php?msg=" . urlencode("Category added successfully!"));
        exit();
    } elseif($action === 'edit' && $id > 0) {
        $stmt = $pdo->prepare("UPDATE categories SET name=? WHERE id=?");
        $stmt->execute([$name, $id]);
        header("Location: categories.php?msg=" . urlencode("Category updated successfully!"));
        exit();
    }
}

// Handle delete action
if($action === 'delete' && $id > 0) {
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id=?");
    $stmt->execute([$id]);
    header("Location: categories.php?msg=" . urlencode("Category deleted successfully!"));
    exit();
}

// Fetch all categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

// For edit form
if($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id=?");
    $stmt->execute([$id]);
    $category = $stmt->fetch();
    if(!$category) {
        die("Category not found.");
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Categories - Cleaning Management</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans">

<!-- Sidebar -->
<div class="fixed top-0 left-0 h-full w-56 bg-gray-800 text-gray-200 flex flex-col">
    <div class="text-center py-6 font-bold text-xl text-yellow-400">Al Thabitah Services</div>
    <nav class="flex flex-col px-4">
        <a href="index.php" class="py-2 px-3 rounded hover:bg-yellow-400 hover:text-gray-800">Dashboard</a>
        <a href="expenses.php" class="py-2 px-3 rounded hover:bg-yellow-400 hover:text-gray-800">Expenses</a>
        <a href="categories.php" class="py-2 px-3 rounded bg-yellow-400 text-gray-800 font-semibold">Categories</a>
        <a href="logout.php" class="py-2 px-3 rounded hover:bg-yellow-400 hover:text-gray-800 mt-auto">Logout</a>
    </nav>
</div>

<!-- Main Content -->
<div class="ml-56 p-8">
<h1 class="text-2xl font-bold mb-6"><?= ($action==='edit')?'Edit Category':'Categories' ?></h1>

<?php if(isset($_GET['msg']) && $_GET['msg']): ?>
<div class="bg-green-100 text-green-800 p-3 rounded mb-4"><?= htmlspecialchars($_GET['msg']) ?></div>
<?php endif; ?>

<?php if($action==='add' || ($action==='edit' && $id>0)): ?>
<div class="bg-white p-8 rounded-lg shadow max-w-3xl mx-auto">
<form method="POST" class="space-y-4">
  <div>
    <label class="block font-semibold">Category Name</label>
    <input type="text" name="name" class="w-full border rounded px-3 py-2" value="<?= htmlspecialchars($category['name'] ?? '') ?>" required>
  </div>
  <div class="flex gap-4">
    <button type="submit" class="bg-yellow-400 hover:bg-yellow-500 text-gray-800 font-semibold px-6 py-2 rounded">
        <?= $action==='edit'?'Update Category':'Add Category' ?>
    </button>
    <a href="categories.php" class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-6 py-2 rounded font-semibold">Cancel</a>
  </div>
</form>
</div>
<?php else: ?>
<div class="flex gap-2 mb-4">
  <a href="categories.php?action=add" class="bg-yellow-400 hover:bg-yellow-500 text-gray-800 px-4 py-2 rounded font-semibold">Add New Category</a>
</div>

<?php if(empty($categories)): ?>
<p>No categories found.</p>
<?php else: ?>
<div class="overflow-x-auto">
<table class="min-w-full bg-white rounded-lg shadow">
  <thead class="bg-yellow-400 text-gray-800 font-semibold">
    <tr>
      <th class="p-3">ID</th>
      <th class="p-3">Category Name</th>
      <th class="p-3">Actions</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach($categories as $c): ?>
    <tr class="border-b">
      <td class="p-3"><?= $c['id'] ?></td>
      <td class="p-3"><?= htmlspecialchars($c['name']) ?></td>
      <td class="p-3 flex gap-2">
        <a href="categories.php?action=edit&id=<?= $c['id'] ?>" class="bg-blue-500 hover:bg-blue-600 text-white px-2 py-1 rounded text-sm">Edit</a>
        <a href="categories.php?action=delete&id=<?= $c['id'] ?>" onclick="return confirm('Delete this category?');" class="bg-red-500 hover:bg-red-600 text-white px-2 py-1 rounded text-sm">Delete</a>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php endif; ?>
</div>
</body>
</html>
