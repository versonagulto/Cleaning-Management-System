<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Invalid employee ID.');
}

$id = (int)$_GET['id'];

// Fetch employee
$stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
$stmt->execute([$id]);
$emp = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$emp) {
    die('Employee not found.');
}

// Photo
$photo = $emp['photo'] && file_exists(__DIR__ . '/uploads/' . $emp['photo']) ?
    'uploads/' . htmlspecialchars($emp['photo']) :
    'https://via.placeholder.com/150?text=No+Photo';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>View Employee | HRM</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
<style>
body {
    background: #f5f7fa;
}
.profile-card {
    display: flex;
    flex-wrap: wrap;
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    border-radius: 1rem;
    overflow: hidden;
    background: #fff;
}
.profile-sidebar {
    flex: 0 0 250px;
    background: #3a86ff;
    color: white;
    text-align: center;
    padding: 30px 15px;
}
.profile-sidebar img {
    width: 120px;
    height: 120px;
    object-fit: cover;
    border-radius: 50%;
    border: 3px solid #fff;
}
.profile-main {
    flex: 1;
    padding: 25px;
}
.section-card {
    margin-bottom: 20px;
    border: 1px solid #eee;
    border-radius: 0.5rem;
    padding: 15px;
}
.section-card h5 {
    border-bottom: 1px solid #ddd;
    padding-bottom: 5px;
    margin-bottom: 15px;
    color: #3a86ff;
}
.btn-actions {
    position: absolute;
    right: 20px;
    top: 20px;
}
</style>
</head>
<body>

<div class="container my-5">
    <div class="position-relative">
        <div class="btn-actions">
            <a href="edit-employee.php?id=<?= $emp['id'] ?>" class="btn btn-warning me-2"><i class="bi bi-pencil-square"></i> Edit</a>
            <a href="employees.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
        </div>
    </div>

    <div class="profile-card mt-4">
        <div class="profile-sidebar">
            <img src="<?= $photo ?>" alt="Employee Photo">
            <h5 class="mt-3"><?= htmlspecialchars($emp['name']) ?></h5>
            <p><?= htmlspecialchars($emp['emp_code']) ?></p>
            <span class="badge <?= $emp['status'] === 'Active' ? 'bg-success' : 'bg-secondary' ?>"><?= htmlspecialchars($emp['status']) ?></span>
        </div>
        <div class="profile-main">
            <div class="section-card">
                <h5>Personal Information</h5>
                <p><strong>Date of Birth:</strong> <?= htmlspecialchars($emp['dob']) ?></p>
                <p><strong>Gender:</strong> <?= htmlspecialchars($emp['gender']) ?></p>
                <p><strong>Nationality:</strong> <?= htmlspecialchars($emp['nationality']) ?></p>
                <p><strong>Civil Status:</strong> <?= htmlspecialchars($emp['civil_status']) ?></p>
                <p><strong>Department:</strong> <?= htmlspecialchars($emp['department']) ?></p>
                <p><strong>Designation:</strong> <?= htmlspecialchars($emp['designation']) ?></p>
            </div>

            <div class="section-card">
                <h5>Contact Details</h5>
                <p><strong>Email:</strong> <?= htmlspecialchars($emp['email']) ?></p>
                <p><strong>Mobile:</strong> <?= htmlspecialchars($emp['mobile']) ?></p>
                <p><strong>Phone:</strong> <?= htmlspecialchars($emp['phone']) ?></p>
                <p><strong>Address:</strong> <?= htmlspecialchars($emp['address']) ?></p>
            </div>

            <div class="section-card">
                <h5>Emergency Contact</h5>
                <p><strong>Name:</strong> <?= htmlspecialchars($emp['emergency_name']) ?></p>
                <p><strong>Number:</strong> <?= htmlspecialchars($emp['emergency_number']) ?></p>
                <p><strong>Relationship:</strong> <?= htmlspecialchars($emp['emergency_relation']) ?></p>
            </div>

            <div class="section-card">
                <h5>Employment Details</h5>
                <p><strong>Join Date:</strong> <?= htmlspecialchars($emp['join_date']) ?></p>
                <p><strong>Status:</strong> <?= htmlspecialchars($emp['status']) ?></p>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
