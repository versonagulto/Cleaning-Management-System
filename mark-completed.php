<?php
require 'db.php';
$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("UPDATE bookings SET status = 'completed' WHERE id = ?");
$stmt->execute([$id]);
header("Location: bookings.php");
