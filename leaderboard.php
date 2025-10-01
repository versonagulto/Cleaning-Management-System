<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';

// Protect page (admin only)
if (!isset($_SESSION['user_id'])) {
    header("Location: task-login.php");
    exit;
}

// Get selected month/year
$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$year  = isset($_GET['year']) ? $_GET['year'] : date('Y');

// View type: monthly or yearly
$view = isset($_GET['view']) ? $_GET['view'] : 'monthly';

// Handle Add Record
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_hours'])) {
    $name = trim($_POST['name']);
    $hours = (float)$_POST['hours'];
    $month_input = $_POST['month']; // YYYY-MM
    $date = $month_input . "-01";

    $stmt = $pdo->prepare("INSERT INTO leaderboard (name, hours, record_date) VALUES (?, ?, ?)");
    $stmt->execute([$name, $hours, $date]);
    header("Location: leaderboard.php?view=$view&month=$month&year=$year");
    exit;
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM leaderboard WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: leaderboard.php?view=$view&month=$month&year=$year");
    exit;
}

// Handle Edit Record
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_hours'])) {
    $id = $_POST['id'];
    $name = trim($_POST['name']);
    $hours = (float)$_POST['hours'];
    $month_input = $_POST['month'];
    $date = $month_input . "-01";

    $stmt = $pdo->prepare("UPDATE leaderboard SET name = ?, hours = ?, record_date = ? WHERE id = ?");
    $stmt->execute([$name, $hours, $date, $id]);
    header("Location: leaderboard.php?view=$view&month=$month&year=$year");
    exit;
}

// Fetch leaderboard data
if ($view === 'monthly') {
    $sql = "SELECT name, SUM(hours) AS total_hours
            FROM leaderboard
            WHERE DATE_FORMAT(record_date, '%Y-%m') = ?
            GROUP BY name
            ORDER BY total_hours DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$month]);
    $leaderboard = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Yearly leaderboard with month breakdown
    $sql = "SELECT name,
                   SUM(hours) AS total_hours,
                   SUM(CASE WHEN MONTH(record_date)=1 THEN hours ELSE 0 END) AS `Jan`,
                   SUM(CASE WHEN MONTH(record_date)=2 THEN hours ELSE 0 END) AS `Feb`,
                   SUM(CASE WHEN MONTH(record_date)=3 THEN hours ELSE 0 END) AS `Mar`,
                   SUM(CASE WHEN MONTH(record_date)=4 THEN hours ELSE 0 END) AS `Apr`,
                   SUM(CASE WHEN MONTH(record_date)=5 THEN hours ELSE 0 END) AS `May`,
                   SUM(CASE WHEN MONTH(record_date)=6 THEN hours ELSE 0 END) AS `Jun`,
                   SUM(CASE WHEN MONTH(record_date)=7 THEN hours ELSE 0 END) AS `Jul`,
                   SUM(CASE WHEN MONTH(record_date)=8 THEN hours ELSE 0 END) AS `Aug`,
                   SUM(CASE WHEN MONTH(record_date)=9 THEN hours ELSE 0 END) AS `Sep`,
                   SUM(CASE WHEN MONTH(record_date)=10 THEN hours ELSE 0 END) AS `Oct`,
                   SUM(CASE WHEN MONTH(record_date)=11 THEN hours ELSE 0 END) AS `Nov`,
                   SUM(CASE WHEN MONTH(record_date)=12 THEN hours ELSE 0 END) AS `Dez`
            FROM leaderboard
            WHERE YEAR(record_date) = ?
            GROUP BY name
            ORDER BY total_hours DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$year]);
    $leaderboard = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch all records for editing/deleting
