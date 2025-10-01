<?php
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

// Optional: You can add an extra confirmation step here

$stmt = $pdo->prepare("DELETE FROM invoices WHERE id = ?");
$stmt->execute([$id]);

header("Location: invoices.php?msg=" . urlencode("Invoice deleted successfully."));
exit();
