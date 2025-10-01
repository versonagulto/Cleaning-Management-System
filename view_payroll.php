<?php
include 'db_connect.php';

$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

$sql = "SELECT p.*, e.name, e.emp_code, e.department, e.designation 
        FROM payroll p 
        INNER JOIN employees e ON e.id = p.employee_id 
        WHERE p.month = ?
        ORDER BY e.name";

$stmt = $conn->prepare($sql);
$stmt->bind_param('s', $month);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payroll List</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        h2 {
            margin-bottom: 10px;
        }
        form {
            margin-bottom: 15px;
        }
        table {
            width: 100%; border-collapse: collapse;
        }
        th, td {
            padding: 10px; border: 1px solid #ccc; text-align: left;
        }
        th {
            background-color: #f5f5f5;
        }
        td strong {
            color: #333;
        }
        .status-paid {
            color: green; font-weight: bold;
        }
        .status-pending {
            color: orange; font-weight: bold;
        }
    </style>
</head>
<body>

<h2>Payroll for <?= htmlspecialchars($month) ?></h2>

<form method="GET">
    <label for="month">Select Month:</label>
    <input type="month" name="month" id="month" value="<?= htmlspecialchars($month) ?>">
    <button type="submit">View</button>
</form>

<table>
    <thead>
        <tr>
            <th>Emp Code</th>
            <th>Name</th>
            <th>Department</th>
            <th>Designation</th>
            <th>Basic</th>
            <th>Allowances</th>
            <th>Deductions</th>
            <th>Net Salary</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
    <?php if ($result->num_rows === 0): ?>
        <tr><td colspan="10" style="text-align: center;">No payroll records found for <?= htmlspecialchars($month) ?>.</td></tr>
    <?php endif; ?>

    <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($row['emp_code']) ?></td>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['department']) ?></td>
            <td><?= htmlspecialchars($row['designation']) ?></td>
            <td><?= 'AED ' . number_format($row['basic_salary'], 2) ?></td>
            <td><?= 'AED ' . number_format($row['allowances'], 2) ?></td>
            <td><?= 'AED ' . number_format($row['deductions'], 2) ?></td>
            <td><strong><?= 'AED ' . number_format($row['net_salary'], 2) ?></strong></td>
            <td class="<?= strtolower($row['status']) === 'paid' ? 'status-paid' : 'status-pending' ?>">
                <?= htmlspecialchars($row['status']) ?>
            </td>
            <td>
                <a href="payslip.php?employee_id=<?= $row['employee_id'] ?>&month=<?= $row['month'] ?>" target="_blank">View Payslip</a>
            </td>
        </tr>
    <?php endwhile; ?>
    </tbody>
</table>

</body>
</html>
