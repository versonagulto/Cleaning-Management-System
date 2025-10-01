<?php
require 'db.php';

header('Content-Type: text/csv');
header('Content-Disposition: attachment;filename=customers_export.csv');

$output = fopen('php://output', 'w');
fputcsv($output, ['ID', 'Name', 'Email', 'Phone', 'Address']);

$stmt = $pdo->query("SELECT * FROM customers");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, [
        $row['id'],
        $row['name'],
        $row['email'],
        $row['phone'],
        $row['address']
    ]);
}

fclose($output);
exit();