$stmt2 = $pdo->prepare("SELECT id, name, hours, DATE_FORMAT(record_date, '%Y-%m') AS month FROM leaderboard ORDER BY record_date DESC");
$stmt2->execute();
$records = $stmt2->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Leaderboard</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<style>
body { background: #f8f9fa; }
.container { margin-top: 30px; }
.gold { background-color: #FFD700 !important; font-weight: bold; color:#000; }
.silver { background-color: #C0C0C0 !important; font-weight: bold; color:#000; }
.bronze { background-color: #CD7F32 !important; font-weight: bold; color:#fff; }
.low { background-color: #FF7F7F !important; font-weight: bold; color:#000; }

@media print { 
    .no-print { display: none !important; }
    body { background: #fff; font-size: 10pt; }
    table { width: 100%; border-collapse: collapse; font-size: 9pt; }
    table th, table td { padding: 4px; font-size: 9pt; border:1px solid #000; }
    .card { border: none; box-shadow: none; }
    h2 { margin-bottom: 0; }
    .print-header { text-align:center; margin-bottom:15px; font-weight:bold; font-size:14pt; }
    @page { size: landscape; margin: 10mm; } /* Landscape print */
}
</style>
</head>
<body>
<div class="container">
<h2 class="text-center mb-4">🏆 Leaderboard</h2>

<!-- View Tabs -->
<div class="text-center mb-3 no-print">
    <a href="?view=monthly&month=<?= $month ?>&year=<?= $year ?>" class="btn btn-primary <?= $view==='monthly'?'active':'' ?>">Monthly</a>
    <a href="?view=yearly&month=<?= $month ?>&year=<?= $year ?>" class="btn btn-primary <?= $view==='yearly'?'active':'' ?>">Yearly</a>
</div>

<!-- Filters -->
<form method="get" class="mb-3 text-center no-print">
    <input type="hidden" name="view" value="<?= $view ?>">
    <?php if ($view==='monthly'): ?>
        <label>Month:</label>
        <input type="month" name="month" value="<?= htmlspecialchars($month) ?>" onchange="this.form.submit()">
    <?php else: ?>
        <label>Year:</label>
        <input type="number" name="year" value="<?= htmlspecialchars($year) ?>" min="2000" max="2100" onchange="this.form.submit()">
    <?php endif; ?>
</form>

<!-- Leaderboard Table -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between">
        <span><?= ucfirst($view) ?> Leaderboard <?= $view==='monthly'? "($month)" : "($year)" ?></span>
        <button onclick="window.print()" class="btn btn-sm btn-secondary no-print">🖨 Print</button>
    </div>
    <div class="card-body">
        <div class="print-header d-none d-print-block">
            <?= ucfirst($view) ?> Leaderboard <?= $view==='monthly'? "($month)" : "($year)" ?>
        </div>
        <table class="table table-hover table-striped table-sm">
            <thead class="table-dark">
                <tr>
                    <th>Rank</th>
                    <th>Name</th>
                    <th>Total Hours</th>
                    <?php if($view==='yearly'): ?>
                        <th>Jan</th><th>Feb</th><th>Mar</th><th>Apr</th>
                        <th>May</th><th>Jun</th><th>Jul</th><th>Aug</th>
                        <th>Sep</th><th>Oct</th><th>Nov</th><th>Dec</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php 
            $rank = 1;
            $count = count($leaderboard);
            foreach ($leaderboard as $row):
                $class = '';
                if ($view==='yearly') {
                    if ($rank==1) $class='gold';
                    elseif ($rank==2) $class='silver';
                    elseif ($rank==3) $class='bronze';
                    elseif ($rank>$count-3) $class='low';
                }
            ?>
                <tr class="<?= $class ?>">
                    <td>#<?= $rank ?></td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= $row['total_hours'] ?> hrs</td>
                    <?php if($view==='yearly'): ?>
                        <td><?= $row['Jan'] ?></td><td><?= $row['Feb'] ?></td><td><?= $row['Mar'] ?></td><td><?= $row['Apr'] ?></td>
                        <td><?= $row['May'] ?></td><td><?= $row['Jun'] ?></td><td><?= $row['Jul'] ?></td><td><?= $row['Aug'] ?></td>
                        <td><?= $row['Sep'] ?></td><td><?= $row['Oct'] ?></td><td><?= $row['Nov'] ?></td><td><?= $row['Dez'] ?></td>
                    <?php endif; ?>
                </tr>
            <?php $rank++; endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Record -->
<div class="card mb-4 no-print">
    <div class="card-header">➕ Add Record</div>
    <div class="card-body">
        <form method="post" class="row g-2">
            <input type="hidden" name="add_hours" value="1">
            <div class="col-md-4">
                <input type="text" name="name" class="form-control" placeholder="Name" required>
            </div>
            <div class="col-md-3">
                <input type="number" name="hours" class="form-control" placeholder="Hours" required>
            </div>
            <div class="col-md-3">
                <input type="month" name="month" class="form-control" required>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Add</button>
            </div>
        </form>
    </div>
</div>

<!-- Records Table -->
<div class="card no-print">
    <div class="card-header">📋 Records</div>
    <div class="card-body">
        <table class="table table-bordered table-sm">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Hours</th>
                    <th>Month</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($records as $r): ?>
                <tr>
                    <form method="post">
                        <td><input type="text" name="name" value="<?= htmlspecialchars($r['name']) ?>" class="form-control" required></td>
                        <td><input type="number" name="hours" value="<?= $r['hours'] ?>" class="form-control" required></td>
                        <td><input type="month" name="month" value="<?= $r['month'] ?>" class="form-control" required></td>
                        <td>
                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                            <button type="submit" name="edit_hours" class="btn btn-sm btn-success">💾 Save</button>
                            <a href="?delete=<?= $r['id'] ?>&view=<?= $view ?>&month=<?= $month ?>&year=<?= $year ?>" onclick="return confirm('Delete?')" class="btn btn-sm btn-danger">🗑 Delete</a>
                        </td>
                    </form>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="text-center no-print">
    <a href="index.php" class="btn btn-secondary">⬅ Back to Dashboard</a>
</div>
</div>
</body>
</html>
